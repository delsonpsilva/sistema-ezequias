<?php
/** Segunda via de um certificado já emitido (mantém livro, folha, número e código). */
require __DIR__ . '/cert_inicio.php';

$id = (int)cert_get('id');
$c  = $id ? cert_por_id($id) : null;
if (!$c) { header('Location: certificados-emitidos'); exit; }

$congs = cert_congregacoes();
$cong  = (int)$c['cert_cong'];
$r = array(
    'nome'        => $c['cert_nome'],
    'sexo'        => $c['cert_sexo'],
    'pai'         => $c['cert_pai'],
    'mae'         => $c['cert_mae'],
    'nascimento'  => $c['cert_nascimento'],
    'cong_id'     => $cong,
    'congregacao' => isset($congs[$cong]) ? $congs[$cong] : '',
    'data_evento' => $c['cert_data'],
    'ministrante' => $c['cert_ministrante'],
    'registro'    => cert_texto_registro($CERT_CFG, $c['cert_livro'], $c['cert_folha'], $c['cert_numero']),
    'qrurl'       => !empty($CERT_CFG['qr_ativo']) ? $CERT_CFG['url_validacao'] . $c['cert_hash'] : '',
);
$modelo = cert_get('modelo', $c['cert_modelo']);
$ms = cert_modelos_disponiveis($c['cert_tipo']);
if (!isset($ms[$modelo])) $modelo = 'dourado';

$pdf = new CertPDF('L', 'cm', 'A4');
$pdf->SetAutoPageBreak(false);
$pdf->SetTitle('Certificado (2ª via)', true);
cert_desenha($pdf, $modelo, cert_monta($c['cert_tipo'], $r, $CERT_CFG));
$pdf->Output('Certificado - 2a via.pdf', 'I');
