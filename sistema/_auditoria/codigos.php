<?php
// Tela "Códigos por caixa" — o presidente escolhe quais códigos cada caixa usa. 06/11/2026.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (function_exists('verifica')) verifica();
@include_once __DIR__ . '/../_trava_mes.php';
require_once __DIR__ . '/base.php';
if ((int)($_SESSION['nivelUsuario'] ?? 0) !== 1) { http_response_code(403); echo 'Somente o administrador geral.'; exit; }
af_tabelas2(); $db = af_db();
$tk = function_exists('trava_token') ? trava_token() : '';
$msg = $_SESSION['__cc_msg'] ?? null; unset($_SESSION['__cc_msg']);
$caixas = af_caixas(); $cx = (int)($_REQUEST['cx'] ?? ($caixas[0]['idCaixa'] ?? 1));
$cxN = ''; foreach ($caixas as $c) if ((int)$c['idCaixa'] === $cx) $cxN = $c['caixa_nome'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (function_exists('trava_token_ok') && !trava_token_ok()) $_SESSION['__cc_msg'] = array('erro', 'A página ficou aberta muito tempo. Tente de novo.');
  else {
    $db->beginTransaction();
    $db->prepare("DELETE FROM tb_codigo_caixa WHERE cc_idCaixa = ?")->execute(array($cx));
    $ins = $db->prepare("INSERT IGNORE INTO tb_codigo_caixa (cc_tipo, cc_numero, cc_idCaixa) VALUES (?,?,?)"); $n = 0;
    if (empty($_POST['livre'])) foreach (array('e', 's') as $t) foreach ((array)($_POST[$t] ?? array()) as $num) { $ins->execute(array($t, (int)$num, $cx)); $n++; }
    $db->commit();
    $_SESSION['__cc_msg'] = array('ok', $n ? "Lista do caixa $cxN gravada: $n código(s)." : "Caixa $cxN sem lista: aceita todos os códigos.");
  }
  header('Location: codigos-por-caixa?cx=' . $cx); exit;
}
$selE = af_codigos_do_caixa('e', $cx); $selS = af_codigos_do_caixa('s', $cx); $semLista = !$selE && !$selS;
$hisE = af_codigos_historico('e', $cx); $hisS = af_codigos_historico('s', $cx);
$cods = array('e' => af_codigos('e'), 's' => af_codigos('s'));
?>
<!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8"><meta http-equiv="X-UA-Compatible" content="IE=edge"><title>Códigos por caixa - @@IGREJA_NOME_CURTO@@</title>
<meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
<link rel="stylesheet" href="../css/bootstrap.min.css"><link rel="stylesheet" href="../fa/css/font-awesome.min.css"><link rel="stylesheet" href="../css/AdminLTE.min.css"><link rel="stylesheet" href="../css/skin-red.css"><link rel="stylesheet" href="../css/style.css">
<link rel="shortcut icon" href="../img/favicon.png"><script src="../js/jquery.min.js"></script><script src="../js/bootstrap.min.js"></script>
<style>.cc{max-width:1100px}.cc-topo{background:linear-gradient(135deg,#1e293b,#334155);color:#fff;border-radius:16px;padding:18px 20px;margin:6px 0 14px}.cc-topo h3{margin:0;font-weight:800}.cc-topo p{margin:4px 0 0;opacity:.9}
.cc-card{background:#fff;border-radius:14px;padding:18px;margin-bottom:16px;box-shadow:0 1px 3px rgba(15,23,42,.08);border:1px solid #eef0f6}.cc-chips{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}.cc-chips a{padding:7px 12px;border-radius:999px;border:1px solid #cbd5e1;background:#fff;color:#0f172a;font-weight:700}.cc-chips a.on{background:#1e293b;color:#fff}
.cc-cols{display:grid;grid-template-columns:1fr 1fr;gap:16px}.cc-lista{max-height:460px;overflow:auto;border:1px solid #eef0f6;border-radius:10px;padding:6px 10px}.cc-lista label{display:flex;gap:8px;align-items:flex-start;font-weight:400;margin:0;padding:5px 0;border-bottom:1px dashed #f1f5f9}.cc-lista label.h{background:#f0fdf4}.cc-lista small{color:#16a34a;font-weight:700}
.cc-msg{padding:12px 14px;border-radius:10px;margin-bottom:14px;font-weight:600}.cc-msg.ok{background:#ecfdf5;color:#047857}.cc-msg.erro{background:#fef2f2;color:#b91c1c}@media(max-width:760px){.cc-cols{grid-template-columns:1fr}}</style></head>
<body class="hold-transition skin-red sidebar-mini"><div class="wrapper"><?php include __DIR__ . '/../admin/Menu.php'; ?>
<div class="content-wrapper"><section class="content cc">
  <div class="cc-topo"><h3><i class="fa fa-tags"></i> Códigos por caixa</h3><p>Escolha quais códigos cada caixa usa. Lançamento com código fora da lista aparece nos alertas da Auditoria financeira. Caixa sem lista aceita todos.</p></div>
  <?php if ($msg) { ?><div class="cc-msg <?= $msg[0] === 'ok' ? 'ok' : 'erro' ?>"><?= af_h($msg[1]) ?></div><?php } ?>
  <div class="cc-chips"><?php foreach ($caixas as $c) { $tem = (int)$db->query("SELECT COUNT(*) FROM tb_codigo_caixa WHERE cc_idCaixa = " . (int)$c['idCaixa'])->fetchColumn(); ?><a class="<?= (int)$c['idCaixa'] === $cx ? 'on' : '' ?>" href="codigos-por-caixa?cx=<?= (int)$c['idCaixa'] ?>"><?= af_h($c['caixa_nome']) ?><?= $tem ? ' ✓' : '' ?></a><?php } ?></div>
  <form method="post" class="cc-card"><input type="hidden" name="tk" value="<?= af_h($tk) ?>"><input type="hidden" name="cx" value="<?= $cx ?>">
    <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;align-items:center"><h4 style="margin:0;font-weight:800">Caixa: <?= af_h($cxN) ?> <?= $semLista ? '<small style="color:#64748b">(sem lista — aceita todos)</small>' : '' ?></h4>
      <div><button type="button" class="btn btn-default" id="ccSug"><i class="fa fa-magic"></i> Marcar os usados nos últimos 24 meses</button> <button type="button" class="btn btn-default" id="ccLimpa">Desmarcar todos</button></div></div>
    <p style="color:#16a34a;font-size:13px;margin:8px 0">Em verde: códigos que este caixa usou nos últimos 24 meses.</p>
    <div class="cc-cols">
    <?php foreach (array('e' => 'Entradas', 's' => 'Saídas') as $t => $rot) { $sel = $t === 'e' ? $selE : $selS; $his = $t === 'e' ? $hisE : $hisS; ?>
      <div><b><?= $rot ?></b><div class="cc-lista"><?php foreach ($cods[$t] as $c) { $n = (int)$c['num']; $h = in_array($n, $his, true); ?>
        <label class="<?= $h ? 'h' : '' ?>"><input type="checkbox" name="<?= $t ?>[]" value="<?= $n ?>" data-h="<?= $h ? 1 : 0 ?>"<?= in_array($n, $sel, true) ? ' checked' : '' ?>> <span><?= $n ?> · <?= af_h($c['descr']) ?><?= $h ? ' <small>usado</small>' : '' ?></span></label><?php } ?></div></div>
    <?php } ?></div>
    <div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap"><button class="btn btn-success"><i class="fa fa-check"></i> Gravar lista deste caixa</button>
      <button class="btn btn-default" name="livre" value="1" onclick="return confirm('Tirar a lista deste caixa (aceitar todos os códigos)?')">Sem lista (aceitar todos)</button></div>
  </form>
</section></div><?php @include __DIR__ . '/../admin/rodape.php'; ?></div>
<script>
document.getElementById('ccSug').onclick=function(){document.querySelectorAll('.cc-lista input').forEach(function(i){ if(i.getAttribute('data-h')==='1') i.checked=true; });};
document.getElementById('ccLimpa').onclick=function(){document.querySelectorAll('.cc-lista input').forEach(function(i){ i.checked=false; });};
</script></body></html>
