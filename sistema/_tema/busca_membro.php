<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Busca de membros (JSON) para as telas novas. A secretaria da congregação só encontra membros da própria congregação.
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['nivelUsuario'])) { echo '[]'; exit; }
require_once __DIR__ . '/dados.php';
$q = trim($_GET['q'] ?? '');
if (mb_strlen($q) < 2) { echo '[]'; exit; }
$nivel = (int)$_SESSION['nivelUsuario'];
$soCong = in_array($nivel, array(4, 5), true) ? (int)($_SESSION['congregacao'] ?? 0) : 0;
$todos = !empty($_GET['todos']);
$r = tema_linhas("SELECT m.idMembro id, m.mem_nome nome, MAX(g.cong_nome) cong, m.mem_status st FROM tb_membro m
  LEFT JOIN tb_complemento c ON c.comp_idMembro = m.idMembro LEFT JOIN tb_congregacao g ON g.idCongregacao = c.comp_congregacao
  WHERE (m.mem_nome LIKE ? OR m.mem_cpf LIKE ? OR m.idMembro = ?)" . ($todos ? '' : " AND m.mem_status = 1") . ($soCong ? " AND c.comp_congregacao = $soCong" : '') . "
  GROUP BY m.idMembro ORDER BY m.mem_nome LIMIT 20", array('%' . $q . '%', '%' . $q . '%', ctype_digit($q) ? (int)$q : 0));
echo json_encode($r, JSON_UNESCAPED_UNICODE);
