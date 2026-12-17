<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(3);
include("../bd/ManipulaDados.php");

$idUser = $_SESSION['idUsuario'];
$idEvento = @$_REQUEST["id"];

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
	$conn->setFields("evt_titulo = '$titulo', evt_data = '$dataFinal', evt_hora = '$hora', evt_idCongregacao = '$congregacao', evt_idUsuario = $idUser");
	$conn->setFieldId("idEvento");
	$conn->setValueId($idEvento);
	$conn->update();

	$msg = base64_encode("<div id=\"msg\" class=\"alert alert-success\" role=\"alert\"> <b> Evento alterado com sucesso </b></div>");
	header("Location: calendario?msg=$msg");
}else{
	$msg = base64_encode("Data selecionada é inválida!");

	header("Location: alterar-evento?msg=$msg");
}

?>