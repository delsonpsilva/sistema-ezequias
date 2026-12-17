<?php
/**
 * As licencas dos modulos pagos desta igreja (Escola Dominical, avisos pelo
 * WhatsApp, e os que vierem).
 *
 * Cada modulo so abre com licenca. A igreja digita o serial uma vez; o sistema
 * conversa com a central de licencas, recebe de volta uma licenca assinada e
 * guarda em _ezequias/licenca-<modulo>.txt. Dali em diante confere sozinho, sem
 * precisar de internet: a conta fecha com a chave publica que veio no sistema.
 *
 * Esta instalacao so sabe CONFERIR licenca. Quem assina e a central, com uma
 * chave que fica no servidor de quem entrega o sistema.
 */
require_once __DIR__ . '/nucleo.php';

if (!defined('EZ_LIC_CHAVE'))    define('EZ_LIC_CHAVE', EZ_RAIZ . '/_ezequias/chave-central.pem');
if (!defined('EZ_LIC_CARENCIA')) define('EZ_LIC_CARENCIA', 7);   // dias de tolerancia depois de vencer
if (!defined('EZ_LIC_AVISO'))    define('EZ_LIC_AVISO', 30);     // dias antes do vencimento em que o sistema avisa

/** Os modulos que podem ser licenciados, e a sigla com que o serial comeca. */
if (!function_exists('ez_lic_modulos')) {
function ez_lic_modulos() {
    return array('escola' => 'ESC', 'whatsapp' => 'ZAP');
}
}
if (!function_exists('ez_lic_modulo_do_serial')) {
function ez_lic_modulo_do_serial($serial) {
    $s = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$serial));
    foreach (ez_lic_modulos() as $mod => $sigla) if (strpos($s, $sigla) === 0) return $mod;
    return 'escola';
}
}
if (!function_exists('ez_lic_arquivo')) {
function ez_lic_arquivo($modulo = 'escola') {
    return EZ_RAIZ . '/_ezequias/licenca-' . preg_replace('/[^a-z]/', '', (string)$modulo) . '.txt';
}
}
if (!function_exists('ez_lic_marca')) {
function ez_lic_marca($modulo = 'escola') {
    return EZ_RAIZ . '/_ezequias/licenca-' . preg_replace('/[^a-z]/', '', (string)$modulo) . '-conferida.txt';
}
}
if (!function_exists('ez_lic_recado_arq')) {
function ez_lic_recado_arq($modulo = 'escola') {
    return EZ_RAIZ . '/_ezequias/licenca-' . preg_replace('/[^a-z]/', '', (string)$modulo) . '-recado.txt';
}
}

/* ------------------------------------------------------------------ */
/* Onde este sistema esta rodando                                      */
/* ------------------------------------------------------------------ */

if (!function_exists('ez_lic_host')) {
function ez_lic_host() {
    $h = '';
    if (!empty($_SERVER['HTTP_HOST'])) $h = (string)$_SERVER['HTTP_HOST'];
    elseif (!empty($_SERVER['SERVER_NAME'])) $h = (string)$_SERVER['SERVER_NAME'];
    if ($h === '') $h = (string)ez_dado('host_sistema', '');
    $h = strtolower(trim($h));
    $h = preg_replace('#^https?://#', '', $h);
    $h = explode('/', $h)[0];
    $h = explode(':', $h)[0];
    $h = preg_replace('/^www\./', '', $h);
    return preg_replace('/[^a-z0-9.\-]/', '', $h);
}
}

/* ------------------------------------------------------------------ */
/* Conferencia                                                         */
/* ------------------------------------------------------------------ */

/**
 * Le a licenca guardada e diz em que pe ela esta.
 * Devolve: situacao (sem_licenca | invalida | outro_endereco | vencida | carencia | vence_logo | em_dia),
 *          mais igreja, vence_em, dias e uma frase pronta para a tela.
 */
if (!function_exists('ez_lic_estado')) {
function ez_lic_estado($modulo = 'escola', $forcar = false) {
    static $cache = array();
    if (isset($cache[$modulo]) && !$forcar) return $cache[$modulo];
    $arquivo = ez_lic_arquivo($modulo);

    $recado = trim((string)@file_get_contents(ez_lic_recado_arq($modulo)));
    $vazio = array('situacao' => 'sem_licenca', 'liberada' => false, 'igreja' => '', 'serial' => '',
                   'vence_em' => '', 'dias' => null,
                   'recado' => $recado !== '' ? $recado : 'A Escola Dominical ainda não foi liberada para esta igreja.');

    $bruto = @file_get_contents($arquivo);
    if ($bruto === false || trim($bruto) === '') return $cache[$modulo] = $vazio;

    $g = json_decode(trim($bruto), true);
    if (!is_array($g) || empty($g['corpo']) || empty($g['assinatura'])) {
        return $cache[$modulo] = array('situacao' => 'invalida', 'liberada' => false, 'igreja' => '', 'serial' => '',
                              'vence_em' => '', 'dias' => null,
                              'recado' => 'O arquivo de licença está danificado. Digite o serial de novo.');
    }

    $publica = @file_get_contents(EZ_LIC_CHAVE);
    $chave = $publica ? @openssl_pkey_get_public($publica) : null;
    $confere = $chave
        ? openssl_verify($g['corpo'], base64_decode($g['assinatura']), $chave, OPENSSL_ALGO_SHA256)
        : -1;

    if ($confere !== 1) {
        return $cache[$modulo] = array('situacao' => 'invalida', 'liberada' => false, 'igreja' => '', 'serial' => '',
                              'vence_em' => '', 'dias' => null,
                              'recado' => 'Esta licença não confere. Digite o serial de novo para o sistema buscar uma licença nova.');
    }

    $d = json_decode($g['corpo'], true);
    if (!is_array($d) || ($d['modulo'] ?? '') !== $modulo) return $cache[$modulo] = $vazio;
    $extra = array();
    foreach ($d as $k => $v) if (strpos($k, 'zap_') === 0) $extra[$k] = $v;

    $igreja = (string)($d['igreja'] ?? '');
    $serial = (string)($d['serial'] ?? '');
    $vence  = (string)($d['vence_em'] ?? '');

    if (!empty($d['host']) && $d['host'] !== ez_lic_host()) {
        return $cache[$modulo] = array('situacao' => 'outro_endereco', 'liberada' => false, 'igreja' => $igreja, 'serial' => $serial,
                              'vence_em' => $vence, 'dias' => null,
                              'recado' => 'Esta licença foi emitida para ' . $d['host'] . ', e o sistema está rodando em '
                                        . ez_lic_host() . '. Peça a quem entregou o sistema para liberar o serial para o endereço novo.');
    }

    if ($vence === '') {
        return $cache[$modulo] = array('situacao' => 'em_dia', 'liberada' => true, 'igreja' => $igreja, 'serial' => $serial,
                              'vence_em' => '', 'dias' => null, 'recado' => 'Licença sem data de vencimento.') + $extra;
    }

    $dias = (int)floor((strtotime($vence . ' 23:59:59') - time()) / 86400);

    if ($dias < -EZ_LIC_CARENCIA) {
        return $cache[$modulo] = array('situacao' => 'vencida', 'liberada' => false, 'igreja' => $igreja, 'serial' => $serial,
                              'vence_em' => $vence, 'dias' => $dias,
                              'recado' => 'A licença da Escola Dominical venceu em ' . date('d/m/Y', strtotime($vence))
                                        . '. Nada foi apagado: assim que ela for renovada, tudo volta como estava.') + $extra;
    }
    if ($dias < 0) {
        return $cache[$modulo] = array('situacao' => 'carencia', 'liberada' => true, 'igreja' => $igreja, 'serial' => $serial,
                              'vence_em' => $vence, 'dias' => $dias,
                              'recado' => 'A licença venceu em ' . date('d/m/Y', strtotime($vence)) . '. A Escola continua aberta por mais '
                                        . (EZ_LIC_CARENCIA + $dias) . ' dia(s) para dar tempo de renovar.') + $extra;
    }
    if ($dias <= EZ_LIC_AVISO) {
        return $cache[$modulo] = array('situacao' => 'vence_logo', 'liberada' => true, 'igreja' => $igreja, 'serial' => $serial,
                              'vence_em' => $vence, 'dias' => $dias,
                              'recado' => 'A licença da Escola Dominical vence em ' . date('d/m/Y', strtotime($vence))
                                        . ' (faltam ' . $dias . ' dia(s)).') + $extra;
    }
    return $cache[$modulo] = array('situacao' => 'em_dia', 'liberada' => true, 'igreja' => $igreja, 'serial' => $serial,
                          'vence_em' => $vence, 'dias' => $dias,
                          'recado' => 'Licença em dia até ' . date('d/m/Y', strtotime($vence)) . '.') + $extra;
}
}

if (!function_exists('ez_lic_liberada')) {
function ez_lic_liberada($modulo = 'escola') {
    $e = ez_lic_estado($modulo);
    return !empty($e['liberada']);
}
}

/* ------------------------------------------------------------------ */
/* Conversa com a central                                              */
/* ------------------------------------------------------------------ */

/**
 * Pede a licenca a central, com o serial. Serve tanto para liberar a
 * primeira vez quanto para renovar.
 * @return array(bool $ok, string $recado)
 */
if (!function_exists('ez_lic_buscar')) {
function ez_lic_buscar($serial) {
    $serial = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$serial));
    if (strlen($serial) < 12) return array(false, 'Esse serial está incompleto. Ele tem 12 letras e números, como ESC-AB12-CD34-EF56.');

    $url = defined('EZ_LICENCA_URL') ? EZ_LICENCA_URL : '';
    if ($url === '') return array(false, 'Este sistema não tem o endereço da central de licenças. Atualize o sistema e tente de novo.');

    $corpo = json_encode(array('serial' => $serial, 'host' => ez_lic_host(), 'versao' => ez_versao_instalada_ou(EZ_VERSAO)));
    $resposta = null; $http = 0; $falha = '';

    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, array(
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $corpo,
            CURLOPT_HTTPHEADER => array('Content-Type: application/json'),
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3,
        ));
        $resposta = curl_exec($c);
        $http = (int)curl_getinfo($c, CURLINFO_HTTP_CODE);
        $falha = curl_error($c);
        curl_close($c);
    } else {
        $ctx = stream_context_create(array('http' => array(
            'method' => 'POST', 'header' => "Content-Type: application/json\r\n",
            'content' => $corpo, 'timeout' => 20, 'ignore_errors' => true)));
        $resposta = @file_get_contents($url, false, $ctx);
        foreach ((array)($http_response_header ?? array()) as $h)
            if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) $http = (int)$m[1];
        if ($resposta === false) $falha = 'sem resposta';
    }

    $d = $resposta ? json_decode($resposta, true) : null;

    if (!is_array($d)) {
        return array(false, 'Não consegui falar com a central de licenças agora'
                          . ($falha !== '' ? ' (' . $falha . ')' : ($http ? ' (código ' . $http . ')' : ''))
                          . '. Confira se o servidor tem acesso à internet e tente de novo.');
    }
    if (empty($d['ok'])) {
        return array(false, (string)($d['mensagem'] ?? 'A central recusou este serial.'), (string)($d['erro'] ?? ''));
    }
    if (empty($d['licenca']['corpo']) || empty($d['licenca']['assinatura'])) {
        return array(false, 'A central respondeu, mas a licença veio incompleta. Tente de novo em instantes.');
    }

    $guardar = json_encode(array('corpo' => $d['licenca']['corpo'], 'assinatura' => $d['licenca']['assinatura']),
                           JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $modulo = (string)($d['modulo'] ?? ez_lic_modulo_do_serial($serial));
    if (@file_put_contents(ez_lic_arquivo($modulo), $guardar, LOCK_EX) === false) {
        return array(false, 'A licença veio certa, mas não consegui gravar em _ezequias/. Confira a permissão da pasta.');
    }
    @chmod(ez_lic_arquivo($modulo), 0640);

    $e = ez_lic_estado($modulo, true);
    if (empty($e['liberada'])) return array(false, $e['recado']);

    @file_put_contents(ez_lic_marca($modulo), date('Y-m-d'));
    @unlink(ez_lic_recado_arq($modulo));
    $nome = (string)($d['modulo_nome'] ?? ($modulo === 'whatsapp' ? 'Avisos pelo WhatsApp' : 'Escola Dominical'));
    return array(true, $nome . ' liberado para ' . ($d['igreja'] ?: 'esta igreja')
                     . ($d['vence_em'] ? ', até ' . date('d/m/Y', strtotime($d['vence_em'])) : '') . '.', '', $modulo);
}
}

/** Versao instalada sem depender do atualizador estar carregado. */
if (!function_exists('ez_lic_versao')) {
function ez_lic_versao() {
    $f = EZ_RAIZ . '/_ezequias/versao.txt';
    return is_file($f) ? trim((string)file_get_contents($f)) : EZ_VERSAO;
}
}
if (!function_exists('ez_versao_instalada_ou')) {
function ez_versao_instalada_ou($padrao) {
    $v = ez_lic_versao();
    return $v !== '' ? $v : $padrao;
}
}

/**
 * Conferencia sozinha da licenca.
 *
 * De 30 em 30 dias o sistema pergunta a central se esta tudo certo; quando o
 * vencimento esta perto, pergunta todo dia. Assim, se o pastor renovou la,
 * ninguem na igreja precisa fazer nada, e se ele cancelou, a Escola fecha sem
 * esperar a licenca vencer.
 *
 * Falta de internet nunca fecha a Escola: so fecha quando a central responde
 * dizendo, com todas as letras, que a licenca foi cancelada ou venceu.
 */
if (!function_exists('ez_lic_renovar_sozinho')) {
function ez_lic_renovar_sozinho($modulo = 'escola') {
    $e = ez_lic_estado($modulo);
    if (in_array($e['situacao'], array('sem_licenca', 'invalida', 'outro_endereco'), true)) return false;
    if ($e['serial'] === '') return false;

    $marca = ez_lic_marca($modulo);
    $ultima = trim((string)@file_get_contents($marca));
    $perto = ($e['dias'] !== null && $e['dias'] <= EZ_LIC_AVISO);
    $intervalo = $perto ? 1 : 30;
    if ($ultima !== '' && strtotime($ultima) > strtotime('-' . $intervalo . ' days')) return false;

    @file_put_contents($marca, date('Y-m-d'));

    $r = ez_lic_buscar($e['serial']);
    $ok = $r[0];
    $motivo = isset($r[2]) ? $r[2] : '';

    // a central respondeu que esta licenca nao vale mais: a Escola fecha agora
    if (!$ok && in_array($motivo, array('cancelada', 'vencida', 'desconhecido', 'outro_endereco'), true)) {
        @unlink(ez_lic_arquivo($modulo));
        @file_put_contents(ez_lic_recado_arq($modulo), $r[1]);
        ez_lic_estado($modulo, true);
        return false;
    }
    if ($ok) @unlink(ez_lic_recado_arq($modulo));
    return $ok;
}
}
