<?php
// Conferência da integração EBD <-> cadastro da igreja.
require_once __DIR__ . '/app/nucleo.php';
ebd_exigir_equipe();
require_once __DIR__ . '/app/integracao_igreja.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
$ehGeral = true;
try { if (function_exists('eu_geral')) $ehGeral = (bool)eu_geral(); } catch (Throwable $e) { $ehGeral = true; }
function ig_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function ig_br($d) { return ($d && preg_match('#^(\d{4})-(\d{2})-(\d{2})#', $d, $m)) ? "$m[3]/$m[2]/$m[1]" : ''; }
if (empty($_SESSION['ig_tk'])) $_SESSION['ig_tk'] = bin2hex(random_bytes(16));
$tk = $_SESSION['ig_tk'];
$erro = '';
try { ig_instalar(); $mem = ig_membros(isset($_GET['atualizar'])); } catch (Throwable $e) { $erro = $e->getMessage(); $mem = array(); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$erro) {
  $msg = array('erro', 'Ação inválida.');
  if (!$ehGeral) $msg = array('erro', 'Só a coordenação geral da EBD pode alterar as ligações.');
  elseif (!hash_equals($tk, (string)($_POST['tk'] ?? ''))) $msg = array('erro', 'A página ficou aberta muito tempo. Tente de novo.');
  else {
    try {
      $a = (string)($_POST['acao'] ?? ''); $id = (int)($_POST['aluno'] ?? 0);
      if ($a === 'auto') { $n = ig_ligar_identicos(); $msg = array('ok', $n . ' aluno(s) ligados automaticamente (nome idêntico ao do membro).'); }
      elseif ($a === 'sinc') { $n = ig_sincronizar(); $msg = array('ok', $n ? $n . ' nome(s) atualizados conforme o cadastro da igreja.' : 'Todos os nomes já estão iguais aos da igreja.'); }
      elseif ($a === 'ligar') { $r = ig_ligar($id, (int)($_POST['membro'] ?? 0), 'ligar_conferencia'); $msg = array($r[0] ? 'ok' : 'erro', $r[1]); }
      elseif ($a === 'nao_membro') { $r = ig_desligar($id, true); $msg = array($r[0] ? 'ok' : 'erro', $r[1]); }
      elseif ($a === 'desligar') { $r = ig_desligar($id, false); $msg = array($r[0] ? 'ok' : 'erro', $r[1]); }
    } catch (Throwable $e) { $msg = array('erro', 'Não foi possível concluir: ' . $e->getMessage()); }
  }
  $_SESSION['ig_msg'] = $msg;
  header('Location: integracao-igreja.php' . (isset($_POST['aba']) ? '?aba=' . preg_replace('/[^a-z_]/', '', $_POST['aba']) : '')); exit;
}
$flash = $_SESSION['ig_msg'] ?? null; unset($_SESSION['ig_msg']);
$aba = preg_replace('/[^a-z_]/', '', $_GET['aba'] ?? 'conferir');

$alunos = $erro ? array() : ig_q("SELECT a.id, a.nome_aluno, a.status, a.data_nascimento, a.id_membro, a.vinculo, c.nome_classe FROM alunos a LEFT JOIN classes c ON c.id = a.classe_id ORDER BY a.nome_aluno");
$pend = array(); $lig = array(); $nao = array(); $usados = array();
foreach ($alunos as $a) {
  if ($a['id_membro']) { $lig[] = $a; $usados[(int)$a['id_membro']] = (int)$a['id']; }
  elseif ($a['vinculo'] === 'nao_membro') $nao[] = $a;
  else $pend[] = $a;
}
// Sugestões para os pendentes
$sug = array(); $identicos = 0;
foreach ($pend as $a) {
  $c = array();
  foreach ($mem as $m) { $p = ig_parecido($a['nome_aluno'], $m['nome']); if ($p >= 45) $c[] = array($p, $m); }
  usort($c, function ($x, $y) { return $y[0] - $x[0]; });
  $sug[(int)$a['id']] = array_slice($c, 0, 4);
  if ($c && $c[0][0] === 100) $identicos++;
}
$difNome = 0; foreach ($lig as $a) { $m = $mem[(int)$a['id_membro']] ?? null; if ($m && $m['nome'] !== $a['nome_aluno']) $difNome++; }
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Integração com a igreja — EBD</title>
<style>
:root{--cor:#4f46e5}
*{box-sizing:border-box}body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;background:#f1f5f9;color:#0f172a;font-size:15px}
header{background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;padding:18px 16px 40px}
header .in,main{max-width:1000px;margin:0 auto}header h1{margin:0;font-size:20px}header p{margin:4px 0 0;opacity:.9;font-size:14px}
header a{color:#fff;opacity:.9;font-size:14px}
main{margin-top:-26px;padding:0 12px 40px}
.card{background:#fff;border-radius:14px;padding:16px;margin-bottom:14px;box-shadow:0 1px 3px rgba(15,23,42,.08)}
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:14px}
.kpi{background:#fff;border-radius:12px;padding:12px;box-shadow:0 1px 3px rgba(15,23,42,.08);border-left:4px solid #94a3b8}
.kpi b{display:block;font-size:24px}.kpi small{color:#64748b}
.kpi.ok{border-color:#16a34a}.kpi.am{border-color:#eab308}.kpi.az{border-color:#2563eb}
.msg{padding:12px 14px;border-radius:10px;margin-bottom:14px;font-weight:600}.msg.ok{background:#ecfdf5;color:#047857}.msg.erro{background:#fef2f2;color:#b91c1c}
.abas{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}.abas a{padding:9px 14px;border-radius:999px;background:#fff;color:#334155;text-decoration:none;font-weight:600;box-shadow:0 1px 2px rgba(0,0,0,.06)}.abas a.on{background:var(--cor);color:#fff}
.btn{display:inline-block;border:0;border-radius:9px;padding:8px 12px;font:inherit;font-size:14px;font-weight:600;cursor:pointer;background:var(--cor);color:#fff;text-decoration:none}
.btn.cinza{background:#e2e8f0;color:#0f172a}.btn.verde{background:#16a34a}.btn.peq{padding:5px 9px;font-size:13px}
.al{border-top:1px solid #eef0f6;padding:12px 0}.al:first-child{border:0}
.al .t{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}
.mu{color:#64748b;font-size:13px}
.sug{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.sug form{display:inline}
.sug button{border:1px solid #c7d2fe;background:#eef2ff;color:#3730a3;border-radius:10px;padding:6px 10px;font:inherit;font-size:13px;cursor:pointer;text-align:left}
.sug button.cem{border-color:#86efac;background:#dcfce7;color:#14532d}
.sug button small{display:block;color:#64748b;font-size:11.5px}
.busca{display:flex;gap:6px;margin-top:8px;flex-wrap:wrap}.busca input{flex:1;min-width:200px;padding:8px 10px;border:1px solid #cbd5e1;border-radius:9px;font:inherit}
table{width:100%;border-collapse:collapse;font-size:14px}th,td{padding:8px;border-bottom:1px solid #eef0f6;text-align:left;vertical-align:top}th{background:#f8fafc;color:#475569}
.tag{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:700;background:#e2e8f0}.tag.am{background:#fef9c3;color:#854d0e}
@media(max-width:700px){.kpis{grid-template-columns:1fr 1fr}.esc{display:none}}
</style>
</head>
<body>
<header><div class="in">
  <a href="aluno.php">← Alunos</a>
  <h1>⇄ Integração com o cadastro da igreja</h1>
  <p>O cadastro da igreja é o principal. Cada aluno da EBD que é membro fica ligado ao seu código na igreja — um só cadastro por pessoa.</p>
</div></header>
<main>
<?php if ($erro) { ?><div class="msg erro">Não foi possível falar com o sistema da igreja: <?= ig_h($erro) ?></div><?php } ?>
<?php if ($flash) { ?><div class="msg <?= $flash[0] === 'ok' ? 'ok' : 'erro' ?>"><?= ig_h($flash[1]) ?></div><?php } ?>
<?php if (!$ehGeral) { ?><div class="msg erro">Você pode consultar esta tela, mas só a coordenação geral pode alterar as ligações.</div><?php } ?>
<div class="kpis">
  <div class="kpi ok"><b><?= count($lig) ?></b><small>ligados à igreja</small></div>
  <div class="kpi am"><b><?= count($pend) ?></b><small>a conferir</small></div>
  <div class="kpi"><b><?= count($nao) ?></b><small>não são membros</small></div>
  <div class="kpi az"><b><?= count($mem) ?></b><small>membros na igreja</small></div>
</div>
<?php if ($ehGeral && !$erro && ($identicos || $difNome)) { ?>
<div class="card" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
  <?php if ($identicos) { ?><form method="post" onsubmit="return confirm('Ligar automaticamente os <?= $identicos ?> aluno(s) cujo nome é idêntico ao de um membro? O nome e o nascimento passam a vir do cadastro da igreja.')"><input type="hidden" name="tk" value="<?= $tk ?>"><input type="hidden" name="acao" value="auto"><button class="btn verde">Ligar os <?= $identicos ?> nomes idênticos</button></form><?php } ?>
  <?php if ($difNome) { ?><form method="post" onsubmit="return confirm('Atualizar <?= $difNome ?> nome(s) da EBD para ficarem iguais ao cadastro da igreja?')"><input type="hidden" name="tk" value="<?= $tk ?>"><input type="hidden" name="acao" value="sinc"><input type="hidden" name="aba" value="ligados"><button class="btn">Igualar <?= $difNome ?> nome(s) ao da igreja</button></form><?php } ?>
  <span class="mu">Tudo fica registrado e pode ser desfeito aluno por aluno.</span>
</div>
<?php } ?>
<div class="abas">
  <a href="?aba=conferir" class="<?= $aba === 'conferir' ? 'on' : '' ?>">A conferir (<?= count($pend) ?>)</a>
  <a href="?aba=ligados" class="<?= $aba === 'ligados' ? 'on' : '' ?>">Ligados (<?= count($lig) ?>)</a>
  <a href="?aba=nao" class="<?= $aba === 'nao' ? 'on' : '' ?>">Não são membros (<?= count($nao) ?>)</a>
  <a href="?aba=<?= ig_h($aba) ?>&atualizar=1" style="background:transparent;box-shadow:none;color:#4f46e5">↻ Recarregar membros da igreja</a>
</div>
<datalist id="lista-membros"><?php foreach ($mem as $m) { if (isset($usados[(int)$m['id']])) continue; ?><option value="<?= (int)$m['id'] ?> — <?= ig_h($m['nome']) ?><?= $m['cong'] ? ' (' . ig_h($m['cong']) . ')' : '' ?>"></option><?php } ?></datalist>

<?php if ($aba === 'conferir') { ?>
<div class="card">
  <?php if (!$pend) { ?><p class="mu" style="text-align:center;padding:20px">Nenhum aluno para conferir. 🎉</p><?php } ?>
  <?php foreach ($pend as $a) { $s = $sug[(int)$a['id']]; ?>
  <div class="al">
    <div class="t">
      <div><b><?= ig_h($a['nome_aluno']) ?></b> <span class="mu">· aluno nº <?= (int)$a['id'] ?> · <?= ig_h($a['nome_classe'] ?: 'sem classe') ?><?= $a['status'] !== 'ATIVO' ? ' · inativo' : '' ?><?= $a['data_nascimento'] ? ' · nasc. ' . ig_br($a['data_nascimento']) : '' ?></span></div>
      <?php if ($ehGeral) { ?><form method="post" onsubmit="return confirm('Marcar <?= ig_h(addslashes($a['nome_aluno'])) ?> como NÃO membro da igreja?')"><input type="hidden" name="tk" value="<?= $tk ?>"><input type="hidden" name="acao" value="nao_membro"><input type="hidden" name="aluno" value="<?= (int)$a['id'] ?>"><button class="btn cinza peq">Não é membro</button></form><?php } ?>
    </div>
    <?php if ($s) { ?><div class="sug"><?php foreach ($s as $x) { $m = $x[1]; $ja = isset($usados[(int)$m['id']]); ?>
      <form method="post" onsubmit="return confirm('Ligar este aluno ao membro nº <?= (int)$m['id'] ?> — <?= ig_h(addslashes($m['nome'])) ?>?\nO nome na EBD passa a ser o do cadastro da igreja.')">
        <input type="hidden" name="tk" value="<?= $tk ?>"><input type="hidden" name="acao" value="ligar"><input type="hidden" name="aluno" value="<?= (int)$a['id'] ?>"><input type="hidden" name="membro" value="<?= (int)$m['id'] ?>">
        <button class="<?= $x[0] === 100 ? 'cem' : '' ?>" <?= ($ja || !$ehGeral) ? 'disabled title="Já ligado a outro aluno"' : '' ?>><?= ig_h($m['nome']) ?> <small>nº <?= (int)$m['id'] ?><?= $m['cong'] ? ' · ' . ig_h($m['cong']) : '' ?><?= $m['nasc'] ? ' · ' . ig_br($m['nasc']) : '' ?> · <?= $x[0] ?>% parecido<?= $ja ? ' · já ligado' : '' ?></small></button>
      </form>
    <?php } ?></div><?php } else { ?><p class="mu" style="margin:6px 0 0">Nenhum membro com nome parecido.</p><?php } ?>
    <?php if ($ehGeral) { ?>
    <form method="post" class="busca" onsubmit="var v=this.membro_txt.value.match(/^(\d+)/);if(!v){alert('Escolha um membro da lista.');return false;}this.membro.value=v[1];return confirm('Ligar ao membro nº '+v[1]+'?')">
      <input type="hidden" name="tk" value="<?= $tk ?>"><input type="hidden" name="acao" value="ligar"><input type="hidden" name="aluno" value="<?= (int)$a['id'] ?>"><input type="hidden" name="membro">
      <input name="membro_txt" list="lista-membros" placeholder="Ou procure outro membro pelo nome ou código"><button class="btn peq">Ligar</button>
    </form>
    <?php } ?>
  </div>
  <?php } ?>
</div>
<?php } elseif ($aba === 'ligados') { ?>
<div class="card" style="overflow-x:auto">
  <table><thead><tr><th>Aluno na EBD</th><th>Membro na igreja</th><th class="esc">Classe</th><th></th></tr></thead><tbody>
  <?php foreach ($lig as $a) { $m = $mem[(int)$a['id_membro']] ?? null; ?>
    <tr>
      <td><?= ig_h($a['nome_aluno']) ?><br><span class="mu">aluno nº <?= (int)$a['id'] ?></span></td>
      <td><?php if ($m) { ?><?= ig_h($m['nome']) ?><?= $m['nome'] !== $a['nome_aluno'] ? ' <span class="tag am">nome diferente</span>' : '' ?><br><span class="mu">membro nº <?= (int)$m['id'] ?><?= $m['cong'] ? ' · ' . ig_h($m['cong']) : '' ?></span><?php } else { ?><span class="tag am">membro nº <?= (int)$a['id_membro'] ?> não encontrado na igreja</span><?php } ?></td>
      <td class="esc"><?= ig_h($a['nome_classe']) ?></td>
      <td><?php if ($ehGeral) { ?><form method="post" onsubmit="return confirm('Desfazer a ligação deste aluno?')"><input type="hidden" name="tk" value="<?= $tk ?>"><input type="hidden" name="acao" value="desligar"><input type="hidden" name="aba" value="ligados"><input type="hidden" name="aluno" value="<?= (int)$a['id'] ?>"><button class="btn cinza peq">Desfazer</button></form><?php } ?></td>
    </tr>
  <?php } ?>
  <?php if (!$lig) { ?><tr><td colspan="4" class="mu">Nenhum aluno ligado ainda.</td></tr><?php } ?>
  </tbody></table>
</div>
<?php } else { ?>
<div class="card">
  <?php if (!$nao) { ?><p class="mu">Nenhum aluno marcado como não membro.</p><?php } ?>
  <?php foreach ($nao as $a) { ?>
    <div class="al"><div class="t"><div><b><?= ig_h($a['nome_aluno']) ?></b> <span class="mu">· aluno nº <?= (int)$a['id'] ?> · <?= ig_h($a['nome_classe']) ?></span></div>
    <?php if ($ehGeral) { ?><form method="post"><input type="hidden" name="tk" value="<?= $tk ?>"><input type="hidden" name="acao" value="desligar"><input type="hidden" name="aba" value="nao"><input type="hidden" name="aluno" value="<?= (int)$a['id'] ?>"><button class="btn cinza peq">Voltar para "a conferir"</button></form><?php } ?></div></div>
  <?php } ?>
</div>
<?php } ?>
</main>
</body>
</html>
