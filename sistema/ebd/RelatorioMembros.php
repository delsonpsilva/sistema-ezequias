<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
/* nivel: guarda da EBD */;
include_once("../bd/ManipulaDados.php"); 
$conn = new ManipulaDados();

require("../commom/tfpdf.php");

date_default_timezone_set("America/Fortaleza");
$data = date("d-m-Y H-i-s");

$arraySexo = array('1' => 'Masculino', '2' => 'Feminino');

$arrayStatus = array();
$conn->setTable("tb_status");
$conn->setFields("*");
$qrStatus = $conn->getDados("");
while ($row = mysql_fetch_assoc($qrStatus)) {
 $arrayStatus += [$row['idStatus'] => $row['status_valor']];
}

if (@$_REQUEST['sexo']!=NULL && @$_REQUEST['sexo']!=0) {
	$sexo = addslashes(@$_REQUEST['sexo']);
}

if (@$_REQUEST['status']!=NULL && @$_REQUEST['status']!='' && @$_REQUEST['status']!='0') {
	$status = addslashes(@$_REQUEST['status']);
}

if (@$_REQUEST['menorIdade']!=NULL) {
	$menorIdade = addslashes(@$_REQUEST['menorIdade']);
}

if (@$_REQUEST['maiorIdade']!=NULL) {
	$maiorIdade = addslashes(@$_REQUEST['maiorIdade']);
}

if (@$_REQUEST['congregacao']!=NULL && $_REQUEST['congregacao']!=0) {
	$congregacao = addslashes(@$_REQUEST['congregacao']);

	$conn->setTable("tb_congregacao");
	$conn->setFields("*");
	$qrCong = $conn->getDados("WHERE idCongregacao = $congregacao");
	$dadosCong = mysql_fetch_assoc($qrCong);
}

$where = "";

if(isset($sexo)&&$where){
	$where = $where." AND mem_sexo = '$sexo'";
}elseif (isset($sexo)){
	$where = "WHERE mem_sexo = '$sexo'";
}

if(isset($status)&&$where){
	$where = $where." AND mem_status = '$status'";
}elseif (isset($status)){
	$where = "WHERE mem_status = '$status'";
}

if(isset($menorIdade) && !isset($maiorIdade)){
	$where = $where." AND TIMESTAMPDIFF(YEAR, mem_nascimento, CURDATE()) <= $menorIdade";
	$txtFaixaEtaria = 'Menor que '.$menorIdade.' anos';
}
if(isset($maiorIdade) && !isset($menorIdade)){
	$where = $where." AND TIMESTAMPDIFF(YEAR, mem_nascimento, CURDATE()) >= $maiorIdade ";
	$txtFaixaEtaria = 'Maior que '.$maiorIdade.' anos';
}
if(isset($maiorIdade) && isset($menorIdade)){
	$where = $where." AND TIMESTAMPDIFF(YEAR, mem_nascimento, CURDATE()) >= $menorIdade AND TIMESTAMPDIFF(YEAR, mem_nascimento, CURDATE()) <= $maiorIdade";
	$txtFaixaEtaria = 'Menor que '.$menorIdade.' anos e maior que '.$maiorIdade.' anos';
}

if(!empty($congregacao)&&$where){
	$where = $where." AND comp_congregacao = '$congregacao'";
}elseif(!empty($congregacao)){
	$where = "WHERE comp_congregacao = '$congregacao'";
}

$conn->setTable("tb_membro INNER JOIN tb_complemento ON(idMembro = comp_idMembro)");
$conn->setFields("*");
$qrUsuarios = $conn->getDados("$where ORDER BY mem_nome ASC");

function Mask($mask, $str){
	$str = str_replace(" ", "", $str);
	for($i=0; $i<strlen($str);$i++){
		$mask[strpos($mask, "#")] = $str[$i];
	}
	return $mask;
}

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
$pdf->Cell(20, 1, 'RELATÓRIO DE MEMBROS', 0, 1, 'C');

$pdf->SetFont('DejaVu', '', 12);
if ($_REQUEST['congregacao']!=NULL && $_REQUEST['congregacao']!=0){
	$pdf->Cell(20, 1, 'Congregação: '. $dadosCong['cong_nome'], 0, 0, 'L');
}else{
	$pdf->Cell(20, 1, 'Congregação: Todas', 0, 0, 'L');
}
$pdf->Ln(0.5);
if(!empty($sexo) && isset($sexo)){
	$pdf->Cell(20, 1, 'Sexo: '. $arraySexo[$sexo] , 0, 0, 'L');
	$pdf->Ln(0.5);
}

if(!empty($status) && isset($status)){
	$pdf->Cell(20, 1, 'Status: '. $arrayStatus[$status] , 0, 0, 'L');
	$pdf->Ln(0.5);
}

if (isset($txtFaixaEtaria)){
	$pdf->Cell(20, 1, 'Faixa Etária: '. $txtFaixaEtaria, 0, 0, 'L');
}else{
	$pdf->Cell(20, 1, 'Faixa Etária: Todas', 0, 0, 'L');
}
$pdf->Ln(1);

$cont = 1;

$pdf->SetFont('ArialN', '', 10);
$pdf->Cell(0.7,0.7, '#', 1,0,'C');
$pdf->Cell(1.5,0.7, 'Código', 1,0,'C');
$pdf->Cell(8,0.7, 'Nome', 1,0,'C');
$pdf->Cell(3,0.7, 'Data de Nasc.', 1,0,'C');
$pdf->Cell(3,0.7, 'CPF', 1,0,'C');
$pdf->Cell(3,0.7, 'Telefone', 1,1,'C');

$pdf->SetFont('ArialN', '', 8);
while($dadosMembro = mysql_fetch_assoc($qrUsuarios)){
	if($dadosMembro['mem_cpf']!='0'){
		$cpfMembro = Mask("###.###.###-##", $dadosMembro['mem_cpf']);
	}else{
		$cpfMembro="Não Cadastrado";
	}
	$telMembro = $dadosMembro['mem_telefone'];
	if($telMembro!='0' AND $telMembro != ''){
		if(strlen($telMembro)==11){
			$telefoneMembro = Mask("(##) # ####-####", $telMembro);
		}elseif(strlen($telMembro)==10){
			$telefoneMembro = Mask("(##) ####-####", $telMembro);
		}elseif(strlen($telMembro)==9){
			$telefoneMembro = Mask("# ####-####", $telMembro);
		}elseif(strlen($telMembro)==8){
			$telefoneMembro = Mask("####-####", $telMembro);
		}elseif(strlen($telMembro)>11){
			$telefoneMembro = $telMembro;
		}else{
			$telefoneMembro ="Não Cadastrado";
		}
	}else{
		$telefoneMembro ="Não Cadastrado";
	}
	$pdf->Cell(0.7,0.5,$cont,1,0,'C');
	$pdf->Cell(1.5,0.5,str_pad($dadosMembro['idMembro'],4,0,STR_PAD_LEFT),1,0,'C');
	$pdf->Cell(8,0.5,'    '.$dadosMembro['mem_nome'],1,0,'L');
	$pdf->Cell(3,0.5,date('d/m/Y', strtotime($dadosMembro['mem_nascimento'])),1,0,'C');
	$pdf->Cell(3,0.5,$cpfMembro,1,0,'C');
	$pdf->Cell(3,0.5,$telefoneMembro,1,1,'L');
	$cont++;
}

$pdf->Output();
?>