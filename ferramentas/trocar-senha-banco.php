<?php
/**
 * Troca a senha do banco desta instalacao, sem ninguem ver a senha.
 * Faz copia de seguranca antes e volta tudo se qualquer passo falhar.
 *
 * uso: php trocar-senha-banco.php /var/www/public_html
 */
error_reporting(E_ALL); ini_set('display_errors', '1');
$RAIZ = rtrim($argv[1] ?? '/var/www/public_html', '/');
$marca = date('Ymd-His');
$BK = "/tmp/backup-senha-$marca";

function passo($t) { echo "   $t\n"; }
function parar($t) { echo "\nPAREI: $t\nNada foi alterado alem do que o relatorio acima indica.\n"; exit(1); }

echo "== TROCA DA SENHA DO BANCO ==\n";
if (!is_dir($RAIZ)) parar("nao achei a pasta do site: $RAIZ");

// 1. onde estao as credenciais
$alvos = array();
foreach (array('conf.php', 'bd/PDOConn.php', 'bd/mySqlConn.php') as $a)
    if (is_file("$RAIZ/$a")) $alvos[] = "$RAIZ/$a";
if (!$alvos) parar("nao achei nenhum arquivo de configuracao do banco");
passo("arquivos de configuracao: " . count($alvos));

// 2. credenciais atuais (ignorando trechos comentados e testando o que conecta)
mysqli_report(MYSQLI_REPORT_OFF);

function ez_sem_comentarios($s) {
    $s = preg_replace('#/\*.*?\*/#s', '', $s);     // bloco /* ... */
    $s = preg_replace('#^\s*//.*$#m', '', $s);     // linha //
    $s = preg_replace('#^\s*\#.*$#m', '', $s);     // linha #
    return $s;
}
$cand = array('host' => array(), 'user' => array(), 'pass' => array(), 'dbn' => array());
foreach ($alvos as $f) {
    $s = ez_sem_comentarios(file_get_contents($f));
    foreach (array(
        'host' => array('/define\s*\(\s*[\'"](?:SERVER|HOST)[\'"]\s*,\s*[\'"]([^\'"]*)[\'"]/', '/\$this->host\s*=\s*"([^"]*)"/'),
        'user' => array('/define\s*\(\s*[\'"]USER[\'"]\s*,\s*[\'"]([^\'"]*)[\'"]/', '/\$this->user\s*=\s*"([^"]*)"/'),
        'pass' => array('/define\s*\(\s*[\'"](?:PASSWORD|PASS)[\'"]\s*,\s*[\'"]([^\'"]*)[\'"]/', '/\$this->pass\s*=\s*"([^"]*)"/'),
        'dbn'  => array('/define\s*\(\s*[\'"]DBNAME[\'"]\s*,\s*[\'"]([^\'"]*)[\'"]/', '/\$this->dba\s*=\s*"([^"]*)"/'),
    ) as $k => $res) {
        foreach ($res as $re) if (preg_match_all($re, $s, $m)) foreach ($m[1] as $v) $cand[$k][] = $v;
    }
}
foreach ($cand as $k => $v) $cand[$k] = array_values(array_unique($v));
if (!$cand['host']) $cand['host'] = array('localhost');
if (!$cand['pass']) $cand['pass'] = array('');
passo("candidatos encontrados: " . count($cand['user']) . " usuario(s), " . count($cand['dbn']) . " banco(s)");

// 3. descobre qual combinacao realmente conecta (sem mexer em nada ainda)
$host = $user = $pass = $dbn = null; $c = null;
foreach ($cand['host'] as $h) foreach ($cand['user'] as $u) foreach ($cand['pass'] as $p) foreach ($cand['dbn'] as $d) {
    if ($c) break 4;
    $t = @new mysqli($h ?: 'localhost', $u, $p, $d);
    if ($t && !$t->connect_errno) { $host = $h; $user = $u; $pass = $p; $dbn = $d; $c = $t; }
}
if (!$c) parar("nenhuma das credenciais encontradas conecta no banco; nada foi alterado");
passo("conexao atual: funcionando (senha com " . strlen((string)$pass) . " caracteres)");

// 4. copia de seguranca
@mkdir($BK, 0700, true);
foreach ($alvos as $f) copy($f, $BK . '/' . str_replace('/', '_', substr($f, strlen($RAIZ) + 1)));
passo("copia de seguranca em $BK");

// 5. senha nova (sem caracteres que atrapalhem PHP ou SQL)
$abc = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
$nova = ''; for ($i = 0; $i < 32; $i++) $nova .= $abc[random_int(0, strlen($abc) - 1)];
passo("senha nova gerada (32 caracteres, nunca exibida)");

// 6. troca no banco
$ok = @$c->query("ALTER USER CURRENT_USER() IDENTIFIED BY '" . $c->real_escape_string($nova) . "'");
if (!$ok) $ok = @$c->query("SET PASSWORD = PASSWORD('" . $c->real_escape_string($nova) . "')");
if (!$ok) parar("o usuario do banco nao tem permissao para trocar a propria senha. Troque pelo painel e me avise.");
@$c->query('FLUSH PRIVILEGES');
passo("senha trocada no banco");

// 7. a senha nova precisa conectar
$t = @new mysqli($host ?: 'localhost', $user, $nova, $dbn);
if ($t->connect_errno) {
    @$c->query("ALTER USER CURRENT_USER() IDENTIFIED BY '" . $c->real_escape_string((string)$pass) . "'");
    parar("a senha nova nao conectou; voltei a senha anterior no banco");
}
$t->close();
passo("senha nova testada: conecta");

// 8. atualiza os arquivos
$mexidos = array();
foreach ($alvos as $f) {
    $s = file_get_contents($f); $o = $s;
    if ($pass !== null && $pass !== '') $s = str_replace($pass, $nova, $s);
    $s = preg_replace('/(define\s*\(\s*[\'"]PASSWORD[\'"]\s*,\s*[\'"])[^\'"]*([\'"])/', '${1}' . $nova . '${2}', $s);
    $s = preg_replace('/(\$this->pass\s*=\s*")[^"]*(")/', '${1}' . $nova . '${2}', $s);
    if ($s !== $o) { file_put_contents($f, $s); $mexidos[] = substr($f, strlen($RAIZ) + 1); }
}
passo("arquivos atualizados: " . implode(', ', $mexidos));

// 9. conferencia: sintaxe dos arquivos e conexao pelo caminho do sistema
$erro = '';
foreach ($mexidos as $m) { exec('php -l ' . escapeshellarg("$RAIZ/$m") . ' 2>&1', $o2, $rc); if ($rc !== 0) $erro = $m; $o2 = array(); }
$f2 = @new mysqli($host ?: 'localhost', $user, $nova, $dbn);
if ($erro || $f2->connect_errno) {
    foreach (glob("$BK/*") as $b) copy($b, "$RAIZ/" . str_replace('_', '/', basename($b)));
    @$c->query("ALTER USER CURRENT_USER() IDENTIFIED BY '" . $c->real_escape_string((string)$pass) . "'");
    parar("algo ficou errado ($erro); voltei os arquivos e a senha anterior");
}
passo("conferencia final: arquivos validos e sistema conectando");

echo "\nPRONTO. A senha do banco foi trocada e o sistema continua funcionando.\n";
echo "A copia de seguranca ficou em $BK (apague depois de conferir o sistema no navegador).\n";
echo "Se o painel da hospedagem guardar essa senha em algum cadastro, ela ficou desatualizada la.\n";
