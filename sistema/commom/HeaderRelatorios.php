<?php
$y = 2.9;
$x = $pdf->GetX();

$pdf->SetFont('DejaVu', '', 15);
$pdf->Image('../img/commom/logo-relatorio.png', $x+0.8, $y-1.6, 2.2169, 2.8);
$pdf->Ln(0.4);
$pdf->Cell(4.5, 0.7,'', 0,0,'C');
$pdf->Cell(15, 0.7, '@@IGREJA_NOME_MAI@@', 0, 1, 'L');
$pdf->SetFont('DejaVu', '', 13);
$pdf->Cell(4.5, 0.7,'', 0,0,'C');
$pdf->Cell(15, 0.7,'R. MAL. DEODORO, 345', 0,1,'L');
//$pdf->SetFont('DejaVu', '', 15);
$pdf->Cell(4.5, 0.7,'', 0,0,'C');
$pdf->Cell(15, 0.7,'@@CIDADE_UF_MAI@@        CEP:@@CEP@@', 0,1,'L');
$pdf->Cell(4.5, 0.7,'', 0,0,'C');
$pdf->Cell(15, 0.7,'CNPJ: @@CNPJ@@', 0,1,'L');
$pdf->Ln(1.5);
?>