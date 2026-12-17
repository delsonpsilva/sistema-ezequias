<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include("../bd/ManipulaDados.php");

$id = @$_REQUEST["id"];
$descricao = @addslashes($_REQUEST["descCodigo"]);

$conn = new ManipulaDados();

$conn->setTable("tb_codigo_entrada");
$conn->setFields("codE_descricao = '$descricao'");
$conn->setFieldId('idCodigoEntrada');
$conn->setValueId($id);

$conn->update();

$msg = base64_encode("<div id='msg' class='alert alert-success'>Código alterado com sucesso</div>");

header("Location: gerenciar-codigos?msg=$msg");

?>