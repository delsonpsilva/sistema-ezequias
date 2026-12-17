<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
$idSaidaProduto = @$_REQUEST["id"];

include("../bd/ManipulaDados.php");

$deleta = new ManipulaDados();

$deleta->setTable("tb_saida_produto");
$deleta->setFieldId("idSaidaProduto");
$deleta->setValueId("$idSaidaProduto");
$deleta->delete();

$deleta->setTable("tb_item_saida");
$deleta->setFieldId("sai_idSaidaProduto");
$deleta->setValueId("$idSaidaProduto");
$deleta->delete();

$msg = base64_encode("<div id=\"msg\" class=\"alert alert-warning\" role=\"alert\"> Saída excluída com sucesso </div>");

header("Location: listar-saidas-produtos?msg=$msg");

?>