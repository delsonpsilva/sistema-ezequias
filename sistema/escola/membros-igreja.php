<?php
// Busca de membros da igreja para a tela de aluno (só equipe logada da EBD).
require_once __DIR__ . '/app/nucleo.php';
ebd_exigir_equipe();
require_once __DIR__ . '/app/integracao_igreja.php';
header('Content-Type: application/json; charset=utf-8');
try {
  ig_instalar();
  if (isset($_GET['aluno'])) {
    $a = ig_q("SELECT id, id_membro, vinculo FROM alunos WHERE id = ?", array((int)$_GET['aluno']));
    $m = ($a && $a[0]['id_membro']) ? (ig_membros()[(int)$a[0]['id_membro']] ?? null) : null;
    echo json_encode(array('ok' => true, 'id_membro' => $a ? (int)$a[0]['id_membro'] : 0, 'vinculo' => $a ? $a[0]['vinculo'] : null, 'membro' => $m));
    exit;
  }
  $q = ig_norm($_GET['q'] ?? '');
  if (mb_strlen($q) < 2) { echo '{"ok":true,"membros":[]}'; exit; }
  $alunoDe = array();
  foreach (ig_q("SELECT a.id, a.id_membro, a.status, c.nome_classe FROM alunos a LEFT JOIN classes c ON c.id = a.classe_id WHERE a.id_membro IS NOT NULL") as $r)
    $alunoDe[(int)$r['id_membro']] = array('id' => (int)$r['id'], 'classe' => $r['nome_classe'], 'status' => $r['status']);
  $pal = explode(' ', $q); $res = array();
  foreach (ig_membros() as $m) {
    $n = ig_norm($m['nome']); $ok = true;
    foreach ($pal as $p) if (strpos($n, $p) === false) { $ok = false; break; }
    if (!$ok && ctype_digit($q) && (int)$q === (int)$m['id']) $ok = true;
    if (!$ok) continue;
    $m['aluno'] = $alunoDe[(int)$m['id']] ?? null;
    $res[] = $m;
    if (count($res) >= 15) break;
  }
  echo json_encode(array('ok' => true, 'membros' => $res));
} catch (Throwable $e) { echo json_encode(array('ok' => false, 'erro' => $e->getMessage())); }
