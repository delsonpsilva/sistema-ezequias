<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(2);
header("Content-type: text/html; charset=utf-8");

require("../commom/tfpdf_cupom.php");
require('../bd/ManipulaDados.php');
require('../bd/extenso.php');

$conn = new ManipulaDados();

$idCongregacao = addslashes($_REQUEST['congregacao']);
$idCaixa = addslashes($_REQUEST['caixa']);
$numeroInicial = addslashes($_REQUEST['numeroInicial']);
$numeroFinal = addslashes($_REQUEST['numeroFinal']);

$conn->setTable("tb_congregacao");
$conn->SetFields("cong_nome");
$qrCong = $conn->getDados("WHERE idCongregacao = $idCongregacao");
$dadosCong = mysql_fetch_assoc($qrCong);

$nomeCongregacao = $dadosCong['cong_nome'];

$arrayCaixa = array('1' => 'Igreja', '2' => 'CEADEP', '3' => 'Radio', '4' => 'SEMEAPI');

$conn->setTable("tb_entrada INNER JOIN tb_codigo_entrada ON (ent_idOperacao = codE_numero) INNER JOIN tb_usuario ON(ent_idUsuario = idUsuario)");
$conn->SetFields("*");
if($idCaixa == 0){
	$qrEntrada = $conn->getDados("WHERE idEntrada >= $numeroInicial AND idEntrada <= $numeroFinal AND ent_idCongregacao = $idCongregacao");
}else{
	$qrEntrada = $conn->getDados("WHERE idEntrada >= $numeroInicial AND idEntrada <= $numeroFinal AND ent_idCaixa = $idCaixa AND ent_idCongregacao = $idCongregacao");
}

class PDF extends tFPDF {
	function Footer(){
		$this->SetY(1);
	}
}

$fpdf = new PDF('P', 'cm', array(28,8));
$fpdf->SetMargins(0.3,1,0.3);
$fpdf->AddFont('Cambria','','Cambria.ttf',true);
$fpdf->AddFont('Cambria','N','cambria_b.ttf',true);

while($dadosEntrada = mysql_fetch_assoc($qrEntrada)){

	$data = $dadosEntrada['ent_data'];
	$codigoOperacao = $dadosEntrada['ent_idOperacao'];
	$descricaoCodigo = $dadosEntrada['codE_descricao'];
	$valor = number_format($dadosEntrada['ent_valor'],2,',','.');
	$valorExtenso = extenso($dadosEntrada['ent_valor']);
	$idCaixa = $dadosEntrada['ent_idCaixa'];
	$idMembro = str_pad($dadosEntrada['ent_idMembro'], 4, '0', STR_PAD_LEFT);
	$nome = $dadosEntrada['ent_nomeContribuinte'];
	$idOP = $dadosEntrada['idEntrada'];
	$nomeUsuario = $dadosEntrada['usu_nome'];

	$fpdf->AddPage();
	$fpdf->SetTitle('Cupom', true);

	$fpdf->SetFont('Cambria','',9.5);

	include("../commom/HeaderCupom.php");

	//dados igreja 
	$fpdf->Cell(1, 0.4,str_pad($idCongregacao, 4, "0", STR_PAD_LEFT), 0,0,'L');
	$fpdf->Cell(4.5, 0.4,$nomeCongregacao, 0,0,'L');
	$fpdf->Cell(1.2, 0.4,date("d/m/Y",strtotime($data)), 0,1,'R');
	//dados categoria operação
	$fpdf->Cell(3, 0.4,$codigoOperacao, 0,0,'L');
	$fpdf->Cell(4.3, 0.4,$descricaoCodigo, 0,1,'L');
	//valor pago
	$fpdf->Cell(3, 0.4,'Caixa: '.$arrayCaixa[$idCaixa], 0,0,'L');
	$fpdf->Cell(3.7, 0.4,"R$ ".$valor, 0,1,'R');
	//dados membro
	$fpdf->Ln(0.1);
	$fpdf->Cell(2, 0.4,$idMembro, 0,0,'L');
	$fpdf->MultiCell(4.7, 0.4,$nome, 0,'L');
	//confirmação
	//dados membro
	//$fpdf->SetFont('Cambria','',11);
	$fpdf->Ln(0.7);
	$fpdf->MultiCell(6.7,0.6,"    Recebemos a importância supra no valor de ".$valor." (".$valorExtenso.") de ".$nome.", referente a ".$descricaoCodigo, 0,'L');

	//assinatura e rodapé
	//$fpdf->SetFont('Cambria','',11.5);
	$fpdf->Ln(0.7);
	$fpdf->Cell(6.7, 0.3,'___________________________________________________', 0,1,'C');
	$fpdf->Cell(6.7, 0.6,'Assinatura Tesoureiro', 0,1,'C');

	$fpdf->Cell(6.7, 0.6,'Tesoureiro: '.$nomeUsuario, 0,1,'L');
	$fpdf->SetFont('Cambria','',7.5);
	$fpdf->Cell(6.7, 0.6,'Ml 3.10 - Trazei todos os dízimos a Casa do Senhor', 0,1,'L');
	$fpdf->SetFont('Cambria','',9.5);
	$fpdf->Cell(3, 0.6,'Controle: '.str_pad($idOP,4,"0",STR_PAD_LEFT), 0,0,'L');
	$fpdf->Cell(3.5, 0.6,'1ª Via - Tesouraria', 0,1,'R');
	//divisão do cupom
	$fpdf->Ln(0.4);
	$fpdf->Cell(6.7, 0.4,'_________________________________________________________________________________', 0,1,'C');
	$fpdf->Ln(0.4);
	
	//2ª via

	//$fpdf->SetFont('Cambria','',13);
	//cabeçalho
	include("../commom/HeaderCupom.php");
	//$fpdf->SetFont('Cambria','',11.5);
	//dados igreja 
	$fpdf->Cell(1, 0.4,str_pad($idCongregacao, 4, "0", STR_PAD_LEFT), 0,0,'L');
	$fpdf->Cell(4.5, 0.4,$nomeCongregacao, 0,0,'L');
	$fpdf->Cell(1.2, 0.4,date("d/m/Y",strtotime($data)), 0,1,'R');
	//dados categoria operação
	$fpdf->Cell(3, 0.4,$codigoOperacao, 0,0,'L');
	$fpdf->Cell(3.3, 0.4,$descricaoCodigo, 0,1,'L');
	//valor pago
	$fpdf->Cell(3, 0.4,'Caixa: '.$arrayCaixa[$idCaixa], 0,0,'L');
	$fpdf->Cell(3.7, 0.4,"R$ ".$valor, 0,1,'R');
	//dados membro
	$fpdf->Ln(0.1);
	$fpdf->Cell(2, 0.4,$idMembro, 0,0,'L');
	$fpdf->MultiCell(4.7, 0.4,$nome, 0,'L');
	//confirmação
	//dados membro
	//$fpdf->SetFont('Cambria','',11);
	$fpdf->Ln(0.7);
	$fpdf->MultiCell(6.7,0.6,"    Recebemos a importância supra no valor de ".$valor." (".$valorExtenso.") de ".$nome.", referente a ".$descricaoCodigo, 0,'L');
	//assinatura e rodapé
	//$fpdf->SetFont('Cambria','',11.5);
	$fpdf->Ln(0.5);
	$fpdf->Cell(6.7, 0.3,'___________________________________________________', 0,1,'C');
	$fpdf->Cell(6.7, 0.6,'Assinatura Tesoureiro', 0,1,'C');

	$fpdf->Cell(6.7, 0.6,'Tesoureiro: '.$nomeUsuario, 0,1,'L');
	$fpdf->SetFont('Cambria','',7.5);
	$fpdf->Cell(6, 0.6,'Ml 3.10 - Trazei todos os dízimos a Casa do Senhor', 0,1,'L');
	$fpdf->SetFont('Cambria','',9.5);
	$fpdf->Cell(3.5, 0.6,'Controle: '.str_pad($idOP,4,"0",STR_PAD_LEFT), 0,0,'L');
	$fpdf->Cell(3, 0.6,'2ª Via - Contribuinte', 0,1,'R');
	$fpdf->Ln(1.5);
	$fpdf->Cell(6.7, 0.3,'___________________________________________________', 0,1,'C');
}

$fpdf->Output();
?>