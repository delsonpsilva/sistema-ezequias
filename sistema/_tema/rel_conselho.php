<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Relatórios financeiros detalhados (out/2026):
//  - entradas  : só as entradas, lançamento por lançamento
//  - saidas    : só as saídas, exatamente como foram lançadas
//  - conselho  : prestação de contas do mês para o Conselho Fiscal
//                (capa, resumo e saldos por caixa, entradas, saídas, fundo patrimonial, parecer e assinaturas)
// Somente LEITURA: nada aqui altera lançamentos.
// É chamado de dentro do relatorio_ver.php (já com $E, $F, $tipo, $fmtD, $nomeCong, $nomeCaixa prontos).
require_once __DIR__ . '/demonstrativo.php';
@include_once __DIR__ . '/../conf.php';

// ---------------- apoio ----------------
function cf_txt($s) { // corrige textos gravados com acentuação "quebrada" (ex.: DÃ­zimo)
  $s = trim((string)$s);
  if ($s !== '' && (strpos($s, 'Ã') !== false || strpos($s, 'Â') !== false)) { $x = @mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8'); if ($x !== false && $x !== '' && mb_check_encoding($x, 'UTF-8')) $s = $x; }
  return $s;
}
function cf_din($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }
function cf_ids($a) { $a = array_values(array_unique(array_map('intval', $a))); return $a ? implode(',', $a) : '0'; }
function cf_mapa_simples($sql) { $m = array(); foreach (tema_linhas($sql) as $r) $m[(int)$r['k']] = cf_txt($r['v']); return $m; }

$CF = array();
$CF['descE'] = cf_mapa_simples("SELECT codE_numero k, MAX(codE_descricao) v FROM tb_codigo_entrada GROUP BY codE_numero");
$CF['descS'] = cf_mapa_simples("SELECT codS_numero k, MAX(codS_descricao) v FROM tb_codigo_saida GROUP BY codS_numero");
$CF['cat']   = cf_mapa_simples("SELECT idCategoria k, cat_nome v FROM tb_categoria_codigo");
$CF['cong']  = cf_mapa_simples("SELECT idCongregacao k, cong_nome v FROM tb_congregacao");
$CF['caixa'] = cf_mapa_simples("SELECT idCaixa k, caixa_nome v FROM tb_tipo_caixa");
$CF['sede']  = function_exists('dem_sede') ? dem_sede() : 1;

// códigos que não são movimento de verdade (saldo anterior, saldo p/ mês seguinte, transferências) — mesma regra do demonstrativo
$mapE = dem_mapa('E'); $mapS = dem_mapa('S');
$ignE = array(90, 91); foreach ($mapE as $n => $l) if ($l === 'ignorar') $ignE[] = (int)$n;
$ignS = array(299);    foreach ($mapS as $n => $l) if ($l === 'ignorar') $ignS[] = (int)$n;
// Fundo patrimonial: códigos de saída 290 / 200165 e qualquer código com "patrimon" na descrição
$codFP = array(290, 200165);
foreach ($CF['descS'] as $n => $d) if (strpos(dem_norm($d), 'patrimon') !== false) $codFP[] = (int)$n;
$codFP = array_values(array_unique($codFP));
$ignS = array_values(array_diff(array_unique($ignS), $codFP));
$ignE = array_values(array_unique($ignE));
// Caixa próprio do fundo patrimonial (se existir um caixa com "patrimon" no nome)
$cxFP = 0; foreach ($CF['caixa'] as $id => $nm) if (strpos(dem_norm($nm), 'patrimon') !== false) { $cxFP = $id; break; }

$ehDizimo = function ($op) use ($CF) { $d = dem_norm($CF['descE'][(int)$op] ?? ''); return strpos($d, 'dizim') !== false || strpos($d, 'dizmo') !== false; };
$ehOferta = function ($op) use ($CF) { return strpos(dem_norm($CF['descE'][(int)$op] ?? ''), 'ofert') !== false; };
$nivel = (int)($_SESSION['nivelUsuario'] ?? 0);
$mostrarNomes = $nivel === 1 && !empty($_GET['nomes']); // nomes de dizimistas: só o administrador geral, e só se pedir

// caixas que este usuário pode usar
$permitidos = array(); foreach (rel_caixas_permitidos($E) as $c) $permitidos[] = (int)$c['idCaixa'];
if ($E['caixaFixo']) $caixas = array((int)$E['caixaFixo']);
elseif ($F['caixa'] && in_array($F['caixa'], $permitidos, true)) $caixas = array((int)$F['caixa']);
else {
  $caixas = array_values(array_intersect(dem_caixas(), $permitidos));
  if (!$caixas) $caixas = $permitidos;
  if ($tipo === 'conselho') $caixas = array_values(array_diff($caixas, array($cxFP))); // o fundo tem seção própria
}

// ---------------- consultas ----------------
function cf_entradas($ini, $fim, $caixas, $cong, $ignE) {
  $w = " AND ent_idCaixa IN (" . cf_ids($caixas) . ") AND ent_idOperacao NOT IN (" . cf_ids($ignE) . ")"; $p = array($ini, $fim);
  if ($cong) { $w .= " AND ent_idCongregacao = ?"; $p[] = (int)$cong; }
  return tema_linhas("SELECT idEntrada id, ent_data d, ent_idOperacao op, ent_nomeContribuinte n, ent_idMembro m, ent_valor v, ent_idCongregacao cg, ent_idCaixa cx FROM tb_entrada WHERE ent_data BETWEEN ? AND ? $w ORDER BY ent_data, idEntrada", $p);
}
function cf_saidas($ini, $fim, $caixas, $cong, $ignS) {
  $w = " AND sai_idCaixa IN (" . cf_ids($caixas) . ") AND sai_idOperacao NOT IN (" . cf_ids($ignS) . ")"; $p = array($ini, $fim);
  if ($cong) { $w .= " AND sai_idCongregacao = ?"; $p[] = (int)$cong; }
  return tema_linhas("SELECT idSaida id, sai_data d, sai_idOperacao op, sai_nomeRecebedor n, sai_valor v, sai_idCongregacao cg, sai_idCaixa cx, sai_idCategoria cat FROM tb_saida WHERE sai_data BETWEEN ? AND ? $w ORDER BY sai_data, idSaida", $p);
}
// saldo de um caixa no início do mês: o "saldo anterior" lançado pela tesouraria no mês, ou todo o movimento até o dia anterior
function cf_saldo_caixa($cx, $ini, $ignE, $ignS) {
  $fimMes = date('Y-m-t', strtotime($ini));
  $codSaldo = array(90, 91);
  $q = tema_linhas("SELECT COUNT(*) q, COALESCE(SUM(ent_valor),0) v FROM tb_entrada WHERE ent_idCaixa = ? AND ent_data BETWEEN ? AND ? AND ent_idOperacao IN (" . cf_ids($codSaldo) . ")", array($cx, $ini, $fimMes));
  if ($q && (int)$q[0]['q'] > 0) return array((float)$q[0]['v'], 'lançado');
  $ate = date('Y-m-d', strtotime("$ini -1 day"));
  $e = (float)tema_valor("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE ent_idCaixa = ? AND ent_data <= ? AND ent_idOperacao NOT IN (" . cf_ids(array(-1)) . ")", array($cx, $ate));
  $s = (float)tema_valor("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_idCaixa = ? AND sai_data <= ? AND sai_idOperacao NOT IN (" . cf_ids(array(-1)) . ")", array($cx, $ate));
  return array($e - $s, 'calculado');
}

// ---------------- montagem das seções (HTML) ----------------
$H = 'tema_h';
$multiCaixa = count($caixas) > 1;

// Entradas: agrupadas por código (ou por data). Dízimos aparecem somados por dia e congregação, sem nomes.
function cf_bloco_entradas($lista, $CF, $ehDizimo, $ehOferta, $mostrarNomes, $multiCaixa, $fmtD, $grupo = 'codigo') {
  // 1) transforma em linhas de exibição (agrega dízimos)
  $linhas = array(); $agg = array();
  foreach ($lista as $r) {
    $op = (int)$r['op']; $diz = $ehDizimo($op);
    if ($diz && !$mostrarNomes) {
      $k = $op . '|' . $r['d'] . '|' . $r['cg'] . '|' . $r['cx'];
      if (!isset($agg[$k])) { $agg[$k] = count($linhas); $linhas[] = array('d' => $r['d'], 'op' => $op, 'cg' => (int)$r['cg'], 'cx' => (int)$r['cx'], 'v' => 0.0, 'q' => 0, 'hist' => '', 'id' => '', 'agg' => true); }
      $i = $agg[$k]; $linhas[$i]['v'] += (float)$r['v']; $linhas[$i]['q']++;
      continue;
    }
    $hist = cf_txt($r['n']);
    if (!$mostrarNomes && $ehOferta($op) && (int)$r['m'] > 1) $hist = 'Oferta identificada (contribuinte preservado)';
    $linhas[] = array('d' => $r['d'], 'op' => $op, 'cg' => (int)$r['cg'], 'cx' => (int)$r['cx'], 'v' => (float)$r['v'], 'q' => 1, 'hist' => $hist !== '' ? $hist : '—', 'id' => (int)$r['id'], 'agg' => false);
  }
  foreach ($linhas as &$l) if ($l['agg']) $l['hist'] = 'Dízimos do dia — ' . $l['q'] . ' contribuiç' . ($l['q'] == 1 ? 'ão' : 'ões');
  unset($l);
  // 2) agrupa
  $grupos = array();
  foreach ($linhas as $l) {
    $g = $grupo === 'data' ? $fmtD($l['d']) : $l['op'] . ' — ' . ($CF['descE'][$l['op']] ?? '(código sem cadastro)');
    $ord = $grupo === 'data' ? $l['d'] : sprintf('%012d', $l['op']);
    if (!isset($grupos[$ord])) $grupos[$ord] = array('nome' => $g, 'l' => array(), 'v' => 0.0, 'q' => 0);
    $grupos[$ord]['l'][] = $l; $grupos[$ord]['v'] += $l['v']; $grupos[$ord]['q'] += $l['q'];
  }
  ksort($grupos);
  $total = array_sum(array_column($linhas, 'v')); $qtd = array_sum(array_column($linhas, 'q'));
  $nc = $multiCaixa ? 5 : 4;
  ob_start();
  if (!$linhas) { echo '<p class="vazio">Nenhuma entrada no período.</p>'; return array(ob_get_clean(), 0, 0, array()); }
  echo '<table class="det"><thead><tr><th style="width:74px">Data</th>' . ($grupo === 'data' ? '<th>Código</th>' : '') . '<th>Histórico (como lançado)</th><th>Congregação</th>' . ($multiCaixa ? '<th>Caixa</th>' : '') . '<th class="n" style="width:96px">Valor</th></tr></thead><tbody>';
  foreach ($grupos as $g) {
    echo '<tr class="gr"><td colspan="' . ($nc + ($grupo === 'data' ? 1 : 0)) . '">' . tema_h($g['nome']) . ' <small>(' . $g['q'] . ' lançamento' . ($g['q'] == 1 ? '' : 's') . ')</small></td></tr>';
    foreach ($g['l'] as $l) {
      echo '<tr><td>' . $fmtD($l['d']) . '</td>' . ($grupo === 'data' ? '<td>' . tema_h($l['op'] . ' — ' . ($CF['descE'][$l['op']] ?? '')) . '</td>' : '') . '<td>' . tema_h($l['hist']) . '</td><td>' . tema_h($CF['cong'][$l['cg']] ?? '—') . '</td>' . ($multiCaixa ? '<td>' . tema_h($CF['caixa'][$l['cx']] ?? '—') . '</td>' : '') . '<td class="n">' . cf_din($l['v']) . '</td></tr>';
    }
    echo '<tr class="sub"><td colspan="' . ($nc - 1 + ($grupo === 'data' ? 1 : 0)) . '">Subtotal — ' . tema_h($g['nome']) . '</td><td class="n">' . cf_din($g['v']) . '</td></tr>';
  }
  echo '</tbody><tfoot><tr><th colspan="' . ($nc - 1 + ($grupo === 'data' ? 1 : 0)) . '">TOTAL DAS ENTRADAS (' . $qtd . ' lançamentos)</th><th class="n">' . cf_din($total) . '</th></tr></tfoot></table>';
  // resumo por código e por congregação
  $porCod = array(); $porCong = array();
  foreach ($linhas as $l) {
    $k = $l['op']; if (!isset($porCod[$k])) $porCod[$k] = array(0, 0.0); $porCod[$k][0] += $l['q']; $porCod[$k][1] += $l['v'];
    $c = $l['cg']; if (!isset($porCong[$c])) $porCong[$c] = 0.0; $porCong[$c] += $l['v'];
  }
  ksort($porCod); arsort($porCong);
  echo '<div class="duas"><div><h3>Entradas por código</h3><table class="res"><thead><tr><th>Código</th><th class="n">Qtd.</th><th class="n">Valor</th><th class="n">%</th></tr></thead><tbody>';
  foreach ($porCod as $k => $x) echo '<tr><td>' . tema_h($k . ' — ' . ($CF['descE'][$k] ?? '(sem cadastro)')) . '</td><td class="n">' . $x[0] . '</td><td class="n">' . cf_din($x[1]) . '</td><td class="n">' . ($total > 0 ? number_format($x[1] / $total * 100, 1, ',', '.') . '%' : '') . '</td></tr>';
  echo '</tbody><tfoot><tr><th>Total</th><th class="n">' . $qtd . '</th><th class="n">' . cf_din($total) . '</th><th class="n">100%</th></tr></tfoot></table></div>';
  echo '<div><h3>Entradas por congregação</h3><table class="res"><thead><tr><th>Congregação</th><th class="n">Valor</th><th class="n">%</th></tr></thead><tbody>';
  foreach ($porCong as $k => $v) echo '<tr><td>' . tema_h(($CF['cong'][$k] ?? 'Sem congregação') . ($k === (int)$CF['sede'] ? ' (Sede)' : '')) . '</td><td class="n">' . cf_din($v) . '</td><td class="n">' . ($total > 0 ? number_format($v / $total * 100, 1, ',', '.') . '%' : '') . '</td></tr>';
  echo '</tbody><tfoot><tr><th>Total</th><th class="n">' . cf_din($total) . '</th><th class="n">100%</th></tr></tfoot></table></div></div>';
  return array(ob_get_clean(), $total, $qtd, $porCod);
}

// Saídas: tudo como foi lançado, agrupado por categoria (ou código / data)
function cf_bloco_saidas($lista, $CF, $codFP, $multiCaixa, $fmtD, $grupo = 'categoria') {
  $grupos = array(); $total = 0.0;
  foreach ($lista as $r) {
    $op = (int)$r['op']; $fp = in_array($op, $codFP, true);
    if ($grupo === 'codigo') { $g = $op . ' — ' . ($CF['descS'][$op] ?? '(código sem cadastro)'); $ord = sprintf('%012d', $op); }
    elseif ($grupo === 'data') { $g = $fmtD($r['d']); $ord = $r['d']; }
    else { $g = $fp ? 'Transferências ao Fundo Patrimonial' : ($CF['cat'][(int)$r['cat']] ?? 'Sem categoria'); $ord = ($fp ? 'zz' : 'a') . dem_norm($g); }
    if (!isset($grupos[$ord])) $grupos[$ord] = array('nome' => $g, 'l' => array(), 'v' => 0.0);
    $grupos[$ord]['l'][] = $r; $grupos[$ord]['v'] += (float)$r['v']; $total += (float)$r['v'];
  }
  ksort($grupos);
  ob_start();
  if (!$lista) { echo '<p class="vazio">Nenhuma saída no período.</p>'; return array(ob_get_clean(), 0, 0, array()); }
  $cols = 5 + ($multiCaixa ? 1 : 0);
  echo '<table class="det"><thead><tr><th style="width:52px">Nº</th><th style="width:74px">Data</th><th>Código</th><th>Histórico (como lançado)</th><th>Congregação</th>' . ($multiCaixa ? '<th>Caixa</th>' : '') . '<th class="n" style="width:96px">Valor</th></tr></thead><tbody>';
  foreach ($grupos as $g) {
    echo '<tr class="gr"><td colspan="' . ($cols + 1) . '">' . tema_h($g['nome']) . ' <small>(' . count($g['l']) . ' lançamento' . (count($g['l']) == 1 ? '' : 's') . ')</small></td></tr>';
    foreach ($g['l'] as $r) {
      $op = (int)$r['op'];
      echo '<tr><td>' . str_pad((string)$r['id'], 5, '0', STR_PAD_LEFT) . '</td><td>' . $fmtD($r['d']) . '</td><td>' . tema_h($op . ' — ' . ($CF['descS'][$op] ?? '(sem cadastro)')) . '</td><td>' . tema_h(cf_txt($r['n']) !== '' ? cf_txt($r['n']) : '—') . '</td><td>' . tema_h($CF['cong'][(int)$r['cg']] ?? '—') . '</td>' . ($multiCaixa ? '<td>' . tema_h($CF['caixa'][(int)$r['cx']] ?? '—') . '</td>' : '') . '<td class="n">' . cf_din($r['v']) . '</td></tr>';
    }
    echo '<tr class="sub"><td colspan="' . $cols . '">Subtotal — ' . tema_h($g['nome']) . '</td><td class="n">' . cf_din($g['v']) . '</td></tr>';
  }
  echo '</tbody><tfoot><tr><th colspan="' . $cols . '">TOTAL DAS SAÍDAS (' . count($lista) . ' lançamentos)</th><th class="n">' . cf_din($total) . '</th></tr></tfoot></table>';
  // resumo por categoria
  $porCat = array();
  foreach ($lista as $r) { $fp = in_array((int)$r['op'], $codFP, true); $k = $fp ? 'Transferências ao Fundo Patrimonial' : ($CF['cat'][(int)$r['cat']] ?? 'Sem categoria'); if (!isset($porCat[$k])) $porCat[$k] = array(0, 0.0); $porCat[$k][0]++; $porCat[$k][1] += (float)$r['v']; }
  uasort($porCat, function ($a, $b) { return $b[1] <=> $a[1]; });
  echo '<h3>Saídas por categoria</h3><table class="res"><thead><tr><th>Categoria</th><th class="n">Qtd.</th><th class="n">Valor</th><th class="n">%</th></tr></thead><tbody>';
  foreach ($porCat as $k => $x) echo '<tr><td>' . tema_h($k) . '</td><td class="n">' . $x[0] . '</td><td class="n">' . cf_din($x[1]) . '</td><td class="n">' . ($total > 0 ? number_format($x[1] / $total * 100, 1, ',', '.') . '%' : '') . '</td></tr>';
  echo '</tbody><tfoot><tr><th>Total</th><th class="n">' . count($lista) . '</th><th class="n">' . cf_din($total) . '</th><th class="n">100%</th></tr></tfoot></table>';
  return array(ob_get_clean(), $total, count($lista), $porCat);
}

// ---------------- dados de cada relatório ----------------
$titulo = ''; $sub = ''; $paginas = array(); $capa = null; $refTxt = '';
$grupoE = in_array($_GET['egrupo'] ?? '', array('codigo', 'data'), true) ? $_GET['egrupo'] : 'codigo';
$grupoS = in_array($_GET['sgrupo'] ?? '', array('categoria', 'codigo', 'data'), true) ? $_GET['sgrupo'] : 'categoria';
$csv = ($_GET['saida'] ?? '') === 'csv';
$cong = $E['cong'] ?: (int)$F['cong'];

if ($tipo === 'entradas' || $tipo === 'saidas') {
  $ini = $F['ini']; $fim = $F['fim'];
  $ignEx = !empty($F['semSaldoAnterior']) ? $ignE : array();
  $ignSx = !empty($F['semSaldoAnterior']) ? $ignS : array();
  $refTxt = $fmtD($ini) . ' a ' . $fmtD($fim);
  $sub = $refTxt . ' · ' . ($multiCaixa ? 'Caixas da igreja' : ($CF['caixa'][$caixas[0] ?? 0] ?? $nomeCaixa)) . ' · ' . $nomeCong;
  if ($tipo === 'entradas') {
    $L = cf_entradas($ini, $fim, $caixas, $cong, $ignEx);
    if ($csv) {
      $rows = array(); foreach ($L as $r) { $op = (int)$r['op']; $hist = ($ehDizimo($op) && !$mostrarNomes) ? 'Dízimo' : (((!$mostrarNomes && $ehOferta($op) && (int)$r['m'] > 1)) ? 'Oferta identificada' : cf_txt($r['n']));
        $rows[] = array($r['id'], $fmtD($r['d']), $op, $CF['descE'][$op] ?? '', $hist, $CF['cong'][(int)$r['cg']] ?? '', $CF['caixa'][(int)$r['cx']] ?? '', number_format((float)$r['v'], 2, ',', '')); }
      $cab = array('Nº', 'Data', 'Código', 'Descrição do código', 'Histórico', 'Congregação', 'Caixa', 'Valor');
    } else {
      list($html, $tot, $q) = cf_bloco_entradas($L, $CF, $ehDizimo, $ehOferta, $mostrarNomes, $multiCaixa, $fmtD, $grupoE);
      $titulo = 'Relatório de Entradas';
      $paginas[] = array('Entradas detalhadas', '<div class="kpis"><div><small>Total de entradas</small><b class="pos">' . cf_din($tot) . '</b></div><div><small>Lançamentos</small><b>' . $q . '</b></div></div>' . $html);
    }
  } else {
    $L = cf_saidas($ini, $fim, $caixas, $cong, $ignSx);
    if ($csv) {
      $rows = array(); foreach ($L as $r) { $op = (int)$r['op']; $rows[] = array($r['id'], $fmtD($r['d']), $op, $CF['descS'][$op] ?? '', in_array($op, $codFP, true) ? 'Fundo Patrimonial' : ($CF['cat'][(int)$r['cat']] ?? ''), cf_txt($r['n']), $CF['cong'][(int)$r['cg']] ?? '', $CF['caixa'][(int)$r['cx']] ?? '', number_format((float)$r['v'], 2, ',', '')); }
      $cab = array('Nº', 'Data', 'Código', 'Descrição do código', 'Categoria', 'Histórico (como lançado)', 'Congregação', 'Caixa', 'Valor');
    } else {
      list($html, $tot, $q) = cf_bloco_saidas($L, $CF, $codFP, $multiCaixa, $fmtD, $grupoS);
      $titulo = 'Relatório de Saídas';
      $paginas[] = array('Saídas detalhadas', '<div class="kpis"><div><small>Total de saídas</small><b class="neg">' . cf_din($tot) . '</b></div><div><small>Lançamentos</small><b>' . $q . '</b></div></div>' . $html);
    }
  }
}

if ($tipo === 'conselho') {
  // mês de referência (AAAA-MM)
  $ref = preg_match('/^(\d{4})-(\d{2})$/', (string)($_GET['ref'] ?? ''), $mm) ? array((int)$mm[1], (int)$mm[2]) : array((int)date('Y', strtotime('first day of last month')), (int)date('n', strtotime('first day of last month')));
  list($ano, $mes) = $ref; $mes = max(1, min(12, $mes));
  $ini = sprintf('%04d-%02d-01', $ano, $mes); $fim = date('Y-m-t', strtotime($ini));
  $mesNome = ucfirst(tema_mes_nome($mes)); $refTxt = $mesNome . ' de ' . $ano;
  $titulo = 'Prestação de Contas — ' . $refTxt;
  $LE = cf_entradas($ini, $fim, $caixas, 0, $ignE);
  $LS = cf_saidas($ini, $fim, $caixas, 0, $ignS);

  // saldos por caixa
  $manual = dem_cfg('saldo_ini_' . $ano, '') !== '' && dem_cfg('saldo_modo', 'auto') !== 'lancado';
  $porCx = array(); $tSA = 0.0;
  foreach ($caixas as $cx) {
    $e = 0.0; $s = 0.0; $fp = 0.0;
    foreach ($LE as $r) if ((int)$r['cx'] === $cx) $e += (float)$r['v'];
    foreach ($LS as $r) if ((int)$r['cx'] === $cx) { if (in_array((int)$r['op'], $codFP, true)) $fp += (float)$r['v']; else $s += (float)$r['v']; }
    list($sa, $como) = cf_saldo_caixa($cx, $ini, $ignE, $ignS);
    $lanc299 = (float)tema_valor("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_idCaixa = ? AND sai_data BETWEEN ? AND ? AND sai_idOperacao = 299", array($cx, $ini, $fim));
    $tem299 = (int)tema_valor("SELECT COUNT(*) FROM tb_saida WHERE sai_idCaixa = ? AND sai_data BETWEEN ? AND ? AND sai_idOperacao = 299", array($cx, $ini, $fim)) > 0;
    $porCx[$cx] = array('sa' => $sa, 'como' => $como, 'e' => $e, 's' => $s, 'fp' => $fp, 'f' => $sa + $e - $s - $fp, 'l299' => $lanc299, 't299' => $tem299);
    $tSA += $sa;
  }
  $notaSaldo = '';
  if ($manual) { list($tSA, $notaSaldo) = dem_saldo_inicial($ano, $mes, $caixas, $mapE, $mapS); }
  $tE = array_sum(array_column($porCx, 'e')); $tS = array_sum(array_column($porCx, 's')); $tFP = array_sum(array_column($porCx, 'fp'));
  $tF = $tSA + $tE - $tS - $tFP;

  // fundo patrimonial
  $fundo = array('tem' => false);
  $aportesMes = array_values(array_filter($LS, function ($r) use ($codFP) { return in_array((int)$r['op'], $codFP, true); }));
  if ($cxFP) {
    list($fsa, $fcomo) = cf_saldo_caixa($cxFP, $ini, $ignE, $ignS);
    $fE = cf_entradas($ini, $fim, array($cxFP), 0, $ignE); $fS = cf_saidas($ini, $fim, array($cxFP), 0, $ignS);
    $fe = array_sum(array_map('floatval', array_column($fE, 'v'))); $fs = array_sum(array_map('floatval', array_column($fS, 'v')));
    $fundo = array('tem' => true, 'modo' => 'caixa', 'nome' => $CF['caixa'][$cxFP], 'sa' => $fsa, 'e' => $fe, 's' => $fs, 'f' => $fsa + $fe - $fs, 'E' => $fE, 'S' => $fS);
  } else {
    $acum = (float)tema_valor("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_data <= ? AND sai_idOperacao IN (" . cf_ids($codFP) . ") AND sai_idCaixa IN (" . cf_ids($caixas) . ")", array($fim));
    $noAno = (float)tema_valor("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_data BETWEEN ? AND ? AND sai_idOperacao IN (" . cf_ids($codFP) . ") AND sai_idCaixa IN (" . cf_ids($caixas) . ")", array("$ano-01-01", $fim));
    $fundo = array('tem' => $acum > 0 || $tFP > 0, 'modo' => 'transf', 'sa' => $acum - $tFP, 'e' => $tFP, 's' => 0, 'f' => $acum, 'ano' => $noAno);
  }

  // ---- seção 1: resumo e saldos
  ob_start(); ?>
  <div class="kpis">
    <div><small>Saldo anterior</small><b><?= cf_din($tSA) ?></b></div>
    <div><small>(+) Entradas do mês</small><b class="pos"><?= cf_din($tE) ?></b></div>
    <div><small>(−) Saídas do mês</small><b class="neg"><?= cf_din($tS) ?></b></div>
    <?php if ($tFP > 0) { ?><div><small>(−) Ao fundo patrimonial</small><b class="neg"><?= cf_din($tFP) ?></b></div><?php } ?>
    <div class="dest"><small>(=) Saldo para o mês seguinte</small><b class="<?= $tF < 0 ? 'neg' : 'azul' ?>"><?= cf_din($tF) ?></b></div>
  </div>
  <h3>Demonstrativo do mês</h3>
  <table class="res dem"><tbody>
    <tr><td>Saldo anterior (em 01/<?= sprintf('%02d/%04d', $mes, $ano) ?>)</td><td class="n"><?= cf_din($tSA) ?></td></tr>
    <tr><td>(+) Total das entradas do mês</td><td class="n pos"><?= cf_din($tE) ?></td></tr>
    <tr class="sub"><td>(=) Total disponível</td><td class="n"><?= cf_din($tSA + $tE) ?></td></tr>
    <tr><td>(−) Total das saídas do mês</td><td class="n neg"><?= cf_din($tS) ?></td></tr>
    <?php if ($tFP > 0) { ?><tr><td>(−) Transferências ao Fundo Patrimonial</td><td class="n neg"><?= cf_din($tFP) ?></td></tr><?php } ?>
  </tbody><tfoot><tr><th>(=) SALDO EM <?= date('d/m/Y', strtotime($fim)) ?> — PARA O MÊS SEGUINTE</th><th class="n"><?= cf_din($tF) ?></th></tr></tfoot></table>
  <?php if ($notaSaldo) echo '<p class="nota">Saldo anterior: ' . tema_h($notaSaldo) . '.</p>'; ?>
  <h3>Saldos por caixa</h3>
  <table class="res"><thead><tr><th>Caixa</th><th class="n">Saldo anterior</th><th class="n">Entradas</th><th class="n">Saídas</th><?= $tFP > 0 ? '<th class="n">Fundo patr.</th>' : '' ?><th class="n">Saldo final</th></tr></thead><tbody>
  <?php foreach ($porCx as $cx => $x) echo '<tr><td>' . tema_h($CF['caixa'][$cx] ?? ('Caixa ' . $cx)) . '</td><td class="n">' . ($manual ? '—' : cf_din($x['sa'])) . '</td><td class="n">' . cf_din($x['e']) . '</td><td class="n">' . cf_din($x['s']) . '</td>' . ($tFP > 0 ? '<td class="n">' . cf_din($x['fp']) . '</td>' : '') . '<td class="n"><b>' . ($manual ? '—' : cf_din($x['f'])) . '</b></td></tr>'; ?>
  </tbody><tfoot><tr><th>Total</th><th class="n"><?= cf_din($tSA) ?></th><th class="n"><?= cf_din($tE) ?></th><th class="n"><?= cf_din($tS) ?></th><?= $tFP > 0 ? '<th class="n">' . cf_din($tFP) . '</th>' : '' ?><th class="n"><?= cf_din($tF) ?></th></tr></tfoot></table>
  <?php
  // conferência com o "saldo para o mês seguinte" lançado pela tesouraria (código 299)
  $conf = array(); if (!$manual) foreach ($porCx as $cx => $x) if ($x['t299']) $conf[] = array($CF['caixa'][$cx] ?? $cx, $x['f'], $x['l299']);
  if ($conf) {
    echo '<h3>Conferência do saldo</h3><table class="res"><thead><tr><th>Caixa</th><th class="n">Saldo apurado</th><th class="n">Saldo lançado p/ mês seguinte</th><th>Situação</th></tr></thead><tbody>';
    foreach ($conf as $c) { $dif = round($c[1] - $c[2], 2); echo '<tr><td>' . tema_h($c[0]) . '</td><td class="n">' . cf_din($c[1]) . '</td><td class="n">' . cf_din($c[2]) . '</td><td>' . (abs($dif) < 0.01 ? '<span class="ok">✔ Confere</span>' : '<span class="neg">Diferença de ' . cf_din($dif) . '</span>') . '</td></tr>'; }
    echo '</tbody></table>';
  }
  $nSaldoCalc = 0; foreach ($porCx as $x) if ($x['como'] === 'calculado') $nSaldoCalc++;
  if (!$manual && $nSaldoCalc) echo '<p class="nota">Quando a tesouraria não lança o "saldo anterior" no mês, o sistema calcula o saldo inicial do caixa por todo o movimento registrado até o fim do mês anterior.</p>';
  // resumo de entradas e saídas lado a lado
  $rE = array(); foreach ($LE as $r) { $k = (int)$r['op']; $rE[$k] = ($rE[$k] ?? 0) + (float)$r['v']; } ksort($rE);
  $rS = array(); foreach ($LS as $r) { $k = in_array((int)$r['op'], $codFP, true) ? 'Transferências ao Fundo Patrimonial' : ($CF['cat'][(int)$r['cat']] ?? 'Sem categoria'); $rS[$k] = ($rS[$k] ?? 0) + (float)$r['v']; } arsort($rS);
  echo '<div class="duas"><div><h3>Resumo das entradas</h3><table class="res"><tbody>';
  foreach ($rE as $k => $v) echo '<tr><td>' . tema_h($k . ' — ' . ($CF['descE'][$k] ?? '(sem cadastro)')) . '</td><td class="n">' . cf_din($v) . '</td></tr>';
  echo '</tbody><tfoot><tr><th>Total</th><th class="n">' . cf_din($tE) . '</th></tr></tfoot></table></div><div><h3>Resumo das saídas</h3><table class="res"><tbody>';
  foreach ($rS as $k => $v) echo '<tr><td>' . tema_h($k) . '</td><td class="n">' . cf_din($v) . '</td></tr>';
  echo '</tbody><tfoot><tr><th>Total</th><th class="n">' . cf_din($tS + $tFP) . '</th></tr></tfoot></table></div></div>';
  // sede x congregações
  $sede = (int)$CF['sede']; $eS = 0; $eC = 0; $sS = 0; $sC = 0;
  foreach ($LE as $r) { if ((int)$r['cg'] === $sede) $eS += $r['v']; else $eC += $r['v']; }
  foreach ($LS as $r) { if ((int)$r['cg'] === $sede) $sS += $r['v']; else $sC += $r['v']; }
  echo '<h3>Sede e congregações</h3><table class="res"><thead><tr><th></th><th class="n">Entradas</th><th class="n">Saídas</th><th class="n">Resultado</th></tr></thead><tbody>';
  echo '<tr><td>Sede (' . tema_h($CF['cong'][$sede] ?? '') . ')</td><td class="n">' . cf_din($eS) . '</td><td class="n">' . cf_din($sS) . '</td><td class="n">' . cf_din($eS - $sS) . '</td></tr>';
  echo '<tr><td>Congregações</td><td class="n">' . cf_din($eC) . '</td><td class="n">' . cf_din($sC) . '</td><td class="n">' . cf_din($eC - $sC) . '</td></tr>';
  echo '</tbody></table>';
  $paginas[] = array('1. Resumo financeiro e saldos', ob_get_clean());

  // ---- seções 2 e 3
  list($hE, , $qE) = cf_bloco_entradas($LE, $CF, $ehDizimo, $ehOferta, $mostrarNomes, $multiCaixa, $fmtD, $grupoE);
  $paginas[] = array('2. Entradas detalhadas', ($mostrarNomes ? '' : '<p class="nota">Por respeito aos contribuintes, os dízimos aparecem somados por dia e congregação, sem os nomes. O detalhamento individual fica com a tesouraria e a administração.</p>') . $hE);
  list($hS, , $qS) = cf_bloco_saidas($LS, $CF, $codFP, $multiCaixa, $fmtD, $grupoS);
  $paginas[] = array('3. Saídas detalhadas', '<p class="nota">Todas as saídas do mês, com o histórico exatamente como foi lançado pela tesouraria.</p>' . $hS);

  // ---- seção 4: fundo patrimonial
  ob_start();
  if (!$fundo['tem']) {
    echo '<p class="vazio">Não há movimento do Fundo Patrimonial registrado até ' . date('d/m/Y', strtotime($fim)) . '.</p>';
  } else {
    echo '<div class="kpis"><div><small>Saldo anterior do fundo</small><b>' . cf_din($fundo['sa']) . '</b></div><div><small>(+) Aportes no mês</small><b class="pos">' . cf_din($fundo['e']) . '</b></div>' . ($fundo['modo'] === 'caixa' ? '<div><small>(−) Retiradas no mês</small><b class="neg">' . cf_din($fundo['s']) . '</b></div>' : '') . '<div class="dest"><small>(=) Saldo do fundo em ' . date('d/m/Y', strtotime($fim)) . '</small><b class="azul">' . cf_din($fundo['f']) . '</b></div></div>';
    if ($fundo['modo'] === 'transf') echo '<p class="nota">Saldo do fundo = soma de todas as transferências ao Fundo Patrimonial registradas nos caixas da igreja até o fim do mês. Aportes no ano de ' . $ano . ': <b>' . cf_din($fundo['ano']) . '</b>.</p>';
    if ($aportesMes) {
      echo '<h3>Transferências feitas pelos caixas da igreja no mês</h3>';
      list($h) = cf_bloco_saidas($aportesMes, $CF, $codFP, $multiCaixa, $fmtD, 'data'); echo preg_replace('#<h3>Saídas por categoria</h3>.*$#s', '', $h);
    }
    if ($fundo['modo'] === 'caixa') {
      echo '<h3>Movimento do caixa "' . tema_h($fundo['nome']) . '"</h3>';
      if ($fundo['E']) { list($h) = cf_bloco_entradas($fundo['E'], $CF, $ehDizimo, $ehOferta, $mostrarNomes, false, $fmtD, 'data'); echo preg_replace('#<div class="duas">.*$#s', '', $h); }
      if ($fundo['S']) { list($h) = cf_bloco_saidas($fundo['S'], $CF, $codFP, false, $fmtD, 'data'); echo preg_replace('#<h3>Saídas por categoria</h3>.*$#s', '', $h); }
      if (!$fundo['E'] && !$fundo['S']) echo '<p class="vazio">Sem movimento no caixa do fundo neste mês.</p>';
    }
  }
  $paginas[] = array('4. Fundo Patrimonial', ob_get_clean());

  // ---- seção 5: parecer e assinaturas
  $tes = defined('NOME_RESPONSAVEL') ? NOME_RESPONSAVEL : ''; $tesCargo = defined('CARGO_RESPONSAVEL') ? CARGO_RESPONSAVEL : 'Tesoureiro';
  $pres = defined('PASTOR_PRESIDENTE') ? PASTOR_PRESIDENTE : '';
  ob_start(); ?>
  <h3>Declaração da tesouraria</h3>
  <p class="decl">Declaro que os valores apresentados nesta prestação de contas, referentes ao mês de <b><?= tema_h($refTxt) ?></b>, conferem com os lançamentos registrados no sistema da tesouraria e com os comprovantes arquivados, que ficam à disposição do Conselho Fiscal para conferência.</p>
  <h3>Parecer do Conselho Fiscal</h3>
  <p class="decl">Nós, membros do Conselho Fiscal da @@IGREJA_NOME@@, reunidos em ____/____/________, examinamos os lançamentos, documentos e comprovantes referentes ao mês de <b><?= tema_h($refTxt) ?></b>, que apresentam entradas de <b><?= cf_din($tE) ?></b>, saídas de <b><?= cf_din($tS + $tFP) ?></b> e saldo final de <b><?= cf_din($tF) ?></b>, e somos de parecer:</p>
  <div class="opcoes"><span>(&nbsp;&nbsp;&nbsp;) Favorável à aprovação</span><span>(&nbsp;&nbsp;&nbsp;) Favorável, com ressalvas</span><span>(&nbsp;&nbsp;&nbsp;) Contrário à aprovação</span></div>
  <p style="margin:14px 0 4px"><b>Observações / ressalvas:</b></p>
  <div class="linhas"><div></div><div></div><div></div><div></div></div>
  <div class="assin">
    <div class="ttl">Conselho Fiscal</div>
    <div class="grade3"><div><span></span>1º Conselheiro Fiscal</div><div><span></span>2º Conselheiro Fiscal</div><div><span></span>3º Conselheiro Fiscal</div></div>
    <div class="ttl">Tesouraria e Diretoria</div>
    <div class="grade3"><div><span></span><b><?= tema_h($tes) ?></b><br><?= tema_h($tesCargo) ?></div><div><span></span><b><?= tema_h($pres) ?></b><br>Pastor Presidente</div><div><span></span>Secretário(a)</div></div>
  </div>
  <p class="local">@@CIDADE_UF@@, ______ de ______________________ de ________.</p>
  <?php $paginas[] = array('5. Parecer e assinaturas', ob_get_clean());

  $capa = array('ref' => $refTxt, 'sa' => $tSA, 'e' => $tE, 's' => $tS, 'fp' => $tFP, 'f' => $tF, 'fundo' => $fundo['tem'] ? $fundo['f'] : null, 'qE' => $qE, 'qS' => $qS);

  if ($csv) {
    $rows = array(); $cab = array('Tipo', 'Nº', 'Data', 'Código', 'Descrição do código', 'Categoria', 'Histórico', 'Congregação', 'Caixa', 'Valor');
    foreach ($LE as $r) { $op = (int)$r['op']; $rows[] = array('Entrada', $r['id'], $fmtD($r['d']), $op, $CF['descE'][$op] ?? '', '', ($ehDizimo($op) && !$mostrarNomes) ? 'Dízimo' : cf_txt($r['n']), $CF['cong'][(int)$r['cg']] ?? '', $CF['caixa'][(int)$r['cx']] ?? '', number_format((float)$r['v'], 2, ',', '')); }
    foreach ($LS as $r) { $op = (int)$r['op']; $rows[] = array('Saída', $r['id'], $fmtD($r['d']), $op, $CF['descS'][$op] ?? '', in_array($op, $codFP, true) ? 'Fundo Patrimonial' : ($CF['cat'][(int)$r['cat']] ?? ''), cf_txt($r['n']), $CF['cong'][(int)$r['cg']] ?? '', $CF['caixa'][(int)$r['cx']] ?? '', number_format((float)$r['v'], 2, ',', '')); }
  }
}

// ---------------- saída CSV ----------------
if ($csv) {
  $nomeArq = array('entradas' => 'entradas', 'saidas' => 'saidas', 'conselho' => 'prestacao-de-contas')[$tipo] . '-' . preg_replace('/[^0-9a-z]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $refTxt)) . '.csv';
  header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $nomeArq . '"');
  $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, $cab, ';'); foreach ($rows as $r) fputcsv($o, $r, ';'); exit;
}

// ---------------- saída HTML (tela / imprimir / PDF) ----------------
$logo = '../_tema/img/logo-oficial.png';
$logoCeadep = '../_tema/img/logo-ceadep.png';
$rodape = '@@SIGLA@@ · ' . ($tipo === 'conselho' ? $refTxt : $titulo . ' · ' . $refTxt);
?><!DOCTYPE html><html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= tema_h($titulo) ?> · @@SIGLA@@</title>
<style>
:root{--azul:#1e3a8a;--azul2:#2563eb;--borda:#cfd6e2;--suave:#f1f5f9;--txt:#0f172a;--txt2:#475569;--pos:#047857;--neg:#b91c1c}
*{box-sizing:border-box}
body{font-family:Arial,Helvetica,sans-serif;color:var(--txt);margin:0;background:#e5e7eb;font-size:11.5px}
.bar{position:sticky;top:0;z-index:5;display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:12px 16px;background:#0f172a}
.bar button,.bar a{padding:10px 16px;font-size:14px;border:0;border-radius:8px;background:#2563eb;color:#fff;cursor:pointer;font-weight:bold;text-decoration:none}
.bar a{background:#e2e8f0;color:#0f172a}.bar span{color:#cbd5e1;font-size:12.5px}
.folha{background:#fff;width:210mm;max-width:100%;min-height:297mm;margin:16px auto;padding:14mm 12mm 16mm;box-shadow:0 2px 14px rgba(0,0,0,.15)}
.cab{display:flex;align-items:center;gap:12px;border-bottom:3px solid var(--azul);padding-bottom:8px;margin-bottom:12px}
.cab img{height:52px}.cab .t{flex:1}.cab b{font-size:13px;display:block}.cab small{color:var(--txt2);display:block;font-size:10.5px}
.cab .r{text-align:right;color:var(--txt2);font-size:10.5px}
h2{font-size:16px;margin:0 0 10px;color:var(--azul);text-transform:uppercase;letter-spacing:.03em}
h3{font-size:12.5px;margin:16px 0 6px;color:var(--azul)}
table{width:100%;border-collapse:collapse;margin-bottom:6px}
th,td{border:1px solid var(--borda);padding:4px 6px;text-align:left;vertical-align:top}
thead th{background:#e2e8f0;font-size:10.5px;text-transform:uppercase;letter-spacing:.02em}
td.n,th.n{text-align:right;white-space:nowrap}
tr.gr td{background:#dbeafe;font-weight:bold;color:var(--azul)}tr.gr small{font-weight:normal;color:var(--txt2)}
tr.sub td{background:var(--suave);font-weight:bold}
tfoot th{background:#c7d2fe;font-size:11.5px}
table.det td{font-size:11px}
.dem td{font-size:12px;padding:6px 8px}.dem tfoot th{font-size:12.5px;padding:7px 8px}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px;margin:4px 0 10px}
.kpis div{border:1px solid var(--borda);border-radius:8px;padding:7px 9px}.kpis small{display:block;color:var(--txt2);font-size:9.5px;font-weight:bold;text-transform:uppercase}
.kpis b{display:block;font-size:14.5px;margin-top:3px}.kpis .dest{background:#eff6ff;border-color:#93c5fd}
.pos{color:var(--pos)}.neg{color:var(--neg)}.azul{color:var(--azul)}.ok{color:var(--pos);font-weight:bold}
.duas{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.nota{color:var(--txt2);font-size:10.5px;margin:4px 0 8px;font-style:italic}.vazio{color:var(--txt2);padding:10px 0}
.decl{font-size:12.5px;line-height:1.65;text-align:justify;margin:4px 0}
.opcoes{display:flex;gap:26px;flex-wrap:wrap;font-size:12.5px;margin-top:8px}
.linhas div{border-bottom:1px solid #94a3b8;height:24px}
.assin .ttl{margin:26px 0 0;font-weight:bold;color:var(--azul);text-transform:uppercase;font-size:11px;letter-spacing:.05em;border-bottom:1px solid var(--borda);padding-bottom:3px}
.grade3{display:grid;grid-template-columns:repeat(3,1fr);gap:22px;text-align:center;font-size:11px}
.grade3 div{padding-top:46px}.grade3 span{display:block;border-top:1px solid #111;margin-bottom:4px}
.local{text-align:right;margin-top:26px;font-size:12px}
/* capa */
.capa{display:flex;flex-direction:column;align-items:center;text-align:center;justify-content:space-between}
.capa .logo{width:62mm;margin-top:6mm}
.capa .igreja{font-size:14px;font-weight:bold;margin-top:8px;letter-spacing:.02em}
.capa .dados{color:var(--txt2);font-size:11px;margin-top:3px}
.capa .tit{margin-top:14mm}.capa .tit .a{font-size:13px;letter-spacing:.25em;color:var(--txt2);text-transform:uppercase}
.capa .tit .b{font-size:30px;font-weight:bold;color:var(--azul);margin:6px 0 2px;letter-spacing:.02em}
.capa .tit .c{font-size:13.5px;color:var(--txt2)}
.capa .mes{margin:9mm 0 0;padding:10px 34px;border:2px solid var(--azul);border-radius:12px;font-size:24px;font-weight:bold;color:var(--azul);text-transform:uppercase;letter-spacing:.05em}
.capa .sumario{width:100%;max-width:140mm;margin-top:16mm;text-align:left;border-top:2px solid var(--azul);padding-top:8px}
.capa .sumario .st{font-size:11px;font-weight:bold;letter-spacing:.18em;text-transform:uppercase;color:var(--azul);margin-bottom:6px;text-align:center}
.capa .sumario ol{margin:0;padding:0;list-style:none;counter-reset:s}
.capa .sumario li{counter-increment:s;display:flex;gap:12px;align-items:baseline;padding:7px 0;border-bottom:1px dotted #cbd5e1;font-size:13px}
.capa .sumario li::before{content:counter(s);flex:0 0 26px;height:26px;border-radius:50%;background:#eff6ff;color:var(--azul);font-weight:bold;display:flex;align-items:center;justify-content:center;font-size:12.5px}
.capa .sumario li b{flex:0 0 54mm;color:var(--txt)}.capa .sumario li span{color:var(--txt2);font-size:11.5px}
.capa .apres{margin-top:12mm;font-size:12px;color:var(--txt2);font-style:italic}
.capa .pe{display:flex;align-items:center;justify-content:center;gap:10px;margin-top:8mm;color:var(--txt2);font-size:11px}.capa .pe img{height:34px}
@page{size:A4;margin:12mm 11mm 15mm;@bottom-left{content:"<?= tema_h($rodape) ?>";font-size:8.5pt;color:#64748b}@bottom-right{content:"Página " counter(page) " de " counter(pages);font-size:8.5pt;color:#64748b}<?php if ($tipo === 'conselho') { ?>@bottom-center{content:"Rubricas:  ________   ________   ________";font-size:8.5pt;color:#64748b}<?php } ?>}
@page capa{@bottom-left{content:none}@bottom-center{content:none}@bottom-right{content:none}}
@media print{body{background:#fff}.bar{display:none}.folha{box-shadow:none;margin:0;padding:0;width:auto;min-height:0;break-after:page}.folha:last-child{break-after:auto}.capa{page:capa;min-height:268mm}thead{display:table-header-group}tr{break-inside:avoid}h2,h3{break-after:avoid}.duas{display:block}}
@media (max-width:760px){.folha{padding:14px}.duas,.grade3{grid-template-columns:1fr}.capa .sumario li{flex-wrap:wrap}.capa .sumario li b{flex:1 1 auto}}
</style></head><body>
<div class="bar"><button onclick="window.print()">Imprimir / salvar em PDF</button><a href="?<?= tema_h(http_build_query(array_merge($_GET, array('saida' => 'csv')))) ?>">Baixar planilha (CSV)</a><span>Dica: na impressão, marque "Gráficos de plano de fundo" para sair com as cores.</span></div>
<?php if ($capa) { ?>
<div class="folha capa">
  <div style="display:flex;flex-direction:column;align-items:center">
    <img class="logo" src="<?= $logo ?>" alt="@@SIGLA@@" onerror="this.src='../img/commom/logo-relatorio.png'">
    <div class="igreja">@@IGREJA_NOME_MAI@@</div>
    <div class="dados">CNPJ @@CNPJ@@ · @@ENDERECO@@ · @@CIDADE_UF@@ · CEP @@CEP@@</div>
    <div class="tit"><div class="a">Tesouraria</div><div class="b">PRESTAÇÃO DE CONTAS</div><div class="c">Relatório financeiro mensal apresentado ao Conselho Fiscal</div></div>
    <div class="mes"><?= tema_h($capa['ref']) ?></div>
    <div class="sumario">
      <div class="st">Conteúdo deste relatório</div>
      <ol>
        <li><b>Resumo financeiro e saldos</b><span>Saldo anterior, entradas, saídas e saldo final, por caixa</span></li>
        <li><b>Entradas detalhadas</b><span>Todos os lançamentos de entrada do mês, por código</span></li>
        <li><b>Saídas detalhadas</b><span>Todas as saídas, como foram lançadas, por categoria</span></li>
        <li><b>Fundo Patrimonial</b><span>Aportes, retiradas e saldo do fundo</span></li>
        <li><b>Parecer e assinaturas</b><span>Declaração da tesouraria, parecer do Conselho Fiscal e assinaturas</span></li>
      </ol>
    </div>
    <div class="apres">Apresentado ao Conselho Fiscal para exame e aprovação</div>
  </div>
  <div class="pe"><img src="<?= $logoCeadep ?>" alt="" onerror="this.remove()"><div>Filiada à CEADEP — Convenção Estadual das Assembleias de Deus do Piauí<br>@@CIDADE_UF@@ · Emitido em <?= date('d/m/Y \à\s H:i') ?></div></div>
</div>
<?php } ?>
<?php foreach ($paginas as $p) { ?>
<div class="folha">
  <div class="cab"><img src="<?= $logo ?>" alt="" onerror="this.src='../img/commom/logo-relatorio.png'"><div class="t"><b>@@IGREJA_NOME@@</b><small><?= tema_h($tipo === 'conselho' ? 'Prestação de contas ao Conselho Fiscal' : $titulo) ?> · <?= tema_h($tipo === 'conselho' ? $refTxt : $sub) ?></small></div>
    <div class="r">Emitido em <?= date('d/m/Y H:i') ?><br>por <?= tema_h($_SESSION['nomeUsuario'] ?? '') ?></div></div>
  <h2><?= tema_h($p[0]) ?></h2>
  <?= $p[1] ?>
  <?php if ($tipo !== 'conselho') { ?>
  <div class="grade3" style="grid-template-columns:1fr 1fr;margin-top:30px"><div><span></span><b><?= tema_h(defined('NOME_RESPONSAVEL') ? NOME_RESPONSAVEL : '') ?></b><br><?= tema_h(defined('CARGO_RESPONSAVEL') ? CARGO_RESPONSAVEL : 'Tesoureiro') ?></div><div><span></span><b><?= tema_h(defined('PASTOR_PRESIDENTE') ? PASTOR_PRESIDENTE : '') ?></b><br>Pastor Presidente</div></div>
  <?php } ?>
</div>
<?php } ?>
</body></html>
