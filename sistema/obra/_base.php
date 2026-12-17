<?php
// =====================================================================
//  CAIXA DA CONSTRUÇÃO — núcleo do módulo
//  Caixa totalmente independente: tabelas próprias (tb_obra_*), não entra
//  no caixa da igreja, no demonstrativo nem no relatório do Conselho Fiscal.
// =====================================================================
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (defined('OBRA_OK')) return;
define('OBRA_OK', 1);
define('OBRA_VERSAO', '1.1');

$OBRA_RAIZ = dirname(__DIR__);
if (PHP_SAPI !== 'cli') {
  @include_once $OBRA_RAIZ . '/_guarda.php';
  @include_once $OBRA_RAIZ . '/verificaSessao.php';
  if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
  if (function_exists('verifica')) verifica();
  if (empty($_SESSION['idUsuario'])) { header('Location: ../login.php'); exit; }
}
@include_once $OBRA_RAIZ . '/conf.php';
@include_once $OBRA_RAIZ . '/_tema/dados.php';
@include_once $OBRA_RAIZ . '/_tema/areas.php';
date_default_timezone_set('America/Fortaleza');

// ---------------- banco ----------------
function obra_db() {
  static $db = null;
  if ($db) return $db;
  if (function_exists('tema_db')) $db = tema_db();
  if (!$db) {
    // reserva: pega a conexão PDO criada pelo arquivo de conexão do sistema
    $f = dirname(__DIR__) . '/bd/PDOConn.php';
    if (is_file($f)) { include $f; foreach (get_defined_vars() as $v) if ($v instanceof PDO) { $db = $v; break; } }
  }
  if (!$db) { http_response_code(500); exit('Caixa da Construção: não foi possível conectar ao banco de dados.'); }
  $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  return $db;
}
function obra_q($sql, $p = array()) { $st = obra_db()->prepare($sql); $st->execute($p); return $st; }
function obra_linhas($sql, $p = array()) { return obra_q($sql, $p)->fetchAll(PDO::FETCH_ASSOC); }
function obra_linha($sql, $p = array()) { $r = obra_q($sql, $p)->fetch(PDO::FETCH_ASSOC); return $r ?: null; }
function obra_valor($sql, $p = array()) { return obra_q($sql, $p)->fetchColumn(); }

function obra_instalar() {
  $db = obra_db();
  $cs = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
  $db->exec("CREATE TABLE IF NOT EXISTS tb_obra (
    idObra INT AUTO_INCREMENT PRIMARY KEY,
    obr_nome VARCHAR(150) NOT NULL,
    obr_descricao VARCHAR(600) NOT NULL DEFAULT '',
    obr_orcamento DECIMAL(14,2) NOT NULL DEFAULT 0,
    obr_inicio DATE NULL, obr_fim DATE NULL,
    obr_status TINYINT NOT NULL DEFAULT 1,
    obr_criado_por INT NOT NULL DEFAULT 0,
    obr_criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) $cs");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_obra_acesso (
    oa_idObra INT NOT NULL, oa_idUsuario INT NOT NULL,
    oa_papel VARCHAR(20) NOT NULL DEFAULT 'consulta',
    PRIMARY KEY (oa_idObra, oa_idUsuario)) $cs");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_obra_fornecedor (
    idFornecedor INT AUTO_INCREMENT PRIMARY KEY,
    of_nome VARCHAR(150) NOT NULL,
    of_documento VARCHAR(30) NOT NULL DEFAULT '',
    of_telefone VARCHAR(30) NOT NULL DEFAULT '',
    of_obs VARCHAR(300) NOT NULL DEFAULT '',
    of_status TINYINT NOT NULL DEFAULT 1,
    of_criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) $cs");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_obra_lanc (
    idLanc INT AUTO_INCREMENT PRIMARY KEY,
    ol_idObra INT NOT NULL,
    ol_tipo CHAR(1) NOT NULL,
    ol_data DATE NOT NULL,
    ol_valor DECIMAL(14,2) NOT NULL,
    ol_categoria VARCHAR(80) NOT NULL DEFAULT '',
    ol_idCongregacao INT NULL,
    ol_origem VARCHAR(150) NOT NULL DEFAULT '',
    ol_idFornecedor INT NULL,
    ol_forma VARCHAR(40) NOT NULL DEFAULT '',
    ol_descricao VARCHAR(600) NOT NULL DEFAULT '',
    ol_documento VARCHAR(80) NOT NULL DEFAULT '',
    ol_status TINYINT NOT NULL DEFAULT 1,
    ol_criado_por INT NOT NULL DEFAULT 0,
    ol_criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ol_alterado_em DATETIME NULL,
    KEY obra_data (ol_idObra, ol_status, ol_data)) $cs");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_obra_anexo (
    idAnexo INT AUTO_INCREMENT PRIMARY KEY,
    an_idLanc INT NOT NULL,
    an_arquivo VARCHAR(120) NOT NULL,
    an_nome VARCHAR(200) NOT NULL DEFAULT '',
    an_mime VARCHAR(80) NOT NULL DEFAULT '',
    an_tamanho INT NOT NULL DEFAULT 0,
    an_status TINYINT NOT NULL DEFAULT 1,
    an_enviado_por INT NOT NULL DEFAULT 0,
    an_enviado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY lanc (an_idLanc)) $cs");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_obra_solicitacao (
    idSolic INT AUTO_INCREMENT PRIMARY KEY,
    os_idLanc INT NOT NULL,
    os_tipo VARCHAR(10) NOT NULL,
    os_dados TEXT NULL,
    os_motivo VARCHAR(600) NOT NULL DEFAULT '',
    os_solicitante INT NOT NULL DEFAULT 0,
    os_criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    os_status TINYINT NOT NULL DEFAULT 0,
    os_decidido_por INT NULL, os_decidido_em DATETIME NULL,
    os_obs VARCHAR(600) NOT NULL DEFAULT '',
    KEY st (os_status)) $cs");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_obra_log (
    idLog INT AUTO_INCREMENT PRIMARY KEY,
    lg_idObra INT NOT NULL DEFAULT 0, lg_idLanc INT NOT NULL DEFAULT 0,
    lg_idUsuario INT NOT NULL DEFAULT 0,
    lg_acao VARCHAR(40) NOT NULL, lg_detalhe VARCHAR(1000) NOT NULL DEFAULT '',
    lg_ip VARCHAR(45) NOT NULL DEFAULT '',
    lg_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY obra (lg_idObra, lg_em)) $cs");
  // v1.1 — repasses entre caixas (Igreja → Construção / Missões / outros caixas)
  $db->exec("CREATE TABLE IF NOT EXISTS tb_obra_repasse (
    idRepasse INT AUTO_INCREMENT PRIMARY KEY,
    rp_destino VARCHAR(10) NOT NULL,
    rp_idObra INT NULL, rp_idCaixa INT NULL,
    rp_destino_nome VARCHAR(150) NOT NULL DEFAULT '',
    rp_valor DECIMAL(14,2) NOT NULL,
    rp_motivo VARCHAR(600) NOT NULL DEFAULT '',
    rp_status TINYINT NOT NULL DEFAULT 0,
    rp_solicitante INT NOT NULL DEFAULT 0,
    rp_criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    rp_autorizado_por INT NULL, rp_autorizado_em DATETIME NULL,
    rp_executado_por INT NULL, rp_executado_em DATETIME NULL,
    rp_data DATE NULL, rp_forma VARCHAR(40) NOT NULL DEFAULT '',
    rp_idSaida INT NULL, rp_idEntrada INT NULL, rp_idLanc INT NULL,
    rp_obs VARCHAR(600) NOT NULL DEFAULT '',
    KEY st (rp_status)) $cs");
  if (!$db->query("SHOW COLUMNS FROM tb_obra_lanc LIKE 'ol_idRepasse'")->fetchColumn())
    $db->exec("ALTER TABLE tb_obra_lanc ADD COLUMN ol_idRepasse INT NULL DEFAULT NULL");
}
// instala só uma vez por sessão (rápido)
if (PHP_SAPI === 'cli' || empty($_SESSION['obra_inst_' . OBRA_VERSAO])) {
  try { obra_instalar(); if (PHP_SAPI !== 'cli') $_SESSION['obra_inst_' . OBRA_VERSAO] = 1; }
  catch (Throwable $e) { error_log('Obra instalar: ' . $e->getMessage()); if (PHP_SAPI === 'cli') throw $e; }
}

// ---------------- utilidades ----------------
function h($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); }
function obra_moeda($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }
function obra_num($v) { return number_format((float)$v, 2, ',', '.'); }
function obra_valor_br($txt) {
  $t = preg_replace('/[^\d,.\-]/', '', (string)$txt);
  if ($t === '') return 0;
  if (strpos($t, ',') !== false) { $t = str_replace('.', '', $t); $t = str_replace(',', '.', $t); }
  elseif (substr_count($t, '.') > 1) $t = str_replace('.', '', $t);
  return round((float)$t, 2);
}
function obra_data_br($d) { if (!$d) return ''; $t = strtotime($d); return $t ? date('d/m/Y', $t) : ''; }
function obra_data_ok($d) { $x = DateTime::createFromFormat('Y-m-d', (string)$d); return $x && $x->format('Y-m-d') === $d; }
function obra_mes_nome($m) { $n = array(1=>'Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'); return $n[(int)$m] ?? ''; }
function obra_uid() { return (int)($_SESSION['idUsuario'] ?? 0); }
function obra_nivel() { return (int)($_SESSION['nivelUsuario'] ?? 0); }
function obra_admin() { return obra_nivel() === 1; }
function obra_usuario_nome($id) {
  static $c = array();
  $id = (int)$id; if (!$id) return '—';
  if (!isset($c[$id])) { try { $c[$id] = obra_valor("SELECT usu_nome FROM tb_usuario WHERE idUsuario = ?", array($id)) ?: ('Usuário #' . $id); } catch (Throwable $e) { $c[$id] = 'Usuário #' . $id; } }
  return $c[$id];
}
function obra_log($idObra, $idLanc, $acao, $detalhe = '') {
  try { obra_q("INSERT INTO tb_obra_log (lg_idObra, lg_idLanc, lg_idUsuario, lg_acao, lg_detalhe, lg_ip) VALUES (?,?,?,?,?,?)",
    array((int)$idObra, (int)$idLanc, obra_uid(), $acao, mb_substr($detalhe, 0, 1000), $_SERVER['REMOTE_ADDR'] ?? 'cli')); } catch (Throwable $e) {}
}

// ---------------- listas fixas ----------------
function obra_cat_entrada() { return array('Oferta de culto', 'Oferta especial / campanha', 'Doação', 'Contribuição mensal (carnê)', 'Repasse do caixa da igreja', 'Repasse do Fundo Patrimonial', 'Evento / promoção', 'Outras entradas'); }
function obra_cat_saida() { return array('Material de construção', 'Mão de obra', 'Construtora / empreitada', 'Engenharia e projeto', 'Taxas e licenças', 'Equipamentos e ferramentas', 'Frete e transporte', 'Outras despesas'); }
function obra_formas() { return array('Dinheiro', 'PIX', 'Transferência', 'Depósito', 'Cartão', 'Boleto', 'Cheque'); }

// ---------------- congregações (descobre as colunas sozinho) ----------------
function obra_congregacoes() {
  static $lista = null;
  if ($lista !== null) return $lista;
  $lista = array();
  try {
    $cols = obra_linhas("SHOW COLUMNS FROM tb_congregacao");
    $id = null; $nome = null;
    foreach ($cols as $c) { if ($c['Key'] === 'PRI' && !$id) $id = $c['Field']; if (!$nome && preg_match('/nome/i', $c['Field'])) $nome = $c['Field']; }
    if ($id && $nome) foreach (obra_linhas("SELECT `$id` id, `$nome` nome FROM tb_congregacao ORDER BY `$nome`") as $r) $lista[(int)$r['id']] = trim($r['nome']);
  } catch (Throwable $e) { /* sem tabela de congregações */ }
  return $lista;
}

// ---------------- obras e permissões ----------------
function obra_get($id) { return obra_linha("SELECT * FROM tb_obra WHERE idObra = ?", array((int)$id)); }
function obra_minhas() {
  if (obra_admin()) return obra_linhas("SELECT * FROM tb_obra ORDER BY obr_status DESC, obr_criado_em DESC");
  return obra_linhas("SELECT o.*, a.oa_papel FROM tb_obra o JOIN tb_obra_acesso a ON a.oa_idObra = o.idObra WHERE a.oa_idUsuario = ? ORDER BY o.obr_status DESC, o.obr_criado_em DESC", array(obra_uid()));
}
// 'admin' (pastor presidente), 'tesoureiro', 'consulta' ou null
function obra_papel($idObra) {
  if (obra_admin()) return 'admin';
  $p = obra_valor("SELECT oa_papel FROM tb_obra_acesso WHERE oa_idObra = ? AND oa_idUsuario = ?", array((int)$idObra, obra_uid()));
  return $p ?: null;
}
function obra_pode_lancar($obra) { $p = obra_papel($obra['idObra']); return $obra['obr_status'] == 1 && ($p === 'admin' || $p === 'tesoureiro'); }

// obra escolhida (sessão), conferindo a permissão
function obra_atual($obrigatoria = true) {
  if (isset($_GET['obra'])) $_SESSION['obra_atual'] = (int)$_GET['obra'];
  $minhas = obra_minhas();
  $id = (int)($_SESSION['obra_atual'] ?? 0);
  $achou = null;
  foreach ($minhas as $o) if ((int)$o['idObra'] === $id) $achou = $o;
  if (!$achou && $minhas) { $achou = $minhas[0]; $_SESSION['obra_atual'] = (int)$achou['idObra']; }
  if (!$achou && $obrigatoria) {
    if (obra_admin()) { header('Location: obras.php'); exit; }
    if (obra_nivel() === 2 && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'repasses.php') { header('Location: repasses.php'); exit; }
    obra_topo('Caixa da Construção', 'painel');
    echo '<div class="vazio"><i class="fa fa-lock"></i><h2>Sem acesso</h2><p>Você ainda não tem acesso a nenhum caixa de construção. Peça ao pastor presidente para liberar.</p></div>';
    obra_rodape(); exit;
  }
  return $achou;
}

// ---------------- saldos ----------------
function obra_totais($idObra, $de = null, $ate = null) {
  $w = "ol_idObra = ? AND ol_status = 1"; $p = array((int)$idObra);
  if ($de) { $w .= " AND ol_data >= ?"; $p[] = $de; }
  if ($ate) { $w .= " AND ol_data <= ?"; $p[] = $ate; }
  $r = obra_linha("SELECT COALESCE(SUM(CASE WHEN ol_tipo='E' THEN ol_valor END),0) e, COALESCE(SUM(CASE WHEN ol_tipo='S' THEN ol_valor END),0) s, COUNT(*) n FROM tb_obra_lanc WHERE $w", $p);
  return array('entradas' => (float)$r['e'], 'saidas' => (float)$r['s'], 'saldo' => (float)$r['e'] - (float)$r['s'], 'qtd' => (int)$r['n']);
}
function obra_saldo_ate($idObra, $data) { // saldo acumulado ANTES da data
  $r = obra_linha("SELECT COALESCE(SUM(CASE WHEN ol_tipo='E' THEN ol_valor ELSE -ol_valor END),0) s FROM tb_obra_lanc WHERE ol_idObra = ? AND ol_status = 1 AND ol_data < ?", array((int)$idObra, $data));
  return (float)$r['s'];
}
function obra_pendentes($idObra = 0) {
  if (!obra_admin()) return 0;
  return (int)obra_valor("SELECT COUNT(*) FROM tb_obra_solicitacao s JOIN tb_obra_lanc l ON l.idLanc = s.os_idLanc WHERE s.os_status = 0" . ($idObra ? " AND l.ol_idObra = " . (int)$idObra : ''));
}

// ---------------- anexos (comprovantes) ----------------
function obra_dir_anexos() {
  static $dir = null;
  if ($dir) return $dir;
  $fora = dirname(dirname(__DIR__)) . '/obra-anexos';           // fora da pasta pública (preferido)
  if (is_dir($fora) || @mkdir($fora, 0750, true)) { if (is_writable($fora)) return $dir = $fora; }
  $dentro = __DIR__ . '/_anexos';                               // reserva: dentro, bloqueada
  if (!is_dir($dentro)) @mkdir($dentro, 0750, true);
  if (!is_file($dentro . '/.htaccess')) @file_put_contents($dentro . '/.htaccess', "Require all denied\nDeny from all\n");
  if (!is_file($dentro . '/index.html')) @file_put_contents($dentro . '/index.html', '');
  return $dir = $dentro;
}
function obra_tipos_anexo() { return array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'); }
// recebe $_FILES['anexos'] e grava; devolve [qtd_ok, erros[]]
function obra_receber_anexos($idLanc, $campo = 'anexos') {
  $ok = 0; $erros = array();
  if (empty($_FILES[$campo]['name'])) return array(0, array());
  $f = $_FILES[$campo];
  $n = is_array($f['name']) ? count($f['name']) : 1;
  $tipos = obra_tipos_anexo();
  for ($i = 0; $i < $n; $i++) {
    $nome = is_array($f['name']) ? $f['name'][$i] : $f['name'];
    $tmp = is_array($f['tmp_name']) ? $f['tmp_name'][$i] : $f['tmp_name'];
    $err = is_array($f['error']) ? $f['error'][$i] : $f['error'];
    $tam = is_array($f['size']) ? $f['size'][$i] : $f['size'];
    if ($err === UPLOAD_ERR_NO_FILE || $nome === '') continue;
    if ($err !== UPLOAD_ERR_OK) { $erros[] = "$nome: não foi enviado (arquivo grande demais?)"; continue; }
    if ($tam > 15 * 1024 * 1024) { $erros[] = "$nome: maior que 15 MB"; continue; }
    $mime = function_exists('finfo_open') ? finfo_file(finfo_open(FILEINFO_MIME_TYPE), $tmp) : mime_content_type($tmp);
    if (!isset($tipos[$mime])) { $erros[] = "$nome: tipo não aceito (use foto JPG/PNG ou PDF)"; continue; }
    $arq = bin2hex(random_bytes(20)) . '.' . $tipos[$mime];
    $destino = obra_dir_anexos() . '/' . $arq;
    $movido = PHP_SAPI === 'cli' ? @copy($tmp, $destino) : @move_uploaded_file($tmp, $destino);
    if (!$movido) { $erros[] = "$nome: não consegui gravar no servidor"; continue; }
    @chmod($destino, 0640);
    obra_q("INSERT INTO tb_obra_anexo (an_idLanc, an_arquivo, an_nome, an_mime, an_tamanho, an_enviado_por) VALUES (?,?,?,?,?,?)",
      array((int)$idLanc, $arq, mb_substr(basename($nome), 0, 200), $mime, (int)$tam, obra_uid()));
    $ok++;
  }
  return array($ok, $erros);
}
function obra_anexos($idLanc) { return obra_linhas("SELECT * FROM tb_obra_anexo WHERE an_idLanc = ? AND an_status = 1 ORDER BY idAnexo", array((int)$idLanc)); }

// ---------------- formulários ----------------
function obra_token() { if (empty($_SESSION['obra_token'])) $_SESSION['obra_token'] = bin2hex(random_bytes(16)); return $_SESSION['obra_token']; }
function obra_token_campo() { return '<input type="hidden" name="_t" value="' . obra_token() . '">'; }
function obra_post_ok() { return $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_t'], $_SESSION['obra_token']) && hash_equals($_SESSION['obra_token'], $_POST['_t']); }
function obra_aviso($t, $tipo = 'ok') { $_SESSION['obra_aviso'][] = array($t, $tipo); }
function obra_volta($url) { header('Location: ' . $url); exit; }
function obra_mostra_avisos() {
  if (empty($_SESSION['obra_aviso'])) return;
  foreach ($_SESSION['obra_aviso'] as $a) echo '<div class="aviso ' . ($a[1] === 'erro' ? 'erro' : 'ok') . '"><i class="fa ' . ($a[1] === 'erro' ? 'fa-exclamation-circle' : 'fa-check-circle') . '"></i> ' . h($a[0]) . '</div>';
  unset($_SESSION['obra_aviso']);
}

// ---------------- layout ----------------
function obra_topo($titulo, $ativo = '', $obra = null) {
  $pend = obra_pendentes();
  $minhas = obra_minhas();
  $pode = $obra ? obra_pode_lancar($obra) : false;
  $temObra = obra_admin() || count($minhas) > 0;
  $repassa = in_array(obra_nivel(), array(1, 2), true);
  $repPend = 0;
  if ($repassa) { try { $repPend = (int)obra_valor("SELECT COUNT(*) FROM tb_obra_repasse WHERE rp_status " . (obra_admin() ? "IN (0,1)" : "= 1")); } catch (Throwable $e) {} }
  ?><!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titulo) ?> · Caixa da Construção</title>
<link rel="stylesheet" href="../fa/css/font-awesome.min.css">
<link rel="shortcut icon" href="../img/favicon.png">
<link rel="stylesheet" href="obra.css?v=<?= OBRA_VERSAO ?>">
</head><body>
<header class="topo">
  <div class="topo-in">
    <a class="marca" href="<?= $temObra ? 'index.php' : 'repasses.php' ?>"><span class="marca-ic"><i class="fa fa-building"></i></span><span><b><?= $temObra ? 'Caixa da Construção' : 'Repasses entre caixas' ?></b><small>@@IGREJA_NOME_CURTO@@</small></span></a>
    <?php if ($obra && count($minhas) > 1): ?>
      <form class="troca" method="get" action="index.php"><select name="obra" onchange="this.form.submit()">
        <?php foreach ($minhas as $o): ?><option value="<?= (int)$o['idObra'] ?>" <?= $o['idObra'] == $obra['idObra'] ? 'selected' : '' ?>><?= h($o['obr_nome']) ?><?= $o['obr_status'] ? '' : ' (encerrada)' ?></option><?php endforeach; ?>
      </select></form>
    <?php elseif ($obra): ?><span class="obra-nome"><i class="fa fa-map-marker"></i> <?= h($obra['obr_nome']) ?><?= $obra['obr_status'] ? '' : ' · encerrada' ?></span><?php endif; ?>
    <a class="voltar" href="../"><i class="fa fa-arrow-left"></i> <span>Voltar ao sistema</span></a>
  </div>
  <nav class="menu">
    <?php if ($temObra): ?>
    <a class="<?= $ativo === 'painel' ? 'on' : '' ?>" href="index.php"><i class="fa fa-dashboard"></i> Painel</a>
    <a class="<?= $ativo === 'lanc' ? 'on' : '' ?>" href="lancamentos.php"><i class="fa fa-list"></i> Lançamentos</a>
    <?php if ($pode): ?>
      <a class="ent <?= $ativo === 'novaE' ? 'on' : '' ?>" href="lancamento.php?tipo=E"><i class="fa fa-plus-circle"></i> Entrada</a>
      <a class="sai <?= $ativo === 'novaS' ? 'on' : '' ?>" href="lancamento.php?tipo=S"><i class="fa fa-minus-circle"></i> Saída</a>
    <?php endif; ?>
    <a class="<?= $ativo === 'forn' ? 'on' : '' ?>" href="fornecedores.php"><i class="fa fa-truck"></i> Fornecedores</a>
    <a class="<?= $ativo === 'rel' ? 'on' : '' ?>" href="relatorios.php"><i class="fa fa-print"></i> Relatórios</a>
    <?php endif; ?>
    <?php if ($repassa): ?><a class="<?= $ativo === 'rep' ? 'on' : '' ?>" href="repasses.php"><i class="fa fa-exchange"></i> Repasses<?= $repPend ? ' <span class="badge">' . $repPend . '</span>' : '' ?></a><?php endif; ?>
    <?php if (obra_admin()): ?>
      <a class="<?= $ativo === 'solic' ? 'on' : '' ?>" href="solicitacoes.php"><i class="fa fa-gavel"></i> Aprovações<?= $pend ? ' <span class="badge">' . $pend . '</span>' : '' ?></a>
      <a class="<?= $ativo === 'obras' ? 'on' : '' ?>" href="obras.php"><i class="fa fa-cog"></i> Obras e acessos</a>
    <?php endif; ?>
  </nav>
</header>
<main class="conteudo">
<?php obra_mostra_avisos();
}
function obra_rodape() {
  echo '</main><footer class="rodape">Caixa da Construção v' . OBRA_VERSAO . ' · caixa independente — não entra na contabilidade da igreja</footer>';
  echo '<script>document.querySelectorAll("input.moeda").forEach(function(i){i.addEventListener("blur",function(){var t=i.value.replace(/[^\d,.]/g,"");if(!t)return;if(t.indexOf(",")>-1){t=t.replace(/\./g,"").replace(",",".")}else if((t.match(/\./g)||[]).length>1){t=t.replace(/\./g,"")}var v=parseFloat(t);if(!isNaN(v))i.value=v.toLocaleString("pt-BR",{minimumFractionDigits:2,maximumFractionDigits:2});});});document.querySelectorAll("[data-confirma]").forEach(function(e){e.addEventListener("click",function(ev){if(!confirm(e.getAttribute("data-confirma")))ev.preventDefault();});});</script>';
  echo '</body></html>';
}
