<?php
// Complemento do _guarda.php (06/11/2026): (1) marca quem fez as mudanças nos lançamentos desta página;
// (2) encerra a sessão depois de 2 horas sem uso. Nunca interrompe a página por erro próprio.
if (defined('GUARDA_EXTRA_OK')) return; define('GUARDA_EXTRA_OK', 1);
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (PHP_SAPI === 'cli') return;
try {
  $__geArq = strtolower(basename((string)($_SERVER['SCRIPT_FILENAME'] ?? '')));
  if (in_array($__geArq, array('login.php', 'logout.php', 'verificalogin.php'), true)) return;
  // botões grandes no painel da Central (só páginas normais da pasta admin)
  $__gePasta = basename(dirname((string)($_SERVER['SCRIPT_FILENAME'] ?? '')));
  // tela de cadastro de saída: botão "Anexar comprovante"
  if (in_array($__gePasta, array('admin', 'tesouraria', 'tesouro', 'missoes', 'departamento'), true) && preg_match('/(cadastr|nova|lanc).*sa[ií]da|sa[ií]da.*(cadastr|nova)/i', $__geArq) && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && empty($_SERVER['HTTP_X_REQUESTED_WITH']) && is_file(__DIR__ . '/_painel_botoes.php')) { $GLOBALS['__pbSaida'] = 1; @include_once __DIR__ . '/_painel_botoes.php'; }
  if (($__gePasta === 'admin' || (in_array($__gePasta, array('tesouraria', 'tesouro', 'missoes', 'departamento', 'secretario', 'secretaria'), true) && in_array($__geArq, array('index.php', 'painel.php', 'inicio.php'), true))) && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && empty($_SERVER['HTTP_X_REQUESTED_WITH']) && is_file(__DIR__ . '/_painel_botoes.php')) @include_once __DIR__ . '/_painel_botoes.php';
  $__geAbriu = false;
  if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); $__geAbriu = true; }
  $__geUid = (int)($_SESSION['idUsuario'] ?? 0); $__geNome = (string)($_SESSION['nomeUsuario'] ?? '');
  if ($__geUid > 0) {
    $__geAgora = time(); $__geUlt = (int)($_SESSION['__ult_ativ'] ?? 0);
    if ($__geUlt > 0 && $__geAgora - $__geUlt > 7200) {   // 2 horas parado: sai sozinho
      $_SESSION = array(); @session_destroy();
      $__geAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'text/html') === false);
      if ($__geAjax) { http_response_code(401); echo json_encode(array('status' => 'login')); } else header('Location: /login?expirou=1');
      exit;
    }
    $_SESSION['__ult_ativ'] = $__geAgora;
  }
  if ($__geAbriu) session_write_close();
  if ($__geUid > 0) {
    $GLOBALS['__geIni'] = microtime(true);
    register_shutdown_function(function () use ($__geUid, $__geNome) {
      $GLOBALS['__geFim'] = microtime(true);
      try {
        @include_once __DIR__ . '/bd/PDOConn.php';
        if (!defined('SERVER')) return;
        $db = new PDO('mysql:host=' . SERVER . ';dbname=' . DBNAME . ';charset=utf8', USER, PASSWORD, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3));
        $ini = $GLOBALS['__geIni'];   // só o que aconteceu durante esta página
        $db->exec("SET time_zone = '+00:00'");
        $fim = $GLOBALS['__geFim'] ?? microtime(true);
        $st = $db->prepare("UPDATE tb_aud_lanc SET al_idUsuario = ?, al_nomeUsuario = ?, al_tela = ?, al_ip = ? WHERE al_idUsuario IS NULL AND al_quando BETWEEN FROM_UNIXTIME(?) AND FROM_UNIXTIME(?)");
        $st->execute(array($__geUid, mb_substr($__geNome, 0, 150), mb_substr((string)($_SERVER['REQUEST_URI'] ?? ''), 0, 200), mb_substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), sprintf('%.6F', $ini), sprintf('%.6F', $fim)));
        try { $st = $db->prepare("UPDATE tb_aud_codigo SET ac_idUsuario = ?, ac_nomeUsuario = ?, ac_tela = ? WHERE ac_idUsuario IS NULL AND ac_quando BETWEEN FROM_UNIXTIME(?) AND FROM_UNIXTIME(?)");
          $st->execute(array($__geUid, mb_substr($__geNome, 0, 150), mb_substr((string)($_SERVER['REQUEST_URI'] ?? ''), 0, 200), sprintf('%.6F', $ini), sprintf('%.6F', $fim))); } catch (Throwable $e2) { }
      } catch (Throwable $e) { }
    });
  }
} catch (Throwable $e) { }
@include __DIR__ . '/_contrib/gancho.php'; // alerta de contribuição repetida
@include __DIR__ . '/_tema_fix/gancho.php'; // impressão da prestação de contas
