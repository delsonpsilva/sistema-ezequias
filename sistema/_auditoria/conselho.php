<?php
// Relatório completo do Conselho Fiscal (um clique, um documento). Sem dados pessoais de contribuintes. 06/11/2026.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (function_exists('verifica')) verifica();
@include_once __DIR__ . '/../_trava_mes.php';
require_once __DIR__ . '/base.php';
if ((int)($_SESSION['nivelUsuario'] ?? 0) !== 1) { http_response_code(403); echo 'Somente o administrador geral.'; exit; }
af_tabelas4(); $db = af_db();
// imagem de um comprovante para o relatório (só o administrador, só arquivos registrados)
if (!empty($_GET['img'])) {
  $a = basename((string)$_GET['img']); $st = $db->prepare("SELECT COUNT(*) FROM tb_comprovante WHERE cp_arquivo = ? OR FIND_IN_SET(?, cp_preview)"); $st->execute(array($a, $a));
  $f = af_pasta_arquivos() . '/' . $a;
  if ((int)$st->fetchColumn() && is_file($f)) { header('Content-Type: image/jpeg'); header('Cache-Control: private, max-age=3600'); readfile($f); } else http_response_code(404);
  exit;
}
$comNotas = !empty($_GET['notas']);
$hoje = function_exists('trava_hoje') ? trava_hoje() : date('Y-m-d');
$dAnt = new DateTime(substr($hoje, 0, 7) . '-01'); $dAnt->modify('-1 day');
$ano = (int)($_GET['ano'] ?? $dAnt->format('Y')); $mes = (int)($_GET['mes'] ?? $dAnt->format('m')); if ($mes < 1 || $mes > 12) $mes = (int)$dAnt->format('m');
$ini = sprintf('%04d-%02d-01', $ano, $mes); $fim = date('Y-m-t', strtotime($ini)); $rot = af_mes_nome($mes) . ' de ' . $ano;
$foto = af_foto_mes($ano, $mes);
$fundos = array(); try { foreach ($db->query("SELECT * FROM tb_fundo WHERE fu_status = 1") as $f) $fundos[(int)$f['fu_idCaixa']] = $f; } catch (Throwable $e) { }
if ($fundos) require_once __DIR__ . '/../_fundos/base.php';
$codE = array(); foreach (af_codigos('e') as $c) $codE[(int)$c['num']] = $c['descr']; $codS = array(); foreach (af_codigos('s') as $c) $codS[(int)$c['num']] = $c['descr'];
$concs = array(); $st = $db->prepare("SELECT * FROM tb_conciliacao WHERE co_ano = ? AND co_mes = ?"); $st->execute(array($ano, $mes)); foreach ($st->fetchAll() as $r) $concs[(int)$r['co_idCaixa']] = $r;
$comp = array(); $st = $db->prepare("SELECT DISTINCT c.cp_idSaida FROM tb_comprovante c INNER JOIN tb_saida s ON s.idSaida = c.cp_idSaida WHERE c.cp_status = 1 AND s.sai_data BETWEEN ? AND ?"); $st->execute(array($ini, $fim)); foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $i) $comp[(int)$i] = 1;
$fech = af_ultimo_fechamento($ano, $mes); $fechOk = $fech ? af_hash_mes($foto) === $fech['fc_hash'] : null;
$ativos = array(); foreach ($foto as $cx => $c) if ($c['e'] || $c['s'] || abs($c['ini']) >= 0.005 || abs($c['fim']) >= 0.005) $ativos[$cx] = $c;
$logo = ''; foreach (array_merge(glob(__DIR__ . '/../img/*logo*.{png,jpg,jpeg}', GLOB_BRACE) ?: array(), glob(__DIR__ . '/../img/*@@SLUG@@*.{png,jpg,jpeg}', GLOB_BRACE) ?: array(), glob(__DIR__ . '/../_tema/*logo*.{png,jpg,jpeg}', GLOB_BRACE) ?: array()) as $lf) { $logo = '../' . basename(dirname($lf)) . '/' . basename($lf); break; }
$transf = array();
$st = $db->prepare("SELECT 's' t, idSaida id, sai_data d, sai_idCaixa cx, sai_idOperacao op, sai_valor v, sai_nomeRecebedor n FROM tb_saida WHERE sai_data BETWEEN ? AND ? AND sai_idOperacao IN (290, 218) UNION ALL SELECT 'e', e.idEntrada, e.ent_data, e.ent_idCaixa, e.ent_idOperacao, e.ent_valor, e.ent_nomeContribuinte FROM tb_entrada e WHERE e.ent_data BETWEEN ? AND ? AND e.ent_idOperacao = 99" . ((int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'tb_fundo_transporte'")->fetchColumn() ? " AND e.idEntrada NOT IN (SELECT idEntrada FROM tb_fundo_transporte)" : "") . " ORDER BY 3, 1 DESC");
$st->execute(array($ini, $fim, $ini, $fim)); $transf = $st->fetchAll();
$A = af_alertas_todos($ini, $fim);
?>
<!DOCTYPE html><html lang="pt-br"><head><meta charset="utf-8"><title>Prestação de contas — <?= af_h($rot) ?></title><meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:Arial,Helvetica,sans-serif;color:#0f172a;margin:0;background:#e2e8f0}.pg{background:#fff;max-width:900px;margin:16px auto;padding:34px 38px;box-shadow:0 1px 4px rgba(0,0,0,.12)}
.capa{min-height:1000px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center}.capa img{max-height:150px;margin-bottom:26px}.capa h1{font-size:26px;margin:0 0 6px}.capa h2{font-size:18px;font-weight:600;color:#334155;margin:0 0 30px}.capa .mes{font-size:30px;font-weight:800;border:3px solid #0f172a;border-radius:14px;padding:14px 30px;margin:10px 0 24px}
h3{font-size:17px;margin:0 0 4px;border-bottom:3px solid #0f172a;padding-bottom:6px}h4{font-size:14px;margin:18px 0 6px;color:#334155;text-transform:uppercase;letter-spacing:.03em}
table{width:100%;border-collapse:collapse;font-size:12.5px}td,th{padding:6px 7px;border-bottom:1px solid #e2e8f0;text-align:left;vertical-align:top}th{background:#f1f5f9;font-size:11px;text-transform:uppercase}.v{text-align:right;white-space:nowrap}.tot td{font-weight:800;background:#f8fafc}.fim td{font-weight:800;background:#ecfdf5;font-size:13.5px}
.tag{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700}.ok{background:#dcfce7;color:#166534}.er{background:#fee2e2;color:#991b1b}.ci{background:#e2e8f0;color:#334155}
.nota{font-size:11.5px;color:#475569}.ass{display:grid;grid-template-columns:repeat(3,1fr);gap:34px 20px;margin-top:60px}.ass div{border-top:1px solid #0f172a;text-align:center;padding-top:6px;font-size:12px}
.bt{position:fixed;right:16px;top:16px;display:flex;gap:8px}.bt button,.bt a{padding:10px 16px;border-radius:10px;border:0;background:#0f766e;color:#fff;font-weight:700;text-decoration:none;font-size:14px}.bt form{display:flex;gap:6px}.bt select{padding:8px;border-radius:8px}
@media print{body{background:#fff}.bt{display:none}.pg{box-shadow:none;margin:0;max-width:none;padding:0 4px;page-break-after:always}.pg:last-child{page-break-after:auto}}
</style></head><body>
<div class="bt"><form method="get"><select name="mes"><?php for ($i = 1; $i <= 12; $i++) { ?><option value="<?= $i ?>"<?= $i === $mes ? ' selected' : '' ?>><?= af_mes_nome($i) ?></option><?php } ?></select><select name="ano"><?php for ($a = (int)substr($hoje, 0, 4); $a >= 2024; $a--) { ?><option<?= $a === $ano ? ' selected' : '' ?>><?= $a ?></option><?php } ?></select><?php if ($comNotas) { ?><input type="hidden" name="notas" value="1"><?php } ?><button>Ver</button></form>
  <a href="pacote-conselho?ano=<?= $ano ?>&mes=<?= $mes ?><?= $comNotas ? '' : '&notas=1' ?>" style="background:#7c3aed"><?= $comNotas ? 'Sem as notas' : 'Com as notas' ?></a>
  <button onclick="window.print()">Imprimir / salvar PDF</button></div>

<div class="pg capa"><?php if ($logo) { ?><img src="<?= af_h($logo) ?>" alt=""><?php } ?>
  <h1>Igreja Evangélica Assembleia de Deus</h1><h2>@@CIDADE@@ — PI</h2>
  <div style="font-size:16px;letter-spacing:.12em;text-transform:uppercase;color:#475569">Prestação de contas ao Conselho Fiscal</div>
  <div class="mes"><?= af_h($rot) ?></div>
  <div class="nota"><?= $fech ? 'Mês fechado em ' . af_h(af_br($fech['fc_quando'])) . ' · código de conferência ' . af_h(strtoupper(substr($fech['fc_hash'], 0, 12))) . ($fechOk ? '' : ' · ATENÇÃO: houve mudanças depois do fechamento') : 'Mês ainda não fechado no sistema.' ?></div></div>

<div class="pg"><h3>Resumo geral — <?= af_h($rot) ?></h3>
  <table><tr><th>Caixa / fundo</th><th class="v">Saldo inicial</th><th class="v">Entradas</th><th class="v">Saídas</th><th class="v">Saldo final</th><th>Banco</th></tr>
  <?php $tI = $tE = $tS = $tF = 0; foreach ($ativos as $cx => $c) { $co = $concs[$cx] ?? null; $tI += $c['ini']; $tE += $c['te']; $tS += $c['ts']; $tF += $c['fim']; ?>
    <tr><td><?= af_h($c['nome']) ?></td><td class="v"><?= af_moeda($c['ini']) ?></td><td class="v"><?= af_moeda($c['te']) ?></td><td class="v"><?= af_moeda($c['ts']) ?></td><td class="v"><b><?= af_moeda($c['fim']) ?></b></td>
      <td><?= $co ? (abs((float)$co['co_banco'] + (float)$co['co_especie'] - $c['fim']) < 0.005 ? '<span class="tag ok">confere</span>' : '<span class="tag er">dif. ' . af_moeda((float)$co['co_banco'] + (float)$co['co_especie'] - $c['fim']) . '</span>') : '<span class="tag ci">não conferido</span>' ?></td></tr>
  <?php } ?><tr class="tot"><td>Total</td><td class="v"><?= af_moeda($tI) ?></td><td class="v"><?= af_moeda($tE) ?></td><td class="v"><?= af_moeda($tS) ?></td><td class="v"><?= af_moeda($tF) ?></td><td></td></tr></table>
  <p class="nota">Saldo inicial dos fundos = saldo transportado do mês anterior. As transferências entre caixas aparecem como saída em um e entrada no outro; por isso o total geral soma as duas pontas.</p>
  <h4>Pontos de atenção do mês</h4>
  <table><?php $nomes = array('sempar' => 'Transferências sem par', 'dup' => 'Possíveis lançamentos em dobro', 'alto' => 'Valores muito acima do comum', 'fora' => 'Códigos fora da lista do caixa', 'semcomp' => 'Saídas sem comprovante'); foreach ($nomes as $k => $n) { ?><tr><td><?= af_h($n) ?></td><td class="v"><?= count($A[$k]) ? '<span class="tag er">' . count($A[$k]) . '</span>' : '<span class="tag ok">nenhum</span>' ?></td></tr><?php } ?></table>
</div>

<?php foreach ($ativos as $cx => $c) {
  if (isset($fundos[$cx])) { $x = fp_extrato($cx, $ano, $mes); $m = $x['mes']; ?>
<div class="pg"><h3><?= af_h($fundos[$cx]['fu_nome']) ?> — <?= af_h($rot) ?></h3>
  <table><tr><td>Saldo que veio de <?= $ano - 1 ?></td><td class="v"><?= af_moeda($x['anoAnterior']) ?></td></tr><tr><td>Entradas em <?= $ano ?> (até <?= af_mes_nome($mes) ?>)</td><td class="v"><?= af_moeda($x['eAno'] + $x['aberturaAno']) ?></td></tr><tr><td>Saídas em <?= $ano ?> (até <?= af_mes_nome($mes) ?>)</td><td class="v"><?= af_moeda($x['sAno']) ?></td></tr><?php if (abs($x['ajAno']) >= 0.005) { ?><tr><td>Ajustes no saldo transportado (lançamentos antigos)</td><td class="v"><?= af_moeda($x['ajAno']) ?></td></tr><?php } ?></table>
  <h4>Movimento do mês</h4><table><tr class="tot"><td colspan="3">Saldo no início do mês</td><td class="v"><?= af_moeda($m['abertura'] ? $m['ini'] : $m['antes'] + $m['aj']) ?></td></tr>
  <?php foreach ($m['le'] as $e) { ?><tr><td><?= af_h(af_br($e['data'])) ?></td><td>Entrada</td><td><?= af_h($e['nome']) ?></td><td class="v"><?= af_moeda($e['valor']) ?></td></tr><?php } ?>
  <?php foreach ($m['ls'] as $s2) { ?><tr><td><?= af_h(af_br($s2['data'])) ?></td><td>Saída</td><td><?= af_h($s2['nome']) ?> <small>(<?= (int)$s2['op'] ?> · <?= af_h($codS[(int)$s2['op']] ?? '') ?>)</small> <?= isset($comp[(int)$s2['id']]) ? '<span class="tag ok">comprovante</span>' : '' ?></td><td class="v">- <?= af_moeda($s2['valor']) ?></td></tr><?php } ?>
  <?php if (!$m['le'] && !$m['ls']) { ?><tr><td colspan="4" class="nota">Sem movimento no mês.</td></tr><?php } ?>
  <tr class="fim"><td colspan="3">Saldo no fim de <?= af_h($rot) ?></td><td class="v"><?= af_moeda($m['fim']) ?></td></tr></table></div>
<?php continue; }
  $porCod = array(); foreach ($c['e'] as $e) { $k = (int)$e['op']; if (!isset($porCod[$k])) $porCod[$k] = array(0, 0.0); $porCod[$k][0]++; $porCod[$k][1] += $e['v']; } ksort($porCod); ?>
<div class="pg"><h3>Caixa <?= af_h($c['nome']) ?> — <?= af_h($rot) ?></h3>
  <table><tr><td>Saldo inicial</td><td class="v"><?= af_moeda($c['ini']) ?></td></tr><tr><td>Total de entradas</td><td class="v"><?= af_moeda($c['te']) ?></td></tr><tr><td>Total de saídas</td><td class="v"><?= af_moeda($c['ts']) ?></td></tr><tr class="fim"><td>Saldo final</td><td class="v"><?= af_moeda($c['fim']) ?></td></tr></table>
  <h4>Entradas por código</h4><table><tr><th>Código</th><th>Descrição</th><th class="v">Lançamentos</th><th class="v">Total</th></tr>
  <?php foreach ($porCod as $k => $v) { ?><tr><td><?= $k ?></td><td><?= af_h($codE[$k] ?? '') ?></td><td class="v"><?= $v[0] ?></td><td class="v"><?= af_moeda($v[1]) ?></td></tr><?php } ?>
  <?php if (!$porCod) { ?><tr><td colspan="4" class="nota">Sem entradas.</td></tr><?php } ?><tr class="tot"><td colspan="3">Total</td><td class="v"><?= af_moeda($c['te']) ?></td></tr></table>
  <p class="nota">As entradas aparecem somadas por código, sem o nome dos contribuintes (proteção de dados pessoais).</p>
  <h4>Saídas</h4><table><tr><th>Data</th><th>Código</th><th>Descrição</th><th class="v">Valor</th><th>Comprov.</th></tr>
  <?php foreach ($c['s'] as $s2) { ?><tr><td><?= af_h(af_br($s2['d'])) ?></td><td><?= (int)$s2['op'] ?></td><td><?= af_h($s2['n']) ?><br><small style="color:#64748b"><?= af_h($codS[(int)$s2['op']] ?? '') ?></small></td><td class="v"><?= af_moeda($s2['v']) ?></td><td><?= isset($comp[(int)$s2['id']]) ? '<span class="tag ok">sim</span>' : '<span class="tag ci">não</span>' ?></td></tr><?php } ?>
  <?php if (!$c['s']) { ?><tr><td colspan="5" class="nota">Sem saídas.</td></tr><?php } ?><tr class="tot"><td colspan="3">Total</td><td class="v"><?= af_moeda($c['ts']) ?></td><td></td></tr></table></div>
<?php } ?>

<div class="pg"><h3>Transferências entre caixas e fundos — <?= af_h($rot) ?></h3>
  <table><tr><th>Data</th><th>Caixa</th><th>Movimento</th><th>Descrição</th><th class="v">Valor</th></tr>
  <?php foreach ($transf as $t) { ?><tr><td><?= af_h(af_br($t['d'])) ?></td><td><?= af_h($foto[(int)$t['cx']]['nome'] ?? '') ?></td><td><?= $t['t'] === 's' ? 'saiu' : 'entrou' ?></td><td><?= af_h($t['n']) ?></td><td class="v"><?= af_moeda($t['v']) ?></td></tr><?php } ?>
  <?php if (!$transf) { ?><tr><td colspan="5" class="nota">Nenhuma transferência no mês.</td></tr><?php } ?></table>
  <?php if ($A['sempar']) { ?><p class="nota" style="color:#991b1b"><b>Atenção:</b> <?= count($A['sempar']) ?> transferência(s) sem a outra ponta (saiu de um caixa e não entrou em outro, ou o contrário). Ver Auditoria financeira &gt; Alertas.</p><?php } ?>
  <h4>Declaração</h4><p style="font-size:13px">Declaramos que conferimos os lançamentos, os saldos e os comprovantes referentes a <?= af_h($rot) ?>, conforme apresentado neste relatório.</p>
  <div class="ass"><div>Tesoureiro(a)</div><div>Pastor Presidente</div><div>1º Conselheiro Fiscal</div><div>2º Conselheiro Fiscal</div><div>3º Conselheiro Fiscal</div></div>
  <p class="nota" style="margin-top:30px">Emitido em <?= af_h(af_br($hoje)) ?> pelo sistema da igreja.<?= $fech ? ' Código de conferência do fechamento: ' . af_h(strtoupper(substr($fech['fc_hash'], 0, 12))) . '.' : '' ?></p></div>
<?php if ($comNotas) {
  $st = $db->prepare("SELECT c.*, s.sai_data, s.sai_idCaixa, s.sai_idOperacao, s.sai_valor, s.sai_nomeRecebedor FROM tb_comprovante c INNER JOIN tb_saida s ON s.idSaida = c.cp_idSaida WHERE c.cp_status = 1 AND s.sai_data BETWEEN ? AND ? ORDER BY s.sai_idCaixa, s.sai_data, s.idSaida, c.idComp");
  $st->execute(array($ini, $fim)); $notas = $st->fetchAll(); ?>
<div class="pg"><h3>Anexo — comprovantes das saídas de <?= af_h($rot) ?></h3>
  <p style="font-size:13px"><?= count($notas) ?> comprovante(s) anexado(s) no sistema. Cada um vem nas páginas seguintes, identificado com o pagamento a que pertence.</p>
  <table><tr><th>Caixa</th><th>Data</th><th>Saída</th><th>Descrição</th><th class="v">Valor</th></tr>
  <?php foreach ($notas as $n) { ?><tr><td><?= af_h($foto[(int)$n['sai_idCaixa']]['nome'] ?? '') ?></td><td><?= af_h(af_br($n['sai_data'])) ?></td><td>nº <?= (int)$n['cp_idSaida'] ?></td><td><?= af_h($n['sai_nomeRecebedor']) ?></td><td class="v"><?= af_moeda($n['sai_valor']) ?></td></tr><?php } ?>
  <?php if (!$notas) { ?><tr><td colspan="5" class="nota">Nenhum comprovante anexado neste mês.</td></tr><?php } ?></table></div>
<?php foreach ($notas as $n) { $imgs = af_preview_comprovante($n); foreach (($imgs ?: array(null)) as $i => $img) { ?>
<div class="pg" style="padding-top:20px"><div style="display:flex;justify-content:space-between;gap:10px;border-bottom:2px solid #0f172a;padding-bottom:6px;margin-bottom:10px;font-size:12.5px">
  <div><b>Comprovante da saída nº <?= (int)$n['cp_idSaida'] ?></b> · <?= af_h($foto[(int)$n['sai_idCaixa']]['nome'] ?? '') ?> · <?= af_h(af_br($n['sai_data'])) ?><br><?= af_h($n['sai_nomeRecebedor']) ?> (código <?= (int)$n['sai_idOperacao'] ?>)</div>
  <div style="text-align:right"><b><?= af_moeda($n['sai_valor']) ?></b><?= count($imgs) > 1 ? '<br>página ' . ($i + 1) . ' de ' . count($imgs) : '' ?></div></div>
  <?php if ($img) { ?><div style="text-align:center"><img src="<?= af_h(basename($_SERVER["SCRIPT_NAME"] ?? "pacote-conselho.php")) ?>?img=<?= urlencode($img) ?>" style="max-width:100%;max-height:235mm;object-fit:contain"></div>
  <?php } else { ?><p class="nota">Este comprovante é um PDF e o servidor não conseguiu transformá-lo em imagem. Abra em Comprovantes das saídas e imprima à parte.</p><?php } ?></div>
<?php } } } ?>
</body></html>
