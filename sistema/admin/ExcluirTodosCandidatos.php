<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
$idBatismo = @$_REQUEST["id"];

include("../bd/ManipulaDados.php");

$conn = new ManipulaDados();

$conn->setTable("tb_batismo");
$conn->setFields("*");
$qrBatismo = $conn->getDados("");

while($dadosBat = mysql_fetch_assoc($qrBatismo)){
	$idBatismo = $dadosBat['idBatismo'];
	$conn->setTable("tb_batismo");
	$conn->setFieldId("idBatismo");
	$conn->setValueId("$idBatismo");
	$conn->delete();
}

$msg = base64_encode("Candidatos excluídos com sucesso");

header("Location: batismo?msg=$msg&type=1");

?>