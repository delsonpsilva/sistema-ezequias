<?php
/**
 * Conexao do modulo Escola Dominical (EBD) do Sistema Ezequias.
 *
 * A Escola Dominical usa o MESMO banco do sistema da igreja. As credenciais
 * vivem em conf.php, na raiz do site, criado pelo instalador. Nenhuma senha
 * fica guardada aqui, e este arquivo entra no pacote e nas atualizacoes.
 */
require_once __DIR__ . '/_modulo.php';
if (PHP_SAPI !== 'cli' && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'ativar.php') ebd_modulo_exigir();

$__conf = dirname(__DIR__) . '/conf.php';
if (is_file($__conf)) require_once $__conf;

if (!defined('DBNAME') || DBNAME === '') {
    http_response_code(503);
    exit('<h2>Sistema ainda nao instalado</h2><p>Abra <a href="../instalar.php">instalar.php</a> para configurar.</p>');
}

$host = SERVER;
$port = 3306;
$user = USER;
$pass = PASSWORD;
$db   = DBNAME;
if (strpos((string)$host, ':') !== false) {
    list($host, $p) = explode(':', (string)$host, 2);
    $port = (int)$p ?: 3306;
}

if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect($host, $user, $pass, $db, $port);
if (!$conn) {
    http_response_code(503);
    exit('Erro ao acessar o banco de dados.');
}
mysqli_set_charset($conn, 'utf8mb4');
