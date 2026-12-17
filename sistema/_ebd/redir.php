<?php
// Painel de departamento: o(a) tesoureiro(a) da EBD vai direto para o painel do caixa da EBD.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
try {
  require_once __DIR__ . '/base.php';
  $__rab = false; if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); $__rab = true; }
  $__ir = (int)($_SESSION['nivelUsuario'] ?? 0) === 7 && empty($_GET['dep']) && ebd_usuario_ok($_SESSION['idUsuario'] ?? 0, 7) && is_file(__DIR__ . '/../ebd/index.php');
  if ($__rab) session_write_close();
  if ($__ir) { header('Location: ../ebd/index'); exit; }
} catch (Throwable $e) { }
