<?php require_once __DIR__.'/../_guarda.php'; ?><?php
header("Content-type: text/html; charset=utf-8");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(3);

require("../commom/tfpdf.php");
require('../bd/ManipulaDados.php');
require('../bd/utils.php');
require('../conf.php');

$idMembro = $_REQUEST['idMembroSelecionado'];
//$emissao = "01/01/2021";
$emissao = date("d/m/Y");
$validade = "31/12/2022";

date_default_timezone_set("America/Fortaleza");
$dataOcorrencia = date("Y-m-d");
$idUser = $_SESSION['idUsuario'];

$conn = new ManipulaDados();

$conn->setTable("tb_membro INNER JOIN tb_complemento ON(idMembro = comp_idMembro) INNER JOIN tb_congregacao ON(comp_congregacao = idCongregacao)");
$conn->setFields("mem_cpf, mem_foto, mem_nome, cong_nome, comp_estadoCivil, idMembro, mem_nascimento, comp_pai, comp_mae, comp_naturalidade, comp_dataBatismo, mem_rg, mem_emissorRg, mem_sexo, mem_hash");
$qrMembro = $conn->getDados("WHERE idMembro = $idMembro");

$resultado = mysql_fetch_assoc($qrMembro);

$cpfMembro = Mask("###.###.###-##", $resultado['mem_cpf']);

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

$fpdf->SetTitle('Geração de Carteirinha', true);


$fpdf->AddPage();
$fpdf->Image('../img/commom/bg-carteirinha-single.png', 0, 0, $fpdf->GetPageWidth());
$y = 1.85;
$x = $fpdf->GetX();

if(file_exists('../'.$resultado['mem_foto'])){
	$fpdf->Cell(1, 0.5,$fpdf->Image('../'.$resultado['mem_foto'], $x-0.45, $y, 2.25, 3.05), 0, 0, 'L');
}

require_once(__DIR__.'/../commom/qrcode.php'); qr_desenhar($fpdf, qr_url_validacao($resultado['mem_hash']), $x+9.15, $y-1.4  , 1.85);

$fpdf->Ln(0.8);
$fpdf->SetFont('Calibri','',9);
$fpdf->Cell(2, 0.5, '', 0, 0, 'C');
$fpdf->Cell(5.75, 0.45,mb_strtoupper($resultado['mem_nome'], 'UTF-8'), 0, 0, 'C');

$fpdf->Ln(0.7);
$fpdf->Cell(2, 0.5, '', 0, 0, 'C');
$fpdf->Cell(5.75, 0.45,mb_strtoupper($resultado['cong_nome'], 'UTF-8'), 0, 0, 'C');

$fpdf->Ln(0.7);
$fpdf->Cell(2, 0.5, '', 0, 0, 'C');
if($resultado['mem_sexo'] == '2'){
  $fpdf->Cell(2.8, 0.5,mb_strtoupper(substr($resultado['comp_estadoCivil'],0,-1).'a', 'UTF-8'), 0, 0, 'C');
}else{
  $fpdf->Cell(2.8, 0.5,mb_strtoupper($resultado['comp_estadoCivil'], 'UTF-8'), 0, 0, 'C');
}
$fpdf->Cell(0.15, 0.5, '', 0, 0, 'C');
$fpdf->Cell(2.8, 0.5,mb_strtoupper($dadosCargo['cargo_valor'], 'UTF-8'), 0, 0, 'C');

$fpdf->Ln(0.7);
$fpdf->Cell(2, 0.5, '', 0, 0, 'C');
$fpdf->Cell(2.8, 0.5, $resultado['idMembro'], 0, 0, 'C');
$fpdf->Cell(0.15, 0.5, '', 0, 0, 'C');
$fpdf->Cell(2.8, 0.5,FormatDate($resultado['mem_nascimento']), 0, 0, 'C');

$fpdf->Ln(0.7);
$fpdf->Cell(2, 0.5, '', 0, 0, 'C');
$fpdf->Cell(2.8, 0.5,$emissao, 0, 0, 'C');
$fpdf->Cell(0.15, 0.5, '', 0, 0, 'C');
$fpdf->Cell(2.8, 0.5,$validade, 0, 0, 'C');
$fpdf->Ln(0.75);

$fpdf->Ln(-3.7655);

$fpdf->SetFont('Calibri','',8.5);
$fpdf->Cell(11.5, 0.5, '', 0, 0, 'C');
$fpdf->Cell(5.8, 0.5,mb_strtoupper($resultado['comp_pai'], 'UTF-8'), 0, 0, 'C');

$fpdf->Ln(0.725);
$fpdf->Cell(11.5, 0.7, '', 0, 0, 'C');
$fpdf->Cell(5.8, 0.5,mb_strtoupper($resultado['comp_mae'], 'UTF-8'), 0, 0, 'C');

$fpdf->Ln(0.7);
$fpdf->Cell(11.5, 0.7, '', 0, 0, 'C');
$fpdf->Cell(3.4, 0.5,mb_strtoupper($resultado['comp_naturalidade'], 'UTF-8'), 0, 0, 'C');
$fpdf->Cell(0.1, 0.7, '', 0, 0, 'C');
if(ValidaDate($resultado['comp_dataBatismo'])){
  $fpdf->Cell(2.3, 0.5,FormatDate($resultado['comp_dataBatismo']), 0, 0, 'C');
}else{
  $fpdf->Cell(2.3, 0.5," - ", 0, 0, 'C');
}

$fpdf->Ln(0.675);
$fpdf->Cell(11.5, 0.7, '', 0, 0, 'C');
$fpdf->Cell(3.4, 0.5,$resultado['mem_rg'].'  '.@$resultado['mem_emissorRg'], 0, 0, 'C');
$fpdf->Cell(0.1, 0.7, '', 0, 0, 'C');
$fpdf->Cell(2.3, 0.5,$cpfMembro, 0, 0, 'C');

$fpdf->Ln(5.225);

$y = $y + 7.5325;

$titulo = "Emissão de Cartão de Membro";
$descricao = "N/D";

$conn->setTable("tb_ocorrencia");
$conn->setFields("oc_idMembro, oc_titulo, oc_descricao, oc_data, oc_idUsuario");
$conn->setDados("$idMembro, '$titulo', '$descricao', '$dataOcorrencia', $idUser");
$conn->insert();

$fpdf->Output();
?>