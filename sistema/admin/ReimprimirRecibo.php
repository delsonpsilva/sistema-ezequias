<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);

require("../commom/tfpdf.php");
require('../bd/ManipulaDados.php');
require('../bd/extenso.php');

function Mask($mask, $str){
  $str = str_replace(" ", "", $str);
  for($i=0; $i<strlen($str);$i++){
    $mask[strpos($mask, "#")] = $str[$i];
  }
  return $mask;
}

$conn = new ManipulaDados();

$idUser = $_SESSION['idUsuario'];
$idRecibo = $_REQUEST['id_recibo'];

$conn->setTable("tb_recibo");
$conn->setFields("*");
$qrRecibo = $conn->getDados("WHERE idRecibo = $idRecibo");
$dadosRecibo = mysql_fetch_assoc($qrRecibo);

$recebedor = mb_strtoupper($dadosRecibo['rec_nome'], 'UTF-8');
$valor = $dadosRecibo['rec_valor'];
$referencia = mb_strtoupper($dadosRecibo['rec_referencia']);
$congregacao = $dadosRecibo['rec_idCongregacao'];
//$dataRecibo = '31/10/2020';
$dataRecibo = date("d/m/Y", strtotime($dadosRecibo['rec_create_time']));
if($dadosRecibo['rec_cpf_cnpj']==NULL || $dadosRecibo['rec_cpf_cnpj']==''){
	$cpf = '';
}else{
	$cpf = $dadosRecibo['rec_cpf_cnpj'];
}
$valor = str_replace(",", ".", $valor);
$valorExtenso = "(".extenso($valor).")";


$descricao = "Recebi(emos) da @@IGREJA_NOME_MAI@@ a importância de R$ ".number_format($valor, 2, ',','.')." ".$valorExtenso.", correspondente a ".mb_strtoupper($referencia, "UTF-8").".";

class PDF extends tFPDF {
	function Footer(){
		$this->SetY(1);
	}
}

$pdf = new PDF('P', 'cm', 'A4');
$pdf->SetMargins(0.3,1,0.3);
$pdf->AddFont('Calibri','','calibri.ttf',true);
$pdf->AddFont('Calibri','N','calibrib.ttf',true);
$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
$pdf->SetTitle('Recibo '.$idRecibo, true);

$pdf->AddPage();
//$pdf->Image('../img/commom/bg-recibo.png', 0, 0, $pdf->w, $pdf->h);

$y = 2.55;
$x = $pdf->GetX();

include("../commom/HeaderRelatorios.php");

$pdf->Ln(.75);
$pdf->SetFont('Calibri','N',20);
$pdf->Cell(20.5, 0.7, 'RECIBO', 0, 1, 'C');

$pdf->SetFillColor(220,220,220);

$pdf->Ln(0.5);
$pdf->SetFont('Calibri','N',14);
$pdf->Cell(5.75,0.8, 'Nº', 0,0,'R');
$pdf->SetFont('Calibri','',14);
$pdf->Cell(3.6,0.8,str_pad($idRecibo, 4, "0", STR_PAD_LEFT),0,0,'R', 1);
$pdf->SetFont('Calibri','N',14);
$pdf->Cell(5,0.8, 'VALOR', 0,0,'R');
$pdf->SetFont('Calibri','',14);
$pdf->Cell(4.7,0.8, "R$ ".number_format($valor,2,',','.'),0,1,'R', 1);

$pdf->SetFont('Calibri','',13);
$pdf->Ln(0.2);
$pdf->Cell(2.8,0.6, '', 0,0,'C');
$pdf->MultiCell(16.3,0.5,'    '.$descricao, 0,'J');

$pdf->Ln(-0.05);
$pdf->SetFont('Calibri','',13);
$pdf->Cell(2.8,0.6, '', 0,0,'C');
$pdf->Cell(10,0.6, "Para clareza, firmo(amos) o presente",0,1,'L');

$pdf->Ln(-0.4);
$pdf->SetFont('Calibri','N',13);
$pdf->Cell(15,0.6, '', 0,0,'C');
$pdf->Cell(4.2,0.6, "@@CIDADE_UF@@, ".$dataRecibo,0,1,'R');

$pdf->SetFont('Calibri','N',14);
$pdf->Cell(5.75,0.6, 'NOME', 0,0,'R');
$pdf->SetFont('Calibri','',14);
$pdf->MultiCell(13.35,0.6,$recebedor, 0,'L');

$pdf->Ln(0.75);
$pdf->SetFont('Calibri','N',14);
$pdf->Cell(5.75,0.6, 'ASSINATURA', 0,0,'R');
$pdf->Cell(13.35,0.6, "","B",1,'R');

$pdf->Ln(0.5);
$pdf->Cell(5.75,0.6, 'CPF/CNPJ', 0,0,'R');
$pdf->SetFont('Calibri','',14);
$pdf->Cell(6,0.6, $cpf,"B",0,'L');
$pdf->SetFont('Calibri','',10);
$pdf->Cell(7.45,0.6, "1ª Via - Tesouraria",0,1,'R');

$pdf->Cell(20.5, 0.7, '', "B", 1, 'C');

//segunda via
$y2 = $pdf->GetY();
$pdf->Image('../img/commom/logo-relatorio.png', $x+0.8, $y2+0.35, 2.75, 2.8);
include("../commom/HeaderRelatorios.php");

$pdf->Ln(.75);
$pdf->SetFont('Calibri','N',20);
$pdf->Cell(20.5, 0.7, 'RECIBO', 0, 1, 'C');

$pdf->Ln(0.5);
$pdf->SetFont('Calibri','N',14);
$pdf->Cell(5.75,0.8, 'Nº', 0,0,'R');
$pdf->SetFont('Calibri','',14);
$pdf->Cell(3.6,0.8,str_pad($idRecibo, 4, "0", STR_PAD_LEFT),0,0,'R', 1);
$pdf->SetFont('Calibri','N',14);
$pdf->Cell(5,0.8, 'VALOR', 0,0,'R');
$pdf->SetFont('Calibri','',14);
$pdf->Cell(4.7,0.8, "R$ ".number_format($valor,2,',','.'),0,1,'R', 1);

$pdf->SetFont('Calibri','',13);
$pdf->Ln(0.2);
$pdf->Cell(2.8,0.6, '', 0,0,'C');
$pdf->MultiCell(16.3,0.5,'    '.$descricao, 0,'J');

$pdf->Ln(-0.05);
$pdf->SetFont('Calibri','',13);
$pdf->Cell(2.8,0.6, '', 0,0,'C');
$pdf->Cell(10,0.6, "Para clareza, firmo(amos) o presente",0,1,'L');

$pdf->Ln(-0.4);
$pdf->SetFont('Calibri','N',13);
$pdf->Cell(15,0.6, '', 0,0,'C');
$pdf->Cell(4.2,0.6, "@@CIDADE_UF@@, ".$dataRecibo,0,1,'R');

$pdf->SetFont('Calibri','N',14);
$pdf->Cell(5.75,0.6, 'NOME', 0,0,'R');
$pdf->SetFont('Calibri','',14);
$pdf->MultiCell(13.35,0.6,$recebedor, 0,'L');

$pdf->Ln(0.75);
$pdf->SetFont('Calibri','N',14);
$pdf->Cell(5.75,0.6, 'ASSINATURA', 0,0,'R');
$pdf->Cell(13.35,0.6, "","B",1,'R');

$pdf->Ln(0.5);
$pdf->Cell(5.75,0.6, 'CPF/CNPJ', 0,0,'R');
$pdf->SetFont('Calibri','',14);
$pdf->Cell(6,0.6, $cpf,"B",0,'L');
$pdf->SetFont('Calibri','',10);
$pdf->Cell(7.45,0.6, "2ª Via - Recebedor",0,1,'R');

$pdf->Output();
?>