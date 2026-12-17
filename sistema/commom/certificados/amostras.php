<?php
/** Folha de amostras: todos os modelos com dados de exemplo. */
require __DIR__ . '/cert_inicio.php';

$tipo = cert_get('tipo', 'apresentacao');
if ($tipo !== 'batismo') $tipo = 'apresentacao';

$pdf = new CertPDF('L', 'cm', 'A4');
$pdf->SetAutoPageBreak(false);
$pdf->SetTitle('Amostras dos modelos', true);

$exemplo = ($tipo === 'apresentacao')
    ? array('nome'=>'Maria de Exemplo','sexo'=>'2','nascimento'=>date('Y-m-d', strtotime('-8 months')),
            'pai'=>'José de Exemplo','mae'=>'Ana de Exemplo','congregacao'=>'Congregação Exemplo','cong_id'=>3,
            'data_evento'=>date('Y-m-d'),'registro'=>cert_texto_registro($CERT_CFG,1,1,1),
            'qrurl'=>!empty($CERT_CFG['qr_ativo']) ? $CERT_CFG['url_validacao'].'exemplo0000000000' : '')
    : array('nome'=>'José Carlos de Sousa Lima','sexo'=>'1','congregacao'=>'Templo Sede','cong_id'=>1,
            'data_evento'=>date('Y-m-d'),'registro'=>cert_texto_registro($CERT_CFG,1,1,1),
            'qrurl'=>!empty($CERT_CFG['qr_ativo']) ? $CERT_CFG['url_validacao'].'exemplo0000000000' : '');

foreach (cert_modelos_disponiveis($tipo) as $id => $m) {
    cert_desenha($pdf, $id, cert_monta($tipo, $exemplo, $CERT_CFG));
}
$pdf->Output('Amostras dos modelos.pdf', 'I');
