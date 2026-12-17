<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include("../bd/ManipulaDados.php");

$idUser = $_SESSION['idUsuario'];
$id = @$_REQUEST["id"];

$conn = new ManipulaDados();

$idMembroSelecionado = addslashes(@$_REQUEST["idMembroSelecionado"]);
$descricao = addslashes(nl2br(@$_REQUEST["descricao"]));
$titulo = addslashes(@$_REQUEST["titulo"]);

$dataCorta = addslashes(@$_REQUEST["dataOcorrencia"]);
$dataCorta = explode("/", $dataCorta);
$dataFinal = $dataCorta[2].'-'.$dataCorta[1].'-'.$dataCorta[0];

$conn->setTable("tb_ocorrencia");
$conn->setFields("oc_idMembro = $idMembroSelecionado, oc_titulo = '$titulo', oc_descricao = '$descricao', oc_data = '$dataFinal', oc_idUsuario = $idUser");
$conn->setFieldId('idOcorrencia');
$conn->setValueId($id);

$conn->update();

$msg = base64_encode("Ocorrência alterada com sucesso!");

header("Location: listar-ocorrencias?msg=$msg&type=1");

?>