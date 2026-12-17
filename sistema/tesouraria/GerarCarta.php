<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(2);
header("Content-type: text/html; charset=utf-8");

require("../commom/tfpdf.php");
require('../bd/ManipulaDados.php');

date_default_timezone_set("America/Fortaleza");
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
$conn->setDados("$idMembro, '$cidadeDestino', '$data', '$nomeTipoCarta', '$observacoes', ".(int)$idUser);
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
$conn->setFields("comp_estadoCivil, comp_dataConversao, comp_dataBatismo");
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

$fpdf->SetTitle('Geração de Carta', true);
$fpdf->AddPage();

if($tipoCarta==1){
  $fpdf->Image('../img/commom/bg-mudanca.png', 0, 0, $fpdf->GetPageWidth(), $fpdf->GetPageHeight());

  if($dadosMembro['mem_foto']!=NULL || $dadosMembro['mem_foto']!= ''){
    if(file_exists('../'.$dadosMembro['mem_foto'])){
      $fpdf->Image('../'.$dadosMembro['mem_foto'], 1.4, 4.5, 3, 4);
    }
  }

  $rg = $dadosMembro['mem_rg']!= NULL || $dadosMembro['mem_rg'] != ''? $dadosMembro['mem_rg'].'  '.$dadosMembro['mem_emissorRg'] : "Não Cadastrado";
  $dataBatismo = $compMembro['comp_dataBatismo']!= NULL || $compMembro['comp_dataBatismo'] != ''? date('d/m/Y', strtotime($compMembro['comp_dataBatismo'])) : "Não Cadastrado";
  if($dadosMembro['mem_sexo']=='1'){
    $textoCarta = 'Mudando-se para esta localidade, apresentamos a Igreja Evangélica em '.$cidadeDestino.', o irmão  '.mb_strtoupper($dadosMembro['mem_nome'], 'UTF-8').', '.$cargoE['cargo_valor'].', '.$compMembro['comp_estadoCivil'].', admitido nesta igreja em  '.date("d/m/Y",strtotime(@$compMembro['comp_dataBatismo'])).' , se acha até então, em plena comunhão com a nossa igreja, e o mesmo deseja agora estar  fazendo parte de Vossa Amada Igreja; portanto, pedimos que o recebam no Senhor como usam fazer os santos (Rm. 16.2).';
  }else{
    $estadoCivil = substr($compMembro['comp_estadoCivil'],0,-1).'a';
    $textoCarta = 'Mudando-se para esta localidade, apresentamos a Igreja Evangélica em '.$cidadeDestino.', a irmã  '.mb_strtoupper($dadosMembro['mem_nome'], 'UTF-8').', '.$cargoE['cargo_valor'].', '.$estadoCivil.', admitida nesta igreja em  '.date("d/m/Y",strtotime(@$compMembro['comp_dataBatismo'])).' , se acha até então, em plena comunhão com a nossa igreja, e a mesma deseja agora estar  fazendo parte de Vossa Amada Igreja; portanto, pedimos que a recebam no Senhor como usam fazer os santos (Rm. 16.2).';
  }

  $fpdf->SetFont('Cambria','N',13);
  $fpdf->Ln(7);
  $fpdf->Cell(4.5, 0.7, '', 0, 0, 'C');
  $fpdf->SetFont('Cambria','N',10);
  $fpdf->Cell(14.7, 0.7, '@@CIDADE_UF@@, '.$data, 0, 0, 'R');
  $fpdf->Ln(0.4);
  $fpdf->Ln(0.5);
  $fpdf->SetFont('Cambria','',12.5);
  $fpdf->Cell(4.5, 0.7, '', 0, 0, 'C');
  $fpdf->MultiCell(15,0.7,$textoCarta, 0, 'J');

  $fpdf->Ln(1);
  $fpdf->Cell(4.5, 0.7, '', 0, 0, 'C');
  $fpdf->SetFont('Cambria','N',10);
  $fpdf->Cell(1, 0.7, 'RG:', 0, 0, 'L');
  $fpdf->SetFont('Cambria','',10);
  $fpdf->Cell(6, 0.7, $rg, 0, 0, 'L');
  $fpdf->Ln(0.5);
  $fpdf->Cell(4.5, 0.7, '', 0, 0, 'C');
  $fpdf->SetFont('Cambria','N',10);
  $fpdf->Cell(2.5, 0.7, 'Batizado em:', 0, 0, 'L');
  $fpdf->SetFont('Cambria','',10);
  $fpdf->Cell(6, 0.7,$dataBatismo, 0, 0, 'L');
  $fpdf->Ln(0.5);
  $fpdf->Cell(4.5, 0.7, '', 0, 0, 'C');
  $fpdf->SetFont('Cambria','N',10);
  $fpdf->Cell(2.5, 0.7, 'Observações:', 0, 0, 'L');
  $fpdf->SetFont('Cambria','',10);
  $fpdf->MultiCell(6, 0.7, $observacoes, 0, 'L');

  $conn->setTable("tb_membro");
  $conn->setFields("mem_status = 4");
  $conn->setFieldId('idMembro');
  $conn->setValueId($idMembro);
  $conn->update();

}else{
  $fpdf->Image('../img/commom/bg-recomendacao.png', 0, 0, $fpdf->GetPageWidth(), $fpdf->GetPageHeight());
  
  if($dadosMembro['mem_foto']!=NULL || $dadosMembro['mem_foto']!= ''){
    if(file_exists('../'.$dadosMembro['mem_foto'])){
      $fpdf->Image('../'.$dadosMembro['mem_foto'], 1.4, 4.5, 3, 4);
    }
  }

  if($dadosMembro['mem_sexo']=='1'){
    $textoCartaR = 'Para que “recebais como usam fazer os santos” Rm. 16.2, o nosso amado irmão '.@$dadosMembro['mem_nome'].', membro desta Igreja desde '.date("d/m/Y",strtotime(@$compMembro['comp_dataBatismo'])).", devidamente registrado no Cadastro de Membros sob o nº ".str_pad(@$dadosMembro['idMembro'], 4, "0", STR_PAD_LEFT).", e por se achar em plena comunhão com a Igreja, nós o recomendamos.";
  }else{
    $textoCartaR = 'Para que “recebais como usam fazer os santos” Rm. 16.2, a nossa amada irmã '.@$dadosMembro['mem_nome'].', membro desta Igreja desde '.date("d/m/Y",strtotime(@$compMembro['comp_dataBatismo'])).", devidamente registrada no Cadastro de Membros sob o nº ".str_pad(@$dadosMembro['idMembro'], 4, "0", STR_PAD_LEFT).", e por se achar em plena comunhão com a Igreja, nós a recomendamos.";
  }

  $fpdf->SetFont('Cambria','N',13);
  $fpdf->Ln(3);
  $fpdf->Cell(4.5, 0.7, '', 0, 0, 'C');
  $fpdf->Cell(15, 0.7, 'Apresentamos à Igreja em', 0, 1, 'C');
  $fpdf->SetFont('Cambria','N',14);
  $fpdf->Cell(4.5, 0.7, '', 0, 0, 'C');
  $fpdf->Cell(15, 0.7,$cidadeDestino, 0, 0, 'C');
  $fpdf->Ln(5);
  $fpdf->SetFont('Cambria','',12.5);
  $fpdf->Cell(4.5, 0.7, '', 0, 0, 'C');
  $fpdf->MultiCell(15,0.7,$textoCartaR, 0, 'J');

  $fpdf->Ln(1);
  $fpdf->Cell(4.5, 0.7, '', 0, 0, 'C');
  $fpdf->SetFont('Cambria','N',10);
  $fpdf->Cell(3.5, 0.7, 'Cargo Eclesiástico', 0, 0, 'L');
  $fpdf->SetFont('Cambria','',10);
  $fpdf->Cell(6, 0.7, $cargoE['cargo_valor'], 0, 0, 'L');
  $fpdf->Ln(0.5);
  $fpdf->Cell(4.5, 0.7, '', 0, 0, 'C');
  $fpdf->SetFont('Cambria','N',10);
  $fpdf->Cell(3.5, 0.7, 'Cargo Funcional', 0, 0, 'L');
  $fpdf->SetFont('Cambria','',10);
  $fpdf->Cell(6, 0.7,@$cargoF['cargo_valor'], 0, 0, 'L');
  $fpdf->Ln(0.5);
  $fpdf->Cell(4.5, 0.7, '', 0, 0, 'C');
  $fpdf->SetFont('Cambria','N',10);
  $fpdf->Cell(3.5, 0.7, 'Observações', 0, 0, 'L');
  $fpdf->SetFont('Cambria','',10);
  $fpdf->MultiCell(12, 0.7, $observacoes, 0, 'L');
  $fpdf->Ln(1);
  $fpdf->Cell(4.5, 0.7, '', 0, 0, 'C');
  $fpdf->SetFont('Cambria','N',10);
  $fpdf->Cell(15, 0.7, '@@CIDADE_UF@@, '.$data, 0, 0, 'R');
}
$fpdf->SetTitle('Carta de '.$nomeTipoCarta, true);

$titulo = "Carta de ".$nomeTipoCarta;
$descricao = $titulo." para a cidade de ".$cidadeDestino;

$conn->setTable("tb_ocorrencia");
$conn->setFields("oc_idMembro, oc_titulo, oc_descricao, oc_data, oc_idUsuario");
$conn->setDados("$idMembro, '$titulo', '$descricao', '$dataOcorrencia', $idUser");
$conn->insert();

$fpdf->Output();
?>