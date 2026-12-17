<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
$idRecibo = @$_REQUEST["idRecibo"];

include("../bd/ManipulaDados.php");

$deleta = new ManipulaDados();

$deleta->setTable("tb_recibo");
$deleta->setFieldId("idRecibo");
$deleta->setValueId("$idRecibo");
$deleta->delete();

$msg = base64_encode("Recibo excluído com sucesso");

header("Location: listar-recibos?msg=$msg&type=1");

?>