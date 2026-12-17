<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Lista do departamento pronta para imprimir (ou salvar em PDF pelo navegador)
require __DIR__ . '/../_tema/dep_inicio.php';
$l = tema_linhas("SELECT m.idMembro, m.mem_nome, m.mem_telefone, m.mem_nascimento, dm.dm_funcao, MAX(g.cong_nome) cong_nome
  FROM tb_departamento_membro dm JOIN tb_membro m ON m.idMembro = dm.dm_idMembro
  LEFT JOIN tb_complemento c ON c.comp_idMembro = m.idMembro LEFT JOIN tb_congregacao g ON g.idCongregacao = c.comp_congregacao
  WHERE dm.dm_idDepartamento = ? GROUP BY dm.idDepMembro ORDER BY (dm.dm_funcao = ''), m.mem_nome", array($DEPID));
$ev = tema_linhas("SELECT * FROM tb_departamento_evento WHERE de_idDepartamento = ? AND de_data >= CURDATE() ORDER BY de_data LIMIT 10", array($DEPID));
?><!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Relatório · <?= tema_h($DEP['dep_nome']) ?></title>
<style>
body{font-family:Arial,Helvetica,sans-serif;color:#111;margin:0;padding:28px;font-size:13px}
.top{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid <?= tema_h($DEP['dep_cor']) ?>;padding-bottom:12px;margin-bottom:18px}
h1{margin:0;font-size:22px}h2{font-size:15px;margin:22px 0 8px}small{color:#555}
table{width:100%;border-collapse:collapse}th,td{border:1px solid #ccc;padding:6px 8px;text-align:left}th{background:#f2f2f2}
.bar{margin-bottom:18px}.bar button{padding:10px 16px;font-size:14px;border:0;border-radius:8px;background:<?= tema_h($DEP['dep_cor']) ?>;color:#fff;cursor:pointer;font-weight:bold}
.bar a{margin-left:10px;color:#333}
@media print{.bar{display:none}body{padding:0}}
</style></head><body>
<div class="bar"><button onclick="window.print()">Imprimir / salvar em PDF</button><a href="index">Voltar ao painel</a></div>
<div class="top"><div><h1><?= tema_h($DEP['dep_nome']) ?></h1><small>@@IGREJA_NOME@@</small></div><div style="text-align:right"><small>Emitido em <?= date('d/m/Y H:i') ?></small><br><small><?= count($l) ?> membro(s)</small></div></div>
<h2>Membros</h2>
<table><thead><tr><th>#</th><th>Nome</th><th>Função</th><th>Congregação</th><th>Telefone</th><th>Aniversário</th></tr></thead><tbody>
<?php $i = 0; foreach ($l as $m) { $i++; $t = strtotime((string)$m['mem_nascimento']); ?>
<tr><td><?= $i ?></td><td><?= tema_h($m['mem_nome']) ?></td><td><?= tema_h($m['dm_funcao'] ?: 'Membro') ?></td><td><?= tema_h($m['cong_nome']) ?></td><td><?= tema_h($m['mem_telefone']) ?></td><td><?= $t ? date('d/m', $t) : '' ?></td></tr>
<?php } if (!$l) echo '<tr><td colspan="6">Nenhum membro no departamento.</td></tr>'; ?>
</tbody></table>
<?php if ($ev) { ?><h2>Próximos eventos</h2><table><thead><tr><th>Data</th><th>Hora</th><th>Evento</th><th>Local</th></tr></thead><tbody>
<?php foreach ($ev as $e) echo '<tr><td>' . date('d/m/Y', strtotime($e['de_data'])) . '</td><td>' . tema_h($e['de_hora']) . '</td><td>' . tema_h($e['de_titulo']) . '</td><td>' . tema_h($e['de_local']) . '</td></tr>'; ?>
</tbody></table><?php } ?>
</body></html>
