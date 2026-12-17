<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Gera o PDF das carteirinhas novas
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(3);
require __DIR__ . '/../_tema/carteirinha_gerar.php';
