<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(2);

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
$arrayMeses = array(1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro');

setlocale(LC_TIME, 'pt_BR', 'pt_BR.utf-8', 'portuguese');
date_default_timezone_set('America/Sao_Paulo');
//$dataReferencia = ucfirst(strftime('%B/%Y', strtotime('last month')));
$dataReferencia = $arrayMeses[date("m")-1]."/".date("Y");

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

$fpdf = new PDF('P', 'cm', 'A4');
$fpdf->SetMargins(0.3,1,0.3);
$fpdf->AddFont('Calibri','','calibri.ttf',true);
$fpdf->AddFont('Calibri','N','calibrib.ttf',true);

$fpdf->AddPage();
$fpdf->Image('../img/commom/bg-recibo.png', 0, 0, $fpdf->GetPageWidth(), $fpdf->GetPageHeight());
$fpdf->SetTitle('Recibo', true);

$fpdf->SetFont('Calibri','',13);

$fpdf->Ln(5.7);
$fpdf->Cell(5.75,0.6, '', 0,0,'C');
$fpdf->Cell(3.6,0.65,str_pad($idPagamento, 3, "0", STR_PAD_LEFT),0,0,'R');
$fpdf->Cell(5.5,0.6, '', 0,0,'C');
$fpdf->Cell(4.2,0.6, "R$ ".$valor,0,1,'R')	;
$fpdf->Ln(0.2);
$fpdf->Cell(2.8,0.6, '', 0,0,'C');
$fpdf->MultiCell(16.3,0.6,$descricao, 0,'J');

if($lenghtDescricao <= 165){
	$fpdf->Ln(1.2);
}else{
	$fpdf->Ln(0.6);
}
$fpdf->SetFont('Calibri','N',13);
$fpdf->Cell(15,0.6, '', 0,0,'C');
$fpdf->Cell(4.2,0.6, "@@CIDADE_UF@@, ".$dataAtual,0,1,'R');

$fpdf->Ln(0.35);
$fpdf->SetFont('Calibri','',14);
$fpdf->Cell(5.75,0.6, '', 0,0,'C');
$fpdf->MultiCell(13.35,0.6,$recebedor, 0,'L');

$fpdf->Ln(2);
$fpdf->SetFont('Calibri','',14);
$fpdf->Cell(5.75,0.6, '', 0,0,'C');
$fpdf->Cell(4.2,0.6, $cpf,0,1,'L');

//segunda via

$fpdf->Ln(5.25);
$fpdf->Cell(5.75,0.6, '', 0,0,'C');
$fpdf->Cell(3.6,0.65,str_pad($idPagamento, 3, "0", STR_PAD_LEFT),0,0,'R');
$fpdf->Cell(5.5,0.6, '', 0,0,'C');
$fpdf->Cell(4.2,0.6, "R$ ".$valor,0,1,'R');
$fpdf->Ln(0.2);
$fpdf->Cell(2.8,0.6, '', 0,0,'C');
$fpdf->MultiCell(16.3,0.6,$descricao, 0,'J');

$fpdf->Ln(0.6);
$fpdf->SetFont('Calibri','N',13);
$fpdf->Cell(15,0.6, '', 0,0,'C');
$fpdf->Cell(4.2,0.6, "@@CIDADE_UF@@, ".$dataAtual,0,1,'R');

$fpdf->Ln(0.83);
$fpdf->SetFont('Calibri','',14);
$fpdf->Cell(5.75,0.6, '', 0,0,'C');
$fpdf->MultiCell(13.35,0.6,$recebedor, 0,'L');

$fpdf->Ln(2);
$fpdf->SetFont('Calibri','',14);
$fpdf->Cell(5.75,0.6, '', 0,0,'C');
$fpdf->Cell(4.2,0.6, $cpf,0,1,'L');

$fpdf->Output();
?>