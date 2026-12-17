<?php
/**
 * Porta do WhatsApp desta central.
 *
 * O sistema de cada igreja fala com esta porta, nunca direto com a API de
 * WhatsApp. Aqui a chave da igreja e conferida, a licenca e verificada e a
 * chamada e repassada para a API com a chave verdadeira — que nunca sai deste
 * servidor. Cada igreja so consegue mexer na instancia dela.
 */
require_once __DIR__ . '/_nucleo.php';
lic_preparar();

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');

function zp_sai($cod, $dados) {
    http_response_code($cod);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------------- chave da igreja ---------------- */
$chave = '';
foreach (array('HTTP_APIKEY', 'HTTP_X_APIKEY', 'HTTP_AUTHORIZATION') as $k) {
    if (!empty($_SERVER[$k])) { $chave = trim(preg_replace('/^Bearer\s+/i', '', (string)$_SERVER[$k])); break; }
}
if ($chave === '' && function_exists('getallheaders')) {
    foreach (getallheaders() as $n => $v) if (strtolower($n) === 'apikey') { $chave = trim((string)$v); break; }
}
if ($chave === '') zp_sai(401, array('ok' => false, 'message' => 'Sem a chave desta igreja.'));

/* ---------------- acha a licenca pela chave ---------------- */
$achada = null;
foreach (lic_tudo() as $l) {
    if (lic_serial_modulo($l['serial']) !== 'whatsapp') continue;
    if (hash_equals(lic_chave_igreja($l['serial']), $chave)) { $achada = $l; break; }
}
if (!$achada) { usleep(400000); zp_sai(403, array('ok' => false, 'message' => 'Chave não reconhecida.')); }

if (!empty($achada['cancelada']))
    zp_sai(403, array('ok' => false, 'message' => 'O serviço de WhatsApp desta igreja foi cancelado.'));
if (!empty($achada['vence_em']) && $achada['vence_em'] < date('Y-m-d'))
    zp_sai(403, array('ok' => false, 'message' => 'O serviço de WhatsApp desta igreja venceu em ' . date('d/m/Y', strtotime($achada['vence_em'])) . '.'));

/* ---------------- a API de verdade ---------------- */
$cfg = lic_config();
$apiUrl = rtrim((string)($cfg['zap_api_url'] ?? ''), '/');
$apiChave = (string)($cfg['zap_api_chave'] ?? '');
if ($apiUrl === '' || $apiChave === '')
    zp_sai(503, array('ok' => false, 'message' => 'A central ainda não tem a API de WhatsApp configurada.'));

$instancia = lic_instancia($achada);

/* ---------------- o que a igreja pode pedir ---------------- */
$caminho = (string)($_GET['caminho'] ?? '');
if ($caminho === '' && !empty($_SERVER['PATH_INFO'])) $caminho = (string)$_SERVER['PATH_INFO'];
$caminho = '/' . ltrim($caminho, '/');
$metodo = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$corpo = file_get_contents('php://input');
$json = $corpo !== '' ? json_decode($corpo, true) : null;

$permitido = array(
    'GET'    => array('#^/instance/connectionState/#', '#^/instance/connect/#', '#^/group/fetchAllGroups/#'),
    'POST'   => array('#^/instance/create$#', '#^/message/sendText/#'),
    'DELETE' => array('#^/instance/logout/#'),
);
$pode = false;
foreach ($permitido[$metodo] ?? array() as $re) if (preg_match($re, $caminho)) { $pode = true; break; }
if (!$pode) zp_sai(403, array('ok' => false, 'message' => 'Esta chamada não é permitida pela porta.'));

/* a instancia e sempre a desta igreja, venha o que vier no pedido */
$caminho = preg_replace('#(/instance/connectionState/|/instance/connect/|/instance/logout/|/group/fetchAllGroups/|/message/sendText/)[^/?]*#',
                        '$1' . rawurlencode($instancia), $caminho, 1);
if ($caminho === '/instance/create') {
    if (!is_array($json)) $json = array();
    $json['instanceName'] = $instancia;
    $json['integration'] = 'WHATSAPP-BAILEYS';
    $json['qrcode'] = false;
    $corpo = json_encode($json, JSON_UNESCAPED_UNICODE);
}

/* ---------------- repassa ---------------- */
$alvo = $apiUrl . $caminho;
$cab = array('apikey: ' . $apiChave, 'Content-Type: application/json', 'Accept: application/json');
$resposta = false; $http = 0; $falha = '';

if (function_exists('curl_init')) {
    $ch = curl_init($alvo);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $metodo,
        CURLOPT_HTTPHEADER => $cab, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 8,
    ));
    if ($metodo === 'POST') curl_setopt($ch, CURLOPT_POSTFIELDS, (string)$corpo);
    $resposta = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($resposta === false) $falha = curl_error($ch);
    curl_close($ch);
} else {
    $ctx = stream_context_create(array('http' => array(
        'method' => $metodo, 'header' => implode("\r\n", $cab),
        'content' => (string)$corpo, 'timeout' => 30, 'ignore_errors' => true)));
    $resposta = @file_get_contents($alvo, false, $ctx);
    foreach ((array)($http_response_header ?? array()) as $h)
        if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) $http = (int)$m[1];
    if ($resposta === false) $falha = 'sem resposta';
}

/* anota o uso, para o painel mostrar quem esta ativo */
$achada['zap_ultimo_uso'] = date('Y-m-d H:i:s');
lic_salvar($achada);

if ($resposta === false)
    zp_sai(502, array('ok' => false, 'message' => 'A API de WhatsApp não respondeu' . ($falha ? ' (' . $falha . ')' : '') . '.'));

http_response_code($http ?: 200);
echo $resposta;
