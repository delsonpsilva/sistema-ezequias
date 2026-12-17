<?php if (($_GET["tipo"] ?? "") === "conselho") { header("Location: prestacao-missoes?ref=" . urlencode($_GET["ref"] ?? "")); exit; } ?>
<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(6);
require __DIR__ . '/../_tema/relatorio_ver.php';
