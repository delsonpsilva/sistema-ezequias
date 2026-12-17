<?php require_once __DIR__.'/../_guarda.php'; ?><?php

@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include("../bd/ManipulaDados.php");
include("../bd/utils.php");
include("../bd/Upload.class.php");

date_default_timezone_set("America/Fortaleza");
$dataAtual = date("Y-m-d H:i:s");

$conn = new ManipulaDados();

$idUser = $_SESSION['idUsuario'];
$idMembro = $_REQUEST['idMembro'];

$conn->setTable("tb_endereco");
$conn->setFields("*");
$qrEnd = $conn->getDados("WHERE end_idMembro = $idMembro");
$totalEnd = mysql_num_rows($qrEnd);

$conn->setTable("tb_complemento");
$conn->setFields("*");
$qrComp = $conn->getDados("WHERE comp_idMembro = $idMembro");
$totalComp = mysql_num_rows($qrComp);

$nome = addslashes(@$_REQUEST["nome"]);
$cpf = addslashes(@$_REQUEST["cpf"]);
$rg = addslashes(@$_REQUEST["rg"]);
$emissor = addslashes(@$_REQUEST["emissor"]);
$email = addslashes(@$_REQUEST["email"]);
$sexo = addslashes(@$_REQUEST["sexo"]);
$telefone = addslashes(@$_REQUEST["telefone"]);
//$nascimento = addslashes(@$_REQUEST["nascimento"]);

$dataFinal = addslashes(@$_REQUEST['nascimento']);
$dataFinal = explode("/", $dataFinal);
$validaNascimento = $dataFinal[2].'-'.$dataFinal[1].'-'.$dataFinal[0];
if(ValidaDate($validaNascimento)){
  $nascimento = $validaNascimento;
}else{
  $nascimento = '';
}

$fotoAtual = @$_REQUEST["fotoAtual"];
if(isset($_REQUEST["whats"])){
  $whats = 1;
}else{
  $whats = 0;
}
$foto = $_FILES['imagem'];
$status = addslashes(@$_REQUEST["status"]);

if(!empty($foto['name'][0])){
  $upload = new Upload($foto, "../img/membros/");
  $foto = $upload->salvar();
} else {
  $foto[0] = "$fotoAtual";
}

$fotoFinal = str_replace('../', '', $foto[0]);

$logradouro = $_REQUEST["logradouro"];
$numero = $_REQUEST["numero"];
$bairro = $_REQUEST["bairro"];
$cidade = $_REQUEST["cidade"];
$estado = $_REQUEST["estado"];

$naturalidade = addslashes(@$_REQUEST["naturalidade"]);
$estadoCivil = addslashes(@$_REQUEST["estadoCivil"]);
$conjuge = addslashes(@$_REQUEST["conjuge"]);
if(isset($_REQUEST["conjugeEv"])){
  $conjugeEv = "Sim";
}else{
  $conjugeEv = "Não";
}
$escolaridade = addslashes(@$_REQUEST["escolaridade"]);
$profissao = addslashes(@$_REQUEST["profissao"]);
$filhos = addslashes(@$_REQUEST["filhos"]);
if(!empty($_REQUEST["numFilhos"])) {
  $numFilhos = (int)$_REQUEST["numFilhos"];
}else{
  $numFilhos = 0;
}
$pai = addslashes(@$_REQUEST["pai"]);
$mae = addslashes(@$_REQUEST["mae"]);

$dataFinal = addslashes(@$_REQUEST['dataConversao']);
$dataFinal = str_replace("/", "-", $dataFinal);
$validaDataConversao = date("Y-m-d", strtotime($dataFinal));
if(ValidaDate($validaDataConversao)){
  $dataConversao = $validaDataConversao;
}else{
  $dataConversao = '';
}

$dataFinal = addslashes(@$_REQUEST['dataBatismo']);
$dataFinal = str_replace("/", "-", $dataFinal);
$validaDataBatismo = date("Y-m-d", strtotime($dataFinal));
if(ValidaDate($validaDataBatismo)){
  $dataBatismo = $validaDataBatismo;
}else{
  $dataBatismo = '';
}

$dataFinal = addslashes(@$_REQUEST['dataAdmissao']);
$dataFinal = explode("/", $dataFinal);
$validaDataAdmissao = $dataFinal[2].'-'.$dataFinal[1].'-'.$dataFinal[0];
if(ValidaDate($validaDataAdmissao)){
  $dataAdmissao = $validaDataAdmissao;
}else{
  $dataAdmissao = $_REQUEST['dataAdmissao'];
}

$localBatismo = addslashes(@$_REQUEST["localBatismo"]);
if(isset($_REQUEST["batismoES"])){
  $batismoES = "Sim";
}else{
  $batismoES = "Não";
}
$congregacao = addslashes(@$_REQUEST["congregacao"]);

$cargoEclesiastico = @$_REQUEST["cargoEclesiastico"];
$inicioCargoEclesiastico = @$_REQUEST["inicioCargoEclesiastico"];
$fimCargoEclesiastico = @$_REQUEST["fimCargoEclesiastico"];
$cargoFuncional = @$_REQUEST["cargoFuncional"];
$inicioCargoFuncional = @$_REQUEST["inicioCargoFuncional"];
$fimCargoFuncional = @$_REQUEST["fimCargoFuncional"];

$conn->setTable("tb_membro");
$conn->setFields("mem_nome = '$nome', mem_cpf = '$cpf', mem_rg = '$rg', mem_emissorRg = '$emissor', mem_email = '$email', mem_telefone = '$telefone', mem_nascimento = '$nascimento', mem_whats = '$whats', mem_sexo = '$sexo', mem_foto = '$fotoFinal', mem_status = '$status', mem_last_update = '$dataAtual', mem_idUsuario = $idUser");
$conn->setFieldId("idMembro");
$conn->setValueId($idMembro);
$conn->update();

$conn->setTable("tb_endereco");
if($totalEnd == 1){
  $conn->setFields("end_logradouro = '$logradouro', end_numero = '$numero', end_bairro = '$bairro', end_cidade = '$cidade', end_estado = '$estado'");
  $conn->setFieldId("end_idMembro");
  $conn->setValueId($idMembro);
  $conn->update();
}else{
  $conn->setFields("end_idMembro, end_logradouro, end_numero, end_bairro, end_cidade, end_estado");
  $conn->setDados("$idMembro, '$logradouro', '$numero', '$bairro', '$cidade', '$estado'");
  $conn->insert();
}

$conn->setTable("tb_complemento");
if($totalComp == 1){
  $conn->setFields("comp_naturalidade = '$naturalidade',comp_estadoCivil = '$estadoCivil',comp_conjuge = '$conjuge',comp_evConjuge = '$conjugeEv',comp_escolaridade = '$escolaridade' ,comp_profissao = '$profissao',comp_filhos = '$filhos',comp_numFilhos = $numFilhos,comp_pai = '$pai',comp_mae = '$mae',comp_dataConversao = '$dataConversao',comp_dataBatismo = '$dataBatismo',comp_localBatismo = '$localBatismo',comp_batismoES = '$batismoES', comp_congregacao = $congregacao, comp_dataAdmissao = '$dataAdmissao'");
  $conn->setFieldId("comp_idMembro");
  $conn->setValueId($idMembro);
  $conn->update();
}else{
  $conn->setFields("comp_idMembro,comp_naturalidade,comp_estadoCivil,comp_conjuge,comp_evConjuge,comp_escolaridade,comp_profissao,comp_filhos,comp_numFilhos,comp_pai,comp_mae,comp_dataConversao,comp_dataBatismo,comp_localBatismo,comp_batismoES,comp_congregacao, comp_dataAdmissao");
  $conn->setDados("$idMembro,'$naturalidade','$estadoCivil','$conjuge','$conjugeEv','$escolaridade','$profissao','$filhos',$numFilhos,'$pai','$mae','$dataConversao','$dataBatismo','$localBatismo','$batismoES',$congregacao, '$dataAdmissao'");
  $conn->insert();
}

if(!empty($cargoEclesiastico)){
  foreach ($cargoEclesiastico as $key => $value) {
    if(!empty($cargoEclesiastico[$key])){
      $conn->setTable("tb_cargo");
      $conn->setFields("cargo_idMembro, cargo_tipo, cargo_valor, cargo_entrada, cargo_saida");
      $conn->setDados("$idMembro, 1, '$cargoEclesiastico[$key]', '$inicioCargoEclesiastico[$key]', '$fimCargoEclesiastico[$key]'");
      $conn->insert();
    }
  }
}

if(!empty($cargoFuncional)){
  foreach ($cargoFuncional as $key => $value) {
    if(!empty($cargoFuncional[$key])){
      $conn->setTable("tb_cargo");
      $conn->setFields("cargo_idMembro, cargo_tipo, cargo_valor, cargo_entrada, cargo_saida");
      $conn->setDados("$idMembro, 2, '$cargoFuncional[$key]', '$inicioCargoFuncional[$key]', '$fimCargoFuncional[$key]'");
      $conn->insert();
    }
  }
}

$msg = base64_encode("<div id=\"msg\" class=\"alert alert-success\" role=\"alert\"> <b> Membro alterado com sucesso </b></div>");

header("Location: listar-membros?msg=$msg");

?>