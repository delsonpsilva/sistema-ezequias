<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Abre o telão de aniversariantes (precisa estar logado)
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(3);
require_once __DIR__ . '/../_tema/config.php';
$q = array('k' => telao_chave());
if (!empty($_GET['semana'])) $q['semana'] = 1;
if (in_array($_GET['p'] ?? '', array('hoje', 'semana', 'mes'), true)) { $q['p'] = $_GET['p']; $q['mes'] = max(1, min(12, (int)($_GET['mes'] ?? date('n')))); $q['cong'] = (int)($_GET['cong'] ?? 0); }
header('Location: ../telao?' . http_build_query($q));
