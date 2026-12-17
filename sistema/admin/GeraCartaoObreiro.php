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

$fpdf->SetTitle('Emissão de Cartão de Obreiro', true);

$fpdf->AddPage();
$fpdf->Image('../img/commom/bg-obreiro.png', 0, 0, $fpdf->GetPageWidth());
$y = 1.4525;
$x = $fpdf->GetX();

if(isset($resultado['mem_cpf']) AND $resultado['mem_cpf']!=''){
  $cpfMembro = Mask("###.###.###-##", $resultado['mem_cpf']);
}else{
  $cpfMembro = '';
}
if(file_exists('../'.$resultado['mem_foto']) AND $resultado['mem_foto'] != ''){
  $fpdf->Cell(1, 0.5,$fpdf->Image('../'.$resultado['mem_foto'], $x+0.0575, $y, 2.565, 3.33), 0, 0, 'L');
}

require_once(__DIR__.'/../commom/qrcode.php'); qr_desenhar($fpdf, qr_url_validacao($resultado['mem_hash']), $x+9.32, $y-0.445  , 2.4);

$countNome = mb_strlen($resultado['mem_nome'], "UTF-8");
if($countNome <= 27){
  $fpdf->Ln(1.495);
}else{
  $fpdf->Ln(1.3);
}
$fpdf->SetFont('Corporate','',9.5);
$fpdf->Cell(2.75, 0.5, '', 0, 0, 'C');
$fpdf->MultiCell(5.55, 0.45,mb_strtoupper($resultado['mem_nome'], 'UTF-8'), 0, 'C');

$fpdf->SetFont('Corporate','',8);
if($countNome <= 27){
  $fpdf->Ln(0.455);
}else{
  $fpdf->Ln(0.2);
}
$fpdf->Cell(2.75, 0.5, '', 0, 0, 'L');
$fpdf->Cell(2.725, 0.5,mb_strtoupper(@$dadosCargo['cargo_valor'], 'UTF-8'), 0, 0, 'L');
$fpdf->Cell(2.675, 0.5,mb_strtoupper($resultado['comp_estadoCivil'], 'UTF-8'), 0, 0, 'R');

$fpdf->Ln(0.655);
$fpdf->Cell(2.75, 0.5, '', 0, 0, 'C');
$fpdf->Cell(2.725, 0.45,mb_strtoupper($resultado['cong_nome'], 'UTF-8'), 0, 0, 'L');
if(ValidaDate($resultado['comp_dataBatismo'])){
  $fpdf->Cell(2.675, 0.45,FormatDate($resultado['comp_dataBatismo']), 0, 0, 'R');
}else{
  $fpdf->Cell(2.675, 0.45,"-", 0, 0, 'R');
}

$fpdf->Ln(-2);

$fpdf->SetFont('Corporate','',7.5);
$fpdf->Cell(11.925, 0.5, '', 0, 0, 'C');
$fpdf->Cell(5.65, 0.5,mb_strtoupper($resultado['comp_pai'], 'UTF-8'), 0, 0, 'L');

$fpdf->Ln(0.55);
$fpdf->Cell(11.925, 0.7, '', 0, 0, 'C');
$fpdf->Cell(5.65, 0.5,mb_strtoupper($resultado['comp_mae'], 'UTF-8'), 0, 0, 'L');

$fpdf->SetFont('Corporate','',7);
$fpdf->Ln(0.55);
$fpdf->Cell(11.925, 0.7, '', 0, 0, 'C');
$fpdf->Cell(2.725, 0.5,mb_strtoupper($resultado['comp_naturalidade'], 'UTF-8'), 0, 0, 'L');
if(ValidaDate($resultado['comp_dataBatismo'])){
  $fpdf->Cell(2.7, 0.5,FormatDate($resultado['mem_nascimento']), 0, 0, 'R');
}else{
  $fpdf->Cell(2.7, 0.5," - ", 0, 0, 'R');
}

$fpdf->Ln(0.55);
$fpdf->Cell(11.925, 0.7, '', 0, 0, 'C');
$fpdf->Cell(2.725, 0.5,$cpfMembro, 0, 0, 'L');
$fpdf->Cell(2.7, 0.5,str_pad($resultado['idMembro'], 4, 0, STR_PAD_LEFT), 0, 0, 'R');
$fpdf->Ln(5.225);

$titulo = "Emissão de Cartão de Obreiro";
$descricao = "N/D";

$conn->setTable("tb_ocorrencia");
$conn->setFields("oc_idMembro, oc_titulo, oc_descricao, oc_data, oc_idUsuario");
$conn->setDados("$idMembro, '$titulo', '$descricao', '$dataOcorrencia', $idUser");
//$conn->insert();

$fpdf->Output('Carteira de Obreiro - '.$resultado['mem_nome'].'.pdf', 'I');
?>