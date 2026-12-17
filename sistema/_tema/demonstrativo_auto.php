<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Envio automático do demonstrativo para o e-mail configurado.
// Roda no máximo 1 vez por dia, DEPOIS que a página já foi entregue, e nunca derruba a tela.
if (defined('TEMA_DEM_AUTO_OK')) return;
define('TEMA_DEM_AUTO_OK', 1);
try {
  require_once __DIR__ . '/config.php';
  $__hoje = date('Y-m-d');
  if (cfg_get('dem_auto_checado') !== $__hoje && cfg_get('dem_email')) {
    cfg_set('dem_auto_checado', $__hoje);
    register_shutdown_function(function () {
      try {
        if (session_status() === PHP_SESSION_ACTIVE) @session_write_close();
        if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        @ignore_user_abort(true); @set_time_limit(180);
        require_once __DIR__ . '/demonstrativo.php';
        dem_auto_executar();
      } catch (Throwable $e) { error_log('demonstrativo automatico: ' . $e->getMessage()); }
    });
  }
} catch (Throwable $e) { /* nunca atrapalha a página */ }
