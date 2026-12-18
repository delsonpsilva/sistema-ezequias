<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Busca de membros (para adicionar ao departamento) — devolve JSON
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['nivelUsuario']) || (int)$_SESSION['nivelUsuario'] > 7) { echo '[]'; exit; }
require_once __DIR__ . '/../_tema/dados.php';
$q = trim($_GET['q'] ?? '');
if (mb_strlen($q) < 2) { echo '[]'; exit; }

// departamento de congregação só enxerga os membros da congregação dele
require_once __DIR__ . '/../_tema/departamentos.php';
$p = array('%' . $q . '%', '%' . $q . '%', ctype_digit($q) ? (int)$q : 0);
$soCong = '';
$DEPA = function_exists('dep_atual') ? dep_atual() : null;
if ($DEPA && (int)($DEPA['dep_idCongregacao'] ?? 0) > 0) { $soCong = ' AND c.comp_congregacao = ?'; $p[] = (int)$DEPA['dep_idCongregacao']; }

$r = tema_linhas("SELECT m.idMembro id, m.mem_nome nome, MAX(g.cong_nome) cong FROM tb_membro m
  LEFT JOIN tb_complemento c ON c.comp_idMembro = m.idMembro LEFT JOIN tb_congregacao g ON g.idCongregacao = c.comp_congregacao
  WHERE m.mem_status = 1 AND (m.mem_nome LIKE ? OR m.mem_cpf LIKE ? OR m.idMembro = ?)" . $soCong . "
  GROUP BY m.idMembro ORDER BY m.mem_nome LIMIT 15", $p);
echo json_encode($r, JSON_UNESCAPED_UNICODE);
