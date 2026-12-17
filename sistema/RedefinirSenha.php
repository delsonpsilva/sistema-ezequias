<?php
@include_once("bd/ManipulaDados.php");
@include_once("conf.php");

$novaSenha = addslashes(@$_REQUEST['senha']);
$confSenha = addslashes(@$_REQUEST['confSenha']);
$hash = addslashes(@$_REQUEST['hashAtual']);

$conn = new ManipulaDados();
$conn->setTable("tb_redefinicao_senha");
$conn->setFields("*");
$qrHash = $conn->getDados("WHERE red_hash = '$hash'");
$contHash = mysql_num_rows($qrHash);

if($contHash){
	$dadosHash = mysql_fetch_assoc($qrHash);
	$idUsuario = $dadosHash['red_idUsuario'];
}
if($novaSenha != $confSenha){
	$msg = base64_encode("As senhas digitadas não são iguais. Por favor, digite novamente sua nova senha.");
	header("location: redefinir-senha?key=$hash&msg=$msg&type=2");	
}elseif(empty($novaSenha)||empty($confSenha)){
	$msg = base64_encode("Senha inválida!");
	header("location: redefinir-senha?key=$hash&msg=$msg&type=2");
}else{

	$senha = hash("SHA512", $novaSenha.SECURITY_HASH);
	$hashNovaSenha = password_hash($senha, PASSWORD_BCRYPT, ['cost'=>8]);

	$conn->setTable("tb_usuario");
	$conn->setFields("usu_senha = '$senha', usu_hash = '$hashNovaSenha'");
	$conn->setFieldId("idUsuario");
	$conn->setValueId($idUsuario);
	$conn->update();

	$msg = base64_encode("Senha alterada com sucesso!");

	header("location: login?msg=$msg");
}
?>