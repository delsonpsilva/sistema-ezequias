<?php
// Prestação de contas da SECRETARIA DE MISSÕES ao Conselho Fiscal (caixa de Missões + Fundo Patrimonial de Missões). 07/11/2026.
// Entradas sempre somadas por código e congregação (sem nomes de contribuintes).
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (function_exists('verifica')) verifica();
@include_once __DIR__ . '/../_trava_mes.php';
@include_once __DIR__ . '/../_alteracao.php';
require_once __DIR__ . '/../_fundos/base.php';
list($uid, $niv, $unome) = fp_sessao(); if (!$uid) { header('Location: ../login'); exit; }
fp_tabelas(); $db = fp_db();
// Configuração do setor (Missões por padrão; a EBD usa _ebd/prestacao.php com outro $PC)
$PC = array_merge(array('cx' => fp_cx_missoes(), 'logo' => 'missoes', 'sigla' => 'SEMADSCPI', 'org' => 'Secretaria de Missões', 'orgM' => 'SECRETARIA DE MISSÕES', 'capa' => 'SECRETARIA DE MISSÕES — @@IGREJA_NOME_MAI@@',
  'caixa' => 'caixa de Missões', 'fundo' => 'Fundo Patrimonial de Missões', 'total' => 'TOTAL DE MISSÕES', 'quem' => 'A Secretaria de Missões', 'quem2' => 'a Secretaria de Missões', 'quem3' => 'Declaração da Secretaria',
  'ass1' => 'Secretário(a) de Missões', 'ass2' => 'Tesoureiro(a) de Missões', 'niveis' => array(1, 2, 4, 6), 'niveisLogo' => array(1, 6), 'extra' => null), isset($PC) && is_array($PC) ? $PC : array());
$cxM = (int)$PC['cx'];
$fundo = null; foreach (fp_fundos() as $f) if ((int)$f['fu_idCaixaOrigem'] === $cxM) { $fundo = $f; break; }
$extraOk = is_callable($PC['extra']) ? (bool)call_user_func($PC['extra'], $uid, $niv) : false;
$pode = in_array($niv, $PC['niveis'], true) || $extraOk || ($fundo && fp_pode($fundo, $uid, $niv));
if (!$pode) { echo 'Sem permissão para esta prestação de contas.'; exit; }
$podeLogo = in_array($niv, $PC['niveisLogo'], true) || $extraOk;
$self = basename($_SERVER['SCRIPT_NAME'] ?? 'prestacao-missoes.php');

// ---- logo da Secretaria de Missões (guardada fora do site)
$dirArq = dirname(realpath(__DIR__ . '/..')) . '/arquivos-@@SLUG@@'; $logoArq = '';
foreach (array('png', 'jpg', 'webp') as $x) if (is_file("$dirArq/logo-{$PC['logo']}.$x")) { $logoArq = "$dirArq/logo-{$PC['logo']}.$x"; break; }
if (isset($_GET['logo'])) {
  while (ob_get_level()) ob_end_clean();
  if (!$logoArq) { http_response_code(404); exit; }
  $mime = array('png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'); header('Content-Type: ' . $mime[pathinfo($logoArq, PATHINFO_EXTENSION)]); header('Cache-Control: private, max-age=3600'); readfile($logoArq); exit;
}
$msg = '';
if ($podeLogo && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['logo'])) {
  $up = $_FILES['logo']; $inf = ($up['error'] === UPLOAD_ERR_OK && $up['size'] <= 4 * 1024 * 1024) ? @getimagesize($up['tmp_name']) : false;
  $ext = $inf ? (array(IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp')[$inf[2]] ?? '') : '';
  if (!$ext) $msg = 'Envie uma imagem PNG, JPG ou WEBP de até 4 MB.';
  else { @mkdir($dirArq, 0750, true); foreach (array('png', 'jpg', 'webp') as $x) @unlink("$dirArq/logo-{$PC['logo']}.$x");
    if (@move_uploaded_file($up['tmp_name'], "$dirArq/logo-{$PC['logo']}.$ext")) { @chmod("$dirArq/logo-{$PC['logo']}.$ext", 0640); fp_log(0, 'logo_' . $PC['logo'], 'nova logo: ' . $PC['org']); header('Location: ' . $self . '?ref=' . urlencode($_GET['ref'] ?? '') . '&ok=1'); exit; }
    $msg = 'Não consegui gravar a logo.'; }
}
$logoIgreja = ''; foreach (array_merge(glob(__DIR__ . '/../img/*logo*.{png,jpg,jpeg}', GLOB_BRACE) ?: array(), glob(__DIR__ . '/../img/*@@SLUG@@*.{png,jpg,jpeg}', GLOB_BRACE) ?: array()) as $lf) { $logoIgreja = '../img/' . basename($lf); break; }
$logo = $logoArq ? $self . '?logo=1&v=' . filemtime($logoArq) : $logoIgreja;

// ---- período
$hoje = fp_hoje();
$ref = preg_match('/^(\d{4})-(\d{2})$/', $_GET['ref'] ?? '', $mm) && checkdate((int)$mm[2], 1, (int)$mm[1]) ? $_GET['ref'] : date('Y-m', strtotime(substr($hoje, 0, 7) . '-01 -1 month'));
$ano = (int)substr($ref, 0, 4); $mes = (int)substr($ref, 5, 2);
$ini = "$ref-01"; $fim = date('Y-m-t', strtotime($ini)); $ate = date('Y-m-d', strtotime($ini) - 86400);
$q = function ($sql, $p = array()) use ($db) { $s = $db->prepare($sql); $s->execute($p); return $s; };
$codSaldoE = array(90, 91); $codSaldoS = array(299);
$codE = array(); foreach (fp_codigos('e') as $c) $codE[(int)$c['num']] = $c['descr'];
$codS = array(); foreach (fp_codigos('s') as $c) $codS[(int)$c['num']] = $c['descr'];
$cat = array(); try { foreach ($db->query("SELECT idCategoria, cat_nome FROM tb_categoria_codigo") as $r) $cat[(int)$r['idCategoria']] = $r['cat_nome']; } catch (Throwable $e) { }
$cong = array(); foreach (fp_congregacoes() as $c) $cong[(int)$c['id']] = $c['nome'];
$nomeCong = function ($id) use ($cong) { return $cong[(int)$id] ?? ((int)$id ? "Congregação $id" : 'Sem congregação'); };
$comp = array(); try { foreach ($db->query("SELECT DISTINCT cp_idSaida FROM tb_comprovante WHERE cp_status = 1") as $r) $comp[(int)$r['cp_idSaida']] = 1; } catch (Throwable $e) { }

// ---- caixa de Missões: saldo anterior = todo o movimento até o mês anterior + a sobra trazida ("saldo anterior", 90/91) lançada neste mês
$b = (float)$q("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE ent_idCaixa = ? AND ent_data <= ?", array($cxM, $ate))->fetchColumn()
   - (float)$q("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_idCaixa = ? AND sai_data <= ?", array($cxM, $ate))->fetchColumn();
$trazido = (float)$q("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE ent_idCaixa = ? AND ent_data BETWEEN ? AND ? AND ent_idOperacao IN (90,91)", array($cxM, $ini, $fim))->fetchColumn();
$SA = round($b + $trazido, 2);
$E = $q("SELECT ent_idOperacao op, ent_idCongregacao cg, COUNT(*) n, SUM(ent_valor) v FROM tb_entrada WHERE ent_idCaixa = ? AND ent_data BETWEEN ? AND ? AND ent_idOperacao NOT IN (90,91) GROUP BY ent_idOperacao, ent_idCongregacao ORDER BY ent_idOperacao, ent_idCongregacao", array($cxM, $ini, $fim))->fetchAll();
$S = $q("SELECT idSaida id, sai_data d, sai_idOperacao op, sai_idCategoria cat, sai_nomeRecebedor h, sai_idCongregacao cg, sai_valor v FROM tb_saida WHERE sai_idCaixa = ? AND sai_data BETWEEN ? AND ? AND sai_idOperacao <> 299 ORDER BY sai_data, idSaida", array($cxM, $ini, $fim))->fetchAll();
$sobra299 = (float)$q("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_idCaixa = ? AND sai_data BETWEEN ? AND ? AND sai_idOperacao = 299", array($cxM, $ini, $fim))->fetchColumn();
$tE = 0; foreach ($E as $r) $tE += (float)$r['v']; $tS = 0; foreach ($S as $r) $tS += (float)$r['v'];
$SF = round($SA + $tE - $tS, 2);
// por código / por congregação / por categoria
$porCod = array(); $porCong = array();
foreach ($E as $r) { $porCod[(int)$r['op']][] = $r; $k = (int)$r['cg']; $porCong[$k]['e'] = ($porCong[$k]['e'] ?? 0) + (float)$r['v']; }
$porCat = array(); foreach ($S as $r) { $c = $cat[(int)$r['cat']] ?? 'Sem categoria'; $porCat[$c][] = $r; $k = (int)$r['cg']; $porCong[$k]['s'] = ($porCong[$k]['s'] ?? 0) + (float)$r['v']; }
ksort($porCat);
// ---- Fundo Patrimonial de Missões
$FX = null; if ($fundo) { try { $FX = fp_extrato((int)$fundo['fu_idCaixa'], $ano, $mes); } catch (Throwable $e) { $FX = null; } }
$fm = $FX ? $FX['mes'] : null;
$fIni = $fm ? ($fm['abertura'] ? 0 : $fm['antes'] + $fm['aj']) : 0; $fEnt = $fm ? $fm['e'] + ($fm['abertura'] ? $fm['ini'] : 0) : 0;
$temFundo = $fundo && fp_tem_movimento((int)$fundo['fu_idCaixa']);
$mesNome = fp_mes_nome($mes) . ' de ' . $ano;
$cab = function ($sub) use ($logo, $mesNome, $PC) { ?>
  <div class="topo"><?php if ($logo) { ?><img src="<?= fp_h($logo) ?>" alt=""><?php } ?><div><h1><?= fp_h($PC['sigla'] . ' · ' . $PC['org']) ?></h1><h2>@@IGREJA_NOME@@</h2><small>Prestação de contas ao Conselho Fiscal · <?= fp_h($mesNome) ?><?= $sub ? ' · ' . fp_h($sub) : '' ?></small></div></div>
<?php };
?>
<!DOCTYPE html><html lang="pt-br"><head><meta charset="utf-8"><title>Prestação de contas — <?= fp_h($PC['org']) ?> — <?= fp_h($mesNome) ?></title><meta name="viewport" content="width=device-width, initial-scale=1">
<style>
:root{--c:#1d4ed8}
body{font-family:Arial,Helvetica,sans-serif;color:#0f172a;margin:0;background:#e2e8f0}.pg{background:#fff;max-width:920px;margin:16px auto;padding:30px 34px;box-shadow:0 1px 4px rgba(0,0,0,.12)}
.topo{display:flex;align-items:center;gap:14px;border-bottom:3px solid var(--c);padding-bottom:10px;margin-bottom:14px}.topo img{height:64px;max-width:150px;object-fit:contain}.topo h1{font-size:19px;margin:0;color:var(--c)}.topo h2{font-size:13px;margin:2px 0;font-weight:600;color:#334155}.topo small{color:#64748b}
h3{font-size:16px;margin:20px 0 6px;color:var(--c)}h4{font-size:12.5px;margin:14px 0 4px;text-transform:uppercase;color:#334155;letter-spacing:.03em}
table{width:100%;border-collapse:collapse;font-size:12.5px}td,th{padding:5px 7px;border-bottom:1px solid #e2e8f0;text-align:left;vertical-align:top}th{background:#f1f5f9;font-size:11px;text-transform:uppercase}.v{text-align:right;white-space:nowrap}
.kp{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:8px 0}.kp div{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:9px}.kp small{display:block;color:#64748b;font-size:11px}.kp b{font-size:15px}.kp .d{background:#eff6ff;border-color:#bfdbfe}
.sub td{font-weight:700;background:#f8fafc}.tot td{font-weight:800;background:#eff6ff}.pos{color:#047857}.neg{color:#b91c1c}.nota{font-size:11.5px;color:#475569}.grp td{background:#f1f5f9;font-weight:700;color:#334155}
.ass{display:grid;grid-template-columns:repeat(3,1fr);gap:34px 18px;margin-top:46px}.ass div{border-top:1px solid #0f172a;text-align:center;padding-top:5px;font-size:12px}
.parecer{border:1px solid #cbd5e1;border-radius:10px;padding:12px;min-height:110px;font-size:12.5px;line-height:1.9}
.bt{display:flex;justify-content:flex-end;gap:6px;flex-wrap:wrap;margin:10px auto;max-width:988px;padding:0 8px;align-items:center}.bt button,.bt input,.bt label{padding:9px 12px;border-radius:9px;border:0;font-weight:700;font-size:13px}.bt button,.bt label{background:var(--c);color:#fff;cursor:pointer}.bt .msg{background:#fef3c7;padding:8px 10px;border-radius:9px}
.capa{display:flex;flex-direction:column;align-items:center;text-align:center;min-height:255mm;justify-content:space-between;box-sizing:border-box}.capa .lg{max-width:300px;max-height:300px;margin-top:10px}
.capa .ig{font-weight:800;font-size:15px;margin-top:10px}.capa .cn{font-size:11px;color:#64748b;margin-top:3px}.capa .se{letter-spacing:.35em;color:#475569;font-size:12px;margin-top:26px}
.capa .tt{font-size:34px;font-weight:900;color:var(--c);margin:4px 0}.capa .st{font-size:13px;color:#475569}.capa .mesc{border:2px solid var(--c);border-radius:12px;padding:12px 30px;font-size:24px;font-weight:900;color:var(--c);margin:26px 0;text-transform:uppercase}
.capa .ct{width:90%;border-top:2px solid var(--c);margin-top:6px;text-align:left}.capa .ct h5{text-align:center;letter-spacing:.2em;color:var(--c);font-size:11px;margin:10px 0}.capa .ct div{display:flex;gap:12px;padding:8px 6px;border-bottom:1px solid #e2e8f0;font-size:12.5px;align-items:baseline}.capa .ct b{color:var(--c);width:18px}.capa .ct span{flex:1;font-weight:700}.capa .ct i{font-style:normal;color:#64748b;font-size:11.5px}
.capa .ap{font-style:italic;color:var(--c);font-size:13px;margin-top:28px}.capa .rod{font-size:11px;color:#475569;margin-top:18px}
@media screen{.capa{min-height:auto;gap:4px}}
@media print{body{background:#fff}.bt{display:none}.pg{box-shadow:none;margin:0;max-width:none;padding:0 4px;page-break-after:always}.pg:last-child{page-break-after:auto}}@media(max-width:700px){.kp{grid-template-columns:1fr 1fr}.pg{padding:16px}.ass{grid-template-columns:1fr 1fr}}
</style></head><body>
<div class="bt">
  <?php if ($msg) { ?><span class="msg"><?= fp_h($msg) ?></span><?php } elseif (isset($_GET['ok'])) { ?><span class="msg">Logo atualizada.</span><?php } ?>
  <form method="get" style="display:flex;gap:6px"><input type="month" name="ref" value="<?= fp_h($ref) ?>" max="<?= substr($hoje, 0, 7) ?>"><button>Ver</button></form>
  <?php if ($podeLogo) { ?><form method="post" enctype="multipart/form-data" action="<?= fp_h($self) ?>?ref=<?= fp_h($ref) ?>" style="display:inline"><label>Trocar logo — <?= fp_h($PC['sigla']) ?><input type="file" name="logo" accept="image/png,image/jpeg,image/webp" style="display:none" onchange="this.form.submit()"></label></form><?php } ?>
  <button onclick="window.print()">Imprimir / PDF</button>
</div>

<div class="pg capa">
  <div style="display:flex;flex-direction:column;align-items:center">
    <?php if ($logo) { ?><img class="lg" src="<?= fp_h($logo) ?>" alt=""><?php } ?>
    <div class="ig"><?= fp_h($PC['capa']) ?></div>
    <div class="cn">@@IGREJA_NOME@@ · CNPJ @@CNPJ@@ · @@ENDERECO@@ · @@CIDADE_UF@@ · CEP @@CEP@@</div>
    <div class="se"><?= fp_h($PC['orgM']) ?></div>
    <div class="tt">PRESTAÇÃO DE CONTAS</div>
    <div class="st">Relatório financeiro mensal apresentado ao Conselho Fiscal</div>
    <div class="mesc"><?= fp_h($mesNome) ?></div>
    <div class="ct"><h5>CONTEÚDO DESTE RELATÓRIO</h5>
      <div><b>1</b><span>Resumo do <?= fp_h($PC['caixa']) ?></span><i>Saldo anterior, entradas, saídas e saldo final</i></div>
      <div><b>2</b><span>Entradas do mês</span><i>Somadas por tipo e congregação, sem nomes</i></div>
      <div><b>3</b><span>Saídas do mês</span><i>Todas as saídas, como foram lançadas, por categoria</i></div>
      <div><b>4</b><span><?= fp_h($PC['fundo']) ?></span><i>Aportes, retiradas e saldo do fundo</i></div>
      <div><b>5</b><span>Parecer e assinaturas</span><i><?= fp_h($PC['quem3']) ?>, parecer do Conselho Fiscal e assinaturas</i></div>
    </div>
  </div>
  <div><div class="ap">Apresentado ao Conselho Fiscal para exame e aprovação</div>
  <div class="rod">Filiada à CEADEP — Convenção Estadual das Assembleias de Deus do Piauí<br>@@CIDADE_UF@@ · Emitido em <?= date('d/m/Y') ?> às <?= date('H:i') ?></div></div>
</div>

<div class="pg">
  <?php $cab('Resumo'); ?>
  <h3>1. Resumo do <?= fp_h($PC['caixa']) ?></h3>
  <div class="kp"><div><small>Saldo anterior (01/<?= sprintf('%02d/%04d', $mes, $ano) ?>)</small><b><?= fp_moeda($SA) ?></b></div><div><small>(+) Entradas do mês</small><b class="pos"><?= fp_moeda($tE) ?></b></div><div><small>(−) Saídas do mês</small><b class="neg"><?= fp_moeda($tS) ?></b></div><div class="d"><small>(=) Saldo em <?= fp_br($fim) ?></small><b><?= fp_moeda($SF) ?></b></div></div>
  <table><tr><td>Saldo anterior</td><td class="v"><?= fp_moeda($SA) ?></td></tr><tr><td>(+) Entradas do mês</td><td class="v pos"><?= fp_moeda($tE) ?></td></tr><tr class="sub"><td>(=) Total disponível</td><td class="v"><?= fp_moeda($SA + $tE) ?></td></tr><tr><td>(−) Saídas do mês</td><td class="v neg"><?= fp_moeda($tS) ?></td></tr><tr class="tot"><td>(=) SALDO EM <?= fp_br($fim) ?> — PARA O MÊS SEGUINTE</td><td class="v"><?= fp_moeda($SF) ?></td></tr>
  <?php if ($temFundo && $fm) { ?><tr><td><?= fp_h($PC['fundo']) ?> em <?= fp_br($fim) ?></td><td class="v"><?= fp_moeda($fm['fim']) ?></td></tr><tr class="tot"><td><?= fp_h($PC['total']) ?> (caixa + fundo)</td><td class="v"><?= fp_moeda($SF + $fm['fim']) ?></td></tr><?php } ?></table>
  <?php if ($sobra299 > 0.004 && abs($sobra299 - $SF) > 0.004) { ?><p class="nota">Atenção: a tesouraria lançou <?= fp_moeda($sobra299) ?> como "saldo para o mês seguinte", mas a conta do mês dá <?= fp_moeda($SF) ?>. Diferença de <?= fp_moeda($sobra299 - $SF) ?> — conferir.</p><?php } ?>
  <h4>Entradas por tipo</h4>
  <table><tr><th>Código</th><th class="v">Lançamentos</th><th class="v">Valor</th></tr>
  <?php foreach ($porCod as $op => $ls) { $n = 0; $v = 0; foreach ($ls as $r) { $n += $r['n']; $v += $r['v']; } ?><tr><td><?= $op ?> — <?= fp_h($codE[$op] ?? '') ?></td><td class="v"><?= $n ?></td><td class="v"><?= fp_moeda($v) ?></td></tr><?php } ?>
  <?php if (!$porCod) { ?><tr><td colspan="3" class="nota">Nenhuma entrada no mês.</td></tr><?php } ?><tr class="tot"><td colspan="2">Total</td><td class="v"><?= fp_moeda($tE) ?></td></tr></table>
  <h4>Saídas por categoria</h4>
  <table><tr><th>Categoria</th><th class="v">Lançamentos</th><th class="v">Valor</th></tr>
  <?php foreach ($porCat as $c => $ls) { $v = 0; foreach ($ls as $r) $v += $r['v']; ?><tr><td><?= fp_h($c) ?></td><td class="v"><?= count($ls) ?></td><td class="v"><?= fp_moeda($v) ?></td></tr><?php } ?>
  <?php if (!$porCat) { ?><tr><td colspan="3" class="nota">Nenhuma saída no mês.</td></tr><?php } ?><tr class="tot"><td colspan="2">Total</td><td class="v"><?= fp_moeda($tS) ?></td></tr></table>
  <h4>Sede e congregações</h4>
  <table><tr><th>Congregação</th><th class="v">Entradas</th><th class="v">Saídas</th></tr>
  <?php ksort($porCong); foreach ($porCong as $k => $x) { ?><tr><td><?= fp_h($nomeCong($k)) ?></td><td class="v pos"><?= fp_moeda($x['e'] ?? 0) ?></td><td class="v neg"><?= fp_moeda($x['s'] ?? 0) ?></td></tr><?php } ?></table>
</div>

<div class="pg">
  <?php $cab('Entradas'); ?>
  <h3>2. Entradas do mês</h3>
  <p class="nota">Por respeito aos contribuintes e mantenedores, as entradas aparecem somadas por tipo e por congregação, sem nomes. O detalhamento individual fica com <?= fp_h($PC['quem2']) ?> e a administração.</p>
  <table><tr><th>Congregação</th><th class="v">Lançamentos</th><th class="v">Valor</th></tr>
  <?php foreach ($porCod as $op => $ls) { $v = 0; foreach ($ls as $r) $v += $r['v']; ?><tr class="grp"><td colspan="3"><?= $op ?> — <?= fp_h($codE[$op] ?? '') ?></td></tr>
    <?php foreach ($ls as $r) { ?><tr><td style="padding-left:18px"><?= fp_h($nomeCong($r['cg'])) ?></td><td class="v"><?= (int)$r['n'] ?></td><td class="v"><?= fp_moeda($r['v']) ?></td></tr><?php } ?>
    <tr class="sub"><td colspan="2">Subtotal — <?= fp_h($codE[$op] ?? $op) ?></td><td class="v"><?= fp_moeda($v) ?></td></tr><?php } ?>
  <?php if (!$porCod) { ?><tr><td colspan="3" class="nota">Nenhuma entrada no mês.</td></tr><?php } ?><tr class="tot"><td colspan="2">TOTAL DAS ENTRADAS</td><td class="v"><?= fp_moeda($tE) ?></td></tr></table>
</div>

<div class="pg">
  <?php $cab('Saídas'); ?>
  <h3>3. Saídas do mês (como foram lançadas)</h3>
  <table><tr><th>Nº</th><th>Data</th><th>Código</th><th>Histórico</th><th>Congregação</th><th class="v">Valor</th></tr>
  <?php foreach ($porCat as $c => $ls) { $v = 0; ?><tr class="grp"><td colspan="6"><?= fp_h($c) ?></td></tr>
    <?php foreach ($ls as $r) { $v += $r['v']; ?><tr><td><?= sprintf('%05d', $r['id']) ?></td><td><?= fp_br($r['d']) ?></td><td><?= (int)$r['op'] ?> — <?= fp_h($codS[(int)$r['op']] ?? '') ?></td><td><?= fp_h($r['h']) ?><?= isset($comp[(int)$r['id']]) ? ' <small class="pos">· com comprovante</small>' : '' ?></td><td><?= fp_h($nomeCong($r['cg'])) ?></td><td class="v"><?= fp_moeda($r['v']) ?></td></tr><?php } ?>
    <tr class="sub"><td colspan="5">Subtotal — <?= fp_h($c) ?></td><td class="v"><?= fp_moeda($v) ?></td></tr><?php } ?>
  <?php if (!$porCat) { ?><tr><td colspan="6" class="nota">Nenhuma saída no mês.</td></tr><?php } ?><tr class="tot"><td colspan="5">TOTAL DAS SAÍDAS</td><td class="v"><?= fp_moeda($tS) ?></td></tr></table>
</div>

<div class="pg">
  <?php $cab('Fundo Patrimonial'); ?>
  <h3>4. <?= fp_h($PC['fundo']) ?></h3>
  <?php if (!$fundo) { ?><p class="nota">O <?= fp_h($PC['fundo']) ?> ainda não foi criado no sistema.</p>
  <?php } elseif (!$temFundo || !$fm) { ?><p class="nota">Ainda não há nenhum lançamento no <?= fp_h($PC['fundo']) ?>. Saldo do fundo: <b><?= fp_moeda(0) ?></b>.</p>
  <?php } else { ?>
    <div class="kp"><div><small>Saldo anterior do fundo</small><b><?= fp_moeda($fIni) ?></b></div><div><small>(+) Aportes no mês</small><b class="pos"><?= fp_moeda($fEnt) ?></b></div><div><small>(−) Retiradas no mês</small><b class="neg"><?= fp_moeda($fm['s']) ?></b></div><div class="d"><small>(=) Saldo do fundo em <?= fp_br($fim) ?></small><b><?= fp_moeda($fm['fim']) ?></b></div></div>
    <table><tr><th>Data</th><th>Histórico</th><th>Código</th><th class="v">Valor</th></tr>
    <?php if ($fm['abertura']) foreach ($fm['lt'] as $e) { ?><tr><td><?= fp_br($e['data']) ?></td><td>Saldo de abertura · <?= fp_h($e['nome']) ?></td><td></td><td class="v pos"><?= fp_moeda($e['valor']) ?></td></tr><?php } ?>
    <?php foreach ($fm['le'] as $e) { ?><tr><td><?= fp_br($e['data']) ?></td><td>Aporte · <?= fp_h($e['nome']) ?></td><td><?= (int)$e['op'] ?> — <?= fp_h($codE[(int)$e['op']] ?? '') ?></td><td class="v pos"><?= fp_moeda($e['valor']) ?></td></tr><?php } ?>
    <?php foreach ($fm['ls'] as $s) { ?><tr><td><?= fp_br($s['data']) ?></td><td>Retirada · <?= fp_h($s['nome']) ?><?= isset($comp[(int)$s['id']]) ? ' <small class="pos">· com comprovante</small>' : '' ?></td><td><?= (int)$s['op'] ?> — <?= fp_h($codS[(int)$s['op']] ?? '') ?></td><td class="v neg">- <?= fp_moeda($s['valor']) ?></td></tr><?php } ?>
    <?php if (!$fm['le'] && !$fm['ls'] && !$fm['abertura']) { ?><tr><td colspan="4" class="nota">Sem movimento no fundo neste mês.</td></tr><?php } ?>
    <tr class="tot"><td colspan="3">Saldo do fundo em <?= fp_br($fim) ?></td><td class="v"><?= fp_moeda($fm['fim']) ?></td></tr></table>
  <?php } ?>
</div>

<div class="pg">
  <?php $cab('Parecer'); ?>
  <h3>5. Declaração, parecer e assinaturas</h3>
  <p style="font-size:13px;line-height:1.6"><?= fp_h($PC['quem']) ?> declara que as informações deste relatório correspondem aos lançamentos registrados no sistema da igreja no mês de <?= fp_h($mesNome) ?>, com saldo de <b><?= fp_moeda($SF) ?></b> no <?= fp_h($PC['caixa']) ?><?= $temFundo && $fm ? ' e <b>' . fp_moeda($fm['fim']) . '</b> no ' . fp_h($PC['fundo']) : '' ?>.</p>
  <h4>Parecer do Conselho Fiscal</h4>
  <div class="parecer">( &nbsp; ) Aprovado &nbsp;&nbsp; ( &nbsp; ) Aprovado com ressalvas &nbsp;&nbsp; ( &nbsp; ) Reprovado<br>Observações: ______________________________________________________________________________<br>_______________________________________________________________________________________</div>
  <p style="font-size:13px;margin-top:22px">@@CIDADE_UF@@, ____ de ______________ de ______.</p>
  <div class="ass"><div><?= fp_h($PC['ass1']) ?></div><div><?= fp_h($PC['ass2']) ?></div><div>Pastor Presidente</div><div>1º Conselheiro Fiscal</div><div>2º Conselheiro Fiscal</div><div>3º Conselheiro Fiscal</div></div>
  <p class="nota" style="margin-top:20px">Emitido em <?= date('d/m/Y H:i') ?> por <?= fp_h($unome) ?> pelo sistema da igreja.</p>
</div>
</body></html>
