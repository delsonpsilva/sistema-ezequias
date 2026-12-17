<?php
// Tela "Fundo patrimonial" — um fundo independente por setor (Igreja, Missões, EBD). 06/11/2026.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (function_exists('verifica')) verifica();
@include_once __DIR__ . '/../_trava_mes.php';
@include_once __DIR__ . '/../_alteracao.php';
require_once __DIR__ . '/base.php';

$FP_AREA = isset($FP_AREA) ? $FP_AREA : 'tesouraria';
list($uid, $niv, $unome) = fp_sessao();
if (!$uid) { header('Location: ../login'); exit; }
fp_tabelas();
$meus = fp_meus_fundos($uid, $niv);
$fid = (int)($_REQUEST['f'] ?? 0);
$F = null; foreach ($meus as $x) { if ((int)$x['idFundo'] === $fid) $F = $x; } if (!$F && $meus) $F = $meus[0];
$hoje = fp_hoje();
$ano = (int)($_REQUEST['ano'] ?? substr($hoje, 0, 4)); $mes = (int)($_REQUEST['mes'] ?? substr($hoje, 5, 2));
if ($ano < 2000 || $ano > 2100) $ano = (int)substr($hoje, 0, 4); if ($mes < 1 || $mes > 12) $mes = (int)substr($hoje, 5, 2);
if (sprintf('%04d-%02d', $ano, $mes) > substr($hoje, 0, 7)) { $ano = (int)substr($hoje, 0, 4); $mes = (int)substr($hoje, 5, 2); }
$tk = function_exists('trava_token') ? trava_token() : '';
$tkOk = function () { return function_exists('trava_token_ok') ? trava_token_ok() : true; };
$msg = $_SESSION['__fp_msg'] ?? null; unset($_SESSION['__fp_msg']);
$volta = function ($m, $extra = '') use ($F, $ano, $mes) { $_SESSION['__fp_msg'] = $m; header('Location: fundo-patrimonial?f=' . (int)($F['idFundo'] ?? 0) . '&ano=' . $ano . '&mes=' . $mes . $extra); exit; };

// mês anterior (o que normalmente se fecha)
$dAnt = new DateTime(substr($hoje, 0, 7) . '-01'); $dAnt->modify('-1 day');
$sobraAno = (int)$dAnt->format('Y'); $sobraMes = (int)$dAnt->format('m');

/* ------------------------------ ações ------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!$F || (int)$F['idFundo'] !== $fid)) { $_SESSION['__fp_msg'] = array('erro', 'Você não tem permissão para lançar nesse fundo.'); header('Location: fundo-patrimonial'); exit; }
if ($F && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $acao = (string)($_POST['acao'] ?? '');
  $cx = (int)$F['fu_idCaixa']; $orig = (int)$F['fu_idCaixaOrigem'];
  if (!$tkOk()) $volta(array('erro', 'A página ficou aberta muito tempo. Tente de novo.'));
  $db = fp_db();
  if ($acao === 'lancar') {
    $tipo = ($_POST['tipo'] ?? '') === 's' ? 's' : 'e';
    $data = fp_iso($_POST['data'] ?? ''); $valor = fp_num($_POST['valor'] ?? ''); $op = (int)($_POST['op'] ?? 0);
    $nome = trim(preg_replace('/\s+/', ' ', (string)($_POST['nome'] ?? ''))); $cong = (int)($_POST['cong'] ?? 1);
    if (!$data) $volta(array('erro', 'Informe a data.'));
    if ($valor === null || $valor <= 0) $volta(array('erro', 'Informe um valor maior que zero.'));
    if ($op <= 0) $volta(array('erro', 'Escolha o código da operação.'));
    if (mb_strlen($nome) < 3) $volta(array('erro', $tipo === 's' ? 'Escreva o que foi pago e para quem.' : 'Escreva de onde veio a entrada.'));
    if ($data > $hoje) $volta(array('erro', 'A data não pode ser no futuro.'));
    if (function_exists('trava_verificar')) { $r = trava_verificar($data); if (is_array($r) && empty($r[0])) $volta(array('erro', ($r[1] ?? 'Mês fechado.') . ' Para lançar em mês fechado, peça liberação ao presidente.')); }
    if ($tipo === 's') {
      $saldo = fp_extrato($cx, (int)substr($data, 0, 4), (int)substr($data, 5, 2))['mes']['fim'];
      if ($valor > $saldo + 0.005) $volta(array('erro', 'O fundo não tem saldo para este pagamento (saldo do mês: ' . fp_moeda($saldo) . ').'));
      $id = fp_inserir('tb_saida', array('sai_nomeRecebedor' => mb_substr($nome, 0, 200), 'sai_idOperacao' => $op, 'sai_idCaixa' => $cx, 'sai_valor' => $valor, 'sai_data' => $data, 'sai_idCongregacao' => $cong ?: 1, 'sai_idUsuario' => $uid));
      fp_log((int)$F['idFundo'], 'pagamento', array('idSaida' => $id, 'valor' => $valor, 'data' => $data, 'op' => $op, 'nome' => $nome));
      $volta(array('ok', 'Pagamento de ' . fp_moeda($valor) . ' lançado no ' . $F['fu_nome'] . '. Ele não aparece no caixa do setor.'));
    } else {
      $id = fp_inserir('tb_entrada', array('ent_idMembro' => 0, 'ent_nomeContribuinte' => mb_substr($nome, 0, 200), 'ent_idOperacao' => $op, 'ent_idCaixa' => $cx, 'ent_valor' => $valor, 'ent_data' => $data, 'ent_idCongregacao' => $cong ?: 1, 'ent_idUsuario' => $uid));
      fp_log((int)$F['idFundo'], 'entrada', array('idEntrada' => $id, 'valor' => $valor, 'data' => $data, 'op' => $op, 'nome' => $nome));
      $volta(array('ok', 'Entrada de ' . fp_moeda($valor) . ' lançada no ' . $F['fu_nome'] . '.'));
    }
  }
  if ($acao === 'sobra') {
    $sa = (int)($_POST['sano'] ?? 0); $sm = (int)($_POST['smes'] ?? 0);
    if ($sa !== $sobraAno || $sm !== $sobraMes) $volta(array('erro', 'A sobra só pode ser enviada para o mês que acabou de fechar (' . fp_mes_nome($sobraMes) . '/' . $sobraAno . ').'));
    $fimMes = (new DateTime(sprintf('%04d-%02d-01', $sa, $sm)))->format('Y-m-t');
    $ja = $db->prepare("SELECT COUNT(*) FROM tb_fundo_repasse WHERE fr_idFundo = ? AND fr_ano = ? AND fr_mes = ?"); $ja->execute(array($F['idFundo'], $sa, $sm));
    if ((int)$ja->fetchColumn()) $volta(array('erro', 'A sobra de ' . fp_mes_nome($sm) . '/' . $sa . ' já foi enviada a este fundo.'));
    $valor = fp_saldo_caixa_ate($orig, $fimMes);
    if ($valor <= 0) $volta(array('erro', 'O caixa ' . $F['origem_nome'] . ' não tem sobra em ' . fp_mes_nome($sm) . '/' . $sa . ' (saldo: ' . fp_moeda($valor) . ').'));
    $conf = fp_num($_POST['conf'] ?? '');
    if ($conf === null || abs($conf - $valor) > 0.005) $volta(array('erro', 'O saldo do caixa mudou enquanto a página estava aberta. Confira o novo valor e confirme de novo.'));
    $rot = fp_mes_nome($sm) . '/' . $sa;
    try {
      $db->beginTransaction();
      $ids = fp_inserir('tb_saida', array('sai_nomeRecebedor' => 'REPASSE DA SOBRA DE ' . mb_strtoupper($rot) . ' PARA O ' . mb_strtoupper($F['fu_nome']), 'sai_idOperacao' => FP_COD_SAIDA, 'sai_idCaixa' => $orig, 'sai_valor' => $valor, 'sai_data' => $fimMes, 'sai_idCongregacao' => 1, 'sai_idUsuario' => $uid));
      $ide = fp_inserir('tb_entrada', array('ent_idMembro' => 0, 'ent_nomeContribuinte' => 'SOBRA DE ' . mb_strtoupper($rot) . ' DO CAIXA ' . mb_strtoupper((string)$F['origem_nome']), 'ent_idOperacao' => FP_COD_ENTRADA, 'ent_idCaixa' => (int)$F['fu_idCaixa'], 'ent_valor' => $valor, 'ent_data' => $fimMes, 'ent_idCongregacao' => 1, 'ent_idUsuario' => $uid));
      $db->prepare("INSERT INTO tb_fundo_repasse (fr_idFundo, fr_ano, fr_mes, fr_valor, fr_idSaida, fr_idEntrada, fr_idUsuario, fr_nomeUsuario, fr_criado) VALUES (?,?,?,?,?,?,?,?,NOW())")->execute(array($F['idFundo'], $sa, $sm, $valor, $ids, $ide, $uid, $unome));
      $db->commit();
    } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); $volta(array('erro', 'Não foi possível gravar a sobra. Nada foi lançado. (' . $e->getMessage() . ')')); }
    fp_log((int)$F['idFundo'], 'sobra', array('ano' => $sa, 'mes' => $sm, 'valor' => $valor, 'idSaida' => $ids, 'idEntrada' => $ide));
    $volta(array('ok', 'Sobra de ' . $rot . ' enviada: ' . fp_moeda($valor) . ' saiu do caixa ' . $F['origem_nome'] . ' e entrou no ' . $F['fu_nome'] . '.'), '&ano=' . $sa . '&mes=' . $sm);
  }
  if ($acao === 'abertura') {
    if (fp_tem_movimento((int)$F['fu_idCaixa'])) $volta(array('erro', 'Este fundo já tem lançamentos; o saldo de abertura só pode ser lançado no fundo vazio.'));
    $data = fp_iso($_POST['data'] ?? ''); $valor = fp_num($_POST['valor'] ?? '');
    if (!$data || $data > $hoje) $volta(array('erro', 'Informe a data do saldo (até hoje).'));
    if ($valor === null || $valor < 0) $volta(array('erro', 'Informe o valor que o fundo tem hoje.'));
    $obs = trim((string)($_POST['obs'] ?? ''));
    $ide = fp_inserir('tb_entrada', array('ent_idMembro' => 0, 'ent_nomeContribuinte' => 'SALDO DE ABERTURA DO ' . mb_strtoupper($F['fu_nome']) . ($obs !== '' ? ' — ' . mb_substr($obs, 0, 120) : ''), 'ent_idOperacao' => FP_COD_ENTRADA, 'ent_idCaixa' => (int)$F['fu_idCaixa'], 'ent_valor' => $valor, 'ent_data' => $data, 'ent_idCongregacao' => 1, 'ent_idUsuario' => $uid));
    fp_log((int)$F['idFundo'], 'abertura', array('idEntrada' => $ide, 'valor' => $valor, 'data' => $data));
    $volta(array('ok', 'Saldo de abertura de ' . fp_moeda($valor) . ' lançado.'), '&ano=' . (int)substr($data, 0, 4) . '&mes=' . (int)substr($data, 5, 2));
  }
}

$X = $F ? fp_extrato((int)$F['fu_idCaixa'], $ano, $mes) : null;
$M = $X ? $X['mes'] : null;
$rotMes = fp_mes_nome($mes) . ' de ' . $ano;
$codNomeE = array(); foreach (fp_codigos('e') as $c) $codNomeE[(int)$c['num']] = $c['descr'];
$codNomeS = array(); foreach (fp_codigos('s') as $c) $codNomeS[(int)$c['num']] = $c['descr'];
$imprimir = !empty($_GET['imprimir']) && $F;

function fp_bloco_relatorio($F, $X, $M, $ano, $mes, $codNomeE, $codNomeS) {
  $rot = fp_mes_nome($mes) . ' de ' . $ano; ?>
  <div class="fp-res">
    <div class="b"><small>Saldo que veio de <?= $ano - 1 ?></small><b><?= fp_moeda($X['anoAnterior']) ?></b></div>
    <div class="b"><small>Entradas em <?= $ano ?> (até <?= fp_mes_nome($mes) ?>)</small><b class="ok"><?= fp_moeda($X['eAno'] + $X['aberturaAno']) ?></b></div>
    <div class="b"><small>Saídas em <?= $ano ?> (até <?= fp_mes_nome($mes) ?>)</small><b class="er"><?= fp_moeda($X['sAno']) ?></b></div>
    <div class="b dest"><small>Saldo no fim de <?= fp_h($rot) ?></small><b><?= fp_moeda($M['fim']) ?></b></div>
  </div>
  <h4 class="fp-tit">Movimento de <?= fp_h($rot) ?></h4>
  <table class="fp-tab">
    <tr class="sub"><td colspan="2"><?= $M['abertura'] ? ((int)$mes === 1 ? 'Saldo que veio de ' . ($ano - 1) : 'Saldo de abertura do fundo') : 'Saldo no início do mês' ?></td><td class="v"><?= fp_moeda($M['abertura'] ? $M['ini'] : $M['antes']) ?></td></tr>
    <?php if (!$M['abertura'] && abs($M['aj']) >= 0.005) { ?><tr class="aj"><td colspan="2">Ajuste no saldo transportado pelo tesoureiro (lançamento antigo de "saldo dos meses anteriores")</td><td class="v"><?= fp_moeda($M['aj']) ?></td></tr><?php } ?>
    <tr class="cab"><td colspan="3">Entradas</td></tr>
    <?php foreach ($M['le'] as $e) { ?><tr><td class="d"><?= fp_br($e['data']) ?></td><td><?= fp_h($e['nome']) ?> <small>(<?= (int)$e['op'] ?><?= isset($codNomeE[(int)$e['op']]) ? ' · ' . fp_h($codNomeE[(int)$e['op']]) : '' ?>)</small></td><td class="v ok"><?= fp_moeda($e['valor']) ?></td></tr><?php } ?>
    <?php if (!$M['le']) { ?><tr><td colspan="3" class="nada">Nenhuma entrada neste mês.</td></tr><?php } ?>
    <tr class="sub"><td colspan="2">Total de entradas</td><td class="v ok"><?= fp_moeda($M['e']) ?></td></tr>
    <tr class="cab"><td colspan="3">Saídas (pagamentos feitos pelo fundo)</td></tr>
    <?php foreach ($M['ls'] as $s) { ?><tr><td class="d"><?= fp_br($s['data']) ?></td><td><?= fp_h($s['nome']) ?> <small>(<?= (int)$s['op'] ?><?= isset($codNomeS[(int)$s['op']]) ? ' · ' . fp_h($codNomeS[(int)$s['op']]) : '' ?>)</small></td><td class="v er"><?= fp_moeda($s['valor']) ?></td></tr><?php } ?>
    <?php if (!$M['ls']) { ?><tr><td colspan="3" class="nada">Nenhuma saída neste mês.</td></tr><?php } ?>
    <tr class="sub"><td colspan="2">Total de saídas</td><td class="v er"><?= fp_moeda($M['s']) ?></td></tr>
    <tr class="fim"><td colspan="2">Saldo no fim de <?= fp_h($rot) ?></td><td class="v"><?= fp_moeda($M['fim']) ?></td></tr>
  </table>
  <h4 class="fp-tit">Mês a mês em <?= $ano ?></h4>
  <table class="fp-tab mm"><tr class="cab"><td>Mês</td><td class="v">Início</td><td class="v">Entradas</td><td class="v">Saídas</td><td class="v">Ajuste</td><td class="v">Fim</td></tr>
  <?php foreach ($X['meses'] as $k => $m) { ?><tr<?= $k === sprintf('%04d-%02d', $ano, $mes) ? ' class="on"' : '' ?>><td><?= fp_mes_nome((int)substr($k, 5, 2)) ?></td><td class="v"><?= fp_moeda($m['abertura'] ? $m['ini'] : $m['antes']) ?></td><td class="v"><?= fp_moeda($m['e']) ?></td><td class="v"><?= fp_moeda($m['s']) ?></td><td class="v"><?= (!$m['abertura'] && abs($m['aj']) >= 0.005) ? fp_moeda($m['aj']) : '—' ?></td><td class="v"><b><?= fp_moeda($m['fim']) ?></b></td></tr><?php } ?>
  </table>
  <p class="fp-nota">Conta: saldo que veio de <?= $ano - 1 ?> <?= fp_moeda($X['anoAnterior']) ?><?= $X['aberturaAno'] ? ' + abertura ' . fp_moeda($X['aberturaAno']) : '' ?> + entradas <?= fp_moeda($X['eAno']) ?> − saídas <?= fp_moeda($X['sAno']) ?><?= abs($X['ajAno']) >= 0.005 ? ' + ajustes ' . fp_moeda($X['ajAno']) : '' ?> = <b><?= fp_moeda($M['fim']) ?></b>.</p>
<?php }

$css = '.fp-res{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin:6px 0 14px}.fp-res .b{background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px}.fp-res small{display:block;color:#64748b;font-size:12px}.fp-res b{font-size:18px}.fp-res .dest{background:#ecfdf5;border-color:#a7f3d0}.ok{color:#047857}.er{color:#b91c1c}
.fp-tit{margin:18px 0 8px;font-weight:800}.fp-tab{width:100%;border-collapse:collapse;font-size:14px}.fp-tab td{padding:7px 8px;border-bottom:1px solid #eef0f6;vertical-align:top}.fp-tab .v{text-align:right;white-space:nowrap}.fp-tab .d{white-space:nowrap;color:#475569;width:90px}.fp-tab small{color:#64748b}
.fp-tab .cab td{background:#f1f5f9;font-weight:800;color:#334155;text-transform:uppercase;font-size:12px;letter-spacing:.03em}.fp-tab .sub td{font-weight:700;background:#fafafa}.fp-tab .fim td{font-weight:800;font-size:15px;background:#ecfdf5}.fp-tab .aj td{background:#fffbeb;color:#92400e;font-size:13px}.fp-tab .nada{color:#94a3b8;text-align:center}.fp-tab.mm .on td{background:#eff6ff;font-weight:700}
.fp-nota{color:#475569;font-size:13px;margin-top:10px}@media(max-width:760px){.fp-res{grid-template-columns:1fr 1fr}}';

if ($imprimir) {
  $logo = ''; foreach (array_merge(glob(__DIR__ . '/../img/*logo*.{png,jpg,jpeg}', GLOB_BRACE) ?: array(), glob(__DIR__ . '/../_tema/*logo*.{png,jpg,jpeg}', GLOB_BRACE) ?: array(), glob(__DIR__ . '/../img/*@@SLUG@@*.{png,jpg,jpeg}', GLOB_BRACE) ?: array()) as $lf) { $logo = '../' . basename(dirname($lf)) . '/' . basename($lf); break; } ?>
<!DOCTYPE html><html lang="pt-br"><head><meta charset="utf-8"><title><?= fp_h($F['fu_nome']) ?> — <?= fp_h($rotMes) ?></title><meta name="viewport" content="width=device-width, initial-scale=1">
<style>body{font-family:Arial,Helvetica,sans-serif;color:#0f172a;margin:0;background:#fff}.pg{max-width:900px;margin:0 auto;padding:24px}.topo{display:flex;align-items:center;gap:16px;border-bottom:3px solid #0f172a;padding-bottom:12px;margin-bottom:14px}.topo img{height:64px}.topo h1{font-size:18px;margin:0}.topo h2{font-size:15px;margin:4px 0 0;font-weight:600;color:#334155}
<?= $css ?>.ass{display:grid;grid-template-columns:repeat(3,1fr);gap:28px 20px;margin-top:56px}.ass div{border-top:1px solid #0f172a;text-align:center;padding-top:6px;font-size:12px}.bt{position:fixed;right:16px;top:16px}.bt button{padding:10px 16px;border-radius:10px;border:0;background:#0f766e;color:#fff;font-weight:700;cursor:pointer}@media print{.bt{display:none}.pg{padding:0}}</style></head>
<body><div class="bt"><button onclick="window.print()">Imprimir / salvar PDF</button></div><div class="pg">
<div class="topo"><?php if ($logo) { ?><img src="<?= fp_h($logo) ?>" alt=""><?php } ?><div><h1>@@IGREJA_NOME@@</h1><h2>Prestação de contas · <?= fp_h($F['fu_nome']) ?> · <?= fp_h($rotMes) ?></h2></div></div>
<?php fp_bloco_relatorio($F, $X, $M, $ano, $mes, $codNomeE, $codNomeS); ?>
<div class="ass"><div>Tesoureiro(a)</div><div>Pastor Presidente</div><div>1º Conselheiro Fiscal</div><div>2º Conselheiro Fiscal</div><div>3º Conselheiro Fiscal</div></div>
<p style="font-size:11px;color:#64748b;margin-top:30px">Emitido em <?= fp_br($hoje) ?> pelo sistema da igreja.</p></div></body></html>
<?php exit; }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Fundo patrimonial - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="shortcut icon" href="../img/favicon.png">
  <script src="../js/jquery.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <style>
    .fp{max-width:1100px}
    .fp-topo{background:linear-gradient(135deg,#0f766e,#0e7490);color:#fff;border-radius:16px;padding:18px 20px;margin:6px 0 14px;display:flex;gap:14px;align-items:center}
    .fp-topo .ic{width:52px;height:52px;border-radius:14px;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:24px;flex:0 0 auto}
    .fp-topo h3{margin:0;font-weight:800}.fp-topo p{margin:4px 0 0;opacity:.95}
    .fp-chips{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}.fp-chips a{padding:8px 14px;border-radius:999px;background:#fff;border:1px solid #cbd5e1;color:#0f172a;font-weight:700}.fp-chips a.on{background:#0f766e;border-color:#0f766e;color:#fff}
    .fp-card{background:#fff;border-radius:14px;padding:18px;margin-bottom:16px;box-shadow:0 1px 3px rgba(15,23,42,.08);border:1px solid #eef0f6}
    .fp-msg{padding:12px 14px;border-radius:10px;margin-bottom:14px;font-weight:600}.fp-msg.ok{background:#ecfdf5;color:#047857}.fp-msg.erro{background:#fef2f2;color:#b91c1c}
    .fp-barra{display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;justify-content:space-between}.fp-barra form{display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap}.fp-barra label{font-size:12px;color:#475569;margin:0;display:block}
    .fp-acoes{display:flex;gap:8px;flex-wrap:wrap}.fp-acoes .btn{font-weight:700;border-radius:10px}
    .fp-form{display:none;margin-top:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px}.fp-form.on{display:block}
    .fp-grid{display:grid;grid-template-columns:150px 1fr 160px;gap:10px}.fp-grid .full{grid-column:1/-1}.fp-form label{font-size:12.5px;color:#475569;margin:0 0 3px}
    .fp-sobra{background:#fffbeb;border:1px solid #fde68a;border-radius:12px;padding:12px 14px;margin-top:12px}
    <?= $css ?>
    @media(max-width:700px){.fp-grid{grid-template-columns:1fr}}
  </style>
</head>
<body class="hold-transition skin-red sidebar-mini">
<div class="wrapper">
  <?php include __DIR__ . '/../' . $FP_AREA . '/Menu.php'; ?>
  <div class="content-wrapper">
    <section class="content fp">
      <div class="fp-topo"><div class="ic"><i class="fa fa-bank"></i></div><div>
        <h3>Fundo patrimonial</h3>
        <p>Cada setor tem o seu fundo, independente do caixa. Pagamentos feitos pelo fundo saem só do fundo. A sobra do mês entra pelo botão "Enviar sobra".</p>
      </div></div>
      <?php if ($msg) { ?><div class="fp-msg <?= $msg[0] === 'ok' ? 'ok' : 'erro' ?>"><?= fp_h($msg[1]) ?></div><?php } ?>
<?php if (!$F) { ?>
      <div class="fp-card">Você ainda não tem nenhum fundo patrimonial liberado. Fale com o pastor presidente.</div>
<?php } else { ?>
      <?php if (count($meus) > 1) { ?><div class="fp-chips"><?php foreach ($meus as $x) { ?><a class="<?= (int)$x['idFundo'] === (int)$F['idFundo'] ? 'on' : '' ?>" href="fundo-patrimonial?f=<?= (int)$x['idFundo'] ?>&ano=<?= $ano ?>&mes=<?= $mes ?>"><?= fp_h($x['fu_nome']) ?></a><?php } ?></div><?php } ?>
      <div class="fp-card">
        <div class="fp-barra">
          <form method="get"><input type="hidden" name="f" value="<?= (int)$F['idFundo'] ?>">
            <div><label>Mês</label><select name="mes" class="form-control"><?php for ($i = 1; $i <= 12; $i++) { ?><option value="<?= $i ?>"<?= $i === $mes ? ' selected' : '' ?>><?= fp_mes_nome($i) ?></option><?php } ?></select></div>
            <div><label>Ano</label><select name="ano" class="form-control"><?php for ($a = (int)substr($hoje, 0, 4); $a >= 2024; $a--) { ?><option<?= $a === $ano ? ' selected' : '' ?>><?= $a ?></option><?php } ?></select></div>
            <button class="btn btn-default"><i class="fa fa-search"></i> Ver</button>
          </form>
          <div class="fp-acoes">
            <button type="button" class="btn btn-success" data-abre="fpE"><i class="fa fa-plus"></i> Entrada</button>
            <button type="button" class="btn btn-danger" data-abre="fpS"><i class="fa fa-minus"></i> Pagar pelo fundo</button>
            <button type="button" class="btn btn-warning" data-abre="fpR"><i class="fa fa-share"></i> Enviar sobra do mês</button>
            <a class="btn btn-primary" target="_blank" href="fundo-patrimonial?f=<?= (int)$F['idFundo'] ?>&ano=<?= $ano ?>&mes=<?= $mes ?>&imprimir=1"><i class="fa fa-print"></i> Relatório do Conselho</a>
          </div>
        </div>
<?php $codE = fp_codigos('e'); $codS = fp_codigos('s'); $congs = fp_congregacoes();
      foreach (array('e' => 'fpE', 's' => 'fpS') as $tp => $idf) { $lista = $tp === 'e' ? $codE : $codS; $pad = $tp === 'e' ? FP_COD_ENTRADA : 264; ?>
        <form method="post" class="fp-form" id="<?= $idf ?>"><input type="hidden" name="tk" value="<?= fp_h($tk) ?>"><input type="hidden" name="acao" value="lancar"><input type="hidden" name="tipo" value="<?= $tp ?>"><input type="hidden" name="f" value="<?= (int)$F['idFundo'] ?>"><input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="mes" value="<?= $mes ?>">
          <b><?= $tp === 'e' ? 'Nova entrada no ' . fp_h($F['fu_nome']) : 'Pagamento feito pelo ' . fp_h($F['fu_nome']) . ' (sai só do fundo)' ?></b>
          <div class="fp-grid" style="margin-top:10px">
            <div><label>Data</label><input type="date" name="data" class="form-control" value="<?= fp_h($hoje) ?>" max="<?= fp_h($hoje) ?>" required></div>
            <div><label>Código da operação</label><select name="op" class="form-control" required><?php foreach ($lista as $c) { ?><option value="<?= (int)$c['num'] ?>"<?= (int)$c['num'] === $pad ? ' selected' : '' ?>><?= (int)$c['num'] ?> · <?= fp_h($c['descr']) ?></option><?php } ?></select></div>
            <div><label>Valor</label><input type="text" name="valor" class="form-control" inputmode="decimal" placeholder="0,00" required></div>
            <div class="full"><label><?= $tp === 'e' ? 'De onde veio' : 'O que foi pago e para quem' ?></label><input type="text" name="nome" class="form-control" maxlength="200" required placeholder="<?= $tp === 'e' ? 'Ex.: doação para a reforma' : 'Ex.: pagamento dos pedreiros da obra do anexo' ?>"></div>
            <div><label>Congregação</label><select name="cong" class="form-control"><?php foreach ($congs as $c) { ?><option value="<?= (int)$c['id'] ?>"><?= fp_h($c['nome']) ?></option><?php } ?></select></div>
            <div style="align-self:end"><button class="btn <?= $tp === 'e' ? 'btn-success' : 'btn-danger' ?>"><i class="fa fa-check"></i> Gravar</button></div>
          </div>
        </form>
<?php } $fimAnt = (new DateTime(sprintf('%04d-%02d-01', $sobraAno, $sobraMes)))->format('Y-m-t');
      $jaSobra = fp_db()->prepare("SELECT * FROM tb_fundo_repasse WHERE fr_idFundo = ? AND fr_ano = ? AND fr_mes = ?"); $jaSobra->execute(array($F['idFundo'], $sobraAno, $sobraMes)); $jaSobra = $jaSobra->fetch();
      $sobraVal = fp_saldo_caixa_ate((int)$F['fu_idCaixaOrigem'], $fimAnt);
      $antigos = fp_db()->prepare("SELECT COUNT(*), COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_idCaixa = ? AND sai_idOperacao = ? AND sai_data BETWEEN ? AND ?"); $antigos->execute(array($F['fu_idCaixaOrigem'], FP_COD_SAIDA, substr($fimAnt, 0, 8) . '01', $fimAnt)); $antigos = $antigos->fetch(PDO::FETCH_NUM); ?>
        <div class="fp-form" id="fpR"><div class="fp-sobra">
          <b>Sobra de <?= fp_mes_nome($sobraMes) ?>/<?= $sobraAno ?> do caixa <?= fp_h($F['origem_nome']) ?></b><br>
          <?php if ($jaSobra) { ?>Já enviada em <?= fp_br($jaSobra['fr_criado']) ?> por <?= fp_h($jaSobra['fr_nomeUsuario']) ?>: <b><?= fp_moeda($jaSobra['fr_valor']) ?></b>.
          <?php } elseif ($sobraVal <= 0) { ?>O caixa <?= fp_h($F['origem_nome']) ?> terminou <?= fp_mes_nome($sobraMes) ?> sem sobra (saldo <?= fp_moeda($sobraVal) ?>). Nada a enviar.
          <?php } else { ?>
            O caixa <?= fp_h($F['origem_nome']) ?> terminou <?= fp_mes_nome($sobraMes) ?> com <b><?= fp_moeda($sobraVal) ?></b>. Ao confirmar, o sistema lança a <b>saída</b> desse valor no caixa <?= fp_h($F['origem_nome']) ?> e a <b>entrada</b> no <?= fp_h($F['fu_nome']) ?>, os dois com data de <?= fp_br($fimAnt) ?>.
            <?php if ((int)$antigos[0]) { ?><div style="color:#b91c1c;margin-top:6px"><b>Atenção:</b> já existe <?= (int)$antigos[0] ?> saída com o código <?= FP_COD_SAIDA ?> nesse mês no caixa <?= fp_h($F['origem_nome']) ?> (<?= fp_moeda($antigos[1]) ?>), lançada à mão. Confira para não enviar duas vezes.</div><?php } ?>
            <form method="post" style="margin-top:10px" onsubmit="return confirm('Enviar <?= fp_moeda($sobraVal) ?> para o <?= fp_h($F['fu_nome']) ?>?')"><input type="hidden" name="tk" value="<?= fp_h($tk) ?>"><input type="hidden" name="acao" value="sobra"><input type="hidden" name="f" value="<?= (int)$F['idFundo'] ?>"><input type="hidden" name="sano" value="<?= $sobraAno ?>"><input type="hidden" name="smes" value="<?= $sobraMes ?>"><input type="hidden" name="conf" value="<?= number_format($sobraVal, 2, ',', '') ?>">
              <button class="btn btn-warning"><i class="fa fa-check"></i> Confirmar envio de <?= fp_moeda($sobraVal) ?></button></form>
          <?php } ?>
        </div></div>
<?php if (!fp_tem_movimento((int)$F['fu_idCaixa'])) { ?>
        <form method="post" class="fp-form on" style="background:#eff6ff;border-color:#bfdbfe"><input type="hidden" name="tk" value="<?= fp_h($tk) ?>"><input type="hidden" name="acao" value="abertura"><input type="hidden" name="f" value="<?= (int)$F['idFundo'] ?>">
          <b>Primeiro uso: quanto este fundo tem hoje?</b> <span style="color:#475569">Digite o valor guardado das sobras de antes. Ele vira o saldo de abertura.</span>
          <div class="fp-grid" style="margin-top:10px"><div><label>Data</label><input type="date" name="data" class="form-control" value="<?= fp_h($hoje) ?>" max="<?= fp_h($hoje) ?>" required></div>
            <div><label>Observação (opcional)</label><input type="text" name="obs" class="form-control" maxlength="120" placeholder="Ex.: conta poupança do banco X"></div>
            <div><label>Valor</label><input type="text" name="valor" class="form-control" inputmode="decimal" placeholder="0,00" required></div>
            <div style="align-self:end"><button class="btn btn-primary"><i class="fa fa-check"></i> Gravar saldo de abertura</button></div></div>
        </form>
<?php } ?>
      </div>
      <div class="fp-card"><?php fp_bloco_relatorio($F, $X, $M, $ano, $mes, $codNomeE, $codNomeS); ?></div>
<?php } ?>
    </section>
  </div>
  <?php @include __DIR__ . '/../' . $FP_AREA . '/rodape.php'; ?>
</div>
<script>
document.querySelectorAll('[data-abre]').forEach(function(b){ b.addEventListener('click', function(){ var id=b.getAttribute('data-abre'); document.querySelectorAll('.fp-form[id]').forEach(function(f){ f.classList.toggle('on', f.id===id && !f.classList.contains('on')); }); var f=document.getElementById(id); if(f && f.classList.contains('on')){ var i=f.querySelector('input[type=text]'); if(i) i.focus(); } }); });
</script>
</body>
</html>
