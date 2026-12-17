<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(3);
include("../bd/ManipulaDados.php");

$conn = new ManipulaDados();

$nome = addslashes(@$_REQUEST["nome"]);

$conn->setTable("tb_pastor");
$conn->setFields("pas_nome");
$conn->setDados("'$nome'");
$conn->insert();

$msg = base64_encode("<div id=\"msg\" class=\"alert alert-success\" role=\"alert\"> <b> Pastor cadastrado com sucesso </b></div>");

header("Location: listar-pastores?msg=$msg");

?>