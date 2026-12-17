<?php
// Caixa da EBD: quem é o caixa e quem é o tesoureiro da EBD. 07/11/2026.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (!function_exists('ebd_db')) {
  function ebd_db() {
    static $d = null; if ($d) return $d;
    if (!defined('SERVER')) @include_once __DIR__ . '/../bd/PDOConn.php';
    $d = new PDO('mysql:host=' . SERVER . ';dbname=' . DBNAME . ';charset=utf8', USER, PASSWORD, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC));
    return $d;
  }
  // caixa da EBD = o caixa do departamento "EBD" (hoje é o 3)
  function ebd_caixa() {
    static $c = null; if ($c !== null) return $c;
    $c = 3;
    try { $v = (int)ebd_db()->query("SELECT dep_idCaixa FROM tb_departamento WHERE dep_nome LIKE 'EBD%' AND dep_idCaixa > 0 ORDER BY idDepartamento LIMIT 1")->fetchColumn(); if ($v > 0) $c = $v; } catch (Throwable $e) { }
    return $c;
  }
  // tesoureiro(a) da EBD: usuário de departamento ligado ao departamento cujo caixa é o da EBD
  function ebd_usuario_ok($uid, $niv) {
    $uid = (int)$uid; $niv = (int)$niv;
    if ($niv === 1) return true;
    if ($niv !== 7 || !$uid) return false;
    if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
    $k = '__ebd_ok_' . $uid;
    if (!isset($_SESSION[$k])) {
      try { $s = ebd_db()->prepare("SELECT COUNT(*) FROM tb_departamento_usuario du JOIN tb_departamento d ON d.idDepartamento = du.du_idDepartamento WHERE du.du_idUsuario = ? AND d.dep_idCaixa = ?"); $s->execute(array($uid, ebd_caixa())); $_SESSION[$k] = (int)$s->fetchColumn() > 0 ? 1 : 0; }
      catch (Throwable $e) { return false; }
    }
    return (bool)$_SESSION[$k];
  }
}
