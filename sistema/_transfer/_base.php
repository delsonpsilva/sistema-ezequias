<?php
// =====================================================================
//  TRANSFERENCIAS ENTRE TESOURARIAS — nucleo do modulo
//  A congregacao envia para a sede e a sede repassa para a congregacao.
//  Nada entra no caixa enquanto o outro lado nao confirmar que recebeu.
//  Confirmada, o sistema grava sozinho a saida de um caixa e a entrada
//  no outro, pelo mesmo padrao das telas da tesouraria.
// =====================================================================
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (defined('TR_OK')) return;
define('TR_OK', 1);
define('TR_VERSAO', '1.0');

$TR_RAIZ = dirname(__DIR__);
if (PHP_SAPI !== 'cli') {
  @include_once $TR_RAIZ . '/_guarda.php';
  @include_once $TR_RAIZ . '/verificaSessao.php';
  if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
  if (function_exists('verifica')) verifica();
  if (empty($_SESSION['idUsuario'])) { header('Location: ../login.php'); exit; }
}
@include_once $TR_RAIZ . '/conf.php';
@include_once $TR_RAIZ . '/_tema/dados.php';
date_default_timezone_set('America/Fortaleza');

// ---------------- banco ----------------
function tr_db() {
  static $db = null;
  if ($db) return $db;
  if (function_exists('tema_db')) $db = tema_db();
  if (!$db) {
    $f = dirname(__DIR__) . '/bd/PDOConn.php';
    if (is_file($f)) { include $f; foreach (get_defined_vars() as $v) if ($v instanceof PDO) { $db = $v; break; } }
  }
  if (!$db) { http_response_code(500); exit('Transferencias: nao foi possivel conectar ao banco de dados.'); }
  $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  return $db;
}
function tr_q($sql, $p = array()) { $st = tr_db()->prepare($sql); $st->execute($p); return $st; }
function tr_linhas($sql, $p = array()) { return tr_q($sql, $p)->fetchAll(PDO::FETCH_ASSOC); }
function tr_linha($sql, $p = array()) { $r = tr_q($sql, $p)->fetch(PDO::FETCH_ASSOC); return $r ?: null; }
function tr_valor($sql, $p = array()) { return tr_q($sql, $p)->fetchColumn(); }

function tr_instalar() {
  $db = tr_db();
  $db->exec("CREATE TABLE IF NOT EXISTS `tb_transferencia` (
    `idTransferencia` int(11) NOT NULL AUTO_INCREMENT,
    `tr_origem_cong` int(11) NOT NULL,
    `tr_origem_caixa` int(11) NOT NULL,
    `tr_destino_cong` int(11) NOT NULL,
    `tr_destino_caixa` int(11) NOT NULL,
    `tr_valor` decimal(14,2) NOT NULL,
    `tr_data` date NOT NULL,
    `tr_forma` varchar(40) NOT NULL DEFAULT '',
    `tr_motivo` varchar(600) NOT NULL DEFAULT '',
    `tr_status` tinyint(4) NOT NULL DEFAULT 0,
    `tr_criado_por` int(11) NOT NULL DEFAULT 0,
    `tr_criado_em` datetime NOT NULL DEFAULT current_timestamp(),
    `tr_confirmado_por` int(11) DEFAULT NULL,
    `tr_confirmado_em` datetime DEFAULT NULL,
    `tr_idSaida` int(11) DEFAULT NULL,
    `tr_idEntrada` int(11) DEFAULT NULL,
    `tr_obs` varchar(600) NOT NULL DEFAULT '',
    PRIMARY KEY (`idTransferencia`),
    KEY `st` (`tr_status`),
    KEY `oc` (`tr_origem_cong`),
    KEY `dc` (`tr_destino_cong`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $db->exec("CREATE TABLE IF NOT EXISTS `tb_cong_permissao` (
    `cp_idCongregacao` int(11) NOT NULL,
    `cp_modulo` varchar(40) NOT NULL,
    `cp_liberado` tinyint(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`cp_idCongregacao`,`cp_modulo`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  return true;
}

// ---------------- quem e quem ----------------
function tr_uid()    { return (int)($_SESSION['idUsuario'] ?? 0); }
function tr_nivel()  { return (int)($_SESSION['nivelUsuario'] ?? 0); }
function tr_cong()   { return (int)($_SESSION['congregacao'] ?? 0); }
function tr_admin()  { return tr_nivel() === 1; }                          // pastor presidente
function tr_sede()   { return in_array(tr_nivel(), array(1, 2), true); }   // pastor e tesouraria geral
function tr_local()  { return tr_nivel() === 4; }                          // tesoureiro da congregacao
function tr_pode()   { return tr_sede() || tr_local(); }

// a congregacao que representa a sede: a primeira cadastrada
function tr_cong_sede() {
  static $id = null;
  if ($id !== null) return $id;
  $id = (int)tr_valor("SELECT MIN(idCongregacao) FROM tb_congregacao");
  return $id ?: 1;
}
function tr_congregacoes() {
  static $c = null; if ($c !== null) return $c;
  $c = array();
  foreach (tr_linhas("SELECT idCongregacao, cong_nome FROM tb_congregacao ORDER BY idCongregacao") as $l)
    $c[(int)$l['idCongregacao']] = $l['cong_nome'];
  return $c;
}
function tr_cong_nome($id) { $c = tr_congregacoes(); return $c[(int)$id] ?? ('Congregacao ' . (int)$id); }
function tr_caixas() {
  static $k = null; if ($k !== null) return $k;
  $k = array();
  foreach (tr_linhas("SELECT idCaixa, caixa_nome FROM tb_tipo_caixa WHERE caixa_status = 1 ORDER BY idCaixa") as $l)
    $k[(int)$l['idCaixa']] = $l['caixa_nome'];
  return $k;
}
function tr_caixa_nome($id) { $k = tr_caixas(); return $k[(int)$id] ?? ('Caixa ' . (int)$id); }
function tr_usuario_nome($id) {
  if (!$id) return '';
  return (string)tr_valor("SELECT usu_nome FROM tb_usuario WHERE idUsuario = ?", array((int)$id));
}

// ---------------- formatacao ----------------
if (!function_exists('h')) { function h($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); } }
function tr_moeda($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }
function tr_data_br($d) { if (!$d) return ''; $t = strtotime($d); return $t ? date('d/m/Y', $t) : ''; }
function tr_data_ok($d) { $x = DateTime::createFromFormat('Y-m-d', (string)$d); return $x && $x->format('Y-m-d') === $d; }
function tr_valor_br($txt) {
  $t = trim((string)$txt);
  if ($t === '') return 0.0;
  $t = str_replace(array('R$', ' ', '.'), '', $t);
  $t = str_replace(',', '.', $t);
  return (float)$t;
}
function tr_formas() { return array('Dinheiro', 'PIX', 'Transferência', 'Depósito', 'Cheque'); }

// ---------------- seguranca do formulario ----------------
function tr_token() { if (empty($_SESSION['tr_token'])) $_SESSION['tr_token'] = bin2hex(random_bytes(16)); return $_SESSION['tr_token']; }
function tr_token_campo() { return '<input type="hidden" name="_t" value="' . tr_token() . '">'; }
function tr_post_ok() { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['_t'], $_SESSION['tr_token']) && hash_equals($_SESSION['tr_token'], $_POST['_t']); }
