<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
/* nivel: guarda da EBD */;
include_once("../bd/ManipulaDados.php");

$id = @$_REQUEST["id"];
$nome = $_REQUEST['nome'];
$email = $_REQUEST['email'];

$usuario = new ManipulaDados();

$usuario->setTable("tb_usuario");
$usuario->setFields("usu_nome = '$nome', usu_email = '$email'");
$usuario->setFieldId('idUsuario');
$usuario->setValueId($id);

$usuario->update();

$msg = base64_encode("<div id=\"msg\" class=\"alert alert-success\" role=\"alert\"> <b> Dados alterados com sucesso </b></div>");

header("Location: perfil?msg=$msg#content");

?>