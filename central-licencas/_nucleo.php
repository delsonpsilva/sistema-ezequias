<?php
/**
 * Central de Licencas do Sistema Ezequias
 * ---------------------------------------
 * Aqui o pastor cadastra cada igreja que recebeu o modulo Escola Dominical,
 * gera o serial que ela vai digitar, acompanha quem esta usando, renova e
 * cancela. A chave privada que assina as licencas nasce aqui, neste servidor,
 * e nunca sai daqui.
 */

if (!defined('LIC_OK')) define('LIC_OK', 1);

/** Os modulos que esta central libera. A sigla vira o comeco do serial. */
function lic_modulos() {
    return array(
        'escola'   => array('nome' => 'Escola Dominical', 'sigla' => 'ESC'),
        'whatsapp' => array('nome' => 'Avisos pelo WhatsApp', 'sigla' => 'ZAP'),
    );
}
function lic_modulo_nome($chave) { $m = lic_modulos(); return isset($m[$chave]) ? $m[$chave]['nome'] : $chave; }
function lic_modulo_sigla($chave) { $m = lic_modulos(); return isset($m[$chave]) ? $m[$chave]['sigla'] : 'LIC'; }
function lic_modulo_da_sigla($sigla) {
    foreach (lic_modulos() as $k => $m) if ($m['sigla'] === strtoupper($sigla)) return $k;
    return '';
}

define('LIC_DADOS', __DIR__ . '/dados');
define('LIC_ARQUIVO', LIC_DADOS . '/licencas.json');
define('LIC_CHAVE_PRIVADA', LIC_DADOS . '/chave-privada.pem');
define('LIC_CHAVE_PUBLICA', LIC_DADOS . '/chave-publica.pem');
define('LIC_SENHA', LIC_DADOS . '/senha.php');

/* ------------------------------------------------------------------ */
/* Pasta de dados e chaves                                             */
/* ------------------------------------------------------------------ */

function lic_preparar() {
    if (!is_dir(LIC_DADOS)) {
        @mkdir(LIC_DADOS, 0770, true);
        @file_put_contents(LIC_DADOS . '/.htaccess', "Require all denied\n");
        @file_put_contents(LIC_DADOS . '/index.html', '');
    }
    if (!is_file(LIC_ARQUIVO)) lic_gravar_tudo(array());
    lic_chaves();
}

/** Cria o par de chaves na primeira vez. Devolve a chave publica. */
function lic_chaves() {
    if (is_file(LIC_CHAVE_PRIVADA) && is_file(LIC_CHAVE_PUBLICA)) {
        return trim((string)file_get_contents(LIC_CHAVE_PUBLICA));
    }
    $par = openssl_pkey_new(array(
        'private_key_bits' => 2048,
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
    ));
    if (!$par) return '';
    openssl_pkey_export($par, $privada);
    $detalhes = openssl_pkey_get_details($par);
    $publica = $detalhes['key'];
    @file_put_contents(LIC_CHAVE_PRIVADA, $privada);
    @chmod(LIC_CHAVE_PRIVADA, 0600);
    @file_put_contents(LIC_CHAVE_PUBLICA, $publica);
    @chmod(LIC_CHAVE_PUBLICA, 0644);
    return trim($publica);
}

/* ------------------------------------------------------------------ */
/* Leitura e gravacao                                                  */
/* ------------------------------------------------------------------ */

function lic_tudo() {
    if (!is_file(LIC_ARQUIVO)) return array();
    $d = json_decode((string)file_get_contents(LIC_ARQUIVO), true);
    return is_array($d) ? $d : array();
}

function lic_gravar_tudo(array $lista) {
    $tmp = LIC_ARQUIVO . '.tmp';
    @file_put_contents($tmp, json_encode($lista, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    @rename($tmp, LIC_ARQUIVO);
    @chmod(LIC_ARQUIVO, 0640);
}

function lic_achar($serial) {
    $serial = lic_normalizar_serial($serial);
    foreach (lic_tudo() as $l) if ($l['serial'] === $serial) return $l;
    return null;
}

function lic_salvar(array $licenca) {
    $lista = lic_tudo();
    $achou = false;
    foreach ($lista as $i => $l) {
        if ($l['serial'] === $licenca['serial']) { $lista[$i] = $licenca; $achou = true; break; }
    }
    if (!$achou) $lista[] = $licenca;
    lic_gravar_tudo($lista);
}

/* ------------------------------------------------------------------ */
/* Serial                                                              */
/* ------------------------------------------------------------------ */

/** Letras e numeros sem os que se confundem na hora de ditar: I, O, 0, 1. */
function lic_gerar_serial($modulo = 'escola') {
    $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $sigla = lic_modulo_sigla($modulo);
    do {
        $blocos = array();
        for ($b = 0; $b < 3; $b++) {
            $s = '';
            for ($i = 0; $i < 4; $i++) $s .= $abc[random_int(0, strlen($abc) - 1)];
            $blocos[] = $s;
        }
        $serial = $sigla . '-' . implode('-', $blocos);
    } while (lic_achar($serial) !== null);
    return $serial;
}

/**
 * Deixa o serial no formato de comparacao, venha ele digitado como vier.
 * Guarda a sigla do comeco, que e quem diz de que modulo e a licenca.
 */
function lic_normalizar_serial($s) {
    $s = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$s));
    $sigla = 'ESC';
    foreach (lic_modulos() as $m) {
        if (strpos($s, $m['sigla']) === 0) { $sigla = $m['sigla']; $s = substr($s, strlen($m['sigla'])); break; }
    }
    $s = substr($s, 0, 12);
    return $sigla . '-' . trim(implode('-', str_split($s, 4)), '-');
}

/** De que modulo e este serial. */
function lic_serial_modulo($serial) {
    $sigla = strtoupper(substr((string)$serial, 0, 3));
    $m = lic_modulo_da_sigla($sigla);
    return $m !== '' ? $m : 'escola';
}

/** Endereco da porta de WhatsApp desta central, montado a partir de onde ela esta. */
function lic_porta_zap() {
    $cfg = lic_config();
    if (!empty($cfg['porta_zap'])) return $cfg['porta_zap'];
    $esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    $base = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
    return $esquema . '://' . $host . $base . '/zap';
}

/** Nome da instancia desta igreja na API de WhatsApp. */
function lic_instancia(array $l) {
    if (!empty($l['instancia'])) return $l['instancia'];
    return 'igr-' . substr(hash('sha256', $l['serial']), 0, 12);
}

/* ------------------------------------------------------------------ */
/* Configuracao da central (API de WhatsApp, etc.)                     */
/* ------------------------------------------------------------------ */
function lic_config() {
    $f = LIC_DADOS . '/config.json';
    if (!is_file($f)) return array();
    $d = json_decode((string)file_get_contents($f), true);
    return is_array($d) ? $d : array();
}
function lic_config_gravar(array $c) {
    $f = LIC_DADOS . '/config.json';
    @file_put_contents($f, json_encode($c, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    @chmod($f, 0600);
}

/** Chave que a igreja usa para falar com a porta do WhatsApp desta central. */
function lic_chave_igreja($serial) {
    return 'igr_' . substr(hash('sha256', 'porta-zap|' . $serial), 0, 40);
}

/* ------------------------------------------------------------------ */
/* Dominio                                                             */
/* ------------------------------------------------------------------ */

/** Deixa o endereco no formato que vai ser comparado: so o host, sem www. */
function lic_host($texto) {
    $t = trim(strtolower((string)$texto));
    $t = preg_replace('#^https?://#', '', $t);
    $t = explode('/', $t)[0];
    $t = explode(':', $t)[0];
    $t = preg_replace('/^www\./', '', $t);
    return preg_replace('/[^a-z0-9.\-]/', '', $t);
}

/* ------------------------------------------------------------------ */
/* Assinatura da licenca                                               */
/* ------------------------------------------------------------------ */

/**
 * Monta e assina a licenca que a instalacao vai guardar.
 * O sistema da igreja so sabe conferir; assinar, so aqui.
 */
function lic_assinar(array $dados) {
    $privada = @file_get_contents(LIC_CHAVE_PRIVADA);
    if (!$privada) return null;
    $corpo = json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $assinatura = '';
    $chave = openssl_pkey_get_private($privada);
    if (!$chave || !openssl_sign($corpo, $assinatura, $chave, OPENSSL_ALGO_SHA256)) return null;
    return array('corpo' => $corpo, 'assinatura' => base64_encode($assinatura));
}
