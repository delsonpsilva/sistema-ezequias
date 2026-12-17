<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include_once("../bd/ManipulaDados.php"); 

$conn = new ManipulaDados();

require("../commom/tfpdf.php");

$arrayMeses = array('1' => 'Janeiro', '2' => 'Fevereiro' , '3' => 'Março' , '4' => 'Abril' , '5' => 'Maio', '6' =>'Junho' , '7' =>'Julho' , '8' =>'Agosto' , '9' =>'Setembro' , '10' =>'Outubro' , '11' =>'Novembro' , '12' =>'Dezembro');

date_default_timezone_set("America/Fortaleza");
$data = date("d-m-Y H-i-s");

if (@$_REQUEST['mesReferencia']!=NULL) {
	$mesReferencia = addslashes(@$_REQUEST['mesReferencia']);
}

if (@$_REQUEST['ano']!=NULL) {
	$ano = addslashes(@$_REQUEST['ano']);
}

if (@$_REQUEST['categoriaCod']!=NULL) {
	$categoriaCod = addslashes(@$_REQUEST['categoriaCod']);

	$conn->setTable("tb_categoria_codigo");
	$conn->setFields("*");
	$qrCodE = $conn->getDados("WHERE idCategoria = $categoriaCod");
	$dadosCodE = mysql_fetch_assoc($qrCodE);
}

if (@$_REQUEST['categoriaOp']!=NULL) {
	$categoriaOp = addslashes(@$_REQUEST['categoriaOp']);

	$conn->setTable("tb_codigo_saida");
	$conn->setFields("*");
	$qrCodOp = $conn->getDados("WHERE codS_numero = $categoriaOp");
	$dadosCodOp = mysql_fetch_assoc($qrCodOp);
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

$where = "WHERE sai_idOperacao <> 299";

if(!empty($mesReferencia)&&$where){
	$where = $where." AND MONTH(sai_data) = '$mesReferencia'";
}elseif(!empty($mesReferencia)){
	$where = "WHERE MONTH(sai_data) = '$mesReferencia'";
}

if(!empty($categoriaCod)&&$where){
	$where = $where." AND sai_idCategoria = $categoriaCod";
}elseif(!empty($categoriaCod)){
	$where = "WHERE sai_idCategoria = $categoriaCod";
}

if(!empty($categoriaOp)&&$where){
	$where = $where." AND sai_idOperacao = $categoriaOp";
}elseif(!empty($categoriaOp)){
	$where = "WHERE sai_idOperacao = $categoriaOp";
}

if(isset($ano)&&$where){
	$where = $where." AND YEAR(sai_data) = '$ano'";
}elseif (isset($ano)){
	$where = "WHERE YEAR(sai_data) = '$ano'";
}

if(!empty($congregacao)&&$where){
	$where = $where." AND sai_idCongregacao = '$congregacao'";
}elseif(!empty($congregacao)){
	$where = "WHERE sai_idCongregacao = '$congregacao'";
}

if(!empty($caixa)&&$where){
	$where = $where." AND sai_idCaixa = '$caixa'";
}elseif(!empty($caixa)){
	$where = "WHERE sai_idCaixa = '$caixa'";
}

$dados = new ManipulaDados();
$dados->setTable("tb_saida INNER JOIN tb_codigo_saida ON(codS_numero = sai_idOperacao)");
$dados->setFields("*");
$qrSaidas = $dados->getDados("$where GROUP BY idSaida ORDER BY sai_data ASC, idSaida ASC");

class PDF extends tFPDF {
	function Footer(){
		$this->SetY(-5.2);
    	$this->SetFont('ArialN', '', 7);
		$this->Cell(0,10,'Página '.$this->PageNo(),0,0,'R');
	}
}

$pdf = new PDF('P', 'cm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetTitle('Relatório de Despesas' , true);
$pdf->SetAutoPageBreak(true, 0.25);

$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
$pdf->AddFont('Jokerman','','AGENCYB.TTF',true);
$pdf->AddFont('ArialN','','ARLRDBD.TTF',true);

include("../commom/HeaderRelatorios.php");

$pdf->SetFont('Jokerman', '', 20);
$pdf->Cell(20, 1, 'RELATÓRIO DE DESPESAS', 0, 1, 'C');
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
if (@$categoriaCod!=NULL && @$categoriaCod!='' && $_REQUEST['categoriaOp']!=NULL && $_REQUEST['categoriaOp']!=0){
	$pdf->Cell(20, 1, 'Categoria: '. $dadosCodE['cat_nome']."     Operação: ".$dadosCodOp['codS_descricao'], 0, 0, 'L');
}elseif (@$categoriaCod!=NULL && @$categoriaCod!=''){
	$pdf->Cell(20, 1, 'Categoria: '. $dadosCodE['cat_nome'], 0, 0, 'L');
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
$pdf->Cell(2,0.5, 'Controle', 1,0,'C');
$pdf->Cell(8,0.5, 'Descrição', 1,0,'C');
$pdf->Cell(1.8,0.5, 'Data', 1,0,'C');
$pdf->Cell(4.5,0.5, 'Operação', 1,0,'C');
$pdf->Cell(2,0.5, 'Valor', 1,1,'C');

$pdf->SetFont('ArialN', '', 8);
while($dadosSai = mysql_fetch_assoc($qrSaidas)){
	$pdf->Cell(1,0.5,$cont,1,0,'C');
	$pdf->Cell(2,0.5,str_pad($dadosSai['idSaida'],4,'0',STR_PAD_LEFT),1,0,'C');
	$pdf->Cell(8,0.5,substr($dadosSai['sai_nomeRecebedor'], 0, 45),1,0,'C');
	$pdf->Cell(1.8,0.5,date("d/m/Y", strtotime($dadosSai['sai_data'])),1,0,'C');
	$pdf->Cell(4.5,0.5,$dadosSai['codS_descricao'],1,0,'C');
	$pdf->Cell(2,0.5,"R$ ".number_format($dadosSai['sai_valor'],2,',','.'),1,1,'C');
	$cont++;
	$totalGeral = $totalGeral+$dadosSai['sai_valor'];
}
$pdf->Ln(1);
$pdf->SetFont('DejaVu', '', 12);
$pdf->Cell(20, 1, 'Total do Período: '. "R$ ".number_format($totalGeral, 2, ',','.'), 0, 1, 'L');

$pdf->Output();
//$pdf->Output('Relatório de Dízimos - '.$data.'.pdf', 'D');
?>