<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Códigos de operação e categorias (tela nova: cadastrar, alterar, excluir e unificar repetidos)
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(1);
$PASTA_AREA = __DIR__;
require __DIR__ . '/../_tema/codigos_pagina.php';
