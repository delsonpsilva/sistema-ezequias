<?php
/** Dados da igreja — so para o administrador geral.
 *  Os dados ficam em _ezequias/igreja.php e sao gravados dentro dos arquivos
 *  do sistema na instalacao. Por isso, trocar o nome aqui so aparece nas telas
 *  e nos documentos depois de reaplicar, que e o botao do fim da pagina.
 */
require_once dirname(__DIR__) . '/verificaSessao.php';
criarSessao();
if (!isset($_SESSION['nomeUsuario']) || (int) ($_SESSION['nivelUsuario'] ?? 0) !== 1) {
    header('Location: ../login'); exit;
}
require_once dirname(__DIR__) . '/conf.php';
require_once __DIR__ . '/nucleo.php';
require_once __DIR__ . '/atualizador.php';

$campos = array(
    'nome'         => array('Nome completo da igreja', 'Igreja Evangélica Assembleia de Deus em ...', true),
    'nome_curto'   => array('Nome curto', 'Assembleia de Deus em ...', false),
    'sigla'        => array('Sigla', 'IEADESC', true),
    'cidade'       => array('Cidade', '', true),
    'uf'           => array('UF', 'PI', true),
    'cnpj'         => array('CNPJ', '00.000.000/0001-00', false),
    'endereco'     => array('Endereço', 'Rua, número - bairro', false),
    'cep'          => array('CEP', '00000-000', false),
    'email'        => array('E-mail da igreja', '', false),
    'telefone'     => array('Telefone', '', false),
    'host_sistema' => array('Endereço do sistema', 'sistema.suaigreja.com.br', false),
    'host_ebd'     => array('Endereço da Escola Dominical', 'ebd.suaigreja.com.br', false),
);

$g = ez_igreja();
$aviso = ''; $tipo = 'ok'; $relato = array();
$acao = $_POST['acao'] ?? '';

if ($acao === 'gravar') {
    $novo = $g;
    foreach ($campos as $k => $c) {
        $v = trim((string)($_POST[$k] ?? ''));
        if ($k === 'uf') $v = mb_strtoupper($v, 'UTF-8');
        if ($k === 'host_sistema' || $k === 'host_ebd') $v = preg_replace('#^https?://#', '', rtrim($v, '/'));
        $novo[$k] = $v;
    }
    $faltam = array();
    foreach ($campos as $k => $c) if ($c[2] && $novo[$k] === '') $faltam[] = $c[0];
    if ($faltam) {
        $aviso = 'Falta preencher: ' . implode(', ', $faltam) . '.';
        $tipo = 'erro';
    } else {
        $novo['alterado_em'] = date('Y-m-d H:i:s');
        $txt = "<?php\n// Dados desta igreja. Pode ser alterado pela tela de configuração.\nreturn " . var_export($novo, true) . ";\n";
        $f = EZ_RAIZ . '/_ezequias/igreja.php';
        if (@file_put_contents($f, $txt) === false) {
            $aviso = 'Não consegui gravar o arquivo com os dados da igreja. Confira a permissão da pasta _ezequias.';
            $tipo = 'erro';
        } else {
            if (function_exists('ez_esquecer_cache')) ez_esquecer_cache($f);
            $g = $novo;
            $aviso = 'Dados gravados. Para o nome novo aparecer nas telas, nos recibos e nos documentos, use o botão de reaplicar no fim da página.';
        }
    }
} elseif ($acao === 'reaplicar') {
    list($ok, $relato) = ez_atualizar(true);
    $aviso = $ok ? 'Reaplicado. Confira uma tela e um recibo para ver o nome novo.' : 'Não consegui reaplicar; veja o relato abaixo.';
    $tipo = $ok ? 'ok' : 'erro';
}

function h2($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); }
?><!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dados da igreja</title>
<style>
:root{--ind:#4f46e5;--bd:#e5e7eb;--tx:#1f2937;--mut:#6b7280;--bg:#f8fafc}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--tx);font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;font-size:15px;line-height:1.5}
.wrap{max-width:860px;margin:0 auto;padding:18px}
h1{font-size:21px;margin:0 0 4px}
.sub{color:var(--mut);font-size:13px;margin:0 0 16px}
.voltar{float:right;color:var(--ind);text-decoration:none;font-weight:600;font-size:14px}
.cartao{background:#fff;border:1px solid var(--bd);border-radius:14px;padding:18px;margin-bottom:16px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
.cartao h2{font-size:16px;margin:0 0 14px}
.linha{display:flex;gap:12px;flex-wrap:wrap}
.campo{flex:1 1 220px;min-width:170px;margin-bottom:12px}
.campo.largo{flex:1 1 100%}
.campo label{display:block;font-size:12px;font-weight:600;color:var(--mut);margin-bottom:4px;text-transform:uppercase;letter-spacing:.02em}
.campo input{width:100%;padding:9px 11px;border:1px solid var(--bd);border-radius:9px;font-size:14px;font-family:inherit}
.campo input:focus{outline:2px solid #c7d2fe;border-color:var(--ind)}
.dica{font-size:12px;color:var(--mut);margin-top:3px}
button{padding:9px 16px;border:0;border-radius:9px;background:var(--ind);color:#fff;font-size:14px;font-weight:600;cursor:pointer;font-family:inherit}
button.fraco{background:#fff;color:var(--tx);border:1px solid var(--bd)}
.aviso{padding:12px 14px;border-radius:10px;margin-bottom:16px;font-size:14px;border:1px solid}
.aviso.ok{background:#ecfdf5;border-color:#a7f3d0;color:#065f46}
.aviso.erro{background:#fef2f2;border-color:#fecaca;color:#991b1b}
.nota{background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;border-radius:10px;padding:12px 14px;font-size:13px;line-height:1.55}
.relato{background:#f8fafc;border:1px solid var(--bd);border-radius:10px;padding:12px;font-size:13px;margin-top:12px}
.relato li{margin-bottom:3px}
</style>
</head><body><div class="wrap">

<a class="voltar" href="../admin/index">&larr; Voltar</a>
<h1>Dados da igreja</h1>
<p class="sub">Nome, endereço e contato que o sistema usa nas telas, nos recibos, nas cartas e nos certificados.</p>

<?php if ($aviso): ?><div class="aviso <?= h2($tipo) ?>"><?= h2($aviso) ?></div><?php endif; ?>

<form method="post">
  <input type="hidden" name="acao" value="gravar">
  <div class="cartao">
    <h2>Identificação</h2>
    <div class="linha">
      <?php foreach (array('nome','nome_curto') as $k): $c = $campos[$k]; ?>
        <div class="campo largo"><label><?= h2($c[0]) ?><?= $c[2] ? ' *' : '' ?></label>
          <input type="text" name="<?= h2($k) ?>" value="<?= h2($g[$k] ?? '') ?>" placeholder="<?= h2($c[1]) ?>">
          <?php if ($k === 'nome_curto'): ?><div class="dica">O que aparece no alto das telas e no rodapé. Em branco, usa o nome completo.</div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="linha">
      <?php foreach (array('sigla','cidade','uf','cnpj') as $k): $c = $campos[$k]; ?>
        <div class="campo"><label><?= h2($c[0]) ?><?= $c[2] ? ' *' : '' ?></label>
          <input type="text" name="<?= h2($k) ?>" value="<?= h2($g[$k] ?? '') ?>" placeholder="<?= h2($c[1]) ?>"<?= $k === 'uf' ? ' maxlength="2"' : '' ?>>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="cartao">
    <h2>Endereço e contato</h2>
    <div class="linha">
      <div class="campo largo"><label>Endereço</label>
        <input type="text" name="endereco" value="<?= h2($g['endereco'] ?? '') ?>" placeholder="Rua, número - bairro"></div>
    </div>
    <div class="linha">
      <?php foreach (array('cep','email','telefone') as $k): $c = $campos[$k]; ?>
        <div class="campo"><label><?= h2($c[0]) ?></label>
          <input type="text" name="<?= h2($k) ?>" value="<?= h2($g[$k] ?? '') ?>" placeholder="<?= h2($c[1]) ?>"></div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="cartao">
    <h2>Endereços na internet</h2>
    <div class="linha">
      <?php foreach (array('host_sistema','host_ebd') as $k): $c = $campos[$k]; ?>
        <div class="campo"><label><?= h2($c[0]) ?></label>
          <input type="text" name="<?= h2($k) ?>" value="<?= h2($g[$k] ?? '') ?>" placeholder="<?= h2($c[1]) ?>"></div>
      <?php endforeach; ?>
    </div>
    <div class="dica">Só mexa aqui se a igreja trocou de domínio. Sem o https:// na frente.</div>
  </div>

  <p><button type="submit">Gravar os dados</button></p>
</form>

<div class="cartao">
  <h2>Aplicar nas telas e nos documentos</h2>
  <div class="nota">
    O nome da igreja fica escrito dentro dos arquivos do sistema desde a instalação — é o que faz o recibo,
    a carta e o certificado saírem com o nome certo sem consultar o banco toda vez.
    Por isso, depois de mudar os dados aqui, o sistema precisa gravá-los de novo nos arquivos.
    O botão abaixo baixa o pacote da versão atual e reaplica com os dados novos.
    Nada do banco de dados, das fotos ou dos anexos é tocado.
  </div>
  <form method="post" style="margin-top:12px" onsubmit="return confirm('Reaplicar os dados da igreja em todos os arquivos do sistema?')">
    <input type="hidden" name="acao" value="reaplicar">
    <button class="fraco" type="submit">Reaplicar nos arquivos</button>
  </form>
  <?php if ($relato): ?>
    <div class="relato"><ul><?php foreach ($relato as $r) echo '<li>' . h2($r) . '</li>'; ?></ul></div>
  <?php endif; ?>
</div>

</div></body></html>
