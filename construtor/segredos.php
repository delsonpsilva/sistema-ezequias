<?php
/**
 * Tira do pacote qualquer credencial que esteja escrita no codigo
 * e confere, no fim, que nao sobrou nenhuma.
 */

function ez_limpar_credenciais($PACOTE) {
    $feitos = array();

    // 1. arquivos de conexao: passam a ler de conf.php, criado na instalacao
    $pdo = "$PACOTE/bd/PDOConn.php";
    if (is_file($pdo)) {
        file_put_contents($pdo, "<?php\n"
            . "/**\n * Credenciais do banco desta instalacao.\n"
            . " * Os valores ficam em conf.php, na raiz do site, criado pelo instalador.\n"
            . " * Esse arquivo nunca entra no pacote nem no repositorio do produto.\n */\n"
            . "\$__conf = dirname(__DIR__) . '/conf.php';\n"
            . "if (is_file(\$__conf)) require_once \$__conf;\n\n"
            . "if (!defined('SERVER'))        define('SERVER', 'localhost');\n"
            . "if (!defined('DBNAME'))        define('DBNAME', '');\n"
            . "if (!defined('USER'))          define('USER', '');\n"
            . "if (!defined('PASSWORD'))      define('PASSWORD', '');\n"
            . "if (!defined('SECURITY_HASH')) define('SECURITY_HASH', '');\n\n"
            . "if (DBNAME === '' && PHP_SAPI !== 'cli') {\n"
            . "    http_response_code(503);\n"
            . "    exit('<h2>Sistema ainda nao instalado</h2><p>Abra <a href=\"instalar.php\">instalar.php</a> para configurar.</p>');\n"
            . "}\n");
        $feitos[] = 'bd/PDOConn.php';
    }
    $my = "$PACOTE/bd/mySqlConn.php";
    if (is_file($my)) {
        $s = file_get_contents($my); $o = $s;
        $s = preg_replace('/(\$this->host\s*=\s*)"[^"]*"/', "$1defined('SERVER') ? SERVER : 'localhost'", $s);
        $s = preg_replace('/(\$this->user\s*=\s*)"[^"]*"/', "$1defined('USER') ? USER : ''", $s);
        $s = preg_replace('/(\$this->pass\s*=\s*)"[^"]*"/', "$1defined('PASSWORD') ? PASSWORD : ''", $s);
        $s = preg_replace('/(\$this->dba\s*=\s*)"[^"]*"/',  "$1defined('DBNAME') ? DBNAME : ''", $s);
        if ($s !== $o) { file_put_contents($my, $s); $feitos[] = 'bd/mySqlConn.php'; }
    }
    return $feitos;
}

/** devolve a lista de arquivos que ainda tem credencial escrita */
function ez_procurar_credenciais($PACOTE) {
    $achados = array();
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PACOTE, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $e = strtolower($f->getExtension());
        if (!in_array($e, array('php','json','ini','txt'), true)) continue;
        $r = substr($f->getPathname(), strlen($PACOTE) + 1);
        if (strpos($r, 'vendor/') === 0) continue;
        $s = @file_get_contents($f->getPathname());
        if ($s === false) continue;
        // credencial declarada com valor
        if (preg_match('/define\s*\(\s*[\'"](PASSWORD|PASS|USER|DBNAME)[\'"]\s*,\s*[\'"][^\'"]{3,}[\'"]/', $s, $m)
            && stripos($m[0], 'localhost') === false) { $achados[$r][] = 'credencial em define()'; }
        if (preg_match('/\$this->(user|pass|dba)\s*=\s*[\'"][^\'"]{3,}[\'"]/', $s)) { $achados[$r][] = 'credencial em classe'; }
        if (preg_match('/mysqli?_connect\s*\(\s*[\'"][^\'"]+[\'"]\s*,\s*[\'"][^\'"]+[\'"]\s*,\s*[\'"][^\'"]+[\'"]/', $s)) { $achados[$r][] = 'conexao com valores fixos'; }
        if (preg_match('/[\'"]6L[A-Za-z0-9_-]{20,}[\'"]/', $s)) { $achados[$r][] = 'chave de reCAPTCHA'; }
    }
    return $achados;
}
