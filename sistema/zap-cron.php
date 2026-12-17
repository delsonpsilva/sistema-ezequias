<?php
// VOX ZAP — chamado pelo servidor a cada minuto: agenda os avisos do momento e envia a fila.
header('Content-Type: application/json; charset=utf-8'); header('X-Robots-Tag: noindex, nofollow');
require __DIR__ . '/_zap/lib.php';
$k = zap_chave_cron();
if ($k === '' || !hash_equals($k, (string)(isset($_GET['k']) ? $_GET['k'] : ''))) { http_response_code(403); echo '{"ok":false}'; exit; }
ignore_user_abort(true); @set_time_limit(80);
if (!zap_tabelas()) { http_response_code(500); echo '{"ok":false,"erro":"banco"}'; exit; }
$a = zap_agendados(); list($ok, $er, $m) = zap_processar();
echo json_encode(array('ok' => true, 'agendados' => $a, 'enviadas' => $ok, 'erros' => $er, 'obs' => $m), JSON_UNESCAPED_UNICODE);
