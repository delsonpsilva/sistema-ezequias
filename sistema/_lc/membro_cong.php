<?php require_once __DIR__ . '/../_guarda.php';
// Quando o nome digitado é exatamente o de UM membro, devolve o código e a congregação dele.
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/base.php';
$n = trim(preg_replace('/\s+/', ' ', (string)(isset($_GET['nome']) ? $_GET['nome'] : '')));
if (mb_strlen($n) < 3) { echo json_encode(array('ok' => false)); exit; }
try {
  $st = lc_db()->prepare("SELECT m.idMembro, c.comp_congregacao FROM tb_membro m INNER JOIN tb_complemento c ON c.comp_idMembro = m.idMembro WHERE TRIM(m.mem_nome) = ? LIMIT 2");
  $st->execute(array($n));
  $r = $st->fetchAll();
  if (count($r) === 1) echo json_encode(array('ok' => true, 'unico' => true, 'idMembro' => (int)$r[0]['idMembro'], 'congregacao' => (int)$r[0]['comp_congregacao']));
  else echo json_encode(array('ok' => true, 'unico' => false, 'qtd' => count($r)));
} catch (Throwable $e) { echo json_encode(array('ok' => false)); }
