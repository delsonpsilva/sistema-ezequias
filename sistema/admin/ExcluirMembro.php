<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
$id = @$_REQUEST["id"];

include("../bd/ManipulaDados.php");

$conn = new ManipulaDados();

$conn->setTable("tb_entrada");
$conn->setFields("*");
$qrEntrada = $conn->getDados("WHERE ent_idMembro = $id");
$totalEntrada = mysql_num_rows($qrEntrada);

$conn->setTable("tb_saida");
$conn->setFields("*");
$qrSaida = $conn->getDados("WHERE sai_idMembro = $id");
$totalSaida = mysql_num_rows($qrSaida);

$conn->setTable("tb_ocorrencia");
$conn->setFields("*");
$qrOcorr = $conn->getDados("WHERE oc_idMembro = $id");
$totalOcorr = mysql_num_rows($qrOcorr);

if($totalOcorr == 0 AND $totalEntrada == 0 AND $totalSaida == 0){

	$conn->setTable("tb_membro");
	$conn->setFieldId("idMembro");
	$conn->setValueId("$id");
	$conn->delete();

	$conn->setTable("tb_endereco");
	$conn->setFieldId("end_idMembro");
	$conn->setValueId("$id");
	$conn->delete();

	$conn->setTable("tb_complemento");
	$conn->setFieldId("comp_idMembro");
	$conn->setValueId("$id");
	$conn->delete();

	echo "Sucesso!";
}else{
	echo "Falha! Existem registros com este ID";
}

?>