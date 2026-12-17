<?php
// TRAVA DO PROFESSOR (01/11/2026) — carregada no fim do app/nucleo.php (a sessão já está aberta).
// Professor: só a chamada (e a página) da PRÓPRIA classe. Sem classe definida = bloqueado.
// Secretário, coordenador, sede e admin: sem mudança.
if (PHP_SAPI === 'cli' || defined('EBD_TRAVA_PROF')) return;
define('EBD_TRAVA_PROF', 1);
(function () {
  if (session_status() !== PHP_SESSION_ACTIVE) return;
  $nivel = strtoupper(trim((string)($_SESSION['nivel'] ?? '')));
  if ($nivel !== 'PROFESSOR') return;
  $raiz = realpath(dirname(__DIR__));
  $scr = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
  $rel = ($scr && $raiz && strpos($scr, $raiz) === 0) ? ltrim(str_replace('\\', '/', substr($scr, strlen($raiz))), '/') : basename((string)$scr);
  $livres = array('login.php', 'logout.php', 'sair.php', 'index.php', 'login_router.php', 'router_sistema.php');
  if (in_array($rel, $livres, true)) return;

  // Classe do professor: a da sessão; se vier 0, busca no cadastro do usuário
  $cid = (int)($_SESSION['classe_id'] ?? 0);
  if ($cid <= 0) {
    try {
      $u = function_exists('eu') ? eu() : array();
      $uid = (int)($u['id'] ?? 0);
      if ($uid > 0 && isset($GLOBALS['conn']) && $GLOBALS['conn'] instanceof mysqli) {
        $st = $GLOBALS['conn']->prepare("SELECT classe_id FROM usuarios WHERE id = ? LIMIT 1");
        $st->bind_param('i', $uid); $st->execute(); $r = $st->get_result()->fetch_assoc();
        $cid = (int)($r['classe_id'] ?? 0);
      }
    } catch (Throwable $e) { $cid = 0; }
  }
  if ($cid > 0) {
    try {
      $st = $GLOBALS['conn']->prepare("SELECT id FROM classes WHERE id = ? LIMIT 1");
      $st->bind_param('i', $cid); $st->execute();
      if (!$st->get_result()->fetch_assoc()) $cid = 0;
    } catch (Throwable $e) { }
  }
  $ajax = (strpos($rel, 'api/') === 0) || (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) || (stripos((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false);
  if ($cid <= 0) {
    http_response_code(403);
    if ($ajax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(array('ok' => false, 'erro' => 'Sua conta de professor não está ligada a uma classe.', 'bloqueado' => true)); exit; }
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Acesso bloqueado</title></head>'
       . '<body style="font-family:system-ui,Arial,sans-serif;background:#f1f5f9;margin:0;padding:40px 16px"><div style="max-width:460px;margin:0 auto;background:#fff;border-radius:16px;padding:24px;box-shadow:0 1px 4px rgba(0,0,0,.1);text-align:center">'
       . '<div style="font-size:42px">🔒</div><h2 style="margin:8px 0">Classe não definida</h2><p style="color:#475569">Sua conta de professor ainda não está ligada a uma classe. Por segurança, a chamada fica bloqueada até a secretaria da EBD definir a sua classe.</p>'
       . '<p><a href="logout.php" style="display:inline-block;background:#4f46e5;color:#fff;padding:10px 18px;border-radius:10px;text-decoration:none">Sair</a></p></div></body></html>';
    exit;
  }
  $_SESSION['classe_id'] = $cid;   // a partir daqui as regras da chamada já prendem o professor na classe dele

  // Páginas permitidas ao professor: só a chamada e a página da própria classe
  $permitidas = array('chamada.php', 'minha_classe.php', 'api/chamada_autosave.php');
  if (!in_array($rel, $permitidas, true)) {
    if ($ajax) { http_response_code(403); header('Content-Type: application/json; charset=utf-8'); echo json_encode(array('ok' => false, 'erro' => 'Acesso não permitido para professor.')); exit; }
    header('Location: ' . str_repeat('../', substr_count($rel, '/')) . 'chamada.php'); exit;
  }
  // Qualquer classe pedida pelo endereço é trocada pela classe do professor
  foreach (array('id', 'classe', 'classe_id') as $k) {
    if (isset($_GET[$k]) && $rel !== 'api/chamada_autosave.php') { $_GET[$k] = (string)$cid; $_REQUEST[$k] = (string)$cid; }
  }
  if (isset($_POST['classe_id'])) { $_POST['classe_id'] = (string)$cid; $_REQUEST['classe_id'] = (string)$cid; }
})();
