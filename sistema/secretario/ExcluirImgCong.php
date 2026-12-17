<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
include("../bd/Upload.class.php");
session_start();
verifica();
testeNivel(3);
$idImg = @$_REQUEST["idImg"];
$idCong = @$_REQUEST["idCong"];

include("../bd/ManipulaDados.php");

$conn = new ManipulaDados();

$conn = new ManipulaDados();
$conn->setTable("tb_img_congregacao");
$conn->setFields("*");
$qrApagaFoto = $conn->getDados("WHERE idImagem = $idImg");
$totalFoto = mysql_num_rows($qrApagaFoto);
if($totalFoto){
	$dadosFoto = mysql_fetch_assoc($qrApagaFoto);
	$caminhoFoto = '../'.$dadosFoto['img_link'];
	$deletaImg = new Upload();
	$deletaImg->apagar($caminhoFoto);

}

$conn->setTable("tb_img_congregacao");
$conn->setFieldId("idImagem");
$conn->setValueId("$idImg");
$conn->delete();

$msg = base64_encode("<div id=\"msg\" class=\"alert alert-warning\" role=\"alert\"> <b>Imagem excluída com sucesso</b> </div>");

header("Location: alterar-congregacao?id=$idCong&msg=$msg");

?>