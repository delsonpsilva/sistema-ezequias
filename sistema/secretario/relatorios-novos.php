<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Central de relatórios nova
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(3);
$PASTA_AREA = __DIR__;
require __DIR__ . '/../_tema/relatorios_pagina.php';
