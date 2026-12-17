<?php require_once __DIR__.'/../_guarda.php'; ?><?php
header("Content-type: text/html; charset=utf-8");

require("../commom/tfpdf.php");
require('../bd/ManipulaDados.php');

$idSaidaProduto = addslashes(@$_REQUEST["id"]);

$conn = new ManipulaDados();

$conn->setTable("tb_saida_produto INNER JOIN tb_congregacao ON(sai_idCongregacao = idCongregacao)");
$conn->setFields("*");
$qrSaida = $conn->getDados("WHERE idSaidaProduto = $idSaidaProduto");
$dadosSaida = mysql_fetch_assoc($qrSaida);

$idSaida = $dadosSaida['idSaidaProduto'];
$cont=1;

$conn->setTable("tb_item_saida INNER JOIN tb_produto ON(sai_idProduto = idProduto)");
$conn->setFields("*");
$qrItens = $conn->getDados("WHERE sai_idSaidaProduto = $idSaida ORDER BY prod_nome");

$arrayProdutos = array();
$conn->setTable("tb_produto");
$conn->setFields("*");
$qrProdutos = $conn->getDados("");
while ($produto = mysql_fetch_assoc($qrProdutos)) {
	$arrayProdutos += [$produto['idProduto'] => $produto['prod_nome']];
}

class PDF extends tFPDF {
	function Footer(){
		$this->SetY(-6);
	}
}

$pdf = new PDF('P', 'cm', 'A4');
$pdf->AddPage();
$pdf->SetAutoPageBreak(false);

$pdf->AddFont('Cambria','','Cambria.ttf',true);
$pdf->AddFont('Cambria','N','cambria_b.ttf',true);
$pdf->AddFont('Calibri','','calibri.ttf',true);
$pdf->AddFont('Calibri','N','calibrib.ttf',true);
$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
//$pdf->AddFont('Bookman','','bookman.TTF',true);

$pdf->SetTitle('Registro de Saída de Produtos', true);

include("../commom/HeaderRelatorios.php");

$pdf->SetFillColor(0,0,0);


$pdf->SetFont('Calibri', 'N', 20);
$pdf->Cell(19.5, 1, 'LISTA DE PRODUTOS', 0, 1, 'C');

$pdf->Ln(0.5);

$pdf->SetFont('Cambria', 'N', 13);
$pdf->Cell(2.5,1, '',0,0,'C');
$pdf->Cell(5,1, 'CONGREGAÇÃO ',1,0,'C');
$pdf->SetFont('Cambria', '', 13);
$pdf->Cell(10,1, '          '.$dadosSaida['cong_nome'],1,1,'L');
$pdf->SetFont('Cambria', 'N', 13);
$pdf->Cell(2.5,1, '',0,0,'C');
$pdf->Cell(5,1, 'RESPONSÁVEL ',1,0,'C');
$pdf->SetFont('Cambria', '', 13);
$pdf->Cell(10,1, '          '.$dadosSaida['sai_responsavel'],1,1,'L');

$pdf->Ln(1);

$pdf->SetTextColor(255,255,255);
$pdf->SetFont('Cambria', 'N', 13);
$pdf->Cell(2.5,1, '',0,0,'C');
$pdf->Cell(11,1, 'PRODUTO',1,0,'C', true);
$pdf->Cell(4,1, 'QUANTIDADE ',1,1,'C', true);

$pdf->SetFont('Cambria', '', 11);
$pdf->SetTextColor(0,0,0);
while($itens = mysql_fetch_assoc($qrItens)){
	$pdf->Cell(2.5,0.65, '',0,0,'C');
	$pdf->Cell(1,0.65,utf8_decode($cont),1,0,'C');
	$pdf->Cell(10,0.65, '     '.$itens['prod_nome'],1,0,'L');
	$pdf->Cell(4,0.65, str_pad($itens['sai_quantidade'],2,'0',STR_PAD_LEFT),1,1,'C');
	$cont++;
}

$pdf->SetFont('Calibri', '', 12);

$pdf->Ln();
$pdf->Cell(2.5,0.65, '',0,0,'C');
$pdf->Cell(15, 0.5, 'Data:  '.date('d/m/Y', strtotime($dadosSaida['sai_data'])), 0, 1, 'L');

$valY = $pdf->GetY();

if($valY <= 24.5){
	$pdf->SetY(-5.2);
}else{
	$pdf->AddPage();
	$pdf->SetY(-7);
}
$pdf->Ln(1);
$pdf->Cell(2.5,0.25, '',0,0,'C');
$pdf->Cell(7.5, 0.25, '__________________________________', 0, 0, 'C');
$pdf->Cell(0.5,0.25, '',0,0,'C');
$pdf->Cell(7.5, 0.25, '__________________________________', 0, 0, 'C');

$pdf->Ln(0.5);
$pdf->Cell(2.5,0.25, '',0,0,'C');
$pdf->Cell(7.5, 0.5, 'Assinatura do Responsável ', 0, 0, 'C');
$pdf->Cell(0.5,0.25, '',0,0,'C');
$pdf->Cell(7.5, 0.5, 'Assinatura Secretário ', 0, 0, 'C');

$pdf->Output();
?>