<?php
$fpdf->SetFont('Cambria','',9.5);
$fpdf->Cell(6.7, 0.45,'@@IGREJA_NOME_MAI@@', 0,1,'C');
$fpdf->Cell(6.7, 0.45,'R. MAL. DEODORO, 345', 0,1,'C');
$fpdf->Cell(6.7, 0.45,'@@CIDADE_UF_MAI@@        CEP:@@CEP@@', 0,1,'C');
$fpdf->Cell(6.7, 0.4,'CNPJ: @@CNPJ@@ ', 0,1,'C');
$fpdf->Cell(6.7, 0.45,'======================================', 0,1,'C');
?>