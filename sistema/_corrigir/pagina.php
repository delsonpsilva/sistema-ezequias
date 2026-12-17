<?php
// "Corrigir um lançamento" — porta de entrada visível para os tesoureiros pedirem correção (04/11/2026).
// Usa o motor que já existe (_alteracao.php): o pedido vai para o presidente aprovar em admin/alteracoes.php.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (function_exists('verifica')) verifica();
@include_once __DIR__ . '/../bd/ManipulaDados.php';
require_once __DIR__ . '/../_trava_mes.php';
require_once __DIR__ . '/../_alteracao.php';
@include_once __DIR__ . '/../bd/PDOConn.php';

// abre a conexão antiga (mysql_*) que o motor de correção usa — as outras telas abrem do mesmo jeito
function cr_conexao_ok() {
  if (!function_exists('mysql_query')) return false;
  try { $r = @mysql_query('SELECT 1'); return $r ? true : false; } catch (Throwable $e) { return false; }
}
function cr_conectar() {
  try { if (class_exists('ManipulaDados')) $GLOBALS['__cr_md'] = new ManipulaDados(); } catch (Throwable $e) { }
  if (cr_conexao_ok()) return;
  try { if (function_exists('trava_db')) @trava_db(); } catch (Throwable $e) { }
  if (cr_conexao_ok()) return;
  try {
    if (function_exists('mysql_connect') && defined('SERVER')) {
      $l = @mysql_connect(SERVER, USER, PASSWORD);
      if ($l) { @mysql_select_db(DBNAME, $l); if (function_exists('mysql_set_charset')) @mysql_set_charset('utf8', $l); }
    }
  } catch (Throwable $e) { }
}
cr_conectar();

$CR_AREA = isset($CR_AREA) ? $CR_AREA : 'tesouraria';
list($uid, $niv, $unome) = trava_sessao();
if (!$uid) { header('Location: ../login'); exit; }
function cr_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function cr_db() {
  static $d = null;
  if (!$d) $d = new PDO('mysql:host=' . SERVER . ';dbname=' . DBNAME . ';charset=utf8', USER, PASSWORD, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC));
  return $d;
}
function cr_br($d) { return preg_match('#^(\d{4})-(\d{2})-(\d{2})#', (string)$d, $m) ? "$m[3]/$m[2]/$m[1]" : (string)$d; }
function cr_iso($d) { $d = trim((string)$d); if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $d, $m) && checkdate((int)$m[2], (int)$m[1], (int)$m[3])) return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]); if (preg_match('#^\d{4}-\d{2}-\d{2}$#', $d)) return $d; return ''; }
function cr_moeda($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }

// caixas que este usuário enxerga (mesma regra do _alteracao.php)
function cr_filtro_caixa($prefixo) {
  global $niv;
  $cx = $prefixo . '_idCaixa';
  if ($niv === 1) return '';
  $mis = (int)alt_caixa_missoes();
  if ($niv === 6) return " AND $cx = $mis";
  if ($niv === 7) { $dep = (int)($_SESSION['__alt_cx_dep'] ?? 0); return $dep > 0 ? " AND $cx = $dep" : ' AND 1=0'; }
  if ($niv === 2 || $niv === 4) { $fora = array_filter(array_map('intval', array_merge(array($mis), (array)alt_caixas_departamentos()))); return $fora ? " AND $cx NOT IN (" . implode(',', $fora) . ")" : ''; }
  return ' AND 1=0';
}

$tipo = (($_REQUEST['t'] ?? 'e') === 's') ? 's' : 'e';
$P = $tipo === 'e' ? 'ent' : 'sai';
$T = $tipo === 'e' ? 'tb_entrada' : 'tb_saida';
$K = $tipo === 'e' ? 'idEntrada' : 'idSaida';
$NOME = $tipo === 'e' ? 'ent_nomeContribuinte' : 'sai_nomeRecebedor';
$msg = null;
$id = (int)($_REQUEST['id'] ?? 0);

/* ------------------------- enviar o pedido ------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
  if (!trava_token_ok()) $msg = array('erro', 'A página ficou aberta muito tempo. Tente de novo.');
  else {
    $l = alt_lanc($tipo, $id);
    $motivo = trim((string)($_POST['motivo'] ?? ''));
    if (!$l) $msg = array('erro', 'Lançamento não encontrado.');
    elseif (!alt_pode($l)) $msg = array('erro', 'Você não tem permissão sobre este lançamento.');
    elseif (alt_pendente_do_lanc($tipo, $id)) $msg = array('erro', 'Já existe um pedido aguardando o presidente para este lançamento.');
    elseif (mb_strlen($motivo) < 5) $msg = array('erro', 'Explique o motivo da correção (pelo menos algumas palavras).');
    else {
      $acao = ($_POST['acao'] ?? '') === 'excluir' ? 'excluir' : 'alterar';
      $depois = array();
      if ($acao === 'alterar') {
        $novos = array();
        $marc = (array)($_POST['errado'] ?? array());
        if (in_array('nome', $marc, true)) $novos['nome'] = trim((string)$_POST['nome']);
        if (in_array('valor', $marc, true)) { $v = alt_num($_POST['valor'] ?? ''); if ($v === null || $v <= 0) $msg = array('erro', 'Valor certo inválido. Exemplo: 150,00'); else $novos['valor'] = $v; }
        if (in_array('data', $marc, true)) { $d = cr_iso($_POST['data'] ?? ''); if ($d === '') $msg = array('erro', 'Data certa inválida. Use dd/mm/aaaa.'); else $novos['data'] = $d; }
        if (in_array('op', $marc, true)) $novos['op'] = (int)$_POST['op'];
        if (in_array('cong', $marc, true)) $novos['cong'] = (int)$_POST['cong'];
        if (!$msg) {
          $depois = alt_diferenca($l, $novos);
          if (!$depois) $msg = array('erro', 'Marque o que está errado e preencha o valor certo (diferente do atual).');
        }
      }
      if (!$msg) {
        $r = alt_criar($l, $acao, $depois, $motivo);
        $ped = alt_pendente_do_lanc($tipo, $id);
        if (is_array($r) && isset($r[0]) && $r[0] === false) $msg = array('erro', (string)($r[1] ?? 'Não foi possível registrar o pedido.'));
        elseif ($niv === 1) $msg = array('ok', 'Correção aplicada (você é o administrador, então já foi aprovada).');
        elseif ($ped || $r) { $_SESSION['cr_msg'] = array('ok', 'Pedido enviado ao presidente. Você acompanha a resposta em "Meus pedidos".'); header('Location: corrigir-lancamento?aba=pedidos'); exit; }
        else $msg = array('erro', is_string($r) && $r !== '' ? $r : 'Não foi possível registrar o pedido.');
      }
    }
  }
}
if (!$msg && !empty($_SESSION['cr_msg'])) { $msg = $_SESSION['cr_msg']; } unset($_SESSION['cr_msg']);
$aba = ($_GET['aba'] ?? '') === 'pedidos' ? 'pedidos' : 'corrigir';
$tk = trava_token();
$pendMeus = (int)alt_meus_pendentes($uid);

// dados para a tela
$congs = cr_db()->query("SELECT idCongregacao, TRIM(cong_nome) n FROM tb_congregacao ORDER BY cong_nome")->fetchAll();
$congNome = array(); foreach ($congs as $c) $congNome[(int)$c['idCongregacao']] = $c['n'];
$codigos = $tipo === 'e' ? cr_db()->query("SELECT codE_numero n, codE_descricao d FROM tb_codigo_entrada ORDER BY codE_numero")->fetchAll()
                         : cr_db()->query("SELECT codS_numero n, codS_descricao d FROM tb_codigo_saida ORDER BY codS_numero")->fetchAll();
$codNome = array(); foreach ($codigos as $c) $codNome[(int)$c['n']] = $c['d'];
$lanc = $id > 0 ? alt_lanc($tipo, $id) : null;
if ($lanc && !alt_pode($lanc)) $lanc = null;
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Corrigir um lançamento - @@IGREJA_NOME_CURTO@@</title>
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
    .cr{max-width:1100px}
    .cr-topo{background:linear-gradient(135deg,#f59e0b,#ea580c);color:#fff;border-radius:16px;padding:18px 20px;margin:6px 0 16px;display:flex;gap:14px;align-items:center}
    .cr-topo .ic{width:52px;height:52px;border-radius:14px;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:24px;flex:0 0 auto}
    .cr-topo h3{margin:0;font-weight:800}.cr-topo p{margin:4px 0 0;opacity:.95}
    .cr-passos{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0 0}.cr-passos span{background:rgba(255,255,255,.2);border-radius:999px;padding:4px 10px;font-size:12.5px;font-weight:600}
    .cr-abas{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px}
    .cr-abas a{padding:9px 16px;border-radius:999px;background:#eef0f6;color:#334155;font-weight:600;text-decoration:none}
    .cr-abas a.on{background:#ea580c;color:#fff}
    .cr-abas .n{display:inline-block;min-width:20px;margin-left:6px;padding:0 6px;border-radius:999px;background:#ef4444;color:#fff;font-size:12px;text-align:center}
    .cr-card{background:#fff;border-radius:14px;padding:18px;margin-bottom:16px;box-shadow:0 1px 3px rgba(15,23,42,.08);border:1px solid #eef0f6}
    .cr-card h4{margin:0 0 12px;font-weight:700}
    .cr-msg{padding:12px 14px;border-radius:10px;margin-bottom:14px;font-weight:600}.cr-msg.ok{background:#ecfdf5;color:#047857}.cr-msg.erro{background:#fef2f2;color:#b91c1c}
    .cr-busca{display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end}.cr-busca .c{display:flex;flex-direction:column;gap:4px}.cr-busca label{font-size:13px;color:#475569;margin:0}
    .cr-tab{width:100%;border-collapse:collapse;font-size:14px}.cr-tab th{background:#f8fafc;color:#475569}.cr-tab th,.cr-tab td{padding:8px;border-bottom:1px solid #eef0f6;vertical-align:middle}.cr-tab .v{text-align:right;white-space:nowrap}
    .cr-tag{display:inline-block;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:700}.cr-tag.am{background:#fef9c3;color:#854d0e}.cr-tag.ok{background:#dcfce7;color:#166534}.cr-tag.er{background:#fee2e2;color:#991b1b}.cr-tag.ci{background:#e2e8f0;color:#334155}
    .cr-campo{display:grid;grid-template-columns:150px 1fr 1fr;gap:10px;align-items:center;padding:10px 0;border-bottom:1px dashed #eef0f6}
    .cr-campo .atual{color:#334155;background:#f8fafc;border-radius:8px;padding:8px 10px;min-height:38px}
    .cr-campo label.chk{display:flex;gap:8px;align-items:center;font-weight:600;margin:0;cursor:pointer}
    .cr-campo .novo{opacity:.35;pointer-events:none}.cr-campo.on .novo{opacity:1;pointer-events:auto}.cr-campo.on .atual{text-decoration:line-through;color:#b91c1c}
    .cr-cab{display:grid;grid-template-columns:150px 1fr 1fr;gap:10px;font-size:12px;text-transform:uppercase;color:#64748b;font-weight:700;letter-spacing:.04em}
    .cr-excluir{background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:10px 12px;margin-top:12px}
    @media(max-width:700px){.cr-campo,.cr-cab{grid-template-columns:1fr}.cr-cab{display:none}.cr-tab .hm{display:none}}
  </style>
</head>
<body class="hold-transition skin-red sidebar-mini">
<div class="wrapper">
  <?php include __DIR__ . '/../' . $CR_AREA . '/Menu.php'; ?>
  <div class="content-wrapper">
    <section class="content cr">
      <div class="cr-topo"><div class="ic"><i class="fa fa-wrench"></i></div><div>
        <h3>Corrigir um lançamento</h3>
        <p>Lançou algo errado? Peça a correção aqui. O presidente confere e aprova — depois de aprovado, o sistema corrige sozinho.</p>
        <div class="cr-passos"><span>1. Ache o lançamento</span><span>2. Marque o que está errado</span><span>3. Escreva o certo e o motivo</span><span>4. O presidente aprova</span></div>
      </div></div>
      <?php if ($msg) { ?><div class="cr-msg <?= $msg[0] === 'ok' ? 'ok' : 'erro' ?>"><?= cr_h($msg[1]) ?></div><?php } ?>
      <div class="cr-abas">
        <a href="corrigir-lancamento" class="<?= $aba === 'corrigir' ? 'on' : '' ?>"><i class="fa fa-search"></i> Pedir correção</a>
        <a href="corrigir-lancamento?aba=pedidos" class="<?= $aba === 'pedidos' ? 'on' : '' ?>"><i class="fa fa-list"></i> Meus pedidos<?php if ($pendMeus) { ?><span class="n"><?= $pendMeus ?></span><?php } ?></a>
        <?php if ($niv === 1) { ?><a href="../admin/alteracoes.php"><i class="fa fa-check-square-o"></i> Aprovar pedidos<?php $pa = (int)alt_pendentes(); if ($pa) { ?><span class="n"><?= $pa ?></span><?php } ?></a><?php } ?>
      </div>

<?php if ($aba === 'pedidos') {
  $peds = cr_db()->prepare("SELECT * FROM tb_alteracao_pedido WHERE ped_idUsuario = ? ORDER BY idPed DESC LIMIT 40"); $peds->execute(array($uid)); $peds = $peds->fetchAll(); ?>
      <div class="cr-card">
        <?php if (!$peds) { ?><p style="color:#64748b">Você ainda não fez nenhum pedido de correção.</p><?php } else { ?>
        <div class="table-responsive"><table class="cr-tab"><thead><tr><th>Pedido</th><th>Lançamento</th><th>O que pediu</th><th>Situação</th><th class="hm">Resposta do presidente</th></tr></thead><tbody>
        <?php foreach ($peds as $p) { $a = alt_dejson($p['ped_antes']); $d = alt_dejson($p['ped_depois']);
          $st = array('pendente' => array('am', 'Aguardando o presidente'), 'aprovado' => array('ok', 'Aprovado e corrigido'), 'recusado' => array('er', 'Recusado'), 'cancelado' => array('ci', 'Cancelado'));
          $s = $st[$p['ped_status']] ?? array('ci', $p['ped_status']);
          $o = array();
          if ($p['ped_acao'] === 'excluir') $o[] = 'Excluir o lançamento';
          foreach (array('nome' => 'Nome', 'valor' => 'Valor', 'data' => 'Data', 'op' => 'Código', 'cong' => 'Congregação') as $k => $r) if (array_key_exists($k, $d)) {
            $de = $a[$k] ?? ''; $pa = $d[$k];
            if ($k === 'valor') { $de = cr_moeda($de); $pa = cr_moeda($pa); } elseif ($k === 'data') { $de = cr_br($de); $pa = cr_br($pa); } elseif ($k === 'cong') { $de = $congNome[(int)$de] ?? $de; $pa = $congNome[(int)$pa] ?? $pa; }
            $o[] = $r . ': ' . cr_h($de) . ' → <b>' . cr_h($pa) . '</b>';
          } ?>
          <tr><td>nº <?= (int)$p['idPed'] ?><br><small style="color:#64748b"><?= cr_h(cr_br($p['ped_criado'])) ?></small></td>
            <td><?= cr_h(alt_tipo_nome($p['ped_tipo'])) ?> nº <?= (int)$p['ped_idLanc'] ?><br><small style="color:#64748b"><?= cr_h($a['nome'] ?? '') ?></small></td>
            <td><?= implode('<br>', $o) ?><br><small style="color:#64748b">Motivo: <?= cr_h($p['ped_motivo']) ?></small></td>
            <td><span class="cr-tag <?= $s[0] ?>"><?= cr_h($s[1]) ?></span></td>
            <td class="hm"><?= cr_h($p['ped_resposta']) ?></td></tr>
        <?php } ?></tbody></table></div><?php } ?>
      </div>

<?php } elseif ($lanc) { $f = alt_foto($lanc); $pend = alt_pendente_do_lanc($tipo, $id); ?>
      <div class="cr-card">
        <h4><?= cr_h(alt_tipo_nome($tipo)) ?> nº <?= (int)$id ?> <a href="corrigir-lancamento?t=<?= $tipo ?>" class="btn btn-default btn-sm pull-right"><i class="fa fa-arrow-left"></i> Escolher outro</a></h4>
        <?php if ($pend) { ?>
          <div class="cr-msg erro" style="background:#fef9c3;color:#854d0e">Este lançamento já tem um pedido (nº <?= (int)$pend['idPed'] ?>) aguardando o presidente. Acompanhe em "Meus pedidos".</div>
        <?php } else { ?>
        <form method="post" id="crForm">
          <input type="hidden" name="tk" value="<?= cr_h($tk) ?>"><input type="hidden" name="t" value="<?= $tipo ?>"><input type="hidden" name="id" value="<?= (int)$id ?>">
          <div class="cr-cab"><div>Está errado?</div><div>Como está hoje</div><div>Como deve ficar</div></div>
          <?php $campos = array(
            'nome' => array($tipo === 'e' ? 'Nome do contribuinte' : 'Nome do recebedor', $f['nome'] ?? '', '<input class="form-control" name="nome" maxlength="200" value="' . cr_h($f['nome'] ?? '') . '">'),
            'valor' => array('Valor', cr_moeda($f['valor'] ?? 0), '<input class="form-control" name="valor" inputmode="decimal" placeholder="0,00" value="' . cr_h(number_format((float)($f['valor'] ?? 0), 2, ',', '.')) . '">'),
            'data' => array('Data', cr_br($f['data'] ?? ''), '<input class="form-control" name="data" placeholder="dd/mm/aaaa" value="' . cr_h(cr_br($f['data'] ?? '')) . '">'),
            'op' => array('Código da operação', (($f['op'] ?? '') . ' · ' . ($codNome[(int)($f['op'] ?? 0)] ?? ($f['op_desc'] ?? ''))), null),
            'cong' => array('Congregação', $congNome[(int)($f['cong'] ?? 0)] ?? '', null),
          );
          foreach ($campos as $k => $c) { ?>
            <div class="cr-campo" data-k="<?= $k ?>">
              <label class="chk"><input type="checkbox" name="errado[]" value="<?= $k ?>"> <?= cr_h($c[0]) ?></label>
              <div class="atual"><?= cr_h($c[1]) ?></div>
              <div class="novo"><?php
                if ($k === 'op') { echo '<select class="form-control" name="op">'; foreach ($codigos as $o) echo '<option value="' . (int)$o['n'] . '"' . ((int)$o['n'] === (int)($f['op'] ?? 0) ? ' selected' : '') . '>' . (int)$o['n'] . ' · ' . cr_h($o['d']) . '</option>'; echo '</select>'; }
                elseif ($k === 'cong') { echo '<select class="form-control" name="cong">'; foreach ($congs as $o) echo '<option value="' . (int)$o['idCongregacao'] . '"' . ((int)$o['idCongregacao'] === (int)($f['cong'] ?? 0) ? ' selected' : '') . '>' . cr_h($o['n']) . '</option>'; echo '</select>'; }
                else echo $c[2]; ?></div>
            </div>
          <?php } ?>
          <div class="cr-excluir"><label style="margin:0;cursor:pointer"><input type="checkbox" name="acao" value="excluir" id="crExcluir"> <b>Excluir este lançamento</b> <span style="color:#64748b">(foi lançado em duplicidade ou não deveria existir)</span></label></div>
          <div style="margin-top:14px"><label style="font-weight:700">Motivo da correção <span style="color:#b91c1c">*</span></label>
            <textarea class="form-control" name="motivo" rows="3" maxlength="500" required placeholder="Ex.: digitei 1.500,00 mas o dízimo foi de 150,00"></textarea></div>
          <div style="margin-top:14px;text-align:right"><button class="btn btn-warning btn-lg" style="background:#ea580c;border-color:#ea580c"><i class="fa fa-paper-plane"></i> <?= $niv === 1 ? 'Corrigir agora' : 'Enviar pedido ao presidente' ?></button></div>
        </form>
        <?php } ?>
      </div>

<?php } else {
  $q = trim((string)($_GET['q'] ?? '')); $dIni = cr_iso($_GET['de'] ?? ''); $dFim = cr_iso($_GET['ate'] ?? '');
  $w = cr_filtro_caixa($P); $par = array();
  if ($q !== '') {
    if (ctype_digit(str_replace(array('.', ','), '', $q)) && strpos($q, ',') === false && strpos($q, '.') === false) { $w .= " AND ($K = ? OR $NOME LIKE ?)"; $par[] = (int)$q; $par[] = "%$q%"; }
    elseif (alt_num($q) !== null && preg_match('/^[\d.,]+$/', $q)) { $w .= " AND ABS({$P}_valor - ?) < 0.005"; $par[] = alt_num($q); }
    else { $w .= " AND $NOME LIKE ?"; $par[] = "%$q%"; }
  }
  if ($dIni) { $w .= " AND {$P}_data >= ?"; $par[] = $dIni; }
  if ($dFim) { $w .= " AND {$P}_data <= ?"; $par[] = $dFim; }
  if ($q === '' && !$dIni && !$dFim) $w .= " AND {$P}_data >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)";
  $st = cr_db()->prepare("SELECT $K AS id, $NOME AS nome, {$P}_valor AS valor, {$P}_data AS data, {$P}_idOperacao AS op, {$P}_idCongregacao AS cong,
                            (SELECT caixa_nome FROM tb_tipo_caixa WHERE idCaixa = {$P}_idCaixa) AS caixa
                          FROM $T WHERE 1=1 $w ORDER BY {$P}_data DESC, $K DESC LIMIT 80");
  $st->execute($par); $lista = $st->fetchAll();
  $pendIds = array(); foreach (cr_db()->query("SELECT ped_idLanc FROM tb_alteracao_pedido WHERE ped_status = 'pendente' AND ped_tipo = '$tipo'") as $r) $pendIds[(int)$r['ped_idLanc']] = 1; ?>
      <div class="cr-card">
        <h4>1. Ache o lançamento</h4>
        <form class="cr-busca" method="get">
          <div class="c"><label>Tipo</label><select name="t" class="form-control"><option value="e" <?= $tipo === 'e' ? 'selected' : '' ?>>Entradas</option><option value="s" <?= $tipo === 's' ? 'selected' : '' ?>>Saídas</option></select></div>
          <div class="c" style="flex:1;min-width:220px"><label>Nome, valor ou nº de controle</label><input class="form-control" name="q" value="<?= cr_h($q) ?>" placeholder="Ex.: Maria, 150,00 ou 1068"></div>
          <div class="c"><label>De</label><input class="form-control" name="de" placeholder="dd/mm/aaaa" value="<?= cr_h($_GET['de'] ?? '') ?>" style="width:130px"></div>
          <div class="c"><label>Até</label><input class="form-control" name="ate" placeholder="dd/mm/aaaa" value="<?= cr_h($_GET['ate'] ?? '') ?>" style="width:130px"></div>
          <button class="btn btn-primary"><i class="fa fa-search"></i> Procurar</button>
        </form>
        <p style="color:#64748b;font-size:13px;margin:10px 0 0"><?= ($q === '' && !$dIni && !$dFim) ? 'Mostrando os lançamentos dos últimos 60 dias.' : count($lista) . ' lançamento(s) encontrado(s).' ?></p>
        <div class="table-responsive"><table class="cr-tab" style="margin-top:8px"><thead><tr><th>Controle</th><th>Data</th><th><?= $tipo === 'e' ? 'Contribuinte' : 'Recebedor' ?></th><th class="hm">Operação</th><th class="hm">Congregação / caixa</th><th class="v">Valor</th><th></th></tr></thead><tbody>
        <?php foreach ($lista as $l) { ?>
          <tr><td><?= str_pad((int)$l['id'], 4, '0', STR_PAD_LEFT) ?></td><td><?= cr_h(cr_br($l['data'])) ?></td><td><?= cr_h($l['nome']) ?></td>
            <td class="hm"><?= (int)$l['op'] ?> · <?= cr_h($codNome[(int)$l['op']] ?? '') ?></td><td class="hm"><?= cr_h($congNome[(int)$l['cong']] ?? '') ?><br><small style="color:#64748b"><?= cr_h($l['caixa']) ?></small></td>
            <td class="v"><?= cr_moeda($l['valor']) ?></td>
            <td><?php if (isset($pendIds[(int)$l['id']])) { ?><span class="cr-tag am">pedido aguardando</span><?php } else { ?><a class="btn btn-sm" style="background:#ea580c;color:#fff" href="corrigir-lancamento?t=<?= $tipo ?>&id=<?= (int)$l['id'] ?>"><i class="fa fa-wrench"></i> Corrigir</a><?php } ?></td></tr>
        <?php } ?>
        <?php if (!$lista) { ?><tr><td colspan="7" style="color:#64748b;text-align:center;padding:20px">Nenhum lançamento encontrado.</td></tr><?php } ?>
        </tbody></table></div>
      </div>
<?php } ?>
    </section>
  </div>
  <?php @include __DIR__ . '/../' . $CR_AREA . '/rodape.php'; ?>
</div>
<script>
(function(){
  var f=document.getElementById('crForm'); if(!f) return;
  f.querySelectorAll('.cr-campo').forEach(function(c){ var x=c.querySelector('input[type=checkbox]'); x.addEventListener('change',function(){ c.classList.toggle('on',x.checked); if(x.checked){var i=c.querySelector('.novo input,.novo select'); if(i) i.focus();} }); });
  var ex=document.getElementById('crExcluir');
  ex.addEventListener('change',function(){ f.querySelectorAll('.cr-campo').forEach(function(c){ c.style.opacity=ex.checked?.35:1; c.querySelector('input[type=checkbox]').disabled=ex.checked; }); });
  f.addEventListener('submit',function(e){
    if(!ex.checked && !f.querySelector('.cr-campo input[type=checkbox]:checked')){ alert('Marque o que está errado (ou a opção de excluir).'); e.preventDefault(); return; }
    if(!confirm(ex.checked?'Pedir a EXCLUSÃO deste lançamento?':'Enviar o pedido de correção?')) e.preventDefault();
  });
})();
</script>
<script src="../js/jquery.slimscroll.min.js"></script>
<script src="../js/fastclick.js"></script>
<script src="../js/adminlte.min.js"></script>
</body>
</html>
