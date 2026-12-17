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

$status = addslashes(@$_REQUEST["status"]);

$conn->setTable("tb_ocorrencia");
$conn->setFields("oc_idMembro, oc_titulo, oc_descricao, oc_data, oc_idUsuario");
$conn->setDados("$idMembroSelecionado, '$titulo', '$descricao', '$dataFinal', $idUser");
$conn->insert();


if (@$_REQUEST['status']!=NULL) {
	$status = addslashes(@$_REQUEST['status']);
}else{
	$status = 0;
}

if($status != 0){
	$conn->setTable("tb_membro");
	$conn->setFields("mem_status = '$status'");
	$conn->setFieldId('idMembro');
	$conn->setValueId($idMembroSelecionado);
	$conn->update();
}

$msg = base64_encode("Ocorrência cadastrada com sucesso!");

header("Location: listar-ocorrencias?msg=$msg&type=1");

?>