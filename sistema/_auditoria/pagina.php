<?php
// Tela "Auditoria financeira" — só o administrador geral. 06/11/2026.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (function_exists('verifica')) verifica();
@include_once __DIR__ . '/../_trava_mes.php';
require_once __DIR__ . '/base.php';
$uid = (int)($_SESSION['idUsuario'] ?? 0); $niv = (int)($_SESSION['nivelUsuario'] ?? 0); $unome = (string)($_SESSION['nomeUsuario'] ?? '');
if (!$uid) { header('Location: ../login'); exit; }
if ($niv !== 1) { http_response_code(403); echo 'Somente o administrador geral.'; exit; }
af_tabelas();
$db = af_db();
$hoje = function_exists('trava_hoje') ? trava_hoje() : date('Y-m-d');
$aba = in_array($_GET['aba'] ?? '', array('fechamento', 'alteracoes', 'alertas', 'banco', 'codigos', 'logins'), true) ? $_GET['aba'] : 'fechamento';
af_tabelas3();
$dAnt = new DateTime(substr($hoje, 0, 7) . '-01'); $dAnt->modify('-1 day');
$ano = (int)($_REQUEST['ano'] ?? $dAnt->format('Y')); $mes = (int)($_REQUEST['mes'] ?? $dAnt->format('m'));
if ($mes < 1 || $mes > 12 || $ano < 2015 || $ano > 2100) { $ano = (int)$dAnt->format('Y'); $mes = (int)$dAnt->format('m'); }
$tk = function_exists('trava_token') ? trava_token() : '';
$msg = $_SESSION['__af_msg'] ?? null; unset($_SESSION['__af_msg']);
$mesAberto = sprintf('%04d-%02d', $ano, $mes) >= substr($hoje, 0, 7);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['acao'] ?? '', array('limite', 'banco'), true)) {
  $okTk = function_exists('trava_token_ok') ? trava_token_ok() : true;
  if (!$okTk) { $_SESSION['__af_msg'] = array('erro', 'A página ficou aberta muito tempo. Tente de novo.'); header('Location: auditoria-financeira'); exit; }
  $num = function ($v) { $v = trim(str_replace(array('R$', ' '), '', (string)$v)); if ($v === '') return 0.0; if (strpos($v, ',') !== false) $v = str_replace(',', '.', str_replace('.', '', $v)); return is_numeric($v) ? round((float)$v, 2) : 0.0; };
  if ($_POST['acao'] === 'limite') { $l = max(0, $num($_POST['limite'] ?? '300')); af_config_grava('limite_comprovante', $l); $_SESSION['__af_msg'] = array('ok', 'Saídas a partir de ' . af_moeda($l) . ' precisam de comprovante.'); header('Location: auditoria-financeira?aba=alertas'); exit; }
  $cx = (int)($_POST['cx'] ?? 0); $foto = af_foto_caixa($cx, $ano, $mes); $arq = null;
  if (!empty($_FILES['extrato']['tmp_name']) && is_uploaded_file($_FILES['extrato']['tmp_name'])) {
    $ext = strtolower(pathinfo((string)$_FILES['extrato']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, array('pdf', 'jpg', 'jpeg', 'png', 'webp'), true) && $_FILES['extrato']['size'] <= 10 * 1024 * 1024) {
      $arq = 'extrato_' . $ano . sprintf('%02d', $mes) . '_cx' . $cx . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
      if (!move_uploaded_file($_FILES['extrato']['tmp_name'], af_pasta_arquivos() . '/' . $arq)) $arq = null;
    }
  }
  $ant = $db->prepare("SELECT co_arquivo FROM tb_conciliacao WHERE co_ano = ? AND co_mes = ? AND co_idCaixa = ?"); $ant->execute(array($ano, $mes, $cx)); $ant = $ant->fetchColumn();
  $db->prepare("REPLACE INTO tb_conciliacao (co_ano, co_mes, co_idCaixa, co_banco, co_especie, co_sistema, co_obs, co_arquivo, co_idUsuario, co_nomeUsuario, co_quando) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())")->execute(array($ano, $mes, $cx, $num($_POST['banco'] ?? ''), $num($_POST['especie'] ?? ''), $foto['fim'], trim((string)($_POST['obs'] ?? '')), $arq ?: ($ant ?: null), $uid, $unome));
  $dif = round($num($_POST['banco'] ?? '') + $num($_POST['especie'] ?? '') - $foto['fim'], 2);
  $_SESSION['__af_msg'] = abs($dif) < 0.005 ? array('ok', 'Conferência gravada: o banco bate com o sistema.') : array('erro', 'Conferência gravada com diferença de ' . af_moeda($dif) . ' — confira com o tesoureiro.');
  header('Location: auditoria-financeira?aba=banco&ano=' . $ano . '&mes=' . $mes); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['extrato'])) {
  $st = $db->prepare("SELECT co_arquivo FROM tb_conciliacao WHERE idConc = ?"); $st->execute(array((int)$_GET['extrato'])); $a = basename((string)$st->fetchColumn()); $f = af_pasta_arquivos() . '/' . $a;
  if ($a && is_file($f)) { $mime = function_exists('mime_content_type') ? mime_content_type($f) : 'application/octet-stream'; header('Content-Type: ' . $mime); header('Content-Disposition: inline; filename="' . $a . '"'); header('X-Content-Type-Options: nosniff'); readfile($f); exit; }
  http_response_code(404); echo 'Arquivo não encontrado.'; exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'fechar') {
  $okTk = function_exists('trava_token_ok') ? trava_token_ok() : true;
  $ult = af_ultimo_fechamento($ano, $mes); $obs = trim((string)($_POST['obs'] ?? ''));
  if (!$okTk) $_SESSION['__af_msg'] = array('erro', 'A página ficou aberta muito tempo. Tente de novo.');
  elseif ($mesAberto) $_SESSION['__af_msg'] = array('erro', 'Só dá para fechar um mês que já terminou.');
  elseif ($ult && mb_strlen($obs) < 5) $_SESSION['__af_msg'] = array('erro', 'Este mês já foi fechado. Para fechar de novo (nova versão), escreva o motivo.');
  else {
    $foto = af_foto_mes($ano, $mes); $h = af_hash_mes($foto); $v = $ult ? (int)$ult['fc_versao'] + 1 : 1;
    $db->prepare("INSERT INTO tb_fechamento (fc_ano, fc_mes, fc_versao, fc_dados, fc_hash, fc_idUsuario, fc_nomeUsuario, fc_quando, fc_obs) VALUES (?,?,?,?,?,?,?,NOW(),?)")->execute(array($ano, $mes, $v, json_encode($foto, JSON_UNESCAPED_UNICODE), $h, $uid, $unome, $obs));
    $_SESSION['__af_msg'] = array('ok', af_mes_nome($mes) . '/' . $ano . ' fechado (versão ' . $v . '). Código de conferência: ' . strtoupper(substr($h, 0, 12)) . '.');
  }
  header('Location: auditoria-financeira?aba=fechamento&ano=' . $ano . '&mes=' . $mes); exit;
}

$codE = array(); $codS = array();
try { foreach ($db->query("SELECT codE_numero, codE_descricao FROM tb_codigo_entrada") as $r) $codE[(int)$r['codE_numero']] = $r['codE_descricao']; foreach ($db->query("SELECT codS_numero, codS_descricao FROM tb_codigo_saida") as $r) $codS[(int)$r['codS_numero']] = $r['codS_descricao']; } catch (Throwable $e) { }
$cxNome = array(); foreach (af_caixas() as $c) $cxNome[(int)$c['idCaixa']] = $c['caixa_nome'];

/* ---------- termo de fechamento para imprimir ---------- */
if (!empty($_GET['imprimir'])) {
  $f = af_ultimo_fechamento($ano, $mes); if (!$f) { echo 'Mês não fechado.'; exit; }
  $foto = json_decode($f['fc_dados'], true); ?>
<!DOCTYPE html><html lang="pt-br"><head><meta charset="utf-8"><title>Termo de fechamento <?= af_h(af_mes_nome($mes) . '/' . $ano) ?></title><meta name="viewport" content="width=device-width, initial-scale=1">
<style>body{font-family:Arial,Helvetica,sans-serif;color:#0f172a;margin:0}.pg{max-width:900px;margin:0 auto;padding:24px}h1{font-size:18px;margin:0}h2{font-size:15px;margin:4px 0 14px;color:#334155;font-weight:600}table{width:100%;border-collapse:collapse;font-size:13px}td,th{padding:7px 8px;border-bottom:1px solid #e2e8f0;text-align:left}th{background:#f1f5f9;font-size:12px;text-transform:uppercase}.v{text-align:right;white-space:nowrap}.cod{font-family:monospace;font-size:15px;letter-spacing:.08em;background:#f8fafc;border:1px solid #e2e8f0;padding:8px 12px;border-radius:8px;display:inline-block}.ass{display:grid;grid-template-columns:repeat(3,1fr);gap:28px 20px;margin-top:56px}.ass div{border-top:1px solid #0f172a;text-align:center;padding-top:6px;font-size:12px}.bt{position:fixed;right:16px;top:16px}.bt button{padding:10px 16px;border-radius:10px;border:0;background:#0f766e;color:#fff;font-weight:700}@media print{.bt{display:none}.pg{padding:0}}</style></head>
<body><div class="bt"><button onclick="window.print()">Imprimir / salvar PDF</button></div><div class="pg">
<h1>@@IGREJA_NOME@@</h1><h2>Termo de fechamento financeiro · <?= af_h(af_mes_nome($mes) . ' de ' . $ano) ?> · versão <?= (int)$f['fc_versao'] ?></h2>
<table><tr><th>Caixa</th><th class="v">Saldo inicial</th><th class="v">Entradas</th><th class="v">Saídas</th><th class="v">Saldo final</th><th class="v">Lançamentos</th></tr>
<?php foreach ($foto as $cx => $c) { if (!$c['e'] && !$c['s'] && abs($c['ini']) < 0.005) continue; ?><tr><td><?= af_h($c['nome']) ?></td><td class="v"><?= af_moeda($c['ini']) ?></td><td class="v"><?= af_moeda($c['te']) ?></td><td class="v"><?= af_moeda($c['ts']) ?></td><td class="v"><b><?= af_moeda($c['fim']) ?></b></td><td class="v"><?= count($c['e']) + count($c['s']) ?></td></tr><?php } ?>
</table>
<p style="margin-top:18px">Código de conferência deste fechamento: <span class="cod"><?= af_h(strtoupper(implode(' ', str_split(substr($f['fc_hash'], 0, 16), 4)))) ?></span></p>
<p style="font-size:12px;color:#475569">Fechado em <?= af_h(af_br($f['fc_quando'])) ?> por <?= af_h($f['fc_nomeUsuario']) ?>.<?= $f['fc_obs'] !== '' && $f['fc_obs'] !== null ? ' Observação: ' . af_h($f['fc_obs']) : '' ?> Se qualquer lançamento deste mês for incluído, alterado ou excluído depois desta data, o sistema mostra a diferença em Auditoria financeira.</p>
<div class="ass"><div>Tesoureiro(a)</div><div>Pastor Presidente</div><div>1º Conselheiro Fiscal</div><div>2º Conselheiro Fiscal</div><div>3º Conselheiro Fiscal</div></div></div></body></html>
<?php exit; }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8"><meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Auditoria financeira - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css"><link rel="stylesheet" href="../fa/css/font-awesome.min.css"><link rel="stylesheet" href="../css/AdminLTE.min.css"><link rel="stylesheet" href="../css/skin-red.css"><link rel="stylesheet" href="../css/style.css">
  <link rel="shortcut icon" href="../img/favicon.png">
  <script src="../js/jquery.min.js"></script><script src="../js/bootstrap.min.js"></script>
  <style>
    .af{max-width:1150px}.af-topo{background:linear-gradient(135deg,#1e293b,#334155);color:#fff;border-radius:16px;padding:18px 20px;margin:6px 0 14px;display:flex;gap:14px;align-items:center}
    .af-topo .ic{width:52px;height:52px;border-radius:14px;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;font-size:24px;flex:0 0 auto}.af-topo h3{margin:0;font-weight:800}.af-topo p{margin:4px 0 0;opacity:.9}
    .af-abas{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}.af-abas a{padding:8px 14px;border-radius:999px;background:#fff;border:1px solid #cbd5e1;color:#0f172a;font-weight:700}.af-abas a.on{background:#1e293b;color:#fff;border-color:#1e293b}
    .af-card{background:#fff;border-radius:14px;padding:18px;margin-bottom:16px;box-shadow:0 1px 3px rgba(15,23,42,.08);border:1px solid #eef0f6}
    .af-msg{padding:12px 14px;border-radius:10px;margin-bottom:14px;font-weight:600}.af-msg.ok{background:#ecfdf5;color:#047857}.af-msg.erro{background:#fef2f2;color:#b91c1c}
    .af-tab{width:100%;border-collapse:collapse;font-size:13.5px}.af-tab th{background:#f8fafc;color:#475569;font-size:12px;text-transform:uppercase}.af-tab th,.af-tab td{padding:7px 8px;border-bottom:1px solid #eef0f6;vertical-align:top}.af-tab .v{text-align:right;white-space:nowrap}
    .tag{display:inline-block;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:700}.tag.ok{background:#dcfce7;color:#166534}.tag.er{background:#fee2e2;color:#991b1b}.tag.am{background:#fef9c3;color:#854d0e}.tag.ci{background:#e2e8f0;color:#334155}.tag.az{background:#dbeafe;color:#1e40af}
    .af-meses{display:flex;gap:6px;flex-wrap:wrap}.af-meses a{padding:6px 10px;border-radius:10px;border:1px solid #e2e8f0;font-size:13px;color:#0f172a;background:#f8fafc}.af-meses a.on{outline:2px solid #1e293b}
    .af-meses a.ok{background:#ecfdf5;border-color:#a7f3d0}.af-meses a.er{background:#fef2f2;border-color:#fecaca}
    .af-dif{font-size:12.5px;color:#334155}.af-dif del{color:#b91c1c}.af-dif ins{color:#047857;text-decoration:none;font-weight:700}
    .af-barra{display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end}.af-barra label{font-size:12px;color:#475569;margin:0;display:block}
  </style>
</head>
<body class="hold-transition skin-red sidebar-mini"><div class="wrapper">
  <?php include __DIR__ . '/../admin/Menu.php'; ?>
  <div class="content-wrapper"><section class="content af">
    <div class="af-topo"><div class="ic"><i class="fa fa-shield"></i></div><div><h3>Auditoria financeira</h3>
      <p>Tudo o que entra, muda ou sai dos lançamentos fica registrado, inclusive pelas telas antigas. Cada mês fechado guarda uma fotografia dos saldos: se alguém mexer depois, aparece aqui.</p></div></div>
    <?php if ($msg) { ?><div class="af-msg <?= $msg[0] === 'ok' ? 'ok' : 'erro' ?>"><?= af_h($msg[1]) ?></div><?php } ?>
    <?php if (!af_gatilhos_ativos()) { ?><div class="af-msg erro">O registro automático no banco não está ativo (o servidor não permitiu criar os gatilhos). O fechamento do mês continua funcionando e mostra qualquer mudança depois do fechamento.</div><?php } ?>
    <div class="af-abas">
      <a href="auditoria-financeira?aba=fechamento" class="<?= $aba === 'fechamento' ? 'on' : '' ?>"><i class="fa fa-lock"></i> Fechamento do mês</a>
      <a href="auditoria-financeira?aba=alteracoes" class="<?= $aba === 'alteracoes' ? 'on' : '' ?>"><i class="fa fa-history"></i> Alterações e exclusões</a>
      <a href="auditoria-financeira?aba=alertas" class="<?= $aba === 'alertas' ? 'on' : '' ?>"><i class="fa fa-bell"></i> Alertas</a>
      <a href="auditoria-financeira?aba=banco" class="<?= $aba === 'banco' ? 'on' : '' ?>"><i class="fa fa-university"></i> Banco</a>
      <a href="auditoria-financeira?aba=codigos" class="<?= $aba === 'codigos' ? 'on' : '' ?>"><i class="fa fa-tags"></i> Códigos</a>
      <a href="auditoria-financeira?aba=logins" class="<?= $aba === 'logins' ? 'on' : '' ?>"><i class="fa fa-users"></i> Logins</a>
    </div>
<?php if ($aba === 'fechamento') {
  // situação dos últimos 12 meses
  $lista = array(); $d = new DateTime(substr($hoje, 0, 7) . '-01');
  for ($i = 0; $i < 12; $i++) { $d->modify('-1 month'); $a = (int)$d->format('Y'); $m = (int)$d->format('m'); $u = af_ultimo_fechamento($a, $m);
    $st = 'aberto'; if ($u) { $st = af_hash_mes(af_foto_mes($a, $m)) === $u['fc_hash'] ? 'ok' : 'er'; } $lista[] = array($a, $m, $st); }
  $ult = af_ultimo_fechamento($ano, $mes); $agora = af_foto_mes($ano, $mes);
  $guard = $ult ? json_decode($ult['fc_dados'], true) : null; $difs = $guard ? af_diferencas($guard, $agora) : array(); ?>
    <div class="af-card"><b>Últimos 12 meses</b> <small style="color:#64748b">— verde: fechado e conferindo · vermelho: mexeram depois do fechamento · cinza: ainda não fechado</small>
      <div class="af-meses" style="margin-top:8px"><?php foreach (array_reverse($lista) as $l) { ?><a class="<?= $l[2] === 'ok' ? 'ok' : ($l[2] === 'er' ? 'er' : '') ?> <?= $l[0] === $ano && $l[1] === $mes ? 'on' : '' ?>" href="auditoria-financeira?aba=fechamento&ano=<?= $l[0] ?>&mes=<?= $l[1] ?>"><?= af_h(mb_substr(af_mes_nome($l[1]), 0, 3)) ?>/<?= substr((string)$l[0], 2) ?> <?= $l[2] === 'ok' ? '✓' : ($l[2] === 'er' ? '⚠' : '') ?></a><?php } ?></div></div>
    <div class="af-card">
      <h4 style="margin-top:0;font-weight:800"><?= af_h(af_mes_nome($mes) . ' de ' . $ano) ?>
        <?php if (!$ult) { ?><span class="tag ci">não fechado</span><?php } elseif (!$difs) { ?><span class="tag ok">fechado · confere</span><?php } else { ?><span class="tag er">fechado · <?= count($difs) ?> mudança(s) depois do fechamento</span><?php } ?></h4>
      <?php if ($ult) { ?><p style="color:#475569">Versão <?= (int)$ult['fc_versao'] ?>, fechada em <?= af_h(af_br($ult['fc_quando'])) ?> por <?= af_h($ult['fc_nomeUsuario']) ?>. Código de conferência: <b><?= af_h(strtoupper(substr($ult['fc_hash'], 0, 12))) ?></b>. <a target="_blank" href="auditoria-financeira?imprimir=1&ano=<?= $ano ?>&mes=<?= $mes ?>"><i class="fa fa-print"></i> Imprimir termo de fechamento</a></p><?php } ?>
      <p><a class="btn btn-primary" target="_blank" href="pacote-conselho?ano=<?= $ano ?>&mes=<?= $mes ?>"><i class="fa fa-book"></i> Relatório completo do Conselho — <?= af_h(af_mes_nome($mes) . '/' . $ano) ?></a></p>
      <div class="table-responsive"><table class="af-tab"><tr><th>Caixa</th><th class="v">Saldo inicial</th><th class="v">Entradas</th><th class="v">Saídas</th><th class="v">Saldo final</th><th class="v">Lançamentos</th><?php if ($guard) { ?><th class="v">No fechamento</th><?php } ?></tr>
      <?php foreach ($agora as $cx => $c) { if (!$c['e'] && !$c['s'] && abs($c['ini']) < 0.005 && !isset($guard[$cx])) continue; $g = $guard[$cx] ?? null; ?>
        <tr><td><?= af_h($c['nome']) ?></td><td class="v"><?= af_moeda($c['ini']) ?></td><td class="v"><?= af_moeda($c['te']) ?></td><td class="v"><?= af_moeda($c['ts']) ?></td><td class="v"><b><?= af_moeda($c['fim']) ?></b></td><td class="v"><?= count($c['e']) + count($c['s']) ?></td>
        <?php if ($guard) { ?><td class="v"><?= $g ? (abs($g['fim'] - $c['fim']) < 0.005 && af_hash_caixa($g) === af_hash_caixa($c) ? '<span class="tag ok">igual</span>' : '<span class="tag er">era ' . af_moeda($g['fim']) . '</span>') : '<span class="tag er">não existia</span>' ?></td><?php } ?></tr>
      <?php } ?></table></div>
      <?php if ($difs) { ?><h4 style="font-weight:800;color:#b91c1c;margin-top:18px">O que mudou depois do fechamento</h4>
        <table class="af-tab"><tr><th>Caixa</th><th>Lançamento</th><th>O que houve</th><th>Antes</th><th>Agora</th></tr>
        <?php foreach ($difs as $x) { $fmt = function ($l) { return $l ? af_br($l['d']) . ' · ' . $l['op'] . ' · ' . af_moeda($l['v']) . '<br><small>' . af_h($l['n']) . '</small>' : '—'; }; ?>
          <tr><td><?= af_h($x['cx']) ?></td><td><?= af_h($x['tipo']) ?> nº <?= (int)$x['id'] ?></td><td><span class="tag <?= $x['o'] === 'alterado' ? 'am' : 'er' ?>"><?= af_h($x['o']) ?></span></td><td><?= $fmt($x['antes']) ?></td><td><?= $fmt($x['agora']) ?></td></tr>
        <?php } ?></table><p style="color:#475569;font-size:13px">Quem fez cada mudança aparece na aba "Alterações e exclusões".</p><?php } ?>
      <?php if (!$mesAberto) { ?>
        <form method="post" style="margin-top:14px" onsubmit="return confirm('Fechar <?= af_h(af_mes_nome($mes) . '/' . $ano) ?> e guardar a fotografia dos saldos?')"><input type="hidden" name="tk" value="<?= af_h($tk) ?>"><input type="hidden" name="acao" value="fechar"><input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="mes" value="<?= $mes ?>">
          <div class="af-barra"><div style="flex:1;min-width:240px"><label><?= $ult ? 'Motivo para fechar de novo (obrigatório)' : 'Observação (opcional)' ?></label><input type="text" name="obs" class="form-control" maxlength="300" <?= $ult ? 'required' : '' ?> placeholder="<?= $ult ? 'Ex.: correção aprovada do lançamento 1108' : 'Ex.: conferido com o extrato do banco' ?>"></div>
          <button class="btn <?= $ult ? 'btn-warning' : 'btn-success' ?>"><i class="fa fa-lock"></i> <?= $ult ? 'Fechar de novo (versão ' . ((int)$ult['fc_versao'] + 1) . ')' : 'Fechar o mês e guardar a fotografia' ?></button></div></form>
      <?php } else { ?><p style="color:#64748b;margin-top:12px">Este mês ainda está em andamento; o fechamento fica disponível quando ele terminar.</p><?php } ?>
    </div>
<?php } elseif ($aba === 'alteracoes') {
  $de = preg_match('#^\d{4}-\d{2}-\d{2}$#', $_GET['de'] ?? '') ? $_GET['de'] : date('Y-m-d', strtotime($hoje . ' -60 days'));
  $ate = preg_match('#^\d{4}-\d{2}-\d{2}$#', $_GET['ate'] ?? '') ? $_GET['ate'] : $hoje;
  $ac = in_array($_GET['ac'] ?? '', array('incluiu', 'alterou', 'excluiu'), true) ? $_GET['ac'] : '';
  $sql = "SELECT * FROM tb_aud_lanc WHERE al_quando BETWEEN ? AND ?" . ($ac ? " AND al_acao = " . $db->quote($ac) : " AND al_acao <> 'incluiu'") . " ORDER BY al_quando DESC LIMIT 400";
  $st = $db->prepare($sql); $st->execute(array(af_utc($de . ' 00:00:00'), af_utc($ate . ' 23:59:59') . '.999999')); $regs = $st->fetchAll();
  $iniMesAtual = substr($hoje, 0, 7) . '-01';
  $rotCampo = array('ent_valor' => 'Valor', 'sai_valor' => 'Valor', 'ent_data' => 'Data', 'sai_data' => 'Data', 'ent_nomeContribuinte' => 'Nome', 'sai_nomeRecebedor' => 'Recebedor', 'ent_idOperacao' => 'Código', 'sai_idOperacao' => 'Código', 'ent_idCaixa' => 'Caixa', 'sai_idCaixa' => 'Caixa', 'ent_idCongregacao' => 'Congregação', 'sai_idCongregacao' => 'Congregação', 'ent_idMembro' => 'Membro'); ?>
    <div class="af-card">
      <form method="get" class="af-barra"><input type="hidden" name="aba" value="alteracoes">
        <div><label>De</label><input type="date" name="de" value="<?= af_h($de) ?>" class="form-control"></div><div><label>Até</label><input type="date" name="ate" value="<?= af_h($ate) ?>" class="form-control"></div>
        <div><label>Tipo</label><select name="ac" class="form-control"><option value="">Alterações e exclusões</option><option value="excluiu"<?= $ac === 'excluiu' ? ' selected' : '' ?>>Só exclusões (arquivo permanente)</option><option value="alterou"<?= $ac === 'alterou' ? ' selected' : '' ?>>Só alterações</option><option value="incluiu"<?= $ac === 'incluiu' ? ' selected' : '' ?>>Inclusões</option></select></div>
        <button class="btn btn-default"><i class="fa fa-search"></i> Ver</button></form>
      <div class="table-responsive" style="margin-top:12px"><table class="af-tab"><tr><th>Quando</th><th>Quem</th><th>Lançamento</th><th>O que mudou</th></tr>
      <?php foreach ($regs as $r) { $an = json_decode((string)$r['al_antes'], true) ?: array(); $dp = json_decode((string)$r['al_depois'], true) ?: array(); $base = $an ?: $dp; $p = $r['al_tabela'] === 'entrada' ? 'ent' : 'sai';
        $dataL = (string)($base[$p . '_data'] ?? ''); $fechado = $dataL !== '' && $dataL < $iniMesAtual; $cx = (int)($base[$p . '_idCaixa'] ?? 0); $op = (int)($base[$p . '_idOperacao'] ?? 0);
        $nomeL = $base[$p === 'ent' ? 'ent_nomeContribuinte' : 'sai_nomeRecebedor'] ?? ''; ?>
        <tr><td style="white-space:nowrap"><?= af_h(af_local($r['al_quando'])) ?></td>
          <td><?= $r['al_nomeUsuario'] ? af_h($r['al_nomeUsuario']) : '<span class="tag am">não identificado</span>' ?><?php if ($r['al_tela']) { ?><br><small style="color:#64748b"><?= af_h(mb_substr($r['al_tela'], 0, 60)) ?></small><?php } ?></td>
          <td><?= $r['al_tabela'] === 'entrada' ? 'Entrada' : 'Saída' ?> nº <?= (int)$r['al_idLanc'] ?> · <?= af_h($cxNome[$cx] ?? ('caixa ' . $cx)) ?><br><small><?= af_h(af_br($dataL)) ?> · <?= $op ?> <?= af_h(($r['al_tabela'] === 'entrada' ? $codE : $codS)[$op] ?? '') ?></small><br><small><?= af_h($nomeL) ?></small>
            <?php if ($fechado && $r['al_acao'] !== 'incluiu') { ?><br><span class="tag er">mês fechado</span><?php } ?></td>
          <td class="af-dif"><?php if ($r['al_acao'] === 'excluiu') { ?><span class="tag er">EXCLUÍDO</span> valor era <b><?= af_moeda($an[$p . '_valor'] ?? 0) ?></b> (guardado aqui para sempre)
            <?php } elseif ($r['al_acao'] === 'incluiu') { ?><span class="tag az">incluído</span> <?= af_moeda($dp[$p . '_valor'] ?? 0) ?>
            <?php } else { foreach ($dp as $k => $v) { if ((string)($an[$k] ?? '') === (string)$v || preg_match('/create_time/', $k)) continue; $a0 = $an[$k] ?? ''; if (preg_match('/valor/', $k)) { $a0 = af_moeda($a0); $v = af_moeda($v); } elseif (preg_match('/_data$/', $k)) { $a0 = af_br($a0); $v = af_br($v); } elseif (preg_match('/idCaixa/', $k)) { $a0 = $cxNome[(int)$a0] ?? $a0; $v = $cxNome[(int)$v] ?? $v; } ?>
              <div><b><?= af_h($rotCampo[$k] ?? $k) ?>:</b> <del><?= af_h($a0) ?></del> → <ins><?= af_h($v) ?></ins></div><?php } } ?></td></tr>
      <?php } if (!$regs) { ?><tr><td colspan="4" style="text-align:center;color:#64748b;padding:20px">Nada registrado neste período.</td></tr><?php } ?></table></div>
      <p style="color:#64748b;font-size:12.5px;margin-top:8px">"Não identificado" = a mudança foi feita fora do sistema (direto no banco) ou por uma tela sem login. As inclusões normais ficam escondidas por padrão; escolha "Inclusões" para vê-las.</p>
    </div>
<?php } elseif ($aba === 'alertas') {
  $de = preg_match('#^\d{4}-\d{2}-\d{2}$#', $_GET['de'] ?? '') ? $_GET['de'] : date('Y-m-d', strtotime($hoje . ' -90 days'));
  $ate = preg_match('#^\d{4}-\d{2}-\d{2}$#', $_GET['ate'] ?? '') ? $_GET['ate'] : $hoje;
  $A = af_alertas_todos($de, $ate);
  $vistos = array_flip($db->query("SELECT av_chave FROM tb_alerta_visto")->fetchAll(PDO::FETCH_COLUMN)); $limite = (float)af_config('limite_comprovante', '300');
  $lin = function ($r) use ($cxNome, $codE, $codS) { $c = $r['tipo'] === 'e' ? $codE : $codS; return '<td style="white-space:nowrap">' . af_h(af_br($r['data'])) . '</td><td>' . ($r['tipo'] === 'e' ? 'Entrada' : 'Saída') . (isset($r['ids']) ? ' nº ' . af_h(str_replace(',', ', ', $r['ids'])) : ' nº ' . (int)$r['id']) . '<br><small>' . af_h($cxNome[(int)$r['cx']] ?? ('caixa ' . $r['cx'])) . '</small></td><td>' . (int)$r['op'] . ' · ' . af_h($c[(int)$r['op']] ?? '?') . '<br><small>' . af_h($r['nome']) . '</small></td><td class="v">' . af_moeda($r['valor']) . '</td>'; };
  $blocos = array(
    'sempar' => array('Transferência sem par', 'Saiu de um caixa com código de repasse (290 ou 218) e não entrou em nenhum outro caixa, ou entrou no fundo (99) sem ter saído de nenhum caixa. Pode ser dinheiro que "sumiu" entre os caixas.', 'er'),
    'dup' => array('Possível lançamento em dobro', 'Mesmo caixa, código, valor, data e nome lançados mais de uma vez.', 'am'),
    'fora' => array('Código fora da lista do caixa', 'O código usado não está na lista de códigos daquele caixa (Central > Códigos por caixa).', 'am'),
    'alto' => array('Valor muito acima do comum', 'Mais de 3 vezes o valor típico daquele código naquele caixa nos últimos 12 meses.', 'az'),
    'semcomp' => array('Saída sem comprovante', 'Saídas a partir de ' . af_moeda($limite) . ' sem nota ou recibo anexado (o tesoureiro anexa em "Comprovantes das saídas").', 'am')); ?>
    <div class="af-card"><form method="get" class="af-barra"><input type="hidden" name="aba" value="alertas">
      <div><label>De</label><input type="date" name="de" value="<?= af_h($de) ?>" class="form-control"></div><div><label>Até</label><input type="date" name="ate" value="<?= af_h($ate) ?>" class="form-control"></div>
      <button class="btn btn-default"><i class="fa fa-search"></i> Ver</button></form>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px"><?php foreach ($blocos as $k => $b) { ?><span class="tag <?= count($A[$k]) ? $b[2] : 'ok' ?>"><?= af_h($b[0]) ?>: <?= count($A[$k]) ?></span><?php } ?></div></div>
    <?php foreach ($blocos as $k => $b) { if (!$A[$k]) continue; ?>
    <div class="af-card"><h4 style="margin-top:0;font-weight:800"><?= af_h($b[0]) ?> <span class="tag <?= $b[2] ?>"><?= count($A[$k]) ?></span></h4><p style="color:#475569;font-size:13px"><?= af_h($b[1]) ?></p>
      <div class="table-responsive"><table class="af-tab"><tr><th>Data</th><th>Lançamento</th><th>Código / descrição</th><th class="v">Valor</th><?= $k === 'alto' ? '<th class="v">Valor típico</th>' : ($k === 'dup' ? '<th class="v">Vezes</th>' : '') ?></tr>
      <?php foreach ($A[$k] as $r) { $novo = !isset($vistos[af_chave_alerta($k, $r)]); ?><tr<?= $novo ? ' style="background:#fff7ed"' : '' ?>><?= $lin($r) ?><?= $k === 'alto' ? '<td class="v">' . af_moeda($r['mediana']) . '</td>' : ($k === 'dup' ? '<td class="v">' . (int)$r['n'] . '</td>' : '') ?></tr><?php } ?></table></div></div>
    <?php } ?>
    <div class="af-card"><form method="post" class="af-barra"><input type="hidden" name="tk" value="<?= af_h($tk) ?>"><input type="hidden" name="acao" value="limite">
      <div><label>Exigir comprovante nas saídas a partir de</label><input type="text" name="limite" class="form-control" value="<?= af_h(number_format($limite, 2, ',', '.')) ?>"></div><button class="btn btn-default">Gravar</button>
      <span style="color:#64748b;font-size:12.5px">Linhas em laranja = alertas novos desde a sua última visita.</span></form></div>
    <?php af_marcar_vistos($A); unset($_SESSION['__af_novos']); ?>
    <?php if (!$A['sempar'] && !$A['dup'] && !$A['fora'] && !$A['alto'] && !$A['semcomp']) { ?><div class="af-card" style="color:#047857;font-weight:700"><i class="fa fa-check"></i> Nenhum alerta neste período.</div><?php } ?>
<?php } elseif ($aba === 'banco') {
  $foto = af_foto_mes($ano, $mes); $concs = array(); $st = $db->prepare("SELECT * FROM tb_conciliacao WHERE co_ano = ? AND co_mes = ?"); $st->execute(array($ano, $mes)); foreach ($st->fetchAll() as $r) $concs[(int)$r['co_idCaixa']] = $r; ?>
    <div class="af-card"><form method="get" class="af-barra"><input type="hidden" name="aba" value="banco">
      <div><label>Mês</label><select name="mes" class="form-control"><?php for ($i = 1; $i <= 12; $i++) { ?><option value="<?= $i ?>"<?= $i === $mes ? ' selected' : '' ?>><?= af_mes_nome($i) ?></option><?php } ?></select></div>
      <div><label>Ano</label><select name="ano" class="form-control"><?php for ($a = (int)substr($hoje, 0, 4); $a >= 2024; $a--) { ?><option<?= $a === $ano ? ' selected' : '' ?>><?= $a ?></option><?php } ?></select></div><button class="btn btn-default">Ver</button></form>
      <p style="color:#475569;margin:10px 0 0">No fim do mês, informe quanto cada caixa tem <b>no banco</b> (pelo extrato) e <b>em espécie</b>. O sistema compara com o saldo dos lançamentos. Se quiser, anexe o extrato (PDF ou foto).</p></div>
    <?php foreach ($foto as $cx => $c) { if (!$c['e'] && !$c['s'] && abs($c['fim']) < 0.005 && !isset($concs[$cx])) continue; $co = $concs[$cx] ?? null; $dif = $co ? round((float)$co['co_banco'] + (float)$co['co_especie'] - $c['fim'], 2) : null; ?>
    <div class="af-card"><div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap"><h4 style="margin:0;font-weight:800"><?= af_h($c['nome']) ?></h4>
      <div>Saldo do sistema no fim de <?= af_h(af_mes_nome($mes)) ?>: <b><?= af_moeda($c['fim']) ?></b> <?php if ($co) { ?><?= abs($dif) < 0.005 ? '<span class="tag ok">confere com o banco</span>' : '<span class="tag er">diferença de ' . af_moeda($dif) . '</span>' ?><?php } else { ?><span class="tag ci">não conferido</span><?php } ?></div></div>
      <form method="post" enctype="multipart/form-data" class="af-barra" style="margin-top:10px"><input type="hidden" name="tk" value="<?= af_h($tk) ?>"><input type="hidden" name="acao" value="banco"><input type="hidden" name="cx" value="<?= (int)$cx ?>"><input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="mes" value="<?= $mes ?>">
        <div><label>No banco (extrato)</label><input type="text" name="banco" class="form-control" inputmode="decimal" value="<?= $co ? af_h(number_format($co['co_banco'], 2, ',', '.')) : '' ?>" placeholder="0,00"></div>
        <div><label>Em espécie</label><input type="text" name="especie" class="form-control" inputmode="decimal" value="<?= $co ? af_h(number_format($co['co_especie'], 2, ',', '.')) : '' ?>" placeholder="0,00"></div>
        <div style="flex:1;min-width:180px"><label>Observação</label><input type="text" name="obs" class="form-control" maxlength="300" value="<?= $co ? af_h($co['co_obs']) : '' ?>"></div>
        <div><label>Extrato (opcional)</label><input type="file" name="extrato" accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-control"></div>
        <button class="btn btn-success"><i class="fa fa-check"></i> Gravar</button>
        <?php if ($co && $co['co_arquivo']) { ?><a target="_blank" href="auditoria-financeira?extrato=<?= (int)$co['idConc'] ?>"><i class="fa fa-paperclip"></i> ver extrato</a><?php } ?></form>
      <?php if ($co) { ?><p style="color:#64748b;font-size:12.5px;margin:6px 0 0">Conferido por <?= af_h($co['co_nomeUsuario']) ?> em <?= af_h(af_br($co['co_quando'])) ?>.</p><?php } ?></div>
    <?php } ?>
<?php } elseif ($aba === 'codigos') {
  $st = $db->query("SELECT * FROM tb_aud_codigo ORDER BY ac_quando DESC LIMIT 300"); $regs = $st->fetchAll(); ?>
    <div class="af-card"><p style="color:#475569">Toda criação, mudança ou exclusão de código de entrada/saída fica registrada aqui. Código que já tem lançamentos <b>não pode mudar de número nem ser excluído</b> (o banco recusa) — só a descrição pode mudar. Para escolher quais códigos cada caixa usa: <a href="codigos-por-caixa"><b>Códigos por caixa</b></a>.</p>
      <div class="table-responsive"><table class="af-tab"><tr><th>Quando</th><th>Quem</th><th>Tipo</th><th>O que houve</th></tr>
      <?php foreach ($regs as $r) { $an = json_decode((string)$r['ac_antes'], true) ?: array(); $dp = json_decode((string)$r['ac_depois'], true) ?: array(); ?>
        <tr><td style="white-space:nowrap"><?= af_h(af_local($r['ac_quando'])) ?></td><td><?= $r['ac_nomeUsuario'] ? af_h($r['ac_nomeUsuario']) : '<span class="tag am">não identificado</span>' ?></td><td><?= $r['ac_tipo'] === 'e' ? 'Entrada' : 'Saída' ?></td>
          <td class="af-dif"><span class="tag <?= $r['ac_acao'] === 'excluiu' ? 'er' : ($r['ac_acao'] === 'incluiu' ? 'az' : 'am') ?>"><?= af_h($r['ac_acao']) ?></span>
          <?php foreach (($dp ?: $an) as $k => $v) { if (preg_match('/^id/i', $k)) continue; $a0 = $an[$k] ?? null; if ($r['ac_acao'] === 'alterou' && (string)$a0 === (string)$v) continue; ?>
            <span><b><?= af_h(preg_replace('/^cod[ES]_/', '', $k)) ?>:</b> <?php if ($r['ac_acao'] === 'alterou') { ?><del><?= af_h($a0) ?></del> → <ins><?= af_h($v) ?></ins><?php } else { ?><?= af_h($v) ?><?php } ?></span> <?php } ?></td></tr>
      <?php } if (!$regs) { ?><tr><td colspan="4" style="text-align:center;color:#64748b;padding:20px">Nenhuma mudança de código registrada ainda.</td></tr><?php } ?></table></div></div>
<?php } else {
  $us = array(); try { $us = $db->query("SELECT idUsuario, usu_nome, usu_nivel, usu_status, usu_last_login FROM tb_usuario ORDER BY usu_status DESC, usu_nivel, usu_nome")->fetchAll(); } catch (Throwable $e) { }
  $nivNome = array(1 => 'Administrador geral', 2 => 'Tesouraria', 3 => 'Secretário', 4 => 'Tesouro', 5 => 'Secretaria', 6 => 'Missões', 7 => 'Departamento'); ?>
    <div class="af-card"><table class="af-tab"><tr><th>Usuário</th><th>Acesso</th><th>Situação</th><th>Último acesso</th><th>Atenção</th></tr>
    <?php foreach ($us as $u) { $al = array(); $ativo = (int)$u['usu_status'] === 1;
      if ((int)$u['usu_nivel'] === 1 && !$ativo) $al[] = 'administrador desativado: o ideal é tirar o nível de administrador';
      if (preg_match('/^(secretaria|tesouraria|tesouro|jovens|ebd|miss[õo]es|departamento)\b/iu', trim($u['usu_nome']))) $al[] = 'parece login coletivo: o ideal é um login por pessoa';
      if ($ativo && $u['usu_last_login'] && strtotime($u['usu_last_login']) < strtotime('-120 days')) $al[] = 'sem uso há mais de 4 meses: desative se não for usar'; ?>
      <tr><td><?= af_h($u['usu_nome']) ?></td><td><?= af_h($nivNome[(int)$u['usu_nivel']] ?? $u['usu_nivel']) ?></td><td><?= $ativo ? '<span class="tag ok">ativo</span>' : '<span class="tag ci">desativado</span>' ?></td><td><?= af_h(af_br($u['usu_last_login'])) ?></td><td><?= $al ? '<span class="tag am">' . af_h(implode(' · ', $al)) . '</span>' : '' ?></td></tr>
    <?php } ?></table>
    <p style="color:#475569;font-size:13px;margin-top:10px">Proteções ativas: a sessão encerra sozinha depois de 2 horas sem uso. Para mudar nível ou desativar um login, use a tela de usuários/departamentos da Central.</p></div>
<?php } ?>
  </section></div>
  <?php @include __DIR__ . '/../admin/rodape.php'; ?>
</div></body></html>
