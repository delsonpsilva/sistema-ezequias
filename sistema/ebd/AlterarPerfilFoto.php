<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
/* nivel: guarda da EBD */;
include_once("../bd/ManipulaDados.php");
include("../bd/Upload.class.php");

$id = @$_REQUEST["id"];

$apagaFoto = new ManipulaDados();
$apagaFoto->setTable("tb_usuario");
$apagaFoto->setFields("*");
$qrApagaFoto = $apagaFoto->getDados("WHERE idUsuario = $id AND usu_foto = 'img/user-default.png'");
$totalFoto = mysql_num_rows($qrApagaFoto);
if($totalFoto){
	$dadosFoto = mysql_fetch_assoc($qrApagaFoto);
	$caminhoFoto = $dadosFoto['usu_foto'];

	if($caminhoFoto != 'img/user-default.png'){
		$deletaImg = new Upload();
		$deletaImg->apagar($caminhoFoto);
	}
}

$img = array_filter($_FILES["imagem"]);

$upload = new Upload($img, "../img/users/");
$img = $upload->salvar();
$img = $img[0];

$usuario = new ManipulaDados();

$usuario->setTable("tb_usuario");
$usuario->setFields("usu_foto = '$img'");
$usuario->setFieldId('idUsuario');
$usuario->setValueId($id);

$usuario->update();

$msg = base64_encode("<div id=\"msg\" class=\"alert alert-success\" role=\"alert\"> <b> Imagem alterada com sucesso </b></div>");

header("Location: perfil?msg=$msg#content");

?>