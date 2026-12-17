<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(2);
include_once("../bd/ManipulaDados.php"); 
$conn = new ManipulaDados();

require("../commom/tfpdf.php");

$arrayMeses = array('1' => 'Janeiro', '2' => 'Fevereiro' , '3' => 'Março' , '4' => 'Abril' , '5' => 'Maio', '6' =>'Junho' , '7' =>'Julho' , '8' =>'Agosto' , '9' =>'Setembro' , '10' =>'Outubro' , '11' =>'Novembro' , '12' =>'Dezembro');

$arrayOperadores = array();
$conn->setTable("tb_usuario");
$conn->setFields("*");
$qrUsuario = $conn->getDados("ORDER BY idUsuario ASC");
while ($dadosUsuario = mysql_fetch_assoc($qrUsuario)) {
  $nomeUsu = explode(' ', $dadosUsuario['usu_nome'],2);
  $nomeFull = $dadosUsuario['idUsuario'].' - '.substr(@$nomeUsu[0], 0, 1).' '.substr(@$nomeUsu[1], 0, 1).' '.substr(@$nomeUsu[2], 0, 1);
  $arrayOperadores += [$dadosUsuario['idUsuario'] => $nomeFull];
}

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

if ($_REQUEST['mesReferencia']!=NULL) {
	$mesReferencia = addslashes(@$_REQUEST['mesReferencia']);
}

if ($_REQUEST['ano']!=NULL) {
	$ano = addslashes(@$_REQUEST['ano']);
}

if ($_REQUEST['congregacao']!=NULL && $_REQUEST['congregacao']!=0) {
	$congregacao = addslashes(@$_REQUEST['congregacao']);

	$dados = new ManipulaDados();
	$dados->setTable("tb_congregacao");
	$dados->setFields("*");
	$qrCong = $dados->getDados("WHERE idCongregacao = $congregacao");
	$dadosCong = mysql_fetch_assoc($qrCong);
}

if (@$_REQUEST['caixa']!=NULL && $_REQUEST['caixa']!=0) {
	$caixa = addslashes(@$_REQUEST['caixa']);

	$conn->setTable("tb_tipo_caixa");
	$conn->setFields("*");
	$qrCaixa = $conn->getDados("WHERE idCaixa = $caixa");
	$dadosCaixa = mysql_fetch_assoc($qrCaixa);
}

$whereE = "WHERE ent_idOperacao <> 90";
$whereS = "WHERE sai_idOperacao <> 299";

if(!empty($mesReferencia)&&$whereS&&$whereE){
  $whereE = $whereE." AND MONTH(ent_data) = '$mesReferencia'";
  $whereS = $whereS." AND MONTH(sai_data) = '$mesReferencia'";
}elseif(!empty($mesReferencia)){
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

if(!empty($congregacao)&&$whereS&&$whereE){
  $whereE = $whereE." AND ent_idCongregacao = '$congregacao'";
  $whereS = $whereS." AND sai_idCongregacao = '$congregacao'";
}elseif(!empty($congregacao)){
  $whereE = "WHERE ent_idCongregacao = '$congregacao'";
  $whereS = "WHERE sai_idCongregacao = '$congregacao'";
}

if(!empty($caixa)&&$whereS&&$whereE){
  $whereE = $whereE." AND ent_idCaixa = $caixa";
  $whereS = $whereS." AND sai_idCaixa = $caixa";
}elseif(!empty($caixa)){
  $whereE = "WHERE ent_idCaixa = $caixa";
  $whereS = "WHERE sai_idCaixa = $caixa";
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

$dados = new ManipulaDados();
$dados->setTable("tb_entrada");
$dados->setFields("*");
$qrEntradas = $dados->getDados("$whereE ORDER BY idEntrada ASC");

$arrayLegendaEntrada = array();
$conn->setTable("tb_usuario INNER JOIN tb_entrada ON(idUsuario = ent_idUsuario)");
$conn->setFields("usu_nome, idUsuario");
$qrLegenda = $conn->getDados("$whereE GROUP BY ent_idUsuario ORDER BY idUsuario ASC");
while ($row = mysql_fetch_assoc($qrLegenda)) {
  $arrayLegendaEntrada[] = array(
    'idUsuario' => $row['idUsuario'],
    'usu_nome'  => $row['usu_nome'],
  );
}

$dados->setTable("tb_saida");
$dados->setFields("*");
$qrSaidas = $dados->getDados("$whereS ORDER BY idSaida ASC");

$arrayLegendaSaida = array();
$conn->setTable("tb_usuario INNER JOIN tb_saida ON(idUsuario = sai_idUsuario)");
$conn->setFields("usu_nome, idUsuario");
$qrLegenda = $conn->getDados("$whereS GROUP BY sai_idUsuario ORDER BY idUsuario ASC");
while ($row = mysql_fetch_assoc($qrLegenda)) {
  $arrayLegendaSaida[] = array(
    'idUsuario' => $row['idUsuario'],
    'usu_nome'  => $row['usu_nome'],
  );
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
//$pdf->SetAutoPageBreak(false);
$pdf->SetTitle('Relatório Geral' , true);

$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
$pdf->AddFont('Jokerman','','AGENCYB.TTF',true);
$pdf->AddFont('ArialN','','ARLRDBD.TTF',true);

include("../commom/HeaderRelatorios.php");

$pdf->SetFont('Jokerman', '', 20);
$pdf->Cell(20, 1, 'RELATÓRIO GERAL', 0, 1, 'C');
$pdf->SetFont('DejaVu', '', 12);

if ($_REQUEST['congregacao']!=NULL && $_REQUEST['congregacao']!=0){
  $pdf->Cell(20, 1, 'Congregação: '. $dadosCong['cong_nome'], 0, 0, 'L');
  $pdf->Ln(0.5);
}else{
  $pdf->Cell(20, 1, 'Congregação: Todas', 0, 0, 'L');
  $pdf->Ln(0.5);
}
if(!isset($dataI)&&!isset($dataF)){
  if(!empty($mesReferencia)){
    $pdf->Cell(20, 1, 'Período: '. $arrayMeses[$mesReferencia]."/".$ano , 0, 0, 'L');
    $pdf->Ln(0.5);
  }else{
    $pdf->Cell(20, 1, 'Período: '.$ano , 0, 0, 'L');
    $pdf->Ln(0.5);
  }
}
if ($_REQUEST['caixa']!=NULL && $_REQUEST['caixa']!=0){
  $pdf->Cell(20, 1, 'Caixa: '. $dadosCaixa['caixa_nome'], 0, 0, 'L');
  $pdf->Ln(0.5);
}else{
  $pdf->Cell(20, 1, 'Caixa: Todos', 0, 0, 'L');
  $pdf->Ln(0.5);
}
if(isset($dataI)&&isset($dataF)){
  $pdf->Cell(20, 1, 'Dia Inicial: '.date("d/m/Y", strtotime($dataI))."      Dia Final: ".date("d/m/Y", strtotime($dataF)), 0, 1, 'L');
}elseif(isset($dataI)){
  $pdf->Cell(20, 1, 'Dia Inicial: '.date("d/m/Y", strtotime($dataI)), 0, 1, 'L');
}elseif(isset($dataF)){
  $pdf->Cell(20, 1, 'Dia Final: '. date("d/m/Y", strtotime($dataF)), 0, 1, 'L');
}

$contE = 1;
$contS = 1;
$totalGeralE = 0;
$totalGeralS = 0;

$pdf->Ln(0.25);
$pdf->SetFont('Jokerman', '', 15);
$pdf->Cell(20, 1, 'ENTRADAS', 0, 1, 'L');

$pdf->SetFont('ArialN', '', 10);
$pdf->Cell(1,0.5, '#', 1,0,'C');
$pdf->Cell(2,0.5, 'Código', 1,0,'C');
$pdf->Cell(6.3,0.5, 'Membro', 1,0,'C');
$pdf->Cell(2.2,0.5, 'Data', 1,0,'C');
$pdf->Cell(2.5,0.5, 'Valor', 1,0,'C');
$pdf->Cell(4,0.5, 'Operação', 1,0,'C');
$pdf->SetFont('ArialN', '', 7);
$pdf->Cell(1,0.5, 'Usuário', 1,1,'C');

$pdf->SetFont('ArialN', '', 8);
while($dadosEnt = mysql_fetch_assoc($qrEntradas)){
  $idOperacao = $dadosEnt['ent_idOperacao'];
  $conn->setTable("tb_codigo_entrada");
  $conn->setFields("codE_descricao");
  $qrCodE = $conn->getDados("WHERE codE_numero = $idOperacao");
  $dadosOp = mysql_fetch_assoc($qrCodE);

  $pdf->Cell(1,0.5,$contE,1,0,'C');
  $pdf->Cell(2,0.5,str_pad($dadosEnt['idEntrada'],4,'0',STR_PAD_LEFT),1,0,'C');
  $pdf->SetFont('ArialN', '', 7.5);
  $pdf->Cell(6.3,0.5,substr($dadosEnt['ent_nomeContribuinte'], 0, 38),1,0,'C');
  $pdf->SetFont('ArialN', '', 8);
  $pdf->Cell(2.2,0.5,date("d/m/Y", strtotime($dadosEnt['ent_data'])),1,0,'C');
  $pdf->Cell(2.5,0.5,"R$ ".number_format($dadosEnt['ent_valor'],2,',','.'),1,0,'C');
  $pdf->Cell(4,0.5,$dadosOp['codE_descricao'],1,0,'C');
  $pdf->SetFont('ArialN', '', 6);
  $pdf->Cell(1,0.5,$arrayOperadores[$dadosEnt['ent_idUsuario']],1,1,'C');
  $pdf->SetFont('ArialN', '', 8);
  $contE++;
  $totalGeralE = $totalGeralE+$dadosEnt['ent_valor'];
}
$pdf->Ln(0.4);
$pdf->SetFont('DejaVu', '', 12);
$pdf->Cell(19, 1, 'Total do Período: '. "R$ ".number_format($totalGeralE, 2, ',','.'), 0, 1, 'R');

$pdf->SetFont('ArialN', '', 8);
$pdf->Cell(19, 1, 'Legenda', 0,0, 'L');
$pdf->Ln(0.7);
$contLegE = 1;
foreach ($arrayLegendaEntrada as $dadosLegenda){
  if($contLegE % 2 != 0){
    $pdf->Cell(9, 0.5, 'ID: '.$dadosLegenda['idUsuario'].'    Nome: ' .$dadosLegenda['usu_nome'], 1, 0, 'L');
  }else{
    $pdf->Cell(9, 0.5, 'ID: '.$dadosLegenda['idUsuario'].'    Nome: ' .$dadosLegenda['usu_nome'], 1, 1, 'L');
  }
  $contLegE++;
}

$pdf->Ln(1);
$pdf->SetFont('Jokerman', '', 15);
$pdf->Cell(20, 1, 'SAÍDAS', 0, 1, 'L');

$pdf->SetFont('ArialN', '', 10);
$pdf->Cell(1,0.5, '#', 1,0,'C');
$pdf->Cell(1.75,0.5, 'Código', 1,0,'C');
$pdf->Cell(7,0.5, 'Membro', 1,0,'C');
$pdf->Cell(2.25,0.5, 'Data', 1,0,'C');
$pdf->Cell(2.5,0.5, 'Valor', 1,0,'C');
$pdf->Cell(4,0.5, 'Operação', 1,0,'C');
$pdf->SetFont('ArialN', '', 7);
$pdf->Cell(1,0.5, 'Usuário', 1,1,'C');

$pdf->SetFont('ArialN', '', 8);
while($dadosSai = mysql_fetch_assoc($qrSaidas)){
  $idOperacao = $dadosSai['sai_idOperacao'];
  $conn->setTable("tb_codigo_saida");
  $conn->setFields("codS_descricao");
  $qrCodE = $conn->getDados("WHERE codS_numero = $idOperacao");
  $dadosOp = mysql_fetch_assoc($qrCodE);

  $pdf->SetFont('ArialN', '', 8);
  $pdf->Cell(1,0.5,$contS,1,0,'C');
  $pdf->Cell(1.75,0.5,str_pad($dadosSai['idSaida'],4,'0',STR_PAD_LEFT),1,0,'C');
  $pdf->Cell(7,0.5,substr($dadosSai['sai_nomeRecebedor'], 0, 38),1,0,'C');
  $pdf->Cell(2.25,0.5,date("d/m/Y", strtotime($dadosSai['sai_data'])),1,0,'C');
  $pdf->Cell(2.5,0.5,"R$ ".number_format($dadosSai['sai_valor'],2,',','.'),1,0,'C');
  $pdf->Cell(4,0.5,$dadosOp['codS_descricao'],1,0,'C');
  $pdf->SetFont('ArialN', '', 6);
  $pdf->Cell(1,0.5,$arrayOperadores[$dadosSai['sai_idUsuario']],1,1,'C');
  $contS++;
  $totalGeralS = $totalGeralS+$dadosSai['sai_valor'];
}
$pdf->Ln(0.4);
$pdf->SetFont('DejaVu', '', 12);
$pdf->Cell(19, 1, 'Total do Período: '. "R$ ".number_format($totalGeralS, 2, ',','.'), 0, 1, 'R');

$pdf->SetFont('ArialN', '', 8);
$pdf->Cell(19, 1, 'Legenda', 0,0, 'L');
$pdf->Ln(0.7);
$contLegS = 1;
foreach ($arrayLegendaSaida as $dadosLegenda){
  if($contLegS % 2 != 0){
    $pdf->Cell(9, 0.5, 'ID: '.$dadosLegenda['idUsuario'].'    Nome: ' .$dadosLegenda['usu_nome'], 1, 0, 'L');
  }else{
    $pdf->Cell(9, 0.5, 'ID: '.$dadosLegenda['idUsuario'].'    Nome: ' .$dadosLegenda['usu_nome'], 1, 1, 'L');
  }
  $contLegS++;
}

$pdf->Ln();
$pdf->SetFont('Jokerman', '', 13);
$saldo = round($totalGeralE, 2) - round($totalGeralS, 2);
//var_dump(floatval(number_format($totalGeralE, 2)));
//var_dump(floatval(number_format($totalGeralS, 2)));
//var_dump($saldo);
//print_r(floatval(number_format($totalGeralE, 2)) - floatval(number_format($totalGeralS, 2)));
$pdf->Cell(19, 1, 'SALDO: '. "R$ ".number_format($saldo, 2, ',','.'), 0, 1, 'R');

$pdf->SetFont('ArialN', '', 8);

$pdf->Output();
?>