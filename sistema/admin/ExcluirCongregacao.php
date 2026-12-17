<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
$id = @$_REQUEST["id"];

include("../bd/ManipulaDados.php");

$deleta = new ManipulaDados();

$deleta->setTable("tb_congregacao");
$deleta->setFieldId("idCongregacao");
$deleta->setValueId("$id");
$deleta->delete();

$msg = base64_encode("<div id=\"msg\" class=\"alert alert-success\" role=\"alert\">Congregação excluida com sucesso</div>");

header("Location: listar-congregacoes?msg=$msg");

?>