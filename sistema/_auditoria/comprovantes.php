<?php
// Tela "Comprovantes das saídas" — o tesoureiro anexa a nota/recibo de cada saída. 06/11/2026.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (function_exists('verifica')) verifica();
@include_once __DIR__ . '/../_trava_mes.php';
@include_once __DIR__ . '/../_alteracao.php';
require_once __DIR__ . '/base.php';
$AF_AREA = isset($AF_AREA) ? $AF_AREA : 'tesouraria';
$uid = (int)($_SESSION['idUsuario'] ?? 0); $niv = (int)($_SESSION['nivelUsuario'] ?? 0); $unome = (string)($_SESSION['nomeUsuario'] ?? '');
if (!$uid) { header('Location: ../login'); exit; }
af_tabelas4(); $db = af_db();
$meus = af_caixas_do_usuario($uid, $niv);
$tk = function_exists('trava_token') ? trava_token() : '';
$msg = $_SESSION['__cp_msg'] ?? null; unset($_SESSION['__cp_msg']);
$hoje = function_exists('trava_hoje') ? trava_hoje() : date('Y-m-d');
$limite = (float)af_config('limite_comprovante', '300');
$saida = function ($id) use ($db) { $st = $db->prepare("SELECT * FROM tb_saida WHERE idSaida = ?"); $st->execute(array((int)$id)); return $st->fetch() ?: null; };

// abrir um comprovante (só quem cuida daquele caixa)
if (!empty($_GET['ver'])) {
  $st = $db->prepare("SELECT c.*, s.sai_idCaixa FROM tb_comprovante c INNER JOIN tb_saida s ON s.idSaida = c.cp_idSaida WHERE c.idComp = ?"); $st->execute(array((int)$_GET['ver'])); $c = $st->fetch();
  $f = $c ? af_pasta_arquivos() . '/' . basename($c['cp_arquivo']) : '';
  if (!$c || !in_array((int)$c['sai_idCaixa'], $meus, true) || !is_file($f)) { http_response_code(404); echo 'Comprovante não encontrado.'; exit; }
  header('Content-Type: ' . ($c['cp_mime'] ?: 'application/octet-stream')); header('Content-Disposition: inline; filename="' . preg_replace('/[^\w.\-]/', '_', (string)$c['cp_nome']) . '"'); header('X-Content-Type-Options: nosniff'); readfile($f); exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $volta = function ($m) { $_SESSION['__cp_msg'] = $m; header('Location: comprovantes-saidas' . (!empty($_POST['q']) ? '?q=' . urlencode($_POST['q']) : '')); exit; };
  if (function_exists('trava_token_ok') && !trava_token_ok()) $volta(array('erro', 'A página ficou aberta muito tempo. Tente de novo.'));
  $s = $saida($_POST['id'] ?? 0);
  if (!$s || !in_array((int)$s['sai_idCaixa'], $meus, true)) $volta(array('erro', 'Saída não encontrada ou de outro caixa.'));
  if (($_POST['acao'] ?? '') === 'remover' && $niv === 1) { $db->prepare("UPDATE tb_comprovante SET cp_status = 0 WHERE idComp = ? AND cp_idSaida = ?")->execute(array((int)$_POST['comp'], (int)$s['idSaida'])); $volta(array('ok', 'Comprovante retirado (o arquivo continua guardado).')); }
  $F = $_FILES['arq'] ?? null;
  if (!$F || empty($F['tmp_name']) || !is_uploaded_file($F['tmp_name'])) $volta(array('erro', 'Escolha a foto ou o PDF do comprovante.'));
  if ($F['size'] > 20 * 1024 * 1024) $volta(array('erro', 'Arquivo muito grande (máximo 20 MB).'));
  $mime = function_exists('mime_content_type') ? (string)mime_content_type($F['tmp_name']) : '';
  $ok = array('application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp');
  if (!isset($ok[$mime])) $volta(array('erro', 'Envie foto (JPG, PNG, WEBP) ou PDF.'));
  $pasta = af_pasta_arquivos(); $base = 'comp_' . (int)$s['idSaida'] . '_' . bin2hex(random_bytes(8));
  $tam = (int)$F['size']; $prev = null;
  if ($mime !== 'application/pdf' && ($red = af_reduzir_imagem($F['tmp_name'], $pasta . '/' . $base))) { list($nome, $mime, $tam) = $red; }   // foto reduzida (~250 KB)
  else {
    $nome = $base . '.' . $ok[$mime];
    if (!move_uploaded_file($F['tmp_name'], $pasta . '/' . $nome)) $volta(array('erro', 'Não consegui guardar o arquivo. Tente de novo.'));
    if ($mime === 'application/pdf') { $l = af_pdf_para_imagens($pasta . '/' . $nome, $pasta . '/prev_' . $base); if ($l) $prev = implode(',', $l); }
  }
  $db->prepare("INSERT INTO tb_comprovante (cp_idSaida, cp_arquivo, cp_nome, cp_mime, cp_tamanho, cp_idUsuario, cp_nomeUsuario, cp_quando, cp_preview) VALUES (?,?,?,?,?,?,?,NOW(),?)")->execute(array((int)$s['idSaida'], $nome, mb_substr((string)$F['name'], 0, 200), $mime, (int)$tam, $uid, $unome, $prev));
  unset($_SESSION['__af_novos']);
  $volta(array('ok', 'Comprovante anexado à saída nº ' . (int)$s['idSaida'] . ' (' . number_format($tam / 1024, 0, ',', '.') . ' KB guardados).'));
}
$q = trim((string)($_GET['q'] ?? '')); $so = ($_GET['so'] ?? '') === 'sem';
$de = preg_match('#^\d{4}-\d{2}-\d{2}$#', $_GET['de'] ?? '') ? $_GET['de'] : date('Y-m-d', strtotime($hoje . ' -60 days'));
$lista = array();
if ($meus) {
  $p = array($de); $w = "s.sai_data >= ? AND s.sai_idCaixa IN (" . implode(',', array_map('intval', $meus)) . ")";
  if ($q !== '') { if (is_numeric(str_replace(array('.', ','), '', $q))) { $w .= " AND (s.idSaida = ? OR ROUND(s.sai_valor,2) = ?)"; $p[] = (int)$q; $p[] = (float)str_replace(',', '.', str_replace('.', '', $q)); } else { $w .= " AND s.sai_nomeRecebedor LIKE ?"; $p[] = '%' . $q . '%'; } }
  if ($so) $w .= " AND NOT EXISTS (SELECT 1 FROM tb_comprovante c WHERE c.cp_idSaida = s.idSaida AND c.cp_status = 1)";
  $st = $db->prepare("SELECT s.*, (SELECT GROUP_CONCAT(c.idComp) FROM tb_comprovante c WHERE c.cp_idSaida = s.idSaida AND c.cp_status = 1) AS comps FROM tb_saida s WHERE $w ORDER BY s.sai_data DESC, s.idSaida DESC LIMIT 150"); $st->execute($p); $lista = $st->fetchAll();
}
$cxNome = array(); foreach (af_caixas() as $c) $cxNome[(int)$c['idCaixa']] = $c['caixa_nome'];
$codS = array(); foreach (af_codigos('s') as $c) $codS[(int)$c['num']] = $c['descr'];
?>
<!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8"><meta http-equiv="X-UA-Compatible" content="IE=edge"><title>Comprovantes das saídas - @@IGREJA_NOME_CURTO@@</title>
<meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
<link rel="stylesheet" href="../css/bootstrap.min.css"><link rel="stylesheet" href="../fa/css/font-awesome.min.css"><link rel="stylesheet" href="../css/AdminLTE.min.css"><link rel="stylesheet" href="../css/skin-red.css"><link rel="stylesheet" href="../css/style.css">
<link rel="shortcut icon" href="../img/favicon.png"><script src="../js/jquery.min.js"></script><script src="../js/bootstrap.min.js"></script>
<style>.cp{max-width:1100px}.cp-topo{background:linear-gradient(135deg,#7c3aed,#4f46e5);color:#fff;border-radius:16px;padding:18px 20px;margin:6px 0 14px}.cp-topo h3{margin:0;font-weight:800}.cp-topo p{margin:4px 0 0;opacity:.95}
.cp-card{background:#fff;border-radius:14px;padding:16px;margin-bottom:14px;box-shadow:0 1px 3px rgba(15,23,42,.08);border:1px solid #eef0f6}.cp-msg{padding:12px 14px;border-radius:10px;margin-bottom:14px;font-weight:600}.cp-msg.ok{background:#ecfdf5;color:#047857}.cp-msg.erro{background:#fef2f2;color:#b91c1c}
.cp-l{display:grid;grid-template-columns:90px 1fr 120px 260px;gap:10px;align-items:center;padding:10px 0;border-bottom:1px solid #eef0f6}.cp-l .v{text-align:right;font-weight:700}.cp-l small{color:#64748b}
.tag{display:inline-block;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:700}.tag.ok{background:#dcfce7;color:#166534}.tag.er{background:#fee2e2;color:#991b1b}.tag.ci{background:#e2e8f0;color:#334155}
.cp-up{display:flex;gap:6px;align-items:center;flex-wrap:wrap}.cp-up input[type=file]{max-width:170px;font-size:12px}.cp-barra{display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end}.cp-barra label{font-size:12px;color:#475569;margin:0;display:block}
@media(max-width:760px){.cp-l{grid-template-columns:1fr 1fr}.cp-l .d{grid-column:1/-1}}</style></head>
<body class="hold-transition skin-red sidebar-mini"><div class="wrapper"><?php include __DIR__ . '/../' . $AF_AREA . '/Menu.php'; ?>
<div class="content-wrapper"><section class="content cp">
  <div class="cp-topo"><h3><i class="fa fa-paperclip"></i> Comprovantes das saídas</h3><p>Anexe a foto da nota ou do recibo de cada pagamento. Saídas a partir de <?= af_moeda($limite) ?> sem comprovante aparecem nos alertas do presidente.</p></div>
  <?php if ($msg) { ?><div class="cp-msg <?= $msg[0] === 'ok' ? 'ok' : 'erro' ?>"><?= af_h($msg[1]) ?></div><?php } ?>
  <div class="cp-card"><form method="get" class="cp-barra"><div><label>Desde</label><input type="date" name="de" value="<?= af_h($de) ?>" class="form-control"></div>
    <div style="flex:1;min-width:180px"><label>Procurar (nome, valor ou nº)</label><input type="text" name="q" value="<?= af_h($q) ?>" class="form-control"></div>
    <label style="display:flex;gap:6px;align-items:center;margin-bottom:8px"><input type="checkbox" name="so" value="sem"<?= $so ? ' checked' : '' ?>> só sem comprovante</label><button class="btn btn-default"><i class="fa fa-search"></i> Ver</button></form></div>
  <div class="cp-card">
  <?php foreach ($lista as $s) { $comps = $s['comps'] ? explode(',', $s['comps']) : array(); $precisa = (float)$s['sai_valor'] >= $limite; ?>
    <div class="cp-l"><div><b><?= af_h(af_br($s['sai_data'])) ?></b><br><small>nº <?= (int)$s['idSaida'] ?></small></div>
      <div class="d"><?= af_h($s['sai_nomeRecebedor']) ?><br><small><?= (int)$s['sai_idOperacao'] ?> · <?= af_h($codS[(int)$s['sai_idOperacao']] ?? '') ?> · <?= af_h($cxNome[(int)$s['sai_idCaixa']] ?? '') ?></small></div>
      <div class="v"><?= af_moeda($s['sai_valor']) ?><br><?= $comps ? '<span class="tag ok">com comprovante</span>' : ($precisa ? '<span class="tag er">sem comprovante</span>' : '<span class="tag ci">sem comprovante</span>') ?></div>
      <div><a target="_blank" class="btn btn-warning btn-xs" title="Imprimir o cupom para assinatura" href="GerarCupom?idOperacao=<?= (int)$s['idSaida'] ?>&tipo=2"><i class="fa fa-print"></i> Cupom</a> &nbsp;<?php foreach ($comps as $i => $c) { ?><a target="_blank" href="comprovantes-saidas?ver=<?= (int)$c ?>"><i class="fa fa-file-o"></i> ver <?= count($comps) > 1 ? $i + 1 : '' ?></a>
          <?php if ($niv === 1) { ?><form method="post" style="display:inline" onsubmit="return confirm('Retirar este comprovante?')"><input type="hidden" name="tk" value="<?= af_h($tk) ?>"><input type="hidden" name="acao" value="remover"><input type="hidden" name="id" value="<?= (int)$s['idSaida'] ?>"><input type="hidden" name="comp" value="<?= (int)$c ?>"><button class="btn btn-link btn-xs" style="color:#b91c1c">retirar</button></form><?php } ?> &nbsp;<?php } ?>
        <form method="post" enctype="multipart/form-data" class="cp-up"><input type="hidden" name="tk" value="<?= af_h($tk) ?>"><input type="hidden" name="id" value="<?= (int)$s['idSaida'] ?>"><input type="hidden" name="q" value="<?= af_h($q) ?>">
          <input type="file" name="arq" accept="image/*,.pdf" capture="environment" required><button class="btn btn-primary btn-sm"><i class="fa fa-upload"></i> <?= $comps ? 'Mais um' : 'Anexar' ?></button></form></div></div>
  <?php } if (!$lista) { ?><p style="color:#64748b;text-align:center;padding:20px">Nenhuma saída encontrada.</p><?php } ?>
  </div>
</section></div><?php @include __DIR__ . '/../' . $AF_AREA . '/rodape.php'; ?></div></body></html>
