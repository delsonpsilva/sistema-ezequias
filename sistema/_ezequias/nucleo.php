<?php
/**
 * Nucleo do Sistema Ezequias
 * -------------------------------------------------------------
 * Guarda quem e a igreja desta instalacao e sabe trocar os
 * marcadores do codigo pelos dados dela. E usado pelo instalador
 * e pelo atualizador.
 */

define('EZ_VERSAO', '1.7.0');
define('EZ_REPO', 'delsonpsilva/sistema-ezequias');

/* Central de licencas: de onde vem a liberacao dos modulos pagos (Escola Dominical). */
define('EZ_LICENCA_URL', 'https://pastordelsonsilva.com.br/ezequias-licenca/api.php');

if (!defined('EZ_RAIZ')) define('EZ_RAIZ', dirname(__DIR__));

/** dados da igreja desta instalacao (vazio se ainda nao instalou) */
function ez_igreja() {
    static $d = null;
    if ($d !== null) return $d;
    $f = EZ_RAIZ . '/_ezequias/igreja.php';
    $d = is_file($f) ? (array) require $f : array();
    return $d;
}

function ez_dado($chave, $padrao = '') {
    $d = ez_igreja();
    return isset($d[$chave]) && $d[$chave] !== '' ? $d[$chave] : $padrao;
}

/** nome curto para pastas e identificadores: "ad-santa-cruz" */
function ez_slug($txt) {
    $s = @iconv('UTF-8', 'ASCII//TRANSLIT', $txt);
    $s = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $s ?: $txt));
    return trim(preg_replace('/-+/', '-', $s), '-');
}

/** de onde sai o valor de cada marcador do codigo */
function ez_marcadores(array $g) {
    $nome   = trim($g['nome'] ?? '');
    $curto  = trim($g['nome_curto'] ?? '') ?: $nome;
    $sigla  = trim($g['sigla'] ?? '');
    $cidade = trim($g['cidade'] ?? '');
    $uf     = trim($g['uf'] ?? '');
    $cidUf  = $cidade . ($uf ? ' - ' . $uf : '');
    $host   = trim($g['host_sistema'] ?? '');
    $hostE  = trim($g['host_ebd'] ?? '');
    return array(
        '@@IGREJA_NOME_MAI@@'   => mb_strtoupper($nome, 'UTF-8'),
        '@@IGREJA_NOME@@'       => $nome,
        '@@IGREJA_NOME_CURTO@@' => $curto,
        '@@SIGLA@@'             => $sigla,
        '@@SLUG@@'              => ez_slug($sigla ?: $nome),
        '@@CIDADE_UF_MAI@@'     => mb_strtoupper($cidUf, 'UTF-8'),
        '@@CIDADE_UF@@'         => $cidUf,
        '@@CIDADE_MAI@@'        => mb_strtoupper($cidade, 'UTF-8'),
        '@@CIDADE@@'            => $cidade,
        '@@CNPJ@@'              => trim($g['cnpj'] ?? ''),
        '@@ENDERECO@@'          => trim($g['endereco'] ?? ''),
        '@@CEP@@'               => trim($g['cep'] ?? ''),
        '@@URL_SISTEMA@@'       => $host ? 'https://' . $host : '',
        '@@HOST_SISTEMA@@'      => $host,
        '@@URL_EBD@@'           => $hostE ? 'https://' . $hostE : '',
        '@@HOST_EBD@@'          => $hostE,
        '@@EMAIL_SISTEMA@@'     => trim($g['email'] ?? ''),
        '@@PASTA_SESSOES@@'     => $g['pasta_sessoes'] ?? (EZ_RAIZ . '/.sessoes'),
        '@@RECAPTCHA_SITE@@'    => trim($g['recaptcha_site'] ?? ''),
        '@@RECAPTCHA_SECRET@@'  => trim($g['recaptcha_secret'] ?? ''),
    );
}

/** troca os marcadores num texto */
function ez_aplicar($texto, array $g) {
    return strtr($texto, ez_marcadores($g));
}

/**
 * Arquivos que NUNCA podem receber a troca de marcadores: sao as proprias
 * pecas do Ezequias, e o nucleo guarda a tabela de marcadores dentro dele.
 * Trocar ali destruiria a tabela e nenhuma troca funcionaria depois.
 */
function ez_nao_personalizar($rel) {
    return in_array($rel, array(
        '_ezequias/nucleo.php', '_ezequias/atualizador.php',
        '_ezequias/painel-atualizacao.php', '_ezequias/cron-atualizar.php',
        'instalar.php',
    ), true);
}

/** troca os marcadores em todos os arquivos de uma pasta; devolve quantos mudaram */
function ez_aplicar_na_pasta($pasta, array $g, array $pular = array('vendor', '_ezequias/historico')) {
    $exts = array('php','html','htm','js','css','json','txt','sql','webmanifest','md');
    $mapa = ez_marcadores($g);
    // o .htaccess nao tem extensao, mas precisa da troca (caminho das sessoes)
    $hta = $pasta . '/.htaccess';
    if (is_file($hta)) {
        $s = @file_get_contents($hta);
        if ($s !== false && strpos($s, '@@') !== false) @file_put_contents($hta, strtr($s, $mapa));
    }
    $n = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pasta, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($pasta) + 1));
        foreach ($pular as $p) if (strpos($rel, $p . '/') === 0) continue 2;
        if (ez_nao_personalizar($rel)) continue;
        if (!in_array(strtolower($f->getExtension()), $exts, true)) continue;
        $s = @file_get_contents($f->getPathname());
        if ($s === false || strpos($s, '@@') === false) continue;
        $novo = strtr($s, $mapa);
        if ($novo !== $s) { @file_put_contents($f->getPathname(), $novo); $n++; }
    }
    return $n;
}

/** senha no formato que o sistema usa: SHA-512 com o segredo da instalacao, depois bcrypt */
function ez_senha_par($senha_pura, $segredo) {
    $sha = hash('SHA512', $senha_pura . $segredo);
    return array($sha, password_hash($sha, PASSWORD_DEFAULT));
}

/**
 * Faz o PHP esquecer a versao guardada de um arquivo que o sistema acabou de
 * gravar. Sem isso, com o cache de codigo ligado no servidor, a tela continua
 * enxergando o conteudo velho ate o cache vencer sozinho.
 */
function ez_esquecer_cache($arquivo) {
    if (function_exists('opcache_invalidate')) @opcache_invalidate($arquivo, true);
    if (function_exists('clearstatcache')) @clearstatcache(true, $arquivo);
}

function ez_segredo($tam = 48) {
    $abc = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    $s = '';
    for ($i = 0; $i < $tam; $i++) $s .= $abc[random_int(0, strlen($abc) - 1)];
    return $s;
}
