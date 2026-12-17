<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include("../bd/ManipulaDados.php");

$idUser = $_SESSION['idUsuario'];

$conn = new ManipulaDados();

$idMembroSelecionado = addslashes(@$_REQUEST["idMembroSelecionado"]);
$descricao = addslashes(nl2br(@$_REQUEST["descricao"]));
$titulo = addslashes(@$_REQUEST["titulo"]);

$dataCorta = addslashes(@$_REQUEST["dataOcorrencia"]);
$dataCorta = explode("/", $dataCorta);
$dataFinal = $dataCorta[2].'-'.$dataCorta[1].'-'.$dataCorta[0];

$conn->setTable("tb_ocorrencia");
$conn->setFields("oc_idMembro, oc_titulo, oc_descricao, oc_data, oc_idUsuario");
$conn->setDados("$idMembroSelecionado, '$titulo', '$descricao', '$dataFinal', $idUser");
$conn->insert();

$msg = base64_encode("<div id=\"msg\" class=\"alert alert-success\" role=\"alert\"> <b> Ocorrência cadastrada com sucesso </b></div>");

header("Location: listar-ocorrencias?msg=$msg");

?>