<?php
require_once __DIR__ . '/_base.php';
$obra = obra_atual();
$id = (int)$obra['idObra'];
$t = obra_totais($id);
$hoje = date('Y-m-d');
$iniMes = date('Y-m-01');
$tm = obra_totais($id, $iniMes, $hoje);
$orc = (float)$obra['obr_orcamento'];
$pct = $orc > 0 ? min(100, round($t['saidas'] / $orc * 100, 1)) : 0;

// últimos 12 meses (gráfico)
$meses = array();
for ($i = 11; $i >= 0; $i--) { $k = date('Y-m', strtotime("first day of -$i month")); $meses[$k] = array('E' => 0, 'S' => 0); }
foreach (obra_linhas("SELECT DATE_FORMAT(ol_data,'%Y-%m') m, ol_tipo t, SUM(ol_valor) v FROM tb_obra_lanc WHERE ol_idObra = ? AND ol_status = 1 AND ol_data >= ? GROUP BY m, t",
  array($id, array_key_first($meses) . '-01')) as $r) if (isset($meses[$r['m']])) $meses[$r['m']][$r['t']] = (float)$r['v'];
$max = 1; foreach ($meses as $m) $max = max($max, $m['E'], $m['S']);

$ultimos = obra_linhas("SELECT l.*, f.of_nome, (SELECT COUNT(*) FROM tb_obra_anexo a WHERE a.an_idLanc = l.idLanc AND a.an_status = 1) anexos
  FROM tb_obra_lanc l LEFT JOIN tb_obra_fornecedor f ON f.idFornecedor = l.ol_idFornecedor
  WHERE l.ol_idObra = ? AND l.ol_status = 1 ORDER BY l.ol_data DESC, l.idLanc DESC LIMIT 8", array($id));
$porLocal = obra_linhas("SELECT ol_origem nome, SUM(ol_valor) v FROM tb_obra_lanc WHERE ol_idObra = ? AND ol_status = 1 AND ol_tipo = 'E' GROUP BY ol_origem ORDER BY v DESC LIMIT 8", array($id));
$porCat = obra_linhas("SELECT ol_categoria nome, SUM(ol_valor) v FROM tb_obra_lanc WHERE ol_idObra = ? AND ol_status = 1 AND ol_tipo = 'S' GROUP BY ol_categoria ORDER BY v DESC LIMIT 8", array($id));
$semComp = (int)obra_valor("SELECT COUNT(*) FROM tb_obra_lanc l WHERE l.ol_idObra = ? AND l.ol_status = 1 AND l.ol_tipo = 'S' AND NOT EXISTS (SELECT 1 FROM tb_obra_anexo a WHERE a.an_idLanc = l.idLanc AND a.an_status = 1)", array($id));
$pend = obra_pendentes($id);

obra_topo('Painel', 'painel', $obra);
?>
<h1><?= h($obra['obr_nome']) ?></h1>
<?php if (!$obra['obr_status']): ?><div class="aviso atencao"><i class="fa fa-lock"></i> Esta obra está <b>encerrada</b>: o caixa fica só para consulta e relatórios.</div><?php endif; ?>
<?php if ($pend): ?><div class="aviso atencao"><i class="fa fa-gavel"></i> Há <b><?= $pend ?></b> pedido(s) de alteração/exclusão aguardando sua aprovação. <a href="solicitacoes.php">Ver agora</a></div><?php endif; ?>
<?php if ($semComp): ?><div class="aviso info"><i class="fa fa-paperclip"></i> <?= $semComp ?> saída(s) ainda sem comprovante anexado. <a href="lancamentos.php?tipo=S&semcomp=1">Ver quais</a></div><?php endif; ?>

<div class="cards">
  <div class="kpi e"><small>Total arrecadado</small><b><?= obra_moeda($t['entradas']) ?></b><small>Neste mês: <?= obra_moeda($tm['entradas']) ?></small></div>
  <div class="kpi s"><small>Total gasto</small><b><?= obra_moeda($t['saidas']) ?></b><small>Neste mês: <?= obra_moeda($tm['saidas']) ?></small></div>
  <div class="kpi sd"><small>Saldo em caixa agora</small><b><?= obra_moeda($t['saldo']) ?></b><small><?= $t['qtd'] ?> lançamento(s)</small></div>
  <div class="kpi o"><small>Orçamento da obra</small>
    <?php if ($orc > 0): ?><b><?= obra_moeda($orc) ?></b><div class="barra"><i style="width:<?= $pct ?>%"></i></div><small><?= str_replace('.', ',', $pct) ?>% já gasto · falta <?= obra_moeda(max(0, $orc - $t['saidas'])) ?></small>
    <?php else: ?><b style="font-size:16px;color:var(--sub)">Não definido</b><?php if (obra_admin()): ?><small><a href="obras.php?editar=<?= $id ?>">Definir orçamento</a></small><?php endif; ?><?php endif; ?>
  </div>
</div>

<div class="box grafico">
  <h2>Entradas e saídas — últimos 12 meses</h2>
  <?php $W = 720; $H = 220; $bw = $W / 12; ?>
  <svg viewBox="0 0 <?= $W ?> <?= $H + 26 ?>" role="img" aria-label="Gráfico mensal">
    <line x1="0" y1="<?= $H ?>" x2="<?= $W ?>" y2="<?= $H ?>" stroke="#e5e7eb"/>
    <?php $i = 0; foreach ($meses as $k => $m): $x = $i * $bw;
      $he = $m['E'] / $max * ($H - 10); $hs = $m['S'] / $max * ($H - 10); ?>
      <rect x="<?= $x + $bw * .18 ?>" y="<?= $H - $he ?>" width="<?= $bw * .3 ?>" height="<?= $he ?>" rx="3" fill="#059669"><title>Entradas <?= obra_moeda($m['E']) ?></title></rect>
      <rect x="<?= $x + $bw * .52 ?>" y="<?= $H - $hs ?>" width="<?= $bw * .3 ?>" height="<?= $hs ?>" rx="3" fill="#dc2626"><title>Saídas <?= obra_moeda($m['S']) ?></title></rect>
      <text x="<?= $x + $bw / 2 ?>" y="<?= $H + 18 ?>" font-size="12" text-anchor="middle" fill="#6b7280"><?= mb_substr(obra_mes_nome(substr($k, 5)), 0, 3) ?>/<?= substr($k, 2, 2) ?></text>
    <?php $i++; endforeach; ?>
  </svg>
  <div class="leg"><span><i style="background:#059669"></i>Entradas</span><span><i style="background:#dc2626"></i>Saídas</span></div>
</div>

<div class="grid2">
  <div class="box"><h2><i class="fa fa-map-marker"></i> Arrecadação por local</h2>
    <?php if (!$porLocal): ?><p class="clip">Nenhuma entrada ainda.</p><?php else: ?>
    <table class="tab"><?php foreach ($porLocal as $r): ?><tr><td><?= h($r['nome'] ?: '—') ?></td><td class="dir ve"><?= obra_moeda($r['v']) ?></td></tr><?php endforeach; ?></table><?php endif; ?>
  </div>
  <div class="box"><h2><i class="fa fa-tags"></i> Gastos por categoria</h2>
    <?php if (!$porCat): ?><p class="clip">Nenhuma saída ainda.</p><?php else: ?>
    <table class="tab"><?php foreach ($porCat as $r): ?><tr><td><?= h($r['nome']) ?></td><td class="dir vs"><?= obra_moeda($r['v']) ?></td></tr><?php endforeach; ?></table><?php endif; ?>
  </div>
</div>

<div class="box">
  <div class="acoes" style="justify-content:space-between;margin-bottom:8px"><h2 style="margin:0">Últimos lançamentos</h2><a class="btn peq" href="lancamentos.php">Ver todos</a></div>
  <?php if (!$ultimos): ?>
    <div class="vazio"><i class="fa fa-inbox"></i><p>Nenhum lançamento ainda.<?php if (obra_pode_lancar($obra)): ?> Comece lançando a primeira <a href="lancamento.php?tipo=E">entrada</a>.<?php endif; ?></p></div>
  <?php else: ?>
  <div class="rol"><table class="tab">
    <tr><th>Data</th><th>Descrição</th><th class="esconde">Local / Fornecedor</th><th class="dir">Valor</th><th></th></tr>
    <?php foreach ($ultimos as $l): ?>
      <tr><td><?= obra_data_br($l['ol_data']) ?></td>
        <td><a href="lancamento.php?id=<?= $l['idLanc'] ?>"><?= h($l['ol_categoria']) ?></a><?= $l['ol_descricao'] !== '' ? '<br><small class="clip">' . h(mb_strimwidth($l['ol_descricao'], 0, 70, '…')) . '</small>' : '' ?></td>
        <td class="esconde"><?= h($l['ol_tipo'] === 'E' ? $l['ol_origem'] : ($l['of_nome'] ?? '')) ?></td>
        <td class="dir <?= $l['ol_tipo'] === 'E' ? 've' : 'vs' ?>"><?= $l['ol_tipo'] === 'E' ? '+' : '−' ?> <?= obra_num($l['ol_valor']) ?></td>
        <td><?= $l['anexos'] ? '<i class="fa fa-paperclip clip" title="' . $l['anexos'] . ' comprovante(s)"></i>' : ($l['ol_tipo'] === 'S' ? '<i class="fa fa-exclamation-triangle clip sem" title="Sem comprovante"></i>' : '') ?></td></tr>
    <?php endforeach; ?>
  </table></div><?php endif; ?>
</div>
<?php obra_rodape();
