<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(5);
require __DIR__ . '/../_tema/relatorio_ver.php';
