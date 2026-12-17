<?php
@include_once("bd/ManipulaDados.php");
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

$conn = new ManipulaDados();

$email = addslashes(@$_REQUEST['emailRedefinicao']);
$destinatario = filter_var($_REQUEST['emailRedefinicao'], FILTER_SANITIZE_EMAIL);

$conn->setTable("tb_usuario");
$conn->setFields("*");
$qrEmail = $conn->getDados("WHERE usu_email = '$email'");
$contEmail = mysql_num_rows($qrEmail);

date_default_timezone_set('America/Fortaleza');
$dataExpiracao = date('Y-m-d H:i:s', strtotime('+2 hour'));
$dataAtual = date('Y-m-d H:i:s');

if($contEmail){

	$dadosUsuario = mysql_fetch_assoc($qrEmail);
	$idUser = $dadosUsuario['idUsuario'];
	$nomeUser = $dadosUsuario['usu_nome'];
	$hash = md5(time().$idUser.$nomeUser);

	$conn->setTable("tb_redefinicao_senha");
	$conn->setFields("red_idUsuario, red_hash, red_expiracao, red_data_pedido");
	$conn->setDados("'$idUser','$hash', '$dataExpiracao', '$dataAtual'");
	$conn->insert();

	$dados="<html>
	<head>
	<meta charset='utf-8'>
	</head>
	<body>
	<div width='100%' style='padding:15px;' >
	<strong><p style='font-size: 22px; text-align: center;'>Redefinição de senha</p></strong>
	<p style='font-size: 20px;'>
	<h4>Olá, $nomeUser</h4>
	<p>Recentemente você solicitou uma redefinição da sua senha no nosso sistema. Para prosseguir com a solicitação, <a href='https://gestao.ieadscpi.com.br/redefinir-senha?key=$hash'>clique aqui</a>.</p>
	<p>Caso não consiga clicar no link acima, copie e cole a seguinte URL no seu navegador:<br>https://gestao.ieadscpi.com.br/redefinir-senha?key=$hash</p>
	<br><br>
	<p>Se você não solicitou essa redefinição, desconsidere esse e-mail</p>
	</p>
	</div>
	</body>
	</html>";

	$mail = new PHPMailer;

	$mail->SMTPOptions = array(
		'ssl' => array(
			'verify_peer' => false,
			'verify_peer_name' => false,
			'allow_self_signed' => true
		)
	);

	//$mail->SMTPDebug = SMTP::DEBUG_SERVER;
	$mail->isSMTP();
	$mail->Host = "smtp.titan.email";
	$mail->SMTPAuth = true;
	$mail->Username = "@@EMAIL_SISTEMA@@";
	$mail->Password = "G109UtMrK9@";
	$mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
	$mail->Port = 465;

	$mail->From = "@@EMAIL_SISTEMA@@";
	$mail->FromName = "@@IGREJA_NOME_CURTO@@";

	$mail->addAddress($destinatario);
	$mail->setLanguage("pt");
	$mail->CharSet = "UTF-8";
	$mail->isHTML(true);

	$mail->Subject = "Redefinição de Senha";
	$mail->Body    = $dados;
	if(!$mail->send()) {
		$msg = base64_encode("Não foi possível enviar o e-mail. Por favor, tente novamente mais tarde.");
		$tipo=2;
	}else {
		$msg = base64_encode("E-Mail de redefinição enviado com sucesso, verifique sua caixa de entrada." );
		$tipo=1;
	}
	
	header("location: esqueci-senha?msg=$msg&type=$tipo");

}else{
	$msg = base64_encode("E-Mail não cadastrado em nosso sistema. Por favor, verifique o e-mail digitado e tente novamente. ");
	header("location: esqueci-senha?msg=$msg&type=2");
}

?>