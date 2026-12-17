<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include("../bd/ManipulaDados.php");

$conn = new ManipulaDados();

$numCodigo = addslashes(@$_REQUEST["numCodigo"]);
$descCodigo = addslashes(@$_REQUEST["descCodigo"]);
$categoriaCodigo = addslashes(@$_REQUEST["categoriaCodigo"]);

$tipoCodigo = addslashes(@$_REQUEST["tipoCodigo"]);

if($tipoCodigo=='1'){
	$conn->setTable("tb_codigo_entrada");
	$conn->setFields("codE_numero, codE_descricao");
	$conn->setDados("$numCodigo, '$descCodigo'");
	$conn->insert();
}elseif ($tipoCodigo=='2') {
	$conn->setTable("tb_codigo_saida");
	$conn->setFields("codS_numero, codS_descricao, codS_categoria");
	$conn->setDados("$numCodigo, '$descCodigo', $categoriaCodigo");
	$conn->insert();
}

$msg = base64_encode("<div id=\"msg\" class=\"alert alert-success\" role=\"alert\"> <b> Código cadastrado com sucesso </b></div>");

header("Location: cadastrar-codigo?msg=$msg");

?>