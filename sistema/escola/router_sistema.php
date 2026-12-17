<?php
/**
 * Para onde cada perfil vai depois do login (atualizado out/2026).
 * Equipe (ADMIN, SEDE, SECRETARIO, COORDENADOR) -> inicio.php (novo início)
 * Professor -> chamada.php (a própria classe)
 * O painel antigo continua em Início > Mais > "Painel completo".
 */
require_once __DIR__ . '/seguranca.php';
ebd_secure_session_start();

if (empty($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$nivel = strtoupper(trim((string)($_SESSION['nivel'] ?? '')));
$classeId = (int)($_SESSION['classe_id'] ?? 0);

if (in_array($nivel, ['ADMIN', 'SEDE', 'SECRETARIO', 'COORDENADOR'], true)) {
    header('Location: inicio.php');
    exit;
}

if ($nivel === 'PROFESSOR') {
    // domingo: direto para a chamada; nos outros dias: a página da classe
    date_default_timezone_set('America/Sao_Paulo');
    header('Location: ' . ((int)date('w') === 0 ? 'chamada.php' : 'minha_classe.php'));
    exit;
}

header('Location: index.php');
exit;
