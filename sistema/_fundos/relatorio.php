<?php
// Relatório detalhado dos Fundos Patrimoniais (Igreja, EBD, Missões): ano inteiro, mês a mês, com tudo o que entrou e saiu. 07/11/2026.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (function_exists('verifica')) verifica();
@include_once __DIR__ . '/../_trava_mes.php';
@include_once __DIR__ . '/../_alteracao.php';
require_once __DIR__ . '/base.php';
list($uid, $niv) = fp_sessao(); if (!$uid) { header('Location: ../login'); exit; }
fp_tabelas();
$meus = fp_meus_fundos($uid, $niv); if (!$meus) { echo 'Nenhum fundo liberado para você.'; exit; }
$hoje = fp_hoje(); $ano = (int)($_GET['ano'] ?? substr($hoje, 0, 4)); if ($ano < 2020 || $ano > (int)substr($hoje, 0, 4)) $ano = (int)substr($hoje, 0, 4);
$mesFim = $ano < (int)substr($hoje, 0, 4) ? 12 : (int)substr($hoje, 5, 2);
$so = (int)($_GET['f'] ?? 0); $lista = array(); foreach ($meus as $f) if (!$so || (int)$f['idFundo'] === $so) $lista[] = $f; if (!$lista) $lista = $meus;
$db = fp_db();
$codE = array(); foreach (fp_codigos('e') as $c) $codE[(int)$c['num']] = $c['descr']; $codS = array(); foreach (fp_codigos('s') as $c) $codS[(int)$c['num']] = $c['descr'];
$comp = array(); try { foreach ($db->query("SELECT DISTINCT cp_idSaida FROM tb_comprovante WHERE cp_status = 1") as $r) $comp[(int)$r['cp_idSaida']] = 1; } catch (Throwable $e) { }
$logo = ''; foreach (array_merge(glob(__DIR__ . '/../img/*logo*.{png,jpg,jpeg}', GLOB_BRACE) ?: array(), glob(__DIR__ . '/../img/*@@SLUG@@*.{png,jpg,jpeg}', GLOB_BRACE) ?: array()) as $lf) { $logo = '../img/' . basename($lf); break; }
?>
<!DOCTYPE html><html lang="pt-br"><head><meta charset="utf-8"><title>Fundos patrimoniais <?= $ano ?></title><meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:Arial,Helvetica,sans-serif;color:#0f172a;margin:0;background:#e2e8f0}.pg{background:#fff;max-width:920px;margin:16px auto;padding:30px 34px;box-shadow:0 1px 4px rgba(0,0,0,.12)}
.topo{display:flex;align-items:center;gap:14px;border-bottom:3px solid #0f172a;padding-bottom:10px;margin-bottom:14px}.topo img{height:58px}.topo h1{font-size:17px;margin:0}.topo h2{font-size:14px;margin:3px 0 0;font-weight:600;color:#334155}
h3{font-size:16px;margin:18px 0 6px;color:#0f766e}h4{font-size:13px;margin:14px 0 4px;text-transform:uppercase;color:#334155;letter-spacing:.03em}
table{width:100%;border-collapse:collapse;font-size:12.5px}td,th{padding:5px 7px;border-bottom:1px solid #e2e8f0;text-align:left;vertical-align:top}th{background:#f1f5f9;font-size:11px;text-transform:uppercase}.v{text-align:right;white-space:nowrap}
.kp{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:8px 0}.kp div{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:9px}.kp small{display:block;color:#64748b;font-size:11px}.kp b{font-size:15px}.kp .d{background:#ecfdf5;border-color:#a7f3d0}
.tot td{font-weight:800;background:#f8fafc}.fim td{font-weight:800;background:#ecfdf5}.pos{color:#047857}.neg{color:#b91c1c}.nota{font-size:11.5px;color:#475569}.mes{border:1px solid #e2e8f0;border-radius:10px;padding:8px 10px;margin:8px 0;page-break-inside:avoid}
.ass{display:grid;grid-template-columns:repeat(3,1fr);gap:30px 18px;margin-top:50px}.ass div{border-top:1px solid #0f172a;text-align:center;padding-top:5px;font-size:12px}
.bt{display:flex;justify-content:flex-end;gap:6px;flex-wrap:wrap;margin:0 0 10px}.bt button,.bt select{padding:9px 12px;border-radius:9px;border:0;font-weight:700}.bt button{background:#0f766e;color:#fff}
@media print{body{background:#fff}.bt{display:none}.pg{box-shadow:none;margin:0;max-width:none;padding:0 4px;page-break-after:always}.pg:last-child{page-break-after:auto}}@media(max-width:700px){.kp{grid-template-columns:1fr 1fr}.pg{padding:16px}}
</style></head><body>
<div class="bt"><form method="get" style="display:flex;gap:6px"><select name="f"><option value="0">Todos os fundos</option><?php foreach ($meus as $f) { ?><option value="<?= (int)$f['idFundo'] ?>"<?= $so === (int)$f['idFundo'] ? ' selected' : '' ?>><?= fp_h($f['fu_nome']) ?></option><?php } ?></select>
<select name="ano"><?php for ($a = (int)substr($hoje, 0, 4); $a >= 2024; $a--) { ?><option<?= $a === $ano ? ' selected' : '' ?>><?= $a ?></option><?php } ?></select><button>Ver</button></form><button onclick="window.print()">Imprimir / PDF</button></div>
<?php foreach ($lista as $F) { $cx = (int)$F['fu_idCaixa']; $orig = (int)$F['fu_idCaixaOrigem'];
  $X = fp_extrato($cx, $ano, $mesFim); $meses = $X['meses'];
  // antes do fundo existir: a sobra de cada mês ficava no próprio caixa ("saldo para o mês seguinte", código 299)
  $st = $db->prepare("SELECT sai_data d, sai_valor v FROM tb_saida WHERE sai_idCaixa = ? AND sai_idOperacao = 299 AND YEAR(sai_data) = ? ORDER BY sai_data"); $st->execute(array($orig, $ano)); $antes = $st->fetchAll(); ?>
<div class="pg">
  <div class="topo"><?php if ($logo) { ?><img src="<?= fp_h($logo) ?>" alt=""><?php } ?><div><h1>@@IGREJA_NOME@@</h1><h2><?= fp_h($F['fu_nome']) ?> · relatório detalhado de <?= $ano ?> (até <?= fp_mes_nome($mesFim) ?>)</h2></div></div>
  <div class="kp"><div><small>Saldo que veio de <?= $ano - 1 ?></small><b><?= fp_moeda($X['anoAnterior']) ?></b></div><div><small>Entrou em <?= $ano ?></small><b class="pos"><?= fp_moeda($X['eAno'] + $X['aberturaAno']) ?></b></div><div><small>Foi gasto em <?= $ano ?></small><b class="neg"><?= fp_moeda($X['sAno']) ?></b></div><div class="d"><small>Saldo em <?= fp_mes_nome($mesFim) ?></small><b><?= fp_moeda($X['saldoAtual']) ?></b></div></div>
  <h4>Mês a mês</h4>
  <table><tr><th>Mês</th><th class="v">Saldo no início</th><th class="v">Entrou</th><th class="v">Foi gasto</th><th class="v">Saldo no fim</th></tr>
  <?php foreach ($meses as $k => $mm) { $abJan = $mm['abertura'] && substr($k, 5, 2) === '01'; $ini = $abJan ? $mm['ini'] : ($mm['abertura'] ? 0 : $mm['antes'] + $mm['aj']); $ent = $mm['e'] + ($mm['abertura'] && !$abJan ? $mm['ini'] : 0); ?><tr><td><?= fp_mes_nome((int)substr($k, 5, 2)) ?></td><td class="v"><?= fp_moeda($ini) ?></td><td class="v pos"><?= $ent ? fp_moeda($ent) : '—' ?></td><td class="v neg"><?= $mm['s'] ? fp_moeda($mm['s']) : '—' ?></td><td class="v"><b><?= fp_moeda($mm['fim']) ?></b></td></tr><?php } ?>
  <tr class="fim"><td colspan="4">Saldo do fundo em <?= fp_mes_nome($mesFim) ?>/<?= $ano ?></td><td class="v"><?= fp_moeda($X['saldoAtual']) ?></td></tr></table>
  <?php if ($antes) { ?><h4>Antes do fundo existir: a sobra de cada mês ficava no próprio caixa <?= fp_h($F['origem_nome']) ?></h4>
    <table><tr><th>Fim do mês</th><th class="v">Sobra passada para o mês seguinte</th></tr><?php foreach ($antes as $a) { ?><tr><td><?= fp_mes_nome((int)substr($a['d'], 5, 2)) ?> (<?= fp_br($a['d']) ?>)</td><td class="v"><?= fp_moeda($a['v']) ?></td></tr><?php } ?></table>
    <p class="nota">Até o fundo ser criado, o caixa <?= fp_h($F['origem_nome']) ?> guardava a sobra e a usava no mês seguinte. Esses valores não são dinheiro novo; mostram quanto ficava guardado a cada mês.</p><?php } ?>
  <h4>Detalhe de cada mês</h4>
  <?php $algum = false; foreach ($meses as $k => $mm) { if (!$mm['le'] && !$mm['ls'] && !$mm['lt']) continue; $algum = true; ?>
    <?php $abJan = $mm['abertura'] && substr($k, 5, 2) === '01'; ?><div class="mes"><b><?= fp_mes_nome((int)substr($k, 5, 2)) ?>/<?= substr($k, 0, 4) ?></b> — início <?= fp_moeda($abJan ? $mm['ini'] : ($mm['abertura'] ? 0 : $mm['antes'] + $mm['aj'])) ?> · fim <b><?= fp_moeda($mm['fim']) ?></b>
    <table style="margin-top:4px">
    <?php if ($mm['abertura']) foreach ($mm['lt'] as $e) { ?><tr><td style="width:82px"><?= fp_br($e['data']) ?></td><td><?= $abJan ? 'Saldo que veio de ' . ($ano - 1) : 'Saldo de abertura' ?> · <?= fp_h($e['nome']) ?></td><td class="v pos"><?= fp_moeda($e['valor']) ?></td></tr><?php } ?>
    <?php foreach ($mm['le'] as $e) { ?><tr><td style="width:82px"><?= fp_br($e['data']) ?></td><td>Entrada · <?= fp_h($e['nome']) ?> <small>(<?= (int)$e['op'] ?> <?= fp_h($codE[(int)$e['op']] ?? '') ?>)</small></td><td class="v pos"><?= fp_moeda($e['valor']) ?></td></tr><?php } ?>
    <?php foreach ($mm['ls'] as $s) { ?><tr><td style="width:82px"><?= fp_br($s['data']) ?></td><td>Gasto · <?= fp_h($s['nome']) ?> <small>(<?= (int)$s['op'] ?> <?= fp_h($codS[(int)$s['op']] ?? '') ?>)</small><?= isset($comp[(int)$s['id']]) ? ' · <small style="color:#047857">com comprovante</small>' : '' ?></td><td class="v neg">- <?= fp_moeda($s['valor']) ?></td></tr><?php } ?>
    </table></div>
  <?php } if (!$algum) { ?><p class="nota">Sem movimento neste ano.</p><?php } ?>
  <div class="ass"><div>Tesoureiro(a)</div><div>Pastor Presidente</div><div>1º Conselheiro Fiscal</div><div>2º Conselheiro Fiscal</div><div>3º Conselheiro Fiscal</div></div>
  <p class="nota" style="margin-top:20px">Emitido em <?= fp_br($hoje) ?> pelo sistema da igreja.</p>
</div>
<?php } ?>
</body></html>
