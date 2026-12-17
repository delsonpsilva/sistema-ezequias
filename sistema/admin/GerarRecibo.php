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

$arrayReferencia = array('1' => 'Auxílio Pastoral', '2' => 'Auxílio Obreiro', '3' => 'Auxílio Tesoureiro', '4' => 'Auxílio Secretário', '5' => 'Auxílio Zelador', '6' => 'Auxílio Viúva de Pastor', '7' => 'Auxílio Saúde');
$arrayMeses = array('01' => 'Janeiro', '02' => 'Fevereiro', '03' => 'Março', '04' => 'Abril', '05' => 'Maio', '06' => 'Junho', '07' => 'Julho', '08' => 'Agosto', '09' => 'Setembro', '10' => 'Outubro', '11' => 'Novembro', '12' => 'Dezembro');

//setlocale(LC_TIME, 'pt_BR', 'pt_BR.utf-8', 'portuguese');
date_default_timezone_set('America/Sao_Paulo');
/*if(date("m") == 1){
  $dataReferencia = $arrayMeses[12]."/".date("Y");
}else{
  $dataReferencia = $arrayMeses[date("m")-1]."/".date("Y");
}*/
$mesAtual = date("m");
$dataReferencia = $arrayMeses[$mesAtual]."/".date("Y");

$dataAtual = date("d/m/Y");

$conn = new ManipulaDados();

$idPagamento = addslashes($_REQUEST['id']);

$conn->setTable("tb_folha_pagamento INNER JOIN tb_membro ON(idMembro = fp_idMembro)");
$conn->SetFields("mem_nome, mem_cpf, idPessoa, fp_idMembro, fp_funcao, fp_valor");
$qrPag = $conn->getDados("WHERE idPessoa = $idPagamento");
$dadosPag = mysql_fetch_assoc($qrPag);

$valor = number_format($dadosPag['fp_valor'],2,',','.');
$valorExtenso = "(".extenso($dadosPag['fp_valor']).")";
$recebedor = $dadosPag['mem_nome'];
$cpf = Mask("###.###.###-##", $dadosPag['mem_cpf']);

$descricao = "Recebi da @@IGREJA_NOME_MAI@@ a importância de R$ ".$valor." ".$valorExtenso.", correspondente a ".$arrayReferencia[$dadosPag['fp_funcao']].", referente ao mês de ".$dataReferencia.".";

$lenghtDescricao = strlen($descricao);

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
$pdf->SetTitle('Recibo', true);

$pdf->AddPage();
//$pdf->Image('../img/commom/bg-recibo.png', 0, 0, $pdf->GetPageWidth(), $pdf->GetPageHeight());

$y = 2.55;
$x = $pdf->GetX();

include("../commom/HeaderRelatorios.php");

$pdf->SetFont('Calibri','N',20);
$pdf->Cell(20.5, 0.7, 'RECIBO', 0, 1, 'C');

$pdf->SetFillColor(220,220,220);

$pdf->Ln(0.5);
$pdf->SetFont('Calibri','N',14);
$pdf->Cell(5.75,0.8, 'Nº', 0,0,'R');
$pdf->SetFont('Calibri','',14);
$pdf->Cell(3.6,0.8,str_pad($idPagamento, 3, "0", STR_PAD_LEFT),0,0,'R',1);
$pdf->SetFont('Calibri','N',14);
$pdf->Cell(5,0.8, 'VALOR', 0,0,'R');
$pdf->SetFont('Calibri','',14);
$pdf->Cell(4.7,0.8, "R$ ".$valor,0,1,'R',1)	;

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
$pdf->Cell(4.2,0.6, "@@CIDADE_UF@@, ".$dataAtual,0,1,'R');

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
$pdf->Cell(3.6,0.8,str_pad($idPagamento, 3, "0", STR_PAD_LEFT),0,0,'R',1);
$pdf->SetFont('Calibri','N',14);
$pdf->Cell(5,0.8, 'VALOR', 0,0,'R');
$pdf->SetFont('Calibri','',14);
$pdf->Cell(4.7,0.8, "R$ ".$valor,0,1,'R',1);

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
$pdf->Cell(4.2,0.6, "@@CIDADE_UF@@, ".$dataAtual,0,1,'R');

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
$pdf->Cell(7.45,0.6, "2ª Via - Recebedor",0,1,'R');;

$pdf->Output("Recibo de Pagamento - ".$idPagamento.' '.utf8_decode($recebedor).".pdf", "I");
?>