<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(3);
include("../bd/ManipulaDados.php");
include("../bd/Upload.class.php");

$conn = new ManipulaDados();

$nome = addslashes(@$_REQUEST["nome"]);
$endereco = addslashes(@$_REQUEST["endereco"]);
$idMembroSelecionado = addslashes(@$_REQUEST["idMembroSelecionado"]);
$img = array_filter($_FILES["imagem"]);

$upload = new Upload($img, "../img/congregacoes/");
$img = $upload->salvar();

$conn->setTable("tb_congregacao");
$conn->setFields("cong_nome, cong_endereco, cong_idResponsavel");
$conn->setDados("'$nome', '$endereco', $idMembroSelecionado");
$idCong = $conn->insert();

$conn->setTable("tb_img_congregacao");
$conn->setFields("img_link, img_idCongregacao");

for ($i = 0; $i < count($img); $i++) {
	$img[$i] = $upload->corta_string($img[$i],'../');
	$conn->setDados("'$img[$i]', $idCong");
	$conn->insert();
}

$msg = base64_encode("<div id=\"msg\" class=\"alert alert-success\" role=\"alert\">Congregação cadastrada com sucesso</div>");

header("Location: listar-congregacoes?msg=$msg");

?>