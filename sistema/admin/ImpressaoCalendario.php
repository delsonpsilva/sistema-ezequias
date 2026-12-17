<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include_once("../bd/ManipulaDados.php"); 
$conn = new ManipulaDados();

$arrayMeses = array('1' => 'Janeiro', '2' => 'Fevereiro' , '3' => 'Março' , '4' => 'Abril' , '5' => 'Maio', '6' =>'Junho' , '7' =>'Julho' , '8' =>'Agosto' , '9' =>'Setembro' , '10' =>'Outubro' , '11' =>'Novembro' , '12' =>'Dezembro');

$arrayCongregacoes = array();
$conn->setTable("tb_congregacao");
$conn->setFields("*");
$qrCong = $conn->getDados("ORDER BY idCongregacao ASC");
while ($row = mysql_fetch_assoc($qrCong)) {
  $arrayCongregacoes += [$row['idCongregacao'] => $row['cong_nome']];
}

date_default_timezone_set("America/Fortaleza");
$data = date("d-m-Y H-i-s");

require('../commom/tfpdf.php');

date_default_timezone_set("America/Fortaleza");
$data = date("d/m/Y");

if (@$_REQUEST['mesReferencia']!=NULL) {
  $mesReferencia = addslashes(@$_REQUEST['mesReferencia']);
}

if (@$_REQUEST['ano']!=NULL) {
  $ano = addslashes(@$_REQUEST['ano']);
}else{
  echo "<h3><b> Erro! <br> É necessário selecionar pelo menos 01 ano para gerar o calendário!</b></h3>";
  exit();
}

if (@$_REQUEST['congregacao']!=NULL && $_REQUEST['congregacao']!=0) {
	$congregacao = addslashes(@$_REQUEST['congregacao']);

	$conn->setTable("tb_congregacao");
	$conn->setFields("*");
	$qrCong = $conn->getDados("WHERE idCongregacao = $congregacao");
	$dadosCong = mysql_fetch_assoc($qrCong);
}

$where = "WHERE idEvento > 0";

if(!empty($mesReferencia)&&$where){
  $where = $where." AND MONTH(evt_data) = '$mesReferencia'";
}elseif(!empty($mesReferencia)){
  $where = "WHERE MONTH(evt_data) = '$mesReferencia'";
}

if(isset($ano)&&$where){
  $where = $where." AND YEAR(evt_data) = '$ano'";
}elseif (isset($ano)){
  $where = "WHERE YEAR(evt_data) = '$ano'";
}

if(!empty($congregacao)&&$where){
  $where = $where." AND evt_idCongregacao = '$congregacao'";
}elseif(!empty($congregacao)){
  $where = "WHERE evt_idCongregacao = '$congregacao'";
}

$conn->setTable("tb_evento");
$conn->setFields("idEvento, evt_titulo, evt_data, evt_hora, evt_idCongregacao");
$qrEventos = $conn->getDados("$where ORDER BY DATE(evt_data) ASC");

class PDF extends tFPDF {
	function Footer(){
		$this->SetY(-6);
		$this->SetFont('Arial', 'B', 7);
    $this->Cell(0,10,utf8_decode('Página ').$this->PageNo(),0,0,'R');
  }
}

$pdf = new PDF('P', 'cm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetTitle('Calendário Anual' , true);

$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
$pdf->AddFont('Jokerman','','AGENCYB.TTF',true);
$pdf->AddFont('ArialN','','ARLRDBD.TTF',true);
$pdf->AddFont('Cambria','','Cambria.ttf',true);
$pdf->AddFont('Cambria','N','cambria_b.ttf',true);

include("../commom/HeaderRelatorios.php");

$pdf->SetFont('Jokerman', '', 20);
$pdf->Cell(20, 1, 'CALENDÁRIO ANUAL', 0, 1, 'C');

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
$pdf->Ln(1);

$cont = 1;

foreach ($arrayMeses as $key => $value) {

  $conn->setTable("tb_evento");
  $conn->setFields("idEvento, evt_titulo, evt_data, evt_hora, evt_idCongregacao");
  $qrEventos = $conn->getDados("$where AND MONTH(evt_data) = $key ORDER BY DATE(evt_data) ASC");
  $totalEventos = mysql_num_rows($qrEventos);

  $pdf->SetTextColor(0,0,0);
  if(empty($mesReferencia) OR $mesReferencia == 0){
    $pdf->SetFont('Cambria', 'N', 12);
    $pdf->Cell(18, 1, mb_strtoupper($value, 'UTF-8'), 0, 1, 'L');
  }

  if($totalEventos > 0){
    $pdf->SetTextColor(255,255,255);
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->Cell(0.7,0.7, '#', 1,0,'C', true);
    $pdf->Cell(10.25,0.7, 'EVENTO', 1,0,'C', true);
    $pdf->Cell(2,0.7, 'DATA', 1,0,'C', true);
    $pdf->Cell(2,0.7, 'HORA', 1,0,'C', true);
    $pdf->Cell(4.25,0.7, utf8_decode('CONGREGAÇÃO'), 1,1,'C', true);

    $pdf->SetFont('ArialN', '', 8.5);
    while($dadosEvento = mysql_fetch_assoc($qrEventos)){
      $pdf->SetTextColor(0,0,0);
      $pdf->Cell(0.7,0.6,str_pad($cont,2,0,STR_PAD_LEFT),1,0,'C');
      $pdf->Cell(10.25,0.6,$dadosEvento['evt_titulo'],1,0,'L');
      $pdf->Cell(2,0.6,date('d/m/Y', strtotime($dadosEvento['evt_data'])),1,0,'C');
      $pdf->Cell(2,0.6,$dadosEvento['evt_hora'],1,0,'C');
      if($dadosEvento['evt_idCongregacao'] == 0){
        $pdf->Cell(4.25,0.6,'Todas',1,1,'C');
      }else{
        $pdf->Cell(4.25,0.6,$arrayCongregacoes[$dadosEvento['evt_idCongregacao']],1,1,'C');
      }
      $cont++;
    }
  }
}

$pdf->Output();
?>