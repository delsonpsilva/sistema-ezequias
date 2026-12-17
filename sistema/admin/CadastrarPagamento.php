<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include("../bd/ManipulaDados.php");

$idUser = $_SESSION['idUsuario'];

$conn = new ManipulaDados();

$nome = addslashes(@$_REQUEST["nome"]);
if($_REQUEST["idMembroSelecionado"]==NULL || $_REQUEST["idMembroSelecionado"]==''){
	$idMembroSelecionado = 0001;
}else{
	$idMembroSelecionado = addslashes(@$_REQUEST["idMembroSelecionado"]);
}
$valor = addslashes(@$_REQUEST["valor"]);
// aceita "1.234,56" ou "100,50" (vírgula) além de "100.50"
if (strpos((string)$valor, ",") !== false) { $valor = str_replace(",", ".", str_replace(".", "", $valor)); }
$funcao = addslashes(@$_REQUEST["funcao"]);
$valor = str_replace(",", ".", $valor);
$congregacao = addslashes(@$_REQUEST["congregacao"]);

$conn->setTable("tb_folha_pagamento");
$conn->setFields("fp_idMembro, fp_valor, fp_funcao, fp_idCongregacao, fp_status, fp_idUsuario");
$conn->setDados("$idMembroSelecionado, $valor, '$funcao', $congregacao, 1, $idUser");
$conn->insert();

$msg = base64_encode("Pessoa cadastrada com sucesso na Folha de Pagamento!");
header("Location: folha-pagamento?msg=$msg&type=1");

?>