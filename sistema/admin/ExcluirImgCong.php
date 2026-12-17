<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
include("../bd/Upload.class.php");
session_start();
verifica();
testeNivel(1);
$idImg = @$_REQUEST["idImg"];
$idCong = @$_REQUEST["idCong"];

include("../bd/ManipulaDados.php");

$conn = new ManipulaDados();
$deletaImg = new Upload();

$conn->setTable("tb_img_congregacao");
$conn->setFields("*");
$qrApagaFoto = $conn->getDados("WHERE idImagem = $idImg");
$dadosFoto = mysql_fetch_assoc($qrApagaFoto);

$path = '../'.$dadosFoto['img_link'];

if(file_exists($path)){
	unlink($path);
}

$conn->setTable("tb_img_congregacao");
$conn->setFieldId("idImagem");
$conn->setValueId("$idImg");
$conn->delete();

$msg = base64_encode("Imagem excluída com sucesso");

header("Location: alterar-congregacao?id=$idCong&msg=$msg");

?>