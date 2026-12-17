<?php require_once __DIR__.'/../_guarda.php'; ?><?php
header("Content-type: text/html; charset=utf-8");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(3);
include_once("../bd/ManipulaDados.php"); 

$conn = new ManipulaDados();

$arraySexo = array('1' => 'M', '2' => 'F');

$arrayCongregacoes = array();
$conn->setTable("tb_congregacao");
$conn->setFields("*");
$qrCong = $conn->getDados("ORDER BY idCongregacao ASC");
while ($row = mysql_fetch_assoc($qrCong)) {
  $arrayCongregacoes += [$row['idCongregacao'] => $row['cong_nome']];
}

date_default_timezone_set("America/Fortaleza");
$data = date("d-m-Y H-i-s");

require('../commom/CellFit.php');

date_default_timezone_set("America/Fortaleza");
$data = date("d/m/Y");

$conn->setTable("tb_batismo");
$conn->setFields("*");
$qrCandidatos = $conn->getDados("ORDER BY mem_nome ASC");

class PDF extends tFPDF {
	function Footer(){
		$this->SetY(-6);
  }
}

$pdf = new PDF('P', 'cm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetTitle('LISTA DE CANDIDATOS AO BATISMO' , true);

$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
$pdf->AddFont('Jokerman','','AGENCYB.TTF',true);
$pdf->AddFont('ArialN','','ARLRDBD.TTF',true);
$pdf->AddFont('Cambria','','Cambria.ttf',true);
$pdf->AddFont('Cambria','N','cambria_b.ttf',true);

include("../commom/HeaderRelatorios.php");

$pdf->SetFont('Jokerman', '', 20);
$pdf->Cell(20, 1, 'LISTA DE CANDIDATOS AO BATISMO', 0, 1, 'C');
$pdf->Ln(1);

$cont = 1;

$pdf->SetTextColor(255,255,255);
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell(0.7,0.7, '#', 1,0,'C', true);
$pdf->Cell(12,0.7, 'NOME', 1,0,'C', true);
$pdf->Cell(4.5,0.7, mb_convert_encoding('CONGREGAÇÃO', "ISO-8859-1"), 1,0,'C', true);
$pdf->Cell(2,0.7, 'SEXO', 1,1,'C', true);

$pdf->SetFont('ArialN', '', 8.5);
while($dadosCand = mysql_fetch_assoc($qrCandidatos)){
  $pdf->SetTextColor(0,0,0);
  $pdf->Cell(0.7,0.6,str_pad($cont,2,0,STR_PAD_LEFT),1,0,'C');
  $pdf->Cell(12,0.6,$dadosCand['mem_nome'],1,0,'L');
  $pdf->Cell(4.5,0.6,$arrayCongregacoes[$dadosCand['mem_idCongregacao']],1,0,'C');
  $pdf->Cell(2,0.6,$arraySexo[$dadosCand['mem_sexo']],1,1,'C');
  $cont++;
}


$pdf->Output();
?>