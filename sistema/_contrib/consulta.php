<?php
// Consulta usada pela tela "Nova entrada": o que este contribuinte já deu no mês (todas as caixas que o usuário pode ver).
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
try {
  require_once __DIR__ . '/base.php';
  list($uid, $niv) = fp_sessao(); if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
  if (!$uid) { echo json_encode(array('ok' => false)); exit; }
  $cx = ct_caixas($uid, $niv); if (!$cx) { echo json_encode(array('ok' => false)); exit; }
  $nome = trim((string)($_GET['nome'] ?? '')); $mem = (int)($_GET['membro'] ?? 0);
  $data = fp_iso($_GET['data'] ?? '') ?: fp_hoje(); $ini = substr($data, 0, 7) . '-01'; $fim = date('Y-m-t', strtotime($ini));
  if (mb_strlen($nome) < 3 && $mem <= 0) { echo json_encode(array('ok' => true, 'itens' => array())); exit; }
  $db = fp_db(); $in = implode(',', array_map('intval', array_keys($cx))); $fora = implode(',', ct_codigos_fora());
  // todas as entradas do mês (das caixas que o usuário vê) e compara os nomes aqui: pega também "Sousa/Souza", acentos e nome abreviado
  $s = $db->prepare("SELECT e.idEntrada id, e.ent_data d, e.ent_valor v, e.ent_idOperacao op, e.ent_idCaixa cx, e.ent_nomeContribuinte n, e.ent_idMembro m,
      (SELECT MAX(codE_descricao) FROM tb_codigo_entrada WHERE codE_numero = e.ent_idOperacao) cd
    FROM tb_entrada e WHERE e.ent_data BETWEEN ? AND ? AND e.ent_idCaixa IN ($in) AND e.ent_idOperacao NOT IN ($fora) ORDER BY e.ent_data, e.idEntrada");
  $s->execute(array($ini, $fim));
  $it = array();
  foreach ($s->fetchAll() as $r) {
    $tipo = mb_strlen($nome) >= 3 ? ct_compara($nome, $r['n']) : '';
    if ($tipo === '' && $mem > 1 && (int)$r['m'] === $mem) $tipo = 'igual';   // código de membro só vale se for de verdade (o nº 1 é usado para todos)
    if ($tipo === '') continue;
    $it[] = array('id' => (int)$r['id'], 'data' => fp_br($r['d']), 'valor' => round((float)$r['v'], 2), 'valorTxt' => fp_moeda($r['v']), 'op' => (int)$r['op'], 'codigo' => (string)$r['cd'], 'caixa' => $cx[(int)$r['cx']] ?? '', 'nome' => trim((string)$r['n']), 'parecido' => $tipo === 'parecido');
    if (count($it) >= 30) break;
  }
  echo json_encode(array('ok' => true, 'mes' => fp_mes_nome((int)substr($ini, 5, 2)) . '/' . substr($ini, 0, 4), 'itens' => $it), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) { echo json_encode(array('ok' => false)); }
