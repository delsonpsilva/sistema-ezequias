<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
@include_once("../conf.php");
session_start();
verifica();
testeNivel(2);
include_once("../bd/ManipulaDados.php"); 
$conn = new ManipulaDados();

require("../commom/tfpdf.php");

$arrayMeses = array('1' => 'Janeiro', '2' => 'Fevereiro' , '3' => 'Março' , '4' => 'Abril' , '5' => 'Maio', '6' =>'Junho' , '7' =>'Julho' , '8' =>'Agosto' , '9' =>'Setembro' , '10' =>'Outubro' , '11' =>'Novembro' , '12' =>'Dezembro');

date_default_timezone_set("America/Fortaleza");
$data = date("d-m-Y H-i-s");

if (@$_REQUEST['dataIni']!=NULL) {
	$dataInicial = addslashes(@$_REQUEST['dataIni']);
	$dataInicial = explode("/", $dataInicial);
	$dataI = $dataInicial[2].'-'.$dataInicial[1].'-'.$dataInicial[0];
}

if (@$_REQUEST['dataFim']!=NULL) {
	$dataFinal = addslashes(@$_REQUEST['dataFim']);
	$dataFinal = explode("/", $dataFinal);
	$dataF = $dataFinal[2].'-'.$dataFinal[1].'-'.$dataFinal[0];
}

if (@$_REQUEST['mesReferencia']>0) {
	$mesReferencia = addslashes($_REQUEST['mesReferencia']);
}

if (@$_REQUEST['caixa']!=NULL && $_REQUEST['caixa']!=0) {
	$caixa = addslashes(@$_REQUEST['caixa']);

	$conn->setTable("tb_tipo_caixa");
	$conn->setFields("*");
	$qrCaixa = $conn->getDados("WHERE idCaixa = $caixa");
	$dadosCaixa = mysql_fetch_assoc($qrCaixa);
}
$ano = addslashes($_REQUEST['ano']);

$congregacao = addslashes(@$_REQUEST['congregacao']);

$dados = new ManipulaDados();
$dados->setTable("tb_congregacao");
$dados->setFields("*");
$qrCong = $dados->getDados("WHERE idCongregacao = $congregacao");
$dadosCong = mysql_fetch_assoc($qrCong);


$whereE = "WHERE ent_idOperacao <> 90";
$whereS = "WHERE sai_idOperacao <> 2299";

if(isset($mesReferencia)&&$whereS&&$whereE){
	$whereE = $whereE." AND MONTH(ent_data) = '$mesReferencia'";
	$whereS = $whereS." AND MONTH(sai_data) = '$mesReferencia'";
}elseif(isset($mesReferencia)){
	$whereE = "WHERE MONTH(ent_data) = '$mesReferencia'";
	$whereS = "WHERE MONTH(sai_data) = '$mesReferencia'";
}

if(isset($ano)&&$whereS&&$whereE){
	$whereE = $whereE." AND YEAR(ent_data) = '$ano'";
	$whereS = $whereS." AND YEAR(sai_data) = '$ano'";
}elseif (isset($ano)){
	$whereE = "WHERE YEAR(ent_data) = '$ano'";
	$whereS = "WHERE YEAR(sai_data) = '$ano'";
}

if(($congregacao>0)&&$whereE&&$whereS){
	$whereE = $whereE." AND ent_idCongregacao = $congregacao";
	$whereS = $whereS." AND sai_idCongregacao = $congregacao";
}

if(isset($dataI)&&$whereS&&$whereE){
	$whereE = $whereE." AND DATE(ent_data) >= '$dataI'";
	$whereS = $whereS." AND DATE(sai_data) >= '$dataI'";
}elseif(isset($dataI)){
	$whereE = "WHERE DATE(ent_data) >= '$dataI'";
	$whereS = "WHERE DATE(sai_data) >= '$dataI'";
}

if(isset($dataF)&&$whereS&&$whereE){
	$whereE = $whereE." AND DATE(ent_data) <= '$dataF'";
	$whereS = $whereS." AND DATE(sai_data) <= '$dataF'";
}elseif(isset($dataF)){
	$whereE ="WHERE DATE(ent_data) <= '$dataF'";
	$whereS ="WHERE DATE(sai_data) <= '$dataF'";
}

if(!empty($caixa)&&$whereS&&$whereE){
	$whereE = $whereE." AND ent_idCaixa = '$caixa'";
	$whereS = $whereS." AND sai_idCaixa = '$caixa'";
}elseif(!empty($caixa)){
	$whereE = "WHERE ent_idCaixa = '$caixa'";
	$whereS = "WHERE sai_idCaixa = '$caixa'";
}

if(!empty($mesReferencia)){
	$conn->setTable("tb_entrada");
	$conn->setFields("SUM(ent_valor) as total");
	$qrSaldoAnt = $conn->getDados("$whereE AND ent_idOperacao = 91");
	$dadosSA = mysql_fetch_assoc($qrSaldoAnt);
}

/*$conn->setTable("tb_entrada");
$conn->setFields("SUM(ent_valor) as total");
$qrEntradas = $conn->getDados("$whereE AND ent_idCongregacao <> 1 ORDER BY ent_data ASC");
$dadosEntCong = mysql_fetch_assoc($qrEntradas);
$qrEntradasSede = $conn->getDados("$whereE AND ent_idCongregacao = 1 ORDER BY ent_data ASC");
$dadosEntSede = mysql_fetch_assoc($qrEntradasSede);*/

$conn->setTable("tb_saida");
$conn->setFields("*");
$qrSaidas = $conn->getDados("$whereS ORDER BY sai_data ASC");
$qrSaidasSede = $conn->getDados("$whereS ORDER BY sai_data ASC");

$conn->setTable("tb_saida INNER JOIN tb_categoria_codigo ON(idCategoria = sai_idCategoria)");
$conn->setFields("cat_nome, SUM(sai_valor) as totalCat");
//$qrCategorias = $conn->getDados("$whereS GROUP BY cat_nome ORDER BY cat_nome ASC");
$qrCategorias = $conn->getDados("$whereS AND sai_idOperacao <> 290 GROUP BY cat_nome ORDER BY cat_nome ASC");
$qrFundoPatrimonial = $conn->getDados("$whereS AND sai_idOperacao = 290 GROUP BY cat_nome ORDER BY cat_nome ASC");
$dadosFundoPatrimonial = mysql_fetch_assoc($qrFundoPatrimonial);

class PDF extends tFPDF {
	function Footer(){
		$this->SetY(-6);
		//$this->Cell(0,10,'Página '.$this->PageNo(),0,0,'R');
	}
}

$pdf = new PDF('P', 'cm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetTitle('Resumo Financeiro' , true);

$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
$pdf->AddFont('Jokerman','','AGENCYB.TTF',true);
$pdf->AddFont('ArialN','','ARLRDBD.TTF',true);

include("../commom/HeaderRelatorios.php");

$pdf->SetFont('Jokerman', '', 20);
$pdf->Cell(20, 1, 'RESUMO FINANCEIRO', 0, 1, 'C');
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
if(isset($dataI)&&isset($dataF)){
	$pdf->Cell(20, 1, 'Dia Inicial: '.date("d/m/Y", strtotime($dataI))."      Dia Final: ".date("d/m/Y", strtotime($dataF)), 0, 1, 'L');
}elseif(isset($dataI)){
	$pdf->Cell(20, 1, 'Dia Inicial: '.date("d/m/Y", strtotime($dataI)), 0, 1, 'L');
}elseif(isset($dataF)){
	$pdf->Cell(20, 1, 'Dia Final: '. date("d/m/Y", strtotime($dataF)), 0, 1, 'L');
}
if ($_REQUEST['caixa']!=NULL && $_REQUEST['caixa']!=0){
	$pdf->Cell(20, 1, 'Caixa: '. $dadosCaixa['caixa_nome'], 0, 0, 'L');
}else{
	$pdf->Cell(20, 1, 'Caixa: Todos', 0, 0, 'L');
}
$pdf->Ln(1);

$cont = 1;
$totalGeralS=0;

$pdf->SetFont('ArialN', '', 10);
$pdf->Cell(2,0.7, '', 0,0,'C');
$pdf->Cell(1,0.7, '#', 1,0,'C');
$pdf->Cell(7,0.7, 'Descrição', 1,0,'C');
$pdf->Cell(3,0.7, 'Valor', 1,0,'C');
$pdf->Cell(3,0.7, 'Tipo', 1,1,'C');

$pdf->SetFont('ArialN', '', 8);
if($congregacao==0){
	$conn->setTable("tb_entrada");
	$conn->setFields("SUM(ent_valor) as total");
	$qrEntradas = $conn->getDados("$whereE AND ent_idCongregacao <> 1 ORDER BY ent_data ASC");
	$dadosEntCong = mysql_fetch_assoc($qrEntradas);
	//receitas sede
	$qrEntradasSede = $conn->getDados("$whereE AND ent_idCongregacao = 1 ORDER BY ent_data ASC");
	$dadosEntSede = mysql_fetch_assoc($qrEntradasSede);
	//entrada de fundo patrimonial
	$qrEntradaFP = $conn->getDados("$whereE AND ent_idOperacao = 99 ORDER BY ent_data ASC");
	$dadosEntFP = mysql_fetch_assoc($qrEntradaFP);
	//saídas congregações
	$conn->setTable("tb_saida");
	$conn->setFields("SUM(sai_valor) as total");
	$qrSaidasCong = $conn->getDados("$whereS AND sai_idCongregacao <> 1 ORDER BY sai_data ASC");
	$dadosSaiCong = mysql_fetch_assoc($qrSaidasCong);

	if($dadosEntSede['total']>0){
		$pdf->Cell(2,0.7, '', 0,0,'C');
		$pdf->Cell(1,0.7,$cont,1,0,'C');
		$pdf->Cell(7,0.7,"        RECEITAS SEDE",1,0,'L');
		$pdf->Cell(3,0.7,"R$ ".number_format($dadosEntSede['total'],2,',','.'),1,0,'C');
		$pdf->Cell(3,0.7,'Entrada',1,1,'C');
		$cont++;
	}
	if($dadosEntCong['total']>0){
		//receitas demais congregações
		$pdf->Cell(2,0.7, '', 0,0,'C');
		$pdf->Cell(1,0.7,$cont,1,0,'C');
		$pdf->Cell(7,0.7,"        RECEITAS CONGREGAÇÕES",1,0,'L');
		$pdf->Cell(3,0.7,"R$ ".number_format($dadosEntCong['total'],2,',','.'),1,0,'C');
		$pdf->Cell(3,0.7,'Entrada',1,1,'C');
		$cont++;
	}
	if($dadosEntFP['total']>0){
		$pdf->Cell(2,0.7, '', 0,0,'C');
		$pdf->Cell(1,0.7,$cont,1,0,'C');
		$pdf->Cell(7,0.7,"        RECEITAS FUNDO PATRIMONIAL",1,0,'L');
		$pdf->Cell(3,0.7,"R$ ".number_format($dadosEntFP['total'],2,',','.'),1,0,'C');
		$pdf->Cell(3,0.7,'Entrada',1,1,'C');
		$cont++;
	}
	$saldoReceitas = $dadosEntSede['total']+$dadosEntCong['total'];
	if($dadosEntCong['total']>0){
		$pdf->Cell(2,0.7, '', 0,0,'C');
		$pdf->Cell(1,0.7,$cont,1,0,'C');
		$pdf->Cell(7,0.7,"        DESPESAS CONGREGAÇÕES",1,0,'L');
		$pdf->Cell(3,0.7,"R$ ".number_format($dadosSaiCong['total'],2,',','.'),1,0,'C');
		$pdf->Cell(3,0.7,'Saída',1,1,'C');
		$cont++;
	}
	while($dadosCat = mysql_fetch_assoc($qrCategorias)){
		$pdf->Cell(2,0.7, '', 0,0,'C');
		$pdf->Cell(1,0.7,$cont,1,0,'C');
		$pdf->Cell(7,0.7,"        DESPESAS ".mb_strtoupper($dadosCat['cat_nome'],'UTF-8'),1,0,'L');
		$pdf->Cell(3,0.7,"R$ ".number_format($dadosCat['totalCat'],2,',','.'),1,0,'C');
		$pdf->Cell(3,0.7,'Saída',1,1,'C');
		$cont++;
		$totalGeralS = $totalGeralS+$dadosCat['totalCat'];
	}
	if($dadosFundoPatrimonial['totalCat']>0){
		$pdf->Cell(2,0.7, '', 0,0,'C');
		$pdf->Cell(1,0.7,$cont,1,0,'C');
		$pdf->Cell(7,0.7,"        FUNDO PATRIMONIAL",1,0,'L');
		$pdf->Cell(3,0.7,"R$ ".number_format($dadosFundoPatrimonial['totalCat'],2,',','.'),1,0,'C');
		$pdf->Cell(3,0.7,'Saída',1,1,'C');
	}
} else{
	$conn->setTable("tb_entrada");
	$conn->setFields("SUM(ent_valor) as total");
	$qrEntradas = $conn->getDados("$whereE ORDER BY ent_data ASC");
	$dadosEntCong = mysql_fetch_assoc($qrEntradas);

	$pdf->Cell(2,0.7, '', 0,0,'C');
	$pdf->Cell(1,0.7,$cont,1,0,'C');
	$pdf->Cell(7,0.7,"        RECEITAS ".mb_strtoupper($dadosCong['cong_nome'],'UTF-8'),1,0,'L');
	$pdf->Cell(3,0.7,"R$ ".number_format($dadosEntCong['total'],2,',','.'),1,0,'C');
	$pdf->Cell(3,0.7,'Entrada',1,1,'C');
	$saldoReceitas = $dadosEntCong['total'];
	$cont++;
	while($dadosCat = mysql_fetch_assoc($qrCategorias)){
		$pdf->Cell(2,0.7, '', 0,0,'C');
		$pdf->Cell(1,0.7,$cont,1,0,'C');
		$pdf->Cell(7,0.7,"        DESPESAS ".mb_strtoupper($dadosCat['cat_nome'],'UTF-8'),1,0,'L');
		$pdf->Cell(3,0.7,"R$ ".number_format($dadosCat['totalCat'],2,',','.'),1,0,'C');
		$pdf->Cell(3,0.7,'Saída',1,1,'C');
		$cont++;
		$totalGeralS = $totalGeralS+$dadosCat['totalCat'];
	}
}

$pdf->Ln(1);
$pdf->SetFont('DejaVu', '', 12);
$pdf->Cell(13, 0.6, 'Receitas: ', 0, 0, 'R');
$pdf->Cell(3, 0.6, "R$ ".number_format($saldoReceitas, 2, ',','.'), 0, 1, 'R');
$pdf->Cell(13, 0.6, 'Despesas: ', 0, 0, 'R');
$pdf->Cell(3, 0.6, "R$ ".number_format($totalGeralS+$dadosFundoPatrimonial['totalCat'], 2, ',','.'), 0, 1, 'R');
if(!empty($mesReferencia)){
	$pdf->Cell(13, 0.6, 'Fundo Patrimonial: ', 0, 0, 'R');
	$pdf->Cell(3, 0.6, "R$ ".number_format($dadosFundoPatrimonial['totalCat'], 2, ',','.'), 0, 1, 'R');
}
$saldoGeral = ($saldoReceitas - ($totalGeralS+$dadosFundoPatrimonial['totalCat']));
/*if($saldoGeral == '0' || $saldoGeral == '-0' || $saldoGeral == 0 || $saldoGeral = -0){
	$saldoGeral= '0';
}*/
$pdf->Cell(13, 0.6, 'Saldo: ', 0, 0, 'R');
$pdf->Cell(3, 0.6, "R$ ".number_format($saldoGeral, 2, ',','.'), 0, 1, 'R');

$pdf->Ln();
$pdf->Cell(19, 0.5, '_____________________________________________', 0, 1, 'C');
$pdf->Cell(19, 0.5, 'Assinatura do '.CARGO_RESPONSAVEL, 0, 1, 'C');
$pdf->Cell(19, 0.5, NOME_RESPONSAVEL, 0, 1, 'C');

$pdf->Ln(1);
$pdf->Cell(19, 0.5, '_____________________________________________', 0, 1, 'C');
$pdf->Cell(19, 0.5, 'Assinatura Pastor Presidente ', 0, 1, 'C');
$pdf->Cell(19, 0.5, PASTOR_PRESIDENTE, 0, 1, 'C');

$pdf->Output();
//$pdf->Output('Relatório de Dízimos - '.$data.'.pdf', 'D');
?>