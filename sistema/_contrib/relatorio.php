<?php
// Relatório "Contribuições por pessoa": cada contribuinte numa linha só por mês (e por código), mostrando quantas vezes contribuiu. 09/11/2026.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (function_exists('verifica')) verifica();
@include_once __DIR__ . '/../_trava_mes.php';
require_once __DIR__ . '/base.php';
list($uid, $niv, $unome) = fp_sessao(); if (!$uid) { header('Location: ../login'); exit; }
$cxs = ct_caixas($uid, $niv); if (!$cxs) { echo 'Sem permissão.'; exit; }
$db = fp_db(); $hoje = fp_hoje();
$ref = preg_match('/^(\d{4})-(\d{2})$/', $_GET['ref'] ?? '', $mm) && checkdate((int)$mm[2], 1, (int)$mm[1]) ? $_GET['ref'] : substr($hoje, 0, 7);
$cx = (int)($_GET['cx'] ?? 0); if (!isset($cxs[$cx])) $cx = (int)array_key_first($cxs);
$cod = (int)($_GET['cod'] ?? 0); $so = !empty($_GET['so']);
$ini = "$ref-01"; $fim = date('Y-m-t', strtotime($ini));
$codE = array(); foreach (fp_codigos('e') as $c) $codE[(int)$c['num']] = $c['descr'];
$cong = array(); foreach (fp_congregacoes() as $c) $cong[(int)$c['id']] = $c['nome'];
$fora = implode(',', ct_codigos_fora());
$s = $db->prepare("SELECT idEntrada id, ent_data d, ent_valor v, ent_idOperacao op, ent_idMembro m, ent_nomeContribuinte n, ent_idCongregacao cg FROM tb_entrada WHERE ent_idCaixa = ? AND ent_data BETWEEN ? AND ? AND ent_idOperacao NOT IN ($fora)" . ($cod ? " AND ent_idOperacao = " . $cod : "") . " ORDER BY ent_data, idEntrada");
$s->execute(array($cx, $ini, $fim));
$g = array(); $codsMes = array(); $porMembro = array();
foreach ($s->fetchAll() as $r) {
  $op = (int)$r['op']; $codsMes[$op] = 1;
  // junta pelo NOME lançado (o código de membro às vezes fica preso de um lançamento anterior na tela)
  $nn = ct_chave($r['n']); $k = $op . '|' . ($nn !== '' ? 'n' . $nn : 'm' . (int)$r['m']);
  if ((int)$r['m'] > 1 && $nn !== '') $porMembro[(int)$r['m']][$nn] = trim($r['n']);   // o nº 1 é o "sem membro" da tela antiga
  if (!isset($g[$k])) $g[$k] = array('nome' => trim($r['n']), 'op' => $op, 'cg' => (int)$r['cg'], 'l' => array(), 't' => 0);
  $g[$k]['l'][] = $r; $g[$k]['t'] += (float)$r['v'];
}
uasort($g, function ($a, $b) { return $a['op'] <=> $b['op'] ?: strcasecmp($a['nome'], $b['nome']); });
$nPes = count($g); $nLan = 0; $tot = 0; $nRep = 0; foreach ($g as $x) { $nLan += count($x['l']); $tot += $x['t']; if (count($x['l']) > 1) $nRep++; }
$conflito = array(); foreach ($porMembro as $m => $ns) if (count($ns) > 1) $conflito[$m] = array_values($ns);
$datas = array(); foreach ($g as $x) foreach ($x['l'] as $l) $datas[$l['d']] = 1;
$mesNome = fp_mes_nome((int)substr($ref, 5, 2)) . ' de ' . substr($ref, 0, 4);
$url = function ($m) use ($ref, $cx, $cod, $so) { return '?' . http_build_query(array_merge(array('ref' => $ref, 'cx' => $cx, 'cod' => $cod, 'so' => $so ? 1 : 0), $m)); };
?>
<!DOCTYPE html><html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Contribuições por pessoa — <?= fp_h($mesNome) ?></title>
<style>
body{font-family:Arial,Helvetica,sans-serif;color:#0f172a;margin:0;background:#f1f5f9}.pg{background:#fff;max-width:980px;margin:14px auto;padding:24px 28px;box-shadow:0 1px 4px rgba(0,0,0,.1)}
h1{font-size:19px;margin:0 0 2px}.sub{color:#64748b;font-size:13px;margin-bottom:12px}
.f{display:flex;gap:8px;flex-wrap:wrap;align-items:end;margin:0 auto;max-width:980px;padding:10px 8px 0}.f label{font-size:12px;color:#475569;display:flex;flex-direction:column;gap:3px}.f select,.f input{padding:8px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px}.f button{padding:9px 14px;border:0;border-radius:8px;background:#1d4ed8;color:#fff;font-weight:700;cursor:pointer}
.kp{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:8px 0 14px}.kp div{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:9px}.kp small{display:block;color:#64748b;font-size:11px}.kp b{font-size:16px}
table{width:100%;border-collapse:collapse;font-size:13px}th,td{padding:6px 7px;border-bottom:1px solid #e2e8f0;text-align:left;vertical-align:top}th{background:#f1f5f9;font-size:11px;text-transform:uppercase}.v{text-align:right;white-space:nowrap}
tr.rep td{background:#fffbeb}.qt{display:inline-block;background:#f59e0b;color:#fff;border-radius:999px;padding:1px 8px;font-size:11.5px;font-weight:700}.det{color:#475569;font-size:12px}.grp td{background:#eef2ff;font-weight:700;color:#3730a3}
.tot td{font-weight:800;background:#eff6ff}
@media print{body{background:#fff}.f{display:none}.pg{box-shadow:none;margin:0;max-width:none;padding:0}}@media(max-width:700px){.kp{grid-template-columns:1fr 1fr}.pg{padding:14px}}
</style></head><body>
<form class="f" method="get">
  <label>Mês<input type="month" name="ref" value="<?= fp_h($ref) ?>"></label>
  <?php if (count($cxs) > 1) { ?><label>Caixa<select name="cx"><?php foreach ($cxs as $i => $n) { ?><option value="<?= $i ?>" <?= $i === $cx ? 'selected' : '' ?>><?= fp_h($n) ?></option><?php } ?></select></label><?php } else { ?><input type="hidden" name="cx" value="<?= $cx ?>"><?php } ?>
  <label>Código<select name="cod"><option value="0">Todos</option><?php $lc = $codsMes + ($cod ? array($cod => 1) : array()); ksort($lc); foreach ($lc as $c => $_) { ?><option value="<?= $c ?>" <?= $c === $cod ? 'selected' : '' ?>><?= $c ?> — <?= fp_h($codE[$c] ?? '') ?></option><?php } ?></select></label>
  <label style="flex-direction:row;align-items:center;gap:6px;padding-bottom:8px"><input type="checkbox" name="so" value="1" <?= $so ? 'checked' : '' ?>> só quem contribuiu mais de 1 vez</label>
  <button>Ver</button><button type="button" onclick="window.print()" style="background:#0f766e">Imprimir / PDF</button>
</form>
<div class="pg">
  <h1>Contribuições por pessoa — <?= fp_h($mesNome) ?></h1>
  <div class="sub"><?= fp_h($cxs[$cx]) ?><?= $cod ? ' · código ' . $cod . ' — ' . fp_h($codE[$cod] ?? '') : '' ?> · cada contribuinte aparece numa linha só; quando contribuiu mais de uma vez no mês, a linha mostra cada contribuição.</div>
  <div class="kp"><div><small>Contribuintes</small><b><?= $nPes ?></b></div><div><small>Lançamentos</small><b><?= $nLan ?></b></div><div><small>Contribuíram mais de 1 vez</small><b><?= $nRep ?></b></div><div><small>Total</small><b><?= fp_moeda($tot) ?></b></div></div>
  <?php if (count($datas) === 1 && $nLan > 5) { ?><p class="det" style="background:#f1f5f9;padding:8px 10px;border-radius:8px">Todos os lançamentos deste mês estão com a mesma data (<?= fp_br(array_key_first($datas)) ?>): a data mostra o dia em que foram lançados no caixa, não o dia em que cada pessoa contribuiu.</p><?php } ?>
  <?php if ($conflito) { ?><div style="background:#fee2e2;border:1px solid #fca5a5;color:#7f1d1d;padding:10px 12px;border-radius:10px;margin-bottom:12px;font-size:13px"><b>Conferir: o mesmo código de membro foi gravado com nomes diferentes</b> (a tela de entrada guardou o membro anterior). Aqui cada nome aparece separado, pelo nome lançado:<ul style="margin:6px 0 0 18px;padding:0"><?php foreach ($conflito as $m => $ns) { ?><li>membro nº <?= (int)$m ?>: <?= fp_h(implode(' · ', $ns)) ?></li><?php } ?></ul></div><?php } ?>
  <table><tr><th>Contribuinte</th><th>Congregação</th><th>Contribuições no mês</th><th class="v">Total</th></tr>
  <?php $opAt = null; $sub = 0; $fecha = function () use (&$opAt, &$sub, $codE) { if ($opAt !== null) echo '<tr class="tot"><td colspan="3">Subtotal — ' . fp_h($codE[$opAt] ?? $opAt) . '</td><td class="v">' . fp_moeda($sub) . '</td></tr>'; };
  foreach ($g as $x) { $n = count($x['l']); if ($so && $n < 2) continue;
    if ($x['op'] !== $opAt) { $fecha(); $opAt = $x['op']; $sub = 0; ?><tr class="grp"><td colspan="4"><?= $x['op'] ?> — <?= fp_h($codE[$x['op']] ?? '') ?></td></tr><?php }
    $sub += $x['t']; ?>
    <tr class="<?= $n > 1 ? 'rep' : '' ?>"><td><?= fp_h($x['nome'] ?: '(sem nome)') ?><?php $vs = array(); foreach ($x['l'] as $l) { $t = trim(preg_replace('/\s+/', ' ', $l['n'])); if (mb_strtoupper($t) !== mb_strtoupper(trim(preg_replace('/\s+/', ' ', $x['nome'])))) $vs[mb_strtoupper($t)] = $t; } if ($vs) { ?><br><small class="det">também lançado como: <?= fp_h(implode(' · ', $vs)) ?></small><?php } ?></td><td><?= fp_h($cong[$x['cg']] ?? '') ?></td>
      <td><?php if ($n > 1) { ?><span class="qt"><?= $n ?> contribuições</span> <span class="det"><?= implode(' + ', array_map(function ($l) { return fp_br($l['d']) . ' ' . fp_moeda($l['v']); }, $x['l'])) ?></span><?php } else { ?><span class="det"><?= fp_br($x['l'][0]['d']) ?></span><?php } ?></td>
      <td class="v"><b><?= fp_moeda($x['t']) ?></b></td></tr>
  <?php } $fecha(); ?>
  <?php if (!$g) { ?><tr><td colspan="4" class="det">Nenhuma contribuição neste mês.</td></tr><?php } ?>
  </table>
  <p class="det" style="margin-top:14px">Os lançamentos continuam separados no caixa (cada um com seu recibo e registro na auditoria); aqui eles são somados por contribuinte. Emitido em <?= date('d/m/Y H:i') ?> por <?= fp_h($unome) ?>.</p>
</div></body></html>
