<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
$id = @$_REQUEST["id"];

include("../bd/ManipulaDados.php");

$conn = new ManipulaDados();

$conn->setTable("tb_evento");
$conn->setFieldId("idEvento");
$conn->setValueId("$id");
$conn->delete();

$msg = base64_encode("<div class='alert alert-warning' id='msg' > Evento excluído com sucesso </div>");

header("Location: calendario?msg=$msg");

?>