<?php require_once __DIR__.'/../_guarda.php'; ?><?php
header("Content-type: text/html; charset=utf-8");

require("../commom/tfpdf.php");
require('../bd/ManipulaDados.php');
require('../bd/utils.php');

$inicio = 0;
$fim = 2;
$batizado = '';
$dataBatismo = '13 de Janeiro de 2024';
$dataEmissao = '13 de Janeiro de 2024';
//$where = "WHERE idMembro = 3275";
$where = "WHERE comp_dataBatismo = '2023-07-01'";

$conn = new ManipulaDados();

$conn->setTable("tb_batismo");
$conn->setFields("*");
$qrTotalMembros = $conn->getDados("ORDER BY mem_nome ASC");
$totalMembros = mysql_num_rows($qrTotalMembros);

class PDF extends tFPDF {
	function Footer(){
		$this->SetY(-6);
	}
}
$fpdf = new PDF('P', 'cm', 'A4');
$fpdf->SetAutoPageBreak(false);

$fpdf->AddFont('Calibri','','calibri.ttf',true);
$fpdf->AddFont('Calibri','N','calibrib.ttf',true);
$fpdf->AddFont('Clarendon','','Clarendon.ttf',true);
$fpdf->AddFont('Bookman','','bookman.TTF',true);

$fpdf->SetTitle('Geração de Certificado de Batismo', true);

$contPaginas = 1;
$totalPaginas = ceil($totalMembros/2);

while($contPaginas <= $totalPaginas){
	$fpdf->AddPage();
	$fpdf->Image('img/bg-batismo-2020.png', 0, 0, $fpdf->GetPageWidth());
	$qrMembro = $conn->getDados("ORDER BY mem_nome ASC LIMIT $inicio,$fim");
	
	for ($i=1; $i <= 2 ; $i++) { 
		while($resultado = mysql_fetch_assoc($qrMembro)){
			if($resultado['mem_sexo']=='2'){
				$batizado = 'batizada';
			}else{
				$batizado = 'batizado';
			}
			$fpdf->Ln(2);
			$fpdf->SetFont('Bookman','',18);
			
			$fpdf->Cell(19, 0.5,"Certificamos que", 0, 0, 'C');
			$fpdf->Ln(1.5);

			if(strlen(mb_strtoupper($resultado['mem_nome']))<35){
			$fpdf->SetFont('Clarendon','',23.5);
			}else{
				$fpdf->SetFont('Clarendon','',20.5);
			}
			$fpdf->Cell(19, 0.5,mb_strtoupper($resultado['mem_nome'], 'UTF-8'), 0, 0, 'C');
			$fpdf->Ln(1.5);

			$fpdf->SetFont('Bookman','',16);
			$fpdf->Cell(1.5, 0.5, '', 0, 0, 'C');
			$fpdf->MultiCell(17,0.7,"Foi ".$batizado." em nome do Pai, do Filho e do Espírito Santo, no dia ".$dataBatismo." na @@IGREJA_NOME_MAI@@", 0, 'C');
			$fpdf->Ln(0.75);
			
			$fpdf->Cell(19, 0.7, '@@CIDADE_UF_MAI@@, '.$dataEmissao, 0, 0, 'C');

			$fpdf->Ln(7);
		}
	}
	$inicio = $inicio + 2;
	$fim = $fim + 2;
	$contPaginas++;

}

$fpdf->Output();
?>