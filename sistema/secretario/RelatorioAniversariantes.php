<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(3);
include_once("../bd/ManipulaDados.php"); 
$conn = new ManipulaDados();

$diaAtual = date("d");
$mesAtual = date("m");
$anoAtual = date("Y");

require("../commom/tfpdf.php");

date_default_timezone_set("America/Fortaleza");
$data = date("d/m/Y");

$arrayPeriodo = array('S' => 'Semanal', 'H' => 'Hoje', 'M' => 'Mês');

if (@$_REQUEST['periodo']!=NULL && @$_REQUEST['periodo']!='' && @$_REQUEST['periodo']!='0') {
	$periodo = addslashes(@$_REQUEST['periodo']);
}

if (@$_REQUEST['congregacao']!=NULL && $_REQUEST['congregacao']!=0) {
	$congregacao = addslashes(@$_REQUEST['congregacao']);

	$conn->setTable("tb_congregacao");
	$conn->setFields("*");
	$qrCong = $conn->getDados("WHERE idCongregacao = $congregacao");
	$dadosCong = mysql_fetch_assoc($qrCong);
}

$where = "WHERE mem_status = 1";

if(!empty($congregacao)&&$where){
	$where = $where." AND comp_congregacao = '$congregacao'";
}elseif(!empty($congregacao)){
	$where = "WHERE comp_congregacao = '$congregacao'";
}

if(isset($periodo)&&$where){
	if($periodo == 'S'){
		$where = $where." AND DATE(mem_nascimento + INTERVAL (YEAR(NOW()) - YEAR(mem_nascimento)) YEAR) BETWEEN DATE(NOW() - INTERVAL WEEKDAY(NOW()) DAY) AND DATE(NOW() + INTERVAL 6 - WEEKDAY(NOW()) DAY)";
	}elseif($periodo == 'H'){
		$where = $where." AND DAY(mem_nascimento) = $diaAtual AND MONTH(mem_nascimento) = $mesAtual ";
	}else{
		$where = $where." AND MONTH(mem_nascimento) = $mesAtual";
	}
}

$conn->setTable("tb_membro INNER JOIN tb_complemento ON(comp_idMembro = idMembro) INNER JOIN tb_congregacao ON(comp_congregacao = idCongregacao)");
$conn->setFields("idMembro, mem_nome, mem_nascimento, cong_nome, TIMESTAMPDIFF(YEAR, mem_nascimento, NOW()) AS mem_idade");
$qrUsuarios = $conn->getDados("$where ORDER BY DAY(mem_nascimento) ASC, mem_nome ASC");


class PDF extends tFPDF {
	function Footer(){
		$this->SetY(-6);
		$this->Cell(0,10,'Página '.$this->PageNo(),0,0,'R');
	}
}

$pdf = new PDF('P', 'cm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetTitle('Relatório de Membros' , true);

$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
$pdf->AddFont('Jokerman','','AGENCYB.TTF',true);
$pdf->AddFont('ArialN','','ARLRDBD.TTF',true);

include("../commom/HeaderRelatorios.php");

$pdf->SetFont('Jokerman', '', 20);
$pdf->Cell(20, 1, 'ANIVERSARIANTES', 0, 1, 'C');

$pdf->SetFont('DejaVu', '', 12);
if ($_REQUEST['congregacao']!=NULL && $_REQUEST['congregacao']!=0){
	$pdf->Cell(20, 1, 'Congregação: '. $dadosCong['cong_nome'], 0, 0, 'L');
}else{
	$pdf->Cell(20, 1, 'Congregação: Todas', 0, 0, 'L');
}
$pdf->Ln(0.5);
if(!empty($periodo) && isset($periodo)){
	$pdf->Cell(20, 1, 'Período: '. $arrayPeriodo[$periodo] , 0, 0, 'L');
	$pdf->Ln(0.5);
}

$pdf->Cell(20, 1, 'Data atual: '. $data, 0, 0, 'L');
$pdf->Ln(0.5);

$pdf->Ln(1);

$cont = 1;

$pdf->SetFont('ArialN', '', 10);
$pdf->Cell(0.7,0.7, '#', 1,0,'C');
$pdf->Cell(1.5,0.7, 'Código', 1,0,'C');
$pdf->Cell(8.6,0.7, 'Nome', 1,0,'C');
$pdf->Cell(3,0.7, 'Data de Nasc.', 1,0,'C');
$pdf->Cell(1.3,0.7, 'Idade', 1,0,'C');
$pdf->Cell(4,0.7, 'Congregação', 1,1,'C');

$pdf->SetFont('ArialN', '', 8);
while($dadosMembro = mysql_fetch_assoc($qrUsuarios)){
	$pdf->Cell(0.7,0.5,$cont,1,0,'C');
	$pdf->Cell(1.5,0.5,str_pad($dadosMembro['idMembro'],4,0,STR_PAD_LEFT),1,0,'C');
	$pdf->Cell(8.6,0.5,'    '.$dadosMembro['mem_nome'],1,0,'L');
	$pdf->Cell(3,0.5,date('d/m/Y', strtotime($dadosMembro['mem_nascimento'])),1,0,'C');
	$pdf->Cell(1.3,0.5,'    '.$dadosMembro['mem_idade'],1,0,'C');
	$pdf->Cell(4,0.5,'    '.$dadosMembro['cong_nome'],1,1,'C');
	$cont++;
}

$pdf->Output();
?>