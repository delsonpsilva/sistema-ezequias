<?php
// Só o presidente (admin) e o(a) tesoureiro(a) da EBD entram na área "ebd".
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (defined('EBD_GUARDA_OK')) return;
define('EBD_GUARDA_OK', 1);
require_once __DIR__ . '/base.php';
$__eabriu = false; if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); $__eabriu = true; }
$__eu = (int)($_SESSION['idUsuario'] ?? 0); $__en = (int)($_SESSION['nivelUsuario'] ?? 0);
$__eok = ebd_usuario_ok($__eu, $__en);
if ($__eok && $__en === 7 && empty($_SESSION['__alt_cx_dep'])) $_SESSION['__alt_cx_dep'] = ebd_caixa();
if ($__eabriu) session_write_close();   // as telas antigas abrem a sessão de novo
if ($__eok) return;
$__ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'text/html') === false);
if ($__ajax) { http_response_code($__eu ? 403 : 401); echo json_encode(array('status' => $__eu ? 'sem_permissao' : 'login')); exit; }
$__areas = array(1 => 'admin', 2 => 'tesouraria', 3 => 'secretario', 4 => 'tesouro', 5 => 'secretaria', 6 => 'missoes', 7 => 'departamento');
header('Location: ' . ($__eu && isset($__areas[$__en]) ? '../' . $__areas[$__en] . '/index' : '/login')); exit;
