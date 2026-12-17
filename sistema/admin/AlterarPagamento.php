<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include("../bd/ManipulaDados.php");

$id = @$_REQUEST["id"];
if($_REQUEST["idMembroSelecionado"]==NULL || $_REQUEST["idMembroSelecionado"]==''){
	$idMembroSelecionado = 0001;
}else{
	$idMembroSelecionado = addslashes(@$_REQUEST["idMembroSelecionado"]);
}
$funcao = @$_REQUEST["funcao"];
$valor = addslashes(@$_REQUEST["valor"]);
// aceita "1.234,56" ou "100,50" (vírgula) além de "100.50"
if (strpos((string)$valor, ",") !== false) { $valor = str_replace(",", ".", str_replace(".", "", $valor)); }
$status = @$_REQUEST["status"];
$congregacao = addslashes(@$_REQUEST["congregacao"]);

$conn = new ManipulaDados();

$conn->setTable("tb_folha_pagamento");
$conn->setFields("fp_idMembro = $idMembroSelecionado, fp_valor = $valor, fp_funcao = '$funcao', fp_idCongregacao = $congregacao, fp_status = $status");
$conn->setFieldId('idPessoa');
$conn->setValueId($id);

$conn->update();

$msg = base64_encode("Pagamento alterado com sucesso");

header("Location: folha-pagamento?msg=$msg&type=1");

?>