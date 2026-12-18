<?php
// Lançamentos da congregação pelo link (protegido por PIN). Nada entra no caixa sem a aprovação da tesouraria.
require __DIR__ . '/../_lc/base.php';
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
session_name('IEADLC');
$lcHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
// o caminho do cookie sai do proprio endereco: assim funciona tambem quando
// a igreja instala o sistema numa subpasta, e nao na raiz do dominio
$lcPath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/lancar/index.php')), '/') . '/';
if ($lcPath === '/' || $lcPath === '') $lcPath = '/lancar/';
session_set_cookie_params(0, $lcPath, '', $lcHttps, true);
@session_start();

$tk = isset($_GET['t']) ? preg_replace('/[^a-f0-9]/', '', strtolower((string)$_GET['t'])) : '';
$db = null; $link = null; $erroFatal = '';
try {
  $db = lc_db();
  if (strlen($tk) >= 24) {
    $st = $db->prepare("SELECT l.*, TRIM(c.cong_nome) AS cong_nome FROM tb_lc_link l LEFT JOIN tb_congregacao c ON c.idCongregacao = l.lk_idCongregacao WHERE l.lk_token = ? AND l.lk_ativo = 1");
    $st->execute(array($tk));
    $link = $st->fetch();
  }
} catch (Throwable $e) { @error_log('[lancar] ' . $e->getMessage()); $erroFatal = 'Sistema indisponível no momento. Tente de novo em alguns minutos.'; }

function lcp_url($extra = array()) {
  global $tk;
  return '?' . http_build_query(array_merge(array('t' => $tk), $extra));
}
function lcp_flash($tipo, $msg) { $_SESSION['lcp_flash'] = array($tipo, $msg); }
function lcp_logado($link) {
  $k = (int)$link['idLink'];
  if (empty($_SESSION['lcp'][$k])) return false;
  $s = $_SESSION['lcp'][$k];
  if ($s['ate'] < time() || $s['fp'] !== substr(hash('sha256', $link['lk_pin_hash']), 0, 16)) { unset($_SESSION['lcp'][$k]); return false; }
  $_SESSION['lcp'][$k]['ate'] = time() + 8 * 3600;
  return true;
}
if (empty($_SESSION['lcp_csrf'])) $_SESSION['lcp_csrf'] = lc_aleatorio(16);
$csrf = $_SESSION['lcp_csrf'];
$logado = $link ? lcp_logado($link) : false;

/* ------------------------- busca de membros (ajax) ------------------------- */
if ($link && $logado && isset($_GET['acao']) && $_GET['acao'] === 'membros') {
  header('Content-Type: application/json; charset=utf-8');
  $q = trim((string)(isset($_GET['q']) ? $_GET['q'] : ''));
  if (mb_strlen($q) < 2) { echo '[]'; exit; }
  $st = $db->prepare("SELECT m.idMembro AS id, TRIM(m.mem_nome) AS nome FROM tb_membro m INNER JOIN tb_complemento c ON c.comp_idMembro = m.idMembro
                      WHERE c.comp_congregacao = ? AND m.mem_nome LIKE ? ORDER BY m.mem_nome LIMIT 12");
  $st->execute(array((int)$link['lk_idCongregacao'], '%' . $q . '%'));
  echo json_encode($st->fetchAll());
  exit;
}

$caixas = $link ? lc_link_caixas($link) : array();
$cx = isset($_REQUEST['c']) ? (int)$_REQUEST['c'] : ($caixas ? $caixas[0] : 0);
if (!in_array($cx, $caixas, true)) $cx = $caixas ? $caixas[0] : 0;

/* ------------------------- ações ------------------------- */
if ($link && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $_POST += array('acao' => '', 'nome' => '', 'operacao' => 0, 'valor' => '', 'data' => '', 'responsavel' => '', 'obs' => '', 'idItem' => 0, 'idLote' => 0, 'idMembro' => 0, 'pin' => '');
  $acao = (string)$_POST['acao'];
  $okCsrf = isset($_POST['csrf']) && hash_equals($csrf, (string)$_POST['csrf']);
  if (!$okCsrf) { lcp_flash('erro', 'A página ficou aberta muito tempo. Tente de novo.'); header('Location: ' . lcp_url(array('c' => $cx))); exit; }
  try {
    if ($acao === 'pin') {
      if ($link['lk_bloqueado_ate'] && $link['lk_bloqueado_ate'] > lc_agora()) {
        lcp_flash('erro', 'Muitas tentativas erradas. Aguarde até ' . lc_br_dt($link['lk_bloqueado_ate']) . ' ou peça ajuda à tesouraria.');
      } elseif (password_verify(preg_replace('/\D/', '', (string)$_POST['pin']), $link['lk_pin_hash'])) {
        session_regenerate_id(true);
        $_SESSION['lcp'][(int)$link['idLink']] = array('ate' => time() + 8 * 3600, 'fp' => substr(hash('sha256', $link['lk_pin_hash']), 0, 16));
        $db->prepare("UPDATE tb_lc_link SET lk_falhas = 0, lk_bloqueado_ate = NULL, lk_ultimo_uso = ? WHERE idLink = ?")->execute(array(lc_agora(), (int)$link['idLink']));
      } else {
        $f = (int)$link['lk_falhas'] + 1;
        if ($f >= 5) {
          $db->prepare("UPDATE tb_lc_link SET lk_falhas = 0, lk_bloqueado_ate = ? WHERE idLink = ?")->execute(array(date('Y-m-d H:i:s', time() + 15 * 60), (int)$link['idLink']));
          lcp_flash('erro', 'PIN errado 5 vezes. O acesso ficou bloqueado por 15 minutos.');
        } else {
          $db->prepare("UPDATE tb_lc_link SET lk_falhas = ? WHERE idLink = ?")->execute(array($f, (int)$link['idLink']));
          lcp_flash('erro', 'PIN incorreto. Restam ' . (5 - $f) . ' tentativa(s).');
        }
      }
      header('Location: ' . lcp_url()); exit;
    }
    if (!$logado) { header('Location: ' . lcp_url()); exit; }
    if ($acao === 'sair') { unset($_SESSION['lcp'][(int)$link['idLink']]); header('Location: ' . lcp_url()); exit; }
    if (!$cx) { lcp_flash('erro', 'Este link não tem nenhum caixa liberado. Fale com a tesouraria.'); header('Location: ' . lcp_url()); exit; }

    // rascunho atual deste caixa
    $stR = $db->prepare("SELECT idLote FROM tb_lc_lote WHERE lt_idLink = ? AND lt_idCaixa = ? AND lt_status = 'rascunho' ORDER BY idLote LIMIT 1");
    $stR->execute(array((int)$link['idLink'], $cx));
    $idRasc = (int)$stR->fetchColumn();
    $criaRasc = function () use ($db, $link, $cx) {
      $db->prepare("INSERT INTO tb_lc_lote (lt_idLink, lt_idCongregacao, lt_idCaixa, lt_status, lt_criado) VALUES (?,?,?, 'rascunho', ?)")
         ->execute(array((int)$link['idLink'], (int)$link['lk_idCongregacao'], $cx, lc_agora()));
      return (int)$db->lastInsertId();
    };

    if ($acao === 'add') {
      $nome = trim(preg_replace('/\s+/', ' ', mb_substr((string)$_POST['nome'], 0, 200)));
      $idM = (int)(isset($_POST['idMembro']) ? $_POST['idMembro'] : 0);
      $op = (int)$_POST['operacao'];
      $valor = lc_valor(isset($_POST['valor']) ? $_POST['valor'] : '');
      $data = (string)(isset($_POST['data']) ? $_POST['data'] : '');
      $stOp = $db->prepare("SELECT COUNT(*) FROM tb_codigo_entrada WHERE codE_numero = ?"); $stOp->execute(array($op));
      $erro = '';
      if ($nome === '') $erro = 'Escreva o nome do contribuinte.';
      elseif (!$stOp->fetchColumn()) $erro = 'Escolha a operação (dízimo, oferta…).';
      elseif ($valor === null) $erro = 'Valor inválido. Exemplo: 50,00';
      elseif ($valor > 1000000) $erro = 'Valor muito alto. Confira.';
      elseif (!lc_data_ok($data)) $erro = 'Data inválida.';
      elseif ($data > lc_hoje()) $erro = 'A data não pode ser no futuro.';
      elseif ($data < date('Y-m-d', strtotime('-120 days'))) $erro = 'Data muito antiga. Fale com a tesouraria.';
      if ($erro === '' && $idM > 0) {
        $stM = $db->prepare("SELECT TRIM(m.mem_nome) FROM tb_membro m INNER JOIN tb_complemento c ON c.comp_idMembro = m.idMembro WHERE m.idMembro = ? AND c.comp_congregacao = ?");
        $stM->execute(array($idM, (int)$link['lk_idCongregacao']));
        $nm = $stM->fetchColumn();
        if (!$nm || mb_strtolower($nm) !== mb_strtolower($nome)) $idM = 0;
      }
      if ($erro === '' && $idM <= 0) {
        // nome único exatamente igual a um membro desta congregação: liga ao cadastro dele
        $stM = $db->prepare("SELECT m.idMembro FROM tb_membro m INNER JOIN tb_complemento c ON c.comp_idMembro = m.idMembro WHERE TRIM(m.mem_nome) = ? AND c.comp_congregacao = ? LIMIT 2");
        $stM->execute(array($nome, (int)$link['lk_idCongregacao']));
        $ids = $stM->fetchAll(PDO::FETCH_COLUMN);
        $idM = count($ids) === 1 ? (int)$ids[0] : 1;
      }
      if ($erro !== '') { lcp_flash('erro', $erro); $_SESSION['lcp_form'] = $_POST; }
      else {
        if (!$idRasc) $idRasc = $criaRasc();
        $qt = $db->prepare("SELECT COUNT(*) FROM tb_lc_item WHERE it_idLote = ?"); $qt->execute(array($idRasc));
        if ((int)$qt->fetchColumn() >= 300) lcp_flash('erro', 'A lista chegou a 300 lançamentos. Envie esta e comece outra.');
        else {
          $db->prepare("INSERT INTO tb_lc_item (it_idLote, it_idMembro, it_nome, it_idOperacao, it_valor, it_data, it_status, it_criado) VALUES (?,?,?,?,?,?, 'pendente', ?)")
             ->execute(array($idRasc, $idM, $nome, $op, $valor, $data, lc_agora()));
          $_SESSION['lcp_form'] = array('operacao' => $op, 'data' => $data);
          lcp_flash('ok', 'Adicionado: ' . $nome . ' — R$ ' . lc_moeda($valor));
        }
      }
    } elseif ($acao === 'del') {
      $db->prepare("DELETE i FROM tb_lc_item i INNER JOIN tb_lc_lote l ON l.idLote = i.it_idLote WHERE i.idItem = ? AND l.lt_idLink = ? AND l.lt_status = 'rascunho'")
         ->execute(array((int)$_POST['idItem'], (int)$link['idLink']));
      lcp_flash('ok', 'Lançamento removido da lista.');
    } elseif ($acao === 'enviar') {
      $resp = trim(mb_substr((string)$_POST['responsavel'], 0, 150));
      $obs = trim(mb_substr((string)$_POST['obs'], 0, 500));
      $qt = $db->prepare("SELECT COUNT(*) FROM tb_lc_item WHERE it_idLote = ?"); $qt->execute(array($idRasc));
      if (!$idRasc || !(int)$qt->fetchColumn()) lcp_flash('erro', 'A lista está vazia.');
      elseif ($resp === '') lcp_flash('erro', 'Escreva seu nome para enviar.');
      else {
        $ip = isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]) : (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
        $db->prepare("UPDATE tb_lc_lote SET lt_status = 'enviado', lt_enviado = ?, lt_responsavel = ?, lt_obs = ?, lt_ip = ? WHERE idLote = ? AND lt_status = 'rascunho'")
           ->execute(array(lc_agora(), $resp, $obs, mb_substr($ip, 0, 45), $idRasc));
        $_SESSION['lcp_resp'] = $resp;
        lcp_flash('ok', 'Lista nº ' . $idRasc . ' enviada para a tesouraria. Você pode acompanhar a situação logo abaixo.');
      }
    } elseif ($acao === 'corrigir') {
      $idL = (int)$_POST['idLote'];
      $st = $db->prepare("SELECT * FROM tb_lc_lote WHERE idLote = ? AND lt_idLink = ? AND lt_status = 'devolvido'");
      $st->execute(array($idL, (int)$link['idLink']));
      $lv = $st->fetch();
      if ($lv) {
        $cx = (int)$lv['lt_idCaixa'];
        $stR->execute(array((int)$link['idLink'], $cx));
        $idR = (int)$stR->fetchColumn();
        if (!$idR) {
          $db->prepare("INSERT INTO tb_lc_lote (lt_idLink, lt_idCongregacao, lt_idCaixa, lt_status, lt_criado) VALUES (?,?,?, 'rascunho', ?)")
             ->execute(array((int)$link['idLink'], (int)$link['lk_idCongregacao'], $cx, lc_agora()));
          $idR = (int)$db->lastInsertId();
        }
        $db->prepare("UPDATE tb_lc_item SET it_idLote = ? WHERE it_idLote = ? AND it_status = 'pendente'")->execute(array($idR, $idL));
        $db->prepare("UPDATE tb_lc_lote SET lt_status = 'corrigido' WHERE idLote = ?")->execute(array($idL));
        lcp_flash('ok', 'Os lançamentos voltaram para a sua lista. Corrija o que for preciso e envie de novo.');
      }
    }
  } catch (Throwable $e) {
    @error_log('[lancar] ' . $e->getMessage());
    lcp_flash('erro', 'Não foi possível salvar agora. Tente de novo.');
  }
  header('Location: ' . lcp_url(array('c' => $cx))); exit;
}

$flash = isset($_SESSION['lcp_flash']) ? $_SESSION['lcp_flash'] : null; unset($_SESSION['lcp_flash']);
$form = isset($_SESSION['lcp_form']) ? $_SESSION['lcp_form'] : array(); unset($_SESSION['lcp_form']);

$itens = array(); $total = 0; $codigos = array(); $historico = array();
if ($link && $logado && $cx) {
  $codigos = $db->query("SELECT codE_numero, codE_descricao FROM tb_codigo_entrada ORDER BY codE_numero")->fetchAll();
  $st = $db->prepare("SELECT i.* FROM tb_lc_item i INNER JOIN tb_lc_lote l ON l.idLote = i.it_idLote WHERE l.lt_idLink = ? AND l.lt_idCaixa = ? AND l.lt_status = 'rascunho' ORDER BY i.idItem DESC");
  $st->execute(array((int)$link['idLink'], $cx));
  $itens = $st->fetchAll();
  foreach ($itens as $it) $total += (float)$it['it_valor'];
  $st = $db->prepare("SELECT l.*, (SELECT COUNT(*) FROM tb_lc_item i WHERE i.it_idLote = l.idLote) AS qtd,
                        (SELECT COALESCE(SUM(it_valor),0) FROM tb_lc_item i WHERE i.it_idLote = l.idLote) AS total,
                        (SELECT COUNT(*) FROM tb_lc_item i WHERE i.it_idLote = l.idLote AND i.it_status = 'recusado') AS recusados
                      FROM tb_lc_lote l WHERE l.lt_idLink = ? AND l.lt_status IN ('enviado','aprovado','devolvido') ORDER BY l.idLote DESC LIMIT 12");
  $st->execute(array((int)$link['idLink']));
  $historico = $st->fetchAll();
}
$codNome = array(); foreach ($codigos as $c) $codNome[(int)$c['codE_numero']] = $c['codE_descricao'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Lançamentos<?= $link ? ' — ' . lc_h($link['cong_nome']) : '' ?></title>
<link rel="icon" href="/img/favicon.png">
<style>
:root{--cor:#6d4aff;--cor2:#8b5cf6;--tx:#0f172a;--mu:#64748b;--fd:#f1f5f9;--bd:#e2e8f0}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;background:var(--fd);color:var(--tx);font-size:16px}
.top{background:linear-gradient(135deg,var(--cor),var(--cor2));color:#fff;padding:18px 16px 46px}
.top .in{max-width:720px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;gap:10px}
.top h1{margin:0;font-size:20px}.top small{opacity:.85;display:block;margin-top:2px}
.top button{background:rgba(255,255,255,.18);border:0;color:#fff;padding:8px 12px;border-radius:9px;font:inherit;font-size:14px;cursor:pointer}
main{max-width:720px;margin:-30px auto 30px;padding:0 12px}
.card{background:#fff;border-radius:16px;padding:18px;margin-bottom:14px;box-shadow:0 1px 3px rgba(15,23,42,.08)}
.card h2{font-size:17px;margin:0 0 12px}
label{display:block;font-size:14px;color:#475569;margin:10px 0 4px;font-weight:600}
input,select,textarea{width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:10px;font:inherit;background:#fff}
input:focus,select:focus,textarea:focus{outline:2px solid var(--cor);border-color:transparent}
.dupla{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.btn{display:block;width:100%;padding:14px;border:0;border-radius:12px;background:var(--cor);color:#fff;font:inherit;font-weight:700;cursor:pointer;margin-top:14px;text-align:center;text-decoration:none}
.btn.verde{background:#16a34a}.btn.cinza{background:#e2e8f0;color:var(--tx)}
.msg{padding:12px 14px;border-radius:12px;margin-bottom:14px;font-weight:600}
.msg.ok{background:#ecfdf5;color:#047857}.msg.erro{background:#fef2f2;color:#b91c1c}
.abas{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.abas a{flex:1;text-align:center;padding:11px;border-radius:12px;background:#fff;color:var(--tx);text-decoration:none;font-weight:600;box-shadow:0 1px 2px rgba(0,0,0,.06)}
.abas a.on{background:var(--tx);color:#fff}
.item{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--bd)}
.item:last-child{border-bottom:0}
.item .n{font-weight:600}.item .d{font-size:13px;color:var(--mu)}
.item .v{font-weight:700;white-space:nowrap}
.item form button{background:none;border:0;color:#ef4444;font-size:20px;cursor:pointer;padding:4px 8px}
.total{display:flex;justify-content:space-between;font-size:18px;font-weight:800;padding-top:12px;margin-top:4px;border-top:2px solid var(--tx)}
.mu{color:var(--mu);font-size:14px}
.tag{display:inline-block;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:700}
.lc-tag{display:inline-block;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:700}
.lc-tag.ok{background:#dcfce7;color:#166534}.lc-tag.amarelo{background:#fef9c3;color:#854d0e}.lc-tag.erro{background:#fee2e2;color:#991b1b}.lc-tag.cinza{background:#e2e8f0;color:#334155}
.sug{position:relative}
.sug ul{position:absolute;left:0;right:0;top:100%;z-index:5;background:#fff;border:1px solid #cbd5e1;border-radius:10px;margin:4px 0 0;padding:4px 0;list-style:none;max-height:260px;overflow:auto;box-shadow:0 8px 20px rgba(0,0,0,.12)}
.sug li{padding:10px 12px;cursor:pointer}.sug li:hover,.sug li.on{background:#f1f5f9}
.vinc{font-size:13px;color:#16a34a;margin-top:4px;display:none}
.pin input{font-size:28px;letter-spacing:10px;text-align:center}
.vazio{text-align:center;color:var(--mu);padding:16px 0}
.rod{text-align:center;color:var(--mu);font-size:12px;margin:20px 0}
</style>
</head>
<body>
<?php if (!$link) { ?>
  <div class="top"><div class="in"><div><h1>Lançamentos @@SIGLA@@</h1></div></div></div>
  <main><div class="card"><h2>Link inválido</h2><p class="mu"><?= lc_h($erroFatal ?: 'Este link não existe ou foi desativado pela tesouraria. Peça um link novo.') ?></p></div></main>
<?php } elseif (!$logado) { ?>
  <div class="top"><div class="in"><div><h1><?= lc_h($link['cong_nome']) ?></h1><small>Lançamentos para a tesouraria</small></div></div></div>
  <main>
    <?php if ($flash) { ?><div class="msg <?= $flash[0] === 'ok' ? 'ok' : 'erro' ?>"><?= lc_h($flash[1]) ?></div><?php } ?>
    <form method="post" class="card pin" autocomplete="off">
      <h2>Digite o PIN de acesso</h2>
      <p class="mu">O PIN foi enviado pela tesouraria junto com este link.</p>
      <input type="hidden" name="csrf" value="<?= lc_h($csrf) ?>">
      <input type="hidden" name="acao" value="pin">
      <input type="password" name="pin" inputmode="numeric" pattern="[0-9]*" maxlength="8" required autofocus>
      <button class="btn">Entrar</button>
    </form>
  </main>
<?php } else { ?>
  <div class="top"><div class="in">
    <div><h1><?= lc_h($link['cong_nome']) ?></h1><small>Lançamentos para a tesouraria · nada entra no caixa sem aprovação</small></div>
    <form method="post"><input type="hidden" name="csrf" value="<?= lc_h($csrf) ?>"><input type="hidden" name="acao" value="sair"><button>Sair</button></form>
  </div></div>
  <main>
    <?php if ($flash) { ?><div class="msg <?= $flash[0] === 'ok' ? 'ok' : 'erro' ?>"><?= lc_h($flash[1]) ?></div><?php } ?>
    <?php if (!$cx) { ?>
      <div class="card"><p class="mu">Este link não tem nenhum caixa liberado. Fale com a tesouraria.</p></div>
    <?php } else { ?>
    <?php if (count($caixas) > 1) { ?>
      <div class="abas"><?php foreach ($caixas as $c) { ?><a href="<?= lc_h(lcp_url(array('c' => $c))) ?>" class="<?= $c === $cx ? 'on' : '' ?>">Caixa <?= lc_h(lc_caixa_nome($c)) ?></a><?php } ?></div>
    <?php } ?>

    <form method="post" class="card" id="fAdd" autocomplete="off">
      <h2>Novo lançamento · Caixa <?= lc_h(lc_caixa_nome($cx)) ?></h2>
      <input type="hidden" name="csrf" value="<?= lc_h($csrf) ?>">
      <input type="hidden" name="acao" value="add">
      <input type="hidden" name="c" value="<?= (int)$cx ?>">
      <input type="hidden" name="idMembro" id="idMembro" value="">
      <label for="nome">Contribuinte</label>
      <div class="sug">
        <input type="text" name="nome" id="nome" maxlength="200" required placeholder="Comece a digitar o nome" value="<?= lc_h(isset($form['nome']) ? $form['nome'] : '') ?>">
        <ul id="lista" hidden></ul>
      </div>
      <div class="vinc" id="vinc">✓ Membro cadastrado nesta congregação</div>
      <label for="operacao">Operação</label>
      <select name="operacao" id="operacao" required>
        <option value="">Escolha…</option>
        <?php foreach ($codigos as $c) { $sel = isset($form['operacao']) && (int)$form['operacao'] === (int)$c['codE_numero']; ?>
          <option value="<?= (int)$c['codE_numero'] ?>" <?= $sel ? 'selected' : '' ?>><?= (int)$c['codE_numero'] ?> · <?= lc_h($c['codE_descricao']) ?></option>
        <?php } ?>
      </select>
      <div class="dupla">
        <div><label for="valor">Valor (R$)</label><input type="text" name="valor" id="valor" inputmode="decimal" required placeholder="0,00" value="<?= lc_h(isset($form['valor']) ? $form['valor'] : '') ?>"></div>
        <div><label for="data">Data</label><input type="date" name="data" id="data" required max="<?= lc_hoje() ?>" value="<?= lc_h(isset($form['data']) && lc_data_ok($form['data']) ? $form['data'] : lc_hoje()) ?>"></div>
      </div>
      <button class="btn">+ Adicionar à lista</button>
    </form>

    <div class="card">
      <h2>Lista a enviar (<?= count($itens) ?>)</h2>
      <?php if (!$itens) { ?><div class="vazio">Nenhum lançamento na lista ainda.</div><?php } ?>
      <?php foreach ($itens as $it) { ?>
        <div class="item">
          <div><div class="n"><?= lc_h($it['it_nome']) ?></div><div class="d"><?= lc_br($it['it_data']) ?> · <?= lc_h(isset($codNome[(int)$it['it_idOperacao']]) ? $codNome[(int)$it['it_idOperacao']] : $it['it_idOperacao']) ?></div></div>
          <div style="display:flex;align-items:center;gap:4px">
            <span class="v">R$ <?= lc_moeda($it['it_valor']) ?></span>
            <form method="post" onsubmit="return confirm('Tirar este lançamento da lista?')"><input type="hidden" name="csrf" value="<?= lc_h($csrf) ?>"><input type="hidden" name="acao" value="del"><input type="hidden" name="c" value="<?= (int)$cx ?>"><input type="hidden" name="idItem" value="<?= (int)$it['idItem'] ?>"><button title="Remover">×</button></form>
          </div>
        </div>
      <?php } ?>
      <?php if ($itens) { ?>
        <div class="total"><span>Total</span><span>R$ <?= lc_moeda($total) ?></span></div>
        <form method="post" onsubmit="return confirm('Enviar a lista para a tesouraria? Depois de enviada não dá para alterar, só se a tesouraria devolver.')">
          <input type="hidden" name="csrf" value="<?= lc_h($csrf) ?>"><input type="hidden" name="acao" value="enviar"><input type="hidden" name="c" value="<?= (int)$cx ?>">
          <label for="responsavel">Seu nome</label>
          <input type="text" name="responsavel" id="responsavel" maxlength="150" required value="<?= lc_h(isset($_SESSION['lcp_resp']) ? $_SESSION['lcp_resp'] : $link['lk_responsavel']) ?>">
          <label for="obs">Observação (opcional)</label>
          <textarea name="obs" id="obs" rows="2" maxlength="500" placeholder="Ex.: ofertas do culto de domingo"></textarea>
          <button class="btn verde">Enviar para a tesouraria</button>
        </form>
      <?php } ?>
    </div>
    <?php } ?>

    <?php if ($historico) { ?>
    <div class="card">
      <h2>Listas enviadas</h2>
      <?php foreach ($historico as $l) { ?>
        <div class="item" style="align-items:flex-start">
          <div>
            <div class="n">Lista nº <?= (int)$l['idLote'] ?> · <?= lc_h(lc_caixa_nome($l['lt_idCaixa'])) ?></div>
            <div class="d">Enviada em <?= lc_br_dt($l['lt_enviado']) ?> · <?= (int)$l['qtd'] ?> lançamento(s) · R$ <?= lc_moeda($l['total']) ?></div>
            <div style="margin-top:4px"><?= lc_status_rotulo($l['lt_status']) ?>
              <?php if ($l['lt_status'] === 'aprovado') { ?><span class="d"> <?= (int)$l['lt_qtd_aprovada'] ?> aprovado(s), R$ <?= lc_moeda($l['lt_total_aprovado']) ?><?= (int)$l['recusados'] ? ' · ' . (int)$l['recusados'] . ' recusado(s)' : '' ?></span><?php } ?>
            </div>
            <?php if ($l['lt_resposta']) { ?><div class="d" style="margin-top:4px">Tesouraria: <?= lc_h($l['lt_resposta']) ?></div><?php } ?>
          </div>
          <?php if ($l['lt_status'] === 'devolvido') { ?>
            <form method="post"><input type="hidden" name="csrf" value="<?= lc_h($csrf) ?>"><input type="hidden" name="acao" value="corrigir"><input type="hidden" name="idLote" value="<?= (int)$l['idLote'] ?>"><button class="btn cinza" style="margin:0;padding:10px 12px;width:auto">Corrigir</button></form>
          <?php } ?>
        </div>
      <?php } ?>
    </div>
    <?php } ?>
  </main>
  <script>
  (function(){
    var nome=document.getElementById('nome'),lista=document.getElementById('lista'),idM=document.getElementById('idMembro'),vinc=document.getElementById('vinc');
    if(!nome) return;
    var t=null,itens=[],pos=-1,base='<?= lc_h(lcp_url(array('acao' => 'membros'))) ?>'.replace(/&amp;/g,'&');
    function fecha(){lista.hidden=true;pos=-1;}
    function escolhe(i){var m=itens[i];if(!m)return;nome.value=m.nome;idM.value=m.id;vinc.style.display='block';fecha();document.getElementById('operacao').focus();}
    function desenha(){lista.innerHTML='';itens.forEach(function(m,i){var li=document.createElement('li');li.textContent=m.nome;if(i===pos)li.className='on';li.addEventListener('mousedown',function(e){e.preventDefault();escolhe(i);});lista.appendChild(li);});lista.hidden=!itens.length;}
    nome.addEventListener('input',function(){idM.value='';vinc.style.display='none';clearTimeout(t);var q=nome.value.trim();if(q.length<2){itens=[];fecha();return;}
      t=setTimeout(function(){fetch(base+'&q='+encodeURIComponent(q),{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(d){itens=Array.isArray(d)?d:[];pos=-1;desenha();}).catch(function(){});},250);});
    nome.addEventListener('keydown',function(e){if(lista.hidden)return;if(e.key==='ArrowDown'){pos=Math.min(pos+1,itens.length-1);desenha();e.preventDefault();}else if(e.key==='ArrowUp'){pos=Math.max(pos-1,0);desenha();e.preventDefault();}else if(e.key==='Enter'&&pos>=0){escolhe(pos);e.preventDefault();}else if(e.key==='Escape'){fecha();}});
    nome.addEventListener('blur',function(){setTimeout(fecha,150);});
    var v=document.getElementById('valor');v.addEventListener('input',function(){v.value=v.value.replace(/[^0-9.,]/g,'');});
    var f=document.getElementById('fAdd');f.addEventListener('submit',function(){var b=f.querySelector('button');setTimeout(function(){b.disabled=true;b.textContent='Salvando…';},0);});
  })();
  </script>
<?php } ?>
  <div class="rod">@@SIGLA@@ · Tesouraria</div>
</body>
</html>
