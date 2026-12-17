<?php
/**
 * Construtor do Sistema Ezequias
 * -------------------------------------------------------------
 * Le a instalacao atual da igreja de origem e produz o pacote
 * limpo do produto: sem dados, sem fotos, sem chaves, com a
 * identidade da igreja trocada por marcadores de configuracao.
 *
 * uso:
 *   php build.php --origem=/var/www/public_html --saida=/tmp/ezequias --versao=1.0
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
date_default_timezone_set('America/Sao_Paulo');

$op = array('origem' => '/var/www/public_html', 'saida' => '/tmp/ezequias', 'versao' => '1.0');
foreach (array_slice($argv, 1) as $a)
    if (preg_match('/^--([a-z]+)=(.*)$/', $a, $m)) $op[$m[1]] = $m[2];

$ORIGEM = rtrim($op['origem'], '/');
$SAIDA  = rtrim($op['saida'], '/');
$PACOTE = $SAIDA . '/ezequias-' . $op['versao'];
$rel    = array();
function diz($t) { echo $t . "\n"; $GLOBALS['rel'][] = $t; }

if (!is_dir($ORIGEM)) { exit("Nao achei a pasta de origem: $ORIGEM\n"); }
$rOrigem = realpath($ORIGEM);
@mkdir($SAIDA, 0755, true);
$rSaida = realpath($SAIDA) ?: $SAIDA;
if (strpos($rSaida . '/', $rOrigem . '/') === 0) {
    exit("ERRO: a pasta de saida ($rSaida) esta dentro da pasta de origem ($rOrigem).\n"
       . "Isso faria o construtor copiar o pacote para dentro dele mesmo, sem parar.\n"
       . "Use --saida=/tmp/ezpac e depois copie so o arquivo .zip para onde quiser.\n");
}
diz("== CONSTRUTOR DO SISTEMA EZEQUIAS " . $op['versao'] . " ==");
diz("origem: $ORIGEM");

// ------------------------------------------------------------------
// 1. O QUE NAO ENTRA NO PACOTE
// ------------------------------------------------------------------
// pastas de dados da igreja: a pasta e recriada vazia, o conteudo fica
$PASTAS_VAZIAS = array(
    'img/membros', 'img/users', 'img/qrcodes', 'img/congregacoes', 'img/capa', '.sessoes',
    'escola/backups', 'escola/img',
);
// pastas que somem por inteiro
$PASTAS_FORA = array(
    '_dx7f3a', '_diag', '_tema_fix', '.git', 'commom/certificados/_backup',
    // Escola Dominical: sobras que nao sao do produto
    'escola/_instalador_backups', 'escola/_arquivo_morto', 'escola/backups_master',
    'escola/backups_placeholder', 'escola/_diag',
);
// arquivos que somem (padroes)
$ARQ_FORA = array(
    '/^conf\.php$/', '/\.bak/', '/\.tar\.gz$/', '/^diag_.*\.txt$/', '/^rel-.*\.txt$/',
    '/^certificados_ieadescpi\.py$/', '/^_zap_chave\.php$/', '/^_zap_ebd\.php$/',
    '/^\.htaccess\.bak/', '/^instalado\.php$/',
    // copias que o proprio sistema guarda antes de uma alteracao: nao sao do produto
    '/\.antes-/', '/\.old$/', '/~$/',
    // Escola Dominical: o sinal de ativacao e as chaves sao de cada igreja
    '/^_ativo\.php$/', '/^_ponte_auditoria_chave\.php$/', '/^_zap_ebd_chave\.php$/',
);

function fora_pasta($rel) {
    global $PASTAS_FORA;
    foreach ($PASTAS_FORA as $p) if ($rel === $p || strpos($rel, $p . '/') === 0) return true;
    if (preg_match('#(^|/)_zap/backup-#', $rel)) return true;
    return false;
}
function vazia_pasta($rel) {
    global $PASTAS_VAZIAS;
    foreach ($PASTAS_VAZIAS as $p) if ($rel === $p || strpos($rel, $p . '/') === 0) return true;
    return false;
}
function fora_arquivo($nome) {
    global $ARQ_FORA;
    foreach ($ARQ_FORA as $re) if (preg_match($re, $nome)) return true;
    return false;
}

// ------------------------------------------------------------------
// 2. COPIA
// ------------------------------------------------------------------
if (is_dir($PACOTE)) { exec('rm -rf ' . escapeshellarg($PACOTE)); }
@mkdir($PACOTE, 0755, true);
$copiados = 0; $pulados = 0; $vazias = array();

$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($ORIGEM, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);
foreach ($it as $caminho) {
    $r = substr($caminho->getPathname(), strlen($ORIGEM) + 1);
    if (strpos(realpath($caminho->getPathname()) . '/', $rSaida . '/') === 0) { $pulados++; continue; }
    if (preg_match('/^(ezequias-|_dxpac|_dx7f3a)/', $r)) { $pulados++; continue; }
    if (fora_pasta($r)) { $pulados++; continue; }
    if (vazia_pasta($r)) {
        if ($caminho->isDir()) { @mkdir("$PACOTE/$r", 0755, true); $vazias[] = $r; }
        else { $pulados++; }
        continue;
    }
    if ($caminho->isDir()) { @mkdir("$PACOTE/$r", 0755, true); continue; }
    if (fora_arquivo(basename($r))) { $pulados++; continue; }
    @mkdir(dirname("$PACOTE/$r"), 0755, true);
    copy($caminho->getPathname(), "$PACOTE/$r");
    $copiados++;
}
foreach ($vazias as $v) @file_put_contents("$PACOTE/$v/.manter", "");
diz("arquivos copiados: $copiados | deixados de fora: $pulados");
diz("pastas recriadas vazias: " . implode(', ', $vazias));

// ------------------------------------------------------------------
// 3. IDENTIDADE -> MARCADORES
// ------------------------------------------------------------------
$mapa = require __DIR__ . '/mapa-identidade.php';
// cada troca vale em UTF-8 e tambem em ISO-8859-1, porque o sistema
// antigo tem arquivos nas duas codificacoes
$pares = array();
foreach ($mapa as $de => $para) {
    $pares[$de] = $para;
    $lat = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $de);
    if ($lat !== false && $lat !== $de && !isset($pares[$lat])) $pares[$lat] = $para;
}
$EXT = array('php','html','htm','js','css','json','txt','sql','webmanifest','md');
$tocados = 0; $trocas = 0; $porMarcador = array();

$it2 = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PACOTE, FilesystemIterator::SKIP_DOTS));
foreach ($it2 as $f) {
    if (!$f->isFile()) continue;
    $r = substr($f->getPathname(), strlen($PACOTE) + 1);
    if (strpos($r, 'vendor/') === 0) continue;          // biblioteca de terceiros nao se mexe
    $ext = strtolower(pathinfo($r, PATHINFO_EXTENSION));
    if (!in_array($ext, $EXT, true)) continue;
    $s = file_get_contents($f->getPathname());
    if ($s === false || $s === '') continue;
    $antes = $s; $n = 0;
    // primeiro o caminho absoluto da hospedagem antiga, antes de a sigla virar marcador
    $s = preg_replace('#([\'"])/home/[a-z0-9_]+/public_html/#i',
        "(defined('EZ_RAIZ') ? EZ_RAIZ : \$_SERVER['DOCUMENT_ROOT']) . $1/", $s, -1, $c2);
    if ($c2) { $n += $c2; $porMarcador['(caminho de fonte corrigido)'] = ($porMarcador['(caminho de fonte corrigido)'] ?? 0) + $c2; }
    foreach ($pares as $de => $para) {
        $c = 0; $s = str_replace($de, $para, $s, $c);
        if ($c) { $n += $c; $porMarcador[$para] = ($porMarcador[$para] ?? 0) + $c; }
    }
    if ($s !== $antes) { file_put_contents($f->getPathname(), $s); $tocados++; $trocas += $n; }
}
diz("arquivos com identidade trocada: $tocados | trocas: $trocas");
arsort($porMarcador);
foreach ($porMarcador as $m => $q) diz("   $m: $q");


// ------------------------------------------------------------------
// 4. CHAVES E SEGREDOS: SAEM DO CODIGO, VIRAM CONFIGURACAO
// ------------------------------------------------------------------
@mkdir("$PACOTE/_ezequias", 0755, true);
file_put_contents("$PACOTE/_zap_chave.php", "<?php\n"
  . "// Chave da API de WhatsApp desta igreja.\n"
  . "// Preencha pela tela Configuracoes > Avisos, nao aqui.\n"
  . "return array('url' => '', 'chave' => '', 'instancia' => '@@SLUG@@');\n");
file_put_contents("$PACOTE/_zap_ebd.php", "<?php\n"
  . "// Ligacao com o sistema da EBD, se a igreja usar.\n"
  . "return array('url' => '', 'chave' => '');\n");
diz("chaves de integracao retiradas do codigo (ficam em configuracao)");

require __DIR__ . '/segredos.php';
$lim = ez_limpar_credenciais($PACOTE);
diz("arquivos de conexao reescritos para ler de conf.php: " . (implode(', ', $lim) ?: 'nenhum'));

// ------------------------------------------------------------------
// 5. COMO O SISTEMA GUARDA A SENHA (para o instalador criar o 1o login)
// ------------------------------------------------------------------
$diag = array();
foreach (array('verificaLogin.php','admin/usuarios.php','redefinir-senha.php','RedefinirSenha.php','admin/perfil.php') as $alvo) {
    $f = "$ORIGEM/$alvo";
    if (!is_file($f)) continue;
    foreach (file($f) as $i => $linha) {
        if (preg_match('/senha|password|md5|sha1|hash|crypt/i', $linha)) {
            $l = trim($linha);
            // nunca leva valor literal junto
            $l = preg_replace('/([\'"])([A-Za-z0-9+\/=_.-]{16,})\1/', '$1***$1', $l);
            $diag[] = sprintf('%-24s %4d  %s', $alvo, $i + 1, $l);
        }
    }
}
file_put_contents("$PACOTE/_ezequias/como-a-senha-e-guardada.txt", implode("\n", $diag) . "\n");
diz("modo de guardar senha: " . count($diag) . " linhas anotadas para o instalador");

// ------------------------------------------------------------------
// 6. BANCO: ESTRUTURA VAZIA + CONTEUDO PADRAO
// ------------------------------------------------------------------
require __DIR__ . '/banco.php';
$link = ez_conectar($ORIGEM);
if (!$link) {
    diz("AVISO: nao consegui ler o banco. O pacote vai sem estrutura.sql.");
} else {
    $res = ez_gerar_sql($link, "$PACOTE/banco");
    diz("banco: {$res['estrutura']} tabelas na estrutura | {$res['padrao']} tabelas com conteudo padrao "
      . "({$res['linhas_padrao']} linhas) | {$res['fora']} tabelas de backup deixadas de fora");
}

// ------------------------------------------------------------------
// 7. PECAS DO PRODUTO (instalador, nucleo, atualizador)
// --------------------------------------------------
$pecas = array('instalar.php', '_ezequias/nucleo.php', '_ezequias/atualizador.php', '_ezequias/painel-atualizacao.php');
$fonte = dirname(__DIR__) . '/sistema';
$np = 0;
foreach ($pecas as $pc) {
    if (!is_file("$fonte/$pc")) continue;
    @mkdir(dirname("$PACOTE/$pc"), 0755, true);
    if (copy("$fonte/$pc", "$PACOTE/$pc")) $np++;
}
diz("pecas do produto incluidas: $np de " . count($pecas));

// ------------------------------------------------------------------
// 8. CONFERENCIA: nenhum arquivo pode ter quebrado na troca
// ------------------------------------------------------------------
$quebrados = array(); $conferidos = 0;
$it3 = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($PACOTE, FilesystemIterator::SKIP_DOTS));
foreach ($it3 as $f) {
    if (!$f->isFile() || strtolower($f->getExtension()) !== 'php') continue;
    $r = substr($f->getPathname(), strlen($PACOTE) + 1);
    if (strpos($r, 'vendor/') === 0) continue;
    $conferidos++;
    exec('php -l ' . escapeshellarg($f->getPathname()) . ' 2>&1', $o, $rc);
    if ($rc !== 0) $quebrados[] = $r . ' -> ' . trim(implode(' ', array_slice($o, 0, 2)));
    $o = array();
}
diz("conferencia de sintaxe: $conferidos arquivos conferidos, " . count($quebrados) . " com problema");
foreach (array_slice($quebrados, 0, 20) as $q) diz("   PROBLEMA: $q");
if ($quebrados) diz("   >> o pacote NAO deve ser usado antes de corrigir isso");

$sobrou = ez_procurar_credenciais($PACOTE);
if ($sobrou) {
    diz("PAREI: ainda ha credencial escrita no codigo. O pacote NAO foi fechado.");
    foreach ($sobrou as $arq => $quais) diz("   $arq -> " . implode(', ', array_unique($quais)));
    file_put_contents("$PACOTE/_ezequias/relatorio-da-montagem.txt", implode("\n", $rel) . "\n");
    exit(1);
}
diz("varredura de credenciais: nada escrito no codigo");

$base = 'ezequias-' . $op['versao'];
$pai  = escapeshellarg(dirname($PACOTE));
$arquivo = '';
// zip quando existir; senao tar.gz, que todo servidor tem
exec('command -v zip', $oz, $rz);
if ($rz === 0) {
    $arquivo = "$SAIDA/$base.zip"; @unlink($arquivo);
    exec("cd $pai && zip -rq " . escapeshellarg($arquivo) . ' ' . escapeshellarg($base), $o, $rc);
} else {
    $arquivo = "$SAIDA/$base.tar.gz"; @unlink($arquivo);
    exec("cd $pai && tar czf " . escapeshellarg($arquivo) . ' ' . escapeshellarg($base), $o, $rc);
}
if ($rc === 0 && is_file($arquivo)) {
    diz("pacote fechado: $arquivo (" . round(filesize($arquivo) / 1048576, 1) . " MB)");
} else {
    diz("AVISO: nao consegui fechar o pacote. A pasta $PACOTE esta pronta.");
    $arquivo = '(nenhum)';
}
file_put_contents($relArq, implode("\n", $rel) . "\n\nMontado em " . date('d/m/Y H:i') . "\n");
echo "\n==> Pasta do pacote: $PACOTE\n==> Arquivo para baixar: $arquivo\n";
