<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Demonstrativo financeiro para a contadora — somente o administrador geral
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(1);
if ((int)($_SESSION['nivelUsuario'] ?? 0) !== 1) { header('Location: ../verificaLogin'); exit; }
require_once __DIR__ . '/../_tema/componentes.php';
require_once __DIR__ . '/../_tema/demonstrativo.php';
dem_tabelas();
if (empty($_SESSION['dem_token'])) $_SESSION['dem_token'] = bin2hex(random_bytes(16));
$TOK = $_SESSION['dem_token'];

$ano = max(2000, min(2100, (int)($_REQUEST['ano'] ?? ((int)date('n') <= 2 ? date('Y') - 1 : date('Y')))));
$mes = max(0, min(12, (int)($_REQUEST['mes'] ?? 0)));
$aviso = ''; $erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals($TOK, (string)($_POST['tk'] ?? ''))) { $erro = 'A página expirou. Abra de novo e repita.'; }
  else {
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'mapa') {
      dem_mapa_salvar('E', (array)($_POST['mE'] ?? array()));
      dem_mapa_salvar('S', (array)($_POST['mS'] ?? array()));
      $aviso = 'Ligação dos códigos salva.';
    }
    if ($acao === 'config') {
      dem_cfg_set('nome', trim(mb_substr((string)($_POST['nome'] ?? ''), 0, 300, 'UTF-8')) ?: dem_nome_igreja());
      dem_cfg_set('sede', (int)($_POST['sede'] ?? 1));
      $cx = array_values(array_filter(array_map('intval', (array)($_POST['caixas'] ?? array()))));
      dem_cfg_set('caixas', $cx ? implode(',', $cx) : '');
      $modo = $_POST['saldo_modo'] ?? 'auto'; if (!in_array($modo, array('auto', 'lancado', 'calculado', 'manual'), true)) $modo = 'auto';
      dem_cfg_set('saldo_modo', $modo);
      $si = trim((string)($_POST['saldo_ini'] ?? ''));
      if ($si === '') dem_cfg_set('saldo_ini_' . $ano, '');
      else { $si = str_replace(array('R$', ' ', '.'), '', $si); $si = str_replace(',', '.', $si); if (is_numeric($si)) dem_cfg_set('saldo_ini_' . $ano, (string)round((float)$si, 2)); }
      $aviso = 'Configuração do demonstrativo salva.';
    }
    if ($acao === 'auto') {
      $em = trim((string)($_POST['email'] ?? ''));
      if ($em !== '' && !filter_var($em, FILTER_VALIDATE_EMAIL)) $erro = 'E-mail inválido.';
      else {
        dem_cfg_set('email', $em);
        dem_cfg_set('auto_anual', empty($_POST['auto_anual']) ? '0' : '1');
        dem_cfg_set('auto_mensal', empty($_POST['auto_mensal']) ? '0' : '1');
        dem_cfg_set('detalhar', empty($_POST['detalhar']) ? '0' : '1');
        dem_cfg_set('auto_dia', max(1, min(28, (int)($_POST['auto_dia'] ?? 10))));
        cfg_set('dem_auto_checado', ''); // confere de novo na próxima página aberta
        $aviso = 'Envio automático salvo.';
      }
    }
    if ($acao === 'smtp') {
      dem_cfg_set('smtp_host', trim((string)($_POST['smtp_host'] ?? '')));
      dem_cfg_set('smtp_porta', (int)($_POST['smtp_porta'] ?? 465));
      dem_cfg_set('smtp_usuario', trim((string)($_POST['smtp_usuario'] ?? '')));
      if (trim((string)($_POST['smtp_senha'] ?? '')) !== '') dem_cfg_set('smtp_senha', (string)$_POST['smtp_senha']);
      dem_cfg_set('smtp_remetente', trim((string)($_POST['smtp_remetente'] ?? '')) ?: '@@IGREJA_NOME_CURTO@@');
      $aviso = 'Dados de envio de e-mail salvos.';
    }
    if ($acao === 'enviar') {
      $para = trim((string)($_POST['para'] ?? dem_cfg('email', '')));
      @set_time_limit(120);
      list($ok, $msg) = dem_enviar_email($para, $ano, $mes, !empty($_POST['det']));
      dem_registrar($mes ? sprintf('%02d/%d', $mes, $ano) : (string)$ano, $para, $ok, $msg);
      if ($ok) $aviso = 'Demonstrativo enviado para ' . $para . '. Confira a caixa de entrada (e o spam).'; else $erro = $msg;
    }
  }
}

$D = dem_calcular($ano, $mes);
$codE = dem_codigos('E'); $codS = dem_codigos('S');
$ini = $D['ini']; $fim = $D['fim'];
$somaE = array(); foreach (tema_linhas("SELECT ent_idOperacao n, SUM(ent_valor) v FROM tb_entrada WHERE ent_data BETWEEN ? AND ?" . dem_sql_caixas('ent_idCaixa', dem_caixas()) . " GROUP BY n", array($ini, $fim)) as $r) $somaE[(int)$r['n']] = (float)$r['v'];
$somaS = array(); foreach (tema_linhas("SELECT sai_idOperacao n, SUM(sai_valor) v FROM tb_saida WHERE sai_data BETWEEN ? AND ?" . dem_sql_caixas('sai_idCaixa', dem_caixas()) . " GROUP BY n", array($ini, $fim)) as $r) $somaS[(int)$r['n']] = (float)$r['v'];
$naoConfirmados = 0; foreach (array_merge(array_values($codE), array_values($codS)) as $c) if (!$c['salvo']) $naoConfirmados++;
$congs = tema_linhas("SELECT idCongregacao, cong_nome FROM tb_congregacao ORDER BY idCongregacao");
$todosCaixas = tema_linhas("SELECT idCaixa, caixa_nome FROM tb_tipo_caixa ORDER BY idCaixa");
$cxSel = dem_caixas();
$envios = tema_linhas("SELECT * FROM tb_demonstrativo_envio ORDER BY ultima DESC LIMIT 12");
$S = dem_smtp();
$din = function ($v) { return number_format((float)$v, 2, ',', '.'); };
$q = function ($extra = array()) use ($ano, $mes) { return http_build_query(array_merge(array('ano' => $ano, 'mes' => $mes), $extra)); };

tema_inicio('Demonstrativo para a contadora');
include __DIR__ . '/Menu.php';
?>
<style>
.dm-tab{width:100%;border-collapse:collapse;font-size:13.5px;background:#fff}.dm-tab th,.dm-tab td{border:1px solid #d6dbe4;padding:6px 9px}.dm-tab th{background:#eef2f7;text-align:center;font-size:12px}.dm-tab td.n{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}.dm-tab tr.t td{font-weight:700;background:#f8fafc}
.dm-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;align-items:end}
.dm-ok{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:12px 14px;border-radius:12px;margin-bottom:16px}.dm-er{background:#fff1f2;border:1px solid #fecdd3;color:#9f1239;padding:12px 14px;border-radius:12px;margin-bottom:16px}
.dm-map{width:100%;border-collapse:collapse;font-size:13px}.dm-map td,.dm-map th{border-bottom:1px solid #eef2f7;padding:6px 8px;vertical-align:middle}.dm-map th{font-size:11.5px;color:#64748b;text-transform:uppercase;text-align:left}.dm-map select{max-width:290px}
.dm-sug{font-size:11px;background:#fef3c7;color:#92400e;border-radius:6px;padding:1px 6px;margin-left:6px;white-space:nowrap}
.dm-sp{height:22px}.dm-mini{font-size:12px;color:#64748b}
details.dm summary{cursor:pointer;font-weight:700;font-size:14px;padding:4px 0}
</style>
    <div class="content-wrapper">
      <section class="content-header"><h1>Demonstrativo financeiro <small>no modelo da contadora</small></h1></section>
      <section class="content tp">
        <?php if ($aviso) echo '<div class="dm-ok"><i class="fa fa-check-circle"></i> ' . tema_h($aviso) . '</div>'; ?>
        <?php if ($erro) echo '<div class="dm-er"><i class="fa fa-exclamation-triangle"></i> ' . tema_h($erro) . '</div>'; ?>
        <?php if ($naoConfirmados) echo '<div class="dm-er" style="background:#fffbeb;border-color:#fde68a;color:#92400e"><i class="fa fa-info-circle"></i> Há ' . $naoConfirmados . ' código(s) com a linha do demonstrativo apenas <b>sugerida</b> pelo sistema. Confira em "Ligação dos códigos" (mais abaixo) e clique em Salvar uma vez.</div>'; ?>

        <?php tema_card_ini('1. Gerar o demonstrativo', 'fa-file-pdf-o'); ?>
          <form method="get" class="dm-grid">
            <div class="form-group" style="margin:0"><label>Ano</label><select name="ano" class="form-control"><?php for ($a = (int)date('Y'); $a >= (int)date('Y') - 6; $a--) echo '<option' . ($a === $ano ? ' selected' : '') . '>' . $a . '</option>'; ?></select></div>
            <div class="form-group" style="margin:0"><label>Período</label><select name="mes" class="form-control"><option value="0">Ano inteiro (janeiro a dezembro)</option><?php for ($i = 1; $i <= 12; $i++) echo '<option value="' . $i . '"' . ($i === $mes ? ' selected' : '') . '>Só ' . tema_mes_nome($i) . '</option>'; ?></select></div>
            <div><button class="btn btn-default"><i class="fa fa-refresh"></i> Atualizar</button></div>
          </form>
          <div class="dm-sp"></div>
          <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px">
            <a class="btn btn-primary btn-lg" target="_blank" href="demonstrativo-pdf?<?= tema_h($q(array('det' => 1))) ?>"><i class="fa fa-file-pdf-o"></i> Ver / baixar PDF<?= $mes ? '' : ' (com os 12 meses)' ?></a>
            <?php if (!$mes) { ?><a class="btn btn-default btn-lg" target="_blank" href="demonstrativo-pdf?<?= tema_h($q(array('det' => 0))) ?>"><i class="fa fa-file-o"></i> PDF só do resumo do ano</a><?php } ?>
            <a class="btn btn-default btn-lg" href="demonstrativo-pdf?<?= tema_h($q(array('csv' => 1))) ?>"><i class="fa fa-file-excel-o"></i> Planilha (CSV)</a>
            <form method="post" style="display:inline" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').innerHTML='Enviando...'">
              <input type="hidden" name="tk" value="<?= $TOK ?>"><input type="hidden" name="acao" value="enviar"><input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="mes" value="<?= $mes ?>"><input type="hidden" name="det" value="1">
              <input type="hidden" name="para" value="<?= tema_h(dem_cfg('email', '')) ?>">
              <button class="btn btn-success btn-lg"<?= dem_cfg('email', '') ? '' : ' disabled title="Cadastre o e-mail no item 2"' ?>><i class="fa fa-envelope"></i> Enviar para <?= tema_h(dem_cfg('email', '') ?: 'meu e-mail') ?></button>
            </form>
          </div>
          <div style="max-width:780px">
            <div style="text-align:center;font-weight:800;font-size:15px">DEMONSTRATIVO FINANCEIRO</div>
            <div style="text-align:center;font-weight:700;margin-bottom:6px"><?= tema_h($D['periodo']) ?></div>
            <table class="dm-tab">
              <tr><th style="width:52%">RECEITAS</th><th>CRÉDITO</th><th>DÉBITO</th><th>SALDO</th></tr>
              <tr class="t"><td>Saldo do mês anterior:</td><td></td><td></td><td class="n"><?= $din($D['saldo_anterior']) ?></td></tr>
              <?php foreach ($D['receitas'] as $r) echo '<tr><td>' . tema_h($r[0]) . '</td><td class="n">' . ($r[1] ? $din($r[1]) : '-') . '</td><td></td><td></td></tr>'; ?>
              <tr class="t"><td>Total:</td><td class="n"><?= $din($D['total_receitas']) ?></td><td></td><td class="n"><?= $din($D['saldo_receitas']) ?></td></tr>
              <tr><th>DESPESAS</th><th>CRÉDITO</th><th>DÉBITO</th><th>SALDO</th></tr>
              <?php foreach ($D['despesas'] as $r) echo '<tr><td>' . tema_h($r[0]) . '</td><td></td><td class="n">' . ($r[1] ? $din($r[1]) : '-') . '</td><td></td></tr>'; ?>
              <tr class="t"><td>Total:</td><td></td><td class="n"><?= $din($D['total_despesas']) ?></td><td></td></tr>
              <tr class="t"><td>Saldo para o mês seguinte:</td><td></td><td></td><td class="n"><?= $din($D['saldo_final']) ?></td></tr>
            </table>
            <p class="dm-mini" style="margin-top:6px">Saldo do mês anterior: <?= tema_h($D['nota_saldo']) ?>.</p>
          </div>
        <?php tema_card_fim(); ?>
        <div class="dm-sp"></div>

        <?php tema_card_ini('2. Envio automático para o seu e-mail', 'fa-envelope-o'); ?>
          <form method="post">
            <input type="hidden" name="tk" value="<?= $TOK ?>"><input type="hidden" name="acao" value="auto"><input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="mes" value="<?= $mes ?>">
            <div class="dm-grid">
              <div class="form-group" style="margin:0"><label>Enviar para o e-mail</label><input type="email" name="email" class="form-control" value="<?= tema_h(dem_cfg('email', '')) ?>" placeholder="seu@email.com"></div>
              <div class="form-group" style="margin:0"><label>A partir do dia</label><input type="number" name="auto_dia" min="1" max="28" class="form-control" value="<?= (int)dem_cfg('auto_dia', '10') ?>"></div>
            </div>
            <label style="display:block;font-weight:500;margin-top:10px"><input type="checkbox" name="auto_anual" value="1"<?= dem_cfg('auto_anual', '1') === '1' ? ' checked' : '' ?>> Todo ano, em janeiro (a partir do dia acima), enviar o demonstrativo do ano anterior</label>
            <label style="display:block;font-weight:500"><input type="checkbox" name="auto_mensal" value="1"<?= dem_cfg('auto_mensal', '0') === '1' ? ' checked' : '' ?>> Também todo mês (a partir do dia acima), enviar o demonstrativo do mês anterior</label>
            <label style="display:block;font-weight:500"><input type="checkbox" name="detalhar" value="1"<?= dem_cfg('detalhar', '1') === '1' ? ' checked' : '' ?>> No anual, incluir uma página para cada mês</label>
            <p class="dm-mini">O sistema confere uma vez por dia, quando alguém usa o sistema, e envia sozinho. Você recebe o PDF e encaminha para a contadora pelo WhatsApp.</p>
            <button class="btn btn-primary"><i class="fa fa-save"></i> Salvar</button>
          </form>
          <?php if ($envios) { ?>
          <div class="dm-sp"></div><b>Últimos envios</b>
          <table class="dm-map" style="margin-top:6px"><tr><th>Quando</th><th>Período</th><th>Para</th><th>Resultado</th></tr>
          <?php foreach ($envios as $e) echo '<tr><td>' . date('d/m/Y H:i', strtotime($e['ultima'])) . '</td><td>' . tema_h($e['periodo']) . (strpos((string)$e['chave'], 'auto-') === 0 ? ' <span class="dm-mini">(automático)</span>' : '') . '</td><td>' . tema_h($e['para']) . '</td><td style="color:' . ($e['ok'] ? '#047857' : '#be123c') . '">' . tema_h($e['ok'] ? 'Enviado' : $e['msg']) . '</td></tr>'; ?>
          </table>
          <?php } ?>
        <?php tema_card_fim(); ?>
        <div class="dm-sp"></div>

        <?php tema_card_ini('3. Ligação dos códigos com as linhas do modelo', 'fa-link'); ?>
          <p class="dm-mini">Cada código de entrada e de saída do sistema cai em uma linha do demonstrativo. O sistema já sugeriu pelo nome do código; confira e salve. A coluna "valor" mostra quanto cada código somou no período escolhido acima (<?= tema_h($mes ? tema_mes_nome($mes) . '/' . $ano : (string)$ano) ?>). Entradas da congregação marcada como Sede vão para "– Sede"; as demais, para "– Congregações".</p>
          <form method="post">
            <input type="hidden" name="tk" value="<?= $TOK ?>"><input type="hidden" name="acao" value="mapa"><input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="mes" value="<?= $mes ?>">
            <details class="dm" open><summary>Códigos de ENTRADA (<?= count($codE) ?>)</summary>
            <table class="dm-map"><tr><th>Código</th><th>Descrição</th><th style="text-align:right">Valor</th><th>Linha do demonstrativo</th></tr>
            <?php foreach ($codE as $n => $c) { echo '<tr><td>' . $n . '</td><td>' . tema_h($c['descricao']) . '</td><td style="text-align:right">' . (isset($somaE[$n]) ? $din($somaE[$n]) : '<span class="dm-mini">—</span>') . '</td><td><select name="mE[' . $n . ']" class="form-control input-sm">';
              foreach (dem_linhas_receita() as $k => $l) echo '<option value="' . $k . '"' . ($k === $c['linha'] ? ' selected' : '') . '>' . tema_h($l) . '</option>';
              echo '</select>' . ($c['salvo'] ? '' : '<span class="dm-sug">sugerido</span>') . '</td></tr>'; } ?>
            </table></details>
            <div class="dm-sp"></div>
            <details class="dm" open><summary>Códigos de SAÍDA (<?= count($codS) ?>)</summary>
            <table class="dm-map"><tr><th>Código</th><th>Descrição</th><th style="text-align:right">Valor</th><th>Linha do demonstrativo</th></tr>
            <?php foreach ($codS as $n => $c) { echo '<tr><td>' . $n . '</td><td>' . tema_h($c['descricao']) . '</td><td style="text-align:right">' . (isset($somaS[$n]) ? $din($somaS[$n]) : '<span class="dm-mini">—</span>') . '</td><td><select name="mS[' . $n . ']" class="form-control input-sm">';
              foreach (dem_linhas_despesa() as $k => $l) echo '<option value="' . $k . '"' . ($k === $c['linha'] ? ' selected' : '') . '>' . tema_h($l) . '</option>';
              echo '</select>' . ($c['salvo'] ? '' : '<span class="dm-sug">sugerido</span>') . '</td></tr>'; } ?>
            </table></details>
            <div class="dm-sp"></div>
            <button class="btn btn-primary"><i class="fa fa-save"></i> Salvar a ligação dos códigos</button>
          </form>
        <?php tema_card_fim(); ?>
        <div class="dm-sp"></div>

        <?php tema_card_ini('4. Igreja, caixas e saldo inicial', 'fa-sliders'); ?>
          <form method="post">
            <input type="hidden" name="tk" value="<?= $TOK ?>"><input type="hidden" name="acao" value="config"><input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="mes" value="<?= $mes ?>">
            <div class="form-group"><label>Linha "NOME:" do demonstrativo</label><input name="nome" class="form-control" value="<?= tema_h(dem_nome_igreja()) ?>"></div>
            <div class="dm-grid">
              <div class="form-group" style="margin:0"><label>Qual congregação é a Sede?</label><select name="sede" class="form-control"><?php foreach ($congs as $c) echo '<option value="' . (int)$c['idCongregacao'] . '"' . ((int)$c['idCongregacao'] === dem_sede() ? ' selected' : '') . '>' . tema_h($c['cong_nome']) . '</option>'; ?></select></div>
              <div class="form-group" style="margin:0"><label>Saldo do mês anterior</label><select name="saldo_modo" class="form-control">
                <?php $mo = dem_cfg('saldo_modo', 'auto'); foreach (array('auto' => 'Automático (recomendado)', 'lancado' => 'Pelo lançamento "saldo anterior" da tesouraria', 'calculado' => 'Calculado por todo o histórico', 'manual' => 'Informado por mim (abaixo)') as $k => $l) echo '<option value="' . $k . '"' . ($k === $mo ? ' selected' : '') . '>' . $l . '</option>'; ?></select></div>
              <div class="form-group" style="margin:0"><label>Saldo em 01/01/<?= $ano ?> (opcional)</label><input name="saldo_ini" class="form-control" placeholder="ex.: 1.250,00" value="<?= dem_cfg('saldo_ini_' . $ano, '') !== '' ? $din(dem_cfg('saldo_ini_' . $ano, '')) : '' ?>"></div>
            </div>
            <p class="dm-mini">Automático: usa o saldo que você informar acima; se não houver, usa o lançamento de "saldo anterior" feito pela tesouraria no mês; se também não houver, calcula por todo o histórico.</p>
            <label>Caixas que entram no demonstrativo</label>
            <div><?php foreach ($todosCaixas as $c) echo '<label style="font-weight:500;margin-right:16px"><input type="checkbox" name="caixas[]" value="' . (int)$c['idCaixa'] . '"' . (in_array((int)$c['idCaixa'], $cxSel, true) ? ' checked' : '') . '> ' . tema_h($c['caixa_nome']) . '</label>'; ?></div>
            <p class="dm-mini">Já vêm marcados os caixas da igreja (sem o de missões e os dos departamentos, que são separados).</p>
            <button class="btn btn-primary"><i class="fa fa-save"></i> Salvar</button>
          </form>
        <?php tema_card_fim(); ?>
        <div class="dm-sp"></div>

        <?php tema_card_ini('5. E-mail que faz o envio', 'fa-paper-plane-o'); ?>
          <form method="post">
            <input type="hidden" name="tk" value="<?= $TOK ?>"><input type="hidden" name="acao" value="smtp"><input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="mes" value="<?= $mes ?>">
            <div class="dm-grid">
              <div class="form-group" style="margin:0"><label>Servidor SMTP</label><input name="smtp_host" class="form-control" value="<?= tema_h($S['host']) ?>" placeholder="smtp.titan.email"></div>
              <div class="form-group" style="margin:0"><label>Porta</label><input name="smtp_porta" type="number" class="form-control" value="<?= (int)$S['porta'] ?>"></div>
              <div class="form-group" style="margin:0"><label>Usuário (e-mail)</label><input name="smtp_usuario" class="form-control" value="<?= tema_h($S['usuario']) ?>"></div>
              <div class="form-group" style="margin:0"><label>Senha</label><input name="smtp_senha" type="password" class="form-control" placeholder="<?= $S['senha'] ? '•••••• (mantida)' : '' ?>" autocomplete="new-password"></div>
              <div class="form-group" style="margin:0"><label>Nome do remetente</label><input name="smtp_remetente" class="form-control" value="<?= tema_h($S['remetente']) ?>"></div>
            </div>
            <div class="dm-sp"></div>
            <button class="btn btn-default"><i class="fa fa-save"></i> Salvar</button>
          </form>
        <?php tema_card_fim(); ?>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
<?php tema_fim(); ?>
