<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include("../bd/ManipulaDados.php");

$id = @$_REQUEST["id"];
$descricao = @addslashes($_REQUEST["descCodigo"]);
$categoria = @$_REQUEST["categoriaCodigo"];

$conn = new ManipulaDados();

$conn->setTable("tb_codigo_saida");
$conn->setFields("codS_descricao = '$descricao', codS_categoria = '$categoria'");
$conn->setFieldId('idCodigoSaida');
$conn->setValueId($id);
$conn->update();

$msg = base64_encode("Código alterado com sucesso");

header("Location: gerenciar-codigos?msg=$msg");

?>