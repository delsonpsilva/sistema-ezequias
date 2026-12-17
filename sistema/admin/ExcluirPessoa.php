<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
$id = @$_REQUEST["id"];

include("../bd/ManipulaDados.php");

$deleta = new ManipulaDados();

$deleta->setTable("tb_folha_pagamento");
$deleta->setFieldId("idPessoa");
$deleta->setValueId("$id");
$deleta->delete();

$msg = base64_encode("Pessoa excluída da Folha de Pagamento com sucesso");

header("Location: folha-pagamento?msg=$msg");

?>