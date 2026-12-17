<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include("../bd/ManipulaDados.php");
include("../bd/Upload.class.php");

$id = @$_REQUEST["id"];
$nome = addslashes(@$_REQUEST["nome"]);
$endereco = addslashes(@$_REQUEST["endereco"]);
if(!empty($_REQUEST["idMembroSelecionado"])){
	$idMembroSelecionado = addslashes(@$_REQUEST["idMembroSelecionado"]);
}else{
	$idMembroSelecionado = 'NULL';
}
//$idMembroSelecionado = addslashes(@$_REQUEST["idMembroSelecionado"]);

$img = array_filter($_FILES["imagem"]);

$upload = new Upload($img, "../img/congregacoes/");
$img = $upload->salvar();

$conn = new ManipulaDados();

$conn->setTable("tb_congregacao");
$conn->setFields("cong_nome = '$nome', cong_endereco =  '$endereco', cong_idResponsavel = $idMembroSelecionado");
$conn->setFieldId('idCongregacao');
$conn->setValueId($id);
$conn->update();

$conn->setTable("tb_img_congregacao");
$conn->setFields("img_link, img_idCongregacao");

for ($i = 0; $i < count($img); $i++) {
	$img[$i] = $upload->corta_string($img[$i],'../');
	$conn->setDados("'$img[$i]', $id");
	$conn->insert();
}

$msg = base64_encode("<div id=\"msg\" class=\"alert alert-success\" role=\"alert\"> Congregação alterado com sucesso </div>");

header("Location: listar-congregacoes?msg=$msg");

?>