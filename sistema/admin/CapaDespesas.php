<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include_once("../bd/ManipulaDados.php");
require("../commom/tfpdf.php");

$arrayMeses = array('1' => 'Janeiro', '2' => 'Fevereiro' , '3' => 'Março' , '4' => 'Abril' , '5' => 'Maio', '6' =>'Junho' , '7' =>'Julho' , '8' =>'Agosto' , '9' =>'Setembro' , '10' =>'Outubro' , '11' =>'Novembro' , '12' =>'Dezembro');

$conn = new ManipulaDados();

if (@$_REQUEST['congregacao']!=NULL && $_REQUEST['congregacao']!=0) {
	$congregacao = addslashes(@$_REQUEST['congregacao']);

	$conn->setTable("tb_congregacao");
	$conn->setFields("*");
	$qrCong = $conn->getDados("WHERE idCongregacao = $congregacao");
	$dadosCong = mysql_fetch_assoc($qrCong);
}

$where = "WHERE idCongregacao <> 14";

if(!empty($congregacao)&&$where){
	$where = $where." AND idCongregacao = '$congregacao'";
}elseif(!empty($congregacao)){
	$where = "WHERE idCongregacao = '$congregacao'";
}

date_default_timezone_set("America/Fortaleza");
$data = date("d-m-Y H-i-s");

$mes = addslashes(@$_REQUEST['mes']);
$ano = addslashes(@$_REQUEST['ano']);

$conn->setTable("tb_congregacao");
$conn->setFields("*");
$qrCong = $conn->getDados("$where ORDER BY cong_nome ASC");

class PDF extends tFPDF {
	function Footer(){
		//$this->SetY(-6);
		//$this->Cell(0,10,'Página '.$this->PageNo(),0,0,'R');
	}
}

$pdf = new PDF('P', 'cm', 'A4');
$pdf->AliasNbPages();
$pdf->SetAutoPageBreak(false);
$pdf->SetTitle('Capas de Despesas' , true);

$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
$pdf->AddFont('DejaVu','N','DejaVuSans-Bold.ttf',true);
$pdf->AddFont('Jokerman','','AGENCYB.TTF',true);
$pdf->AddFont('ArialN','','calibri.ttf',true);
$pdf->AddFont('Calibri','','calibri.ttf',true);
$pdf->AddFont('CalibriN','','calibrib.ttf',true);

$pdf->Ln(1);

while($dadosCong = mysql_fetch_assoc($qrCong)){
	$pdf->AddPage();

	include("../commom/HeaderRelatorios.php");
  
	$pdf->SetFont('Jokerman', '', 20);

	$pdf->Ln(4);
	$pdf->SetFont('Calibri', '', 24);
	$pdf->Cell(20,1,'CONGREGAÇÃO',0,1,'C');
	$pdf->Ln(1);
	$pdf->SetFont('DejaVu', '', 65);
	$pdf->MultiCell(20,3,mb_strtoupper($dadosCong['cong_nome'], 'UTF-8'),0,'C');
	$pdf->Ln(7);
	$pdf->SetFont('Calibri', '', 26);
	$pdf->Cell(1,1,' ',0,0,'C');
	$pdf->MultiCell(18,1,'Comprovantes das despesas do Mês de '.$arrayMeses[$mes].' de '.$ano,0,'C');
}

$pdf->Output();
?>