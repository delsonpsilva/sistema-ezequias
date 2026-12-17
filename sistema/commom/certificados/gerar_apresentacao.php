<?php
/** Gera o certificado de apresentação (dedicação). */
require __DIR__ . '/cert_inicio.php';

$r = array(
    'nome'        => cert_post('nome'),
    'sexo'        => cert_post('sexo', '1'),
    'pai'         => cert_post('pai'),
    'mae'         => cert_post('mae'),
    'nascimento'  => cert_data_iso(cert_post('nascimento')),
    'cong_id'     => (int)cert_post('congregacao', 1),
    'data_evento' => cert_data_iso(cert_post('data_evento')) ?: date('Y-m-d'),
    'ministrante' => cert_post('ministrante'),
);
if ($r['nome'] === '') { header('Location: apresentacao-infantil'); exit; }

$congs = cert_congregacoes();
$r['congregacao'] = isset($congs[$r['cong_id']]) ? $congs[$r['cong_id']] : '';

$modelo = cert_post('modelo', $CERT_CFG['modelo_apresentacao']);
$ms = cert_modelos_disponiveis('apresentacao');
if (!isset($ms[$modelo])) $modelo = 'dourado';

// histórico antigo do sistema (mantido)
if (isset($CERT_CONN) && $CERT_CONN) {
    $CERT_CONN->setTable('tb_apresentacao_infantil');
    $CERT_CONN->setFields('apr_nome, apr_nascimento, apr_sexo, apr_pai, apr_mae, apr_cong, apr_idUsuario');
    $CERT_CONN->setDados("'" . cert_esc($r['nome']) . "', " . ($r['nascimento'] ? "'" . cert_esc($r['nascimento']) . "'" : 'NULL')
        . ", '" . cert_esc($r['sexo']) . "', '" . cert_esc($r['pai']) . "', '" . cert_esc($r['mae']) . "', "
        . (int)$r['cong_id'] . ", " . (int)$CERT_USUARIO);
    @$CERT_CONN->insert();
}

$reg = cert_registra('apresentacao', $r, $modelo, $CERT_CFG, $CERT_USUARIO);
$r['registro'] = cert_texto_registro($CERT_CFG, $reg['livro'], $reg['folha'], $reg['numero']);
$r['qrurl']    = !empty($CERT_CFG['qr_ativo']) ? $CERT_CFG['url_validacao'] . $reg['hash'] : '';

$pdf = new CertPDF('L', 'cm', 'A4');
$pdf->SetAutoPageBreak(false);
$pdf->SetTitle('Certificado de Apresentação Infantil', true);
cert_desenha($pdf, $modelo, cert_monta('apresentacao', $r, $CERT_CFG));
$pdf->Output('Certificado de Dedicacao.pdf', 'I');
