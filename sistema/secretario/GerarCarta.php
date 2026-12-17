<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(3);
header("Content-type: text/html; charset=utf-8");

require("../commom/tfpdf.php");
require('../bd/ManipulaDados.php');
require('../bd/utils.php');

$arrayMeses = array('01' => 'Janeiro', '02' => 'Fevereiro' , '03' => 'Março' , '04' => 'Abril' , '05' => 'Maio', '06' =>'Junho' , '07' =>'Julho' , '08' =>'Agosto' , '09' =>'Setembro' , '10' =>'Outubro' , '11' =>'Novembro' , '12' =>'Dezembro');

$dataAtual = date('Y-m-d');
setlocale(LC_TIME, 'pt_BR', 'pt_BR.utf-8', 'pt_BR.utf-8', 'portuguese');
date_default_timezone_set("America/Fortaleza");
$dataExtenso = date("d", strtotime($dataAtual))." de ".$arrayMeses[date("m", strtotime($dataAtual))]." de ".date("Y", strtotime($dataAtual));
$data = date("d/m/Y");
$dataOcorrencia = date("Y-m-d");
$idUser = $_SESSION['idUsuario'];

$conn = new ManipulaDados();

$tipoCarta = $_REQUEST['tipoCarta'];
$idMembro = $_REQUEST['idMembroSelecionado'];
$cidadeDestino = $_REQUEST['cidadeDestino'];
$observacoes = $_REQUEST['observacoes'];

if($tipoCarta==1){
  $nomeTipoCarta = "Mudança";
}else{
  $nomeTipoCarta = "Recomendação";
}

$conn->setTable("tb_carta");
$conn->setFields("carta_idMembro, carta_destino, carta_data, carta_tipo, carta_observacoes, carta_idUsuario");
$conn->setDados("$idMembro, '$cidadeDestino', '$data', '$nomeTipoCarta', '$observacoes', $idUser");
$conn->insert();

$conn->setTable("tb_membro");
$conn->setFields("*");
$qrMembro = $conn->getDados("WHERE idMembro = $idMembro");
$dadosMembro = mysql_fetch_assoc($qrMembro);

$conn->setTable("tb_endereco");
$conn->setFields("*");
$qrEndereco = $conn->getDados("WHERE end_idMembro = $idMembro");
$dadosEndereco = mysql_fetch_assoc($qrEndereco);

if($dadosEndereco['end_cidade']=='@@CIDADE@@' || $dadosEndereco['end_cidade']=='@@CIDADE@@'){
  $cidadeResidencia = 'nesta cidade';
}else{
  $cidadeResidencia = ', na cidade de '.$dadosEndereco['end_cidade'];
}

$conn->setTable("tb_complemento");
$conn->setFields("comp_estadoCivil, comp_dataConversao, comp_dataBatismo, comp_dataAdmissao");
$qrComp = $conn->getDados("WHERE comp_idMembro = $idMembro");
$compMembro = mysql_fetch_assoc($qrComp);

$conn->setTable("tb_cargo");
$conn->setFields("*");
$qrCargoE = $conn->getDados("WHERE cargo_idMembro = $idMembro AND cargo_tipo = 1 ORDER BY idCargo DESC LIMIT 1 ");
$qrCargoF = $conn->getDados("WHERE cargo_idMembro = $idMembro AND cargo_tipo = 2 ORDER BY idCargo DESC LIMIT 1 ");
$cargoE = mysql_fetch_assoc($qrCargoE);
$cargoF = mysql_fetch_assoc($qrCargoF);

class PDF extends tFPDF {
  function Footer(){
    $this->SetY(-6);
  }
}


$fpdf = new PDF('P', 'cm', 'A4');
$fpdf->AddFont('Cambria','','Cambria.ttf',true);
$fpdf->AddFont('Cambria','N','cambria_b.ttf',true);
$fpdf->AddFont('Calibri','','calibri.ttf',true);
$fpdf->AddFont('Calibri','N','calibrib.ttf',true);

$fpdf->SetTitle('Geração de Carta', true);
$fpdf->AddPage();

$fpdf->Image('../img/commom/bg-carta.png', 0, 0, $fpdf->GetPageWidth(), $fpdf->GetPageHeight());

if(ValidaDate($compMembro['comp_dataAdmissao'])){
  $dataAdmissao = date('d/m/Y', strtotime($compMembro['comp_dataAdmissao']));
}else{
  $dataAdmissao = $compMembro['comp_dataAdmissao'];
}

if($tipoCarta==1){
  $dataBatismo = $compMembro['comp_dataBatismo']!= NULL || $compMembro['comp_dataBatismo'] != ''? date('d/m/Y', strtotime($compMembro['comp_dataBatismo'])) : "Não Cadastrado";
  $txtAdmissao = "";
  $txtBatismo = "";
  if(ValidaDate($compMembro['comp_dataBatismo'])){
    if($dadosMembro['mem_sexo']=='1'){
      $txtBatismo = ", batizado em  ".date("d/m/Y",strtotime(@$compMembro['comp_dataBatismo']));
    }else{
      $txtBatismo = ", batizada em  ".date("d/m/Y",strtotime(@$compMembro['comp_dataBatismo']));
    }
  }
  if(ValidaDate($compMembro['comp_dataAdmissao'])){
    if($dadosMembro['mem_sexo']=='1'){
      $txtAdmissao = ", admitido nesta igreja em  ".date("d/m/Y",strtotime(@$compMembro['comp_dataAdmissao']));
    }else{
      $txtAdmissao = ", admitida nesta igreja em  ".date("d/m/Y",strtotime(@$compMembro['comp_dataAdmissao']));
    }
  }
  $fpdf->Ln(4.2);
  $fpdf->SetFont('Cambria','N',18);
  //$fpdf->Cell(5.75, 0.7, '', 0, 0, 'C');
  $fpdf->Cell(20, 0.7, 'CARTA DE MUDANÇA', 0, 1, 'C');
  if($dadosMembro['mem_sexo']=='1'){
    $textoCarta = 'Mudando-se para esta localidade, apresentamos o irmão '.@$dadosMembro['mem_nome'].', '.$cargoE['cargo_valor'].', '.$compMembro['comp_estadoCivil'].$txtAdmissao.$txtBatismo.' , se acha até então em plena comunhão com a nossa igreja, e o mesmo deseja agora estar  fazendo parte de Vossa Amada Igreja; portanto, pedimos que o recebam no Senhor como usam fazer os santos (Rm. 16.2).';
  }else{
    $textoCarta = 'Mudando-se para esta localidade, apresentamos a irmã '.@$dadosMembro['mem_nome'].', '.$cargoE['cargo_valor'].', '.$compMembro['comp_estadoCivil'].$txtAdmissao.$txtBatismo.', se acha até então em plena comunhão com a nossa igreja, e a mesma deseja agora estar  fazendo parte de Vossa Amada Igreja; portanto, pedimos que a recebam no Senhor como usam fazer os santos (Rm. 16.2).';
  }
}else{
  $fpdf->Ln(4.2);
  $fpdf->SetFont('Cambria','N',18);
  //$fpdf->Cell(5.75, 0.7, '', 0, 0, 'C');
  $fpdf->Cell(20, 0.7, 'CARTA DE RECOMENDAÇÃO', 0, 1, 'C');
  if($dadosMembro['mem_sexo']=='1'){
    $textoCarta = 'Para que “recebais como usam fazer os santos” (Rm. 16.2), apresentamos o irmão '.@$dadosMembro['mem_nome'].', membro desta Igreja desde '.$dataAdmissao.', devidamente registrado no Cadastro de Membros sob o nº '.str_pad(@$dadosMembro['idMembro'], 4, "0", STR_PAD_LEFT).'. Por se achar em plena comunhão com esta Igreja, nós o recomendamos.';
  }else{
    $textoCarta = 'Para que “recebais como usam fazer os santos” (Rm. 16.2), apresentamos a irmã '.@$dadosMembro['mem_nome'].', membro desta Igreja desde '.$dataAdmissao.', devidamente registrada no Cadastro de Membros sob o nº '.str_pad(@$dadosMembro['idMembro'], 4, "0", STR_PAD_LEFT).'. Por se achar em plena comunhão com esta Igreja, nós a recomendamos.';
  }
}

if($dadosMembro['mem_foto']!=NULL AND $dadosMembro['mem_foto']!= '' AND $dadosMembro['mem_foto'] != 'img/default-h.png' AND $dadosMembro['mem_foto'] != 'img/default-m.png'){
  if(file_exists('../'.$dadosMembro['mem_foto'])){
    $fpdf->Image('../'.$dadosMembro['mem_foto'], 1.7, 5.2, 3, 4);
  }
}

$fpdf->Ln(0.5);
$fpdf->SetFont('Calibri','N',14);
$fpdf->Ln(1.5);
$fpdf->Cell(5.75, 0.7, '', 0, 0, 'C');
$fpdf->Cell(13, 0.7, 'Saudações no Senhor', 0, 1, 'C');
$fpdf->SetFont('Calibri','',13);
$fpdf->Ln(0.8);
$fpdf->Cell(5.75, 0.7, '', 0, 0, 'C');
$fpdf->Cell(13, 0.7,"Para a Igreja Evangélica em ". $cidadeDestino, 0, 0, 'L');
$fpdf->Ln(1);
$fpdf->SetFont('Calibri','',13);
$fpdf->Cell(5.75, 0.7, '', 0, 0, 'C');
$fpdf->Cell(13, 0.7, 'Prezados irmãos em Cristo Jesus, a Paz do Senhor!', 0, 0, 'L');
$fpdf->Ln(1);
$fpdf->SetFont('Calibri','',13);
$fpdf->Cell(5.75, 0.7, '', 0, 0, 'C');
$fpdf->MultiCell(13,1,$textoCarta, 0, 'J');

$fpdf->Ln(0.5);
$fpdf->Cell(5.75, 0.7, '', 0, 0, 'C');
$fpdf->SetFont('Cambria','N',10);
$fpdf->Cell(3.5, 0.7, 'Cargo Eclesiástico', 0, 0, 'L');
$fpdf->SetFont('Cambria','',10);
$fpdf->Cell(6, 0.7, $cargoE['cargo_valor'], 0, 0, 'L');
$fpdf->Ln(0.5);
$fpdf->Cell(5.75, 0.7, '', 0, 0, 'C');
$fpdf->SetFont('Cambria','N',10);
$fpdf->Cell(3.5, 0.7, 'Observações', 0, 0, 'L');
$fpdf->SetFont('Cambria','',10);
$fpdf->MultiCell(8.25, 0.5, $observacoes, 0, 'L');
$fpdf->Ln(0.5);
$fpdf->Cell(5.75, 0.7, '', 0, 0, 'C');
$fpdf->SetFont('Cambria','N',10);
$fpdf->Cell(13, 0.7, '@@IGREJA_NOME_CURTO@@ - PI.', 0, 0, 'C');
$fpdf->Ln(0.5);
$fpdf->Cell(5.75, 0.7, '', 0, 0, 'C');
$fpdf->SetFont('Cambria','N',10);
$fpdf->Cell(13, 0.7, $dataExtenso, 0, 0, 'C');

$fpdf->SetTitle('Carta de '.$nomeTipoCarta, true);

$titulo = "Carta de ".$nomeTipoCarta;
$descricao = $titulo." para a cidade de ".$cidadeDestino;

$conn->setTable("tb_ocorrencia");
$conn->setFields("oc_idMembro, oc_titulo, oc_descricao, oc_data, oc_idUsuario");
$conn->setDados("$idMembro, '$titulo', '$descricao', '$dataOcorrencia', $idUser");
$conn->insert();

$fpdf->Output("Carta de ".mb_convert_encoding($nomeTipoCarta, 'UTF-8')." - ".mb_convert_encoding(mb_strtoupper($dadosMembro['mem_nome'], 'UTF-8'), 'UTF-8').".pdf", "I");
?>