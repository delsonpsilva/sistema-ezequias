<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(3);
include("../bd/ManipulaDados.php");

$conn = new ManipulaDados();

$nome = addslashes(@$_REQUEST["nome"]);
$sexo = addslashes(@$_REQUEST["sexo"]);
$congregacao = addslashes(@$_REQUEST["congregacao"]);

$conn->setTable("tb_batismo");
$conn->setFields("mem_nome, mem_idCongregacao, mem_sexo");
$conn->setDados("'$nome', $congregacao, $sexo");
$conn->insert();

$msg = base64_encode("Candidato ao Batismo cadastrado com sucesso");

header("Location: batismo?msg=$msg&type=1");

?>