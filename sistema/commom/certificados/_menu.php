<?php
/** Mostra como o sistema monta o menu lateral. Só para quem está logado; some depois de rodar. */
@session_start();
if (empty($_SESSION['idUsuario'])) { http_response_code(403); exit('Entre no sistema primeiro.'); }
header('Content-Type: text/plain; charset=utf-8');
$RAIZ = dirname(dirname(__DIR__));
$esconde = function ($t) {
    return preg_replace('/(senha|password|passwd|secret|token|api_?key)([^a-zA-Z0-9_]{0,4})=[^;\n]*/i', '$1$2= [OCULTO]', $t);
};
echo "== MENU.PHP (admin) ==\n";
$m = $RAIZ . '/admin/Menu.php';
echo is_file($m) ? $esconde(file_get_contents($m)) : "(nao existe)";
echo "\n\n== ARQUIVOS DO TEMA ==\n";
foreach ((array)@scandir($RAIZ . '/_tema') as $f) { if ($f[0] !== '.') echo "  $f\n"; }
echo "\n== AREAS.PHP (trecho) ==\n";
$a = $RAIZ . '/_tema/areas.php';
echo is_file($a) ? $esconde(substr(file_get_contents($a), 0, 6000)) : "(nao existe)";
echo "\n\n== SESSAO ==\n";
foreach ((array)$_SESSION as $k => $v) { echo "  $k = " . (is_scalar($v) ? (preg_match('/senha|token|hash/i', $k) ? '[OCULTO]' : $v) : gettype($v)) . "\n"; }
@unlink(__FILE__);
