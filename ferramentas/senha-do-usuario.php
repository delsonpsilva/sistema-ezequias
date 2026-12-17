<?php
/**
 * Confere ou redefine a senha de um usuario do Ezequias.
 * Tudo digitado no terminal; nada aparece na tela.
 * uso: php senha-do-usuario.php /var/www/public_html/ezequias
 */
error_reporting(E_ALL); ini_set('display_errors','1'); mysqli_report(MYSQLI_REPORT_OFF);
$RAIZ = rtrim($argv[1] ?? dirname(__DIR__), '/');

function pergunta($t, $oculto = false) {
    echo $t;
    if (!$oculto) return trim(fgets(STDIN));
    @shell_exec('stty -echo 2>/dev/null');
    $v = trim(fgets(STDIN));
    @shell_exec('stty echo 2>/dev/null');
    echo "\n";
    return $v;
}

echo "== SENHA DE USUARIO DO EZEQUIAS ==\n";
$conf = "$RAIZ/conf.php";
if (!is_file($conf)) exit("PAREI: nao achei $conf\n");
require_once $conf;
foreach (array('SERVER','USER','PASSWORD','DBNAME','SECURITY_HASH') as $k)
    if (!defined($k)) exit("PAREI: falta $k no conf.php\n");
echo "   configuracao lida (segredo de " . strlen(SECURITY_HASH) . " caracteres)\n";

$c = @new mysqli(SERVER, USER, PASSWORD, DBNAME);
if ($c->connect_errno) exit("PAREI: nao conectei no banco: " . $c->connect_error . "\n");
$c->set_charset('utf8mb4');
echo "   banco: conectado\n\n";

$email = pergunta("E-mail do usuario: ");
$st = $c->prepare("SELECT idUsuario, usu_nome, usu_senha, usu_hash, usu_status, usu_nivel FROM tb_usuario WHERE usu_email = ? LIMIT 1");
$st->bind_param('s', $email); $st->execute();
$u = $st->get_result()->fetch_assoc();
if (!$u) {
    echo "\nNao existe usuario com esse e-mail. Os cadastrados sao:\n";
    $r = $c->query("SELECT usu_email, usu_nivel, usu_status FROM tb_usuario ORDER BY idUsuario");
    while ($r && $x = $r->fetch_assoc()) echo "   - {$x['usu_email']} (nivel {$x['usu_nivel']}, status {$x['usu_status']})\n";
    exit(1);
}
echo "   encontrado: {$u['usu_nome']} (nivel {$u['usu_nivel']}, " . ($u['usu_status'] ? 'ativo' : 'DESATIVADO') . ")\n\n";

$senha = pergunta("Digite a senha que voce esta tentando usar: ", true);
$sha = hash('SHA512', $senha . SECURITY_HASH);
$bateSha = hash_equals((string)$u['usu_senha'], $sha);
$bateBc  = password_verify($sha, (string)$u['usu_hash']);

echo "\n--- conferencia ---\n";
echo "   primeira parte (a que localiza o usuario): " . ($bateSha ? "CONFERE" : "nao confere") . "\n";
echo "   segunda parte (a que valida o acesso):     " . ($bateBc ? "CONFERE" : "nao confere") . "\n";

if ($bateSha && $bateBc) {
    echo "\nEssa senha esta correta. Se mesmo assim o sistema nao deixa entrar,\n";
    echo "o problema nao e a senha - me avise que eu procuro no login.\n";
    exit(0);
}

echo "\nEssa senha nao e a que esta gravada.\n";
$q = pergunta("Quer gravar essa senha como a nova senha deste usuario? (s/n) ");
if (strtolower(substr($q, 0, 1)) !== 's') exit("Nada foi alterado.\n");

$nova  = pergunta("Nova senha (minimo 8 caracteres): ", true);
$nova2 = pergunta("Repita a nova senha: ", true);
if (strlen($nova) < 8) exit("PAREI: a senha precisa ter pelo menos 8 caracteres.\n");
if ($nova !== $nova2) exit("PAREI: as duas senhas nao sao iguais.\n");

$novoSha = hash('SHA512', $nova . SECURITY_HASH);
$novoBc  = password_hash($novoSha, PASSWORD_DEFAULT);
$up = $c->prepare("UPDATE tb_usuario SET usu_senha = ?, usu_hash = ?, usu_status = 1 WHERE idUsuario = ?");
$up->bind_param('ssi', $novoSha, $novoBc, $u['idUsuario']);
if (!$up->execute()) exit("PAREI: erro ao gravar: " . $up->error . "\n");

echo "\nPRONTO. Senha gravada e usuario ativo.\n";
echo "Entre em seguida com: $email\n";
