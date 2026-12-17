<?php
/**
 * Porta de entrada das instalacoes.
 *
 * O sistema de cada igreja chama aqui uma vez, com o serial que o pastor
 * entregou e o endereco onde o sistema esta rodando. Se estiver tudo certo,
 * devolve a licenca assinada, que a instalacao guarda e passa a conferir
 * sozinha. Depois disso ela nao precisa mais da internet para funcionar.
 */
require_once __DIR__ . '/_nucleo.php';
lic_preparar();

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Access-Control-Allow-Origin: *');

function api_sai($cod, array $dados) {
    http_response_code($cod);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    api_sai(405, array('ok' => false, 'erro' => 'metodo'));
}

$entrada = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($entrada)) $entrada = $_POST;

$serial = lic_normalizar_serial($entrada['serial'] ?? '');
$host   = lic_host($entrada['host'] ?? '');
$versao = substr(preg_replace('/[^0-9.]/', '', (string)($entrada['versao'] ?? '')), 0, 12);

if (strlen($serial) < 16) api_sai(400, array('ok' => false, 'erro' => 'serial', 'mensagem' => 'Esse serial não está completo. Confira as 12 letras e números.'));
if ($host === '')         api_sai(400, array('ok' => false, 'erro' => 'host', 'mensagem' => 'Não consegui identificar o endereço do sistema.'));

$l = lic_achar($serial);
if (!$l) {
    usleep(500000);   // atrasa quem fica tentando serial no chute
    api_sai(404, array('ok' => false, 'erro' => 'desconhecido', 'mensagem' => 'Serial não encontrado. Confira as letras e números, ou fale com quem entregou o sistema.'));
}

if (!empty($l['cancelada'])) {
    api_sai(403, array('ok' => false, 'erro' => 'cancelada', 'mensagem' => 'Esta licença foi cancelada. Fale com quem entregou o sistema.'));
}

$hoje = date('Y-m-d');
if (!empty($l['vence_em']) && $l['vence_em'] < $hoje) {
    api_sai(403, array('ok' => false, 'erro' => 'vencida', 'mensagem' => 'Esta licença venceu em ' . date('d/m/Y', strtotime($l['vence_em'])) . '. Fale com quem entregou o sistema para renovar.'));
}

/* primeiro uso: o serial se amarra a este endereco */
if (empty($l['host'])) {
    $l['host'] = $host;
    $l['ativada_em'] = date('Y-m-d H:i:s');
} elseif ($l['host'] !== $host) {
    api_sai(409, array(
        'ok' => false, 'erro' => 'outro_endereco',
        'mensagem' => 'Este serial já está em uso em ' . $l['host'] . '. Se a igreja mudou de endereço, peça a liberação do serial a quem entregou o sistema.',
    ));
}

$l['ultimo_contato'] = date('Y-m-d H:i:s');
$l['versao_sistema'] = $versao;
$l['vezes'] = (int)($l['vezes'] ?? 0) + 1;
lic_salvar($l);

$modulo = lic_serial_modulo($l['serial']);
$dados = array(
    'modulo'     => $modulo,
    'serial'     => $l['serial'],
    'host'       => $l['host'],
    'igreja'     => (string)($l['igreja'] ?? ''),
    'vence_em'   => (string)($l['vence_em'] ?? ''),
    'emitida_em' => date('Y-m-d H:i:s'),
);

/* Avisos pelo WhatsApp: a igreja recebe o endereco da porta desta central e uma
   chave so dela. A chave da API verdadeira nunca sai daqui. */
if ($modulo === 'whatsapp') {
    $dados['zap_url'] = lic_porta_zap();
    $dados['zap_chave'] = lic_chave_igreja($l['serial']);
    $dados['zap_instancia'] = lic_instancia($l);
}

$licenca = lic_assinar($dados);

if (!$licenca) api_sai(500, array('ok' => false, 'erro' => 'assinatura', 'mensagem' => 'Não consegui emitir a licença agora. Tente de novo em instantes.'));

api_sai(200, array(
    'ok' => true,
    'licenca' => $licenca,
    'modulo' => $modulo,
    'modulo_nome' => lic_modulo_nome($modulo),
    'igreja' => (string)($l['igreja'] ?? ''),
    'vence_em' => (string)($l['vence_em'] ?? ''),
));
