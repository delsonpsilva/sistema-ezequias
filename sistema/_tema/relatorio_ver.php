<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Monta o relatório escolhido: página para imprimir/salvar em PDF, ou arquivo CSV (abre no Excel)
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
require_once __DIR__ . '/relatorios.php';
@include_once __DIR__ . '/../conf.php';
$E = rel_escopo(); $tipos = rel_tipos($E);
$tipo = $_GET['tipo'] ?? '';
if (!isset($tipos[$tipo])) { http_response_code(403); exit('Relatório não disponível para o seu setor.'); }
$data = function ($k, $pad) { $d = DateTime::createFromFormat('Y-m-d', $_GET[$k] ?? ''); return $d ? $d->format('Y-m-d') : $pad; };
$F = array('ini' => $data('ini', date('Y-m-01')), 'fim' => $data('fim', date('Y-m-t')), 'caixa' => (int)($_GET['caixa'] ?? 0), 'cong' => (int)($_GET['cong'] ?? 0), 'semSaldoAnterior' => !empty($_GET['semSaldoAnterior']));
if ($E['cong']) $F['cong'] = $E['cong'];
$fmtD = function ($d) { $t = strtotime((string)$d); return $t ? date('d/m/Y', $t) : ''; };
$nomeCong = $F['cong'] ? tema_valor("SELECT cong_nome FROM tb_congregacao WHERE idCongregacao = ?", array($F['cong'])) : 'Todas as congregações';
$nomeCaixa = $E['caixaFixo'] ? tema_valor("SELECT caixa_nome FROM tb_tipo_caixa WHERE idCaixa = ?", array($E['caixaFixo'])) : ($F['caixa'] ? tema_valor("SELECT caixa_nome FROM tb_tipo_caixa WHERE idCaixa = ?", array($F['caixa'])) : ($E['caixasIgreja'] ? 'Caixas da igreja' : 'Todos os caixas'));

// Relatórios detalhados de entradas, de saídas e a prestação de contas do Conselho Fiscal (arquivo próprio)
if (in_array($tipo, array('entradas', 'saidas', 'conselho'), true)) { require __DIR__ . '/rel_conselho.php'; exit; }

// Estrutura comum: título, subtítulo, cartões de resumo, gráfico, seções (tabelas)
$R = array('titulo' => $tipos[$tipo][0], 'sub' => '', 'resumo' => array(), 'grafico' => null, 'secoes' => array());
$tit = function ($n) { return mb_convert_case(mb_strtolower(trim((string)$n), 'UTF-8'), MB_CASE_TITLE, 'UTF-8'); };

if ($tipo === 'movimento') {
  list($wE, $pE, $wS, $pS) = rel_filtro_fin($E, $F);
  $R['sub'] = $fmtD($F['ini']) . ' a ' . $fmtD($F['fim']) . ' · ' . $nomeCaixa . ' · ' . $nomeCong;
  $tE = (float)tema_valor("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE 1=1 $wE", $pE);
  $tS = (float)tema_valor("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE 1=1 $wS", $pS);
  $R['resumo'] = array(array('Entradas', tema_dinheiro($tE), '#047857'), array('Saídas', tema_dinheiro($tS), '#be123c'), array('Resultado', tema_dinheiro($tE - $tS), $tE - $tS < 0 ? '#be123c' : '#1d4ed8'));
  $g = $_GET['grupo'] ?? 'tipo';
  if ($g === 'lista') {
    $le = tema_linhas("SELECT ent_data d, ent_nomeContribuinte n, CONCAT(ent_idOperacao, ' - ', COALESCE((SELECT codE_descricao FROM tb_codigo_entrada WHERE codE_numero = ent_idOperacao LIMIT 1), '(sem cadastro)')) t, (SELECT caixa_nome FROM tb_tipo_caixa WHERE idCaixa = ent_idCaixa) cx, (SELECT cong_nome FROM tb_congregacao WHERE idCongregacao = ent_idCongregacao) cg, ent_valor v FROM tb_entrada WHERE 1=1 $wE ORDER BY ent_data, idEntrada", $pE);
    $ls = tema_linhas("SELECT sai_data d, sai_nomeRecebedor n, CONCAT(sai_idOperacao, ' - ', COALESCE((SELECT codS_descricao FROM tb_codigo_saida WHERE codS_numero = sai_idOperacao LIMIT 1), '(sem cadastro)')) t, (SELECT caixa_nome FROM tb_tipo_caixa WHERE idCaixa = sai_idCaixa) cx, (SELECT cong_nome FROM tb_congregacao WHERE idCongregacao = sai_idCongregacao) cg, sai_valor v FROM tb_saida WHERE 1=1 $wS ORDER BY sai_data, idSaida", $pS);
    $cols = array('Data', 'Código', 'Nome', 'Caixa', 'Congregação', 'Valor');
    $map = function ($l) use ($fmtD) { return array_map(function ($r) use ($fmtD) { return array($fmtD($r['d']), $r['t'], $r['n'], $r['cx'], $r['cg'], array('$', $r['v'])); }, $l); };
    $R['secoes'][] = array('Entradas (' . count($le) . ')', $cols, $map($le), array('Total', '', '', '', '', array('$', $tE)));
    $R['secoes'][] = array('Saídas (' . count($ls) . ')', $cols, $map($ls), array('Total', '', '', '', '', array('$', $tS)));
  } else {
    $exprE = array('tipo' => "CONCAT(ent_idOperacao, ' - ', COALESCE((SELECT codE_descricao FROM tb_codigo_entrada WHERE codE_numero = ent_idOperacao LIMIT 1), '(sem cadastro)'))", 'categoria' => "'Entradas (não têm categoria)'", 'cong' => "(SELECT cong_nome FROM tb_congregacao WHERE idCongregacao = ent_idCongregacao)", 'caixa' => "(SELECT caixa_nome FROM tb_tipo_caixa WHERE idCaixa = ent_idCaixa)", 'dia' => "DATE_FORMAT(ent_data,'%d/%m/%Y')");
    $exprS = array('tipo' => "CONCAT(sai_idOperacao, ' - ', COALESCE((SELECT codS_descricao FROM tb_codigo_saida WHERE codS_numero = sai_idOperacao LIMIT 1), '(sem cadastro)'))", 'categoria' => "COALESCE((SELECT cat_nome FROM tb_categoria_codigo WHERE idCategoria = sai_idCategoria), '(sem categoria)')", 'cong' => "(SELECT cong_nome FROM tb_congregacao WHERE idCongregacao = sai_idCongregacao)", 'caixa' => "(SELECT caixa_nome FROM tb_tipo_caixa WHERE idCaixa = sai_idCaixa)", 'dia' => "DATE_FORMAT(sai_data,'%d/%m/%Y')");
    if (!isset($exprE[$g])) $g = 'tipo';
    $ordE = $g === 'dia' ? 'MIN(ent_data)' : 'SUM(ent_valor) DESC'; $ordS = $g === 'dia' ? 'MIN(sai_data)' : 'SUM(sai_valor) DESC';
    $ge = tema_linhas("SELECT {$exprE[$g]} k, COUNT(*) q, SUM(ent_valor) v FROM tb_entrada WHERE 1=1 $wE GROUP BY k ORDER BY $ordE", $pE);
    $gs = tema_linhas("SELECT {$exprS[$g]} k, COUNT(*) q, SUM(sai_valor) v FROM tb_saida WHERE 1=1 $wS GROUP BY k ORDER BY $ordS", $pS);
    $rot = array('tipo' => 'Código', 'categoria' => 'Categoria', 'cong' => 'Congregação', 'caixa' => 'Caixa', 'dia' => 'Dia');
    $lin = function ($l, $tot) { return array_map(function ($r) use ($tot) { return array($r['k'] ?: '(sem descrição)', (int)$r['q'], array('$', $r['v']), $tot > 0 ? number_format($r['v'] / $tot * 100, 1, ',', '.') . '%' : ''); }, $l); };
    if ($g !== 'categoria') $R['secoes'][] = array('Entradas por ' . mb_strtolower($rot[$g], 'UTF-8'), array($rot[$g], 'Lançamentos', 'Valor', '%'), $lin($ge, $tE), array('Total', array_sum(array_column($ge, 'q')), array('$', $tE), '100%'));
    $R['secoes'][] = array('Saídas por ' . mb_strtolower($rot[$g], 'UTF-8'), array($rot[$g], 'Lançamentos', 'Valor', '%'), $lin($gs, $tS), array('Total', array_sum(array_column($gs, 'q')), array('$', $tS), '100%'));
    if ($g === 'categoria') $R['grafico'] = array('tipo' => 'barrasH', 'titulo' => 'Saídas por categoria', 'dados' => array_slice(array_map(function ($r) { return array($r['k'] ?: '—', (float)$r['v']); }, $gs), 0, 10));
    elseif ($g !== 'dia') $R['grafico'] = array('tipo' => 'barrasH', 'titulo' => 'Maiores entradas', 'dados' => array_slice(array_map(function ($r) { return array($r['k'] ?: '—', (float)$r['v']); }, $ge), 0, 8));
  }
}

if ($tipo === 'anual') {
  $ano = max(2000, min(2100, (int)($_GET['ano'] ?? date('Y'))));
  $F['ini'] = "$ano-01-01"; $F['fim'] = "$ano-12-31";
  list($wE, $pE, $wS, $pS) = rel_filtro_fin($E, $F);
  $R['sub'] = "Ano de $ano · $nomeCaixa · $nomeCong";
  $me = array(); foreach (tema_linhas("SELECT MONTH(ent_data) m, SUM(ent_valor) v FROM tb_entrada WHERE 1=1 $wE GROUP BY m", $pE) as $r) $me[(int)$r['m']] = (float)$r['v'];
  $ms = array(); foreach (tema_linhas("SELECT MONTH(sai_data) m, SUM(sai_valor) v FROM tb_saida WHERE 1=1 $wS GROUP BY m", $pS) as $r) $ms[(int)$r['m']] = (float)$r['v'];
  $linhas = array(); $acum = 0; $serie = array();
  for ($m = 1; $m <= 12; $m++) { $e = $me[$m] ?? 0; $s = $ms[$m] ?? 0; $acum += $e - $s; $linhas[] = array(ucfirst(tema_mes_nome($m)), array('$', $e), array('$', $s), array('$', $e - $s), array('$', $acum)); $serie[] = array('mes' => tema_mes_nome($m, true), 'ano' => $ano, 'e' => $e, 's' => $s); }
  $tE = array_sum($me); $tS = array_sum($ms);
  $R['resumo'] = array(array('Entradas no ano', tema_dinheiro($tE), '#047857'), array('Saídas no ano', tema_dinheiro($tS), '#be123c'), array('Resultado do ano', tema_dinheiro($tE - $tS), $tE - $tS < 0 ? '#be123c' : '#1d4ed8'), array('Média mensal de entradas', tema_dinheiro($tE / 12), '#334155'));
  $R['grafico'] = array('tipo' => 'meses', 'dados' => $serie);
  $R['secoes'][] = array('Mês a mês', array('Mês', 'Entradas', 'Saídas', 'Resultado', 'Acumulado'), $linhas, array('Total', array('$', $tE), array('$', $tS), array('$', $tE - $tS), ''));
}

if ($tipo === 'contribuicoes') {
  // Somente o administrador geral chega aqui (rel_tipos). Lê apenas os lançamentos de entrada.
  $ano = max(2000, min(2100, (int)($_GET['ano'] ?? date('Y'))));
  $modo = in_array($_GET['modo'] ?? '', array('grade', 'periodo', 'membro'), true) ? $_GET['modo'] : 'grade';
  $ctipo = in_array($_GET['ctipo'] ?? '', array('dizimos', 'ofertas', 'todas'), true) ? $_GET['ctipo'] : 'dizimos';
  $likes = array('dizimos' => "codE_descricao LIKE '%zimo%'", 'ofertas' => "codE_descricao LIKE '%ferta%'", 'todas' => "(codE_descricao LIKE '%zimo%' OR codE_descricao LIKE '%ferta%')");
  $nomeTipo = array('dizimos' => 'dízimos', 'ofertas' => 'ofertas', 'todas' => 'dízimos e ofertas');
  $w = " AND ent_idOperacao IN (SELECT codE_numero FROM tb_codigo_entrada WHERE {$likes[$ctipo]})";
  if ($ctipo !== 'dizimos') $w .= " AND ent_idMembro > 0"; // ofertas coletivas não têm dono
  $p = array();
  if ($F['cong']) { $w .= " AND ent_idCongregacao = ?"; $p[] = $F['cong']; }
  $chaveSql = "CASE WHEN ent_idMembro > 0 THEN CONCAT('m', ent_idMembro) ELSE CONCAT('n', UPPER(TRIM(ent_nomeContribuinte))) END";
  $nomeSql = "COALESCE(MAX((SELECT mem_nome FROM tb_membro WHERE idMembro = ent_idMembro LIMIT 1)), MAX(ent_nomeContribuinte))";
  $alvo = trim((string)($_GET['membro'] ?? ''));
  if ($modo === 'membro') {
    if ($alvo === '') { $w .= " AND 1=0"; }
    elseif (ctype_digit($alvo)) { $w .= " AND ent_idMembro = ?"; $p[] = (int)$alvo; }
    else { $w .= " AND (ent_nomeContribuinte LIKE ? OR ent_idMembro IN (SELECT idMembro FROM tb_membro WHERE mem_nome LIKE ?))"; $p[] = '%' . $alvo . '%'; $p[] = '%' . $alvo . '%'; }
  }
  if ($modo === 'periodo') {
    $l = tema_linhas("SELECT $chaveSql chave, MAX(ent_idMembro) idm, $nomeSql nome, COUNT(*) q, COUNT(DISTINCT DATE_FORMAT(ent_data,'%Y-%m')) meses, SUM(ent_valor) v, MAX(ent_data) ult
      FROM tb_entrada WHERE ent_data BETWEEN ? AND ? $w GROUP BY chave ORDER BY nome", array_merge(array($F['ini'], $F['fim']), $p));
    $t = array_sum(array_column($l, 'v'));
    $R['titulo'] = 'Contribuição individual — ' . $nomeTipo[$ctipo];
    $R['sub'] = $fmtD($F['ini']) . ' a ' . $fmtD($F['fim']) . ' · ' . $nomeCong;
    $R['resumo'] = array(array('Contribuintes no período', tema_numero(count($l)), '#1d4ed8'), array('Total', tema_dinheiro($t), '#047857'), array('Média por pessoa', tema_dinheiro(count($l) ? $t / count($l) : 0), '#334155'));
    $R['secoes'][] = array('Por pessoa', array('Nº', 'Nome', 'Lançamentos', 'Meses', 'Último', 'Total'),
      array_map(function ($r) use ($fmtD, $tit) { return array($r['idm'] > 0 ? str_pad($r['idm'], 6, '0', STR_PAD_LEFT) : '—', $tit($r['nome']), (int)$r['q'], (int)$r['meses'], $fmtD($r['ult']), array('$', $r['v'])); }, $l),
      array('', 'Total', array_sum(array_column($l, 'q')), '', '', array('$', $t)));
  } else {
    $rows = tema_linhas("SELECT $chaveSql chave, MAX(ent_idMembro) idm, $nomeSql nome, MONTH(ent_data) m, SUM(ent_valor) v
      FROM tb_entrada WHERE ent_data BETWEEN ? AND ? $w GROUP BY chave, m ORDER BY nome", array_merge(array("$ano-01-01", "$ano-12-31"), $p));
    $P = array(); $porMes = array_fill(1, 12, 0.0);
    foreach ($rows as $r) {
      $k = $r['chave'];
      if (!isset($P[$k])) $P[$k] = array('idm' => (int)$r['idm'], 'nome' => $r['nome'], 'm' => array_fill(1, 12, 0.0));
      $P[$k]['m'][(int)$r['m']] += (float)$r['v']; $porMes[(int)$r['m']] += (float)$r['v'];
    }
    uasort($P, function ($a, $b) { return strcmp(mb_strtolower((string)$a['nome'], 'UTF-8'), mb_strtolower((string)$b['nome'], 'UTF-8')); });
    $cols = array('Nº', 'Nome'); for ($m = 1; $m <= 12; $m++) $cols[] = ucfirst(tema_mes_nome($m, true)); $cols[] = 'Total'; $cols[] = 'Meses';
    $lin = array();
    foreach ($P as $x) {
      $l = array($x['idm'] > 0 ? str_pad($x['idm'], 6, '0', STR_PAD_LEFT) : '—', $tit($x['nome']));
      $meses = 0; foreach ($x['m'] as $v) { $l[] = $v > 0 ? array('$n', $v) : array('$n', 0); if ($v > 0) $meses++; }
      $l[] = array('$', array_sum($x['m'])); $l[] = $meses; $lin[] = $l;
    }
    $tot = array('', 'Total do mês'); foreach ($porMes as $v) $tot[] = array('$n', $v); $tot[] = array('$', array_sum($porMes)); $tot[] = '';
    $t = array_sum($porMes);
    $R['paisagem'] = true;
    $R['titulo'] = 'Contribuição individual — ' . $nomeTipo[$ctipo] . ' — ' . $ano;
    $R['sub'] = 'Mês a mês, de janeiro a dezembro · ' . $nomeCong . ($modo === 'membro' ? ' · busca: "' . $alvo . '"' : '');
    $maior = $t > 0 ? array_search(max($porMes), $porMes) : 0;
    $R['resumo'] = array(array('Contribuintes no ano', tema_numero(count($P)), '#1d4ed8'), array('Total do ano', tema_dinheiro($t), '#047857'), array('Média por mês', tema_dinheiro($t / 12), '#334155'));
    if ($maior) $R['resumo'][] = array('Mês de maior entrada', ucfirst(tema_mes_nome($maior)), '#7c3aed');
    $R['secoes'][] = array($modo === 'membro' ? 'Contribuições encontradas' : 'Por membro, mês a mês', $cols, $lin, $tot);
    if ($modo === 'membro' && count($P) === 1) {
      $x = reset($P); $tm = array_sum($x['m']);
      @include_once __DIR__ . '/../bd/extenso.php';
      $ext = function_exists('extenso') ? ' (' . trim(extenso($tm)) . ')' : '';
      $R['texto_final'] = 'Declaramos, para os devidos fins, que ' . $tit($x['nome']) . ($x['idm'] > 0 ? ', membro nº ' . str_pad($x['idm'], 6, '0', STR_PAD_LEFT) . ' desta igreja,' : '') . ' contribuiu com ' . $nomeTipo[$ctipo] . ' para a @@IGREJA_NOME@@ no ano de ' . $ano . ', no valor total de ' . tema_dinheiro($tm) . $ext . ', conforme os lançamentos registrados na tesouraria.';
      $R['assinaturas'] = array(array(defined('NOME_RESPONSAVEL') ? NOME_RESPONSAVEL : '', defined('CARGO_RESPONSAVEL') ? CARGO_RESPONSAVEL : 'Tesoureiro'), array(defined('PASTOR_PRESIDENTE') ? PASTOR_PRESIDENTE : '', 'Pastor Presidente'));
    } elseif ($modo === 'membro' && count($P) > 1) {
      $R['texto_final'] = 'A busca encontrou ' . count($P) . ' pessoas. Para emitir a declaração, digite o nome completo ou o número do membro.';
    }
  }
}

if (in_array($tipo, array('movimento', 'anual'), true)) $R['assinaturas'] = array(array(defined('NOME_RESPONSAVEL') ? NOME_RESPONSAVEL : '', defined('CARGO_RESPONSAVEL') ? CARGO_RESPONSAVEL : 'Tesoureiro'), array(defined('PASTOR_PRESIDENTE') ? PASTOR_PRESIDENTE : '', 'Pastor Presidente'));

// ---- membros ----
$wM = " WHERE 1=1"; $pM = array();
if ($F['cong']) { $wM .= " AND c.comp_congregacao = ?"; $pM[] = $F['cong']; }
$baseM = "FROM tb_membro m LEFT JOIN tb_complemento c ON c.comp_idMembro = m.idMembro LEFT JOIN tb_congregacao g ON g.idCongregacao = c.comp_congregacao LEFT JOIN tb_status st ON st.idStatus = m.mem_status";
$cargoSub = "(SELECT cargo_valor FROM tb_cargo WHERE cargo_idMembro = m.idMembro AND cargo_tipo = 1 ORDER BY idCargo DESC LIMIT 1)";

if ($tipo === 'membros') {
  $w = $wM; $p = $pM;
  if (!empty($_GET['status'])) { $w .= " AND m.mem_status = ?"; $p[] = (int)$_GET['status']; }
  $sx = $_GET['sexo'] ?? '';
  if ($sx === 'M') $w .= " AND LOWER(m.mem_sexo) IN ('1','m','masculino')"; elseif ($sx === 'F') $w .= " AND LOWER(m.mem_sexo) IN ('2','f','feminino')";
  if (($_GET['idMin'] ?? '') !== '') { $w .= " AND TIMESTAMPDIFF(YEAR, m.mem_nascimento, CURDATE()) >= ?"; $p[] = (int)$_GET['idMin']; }
  if (($_GET['idMax'] ?? '') !== '') { $w .= " AND TIMESTAMPDIFF(YEAR, m.mem_nascimento, CURDATE()) <= ?"; $p[] = (int)$_GET['idMax']; }
  $l = tema_linhas("SELECT m.idMembro, MAX(m.mem_nome) nome, MAX(m.mem_telefone) tel, MAX(m.mem_nascimento) nasc, MAX(g.cong_nome) cong, MAX(st.status_valor) st, $cargoSub cargo $baseM $w GROUP BY m.idMembro ORDER BY nome", $p);
  $R['sub'] = $nomeCong . ' · ' . count($l) . ' membro(s)';
  $cols = array('Nº', 'Nome', 'Congregação', 'Situação'); if (!empty($_GET['cTel'])) $cols[] = 'Telefone'; if (!empty($_GET['cNasc'])) $cols[] = 'Nascimento'; if (!empty($_GET['cCargo'])) $cols[] = 'Cargo';
  $R['resumo'] = array(array('Membros na lista', tema_numero(count($l)), '#1d4ed8'));
  $R['secoes'][] = array('Membros', $cols, array_map(function ($r) use ($fmtD, $tit) { $x = array(str_pad($r['idMembro'], 6, '0', STR_PAD_LEFT), $tit($r['nome']), $r['cong'], $r['st']);
      if (!empty($_GET['cTel'])) $x[] = $r['tel']; if (!empty($_GET['cNasc'])) $x[] = $fmtD($r['nasc']); if (!empty($_GET['cCargo'])) $x[] = $r['cargo']; return $x; }, $l), null);
}

if ($tipo === 'aniversariantes') {
  $mes = max(1, min(12, (int)($_GET['mes'] ?? date('n'))));
  // acong: 0 = todas (separadas por congregação), -1 = todas menos a sede, N = uma congregação
  $ac = $E['cong'] ? (int)$E['cong'] : (int)($_GET['acong'] ?? ($_GET['cong'] ?? 0));
  $wA = " WHERE 1=1"; $pA = array();
  if ($ac > 0) { $wA .= " AND c.comp_congregacao = ?"; $pA[] = $ac; }
  if ($ac === -1) { $wA .= " AND (c.comp_congregacao IS NULL OR c.comp_congregacao <> ?)"; $pA[] = rel_sede(); }
  $l = tema_linhas("SELECT m.idMembro, MAX(m.mem_nome) nome, MAX(m.mem_telefone) tel, MAX(DAY(m.mem_nascimento)) dia, MAX(TIMESTAMPDIFF(YEAR, m.mem_nascimento, CONCAT(YEAR(CURDATE()), '-', LPAD(?,2,'0'), '-28'))) idade, MAX(g.cong_nome) cong, MAX(c.comp_congregacao) idc $baseM $wA AND m.mem_status = 1 AND MONTH(m.mem_nascimento) = ? GROUP BY m.idMembro ORDER BY dia, nome", array_merge(array($mes), $pA, array($mes)));
  $nomeA = $ac > 0 ? (tema_valor("SELECT cong_nome FROM tb_congregacao WHERE idCongregacao = ?", array($ac)) . ($ac === rel_sede() ? ' (Sede)' : '')) : ($ac === -1 ? 'Todas as congregações, menos a sede' : 'Sede e todas as congregações');
  $R['titulo'] = 'Aniversariantes de ' . tema_mes_nome($mes); $R['sub'] = $nomeA . ' · ' . count($l) . ' aniversariante(s)';
  $linha = function ($r) use ($tit) { return array(str_pad($r['dia'], 2, '0', STR_PAD_LEFT), $tit($r['nome']), $r['idade'], $r['tel']); };
  if ($ac > 0) {
    $R['secoes'][] = array('Por dia', array('Dia', 'Nome', 'Faz (anos)', 'Telefone'), array_map($linha, $l), null);
  } else {
    // uma tabela para cada congregação, a sede primeiro
    $grp = array(); foreach ($l as $r) { $k = (int)$r['idc']; if (!isset($grp[$k])) $grp[$k] = array('nome' => $r['cong'] ?: 'Sem congregação', 'l' => array()); $grp[$k]['l'][] = $r; }
    uksort($grp, function ($a, $b) use ($grp) { $s = rel_sede(); if ($a === $s) return -1; if ($b === $s) return 1; return strcmp($grp[$a]['nome'], $grp[$b]['nome']); });
    $res = array();
    foreach ($grp as $k => $g) {
      $R['secoes'][] = array($g['nome'] . ($k === rel_sede() ? ' (Sede)' : '') . ' — ' . count($g['l']), array('Dia', 'Nome', 'Faz (anos)', 'Telefone'), array_map($linha, $g['l']), null);
      $res[] = array($g['nome'], tema_numero(count($g['l'])), $k === rel_sede() ? '#4f46e5' : '#334155');
    }
    $R['resumo'] = array_slice($res, 0, 8);
    if (!$grp) $R['secoes'][] = array('Por dia', array('Dia', 'Nome', 'Faz (anos)', 'Telefone'), array(), null);
  }
}

if ($tipo === 'estatisticas') {
  $R['sub'] = $nomeCong;
  $porSt = tema_linhas("SELECT MAX(st.status_valor) k, COUNT(DISTINCT m.idMembro) v $baseM $wM GROUP BY m.mem_status ORDER BY v DESC", $pM);
  $ativos = $wM . " AND m.mem_status = 1";
  $porCong = tema_linhas("SELECT MAX(g.cong_nome) k, COUNT(DISTINCT m.idMembro) v $baseM $ativos GROUP BY c.comp_congregacao ORDER BY v DESC", $pM);
  $porSexo = array(); foreach (tema_linhas("SELECT m.mem_sexo k, COUNT(DISTINCT m.idMembro) v $baseM $ativos GROUP BY m.mem_sexo", $pM) as $r) { $k = rel_sexo($r['k']); $porSexo[$k] = ($porSexo[$k] ?? 0) + $r['v']; }
  $porEc = tema_linhas("SELECT COALESCE(NULLIF(MAX(c.comp_estadoCivil),''),'Não informado') k, COUNT(DISTINCT m.idMembro) v $baseM $ativos GROUP BY c.comp_estadoCivil ORDER BY v DESC", $pM);
  $fx = tema_linhas("SELECT CASE WHEN i IS NULL THEN 'Sem data' WHEN i < 12 THEN '0 a 11 (crianças)' WHEN i < 18 THEN '12 a 17 (adolescentes)' WHEN i < 30 THEN '18 a 29 (jovens)' WHEN i < 60 THEN '30 a 59 (adultos)' ELSE '60 ou mais' END k, COUNT(*) v
    FROM (SELECT m.idMembro, MAX(TIMESTAMPDIFF(YEAR, m.mem_nascimento, CURDATE())) i $baseM $ativos GROUP BY m.idMembro) x GROUP BY k ORDER BY MIN(IFNULL(i, 999))", $pM);
  $total = array_sum(array_column($porSt, 'v')); $at = array_sum(array_column($porCong, 'v'));
  $R['resumo'] = array(array('Cadastrados', tema_numero($total), '#334155'), array('Ativos', tema_numero($at), '#047857'), array('Congregações', tema_numero(count($porCong)), '#1d4ed8'));
  $kv = function ($l) use ($at) { return array_map(function ($r) use ($at) { return array($r['k'] ?: '—', (int)$r['v'], $at ? number_format($r['v'] / $at * 100, 1, ',', '.') . '%' : ''); }, $l); };
  $R['grafico'] = array('tipo' => 'barrasH', 'titulo' => 'Membros ativos por congregação', 'dados' => array_map(function ($r) { return array($r['k'] ?: '—', (int)$r['v']); }, $porCong), 'num' => true);
  $R['secoes'][] = array('Situação (todos os cadastrados)', array('Situação', 'Membros', '%'), array_map(function ($r) use ($total) { return array($r['k'] ?: '—', (int)$r['v'], $total ? number_format($r['v'] / $total * 100, 1, ',', '.') . '%' : ''); }, $porSt), null);
  $R['secoes'][] = array('Ativos por congregação', array('Congregação', 'Membros', '%'), $kv($porCong), null);
  $sx = array(); foreach ($porSexo as $k => $v) $sx[] = array('k' => $k, 'v' => $v);
  $R['secoes'][] = array('Ativos por sexo', array('Sexo', 'Membros', '%'), $kv($sx), null);
  $R['secoes'][] = array('Ativos por faixa de idade', array('Faixa', 'Membros', '%'), $kv($fx), null);
  $R['secoes'][] = array('Ativos por estado civil', array('Estado civil', 'Membros', '%'), $kv($porEc), null);
  $porEsc = tema_linhas("SELECT COALESCE(NULLIF(MAX(c.comp_escolaridade),''),'Não informado') k, COUNT(DISTINCT m.idMembro) v $baseM $ativos GROUP BY c.comp_escolaridade ORDER BY v DESC", $pM);
  if ($porEsc) $R['secoes'][] = array('Ativos por escolaridade', array('Escolaridade', 'Membros', '%'), $kv($porEsc), null);
}

if ($tipo === 'obreiros') {
  $l = tema_linhas("SELECT * FROM (SELECT m.idMembro, MAX(m.mem_nome) nome, MAX(m.mem_telefone) tel, MAX(g.cong_nome) cong, $cargoSub cargo $baseM $wM AND m.mem_status = 1 GROUP BY m.idMembro) x
    WHERE cargo IS NOT NULL AND cargo NOT IN ('Membro','Congregado','ND','')
    ORDER BY FIELD(cargo,'Pastor','Evangelista','Presbítero','Diácono','Auxiliar','Cooperador'), nome", $pM);
  $R['sub'] = $nomeCong . ' · ' . count($l) . ' obreiro(s)';
  $porCargo = array(); foreach ($l as $r) $porCargo[$r['cargo']] = ($porCargo[$r['cargo']] ?? 0) + 1;
  foreach ($porCargo as $k => $v) $R['resumo'][] = array($k, tema_numero($v), '#1d4ed8');
  $R['secoes'][] = array('Obreiros', array('Nº', 'Nome', 'Cargo', 'Congregação', 'Telefone'), array_map(function ($r) use ($tit) { return array(str_pad($r['idMembro'], 6, '0', STR_PAD_LEFT), $tit($r['nome']), $r['cargo'], $r['cong'], $r['tel']); }, $l), null);
}

// ---------- saída ----------
$cel = function ($c, $csv = false) {
  if (is_array($c) && $c[0] === '$') return $csv ? number_format((float)$c[1], 2, ',', '') : tema_dinheiro($c[1]);
  if (is_array($c) && $c[0] === '$n') return $csv ? number_format((float)$c[1], 2, ',', '') : ((float)$c[1] > 0 ? number_format((float)$c[1], 2, ',', '.') : '—');
  return (string)$c; };
if (($_GET['saida'] ?? '') === 'csv') {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $R['titulo'])) . '-' . date('Y-m-d') . '.csv"');
  $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
  fputcsv($o, array($R['titulo'] . ' — ' . $R['sub']), ';');
  foreach ($R['secoes'] as $s) { fputcsv($o, array(), ';'); fputcsv($o, array($s[0]), ';'); fputcsv($o, $s[1], ';');
    foreach ($s[2] as $l) fputcsv($o, array_map(function ($c) use ($cel) { return $cel($c, true); }, $l), ';');
    if ($s[3]) fputcsv($o, array_map(function ($c) use ($cel) { return $cel($c, true); }, $s[3]), ';'); }
  exit;
}
?><!DOCTYPE html><html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= tema_h($R['titulo']) ?> · @@SIGLA@@</title>
<style>
body{font-family:Arial,Helvetica,sans-serif;color:#111;margin:0;padding:26px;font-size:12.5px;background:#fff}
.bar{display:flex;gap:10px;align-items:center;margin-bottom:18px;flex-wrap:wrap}.bar button,.bar a.b{padding:10px 16px;font-size:14px;border:0;border-radius:8px;background:#4f46e5;color:#fff;cursor:pointer;font-weight:bold;text-decoration:none}.bar a.b{background:#e2e8f0;color:#0f172a}
.top{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid #4f46e5;padding-bottom:12px;margin-bottom:16px}.top img{height:54px;margin-right:12px}
h1{margin:0;font-size:20px}h2{font-size:14.5px;margin:22px 0 8px;color:#1e1b4b}.sub{color:#475569}
.res{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:10px;margin-bottom:8px}.res div{border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px}.res small{color:#64748b;font-weight:bold;text-transform:uppercase;font-size:10.5px;letter-spacing:.04em}.res b{display:block;font-size:17px;margin-top:4px}
table{width:100%;border-collapse:collapse}th,td{border:1px solid #d6dbe4;padding:5px 8px;text-align:left}th{background:#f1f5f9;font-size:11.5px}td.n,th.n{text-align:right;white-space:nowrap}tfoot th{background:#e0e7ff}
.graf{border:1px solid #e2e8f0;border-radius:10px;padding:12px;margin:14px 0}
@media print{.bar{display:none}body{padding:0}h2{break-after:avoid}tr{break-inside:avoid}}
<?php if (!empty($R['paisagem'])) echo '@page{size:A4 landscape;margin:10mm}body{font-size:11px}th,td{padding:4px 5px}'; ?>
.decl{margin-top:22px;font-size:13.5px;line-height:1.6;text-align:justify}.ass{display:flex;gap:40px;justify-content:space-around;margin-top:56px;text-align:center}.ass div{border-top:1px solid #111;padding-top:6px;min-width:240px}
</style></head><body>
<div class="bar"><button onclick="window.print()">Imprimir / salvar em PDF</button><a class="b" href="?<?= tema_h(http_build_query(array_merge($_GET, array('saida' => 'csv')))) ?>">Baixar planilha (CSV)</a></div>
<div class="top"><div style="display:flex;align-items:center"><img src="../_tema/img/logo-igreja.png" alt="" onerror="this.remove()"><div><h1><?= tema_h($R['titulo']) ?></h1><div class="sub"><?= tema_h($R['sub']) ?></div></div></div>
  <div style="text-align:right;color:#475569"><b>@@SIGLA@@</b><br>Emitido em <?= date('d/m/Y H:i') ?><br>por <?= tema_h($_SESSION['nomeUsuario'] ?? '') ?></div></div>
<?php if ($R['resumo']) { echo '<div class="res">'; foreach ($R['resumo'] as $r) echo '<div><small>' . tema_h($r[0]) . '</small><b style="color:' . $r[2] . '">' . tema_h($r[1]) . '</b></div>'; echo '</div>'; } ?>
<?php if ($R['grafico']) { $G = $R['grafico']; echo '<div class="graf">';
  if ($G['tipo'] === 'meses') {
    $max = 1; foreach ($G['dados'] as $d) $max = max($max, $d['e'], $d['s']);
    $w = 720; $h = 200; $bw = $w / 12;
    echo '<svg viewBox="0 0 ' . $w . ' ' . ($h + 24) . '" width="100%" role="img" aria-label="Entradas e saídas por mês"><line x1="0" y1="' . $h . '" x2="' . $w . '" y2="' . $h . '" stroke="#cbd5e1"/>';
    foreach ($G['dados'] as $i => $d) { $x = $i * $bw; $he = $d['e'] / $max * ($h - 10); $hs = $d['s'] / $max * ($h - 10);
      echo '<rect x="' . round($x + $bw * .18, 1) . '" y="' . round($h - $he, 1) . '" width="' . round($bw * .3, 1) . '" height="' . round($he, 1) . '" rx="2" fill="#10b981"><title>Entradas ' . tema_h(tema_dinheiro($d['e'])) . '</title></rect>';
      echo '<rect x="' . round($x + $bw * .52, 1) . '" y="' . round($h - $hs, 1) . '" width="' . round($bw * .3, 1) . '" height="' . round($hs, 1) . '" rx="2" fill="#f43f5e"><title>Saídas ' . tema_h(tema_dinheiro($d['s'])) . '</title></rect>';
      echo '<text x="' . round($x + $bw / 2, 1) . '" y="' . ($h + 16) . '" font-size="11" text-anchor="middle" fill="#475569">' . tema_h($d['mes']) . '</text>'; }
    echo '</svg><div style="font-size:11.5px;color:#475569"><span style="color:#10b981">■</span> Entradas &nbsp; <span style="color:#f43f5e">■</span> Saídas</div>';
  } else {
    echo '<div style="font-weight:bold;margin-bottom:8px">' . tema_h($G['titulo']) . '</div>';
    $max = 1; foreach ($G['dados'] as $d) $max = max($max, $d[1]);
    foreach ($G['dados'] as $d) echo '<div style="display:flex;align-items:center;gap:8px;margin:4px 0"><span style="width:34%;font-size:11.5px">' . tema_h($d[0]) . '</span><span style="flex:1;background:#eef2f7;border-radius:6px;height:12px"><span style="display:block;height:12px;border-radius:6px;background:#6366f1;width:' . round($d[1] / $max * 100) . '%"></span></span><span style="width:110px;text-align:right;font-size:11.5px;font-weight:bold">' . tema_h(!empty($G['num']) ? tema_numero($d[1]) : tema_dinheiro($d[1])) . '</span></div>';
  }
  echo '</div>'; } ?>
<?php foreach ($R['secoes'] as $s) { ?>
  <h2><?= tema_h($s[0]) ?></h2>
  <?php if (!$s[2]) { echo '<p style="color:#64748b">Nada encontrado com esses filtros.</p>'; continue; } ?>
  <table><thead><tr><?php foreach ($s[1] as $i => $c) { $num = isset($s[2][0][$i]) && (is_array($s[2][0][$i]) || is_int($s[2][0][$i])); echo '<th' . ($num ? ' class="n"' : '') . '>' . tema_h($c) . '</th>'; } ?></tr></thead><tbody>
  <?php foreach ($s[2] as $l) { echo '<tr>'; foreach ($l as $c) echo '<td' . (is_array($c) || is_int($c) ? ' class="n"' : '') . '>' . tema_h($cel($c)) . '</td>'; echo '</tr>'; } ?>
  </tbody><?php if ($s[3]) { echo '<tfoot><tr>'; foreach ($s[3] as $c) echo '<th' . (is_array($c) || is_int($c) ? ' class="n"' : '') . '>' . tema_h($cel($c)) . '</th>'; echo '</tr></tfoot>'; } ?></table>
<?php } ?>
<?php if (!empty($R['texto_final'])) echo '<p class="decl">' . tema_h($R['texto_final']) . '</p>'; ?>
<?php if (!empty($R['assinaturas'])) { echo '<p style="text-align:right;margin-top:18px">@@CIDADE@@, ' . date('j') . ' de ' . tema_mes_nome(date('n')) . ' de ' . date('Y') . '.</p><div class="ass">'; foreach ($R['assinaturas'] as $a) echo '<div><b>' . tema_h($a[0]) . '</b><br>' . tema_h($a[1]) . '</div>'; echo '</div>'; } ?>
</body></html>
