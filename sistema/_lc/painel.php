<?php
// Tela da tesouraria: aprovar as listas que as congregações enviaram pelo link e gerenciar os links.
// Aberta pelos arquivos admin|tesouraria|missoes/lancamentos-congregacoes.php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (function_exists('verifica')) verifica();
@include_once __DIR__ . '/../bd/ManipulaDados.php';
require_once __DIR__ . '/../_trava_mes.php';
require_once __DIR__ . '/base.php';

$LC_AREA = isset($LC_AREA) ? $LC_AREA : 'admin';
list($uid, $niv, $unome) = trava_sessao();
if (!in_array($niv, array(1, 2, 6), true)) { header('Location: index'); exit; }
$podeLinks = in_array($niv, array(1, 2), true);
$db = lc_db();
$vis = lc_caixas_visiveis($niv);

function lc_flash($tipo, $msg) { $_SESSION['lc_flash'] = array($tipo, $msg); }
if (empty($_SESSION['lc_csrf'])) $_SESSION['lc_csrf'] = lc_aleatorio(16);
$csrf = $_SESSION['lc_csrf'];

// Caixas que este usuário pode colocar num link
$caixasLink = array();
foreach (lc_caixas_ativas() as $c) {
  if ($vis === null || in_array((int)$c['idCaixa'], $vis, true)) $caixasLink[(int)$c['idCaixa']] = $c['caixa_nome'];
}
$congs = $db->query("SELECT idCongregacao, TRIM(cong_nome) AS cong_nome FROM tb_congregacao ORDER BY cong_nome")->fetchAll();
$congNome = array();
foreach ($congs as $c) $congNome[(int)$c['idCongregacao']] = $c['cong_nome'];

/* ------------------------- ações ------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $_POST += array('acao' => '', 'idLote' => 0, 'idLink' => 0, 'congregacao' => 0, 'responsavel' => '', 'pin' => '', 'motivo' => '', 'mes' => '');
  $abaV = isset($_POST['aba']) ? preg_replace('/[^a-z]/', '', $_POST['aba']) : 'pendentes';
  $volta = 'lancamentos-congregacoes?aba=' . $abaV;
  if (!isset($_POST['csrf']) || !hash_equals($csrf, (string)$_POST['csrf'])) {
    lc_flash('erro', 'A página ficou aberta muito tempo. Tente de novo.');
    header('Location: ' . $volta); exit;
  }
  $acao = isset($_POST['acao']) ? (string)$_POST['acao'] : '';
  try {
    if ($acao === 'aprovar' || $acao === 'devolver') {
      $idLote = (int)$_POST['idLote'];
      $motivo = isset($_POST['motivo']) ? $_POST['motivo'] : '';
      $r = $acao === 'aprovar'
        ? lc_aprovar($idLote, isset($_POST['itens']) ? $_POST['itens'] : array(), isset($_POST['mes']) ? $_POST['mes'] : '', $motivo)
        : lc_devolver($idLote, $motivo);
      lc_flash($r[0] ? 'ok' : 'erro', $r[1]);
    } elseif ($podeLinks && $acao === 'link_criar') {
      $idCong = (int)$_POST['congregacao'];
      $resp = trim(mb_substr((string)$_POST['responsavel'], 0, 150));
      $cx = array();
      foreach ((array)(isset($_POST['caixas']) ? $_POST['caixas'] : array()) as $x) { $x = (int)$x; if (isset($caixasLink[$x])) $cx[] = $x; }
      $pin = preg_replace('/\D/', '', (string)$_POST['pin']);
      if (!isset($congNome[$idCong])) lc_flash('erro', 'Escolha a congregação.');
      elseif (!$cx) lc_flash('erro', 'Marque pelo menos um caixa.');
      elseif ($pin !== '' && (strlen($pin) < 4 || strlen($pin) > 8)) lc_flash('erro', 'O PIN precisa ter de 4 a 8 números (ou deixe em branco para o sistema criar).');
      else {
        if ($pin === '') $pin = lc_pin_novo();
        $tk = lc_aleatorio(16);
        $db->prepare("INSERT INTO tb_lc_link (lk_idCongregacao, lk_token, lk_pin_hash, lk_caixas, lk_responsavel, lk_ativo, lk_criado, lk_idUsuario, lk_nomeUsuario) VALUES (?,?,?,?,?,1,?,?,?)")
           ->execute(array($idCong, $tk, password_hash($pin, PASSWORD_DEFAULT), implode(',', $cx), $resp, lc_agora(), $uid, $unome));
        $_SESSION['lc_pin_novo'] = array('id' => (int)$db->lastInsertId(), 'pin' => $pin);
        lc_flash('ok', 'Link criado para ' . $congNome[$idCong] . '. Envie o link e, separado, o PIN.');
      }
    } elseif ($podeLinks && in_array($acao, array('link_pin', 'link_status', 'link_token', 'link_caixas'), true)) {
      $idLink = (int)$_POST['idLink'];
      $st = $db->prepare("SELECT * FROM tb_lc_link WHERE idLink = ?");
      $st->execute(array($idLink));
      $lk = $st->fetch();
      if (!$lk) lc_flash('erro', 'Link não encontrado.');
      elseif ($acao === 'link_pin') {
        $pin = lc_pin_novo();
        $db->prepare("UPDATE tb_lc_link SET lk_pin_hash = ?, lk_falhas = 0, lk_bloqueado_ate = NULL WHERE idLink = ?")->execute(array(password_hash($pin, PASSWORD_DEFAULT), $idLink));
        $_SESSION['lc_pin_novo'] = array('id' => $idLink, 'pin' => $pin);
        lc_flash('ok', 'PIN trocado. O PIN antigo parou de funcionar e quem estava conectado vai precisar digitar o novo.');
      } elseif ($acao === 'link_status') {
        $novo = (int)$lk['lk_ativo'] ? 0 : 1;
        $db->prepare("UPDATE tb_lc_link SET lk_ativo = ? WHERE idLink = ?")->execute(array($novo, $idLink));
        lc_flash('ok', $novo ? 'Link reativado.' : 'Link desativado. Ninguém consegue lançar por ele até reativar.');
      } elseif ($acao === 'link_token') {
        $db->prepare("UPDATE tb_lc_link SET lk_token = ? WHERE idLink = ?")->execute(array(lc_aleatorio(16), $idLink));
        lc_flash('ok', 'Endereço novo gerado. O endereço antigo parou de funcionar; envie o novo.');
      } elseif ($acao === 'link_caixas') {
        $cx = array();
        foreach ((array)(isset($_POST['caixas']) ? $_POST['caixas'] : array()) as $x) { $x = (int)$x; if (isset($caixasLink[$x])) $cx[] = $x; }
        $resp = trim(mb_substr((string)$_POST['responsavel'], 0, 150));
        if (!$cx) lc_flash('erro', 'Marque pelo menos um caixa.');
        else {
          $db->prepare("UPDATE tb_lc_link SET lk_caixas = ?, lk_responsavel = ? WHERE idLink = ?")->execute(array(implode(',', $cx), $resp, $idLink));
          lc_flash('ok', 'Link atualizado.');
        }
      }
    }
  } catch (Throwable $e) {
    @error_log('[lancamentos-congregacoes] ' . $e->getMessage());
    lc_flash('erro', 'Não foi possível concluir: ' . $e->getMessage());
  }
  header('Location: ' . $volta); exit;
}

/* ------------------------- dados da tela ------------------------- */
$aba = isset($_GET['aba']) ? preg_replace('/[^a-z]/', '', $_GET['aba']) : 'pendentes';
if (!in_array($aba, array('pendentes', 'historico', 'links'), true) || ($aba === 'links' && !$podeLinks)) $aba = 'pendentes';
$flash = isset($_SESSION['lc_flash']) ? $_SESSION['lc_flash'] : null; unset($_SESSION['lc_flash']);
$pinNovo = isset($_SESSION['lc_pin_novo']) ? $_SESSION['lc_pin_novo'] : null; unset($_SESSION['lc_pin_novo']);

$codigos = array();
foreach ($db->query("SELECT codE_numero, codE_descricao FROM tb_codigo_entrada") as $r) $codigos[(int)$r['codE_numero']] = $r['codE_descricao'];

$qtdPend = lc_pendentes_qtd($niv);
$filtroCx = lc_sql_caixas($vis, 'l.lt_idCaixa');

$meses = array();
$base = new DateTime('first day of this month');
for ($i = 0; $i < 4; $i++) { $meses[] = $base->format('Y-m'); $base->modify('-1 month'); }
$hoje = lc_hoje();
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Lançamentos das Congregações - @@IGREJA_NOME_CURTO@@</title>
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
    .lc-wrap{max-width:1150px}
    .lc-abas{display:flex;gap:6px;flex-wrap:wrap;margin:6px 0 16px}
    .lc-abas a{padding:9px 16px;border-radius:999px;background:#eef0f6;color:#334155;font-weight:600;text-decoration:none}
    .lc-abas a.on{background:var(--setor,#6d4aff);color:#fff}
    .lc-abas .n{display:inline-block;min-width:20px;padding:0 6px;margin-left:6px;border-radius:999px;background:#ef4444;color:#fff;font-size:12px;text-align:center}
    .lc-card{background:#fff;border-radius:14px;padding:18px;margin-bottom:16px;box-shadow:0 1px 3px rgba(15,23,42,.08);border:1px solid #eef0f6}
    .lc-card h4{margin:0 0 4px;font-weight:700}
    .lc-sub{color:#64748b;font-size:13px}
    .lc-msg{padding:12px 14px;border-radius:10px;margin-bottom:14px;font-weight:600}
    .lc-msg.ok{background:#ecfdf5;color:#047857}.lc-msg.erro{background:#fef2f2;color:#b91c1c}
    .lc-tag{display:inline-block;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:600}
    .lc-tag.ok{background:#dcfce7;color:#166534}.lc-tag.amarelo{background:#fef9c3;color:#854d0e}.lc-tag.erro{background:#fee2e2;color:#991b1b}.lc-tag.cinza{background:#e2e8f0;color:#334155}
    .lc-tab{width:100%;border-collapse:collapse;font-size:14px;margin:12px 0}
    .lc-tab th{background:#f8fafc;color:#475569;font-weight:600}
    .lc-tab th,.lc-tab td{padding:8px;border-bottom:1px solid #eef0f6;vertical-align:middle}
    .lc-tab td.v,.lc-tab th.v{text-align:right;white-space:nowrap}
    .lc-tab tr.off td{opacity:.45;text-decoration:line-through}
    .lc-linha{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end}
    .lc-linha .c{display:flex;flex-direction:column;gap:4px}
    .lc-linha label{font-size:13px;color:#475569;margin:0}
    .lc-linha input[type=text],.lc-linha select{min-width:200px}
    .lc-total{font-size:18px;font-weight:700}
    .lc-pin{background:#fff7ed;border:2px dashed #f59e0b;border-radius:12px;padding:14px 16px;margin-bottom:16px}
    .lc-pin b.p{font-size:26px;letter-spacing:4px;color:#b45309}
    .lc-url{font-family:monospace;font-size:12px;background:#f1f5f9;padding:6px 8px;border-radius:6px;word-break:break-all;display:block;margin:6px 0}
    .lc-cx label{font-weight:500;margin-right:14px}
    .lc-acoes form{display:inline-block;margin:2px}
    .lc-vazio{text-align:center;color:#64748b;padding:30px 10px}
    @media (max-width:640px){.lc-tab .hm{display:none}.lc-linha input[type=text],.lc-linha select{min-width:0;width:100%}.lc-linha .c{width:100%}}
  </style>
</head>
<body class="hold-transition skin-red sidebar-mini">
<div class="wrapper">
  <?php include __DIR__ . '/../' . $LC_AREA . '/Menu.php'; ?>
  <div class="content-wrapper">
    <section class="content-header" style="padding-top:0">
      <h3>Lançamentos das Congregações</h3>
      <p class="lc-sub">As congregações lançam pelo link delas. Aqui você confere e aprova — só depois de aprovado o valor entra no caixa do mês.</p>
    </section>
    <section class="content lc-wrap">
      <?php if ($flash) { ?><div class="lc-msg <?= $flash[0] === 'ok' ? 'ok' : 'erro' ?>"><?= lc_h($flash[1]) ?></div><?php } ?>

      <div class="lc-abas">
        <a href="?aba=pendentes" class="<?= $aba === 'pendentes' ? 'on' : '' ?>"><i class="fa fa-inbox"></i> Aguardando aprovação<?php if ($qtdPend) { ?><span class="n"><?= $qtdPend ?></span><?php } ?></a>
        <a href="?aba=historico" class="<?= $aba === 'historico' ? 'on' : '' ?>"><i class="fa fa-history"></i> Histórico</a>
        <?php if ($podeLinks) { ?><a href="?aba=links" class="<?= $aba === 'links' ? 'on' : '' ?>"><i class="fa fa-link"></i> Links das congregações</a><?php } ?>
      </div>

<?php if ($aba === 'pendentes') {
  $lotes = $db->query("SELECT l.*, TRIM(c.cong_nome) AS cong_nome FROM tb_lc_lote l LEFT JOIN tb_congregacao c ON c.idCongregacao = l.lt_idCongregacao
                       WHERE l.lt_status = 'enviado'" . $filtroCx . " ORDER BY l.lt_enviado")->fetchAll();
  if (!$lotes) { ?>
      <div class="lc-card lc-vazio"><i class="fa fa-check-circle fa-2x"></i><br>Nenhuma lista aguardando aprovação.</div>
  <?php }
  $stI = $db->prepare("SELECT * FROM tb_lc_item WHERE it_idLote = ? AND it_status = 'pendente' ORDER BY it_data, idItem");
  foreach ($lotes as $l) {
    $stI->execute(array((int)$l['idLote']));
    $itens = $stI->fetchAll();
    $tot = 0; foreach ($itens as $it) $tot += (float)$it['it_valor']; ?>
      <form method="post" class="lc-card lc-lote">
        <input type="hidden" name="csrf" value="<?= lc_h($csrf) ?>">
        <input type="hidden" name="aba" value="pendentes">
        <input type="hidden" name="idLote" value="<?= (int)$l['idLote'] ?>">
        <h4><?= lc_h($l['cong_nome']) ?> · Caixa <?= lc_h(lc_caixa_nome($l['lt_idCaixa'])) ?></h4>
        <div class="lc-sub">Lista nº <?= (int)$l['idLote'] ?> · enviada por <b><?= lc_h($l['lt_responsavel']) ?></b> em <?= lc_br_dt($l['lt_enviado']) ?> · <?= count($itens) ?> lançamento(s)</div>
        <?php if (trim((string)$l['lt_obs']) !== '') { ?><div class="lc-sub" style="margin-top:6px"><i class="fa fa-comment-o"></i> <?= lc_h($l['lt_obs']) ?></div><?php } ?>
        <div class="table-responsive">
        <table class="lc-tab">
          <thead><tr><th style="width:34px"><input type="checkbox" class="lc-todos" checked title="Marcar/desmarcar todos"></th><th>Data</th><th>Contribuinte</th><th class="hm">Operação</th><th class="v">Valor (R$)</th></tr></thead>
          <tbody>
          <?php foreach ($itens as $it) { ?>
            <tr>
              <td><input type="checkbox" name="itens[]" value="<?= (int)$it['idItem'] ?>" checked class="lc-it" data-v="<?= (float)$it['it_valor'] ?>" data-d="<?= lc_h($it['it_data']) ?>"></td>
              <td><?= lc_br($it['it_data']) ?></td>
              <td><?= lc_h($it['it_nome']) ?><?= (int)$it['it_idMembro'] > 1 ? ' <span class="lc-sub">(cód. ' . (int)$it['it_idMembro'] . ')</span>' : '' ?></td>
              <td class="hm"><?= (int)$it['it_idOperacao'] ?> · <?= lc_h(isset($codigos[(int)$it['it_idOperacao']]) ? $codigos[(int)$it['it_idOperacao']] : '?') ?></td>
              <td class="v"><?= lc_moeda($it['it_valor']) ?></td>
            </tr>
          <?php } ?>
          </tbody>
          <tfoot><tr><td colspan="4" class="v"><b>Total marcado</b></td><td class="v lc-total" data-total><?= lc_moeda($tot) ?></td></tr></tfoot>
        </table>
        </div>
        <div class="lc-linha">
          <div class="c">
            <label>Entrar no caixa do mês</label>
            <select name="mes" class="form-control lc-mes">
              <?php foreach ($meses as $m) { ?><option value="<?= $m ?>"><?= lc_mes_nome($m) ?><?= $m === substr($hoje, 0, 7) ? ' (mês atual)' : '' ?></option><?php } ?>
            </select>
          </div>
          <div class="c" style="flex:1">
            <label>Motivo / observação (obrigatório para devolver ou se desmarcar algum item)</label>
            <input type="text" name="motivo" maxlength="250" class="form-control" placeholder="Ex.: valor do item 3 não confere">
          </div>
        </div>
        <p class="lc-sub lc-aviso-data" style="margin:8px 0 0"></p>
        <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end">
          <button type="submit" name="acao" value="devolver" class="btn btn-default" onclick="return confirm('Devolver esta lista para a congregação corrigir? Nada entra no caixa.')"><i class="fa fa-reply"></i> Devolver para correção</button>
          <button type="submit" name="acao" value="aprovar" class="btn btn-success" onclick="return confirm('Aprovar os lançamentos marcados? Eles entram no caixa agora.')"><i class="fa fa-check"></i> Aprovar e lançar no caixa</button>
        </div>
      </form>
  <?php }
} elseif ($aba === 'historico') {
  $lotes = $db->query("SELECT l.*, TRIM(c.cong_nome) AS cong_nome,
                         (SELECT COUNT(*) FROM tb_lc_item i WHERE i.it_idLote = l.idLote) AS qtd,
                         (SELECT COALESCE(SUM(it_valor),0) FROM tb_lc_item i WHERE i.it_idLote = l.idLote) AS total
                       FROM tb_lc_lote l LEFT JOIN tb_congregacao c ON c.idCongregacao = l.lt_idCongregacao
                       WHERE l.lt_status IN ('aprovado','devolvido','corrigido')" . $filtroCx . "
                       ORDER BY COALESCE(l.lt_aprovado_em, l.lt_enviado) DESC LIMIT 60")->fetchAll(); ?>
      <div class="lc-card">
        <?php if (!$lotes) { ?><div class="lc-vazio">Ainda não há listas tratadas.</div><?php } else { ?>
        <div class="table-responsive">
        <table class="lc-tab">
          <thead><tr><th>Lista</th><th>Congregação / caixa</th><th class="hm">Enviada por</th><th>Situação</th><th class="v">Lançado (R$)</th><th class="hm">Tratada por</th></tr></thead>
          <tbody>
          <?php foreach ($lotes as $l) { ?>
            <tr>
              <td>nº <?= (int)$l['idLote'] ?><br><span class="lc-sub"><?= lc_br_dt($l['lt_enviado']) ?></span></td>
              <td><?= lc_h($l['cong_nome']) ?><br><span class="lc-sub"><?= lc_h(lc_caixa_nome($l['lt_idCaixa'])) ?><?= $l['lt_mes_ref'] ? ' · ' . lc_mes_nome($l['lt_mes_ref']) : '' ?></span></td>
              <td class="hm"><?= lc_h($l['lt_responsavel']) ?></td>
              <td><?= lc_status_rotulo($l['lt_status']) ?><?php if ($l['lt_resposta']) { ?><br><span class="lc-sub"><?= lc_h($l['lt_resposta']) ?></span><?php } ?></td>
              <td class="v"><?= $l['lt_status'] === 'aprovado' ? lc_moeda($l['lt_total_aprovado']) . '<br><span class="lc-sub">' . (int)$l['lt_qtd_aprovada'] . ' de ' . (int)$l['qtd'] . '</span>' : '—' ?></td>
              <td class="hm"><?= lc_h($l['lt_nomeAprovador']) ?><br><span class="lc-sub"><?= lc_br_dt($l['lt_aprovado_em']) ?></span></td>
            </tr>
          <?php } ?>
          </tbody>
        </table>
        </div>
        <?php } ?>
      </div>
<?php } elseif ($aba === 'links' && $podeLinks) {
  $links = $db->query("SELECT * FROM tb_lc_link ORDER BY lk_ativo DESC, idLink DESC")->fetchAll(); ?>
      <?php if ($pinNovo) {
        $st = $db->prepare("SELECT * FROM tb_lc_link WHERE idLink = ?"); $st->execute(array((int)$pinNovo['id'])); $lkN = $st->fetch();
        if ($lkN) { $urlN = lc_link_url($lkN['lk_token']); ?>
      <div class="lc-pin">
        <div><b>Anote agora — o PIN não aparece de novo:</b> <?= lc_h(isset($congNome[(int)$lkN['lk_idCongregacao']]) ? $congNome[(int)$lkN['lk_idCongregacao']] : '') ?></div>
        <div style="margin:6px 0">PIN: <b class="p"><?= lc_h($pinNovo['pin']) ?></b></div>
        <span class="lc-url"><?= lc_h($urlN) ?></span>
        <button type="button" class="btn btn-default btn-sm lc-copiar" data-t="<?= lc_h($urlN) ?>"><i class="fa fa-copy"></i> Copiar link</button>
        <a class="btn btn-success btn-sm" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode('Link para os lançamentos da congregação ' . (isset($congNome[(int)$lkN['lk_idCongregacao']]) ? $congNome[(int)$lkN['lk_idCongregacao']] : '') . ' (@@SIGLA@@): ' . $urlN . "\nO PIN de acesso vai em outra mensagem.") ?>"><i class="fa fa-whatsapp"></i> Enviar link</a>
        <a class="btn btn-default btn-sm" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode('PIN de acesso aos lançamentos: ' . $pinNovo['pin']) ?>"><i class="fa fa-whatsapp"></i> Enviar PIN (separado)</a>
      </div>
      <?php } } ?>

      <div class="lc-card">
        <h4><i class="fa fa-plus-circle"></i> Criar link para uma congregação</h4>
        <p class="lc-sub">Cada link serve para uma congregação. O tesoureiro ou dirigente abre no celular, digita o PIN e lança. Nada entra no caixa sem a sua aprovação.</p>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= lc_h($csrf) ?>">
          <input type="hidden" name="aba" value="links">
          <input type="hidden" name="acao" value="link_criar">
          <div class="lc-linha">
            <div class="c"><label>Congregação</label>
              <select name="congregacao" class="form-control" required>
                <option value="">Escolha…</option>
                <?php foreach ($congs as $c) { ?><option value="<?= (int)$c['idCongregacao'] ?>"><?= lc_h($c['cong_nome']) ?></option><?php } ?>
              </select></div>
            <div class="c"><label>Responsável (quem vai usar)</label><input type="text" name="responsavel" maxlength="150" class="form-control" placeholder="Ex.: Irmão João, tesoureiro"></div>
            <div class="c"><label>PIN (4 a 8 números)</label><input type="text" name="pin" inputmode="numeric" maxlength="8" class="form-control" placeholder="Em branco = automático" style="min-width:150px"></div>
          </div>
          <div class="lc-cx" style="margin-top:10px"><label style="font-weight:600">Caixas que este link pode lançar:</label><br>
            <?php foreach ($caixasLink as $id => $nm) { ?><label><input type="checkbox" name="caixas[]" value="<?= $id ?>" <?= ($id === 1 || $id === lc_caixa_missoes()) ? 'checked' : '' ?>> <?= lc_h($nm) ?></label><?php } ?>
          </div>
          <div style="margin-top:12px;text-align:right"><button class="btn btn-primary"><i class="fa fa-link"></i> Criar link</button></div>
        </form>
      </div>

      <div class="lc-card">
        <h4>Links criados</h4>
        <?php if (!$links) { ?><div class="lc-vazio">Nenhum link criado ainda.</div><?php } ?>
        <?php foreach ($links as $lk) { $url = lc_link_url($lk['lk_token']); $cxL = lc_link_caixas($lk); ?>
          <div style="border-top:1px solid #eef0f6;padding:12px 0">
            <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
              <div>
                <b><?= lc_h(isset($congNome[(int)$lk['lk_idCongregacao']]) ? $congNome[(int)$lk['lk_idCongregacao']] : 'Congregação ' . (int)$lk['lk_idCongregacao']) ?></b>
                <?= (int)$lk['lk_ativo'] ? '<span class="lc-tag ok">Ativo</span>' : '<span class="lc-tag cinza">Desativado</span>' ?>
                <?php if ($lk['lk_bloqueado_ate'] && $lk['lk_bloqueado_ate'] > lc_agora()) { ?><span class="lc-tag erro">Bloqueado por PIN errado até <?= lc_br_dt($lk['lk_bloqueado_ate']) ?></span><?php } ?>
                <div class="lc-sub">Responsável: <?= lc_h($lk['lk_responsavel'] ?: '—') ?> · Caixas: <?php $nn = array(); foreach ($cxL as $x) $nn[] = lc_caixa_nome($x); echo lc_h(implode(', ', $nn)); ?> · Último uso: <?= $lk['lk_ultimo_uso'] ? lc_br_dt($lk['lk_ultimo_uso']) : 'nunca' ?></div>
              </div>
              <div class="lc-acoes">
                <button type="button" class="btn btn-default btn-sm lc-copiar" data-t="<?= lc_h($url) ?>"><i class="fa fa-copy"></i> Copiar link</button>
                <a class="btn btn-success btn-sm" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode('Link para os lançamentos da congregação ' . (isset($congNome[(int)$lk['lk_idCongregacao']]) ? $congNome[(int)$lk['lk_idCongregacao']] : '') . ' (@@SIGLA@@): ' . $url) ?>"><i class="fa fa-whatsapp"></i></a>
                <?php foreach (array('link_pin' => array('fa-key', 'Novo PIN', 'Gerar um PIN novo? O antigo para de funcionar.'),
                                     'link_token' => array('fa-refresh', 'Novo endereço', 'Gerar endereço novo? O link antigo para de funcionar.'),
                                     'link_status' => array((int)$lk['lk_ativo'] ? 'fa-ban' : 'fa-check', (int)$lk['lk_ativo'] ? 'Desativar' : 'Reativar', (int)$lk['lk_ativo'] ? 'Desativar este link?' : 'Reativar este link?')) as $ac => $b) { ?>
                  <form method="post" onsubmit="return confirm('<?= lc_h($b[2]) ?>')">
                    <input type="hidden" name="csrf" value="<?= lc_h($csrf) ?>"><input type="hidden" name="aba" value="links">
                    <input type="hidden" name="acao" value="<?= $ac ?>"><input type="hidden" name="idLink" value="<?= (int)$lk['idLink'] ?>">
                    <button class="btn btn-default btn-sm"><i class="fa <?= $b[0] ?>"></i> <?= $b[1] ?></button>
                  </form>
                <?php } ?>
                <button type="button" class="btn btn-default btn-sm" onclick="$('#lcEd<?= (int)$lk['idLink'] ?>').toggle()"><i class="fa fa-pencil"></i> Editar</button>
              </div>
            </div>
            <form method="post" id="lcEd<?= (int)$lk['idLink'] ?>" style="display:none;margin-top:10px;background:#f8fafc;padding:10px;border-radius:10px">
              <input type="hidden" name="csrf" value="<?= lc_h($csrf) ?>"><input type="hidden" name="aba" value="links">
              <input type="hidden" name="acao" value="link_caixas"><input type="hidden" name="idLink" value="<?= (int)$lk['idLink'] ?>">
              <div class="lc-linha"><div class="c"><label>Responsável</label><input type="text" name="responsavel" maxlength="150" class="form-control" value="<?= lc_h($lk['lk_responsavel']) ?>"></div></div>
              <div class="lc-cx" style="margin-top:8px">
                <?php foreach ($caixasLink as $id => $nm) { ?><label><input type="checkbox" name="caixas[]" value="<?= $id ?>" <?= in_array($id, $cxL, true) ? 'checked' : '' ?>> <?= lc_h($nm) ?></label><?php } ?>
                <button class="btn btn-primary btn-sm">Salvar</button>
              </div>
            </form>
          </div>
        <?php } ?>
      </div>
<?php } ?>
    </section>
  </div>
  <?php @include __DIR__ . '/../' . $LC_AREA . '/rodape.php'; ?>
</div>
<script>
(function(){
  function moeda(v){return v.toFixed(2).replace('.',',').replace(/\B(?=(\d{3})+(?!\d))/g,'.');}
  var hoje='<?= $hoje ?>';
  function fimMes(ym){var p=ym.split('-');var d=new Date(+p[0],+p[1],0);return ym+'-'+('0'+d.getDate()).slice(-2);}
  function atualiza(f){
    var t=0,fora=0,des=0,ym=$(f).find('.lc-mes').val(),ini=ym+'-01',fim=fimMes(ym);
    $(f).find('.lc-it').each(function(){var tr=$(this).closest('tr');if(this.checked){t+=parseFloat($(this).data('v'))||0;var d=String($(this).data('d'));if(d<ini||d>fim)fora++;tr.removeClass('off');}else{des++;tr.addClass('off');}});
    $(f).find('[data-total]').text(moeda(t));
    var dst=(hoje>=ini&&hoje<=fim)?'a data de hoje':'o último dia do mês';
    $(f).find('.lc-aviso-data').html((fora?'<i class="fa fa-info-circle"></i> '+fora+' lançamento(s) têm data fora do mês escolhido e entram com '+dst+'. ':'')+(des?'<b>'+des+' desmarcado(s) ficarão recusados.</b>':''));
  }
  $('.lc-lote').each(function(){var f=this;$(f).on('change','.lc-it,.lc-mes',function(){atualiza(f);});$(f).on('change','.lc-todos',function(){$(f).find('.lc-it').prop('checked',this.checked);atualiza(f);});atualiza(f);});
  $(document).on('click','.lc-copiar',function(){var t=$(this).data('t'),b=$(this);function ok(){b.html('<i class="fa fa-check"></i> Copiado');setTimeout(function(){b.html('<i class="fa fa-copy"></i> Copiar link');},1800);}
    if(navigator.clipboard){navigator.clipboard.writeText(t).then(ok,function(){prompt('Copie o link:',t);});}else{prompt('Copie o link:',t);}});
})();
</script>
<script src="../js/jquery.slimscroll.min.js"></script>
<script src="../js/fastclick.js"></script>
<script src="../js/adminlte.min.js"></script>
</body>
</html>
