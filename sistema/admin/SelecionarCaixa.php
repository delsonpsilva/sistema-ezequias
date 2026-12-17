<?php require_once __DIR__.'/../_guarda.php'; ?><?php 
session_start();
$caixa = $_GET['caixa'];
$nome = $_GET['nome'];

$_SESSION['idCaixa'] = $caixa;
$_SESSION['nomeCaixa'] = $nome;

?>