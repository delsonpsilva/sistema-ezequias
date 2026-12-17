<?php
/** Gera os certificados de batismo (um por página). */
require __DIR__ . '/cert_inicio.php';

$data = cert_data_iso(cert_post('dataBatismo', cert_post('data_evento')));
if ($data === '') $data = date('Y-m-d');
$modelo = cert_post('modelo', $CERT_CFG['modelo_batismo']);
$ms = cert_modelos_disponiveis('batismo');
if (!isset($ms[$modelo])) $modelo = 'dourado';
$ministrante = cert_post('ministrante');

$ids = isset($_POST['ids']) && is_array($_POST['ids']) ? array_map('intval', $_POST['ids']) : array();
$where = 'ORDER BY mem_nome ASC';
if ($ids) $where = 'WHERE idBatismo IN (' . implode(',', $ids) . ') ORDER BY mem_nome ASC';

$q = cert_q("SELECT * FROM tb_batismo " . $where);
$congs = cert_congregacoes();

$pdf = new CertPDF('L', 'cm', 'A4');
$pdf->SetAutoPageBreak(false);
$pdf->SetTitle('Certificados de Batismo', true);

$n = 0;
if ($q) {
    while ($c = @mysql_fetch_assoc($q)) {
        $cong = (int)$c['mem_idCongregacao'];
        $r = array(
            'nome'        => $c['mem_nome'],
            'sexo'        => $c['mem_sexo'],
            'cong_id'     => $cong,
            'congregacao' => isset($congs[$cong]) ? $congs[$cong] : '',
            'data_evento' => $data,
            'ministrante' => $ministrante,
        );
        $reg = cert_registra('batismo', $r, $modelo, $CERT_CFG, $CERT_USUARIO);
        $r['registro'] = cert_texto_registro($CERT_CFG, $reg['livro'], $reg['folha'], $reg['numero']);
        $r['qrurl']    = !empty($CERT_CFG['qr_ativo']) ? $CERT_CFG['url_validacao'] . $reg['hash'] : '';
        cert_desenha($pdf, $modelo, cert_monta('batismo', $r, $CERT_CFG));
        $n++;
    }
}
if (!$n) {
    $pdf->carregaFontes();
    $pdf->AddPage();
    $pdf->SetFont('Calibri', '', 16);
    $pdf->SetXY(2, 9);
    $pdf->MultiCell(25, 1, 'Nenhum candidato selecionado. Volte à tela de batismo, marque os nomes e gere novamente.', 0, 'C');
}
$pdf->Output('Certificados de Batismo.pdf', 'I');
