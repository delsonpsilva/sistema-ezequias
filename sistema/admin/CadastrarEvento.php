<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include("../bd/ManipulaDados.php");

$idUser = $_SESSION['idUsuario'];

$conn = new ManipulaDados();

$titulo = addslashes(@$_REQUEST["nome"]);
$data = addslashes(@$_REQUEST["dataEvt"]);
$hora = addslashes(@$_REQUEST["hora"]);
$congregacao = addslashes(@$_REQUEST["congregacao"]);

$dataInicial = $data;
$dataInicial = explode("/", $dataInicial);
$dataFinal = @$dataInicial[2].'-'.@$dataInicial[1].'-'.@$dataInicial[0];

$validarData = @checkdate($dataInicial[1], $dataInicial[0], $dataInicial[2]);

if($validarData){
	$conn->setTable("tb_evento");
	$conn->setFields("evt_titulo, evt_data, evt_hora, evt_idCongregacao, evt_idUsuario");
	$conn->setDados("'$titulo', '$dataFinal', '$hora', '$congregacao', $idUser");
	$conn->insert();

	$msg = base64_encode("<div id=\"msg\" class=\"alert alert-success\" role=\"alert\"> <b> Evento cadastrado com sucesso </b></div>");
	header("Location: calendario?msg=$msg");
}else{
	$msg = base64_encode("Data selecionada é inválida!");

	header("Location: cadastrar-evento?msg=$msg");
}

?>