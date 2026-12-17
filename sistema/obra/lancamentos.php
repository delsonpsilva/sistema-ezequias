<?php
require_once __DIR__ . '/_base.php';
$obra = obra_atual();
$id = (int)$obra['idObra'];
$f = array(
  'de' => obra_data_ok($_GET['de'] ?? '') ? $_GET['de'] : '',
  'ate' => obra_data_ok($_GET['ate'] ?? '') ? $_GET['ate'] : '',
  'tipo' => in_array($_GET['tipo'] ?? '', array('E', 'S'), true) ? $_GET['tipo'] : '',
  'cat' => trim($_GET['cat'] ?? ''),
  'local' => trim($_GET['local'] ?? ''),
  'forn' => (int)($_GET['forn'] ?? 0),
  'busca' => trim($_GET['busca'] ?? ''),
  'semcomp' => !empty($_GET['semcomp']),
  'excluidos' => !empty($_GET['excluidos']) && obra_admin(),
);
$w = array('l.ol_idObra = ?'); $p = array($id);
$w[] = $f['excluidos'] ? 'l.ol_status = 0' : 'l.ol_status = 1';
if ($f['de']) { $w[] = 'l.ol_data >= ?'; $p[] = $f['de']; }
if ($f['ate']) { $w[] = 'l.ol_data <= ?'; $p[] = $f['ate']; }
if ($f['tipo']) { $w[] = 'l.ol_tipo = ?'; $p[] = $f['tipo']; }
if ($f['cat'] !== '') { $w[] = 'l.ol_categoria = ?'; $p[] = $f['cat']; }
if ($f['local'] !== '') { $w[] = 'l.ol_origem = ?'; $p[] = $f['local']; }
if ($f['forn']) { $w[] = 'l.ol_idFornecedor = ?'; $p[] = $f['forn']; }
if ($f['busca'] !== '') { $w[] = '(l.ol_descricao LIKE ? OR l.ol_documento LIKE ? OR l.ol_origem LIKE ? OR f.of_nome LIKE ? OR l.idLanc = ?)'; $b = '%' . $f['busca'] . '%'; array_push($p, $b, $b, $b, $b, (int)$f['busca']); }
if ($f['semcomp']) $w[] = 'NOT EXISTS (SELECT 1 FROM tb_obra_anexo a WHERE a.an_idLanc = l.idLanc AND a.an_status = 1)';
$linhas = obra_linhas("SELECT l.*, f.of_nome, (SELECT COUNT(*) FROM tb_obra_anexo a WHERE a.an_idLanc = l.idLanc AND a.an_status = 1) anexos
  FROM tb_obra_lanc l LEFT JOIN tb_obra_fornecedor f ON f.idFornecedor = l.ol_idFornecedor WHERE " . implode(' AND ', $w) . " ORDER BY l.ol_data, l.idLanc", $p);

// saldo acumulado só faz sentido sem filtros de tipo/categoria/local/busca
$comSaldo = !$f['tipo'] && $f['cat'] === '' && $f['local'] === '' && !$f['forn'] && $f['busca'] === '' && !$f['semcomp'] && !$f['excluidos'];
$saldo = $f['de'] ? obra_saldo_ate($id, $f['de']) : 0;
$saldoIni = $saldo;
$te = 0; $ts = 0;
foreach ($linhas as &$l) {
  if ($l['ol_tipo'] === 'E') { $te += $l['ol_valor']; $saldo += $l['ol_valor']; } else { $ts += $l['ol_valor']; $saldo -= $l['ol_valor']; }
  $l['_saldo'] = $saldo;
} unset($l);

// exportar planilha (CSV, abre no Excel)
if (isset($_GET['csv'])) {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="caixa-construcao-' . date('Y-m-d') . '.csv"');
  $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
  fputcsv($o, array('Nº', 'Data', 'Tipo', 'Categoria', 'Local / Fornecedor', 'Forma', 'Descrição', 'Documento', 'Entrada', 'Saída', 'Saldo', 'Comprovantes'), ';');
  foreach ($linhas as $l) fputcsv($o, array($l['idLanc'], obra_data_br($l['ol_data']), $l['ol_tipo'] === 'E' ? 'Entrada' : 'Saída', $l['ol_categoria'],
    $l['ol_tipo'] === 'E' ? $l['ol_origem'] : $l['of_nome'], $l['ol_forma'], $l['ol_descricao'], $l['ol_documento'],
    $l['ol_tipo'] === 'E' ? obra_num($l['ol_valor']) : '', $l['ol_tipo'] === 'S' ? obra_num($l['ol_valor']) : '', $comSaldo ? obra_num($l['_saldo']) : '', $l['anexos']), ';');
  exit;
}

$locais = obra_linhas("SELECT DISTINCT ol_origem FROM tb_obra_lanc WHERE ol_idObra = ? AND ol_tipo = 'E' AND ol_origem <> '' ORDER BY ol_origem", array($id));
$fornecedores = obra_linhas("SELECT DISTINCT f.idFornecedor, f.of_nome FROM tb_obra_fornecedor f JOIN tb_obra_lanc l ON l.ol_idFornecedor = f.idFornecedor WHERE l.ol_idObra = ? ORDER BY f.of_nome", array($id));
$linhas = array_reverse($linhas); // mais recentes primeiro
$qs = http_build_query(array_filter($_GET, function ($x) { return $x !== '' && $x !== null; }));

obra_topo('Lançamentos', 'lanc', $obra);
?>
<h1>Lançamentos</h1>
<form class="box filtros" method="get">
  <div><label>De</label><input type="date" name="de" value="<?= h($f['de']) ?>"></div>
  <div><label>Até</label><input type="date" name="ate" value="<?= h($f['ate']) ?>"></div>
  <div><label>Tipo</label><select name="tipo"><option value="">Entradas e saídas</option><option value="E" <?= $f['tipo'] === 'E' ? 'selected' : '' ?>>Só entradas</option><option value="S" <?= $f['tipo'] === 'S' ? 'selected' : '' ?>>Só saídas</option></select></div>
  <div><label>Categoria</label><select name="cat"><option value="">Todas</option>
    <optgroup label="Entradas"><?php foreach (obra_cat_entrada() as $c): ?><option <?= $f['cat'] === $c ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></optgroup>
    <optgroup label="Saídas"><?php foreach (obra_cat_saida() as $c): ?><option <?= $f['cat'] === $c ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></optgroup></select></div>
  <div><label>Local</label><select name="local"><option value="">Todos</option><?php foreach ($locais as $x): ?><option <?= $f['local'] === $x['ol_origem'] ? 'selected' : '' ?>><?= h($x['ol_origem']) ?></option><?php endforeach; ?></select></div>
  <div><label>Fornecedor</label><select name="forn"><option value="">Todos</option><?php foreach ($fornecedores as $x): ?><option value="<?= $x['idFornecedor'] ?>" <?= $f['forn'] == $x['idFornecedor'] ? 'selected' : '' ?>><?= h($x['of_nome']) ?></option><?php endforeach; ?></select></div>
  <div><label>Buscar</label><input type="text" name="busca" value="<?= h($f['busca']) ?>" placeholder="descrição, nota, nº…"></div>
  <div class="acoes"><button class="btn pri" type="submit"><i class="fa fa-filter"></i> Filtrar</button><a class="btn" href="lancamentos.php">Limpar</a></div>
  <div style="grid-column:1/-1;font-size:13px;color:#6b7280">
    <label style="display:inline"><input type="checkbox" name="semcomp" value="1" <?= $f['semcomp'] ? 'checked' : '' ?>> só os sem comprovante</label>
    <?php if (obra_admin()): ?> &nbsp; <label style="display:inline"><input type="checkbox" name="excluidos" value="1" <?= $f['excluidos'] ? 'checked' : '' ?>> ver excluídos</label><?php endif; ?>
  </div>
</form>

<div class="cards">
  <div class="kpi e"><small>Entradas no filtro</small><b><?= obra_moeda($te) ?></b></div>
  <div class="kpi s"><small>Saídas no filtro</small><b><?= obra_moeda($ts) ?></b></div>
  <?php if ($comSaldo): ?><div class="kpi sd"><small>Saldo <?= $f['ate'] ? 'em ' . obra_data_br($f['ate']) : 'final' ?></small><b><?= obra_moeda($saldo) ?></b><?php if ($f['de']): ?><small>Saldo anterior: <?= obra_moeda($saldoIni) ?></small><?php endif; ?></div><?php endif; ?>
</div>

<div class="box">
  <div class="acoes" style="justify-content:space-between;margin-bottom:8px"><span class="clip"><?= count($linhas) ?> lançamento(s)</span>
    <span class="acoes"><a class="btn peq" href="lancamentos.php?<?= $qs ? $qs . '&' : '' ?>csv=1"><i class="fa fa-file-excel-o"></i> Planilha</a>
    <a class="btn peq" href="relatorios.php?<?= http_build_query(array('de' => $f['de'], 'ate' => $f['ate'])) ?>"><i class="fa fa-print"></i> Relatório</a></span></div>
  <?php if (!$linhas): ?><div class="vazio"><i class="fa fa-search"></i><p>Nada encontrado.</p></div><?php else: ?>
  <div class="rol"><table class="tab">
    <tr><th>Nº</th><th>Data</th><th>Categoria / descrição</th><th class="esconde">Local / fornecedor</th><th class="esconde">Forma</th><th class="dir">Entrada</th><th class="dir">Saída</th><?= $comSaldo ? '<th class="dir esconde">Saldo</th>' : '' ?><th></th></tr>
    <?php foreach ($linhas as $l): ?>
    <tr>
      <td><a href="lancamento.php?id=<?= $l['idLanc'] ?>"><?= $l['idLanc'] ?></a></td>
      <td style="white-space:nowrap"><?= obra_data_br($l['ol_data']) ?></td>
      <td><a href="lancamento.php?id=<?= $l['idLanc'] ?>"><?= h($l['ol_categoria']) ?></a><?= $l['ol_descricao'] !== '' ? '<br><small class="clip">' . h(mb_strimwidth($l['ol_descricao'], 0, 90, '…')) . '</small>' : '' ?><?= $l['ol_documento'] !== '' ? '<br><small class="clip">Doc: ' . h($l['ol_documento']) . '</small>' : '' ?></td>
      <td class="esconde"><?= h($l['ol_tipo'] === 'E' ? $l['ol_origem'] : $l['of_nome']) ?></td>
      <td class="esconde"><?= h($l['ol_forma']) ?></td>
      <td class="dir ve"><?= $l['ol_tipo'] === 'E' ? obra_num($l['ol_valor']) : '' ?></td>
      <td class="dir vs"><?= $l['ol_tipo'] === 'S' ? obra_num($l['ol_valor']) : '' ?></td>
      <?= $comSaldo ? '<td class="dir esconde">' . obra_num($l['_saldo']) . '</td>' : '' ?>
      <td><?= $l['anexos'] ? '<a class="clip" href="lancamento.php?id=' . $l['idLanc'] . '" title="' . $l['anexos'] . ' comprovante(s)"><i class="fa fa-paperclip"></i> ' . $l['anexos'] . '</a>' : ($l['ol_tipo'] === 'S' ? '<i class="fa fa-exclamation-triangle clip sem" title="Sem comprovante"></i>' : '') ?></td>
    </tr>
    <?php endforeach; ?>
  </table></div><?php endif; ?>
</div>
<?php obra_rodape();
