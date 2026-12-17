<?php
/**
 * Central de Licencas do Sistema Ezequias - painel do pastor.
 * Cadastra a igreja, gera o serial, acompanha, renova e cancela.
 */
require_once __DIR__ . '/_nucleo.php';
lic_preparar();

session_name('EZLIC');
session_start();

/* ------------------------------------------------------------------ */
/* Senha                                                               */
/* ------------------------------------------------------------------ */
$temSenha = is_file(LIC_SENHA);
$aviso = ''; $erro = '';

if (!$temSenha && ($_POST['acao'] ?? '') === 'criar_senha') {
    $s1 = (string)($_POST['senha'] ?? ''); $s2 = (string)($_POST['senha2'] ?? '');
    if (strlen($s1) < 8) $erro = 'A senha precisa de pelo menos 8 caracteres.';
    elseif ($s1 !== $s2) $erro = 'As duas senhas não são iguais.';
    else {
        @file_put_contents(LIC_SENHA, "<?php return " . var_export(password_hash($s1, PASSWORD_DEFAULT), true) . ";\n");
        @chmod(LIC_SENHA, 0600);
        $_SESSION['lic'] = 1;
        header('Location: index.php'); exit;
    }
    $temSenha = is_file(LIC_SENHA);
}

/* trava simples contra quem fica tentando senha */
$arqTentativas = LIC_DADOS . '/tentativas.json';
$tent = json_decode((string)@file_get_contents($arqTentativas), true);
if (!is_array($tent)) $tent = array('n' => 0, 'ate' => 0);
$preso = ($tent['n'] >= 5 && time() < (int)$tent['ate']);

if ($temSenha && empty($_SESSION['lic'])) {
    if ($preso) {
        $erro = 'Senha errada vezes demais. Espere ' . max(1, (int)ceil(((int)$tent['ate'] - time()) / 60)) . ' minuto(s) e tente de novo.';
    } elseif (($_POST['acao'] ?? '') === 'entrar') {
        $guardada = @include LIC_SENHA;
        if (is_string($guardada) && password_verify((string)($_POST['senha'] ?? ''), $guardada)) {
            @unlink($arqTentativas);
            session_regenerate_id(true);
            $_SESSION['lic'] = 1;
            header('Location: index.php'); exit;
        }
        usleep(700000);
        $tent['n'] = (int)$tent['n'] + 1;
        $tent['ate'] = time() + 600;
        @file_put_contents($arqTentativas, json_encode($tent));
        $erro = 'Senha incorreta.';
        if ($tent['n'] >= 5) $erro .= ' Agora vai ficar 10 minutos sem aceitar tentativa.';
    }
}

$dentro = !empty($_SESSION['lic']);

if ($dentro && ($_GET['sair'] ?? '') === '1') {
    $_SESSION = array(); session_destroy();
    header('Location: index.php'); exit;
}

/* ------------------------------------------------------------------ */
/* Acoes do painel                                                     */
/* ------------------------------------------------------------------ */
if ($dentro && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $acao = (string)($_POST['acao'] ?? '');
    $serial = lic_normalizar_serial($_POST['serial'] ?? '');

    if ($acao === 'nova') {
        $igreja = trim((string)($_POST['igreja'] ?? ''));
        $contato = trim((string)($_POST['contato'] ?? ''));
        $meses = max(1, min(120, (int)($_POST['meses'] ?? 12)));
        $modulo = (string)($_POST['modulo'] ?? 'escola');
        if (!isset(lic_modulos()[$modulo])) $modulo = 'escola';
        if ($igreja === '') $erro = 'Diga de que igreja é esta licença.';
        else {
            $nova = array(
                'serial'   => lic_gerar_serial($modulo),
                'igreja'   => $igreja,
                'contato'  => $contato,
                'host'     => '',
                'criada_em'=> date('Y-m-d H:i:s'),
                'vence_em' => date('Y-m-d', strtotime("+$meses months")),
                'cancelada'=> false,
                'vezes'    => 0,
            );
            lic_salvar($nova);
            $aviso = lic_modulo_nome($modulo) . ' para ' . $igreja . '. O serial é ' . $nova['serial'] . '.';
            $_SESSION['destacar'] = $nova['serial'];
        }
    }

    if ($acao === 'chave_painel') {
        $c = lic_config();
        if (!empty($_POST['gerar'])) {
            $c['chave_painel'] = 'pnl_' . bin2hex(random_bytes(24));
            lic_config_gravar($c);
            $aviso = 'Chave da porta do painel criada. Copie agora: ela aparece uma vez.';
            $_SESSION['chave_painel_vista'] = $c['chave_painel'];
        } elseif (!empty($_POST['apagar'])) {
            unset($c['chave_painel']); lic_config_gravar($c);
            $aviso = 'Porta do painel fechada.';
        }
    }

    if ($acao === 'zap_config') {
        $c = lic_config();
        $c['zap_api_url'] = trim((string)($_POST['zap_api_url'] ?? ''));
        $nova = trim((string)($_POST['zap_api_chave'] ?? ''));
        if ($nova !== '') $c['zap_api_chave'] = $nova;          // em branco mantem a que ja esta
        if (!empty($_POST['zap_api_limpar'])) $c['zap_api_chave'] = '';
        lic_config_gravar($c);
        $aviso = 'Configuração da API de WhatsApp guardada.';
    }

    $l = $serial ? lic_achar($serial) : null;
    if ($l) {
        if ($acao === 'renovar') {
            $meses = max(1, min(120, (int)($_POST['meses'] ?? 12)));
            $base = (!empty($l['vence_em']) && $l['vence_em'] > date('Y-m-d')) ? $l['vence_em'] : date('Y-m-d');
            $l['vence_em'] = date('Y-m-d', strtotime("$base +$meses months"));
            $l['cancelada'] = false;
            lic_salvar($l);
            $aviso = 'Licença de ' . $l['igreja'] . ' renovada até ' . date('d/m/Y', strtotime($l['vence_em'])) . '.';
        } elseif ($acao === 'cancelar') {
            $l['cancelada'] = true; lic_salvar($l);
            $aviso = 'Licença de ' . $l['igreja'] . ' cancelada. O sistema dela fecha a Escola na próxima conferência.';
        } elseif ($acao === 'reativar') {
            $l['cancelada'] = false; lic_salvar($l);
            $aviso = 'Licença de ' . $l['igreja'] . ' reativada.';
        } elseif ($acao === 'soltar') {
            $antigo = $l['host']; $l['host'] = ''; lic_salvar($l);
            $aviso = 'Endereço solto. O serial de ' . $l['igreja'] . ' pode ser usado num endereço novo (estava em ' . $antigo . ').';
        } elseif ($acao === 'apagar') {
            $lista = array_values(array_filter(lic_tudo(), function ($x) use ($l) { return $x['serial'] !== $l['serial']; }));
            lic_gravar_tudo($lista);
            $aviso = 'Licença de ' . $l['igreja'] . ' apagada da lista.';
        }
    }
}

$lista = lic_tudo();
usort($lista, function ($a, $b) { return strcmp($b['criada_em'] ?? '', $a['criada_em'] ?? ''); });
$hoje = date('Y-m-d');
$destacar = $_SESSION['destacar'] ?? '';
unset($_SESSION['destacar']);

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function dbr($d) { return $d ? date('d/m/Y', strtotime($d)) : '—'; }
function situacao($l, $hoje) {
    if (!empty($l['cancelada'])) return array('Cancelada', 'ruim');
    if (empty($l['host'])) return array('Esperando a igreja', 'espera');
    if (!empty($l['vence_em']) && $l['vence_em'] < $hoje) return array('Vencida', 'ruim');
    if (!empty($l['vence_em']) && $l['vence_em'] < date('Y-m-d', strtotime('+30 days'))) return array('Vence logo', 'atencao');
    return array('Em dia', 'bom');
}
?><!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Licenças do Sistema Ezequias</title>
<style>
 :root{--azul:#1e3a8a;--azul2:#2563eb;--cinza:#f1f5f9}
 *{box-sizing:border-box} body{margin:0;background:var(--cinza);color:#0f172a;
   font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}
 .capa{background:var(--azul);color:#fff;padding:20px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
 .capa h1{margin:0;font-size:19px} .capa a{color:#c7d2fe;font-size:13px;text-decoration:none}
 .caixa{max-width:1000px;margin:18px auto 40px;background:#fff;border-radius:12px;
   box-shadow:0 6px 18px rgba(15,23,42,.08);padding:22px}
 .estreita{max-width:460px}
 h2{font-size:15px;color:var(--azul);margin:24px 0 10px;padding-bottom:7px;border-bottom:2px solid var(--cinza)}
 h2:first-child{margin-top:0}
 label{display:block;font-size:13px;color:#475569;margin:10px 0 3px;font-weight:600}
 input[type=text],input[type=password],input[type=number],select{width:100%;padding:10px 12px;border:1px solid #cbd5e1;
   border-radius:8px;font-size:15px;font-family:inherit}
 button{padding:10px 17px;background:var(--azul);color:#fff;border:0;border-radius:8px;
   font-size:15px;font-weight:600;cursor:pointer;font-family:inherit} button:hover{background:var(--azul2)}
 button.mini{padding:6px 11px;font-size:13px;background:#fff;color:var(--azul);border:1px solid #c7d2fe}
 button.mini:hover{background:#eff6ff}
 button.perigo{color:#b91c1c;border-color:#fecaca} button.perigo:hover{background:#fef2f2}
 .bom{background:#f0fdf4;border-left:4px solid #16a34a;padding:11px 14px;border-radius:6px;margin:12px 0}
 .ruim{background:#fef2f2;border-left:4px solid #dc2626;padding:11px 14px;border-radius:6px;margin:12px 0}
 table{width:100%;border-collapse:collapse;margin-top:6px}
 th{text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#64748b;
    padding:8px 10px;border-bottom:2px solid var(--cinza)}
 td{padding:11px 10px;border-bottom:1px solid var(--cinza);font-size:14px;vertical-align:top}
 tr.novo td{background:#fffbeb}
 .serial{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:15px;font-weight:700;letter-spacing:.04em;color:#0f172a}
 .tag{display:inline-block;padding:2px 9px;border-radius:999px;font-size:12px;font-weight:700}
 .t-bom{background:#dcfce7;color:#166534} .t-ruim{background:#fee2e2;color:#991b1b}
 .t-atencao{background:#fef3c7;color:#92400e} .t-espera{background:#e0e7ff;color:#3730a3}
 .obs{font-size:13px;color:#64748b;margin-top:6px}
 .dupla{display:flex;gap:12px;flex-wrap:wrap} .dupla>div{flex:1;min-width:170px}
 .acoes{display:flex;gap:6px;flex-wrap:wrap}
 pre{background:#f8fafc;border:1px solid #e2e8f0;border-radius:7px;padding:10px;font-size:11.5px;overflow:auto;white-space:pre-wrap;word-break:break-all}
 .vazio{text-align:center;color:#64748b;padding:30px 10px}
</style></head><body>

<?php if (!$temSenha): ?>
<div class="capa"><h1>Licenças do Sistema Ezequias</h1></div>
<div class="caixa estreita">
  <h2>Primeira vez aqui</h2>
  <p>Crie a senha deste painel. É com ela que você vai entrar daqui em diante.
     Ninguém mais vê esta senha, nem fica gravada em lugar nenhum além deste servidor.</p>
  <?php if ($erro): ?><div class="ruim"><?= h($erro) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="acao" value="criar_senha">
    <label>Senha</label><input type="password" name="senha" required autofocus>
    <label>Repita a senha</label><input type="password" name="senha2" required>
    <div class="obs">Mínimo de 8 caracteres.</div>
    <p><button type="submit">Criar a senha e entrar</button></p>
  </form>
</div>

<?php elseif (!$dentro): ?>
<div class="capa"><h1>Licenças do Sistema Ezequias</h1></div>
<div class="caixa estreita">
  <h2>Entrar</h2>
  <?php if ($erro): ?><div class="ruim"><?= h($erro) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="acao" value="entrar">
    <label>Senha</label><input type="password" name="senha" required autofocus <?= $preso ? 'disabled' : '' ?>>
    <p><button type="submit" <?= $preso ? 'disabled' : '' ?>>Entrar</button></p>
  </form>
</div>

<?php else: ?>
<div class="capa">
  <h1>Licenças do Sistema Ezequias</h1>
  <a href="?sair=1">sair</a>
</div>
<div class="caixa">

  <?php if ($aviso): ?><div class="bom"><?= h($aviso) ?></div><?php endif; ?>
  <?php if ($erro): ?><div class="ruim"><?= h($erro) ?></div><?php endif; ?>

  <h2>Nova licença</h2>
  <form method="post">
    <input type="hidden" name="acao" value="nova">
    <div class="dupla">
      <div><label>Igreja</label><input type="text" name="igreja" placeholder="AD Vila Nova — Picos/PI" required></div>
      <div style="max-width:210px"><label>Módulo</label>
        <select name="modulo">
          <?php foreach (lic_modulos() as $k => $m): ?>
            <option value="<?= h($k) ?>"><?= h($m['nome']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div><label>Quem falou com você (opcional)</label><input type="text" name="contato" placeholder="Pr. Fulano · (86) 9...."></div>
      <div style="max-width:150px"><label>Vale por</label>
        <select name="meses">
          <option value="12" selected>12 meses</option>
          <option value="6">6 meses</option>
          <option value="3">3 meses</option>
          <option value="1">1 mês (teste)</option>
          <option value="24">24 meses</option>
        </select>
      </div>
    </div>
    <p><button type="submit">Gerar o serial</button></p>
    <div class="obs">O serial nasce solto. Ele se prende ao endereço da igreja na primeira vez que ela liberar a Escola.</div>
  </form>

  <h2>Igrejas (<?= count($lista) ?>)</h2>
  <?php if (!$lista): ?>
    <div class="vazio">Nenhuma licença ainda. Crie a primeira acima.</div>
  <?php else: ?>
  <table>
    <tr><th>Igreja</th><th>Módulo</th><th>Serial</th><th>Endereço</th><th>Vence</th><th>Situação</th><th></th></tr>
    <?php foreach ($lista as $l): list($rot, $cor) = situacao($l, $hoje); ?>
    <tr class="<?= $destacar === $l['serial'] ? 'novo' : '' ?>">
      <td><b><?= h($l['igreja']) ?></b>
        <?php if (!empty($l['contato'])): ?><div class="obs"><?= h($l['contato']) ?></div><?php endif; ?>
      </td>
      <td><?= h(lic_modulo_nome(lic_serial_modulo($l['serial']))) ?></td>
      <td><span class="serial"><?= h($l['serial']) ?></span></td>
      <td><?= $l['host'] ? h($l['host']) : '<span class="obs">ainda não usou</span>' ?>
        <?php if (!empty($l['ultimo_contato'])): ?>
          <div class="obs">último contato <?= h(date('d/m/Y H:i', strtotime($l['ultimo_contato']))) ?><?= !empty($l['versao_sistema']) ? ' · versão ' . h($l['versao_sistema']) : '' ?></div>
        <?php endif; ?>
        <?php if (!empty($l['zap_ultimo_uso'])): ?>
          <div class="obs">WhatsApp usado em <?= h(date('d/m/Y H:i', strtotime($l['zap_ultimo_uso']))) ?></div>
        <?php endif; ?>
      </td>
      <td><?= h(dbr($l['vence_em'] ?? '')) ?></td>
      <td><span class="tag t-<?= $cor ?>"><?= h($rot) ?></span></td>
      <td>
        <div class="acoes">
          <form method="post"><input type="hidden" name="acao" value="renovar"><input type="hidden" name="serial" value="<?= h($l['serial']) ?>"><input type="hidden" name="meses" value="12"><button class="mini" type="submit">+12 meses</button></form>
          <?php if (!empty($l['host'])): ?>
          <form method="post" onsubmit="return confirm('Soltar o endereço? O serial poderá ser usado em outro endereço.')"><input type="hidden" name="acao" value="soltar"><input type="hidden" name="serial" value="<?= h($l['serial']) ?>"><button class="mini" type="submit">soltar endereço</button></form>
          <?php endif; ?>
          <?php if (empty($l['cancelada'])): ?>
          <form method="post" onsubmit="return confirm('Cancelar a licença desta igreja?')"><input type="hidden" name="acao" value="cancelar"><input type="hidden" name="serial" value="<?= h($l['serial']) ?>"><button class="mini perigo" type="submit">cancelar</button></form>
          <?php else: ?>
          <form method="post"><input type="hidden" name="acao" value="reativar"><input type="hidden" name="serial" value="<?= h($l['serial']) ?>"><button class="mini" type="submit">reativar</button></form>
          <form method="post" onsubmit="return confirm('Apagar esta licença da lista? Não dá para voltar atrás.')"><input type="hidden" name="acao" value="apagar"><input type="hidden" name="serial" value="<?= h($l['serial']) ?>"><button class="mini perigo" type="submit">apagar</button></form>
          <?php endif; ?>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>

  <h2>API de WhatsApp da central</h2>
  <?php $cfgZ = lic_config(); $temChave = !empty($cfgZ['zap_api_chave']); ?>
  <p class="obs">É a sua API (Evolution) que atende as igrejas que contratam o serviço de avisos.
     A chave fica guardada só aqui: as igrejas recebem uma chave própria e falam com a porta
     <code><?= h(lic_porta_zap()) ?></code>, nunca direto com a API.</p>
  <form method="post">
    <input type="hidden" name="acao" value="zap_config">
    <div class="dupla">
      <div><label>Endereço da API</label>
        <input type="text" name="zap_api_url" value="<?= h($cfgZ['zap_api_url'] ?? '') ?>" placeholder="https://zap.voxapps.app"></div>
      <div><label>Chave da API <?= $temChave ? '(já guardada — deixe em branco para manter)' : '' ?></label>
        <input type="password" name="zap_api_chave" autocomplete="new-password" placeholder="<?= $temChave ? '••••••••••••' : 'cole aqui' ?>"></div>
    </div>
    <p><button type="submit">Guardar</button>
      <?php if ($temChave): ?>
        <label class="obs" style="display:inline;margin-left:10px;font-weight:normal">
          <input type="checkbox" name="zap_api_limpar" value="1" style="width:auto"> apagar a chave guardada</label>
      <?php endif; ?>
    </p>
    <div class="obs">Situação: <b><?= $temChave && !empty($cfgZ['zap_api_url']) ? 'pronta para atender' : 'ainda não configurada' ?></b>.
      Sem isso, as igrejas que contratarem o serviço recebem o recado de que a central ainda não está pronta.</div>
  </form>

  <h2>Porta do painel</h2>
  <?php
    $cfgP = lic_config();
    $temPainel = !empty($cfgP['chave_painel']);
    $mostrar = $_SESSION['chave_painel_vista'] ?? '';
    unset($_SESSION['chave_painel_vista']);
  ?>
  <p class="obs">Deixa o painel Vox criar e acompanhar licenças sem você abrir esta central.
     A chave vale como senha: guarde no painel e não a mostre a ninguém.</p>
  <?php if ($mostrar): ?>
    <div class="bom"><b>Esta é a chave. Copie agora — ela não aparece de novo.</b>
      <pre style="margin-top:8px"><?= h($mostrar) ?></pre></div>
  <?php endif; ?>
  <div class="linha" style="border:0;padding:0 0 10px">
    <span>Situação</span><b><?= $temPainel ? 'porta aberta' : 'porta fechada' ?></b>
  </div>
  <form method="post" style="display:inline-block;margin-right:6px">
    <input type="hidden" name="acao" value="chave_painel"><input type="hidden" name="gerar" value="1">
    <button type="submit"><?= $temPainel ? 'Criar uma chave nova' : 'Abrir a porta do painel' ?></button>
  </form>
  <?php if ($temPainel): ?>
  <form method="post" style="display:inline-block" onsubmit="return confirm('Fechar a porta? O painel deixa de criar licenças até você abrir de novo.')">
    <input type="hidden" name="acao" value="chave_painel"><input type="hidden" name="apagar" value="1">
    <button class="fraco" type="submit">Fechar a porta</button>
  </form>
  <div class="obs" style="margin-top:8px">Criar uma chave nova invalida a anterior: o painel precisa receber a nova.</div>
  <?php endif; ?>

  <h2>Chave pública deste servidor</h2>
  <p class="obs">É ela que vai dentro do sistema das igrejas, para conferirem se a licença é mesmo sua.
     Pode mostrar para quem quiser: sozinha ela não gera licença nenhuma. A chave que assina fica só aqui,
     na pasta <code>dados/</code>, e nunca deve ser copiada para lugar nenhum.</p>
  <pre><?= h(lic_chaves()) ?></pre>

</div>
<?php endif; ?>
</body></html>
