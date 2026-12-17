<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Relatório mensal do caixa do departamento (para imprimir / salvar em PDF)
require __DIR__ . '/../_tema/dep_inicio.php';
$CX = (int)($DEP['dep_idCaixa'] ?? 0);
if (!$CX) { header('Location: caixa'); exit; }
$mes = max(1, min(12, (int)($_GET['mes'] ?? date('n')))); $ano = max(2000, min(2100, (int)($_GET['ano'] ?? date('Y'))));
$ini = sprintf('%04d-%02d-01', $ano, $mes);
$saldoAnt = (float)tema_valor("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE ent_idCaixa = ? AND ent_data < ?", array($CX, $ini)) - (float)tema_valor("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_idCaixa = ? AND sai_data < ?", array($CX, $ini));
$ent = tema_linhas("SELECT ent_data data, ent_nomeContribuinte nome, ent_valor valor, (SELECT codE_descricao FROM tb_codigo_entrada WHERE codE_numero = ent_idOperacao LIMIT 1) d FROM tb_entrada WHERE ent_idCaixa = ? AND MONTH(ent_data) = ? AND YEAR(ent_data) = ? ORDER BY ent_data, idEntrada", array($CX, $mes, $ano));
$sai = tema_linhas("SELECT sai_data data, sai_nomeRecebedor nome, sai_valor valor, (SELECT codS_descricao FROM tb_codigo_saida WHERE codS_numero = sai_idOperacao LIMIT 1) d FROM tb_saida WHERE sai_idCaixa = ? AND MONTH(sai_data) = ? AND YEAR(sai_data) = ? ORDER BY sai_data, idSaida", array($CX, $mes, $ano));
$tE = array_sum(array_column($ent, 'valor')); $tS = array_sum(array_column($sai, 'valor'));
$cor = $DEP['dep_cor'];
?><!DOCTYPE html><html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Caixa <?= tema_h($DEP['dep_nome']) ?> · <?= tema_mes_nome($mes) ?>/<?= $ano ?></title>
<style>body{font-family:Arial,Helvetica,sans-serif;color:#111;margin:0;padding:28px;font-size:13px}.top{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid <?= tema_h($cor) ?>;padding-bottom:12px;margin-bottom:16px}
.top img{height:56px;margin-right:12px}h1{margin:0;font-size:20px}h2{font-size:15px;margin:20px 0 8px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #ccc;padding:6px 8px;text-align:left}th{background:#f2f2f2}td.v,th.v{text-align:right;white-space:nowrap}
.res{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:6px}.res div{border:1px solid #ddd;border-radius:8px;padding:10px}.res b{display:block;font-size:16px;margin-top:4px}
.ass{display:flex;gap:40px;margin-top:60px}.ass div{flex:1;border-top:1px solid #333;text-align:center;padding-top:6px}
.bar{margin-bottom:18px}.bar button{padding:10px 16px;font-size:14px;border:0;border-radius:8px;background:<?= tema_h($cor) ?>;color:#fff;cursor:pointer;font-weight:bold}.bar a{margin-left:10px;color:#333}@media print{.bar{display:none}body{padding:0}}</style></head><body>
<div class="bar"><button onclick="window.print()">Imprimir / salvar em PDF</button><a href="caixa?mes=<?= $mes ?>&ano=<?= $ano ?>">Voltar ao caixa</a></div>
<div class="top"><div style="display:flex;align-items:center"><img src="../_tema/img/logo-igreja.png" alt="" onerror="this.remove()"><div><h1>Caixa — <?= tema_h($DEP['dep_nome']) ?></h1><small>@@IGREJA_NOME@@</small></div></div><div style="text-align:right"><b><?= ucfirst(tema_mes_nome($mes)) ?> de <?= $ano ?></b><br><small>Emitido em <?= date('d/m/Y H:i') ?></small></div></div>
<div class="res"><div>Saldo anterior<b><?= tema_dinheiro($saldoAnt) ?></b></div><div>Entradas<b style="color:#047857"><?= tema_dinheiro($tE) ?></b></div><div>Saídas<b style="color:#be123c"><?= tema_dinheiro($tS) ?></b></div><div>Saldo final<b><?= tema_dinheiro($saldoAnt + $tE - $tS) ?></b></div></div>
<h2>Entradas</h2><table><thead><tr><th>Data</th><th>Tipo</th><th>Nome</th><th class="v">Valor</th></tr></thead><tbody>
<?php foreach ($ent as $r) echo '<tr><td>' . date('d/m/Y', strtotime($r['data'])) . '</td><td>' . tema_h($r['d']) . '</td><td>' . tema_h($r['nome']) . '</td><td class="v">' . tema_dinheiro($r['valor']) . '</td></tr>'; if (!$ent) echo '<tr><td colspan="4">Nenhuma entrada.</td></tr>'; ?>
</tbody><tfoot><tr><th colspan="3" class="v">Total</th><th class="v"><?= tema_dinheiro($tE) ?></th></tr></tfoot></table>
<h2>Saídas</h2><table><thead><tr><th>Data</th><th>Tipo</th><th>Pago a</th><th class="v">Valor</th></tr></thead><tbody>
<?php foreach ($sai as $r) echo '<tr><td>' . date('d/m/Y', strtotime($r['data'])) . '</td><td>' . tema_h($r['d']) . '</td><td>' . tema_h($r['nome']) . '</td><td class="v">' . tema_dinheiro($r['valor']) . '</td></tr>'; if (!$sai) echo '<tr><td colspan="4">Nenhuma saída.</td></tr>'; ?>
</tbody><tfoot><tr><th colspan="3" class="v">Total</th><th class="v"><?= tema_dinheiro($tS) ?></th></tr></tfoot></table>
<div class="ass"><div>Líder do departamento</div><div>Tesoureiro(a) do departamento</div><div>Pastor Presidente</div></div>
</body></html>
