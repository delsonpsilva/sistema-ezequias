<?php
/**
 * Credenciais do banco desta instalacao.
 * Os valores ficam em conf.php, na raiz do site, criado pelo instalador.
 * Esse arquivo nunca entra no pacote nem no repositorio do produto.
 */
$__conf = dirname(__DIR__) . '/conf.php';
if (is_file($__conf)) require_once $__conf;

if (!defined('SERVER'))        define('SERVER', 'localhost');
if (!defined('DBNAME'))        define('DBNAME', '');
if (!defined('USER'))          define('USER', '');
if (!defined('PASSWORD'))      define('PASSWORD', '');
if (!defined('SECURITY_HASH')) define('SECURITY_HASH', '');

if (DBNAME === '' && PHP_SAPI !== 'cli') {
    http_response_code(503);
    exit('<h2>Sistema ainda nao instalado</h2><p>Abra <a href="instalar.php">instalar.php</a> para configurar.</p>');
}
