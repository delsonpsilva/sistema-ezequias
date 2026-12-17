<?php
require_once __DIR__ . '/_base.php';
$obra = obra_atual();
$id = (int)$obra['idObra'];
$de = obra_data_ok($_GET['de'] ?? '') ? $_GET['de'] : date('Y-m-01');
$ate = obra_data_ok($_GET['ate'] ?? '') ? $_GET['ate'] : date('Y-m-d');
if ($ate < $de) { $x = $de; $de = $ate; $ate = $x; }
$op = function ($k) { return !empty($_GET[$k]); };
if (!array_filter(array($op('capa'), $op('resumo'), $op('grupos'), $op('extrato'), $op('fotos'), $op('assin')))) foreach (array('capa', 'resumo', 'grupos', 'extrato', 'assin') as $k) $_GET[$k] = 1;

$saldoAnt = obra_saldo_ate($id, $de);
$t = obra_totais($id, $de, $ate);
$saldoFim = $saldoAnt + $t['saldo'];
$geral = obra_totais($id);
$grp = function ($tipo, $campo) use ($id, $de, $ate) {
  $c = $campo === 'forn' ? "COALESCE(f.of_nome,'(sem fornecedor)')" : ($campo === 'local' ? "l.ol_origem" : "l.ol_categoria");
  return obra_linhas("SELECT $c nome, SUM(l.ol_valor) v, COUNT(*) n FROM tb_obra_lanc l LEFT JOIN tb_obra_fornecedor f ON f.idFornecedor = l.ol_idFornecedor
    WHERE l.ol_idObra = ? AND l.ol_status = 1 AND l.ol_tipo = ? AND l.ol_data BETWEEN ? AND ? GROUP BY nome ORDER BY v DESC", array($id, $tipo, $de, $ate));
};
$lanc = obra_linhas("SELECT l.*, f.of_nome, (SELECT COUNT(*) FROM tb_obra_anexo a WHERE a.an_idLanc = l.idLanc AND a.an_status = 1) anexos
  FROM tb_obra_lanc l LEFT JOIN tb_obra_fornecedor f ON f.idFornecedor = l.ol_idFornecedor
  WHERE l.ol_idObra = ? AND l.ol_status = 1 AND l.ol_data BETWEEN ? AND ? ORDER BY l.ol_data, l.idLanc", array($id, $de, $ate));
$semComp = 0; foreach ($lanc as $l) if ($l['ol_tipo'] === 'S' && !$l['anexos']) $semComp++;
$periodo = (substr($de, 8) === '01' && $ate === date('Y-m-t', strtotime($de)))
  ? obra_mes_nome(substr($de, 5, 2)) . ' de ' . substr($de, 0, 4)
  : obra_data_br($de) . ' a ' . obra_data_br($ate);
obra_log($id, 0, 'relatorio', 'Gerou relatório de ' . obra_data_br($de) . ' a ' . obra_data_br($ate));

function tabela_grupo($titulo, $linhas, $classe) {
  if (!$linhas) return;
  $tot = 0; foreach ($linhas as $r) $tot += $r['v'];
  echo '<h3>' . h($titulo) . '</h3><table class="t"><tr><th>Descrição</th><th class="n">Qtde</th><th class="n">Valor</th><th class="n">%</th></tr>';
  foreach ($linhas as $r) echo '<tr><td>' . h($r['nome'] ?: '—') . '</td><td class="n">' . $r['n'] . '</td><td class="n ' . $classe . '">' . obra_num($r['v']) . '</td><td class="n">' . ($tot > 0 ? number_format($r['v'] / $tot * 100, 1, ',', '') : '0') . '%</td></tr>';
  echo '<tr class="tot"><td>Total</td><td></td><td class="n">' . obra_num($tot) . '</td><td class="n">100%</td></tr></table>';
}
?><!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Prestação de contas · <?= h($obra['obr_nome']) ?> · <?= h($periodo) ?></title>
<style>
@page{size:A4;margin:14mm 12mm}
*{box-sizing:border-box}
body{font:12px/1.4 "DejaVu Sans","Segoe UI",Arial,sans-serif;color:#111;margin:0;background:#e5e7eb}
.folha{background:#fff;max-width:210mm;margin:12px auto;padding:14mm 12mm;box-shadow:0 2px 10px rgba(0,0,0,.12)}
.cab{display:flex;align-items:center;gap:14px;border-bottom:2px solid #7f1d1d;padding-bottom:8px;margin-bottom:12px}
.cab img{height:62px}.cab b{font-size:14px;display:block}.cab small{color:#444;font-size:11px;display:block}
h2{font-size:15px;margin:4px 0 10px;color:#7f1d1d}h3{font-size:13px;margin:16px 0 6px}
.t{width:100%;border-collapse:collapse;margin-bottom:6px}
.t th{background:#f3f4f6;text-align:left;font-size:11px;padding:5px 6px;border:1px solid #d1d5db}
.t td{padding:4px 6px;border:1px solid #e5e7eb;vertical-align:top}
.t .n{text-align:right;white-space:nowrap}.t .tot td{font-weight:700;background:#f9fafb}
.e{color:#047857}.s{color:#b91c1c}
.resumo{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:10px}
.resumo div{border:1px solid #d1d5db;border-radius:6px;padding:8px}.resumo small{display:block;color:#555;font-size:10px;text-transform:uppercase}.resumo b{font-size:14px}
.capa{display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;min-height:250mm}
.capa img{height:150px;margin-bottom:26px}.capa .ig{font-size:16px;font-weight:700}.capa .end{color:#444;font-size:12px;margin-bottom:60px}
.capa h1{font-size:26px;margin:0 0 10px;color:#7f1d1d}.capa .ob{font-size:18px;margin-bottom:8px}.capa .per{font-size:16px;color:#333}
.capa .rod{margin-top:90px;font-size:11px;color:#666}
.quebra{page-break-before:always}
.assin{display:grid;grid-template-columns:1fr 1fr;gap:40px 30px;margin-top:40px}
.assin div{border-top:1px solid #111;text-align:center;padding-top:4px;font-size:11px}
.nota{font-size:10px;color:#555;margin-top:8px}
.foto{text-align:center;margin-bottom:12px;page-break-inside:avoid}.foto img{max-width:100%;max-height:230mm;border:1px solid #ddd}
.barra-imp{position:sticky;top:0;background:#7f1d1d;color:#fff;padding:10px;text-align:center;z-index:5}
.barra-imp button{background:#fff;color:#7f1d1d;border:0;border-radius:6px;padding:8px 16px;font-weight:700;cursor:pointer;margin:0 4px}
@media print{body{background:#fff}.folha{box-shadow:none;margin:0;padding:0;max-width:none}.barra-imp{display:none}.folha+.folha{page-break-before:always}}
</style></head><body>
<div class="barra-imp"><button onclick="window.print()">🖨️ Imprimir / Salvar PDF</button><button onclick="window.close()">Fechar</button></div>
<?php $cab = '<div class="cab"><img src="../img/commom/logo-relatorio.png" onerror="this.style.display=\'none\'" alt=""><div><b>@@IGREJA_NOME_MAI@@</b><small>@@ENDERECO@@ · @@CIDADE_UF@@ · CEP @@CEP@@ · CNPJ @@CNPJ@@</small><small><b style="display:inline;font-size:11px">Caixa da Construção — ' . h($obra['obr_nome']) . '</b> · Período: ' . h($periodo) . '</small></div></div>'; ?>

<?php if ($op('capa')): ?>
<div class="folha"><div class="capa">
  <img src="../img/commom/logo-relatorio.png" onerror="this.style.display='none'" alt="">
  <div class="ig">@@IGREJA_NOME_MAI@@</div>
  <div class="end">@@CIDADE_UF@@ · CNPJ @@CNPJ@@</div>
  <h1>Prestação de Contas</h1>
  <div class="ob">Caixa da Construção — <?= h($obra['obr_nome']) ?></div>
  <div class="per">Período: <?= h($periodo) ?></div>
  <div class="rod">Caixa independente da obra · emitido em <?= date('d/m/Y \à\s H:i') ?></div>
</div></div>
<?php endif; ?>

<?php if ($op('resumo') || $op('grupos')): ?>
<div class="folha"><?= $cab ?>
  <?php if ($op('resumo')): ?>
  <h2>Resumo do período</h2>
  <div class="resumo">
    <div><small>Saldo anterior</small><b><?= obra_moeda($saldoAnt) ?></b></div>
    <div><small>Entradas</small><b class="e"><?= obra_moeda($t['entradas']) ?></b></div>
    <div><small>Saídas</small><b class="s"><?= obra_moeda($t['saidas']) ?></b></div>
    <div><small>Saldo final</small><b><?= obra_moeda($saldoFim) ?></b></div>
  </div>
  <table class="t">
    <tr><th>Situação geral da obra (desde o início até hoje)</th><th class="n">Valor</th></tr>
    <tr><td>Total arrecadado</td><td class="n e"><?= obra_num($geral['entradas']) ?></td></tr>
    <tr><td>Total gasto</td><td class="n s"><?= obra_num($geral['saidas']) ?></td></tr>
    <tr class="tot"><td>Saldo atual em caixa</td><td class="n"><?= obra_num($geral['saldo']) ?></td></tr>
    <?php if ($obra['obr_orcamento'] > 0): ?><tr><td>Orçamento previsto da obra</td><td class="n"><?= obra_num($obra['obr_orcamento']) ?></td></tr>
    <tr><td>Executado (gasto ÷ orçamento)</td><td class="n"><?= number_format($geral['saidas'] / $obra['obr_orcamento'] * 100, 1, ',', '') ?>%</td></tr><?php endif; ?>
  </table>
  <p class="nota"><?= count($lanc) ?> lançamento(s) no período<?= $semComp ? " · <b>$semComp saída(s) sem comprovante anexado</b>" : ' · todas as saídas com comprovante' ?>.</p>
  <?php endif; ?>
  <?php if ($op('grupos')) {
    tabela_grupo('Entradas por local', $grp('E', 'local'), 'e');
    tabela_grupo('Entradas por categoria', $grp('E', 'cat'), 'e');
    tabela_grupo('Saídas por categoria', $grp('S', 'cat'), 's');
    tabela_grupo('Saídas por fornecedor / construtora', $grp('S', 'forn'), 's');
    if (!$lanc) echo '<p>Nenhum lançamento no período.</p>';
  } ?>
</div>
<?php endif; ?>

<?php if ($op('extrato')): ?>
<div class="folha"><?= $cab ?>
  <h2>Extrato detalhado</h2>
  <table class="t">
    <tr><th>Nº</th><th>Data</th><th>Descrição</th><th>Local / fornecedor</th><th class="n">Entrada</th><th class="n">Saída</th><th class="n">Saldo</th><th>Comp.</th></tr>
    <tr><td></td><td><?= obra_data_br($de) ?></td><td colspan="4"><i>Saldo anterior</i></td><td class="n"><?= obra_num($saldoAnt) ?></td><td></td></tr>
    <?php $s = $saldoAnt; foreach ($lanc as $l): $s += $l['ol_tipo'] === 'E' ? $l['ol_valor'] : -$l['ol_valor']; ?>
    <tr><td><?= $l['idLanc'] ?></td><td style="white-space:nowrap"><?= obra_data_br($l['ol_data']) ?></td>
      <td><?= h($l['ol_categoria']) ?><?= $l['ol_descricao'] !== '' ? ' — ' . h($l['ol_descricao']) : '' ?><?= $l['ol_documento'] !== '' ? ' <small>(doc. ' . h($l['ol_documento']) . ')</small>' : '' ?> <small>· <?= h($l['ol_forma']) ?></small></td>
      <td><?= h($l['ol_tipo'] === 'E' ? $l['ol_origem'] : $l['of_nome']) ?></td>
      <td class="n e"><?= $l['ol_tipo'] === 'E' ? obra_num($l['ol_valor']) : '' ?></td><td class="n s"><?= $l['ol_tipo'] === 'S' ? obra_num($l['ol_valor']) : '' ?></td>
      <td class="n"><?= obra_num($s) ?></td><td style="text-align:center"><?= $l['anexos'] ? $l['anexos'] : ($l['ol_tipo'] === 'S' ? '<b class="s">—</b>' : '') ?></td></tr>
    <?php endforeach; ?>
    <tr class="tot"><td colspan="4">Totais do período</td><td class="n"><?= obra_num($t['entradas']) ?></td><td class="n"><?= obra_num($t['saidas']) ?></td><td class="n"><?= obra_num($saldoFim) ?></td><td></td></tr>
  </table>
  <p class="nota">“Comp.” = quantidade de comprovantes anexados no sistema. Os comprovantes ficam guardados no sistema e podem ser baixados em ZIP.</p>
</div>
<?php endif; ?>

<?php if ($op('assin')): ?>
<div class="folha"><?= $cab ?>
  <h2>Conferência e assinaturas</h2>
  <p>Declaramos que as informações desta prestação de contas do Caixa da Construção (<?= h($obra['obr_nome']) ?>), referente a <?= h($periodo) ?>, conferem com os lançamentos e comprovantes registrados no sistema da igreja.</p>
  <p>Saldo final do período: <b><?= obra_moeda($saldoFim) ?></b>.</p>
  <p style="margin-top:20px">@@CIDADE_UF@@, ______ de ____________________ de ________.</p>
  <div class="assin">
    <div>Tesoureiro(a) da Construção</div><div>Pastor Presidente</div>
    <div>1º Conselheiro Fiscal</div><div>2º Conselheiro Fiscal</div>
    <div>3º Conselheiro Fiscal</div><div>Contador(a)</div>
  </div>
</div>
<?php endif; ?>

<?php if ($op('fotos')):
  $ans = obra_linhas("SELECT a.*, l.idLanc, l.ol_data, l.ol_valor, l.ol_tipo, l.ol_categoria FROM tb_obra_anexo a JOIN tb_obra_lanc l ON l.idLanc = a.an_idLanc
    WHERE l.ol_idObra = ? AND l.ol_status = 1 AND a.an_status = 1 AND l.ol_data BETWEEN ? AND ? ORDER BY l.ol_data, l.idLanc, a.idAnexo", array($id, $de, $ate)); ?>
<div class="folha"><?= $cab ?>
  <h2>Comprovantes do período</h2>
  <?php if (!$ans): ?><p>Nenhum comprovante anexado no período.</p><?php endif; ?>
  <?php foreach ($ans as $a): ?>
    <div class="foto"><p style="text-align:left"><b>Lançamento nº <?= $a['idLanc'] ?></b> · <?= obra_data_br($a['ol_data']) ?> · <?= $a['ol_tipo'] === 'E' ? 'Entrada' : 'Saída' ?> <?= obra_moeda($a['ol_valor']) ?> · <?= h($a['ol_categoria']) ?> · <small><?= h($a['an_nome']) ?></small></p>
      <?php if (strpos($a['an_mime'], 'image/') === 0): ?><img src="anexo.php?id=<?= $a['idAnexo'] ?>" alt="">
      <?php else: ?><p style="text-align:left;border:1px dashed #999;padding:10px">📄 Arquivo PDF — <a href="anexo.php?id=<?= $a['idAnexo'] ?>" target="_blank">abrir</a> (vai junto no ZIP de comprovantes)</p><?php endif; ?></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
</body></html>
