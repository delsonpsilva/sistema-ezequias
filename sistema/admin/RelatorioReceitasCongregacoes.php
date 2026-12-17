<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include_once("../bd/ManipulaDados.php"); 

require("../commom/tfpdf.php");

$arrayMeses = array('1' => 'Janeiro', '2' => 'Fevereiro' , '3' => 'Março' , '4' => 'Abril' , '5' => 'Maio', '6' =>'Junho' , '7' =>'Julho' , '8' =>'Agosto' , '9' =>'Setembro' , '10' =>'Outubro' , '11' =>'Novembro' , '12' =>'Dezembro');

date_default_timezone_set("America/Fortaleza");
$data = date("d-m-Y H-i-s");

$ano = 'Todos';
$conn = new ManipulaDados();

if (@$_REQUEST['mesReferencia']!=NULL) {
	$mesReferencia = addslashes(@$_REQUEST['mesReferencia']);
}

if (@$_REQUEST['ano']!=NULL) {
	$ano = addslashes(@$_REQUEST['ano']);
}

if (@$_REQUEST['caixa']!=NULL && $_REQUEST['caixa']!=0) {
	$caixa = addslashes(@$_REQUEST['caixa']);

	$conn->setTable("tb_tipo_caixa");
	$conn->setFields("*");
	$qrCaixa = $conn->getDados("WHERE idCaixa = $caixa");
	$dadosCaixa = mysql_fetch_assoc($qrCaixa);
}

$where = "WHERE ent_idOperacao <> 90";

if(!empty($mesReferencia)&&$where){
	$where = $where." AND MONTH(ent_data) = '$mesReferencia'";
}

if(isset($ano)&&$where){
	$where = $where." AND YEAR(ent_data) = '$ano'";
}

if(!empty($caixa)&&$where){
	$where = $where." AND ent_idCaixa = '$caixa'";
}

$conn->setTable("tb_congregacao INNER JOIN tb_entrada ON (idCongregacao = ent_idCongregacao)");
$conn->setFields("cong_nome, idCongregacao");
$qrCong = $conn->getDados("$where GROUP BY cong_nome ORDER BY cong_nome ASC");

if($caixa == 3){
	$conn->setTable("tb_entrada");
	$conn->setFields("SUM(ent_valor) as totalAnuncios");
	$qrAnuncio = $conn->getDados("$where AND ent_idOperacao = 26");

	$conn->setTable("tb_entrada");
	$conn->setFields("SUM(ent_valor) as totalDiversos");
	$qrDiversos = $conn->getDados("$where AND ent_idOperacao = 24 AND ent_idCongregacao = 1");

	$dadosAnuncios = mysql_fetch_assoc($qrAnuncio);
	$totalAnuncios = $dadosAnuncios['totalAnuncios'];

	$dadosDiversos = mysql_fetch_assoc($qrDiversos);
	$totalDiversos = $dadosDiversos['totalDiversos'];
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
$pdf->SetTitle('Relatório de Receitas das Congregações' , true);

$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
$pdf->AddFont('Jokerman','','AGENCYB.TTF',true);
$pdf->AddFont('ArialN','','ARLRDBD.TTF',true);

include("../commom/HeaderRelatorios.php");

$pdf->SetFont('Jokerman', '', 20);
$pdf->Cell(20, 1, 'RELATÓRIO DE RECEITAS DAS CONGREGAÇÕES', 0, 1, 'C');
$pdf->SetFont('DejaVu', '', 12);
$pdf->Ln(0.25);

$filtrosRel = '';

if(!empty($mesReferencia)){
	$filtrosRel .= 'Período: '. $arrayMeses[$mesReferencia]."/".$ano;
	$pdf->Ln(0.5);
}else{
	$filtrosRel .= 'Período: '.$ano;
}
if ($_REQUEST['caixa']!=NULL && $_REQUEST['caixa']!=0){
	$filtrosRel .= ' | Caixa: '. $dadosCaixa['caixa_nome'];
}else{
	$filtrosRel .= ' | Caixa: Todos';
}

$pdf->Cell(2.35, 1,'', 0, 0, 'L');
$pdf->Cell(17, 1, $filtrosRel , 0, 1, 'L');

$cont = 1;
$totalGeral = 0;

$pdf->SetFont('ArialN', '', 10);
$pdf->Cell(2.5,0.5, '', 0,0,'C');
$pdf->Cell(1,0.55, '#', 1,0,'C');
$pdf->Cell(9,0.55, 'Congregação', 1,0,'C');
$pdf->Cell(4,0.55, 'Valor', 1,1,'C');

$pdf->SetFont('ArialN', '', 10);
while($dadosCong = mysql_fetch_assoc($qrCong)){
	$idCongAtual = $dadosCong['idCongregacao'];
	
	$conn->setTable("tb_entrada");
	$conn->setFields("SUM(ent_valor) as totalCong");
	if($caixa == 3){
		$qrEntradas = $conn->getDados("$where AND ent_idCongregacao = $idCongAtual AND ent_idOperacao <> 26 ORDER BY ent_data ASC");
	}else{
		$qrEntradas = $conn->getDados("$where AND ent_idCongregacao = $idCongAtual ORDER BY ent_data ASC");
	}
	$dadosEnt = mysql_fetch_assoc($qrEntradas);

	$pdf->Cell(2.5,0.5, '', 0,0,'C');
	$pdf->Cell(1,0.55,$cont,1,0,'C');
	$pdf->Cell(9,0.55,$dadosCong['cong_nome'],1,0,'C');
	if($caixa == 3){
		if($idCongAtual == 1){
			$pdf->Cell(4,0.55,"R$ ".number_format($dadosEnt['totalCong']-$totalDiversos,2,',','.'),1,1,'C');
		}else{
			$pdf->Cell(4,0.55,"R$ ".number_format($dadosEnt['totalCong'],2,',','.'),1,1,'C');
		}
	}else{
		$pdf->Cell(4,0.55,"R$ ".number_format($dadosEnt['totalCong'],2,',','.'),1,1,'C');
	}
	$cont++;
	$totalGeral = $totalGeral+$dadosEnt['totalCong'];
}

if($caixa == 3){
	$pdf->Cell(2.5,0.5, '', 0,0,'C');
	$pdf->Cell(1,0.55,$cont,1,0,'C');
	$pdf->Cell(9,0.55,"ANUNCIANTES" ,1,0,'C');
	$pdf->Cell(4,0.55,"R$ ".number_format($totalAnuncios,2,',','.'),1,1,'C');

	$pdf->Cell(2.5,0.5, '', 0,0,'C');
	$pdf->Cell(1,0.55,$cont,1,0,'C');
	$pdf->Cell(9,0.55,"PROGRAMAS DIVERSOS" ,1,0,'C');
	$pdf->Cell(4,0.55,"R$ ".number_format($totalDiversos,2,',','.'),1,1,'C');

}
$pdf->Ln(0.2);
$pdf->SetFont('DejaVu', '', 12);
if($caixa == 3){
	$pdf->Cell(17, 1, 'Total do Período: '. "R$ ".number_format($totalGeral+$totalAnuncios, 2, ',','.'), 0, 1, 'R');
}else{
	$pdf->Cell(17, 1, 'Total do Período: '. "R$ ".number_format($totalGeral, 2, ',','.'), 0, 1, 'R');
}

$pdf->Output();
//$pdf->Output('Relatório de Dízimos - '.$data.'.pdf', 'D');
?>