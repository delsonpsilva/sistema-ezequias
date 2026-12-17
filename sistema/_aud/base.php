<?php
// Auditoria do Membro — @@SIGLA@@ (01/11/2026). Só o administrador geral (nível 1).
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (defined('AU_BASE_OK')) return;
define('AU_BASE_OK', 1);
@date_default_timezone_set('America/Fortaleza');

function au_db() {
  static $db = null;
  if ($db) return $db;
  if (!defined('DBNAME')) { @include_once __DIR__ . '/../bd/PDOConn.php'; }
  $db = new PDO('mysql:host=' . SERVER . ';dbname=' . DBNAME . ';charset=utf8', USER, PASSWORD, array(
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8'));
  $db->exec("CREATE TABLE IF NOT EXISTS tb_auditoria_log (
    idLog INT NOT NULL AUTO_INCREMENT PRIMARY KEY, au_idUsuario INT NOT NULL DEFAULT 0, au_nomeUsuario VARCHAR(150) NULL,
    au_idMembro INT NOT NULL DEFAULT 0, au_quando DATETIME NULL, au_ip VARCHAR(45) NULL, KEY ix_au_membro (au_idMembro)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
  return $db;
}
// Consulta protegida: se uma tabela/coluna não existir, a seção mostra "indisponível" em vez de quebrar a página.
function au_q($sql, $p = array()) {
  try { $st = au_db()->prepare($sql); $st->execute($p); return $st->fetchAll(); }
  catch (Throwable $e) { @error_log('[auditoria] ' . $e->getMessage()); return null; }
}
function au_1($sql, $p = array()) { $r = au_q($sql, $p); return $r ? $r[0] : null; }
function au_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function au_moeda($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }
function au_vazio($s) { $s = trim((string)$s); return $s === '' || $s === '0000-00-00' || $s === '00/00/0000' || $s === '0000-00-00 00:00:00'; }
function au_data($s) {
  $s = trim((string)$s);
  if (au_vazio($s)) return '';
  if (preg_match('#^(\d{4})-(\d{2})-(\d{2})#', $s, $m)) return $m[3] . '/' . $m[2] . '/' . $m[1];
  return $s;
}
function au_data_iso($s) {
  $s = trim((string)$s);
  if (preg_match('#^(\d{4})-(\d{2})-(\d{2})#', $s, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return "$m[1]-$m[2]-$m[3]";
  if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})#', $s, $m) && checkdate((int)$m[2], (int)$m[1], (int)$m[3])) return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
  return '';
}
function au_idade($nasc) {
  $d = au_data_iso($nasc);
  if (!$d) return null;
  $i = (new DateTime($d))->diff(new DateTime('today'))->y;
  return ($i >= 0 && $i < 120) ? $i : null;
}
function au_norm($s) {
  $s = mb_strtoupper(trim((string)$s), 'UTF-8');
  $s = strtr($s, array('Á'=>'A','À'=>'A','Â'=>'A','Ã'=>'A','Ä'=>'A','É'=>'E','È'=>'E','Ê'=>'E','Ë'=>'E','Í'=>'I','Ì'=>'I','Î'=>'I','Ï'=>'I',
    'Ó'=>'O','Ò'=>'O','Ô'=>'O','Õ'=>'O','Ö'=>'O','Ú'=>'U','Ù'=>'U','Û'=>'U','Ü'=>'U','Ç'=>'C','Ñ'=>'N'));
  return preg_replace('/\s+/', ' ', $s);
}
function au_cpf($c) {
  $d = preg_replace('/\D/', '', (string)$c);
  if (strlen($d) !== 11) return $d === '' ? '' : '•••';
  return '•••.•••.' . substr($d, 6, 3) . '-' . substr($d, 9, 2);
}
function au_mes($m, $curto = true) {
  $n = array(1=>'Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro');
  $x = isset($n[(int)$m]) ? $n[(int)$m] : '';
  return $curto ? mb_substr($x, 0, 3) : $x;
}
function au_caixa_missoes() { return defined('TEMA_CAIXA_MISSOES') ? (int)TEMA_CAIXA_MISSOES : 2; }
function au_eh_dizimo($desc) { return (bool)preg_match('/d\S{0,3}zim/iu', (string)$desc) || stripos(au_norm($desc), 'DIZIM') !== false; }
// Foto do membro: procura o arquivo de verdade; se não achar, devolve '' (mostra "sem foto").
function au_foto($f) {
  $f = trim((string)$f);
  if ($f === '' || stripos($f, 'default') !== false || stripos($f, 'sem-foto') !== false) return '';
  if (preg_match('#^https?://#i', $f)) return $f;
  $raiz = dirname(__DIR__);
  $limpo = ltrim(preg_replace('#^(\.\./|\./)+#', '', $f), '/');
  foreach (array($limpo, 'img/membros/' . basename($limpo), 'img/' . basename($limpo)) as $c) {
    if ($c !== '' && is_file($raiz . '/' . $c)) return '../' . $c;
  }
  if (function_exists('tema_foto_membro')) { $t = tema_foto_membro($f); if ($t) return $t; }
  return '';
}
function au_sexo($s) {
  $s = trim((string)$s);
  if ($s === '1' || strtoupper($s) === 'M') return 'Masculino';
  if ($s === '2' || strtoupper($s) === 'F') return 'Feminino';
  return $s;
}
