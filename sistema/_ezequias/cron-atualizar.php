<?php
/**
 * Conferencia automatica de atualizacao (roda pelo agendador do servidor).
 * uso: php _ezequias/cron-atualizar.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Só pode ser executado pelo servidor.\n"); }
require_once __DIR__ . '/nucleo.php';
if (!is_file(EZ_RAIZ . '/conf.php')) exit("Sistema ainda não instalado.\n");
require_once EZ_RAIZ . '/conf.php';
require_once __DIR__ . '/atualizador.php';

$auto = @file_get_contents(EZ_RAIZ . '/_ezequias/atualizacao-automatica.txt');
$auto = ($auto === false) ? '1' : trim($auto);
if ($auto !== '1') exit("Atualização automática desligada nesta igreja.\n");

list($ok, $relato) = ez_atualizar();
foreach ($relato as $r) echo "  $r\n";
exit($ok ? 0 : 1);
