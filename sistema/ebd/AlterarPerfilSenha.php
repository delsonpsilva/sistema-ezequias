<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
/* nivel: guarda da EBD */;
include_once("../bd/ManipulaDados.php");

$id = @$_REQUEST["id"];
$verificaSenha = md5($_REQUEST['senhaAtual']);

$novaSenha = @$_REQUEST['senha1'];

$senha = md5($novaSenha);

$busca = new ManipulaDados();
$busca->setTable("tb_usuario");
$busca->setFields("*");

$qr = $busca->getDados("WHERE idUsuario = '$id' AND usu_senha = '$verificaSenha'");

$total = mysql_num_rows($qr);

if($total == 0){
	$msg = base64_encode("<div id=\"msg\" class=\"alert alert-danger\"><b>Senha Atual inválida! </b></div>");
}else{

$usuario = new ManipulaDados();
$usuario->setTable("tb_usuario");
$usuario->setFields("usu_senha = '{$senha}'");
$usuario->setFieldId('idUsuario');
$usuario->setValueId($id);

$usuario->update();

$msg = base64_encode("<div id=\"msg\" class=\"alert alert-success\" role=\"alert\"> <b> Senha alterada com sucesso </b></div>");
}

header("Location: perfil?msg=$msg#content");

?>