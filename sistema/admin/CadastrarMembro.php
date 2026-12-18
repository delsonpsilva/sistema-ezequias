<?php require_once __DIR__.'/../_guarda.php'; ?><?php

@include_once("../verificaSessao.php");
@include_once("../conf.php");
session_start();
verifica();
testeNivel(1);
include("../bd/ManipulaDados.php");
include("../bd/utils.php");
include("../bd/Upload.class.php");

$idUser = $_SESSION['idUsuario'];

date_default_timezone_set("America/Fortaleza");
$dataAtual = date("Y-m-d H:i:s");

$nome = addslashes(@$_REQUEST["nome"]);
$cpf = addslashes(@$_REQUEST["cpf"]);
$rg = addslashes(@$_REQUEST["rg"]);
$emissor = addslashes(@$_REQUEST["emissor"]);
$email = addslashes(@$_REQUEST["email"]);
$sexo = addslashes(@$_REQUEST["sexo"]);
$telefone = addslashes(@$_REQUEST["telefone"]);

$dataFinal = addslashes(@$_REQUEST['nascimento']);
$dataFinal = explode("/", $dataFinal);
$nascimento = $dataFinal[2].'-'.$dataFinal[1].'-'.$dataFinal[0];

if(isset($_REQUEST["whats"])){
	$whats = 1;
}else{
	$whats = 0;
}
$foto = $_FILES['imagem'];

if(!empty($foto['name'][0])){
	$upload = new Upload($foto, "../img/membros/");
	$foto = $upload->salvar();
} else {
	$foto[0] = "img/user-default.png";
}

$fotoFinal = str_replace('../', '', $foto[0]);

$logradouro = addslashes(@$_REQUEST["logradouro"]);
$numero = addslashes(@$_REQUEST["numero"]);
$bairro = addslashes(@$_REQUEST["bairro"]);
$cidade = addslashes(@$_REQUEST["cidade"]);
$estado = addslashes(@$_REQUEST["estado"]);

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
$dataFinal = explode("/", $dataFinal);
$dataConversao = $dataFinal[2].'-'.$dataFinal[1].'-'.$dataFinal[0];

$dataFinal = addslashes(@$_REQUEST['dataBatismo']);
$dataFinal = explode("/", $dataFinal);
$dataBatismo = $dataFinal[2].'-'.$dataFinal[1].'-'.$dataFinal[0];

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
// congregacao vazia nao pode quebrar o cadastro: sem ela o complemento
// nao era gravado e o membro ficava pela metade, sem aviso nenhum
$ez_cong_ok = (trim((string)$congregacao) !== "" && ctype_digit(trim((string)$congregacao)));
if (!$ez_cong_ok) $congregacao = "NULL";

$cargoEclesiastico = @$_REQUEST["cargoEclesiastico"];
$inicioCargoEclesiastico = @$_REQUEST["inicioCargoEclesiastico"];
$fimCargoEclesiastico = @$_REQUEST["fimCargoEclesiastico"];
$cargoFuncional = @$_REQUEST["cargoFuncional"];
$inicioCargoFuncional = @$_REQUEST["inicioCargoFuncional"];
$fimCargoFuncional = @$_REQUEST["fimCargoFuncional"];

$conn = new ManipulaDados();

$conn->setTable("tb_membro");
$conn->setFields("mem_nome, mem_cpf, mem_rg, mem_emissorRg, mem_email, mem_telefone, mem_nascimento, mem_whats, mem_sexo, mem_foto, mem_status, mem_last_update, mem_idUsuario");
$conn->setDados("'$nome', '$cpf', '$rg', '$emissor', '$email', '$telefone', '$nascimento', '$whats', '$sexo', '$fotoFinal', '1', '$dataAtual', $idUser");
$idMembro = $conn->insert();

$hashMembro = hash('SHA512', $cpf.$idMembro.HASH_CARTEIRINHA);

$conn->setTable("tb_membro");
$conn->setFields("mem_hash = '$hashMembro'");
$conn->setFieldId('idMembro');
$conn->setValueId($idMembro);
$conn->update();

$conn->setTable("tb_endereco");
$conn->setFields("end_idMembro, end_logradouro, end_numero, end_bairro, end_cidade, end_estado");
$conn->setDados("$idMembro, '$logradouro', '$numero', '$bairro', '$cidade', '$estado'");
$conn->insert();

$conn->setTable("tb_complemento");
$conn->setFields("comp_idMembro,comp_naturalidade,comp_estadoCivil,comp_conjuge,comp_evConjuge,comp_escolaridade,comp_profissao,comp_filhos,comp_numFilhos,comp_pai,comp_mae,comp_dataConversao,comp_dataBatismo,comp_localBatismo,comp_batismoES,comp_congregacao, comp_dataAdmissao");
$conn->setDados("$idMembro,'$naturalidade','$estadoCivil','$conjuge','$conjugeEv','$escolaridade','$profissao','$filhos',$numFilhos,'$pai','$mae','$dataConversao','$dataBatismo','$localBatismo','$batismoES',$congregacao, '$dataAdmissao'");
$conn->insert();

foreach ($cargoEclesiastico as $key => $value) {
	if(!empty($cargoEclesiastico[$key])){
		$conn->setTable("tb_cargo");
		$conn->setFields("cargo_idMembro, cargo_tipo, cargo_valor, cargo_entrada, cargo_saida");
		$conn->setDados("$idMembro, 1, '$cargoEclesiastico[$key]', '$inicioCargoEclesiastico[$key]', '$fimCargoEclesiastico[$key]'");
		$conn->insert();
	}
}

foreach ($cargoFuncional as $key => $value) {
	if(!empty($cargoFuncional[$key])){
		$conn->setTable("tb_cargo");
		$conn->setFields("cargo_idMembro, cargo_tipo, cargo_valor, cargo_entrada, cargo_saida");
		$conn->setDados("$idMembro, 2, '$cargoFuncional[$key]', '$inicioCargoFuncional[$key]', '$fimCargoFuncional[$key]'");
		$conn->insert();
	}
}

$msg = base64_encode("<div id=\"msg\" class=\"alert alert-success\" role=\"alert\"> <b> Membro cadastrado com sucesso </b></div>");

header("Location: listar-membros?msg=$msg");

?>