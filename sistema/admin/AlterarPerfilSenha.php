<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
@include_once("../conf.php");
session_start();
verifica();
testeNivel(1);
include_once("../bd/ManipulaDados.php");

$id = $_SESSION["idUsuario"];
$verificaSenha = hash("SHA512", $_REQUEST['senhaAtual'].SECURITY_HASH);

$novaSenha = @$_REQUEST['senha1'];

$senha = hash("SHA512", $novaSenha.SECURITY_HASH);
$hash = password_hash($senha, PASSWORD_BCRYPT, ['cost'=>8]);

$conn = new ManipulaDados();
$conn->setTable("tb_usuario");
$conn->setFields("*");

$qr = $conn->getDados("WHERE idUsuario = '$id' AND usu_senha = '$verificaSenha'");

$total = mysql_num_rows($qr);

if($total == 0){
	$msg = base64_encode("Senha Atual inválida!");
	$tipo = 2;
}else{

	$conn->setTable("tb_usuario");
	$conn->setFields("usu_senha = '$senha', usu_hash = '$hash'");
	$conn->setFieldId('idUsuario');
	$conn->setValueId($id);

	$conn->update();

	$msg = base64_encode("Senha alterada com sucesso!");
	$tipo = 1;
}

header("Location: perfil?msg=$msg&type=$tipo");

?>