<?php
// Classe de cada professor (só equipe: admin, sede, secretário, coordenador). Professor sem classe fica bloqueado na chamada.
require_once __DIR__ . '/app/nucleo.php';
ebd_exigir_equipe();
global $conn;
function pc_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$cols = array(); $r = $conn->query("SHOW COLUMNS FROM usuarios"); while ($x = $r->fetch_assoc()) $cols[] = $x['Field'];
$colNome = null; foreach (array('nome', 'nome_usuario', 'nome_completo', 'usuario', 'login') as $c) if (in_array($c, $cols, true)) { $colNome = $c; break; }
$temCong = in_array('congregacao_id', $cols, true);
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (empty($_SESSION['pc_tk'])) $_SESSION['pc_tk'] = bin2hex(random_bytes(16));
$geral = function_exists('eu_geral') ? eu_geral() : true;
$minhaCong = (int)(eu()['congregacao_id'] ?? 0);
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && hash_equals($_SESSION['pc_tk'], (string)($_POST['tk'] ?? ''))) {
  $uid = (int)$_POST['usuario']; $cid = (int)$_POST['classe'];
  $st = $conn->prepare("SELECT u.id" . ($temCong ? ", u.congregacao_id" : "") . " FROM usuarios u WHERE u.id = ? AND UPPER(u.nivel) = 'PROFESSOR'");
  $st->bind_param('i', $uid); $st->execute(); $u = $st->get_result()->fetch_assoc();
  $ok = $u && ($geral || !$temCong || (int)$u['congregacao_id'] === $minhaCong);
  if ($ok && $cid > 0) { $st = $conn->prepare("SELECT id FROM classes WHERE id = ?"); $st->bind_param('i', $cid); $st->execute(); $ok = (bool)$st->get_result()->fetch_assoc(); }
  if ($ok) {
    $st = $conn->prepare("UPDATE usuarios SET classe_id = ? WHERE id = ?"); $st->bind_param('ii', $cid, $uid); $st->execute();
    if (function_exists('ebd_log')) { try { @ebd_log('professor_classe', 'Usuário ' . $uid . ' -> classe ' . $cid); } catch (Throwable $e) { } }
    $msg = 'Classe do professor atualizada. Vale a partir do próximo login dele.';
  } else $msg = 'Não foi possível alterar este professor.';
}
$classes = array(); $r = $conn->query("SELECT id, nome_classe" . ($temCong ? ", congregacao_id" : "") . " FROM classes ORDER BY nome_classe"); while ($x = $r->fetch_assoc()) $classes[(int)$x['id']] = $x;
$sql = "SELECT id, nivel, classe_id" . ($colNome ? ", `$colNome` AS nome" : "") . ($temCong ? ", congregacao_id" : "") . " FROM usuarios WHERE UPPER(nivel) = 'PROFESSOR'" . (!$geral && $temCong ? " AND congregacao_id = " . $minhaCong : "") . " ORDER BY " . ($colNome ? "`$colNome`" : "id");
$profs = array(); $r = $conn->query($sql); while ($x = $r->fetch_assoc()) $profs[] = $x;
$sem = 0; foreach ($profs as $p) if (!isset($classes[(int)$p['classe_id']])) $sem++;
?><!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Classe dos professores</title>
<style>body{font-family:system-ui,Arial,sans-serif;background:#f1f5f9;margin:0;color:#0f172a}header{background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;padding:18px 16px}header a{color:#fff}main{max-width:820px;margin:16px auto;padding:0 12px}
.card{background:#fff;border-radius:14px;padding:14px;margin-bottom:12px;box-shadow:0 1px 3px rgba(0,0,0,.08)}.l{display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;border-top:1px solid #eef0f6;padding:10px 0}.l:first-child{border:0}
select{padding:8px;border-radius:8px;border:1px solid #cbd5e1}button{background:#4f46e5;color:#fff;border:0;border-radius:8px;padding:8px 12px;font-weight:600;cursor:pointer}.sem{color:#b91c1c;font-weight:700}.msg{background:#ecfdf5;color:#065f46;padding:10px 12px;border-radius:10px;margin-bottom:12px;font-weight:600}</style></head>
<body><header><a href="inicio.php">← Início</a><h2 style="margin:6px 0 0">Classe de cada professor</h2><div style="opacity:.9">O professor só consegue fazer a chamada da classe definida aqui.</div></header><main>
<?php if ($msg) { ?><div class="msg"><?= pc_h($msg) ?></div><?php } ?>
<?php if ($sem) { ?><div class="card sem">⚠ <?= $sem ?> professor(es) sem classe — estão bloqueados na chamada até você definir a classe.</div><?php } ?>
<div class="card"><?php if (!$profs) { ?><p>Nenhum usuário com nível PROFESSOR.</p><?php } foreach ($profs as $p) { $tem = isset($classes[(int)$p['classe_id']]); ?>
<form method="post" class="l"><input type="hidden" name="tk" value="<?= $_SESSION['pc_tk'] ?>"><input type="hidden" name="usuario" value="<?= (int)$p['id'] ?>">
<div><b><?= pc_h($p['nome'] ?? ('Usuário ' . $p['id'])) ?></b><br><small><?= $tem ? 'Classe atual: ' . pc_h($classes[(int)$p['classe_id']]['nome_classe']) : '<span class="sem">SEM CLASSE — bloqueado</span>' ?></small></div>
<div><select name="classe"><option value="0">— escolha a classe —</option><?php foreach ($classes as $c) { if (!$geral && $temCong && isset($c['congregacao_id']) && (int)$c['congregacao_id'] !== $minhaCong) continue; ?><option value="<?= (int)$c['id'] ?>" <?= (int)$p['classe_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= pc_h($c['nome_classe']) ?></option><?php } ?></select> <button>Salvar</button></div></form>
<?php } ?></div></main></body></html>
