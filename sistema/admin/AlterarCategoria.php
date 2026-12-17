<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);

include("../bd/ManipulaDados.php");

$id = @$_REQUEST["id"];
$nome = @$_REQUEST["nome"];

$noticia = new ManipulaDados();

$noticia->setTable("tb_categoria_codigo");
$noticia->setFields("cat_nome = '$nome'");
$noticia->setFieldId('idCategoria');
$noticia->setValueId($id);

$noticia->update();

$msg = base64_encode("<div id=\"msg\" class=\"alert alert-success\" role=\"alert\"> <b> Categoria alterada com sucesso </b></div>");

header("Location: gerenciar-categorias?msg=$msg");

?>