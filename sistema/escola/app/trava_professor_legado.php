<?php
// TRAVA DO PROFESSOR para páginas antigas (que não usam o app/nucleo.php): professor não entra, vai para a chamada.
if (PHP_SAPI === 'cli' || defined('EBD_TRAVA_PROF_LEG')) return;
define('EBD_TRAVA_PROF_LEG', 1);
if (session_status() !== PHP_SESSION_ACTIVE) {
  @require_once dirname(__DIR__) . '/seguranca.php';
  if (!function_exists('ebd_secure_session_start')) return;
  // só abre a sessão aqui se a função da EBD for segura para ser chamada duas vezes
  try {
    $rf = new ReflectionFunction('ebd_secure_session_start');
    $src = implode('', array_slice(file($rf->getFileName()), $rf->getStartLine() - 1, $rf->getEndLine() - $rf->getStartLine() + 1));
  } catch (Throwable $e) { return; }
  if (strpos($src, 'session_status') === false && strpos($src, 'session_id()') === false) return;
  ebd_secure_session_start();
  if (session_status() !== PHP_SESSION_ACTIVE) return;
}
if (strtoupper(trim((string)($_SESSION['nivel'] ?? ''))) === 'PROFESSOR') {
  $rel = basename((string)($_SERVER['SCRIPT_FILENAME'] ?? ''));
  if (!in_array($rel, array('chamada.php', 'minha_classe.php', 'login.php', 'logout.php', 'sair.php', 'index.php', 'login_router.php', 'router_sistema.php'), true)) {
    header('Location: chamada.php'); exit;
  }
}
