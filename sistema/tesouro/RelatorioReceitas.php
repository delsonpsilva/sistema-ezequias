<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(4);
include_once("../bd/ManipulaDados.php");

$conn = new ManipulaDados();

$idCong = $_SESSION["congregacao"];

require("../commom/tfpdf.php");

$arrayMeses = array('1' => 'Janeiro', '2' => 'Fevereiro' , '3' => 'Março' , '4' => 'Abril' , '5' => 'Maio', '6' =>'Junho' , '7' =>'Julho' , '8' =>'Agosto' , '9' =>'Setembro' , '10' =>'Outubro' , '11' =>'Novembro' , '12' =>'Dezembro');

date_default_timezone_set("America/Fortaleza");
$data = date("d-m-Y H-i-s");

$conn = new ManipulaDados();

if (@$_REQUEST['mesReferencia']!=NULL) {
	$mesReferencia = addslashes(@$_REQUEST['mesReferencia']);
}

if (@$_REQUEST['ano']!=NULL) {
	$ano = addslashes(@$_REQUEST['ano']);
}

if (@$_REQUEST['categoriaCod']!=NULL) {
	$categoriaCod = addslashes(@$_REQUEST['categoriaCod']);

	$conn->setTable("tb_codigo_entrada");
	$conn->setFields("*");
	$qrCodE = $conn->getDados("WHERE codE_numero = $categoriaCod");
	$dadosCodE = mysql_fetch_assoc($qrCodE);
}

if (@$_REQUEST['congregacao']!=NULL && $_REQUEST['congregacao']!=0) {
	$congregacao = addslashes(@$_REQUEST['congregacao']);

	$conn->setTable("tb_congregacao");
	$conn->setFields("*");
	$qrCong = $conn->getDados("WHERE idCongregacao = $congregacao");
	$dadosCong = mysql_fetch_assoc($qrCong);
}

if (@$_REQUEST['caixa']!=NULL && $_REQUEST['caixa']!=0) {
	$caixa = addslashes(@$_REQUEST['caixa']);

	$conn->setTable("tb_tipo_caixa");
	$conn->setFields("*");
	$qrCaixa = $conn->getDados("WHERE idCaixa = $caixa");
	$dadosCaixa = mysql_fetch_assoc($qrCaixa);
}

$where = "WHERE ent_idOperacao <> 90 AND ent_idCongregacao = $idCong";

if(!empty($mesReferencia)&&$where){
	$where = $where." AND MONTH(ent_data) = '$mesReferencia'";
}elseif(!empty($mesReferencia)){
	$where = "WHERE MONTH(ent_data) = '$mesReferencia'";
}

if(!empty($categoriaCod)&&$where){
	$where = $where." AND ent_idOperacao = '$categoriaCod'";
}elseif(!empty($categoriaCod)){
	$where = "WHERE ent_idOperacao = '$categoriaCod'";
}

if(isset($ano)&&$where){
	$where = $where." AND YEAR(ent_data) = '$ano'";
}elseif (isset($ano)){
	$where = "WHERE YEAR(ent_data) = '$ano'";
}

if(!empty($congregacao)&&$where){
	$where = $where." AND ent_idCongregacao = '$congregacao'";
}elseif(!empty($congregacao)){
	$where = "WHERE ent_idCongregacao = '$congregacao'";
}

if(!empty($caixa)&&$where){
	$where = $where." AND ent_idCaixa = '$caixa'";
}elseif(!empty($caixa)){
	$where = "WHERE ent_idCaixa = '$caixa'";
}

$conn->setTable("tb_entrada");
$conn->setFields("*");
$qrEntradas = $conn->getDados("$where ORDER BY ent_data ASC");

class PDF extends tFPDF {
	function Footer(){
		$this->SetY(-6);
		$this->Cell(0,10,'Página '.$this->PageNo(),0,0,'R');
	}
}

$pdf = new PDF('P', 'cm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetTitle('Relatório de Receitas' , true);

$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
$pdf->AddFont('Jokerman','','AGENCYB.TTF',true);
$pdf->AddFont('ArialN','','ARLRDBD.TTF',true);

include("../commom/HeaderRelatorios.php");

$pdf->SetFont('Jokerman', '', 20);
$pdf->Cell(20, 1, 'RELATÓRIO DE RECEITAS', 0, 1, 'C');
$pdf->SetFont('DejaVu', '', 12);

if ($_REQUEST['congregacao']!=NULL && $_REQUEST['congregacao']!=0){
	$pdf->Cell(20, 1, 'Congregação: '. $dadosCong['cong_nome'], 0, 0, 'L');
}else{
	$pdf->Cell(20, 1, 'Congregação: Todas', 0, 0, 'L');
}
$pdf->Ln(0.5);
if(!empty($mesReferencia)){
	$pdf->Cell(20, 1, 'Período: '. $arrayMeses[$mesReferencia]."/".$ano , 0, 0, 'L');
	$pdf->Ln(0.5);
}else{
	$pdf->Cell(20, 1, 'Período: '.$ano , 0, 0, 'L');
	$pdf->Ln(0.5);
}
if ($_REQUEST['categoriaCod']!=NULL && $_REQUEST['categoriaCod']!=0){
	$pdf->Cell(20, 1, 'Categoria: '. $dadosCodE['codE_descricao'], 0, 0, 'L');
	$pdf->Ln(0.5);
}else{
	$pdf->Cell(20, 1, 'Categoria: Todas', 0, 0, 'L');
	$pdf->Ln(0.5);
}

if ($_REQUEST['caixa']!=NULL && $_REQUEST['caixa']!=0){
	$pdf->Cell(20, 1, 'Caixa: '. $dadosCaixa['caixa_nome'], 0, 0, 'L');
}else{
	$pdf->Cell(20, 1, 'Caixa: Todos', 0, 0, 'L');
}
$pdf->Ln(1);

$cont = 1;
$totalGeral = 0;

$pdf->SetFont('ArialN', '', 10);
$pdf->Cell(1,0.5, '#', 1,0,'C');
$pdf->Cell(2,0.5, 'Código', 1,0,'C');
$pdf->Cell(9,0.5, 'Membro', 1,0,'C');
$pdf->Cell(3.5,0.5, 'Data', 1,0,'C');
$pdf->Cell(3.5,0.5, 'Valor', 1,1,'C');

$pdf->SetFont('ArialN', '', 8);
while($dadosEnt = mysql_fetch_assoc($qrEntradas)){
	$pdf->Cell(1,0.5,$cont,1,0,'C');
	$pdf->Cell(2,0.5,str_pad($dadosEnt['idEntrada'],4,'0',STR_PAD_LEFT),1,0,'C');
	$pdf->Cell(9,0.5,$dadosEnt['ent_nomeContribuinte'],1,0,'C');
	$pdf->Cell(3.5,0.5,date("d/m/Y", strtotime($dadosEnt['ent_data'])),1,0,'C');
	$pdf->Cell(3.5,0.5,"R$ ".number_format($dadosEnt['ent_valor'],2,',','.'),1,1,'C');
	$cont++;
	$totalGeral = $totalGeral+$dadosEnt['ent_valor'];
}
$pdf->Ln(1);
$pdf->SetFont('DejaVu', '', 12);
$pdf->Cell(20, 1, 'Total do Período: '. "R$ ".number_format($totalGeral, 2, ',','.'), 0, 1, 'L');

$pdf->Output();
//$pdf->Output('Relatório de Dízimos - '.$data.'.pdf', 'D');
?>