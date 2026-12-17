<?php
/**
 * Porta de administracao da central.
 *
 * Serve para o painel Vox criar e consultar licencas sem ninguem precisar
 * abrir a central a parte. Quem chama precisa da chave de administracao,
 * criada na propria central (tela "Porta do painel").
 */
require_once __DIR__ . '/_nucleo.php';
lic_preparar();

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');

function ad_sai($cod, array $dados) {
    http_response_code($cod);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

$cfg = lic_config();
$chaveCerta = (string)($cfg['chave_painel'] ?? '');
if ($chaveCerta === '') ad_sai(503, array('ok' => false, 'erro' => 'A central ainda não liberou a porta do painel.'));

$enviada = '';
foreach (array('HTTP_X_CHAVE', 'HTTP_AUTHORIZATION') as $k) {
    if (!empty($_SERVER[$k])) { $enviada = trim(preg_replace('/^Bearer\s+/i', '', (string)$_SERVER[$k])); break; }
}
if ($enviada === '') $enviada = (string)($_POST['chave_painel'] ?? '');
if (!hash_equals($chaveCerta, $enviada)) { usleep(400000); ad_sai(403, array('ok' => false, 'erro' => 'Chave do painel não confere.')); }

$entrada = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($entrada)) $entrada = $_POST;
$acao = (string)($entrada['acao'] ?? $_GET['acao'] ?? 'listar');

/* ------------------------------------------------------------------ */
if ($acao === 'listar') {
    $saida = array();
    foreach (lic_tudo() as $l) {
        $mod = lic_serial_modulo($l['serial']);
        $saida[] = array(
            'serial' => $l['serial'], 'modulo' => $mod, 'modulo_nome' => lic_modulo_nome($mod),
            'igreja' => (string)($l['igreja'] ?? ''), 'contato' => (string)($l['contato'] ?? ''),
            'host' => (string)($l['host'] ?? ''), 'vence_em' => (string)($l['vence_em'] ?? ''),
            'cancelada' => !empty($l['cancelada']),
            'ultimo_contato' => (string)($l['ultimo_contato'] ?? ''),
            'versao_sistema' => (string)($l['versao_sistema'] ?? ''),
        );
    }
    usort($saida, function ($a, $b) { return strcmp($b['serial'], $a['serial']); });
    ad_sai(200, array('ok' => true, 'licencas' => $saida, 'modulos' => lic_modulos()));
}

/* ------------------------------------------------------------------ */
if ($acao === 'criar') {
    $igreja = trim((string)($entrada['igreja'] ?? ''));
    $contato = trim((string)($entrada['contato'] ?? ''));
    $modulo = (string)($entrada['modulo'] ?? 'escola');
    $meses = max(1, min(120, (int)($entrada['meses'] ?? 12)));
    if ($igreja === '') ad_sai(400, array('ok' => false, 'erro' => 'Diga de que igreja é a licença.'));
    if (!isset(lic_modulos()[$modulo])) ad_sai(400, array('ok' => false, 'erro' => 'Módulo desconhecido.'));

    $nova = array(
        'serial' => lic_gerar_serial($modulo), 'igreja' => $igreja, 'contato' => $contato,
        'host' => '', 'criada_em' => date('Y-m-d H:i:s'),
        'vence_em' => date('Y-m-d', strtotime("+$meses months")),
        'cancelada' => false, 'vezes' => 0,
    );
    lic_salvar($nova);
    ad_sai(200, array('ok' => true, 'serial' => $nova['serial'], 'modulo' => $modulo,
                      'modulo_nome' => lic_modulo_nome($modulo), 'vence_em' => $nova['vence_em']));
}

/* ------------------------------------------------------------------ */
if (in_array($acao, array('renovar', 'cancelar', 'reativar', 'soltar'), true)) {
    $l = lic_achar((string)($entrada['serial'] ?? ''));
    if (!$l) ad_sai(404, array('ok' => false, 'erro' => 'Licença não encontrada.'));
    if ($acao === 'renovar') {
        $meses = max(1, min(120, (int)($entrada['meses'] ?? 12)));
        $base = (!empty($l['vence_em']) && $l['vence_em'] > date('Y-m-d')) ? $l['vence_em'] : date('Y-m-d');
        $l['vence_em'] = date('Y-m-d', strtotime("$base +$meses months"));
        $l['cancelada'] = false;
    } elseif ($acao === 'cancelar') { $l['cancelada'] = true; }
    elseif ($acao === 'reativar')   { $l['cancelada'] = false; }
    elseif ($acao === 'soltar')     { $l['host'] = ''; }
    lic_salvar($l);
    ad_sai(200, array('ok' => true, 'serial' => $l['serial'], 'vence_em' => (string)($l['vence_em'] ?? ''),
                      'cancelada' => !empty($l['cancelada']), 'host' => (string)($l['host'] ?? '')));
}

ad_sai(400, array('ok' => false, 'erro' => 'Ação desconhecida.'));
