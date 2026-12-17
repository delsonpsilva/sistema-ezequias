<?php require_once __DIR__.'/../_guarda.php'; ?><?php
header("Content-type: text/html; charset=utf-8");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);

require("../commom/tfpdf.php");
require('../bd/ManipulaDados.php');
require('../bd/utils.php');
require('../conf.php');

date_default_timezone_set("America/Fortaleza");
$dataAtual = date("Y-m-d H:i:s");
$idMembro = $_REQUEST['idMembroSelecionado'];
//$emissao = "01/01/2021";
$emissao = date("d/m/Y");
$validade = date('d/m/Y', strtotime('+3 year', strtotime($dataAtual)));

$dataOcorrencia = date("Y-m-d");
$idUser = $_SESSION['idUsuario'];

$conn = new ManipulaDados();

$conn->setTable("tb_membro INNER JOIN tb_complemento ON(idMembro = comp_idMembro) INNER JOIN tb_congregacao ON(comp_congregacao = idCongregacao)");
$conn->setFields("mem_cpf, mem_foto, mem_nome, cong_nome, comp_estadoCivil, idMembro, mem_nascimento, comp_pai, comp_mae, comp_naturalidade, comp_dataBatismo, mem_rg, mem_emissorRg, mem_sexo, mem_hash");
$qrMembro = $conn->getDados("WHERE idMembro = $idMembro");

$resultado = mysql_fetch_assoc($qrMembro);

$conn->setTable("tb_cargo");
$conn->setFields("*");
$qrCargoE = $conn->getDados("WHERE cargo_idMembro = $idMembro AND cargo_tipo = 1 ORDER BY idCargo DESC LIMIT 1 ");
$dadosCargo = mysql_fetch_assoc($qrCargoE);

class PDF extends tFPDF {
	function Footer(){
		$this->SetY(-6);
	}
}
$fpdf = new PDF('P', 'cm', 'A4');
$fpdf->SetAutoPageBreak(false);

$fpdf->AddFont('Cambria','','Cambria.ttf',true);
$fpdf->AddFont('Cambria','N','cambria_b.ttf',true);
$fpdf->AddFont('Calibri','','calibri.ttf',true);
$fpdf->AddFont('Calibri','N','calibrib.ttf',true);
$fpdf->AddFont('Calibri','N','calibrib.ttf',true);
$fpdf->AddFont('Corporate','','corporateb.ttf',true);

$fpdf->SetTitle('Geração de Carteirinha', true);

$fpdf->AddPage();
$fpdf->Image('../img/commom/bg-membro.png', 0, 0, $fpdf->GetPageWidth());
$y = 2.4995;
$x = $fpdf->GetX();


if(file_exists('../'.$resultado['mem_foto']) AND $resultado['mem_foto'] != ''){
	$fpdf->Cell(1, 0.5,$fpdf->Image('../'.$resultado['mem_foto'], $x-0.555, $y,2.225, 2.65), 0, 0, 'L');
}

$countNome = mb_strlen($resultado['mem_nome'], "UTF-8");
$fpdf->Ln(1.85);

$fpdf->SetFont('Corporate','',8);
if($countNome < 29){
	$fpdf->SetFont('Corporate','',9.5);
}else{
	$fpdf->SetFont('Corporate','',7);
}
$fpdf->Cell(1.75, 0.5, '', 0, 0, 'C');
$fpdf->MultiCell(6.75, 0.425,mb_strtoupper($resultado['mem_nome'], 'UTF-8'), 0, 'C');

$fpdf->SetFont('Corporate','',9.5);
/*$fpdf->Ln(0.655);
$fpdf->Cell(2.75, 0.5, '', 0, 0, 'C');
$fpdf->Cell(2.725, 0.45,mb_strtoupper($resultado['cong_nome'], 'UTF-8'), 0, 0, 'L');*/
$fpdf->Ln(0.4);
$fpdf->Cell(1.75, 0.5, '', 0, 0, 'C');
if(ValidaDate($resultado['mem_nascimento'])){
	$fpdf->Cell(3.15, 0.45,FormatDate($resultado['mem_nascimento']), 0, 0, 'C');
}else{
	$fpdf->Cell(3.15, 0.45,"-", 0, 0, 'C');
}
$fpdf->Cell(0.5, 0.5, '', 0, 0, 'C');
if(ValidaDate($resultado['comp_dataBatismo'])){
	$fpdf->Cell(3.15, 0.5,FormatDate($resultado['comp_dataBatismo']), 0, 0, 'C');
}else{
	$fpdf->Cell(3.15, 0.5," - ", 0, 0, 'C');
}

$fpdf->Ln(0.9);
$fpdf->Cell(1.75, 0.5, '', 0, 0, 'L');
$fpdf->Cell(3.15, 0.5,mb_strtoupper($dadosCargo['cargo_valor'], 'UTF-8'), 0, 0, 'C');

$titulo = "Emissão de Cartão de Membro";
$descricao = "N/D";

$conn->setTable("tb_ocorrencia");
$conn->setFields("oc_idMembro, oc_titulo, oc_descricao, oc_data, oc_idUsuario");
$conn->setDados("$idMembro, '$titulo', '$descricao', '$dataOcorrencia', $idUser");
//$conn->insert();

$fpdf->Output('Carteira de Membro - '.$resultado['mem_nome'].'.pdf', 'I');
?>