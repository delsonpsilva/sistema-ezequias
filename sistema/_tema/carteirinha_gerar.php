<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Recebe o formulário de carteirinhas e gera o PDF
require_once __DIR__ . '/carteirinha_pdf.php';
$nivel = (int)($_SESSION['nivelUsuario'] ?? 0);
$soCong = in_array($nivel, array(4, 5), true) ? (int)($_SESSION['congregacao'] ?? 0) : 0;
if (($_POST['modo'] ?? '') === 'cong') {
  $c = $soCong ?: (int)($_POST['congregacao'] ?? 0);
  $ids = array_column(tema_linhas("SELECT DISTINCT m.idMembro FROM tb_membro m JOIN tb_complemento c ON c.comp_idMembro = m.idMembro WHERE m.mem_status = 1 AND c.comp_congregacao = ?", array($c)), 'idMembro');
} else {
  $ids = (array)($_POST['membros'] ?? array());
}
$op = array('anos' => (int)($_POST['anos'] ?? 3), 'cargo' => !empty($_POST['cargo']), 'nascimento' => !empty($_POST['nascimento']), 'batismo' => !empty($_POST['batismo']));
$membros = cart_membros($ids, $soCong);
$nome = count($membros) === 1 ? 'Carteirinha - ' . cart_titulo($membros[0]['mem_nome']) . '.pdf' : 'Carteirinhas @@SIGLA@@.pdf';
cart_gerar($membros, preg_replace('/[^a-z]/', '', $_POST['tema'] ?? '@@SLUG@@'), $op, ($_POST['formato'] ?? '') === 'cartao' ? 'cartao' : 'a4', $nome);
