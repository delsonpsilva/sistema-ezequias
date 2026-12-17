<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Demonstrativo financeiro para a contadora (modelo enviado por ela).
// Só LÊ os lançamentos: nada aqui altera entradas ou saídas.
// Guarda apenas a "ligação" código -> linha do demonstrativo e as configurações, em tabelas próprias.
if (defined('TEMA_DEM_OK')) return;
define('TEMA_DEM_OK', 1);
require_once __DIR__ . '/dados.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/caixas.php';
@include_once __DIR__ . '/../conf.php';

// ---------- linhas do modelo da contadora (na mesma ordem do papel) ----------
function dem_linhas_receita() {
  return array(
    'dizimos' => 'Dízimos',
    'ofertas' => 'Ofertas',
    'missoes' => 'Ofertas Missões',
    'outras'  => 'Outras receitas',
    'ignorar' => '— Não entra (saldo anterior / transferência)',
  );
}
function dem_linhas_despesa() {
  return array(
    'missoes_locais'  => 'Missões locais',
    'prebenda'        => 'Prebenda - Pastor',
    'agua'            => 'Agespisa - Água',
    'energia'         => 'Eletrobrás - Energia elétrica',
    'telefone'        => 'Telefone - Casa pastoral',
    'alugueis'        => 'Aluguéis',
    'construcao'      => 'Material de Construção',
    'ceadep'          => 'CEADEP - Convenção Estadual',
    'repasse_missoes' => 'Repasse - Secretaria de Missões',
    'veiculos'        => 'Manutenção de Veículos',
    'som'             => 'Som e Equipamentos',
    'zeladora'        => 'Gratificação Zeladora',
    'ceia'            => 'Material para ceia',
    'expediente'      => 'Material de expediente',
    'viagens'         => 'Despesas de viagens',
    'combustiveis'    => 'Combustíveis',
    'consorcio'       => 'Consórcio',
    'diversas'        => 'Despesas diversas',
    'ignorar'         => '— Não entra (saldo p/ mês seguinte / transferência)',
  );
}

// ---------- tabelas próprias (criadas sozinhas, não mexem nas do sistema) ----------
function dem_tabelas() {
  static $ok = null; if ($ok !== null) return $ok;
  $db = tema_db(); if (!$db) return $ok = false;
  try {
    $db->exec("CREATE TABLE IF NOT EXISTS tb_demonstrativo_mapa (tipo CHAR(1) NOT NULL, codigo INT NOT NULL, linha VARCHAR(30) NOT NULL, PRIMARY KEY (tipo, codigo)) DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS tb_demonstrativo_envio (id INT AUTO_INCREMENT PRIMARY KEY, chave VARCHAR(40) NULL, periodo VARCHAR(20) NOT NULL, para VARCHAR(200) NOT NULL DEFAULT '', ok TINYINT NOT NULL DEFAULT 0, msg VARCHAR(500) NOT NULL DEFAULT '', tentativas INT NOT NULL DEFAULT 1, criado DATETIME NOT NULL, ultima DATETIME NOT NULL, UNIQUE KEY uk_chave (chave)) DEFAULT CHARSET=utf8mb4");
    $ok = true;
  } catch (Throwable $e) { $ok = false; }
  return $ok;
}

// ---------- configurações ----------
function dem_cfg($k, $padrao = '') { $v = cfg_get('dem_' . $k); return $v === null ? $padrao : $v; }
function dem_cfg_set($k, $v) { return cfg_set('dem_' . $k, $v); }
function dem_sede() { return (int)dem_cfg('sede', '1') ?: 1; }
function dem_caixas_padrao() {
  $sep = caixas_separados();
  $ids = array();
  foreach (tema_linhas("SELECT idCaixa FROM tb_tipo_caixa ORDER BY idCaixa") as $r) if (!in_array((int)$r['idCaixa'], $sep, true)) $ids[] = (int)$r['idCaixa'];
  return $ids;
}
function dem_caixas() {
  $v = trim((string)dem_cfg('caixas', ''));
  if ($v === '') return dem_caixas_padrao();
  return array_values(array_filter(array_map('intval', explode(',', $v))));
}
function dem_nome_igreja() {
  return dem_cfg('nome', '@@IGREJA_NOME_MAI@@ - CNPJ @@CNPJ@@');
}

// ---------- sugestão automática pela descrição do código ----------
function dem_norm($s) {
  $s = trim((string)$s);
  if (strpos($s, 'Ã') !== false) { $x = @mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8'); if ($x !== false && mb_check_encoding($x, 'UTF-8')) $s = $x; }
  $s = mb_strtolower($s, 'UTF-8');
  $s = strtr($s, array('á'=>'a','à'=>'a','â'=>'a','ã'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ú'=>'u','ü'=>'u','ç'=>'c'));
  return ' ' . preg_replace('/[^a-z0-9]+/', ' ', $s) . ' ';
}
function dem_sugerir($tipo, $codigo, $desc) {
  $d = dem_norm($desc); $codigo = (int)$codigo;
  $tem = function ($lista) use ($d) { foreach ($lista as $p) if (strpos($d, $p) !== false) return true; return false; };
  if ($tipo === 'E') {
    if (in_array($codigo, array(90, 91), true) || $tem(array('saldo', 'transfer'))) return 'ignorar';
    if ($tem(array('miss'))) return 'missoes';
    if ($tem(array('dizim', 'dizmo'))) return 'dizimos';
    if ($tem(array('ofert'))) return 'ofertas';
    return 'outras';
  }
  if ($codigo === 299 || $tem(array('saldo', 'transfer'))) return 'ignorar';
  $regras = array(
    'repasse_missoes' => array('repasse', 'secretaria de miss', 'semi '),
    'missoes_locais'  => array('miss'),
    'telefone'        => array('telefone', 'internet', 'celular'),
    'agua'            => array('agua', 'agespisa'),
    'energia'         => array('energia', 'eletrobras', 'equatorial', ' luz '),
    'prebenda'        => array('prebenda', 'pastor', 'sustento pastoral'),
    'alugueis'        => array('aluguel', 'alugue'),
    'construcao'      => array('constru', ' obra', 'reforma'),
    'ceadep'          => array('ceadep', 'convencao'),
    'veiculos'        => array('veiculo', ' carro', ' moto', 'oficina', 'mecanic', ' pneu'),
    'som'             => array(' som ', 'equipamento', 'instrumento', ' audio'),
    'zeladora'        => array('zelad', 'faxin'),
    'ceia'            => array('ceia', ' pao ', 'vinho', 'suco de uva'),
    'expediente'      => array('expediente', 'papelaria', 'escritorio', 'toner', 'cartucho'),
    'viagens'         => array('viage', 'passage', 'hosped', 'diaria'),
    'combustiveis'    => array('combust', 'gasolina', 'diesel', 'etanol'),
    'consorcio'       => array('consorc'),
  );
  foreach ($regras as $linha => $p) if ($tem($p)) return $linha;
  return 'diversas';
}

// Códigos de entrada/saída com a linha escolhida (salva) ou sugerida
function dem_codigos($tipo) {
  dem_tabelas();
  if ($tipo === 'E') $l = tema_linhas("SELECT codE_numero n, MAX(codE_descricao) d FROM tb_codigo_entrada GROUP BY codE_numero ORDER BY codE_numero");
  else $l = tema_linhas("SELECT codS_numero n, MAX(codS_descricao) d FROM tb_codigo_saida GROUP BY codS_numero ORDER BY codS_numero");
  // códigos usados nos lançamentos que não estão no cadastro de códigos
  $usados = $tipo === 'E' ? tema_linhas("SELECT DISTINCT ent_idOperacao n FROM tb_entrada") : tema_linhas("SELECT DISTINCT sai_idOperacao n FROM tb_saida");
  $tem = array(); foreach ($l as $r) $tem[(int)$r['n']] = 1;
  foreach ($usados as $r) if (!isset($tem[(int)$r['n']])) { $l[] = array('n' => (int)$r['n'], 'd' => '(código ' . (int)$r['n'] . ' sem cadastro)'); $tem[(int)$r['n']] = 1; }
  $salvos = array(); foreach (tema_linhas("SELECT codigo, linha FROM tb_demonstrativo_mapa WHERE tipo = ?", array($tipo)) as $r) $salvos[(int)$r['codigo']] = $r['linha'];
  $validas = $tipo === 'E' ? dem_linhas_receita() : dem_linhas_despesa();
  $out = array();
  foreach ($l as $r) {
    $n = (int)$r['n'];
    $s = isset($salvos[$n]) && isset($validas[$salvos[$n]]) ? $salvos[$n] : null;
    $out[$n] = array('codigo' => $n, 'descricao' => (string)$r['d'], 'linha' => $s ?: dem_sugerir($tipo, $n, $r['d']), 'salvo' => (bool)$s);
  }
  ksort($out);
  return $out;
}
function dem_mapa($tipo) { $m = array(); foreach (dem_codigos($tipo) as $n => $c) $m[$n] = $c['linha']; return $m; }
function dem_mapa_salvar($tipo, $lista) {
  dem_tabelas(); $db = tema_db(); if (!$db) return false;
  $validas = $tipo === 'E' ? dem_linhas_receita() : dem_linhas_despesa();
  $st = $db->prepare("REPLACE INTO tb_demonstrativo_mapa (tipo, codigo, linha) VALUES (?,?,?)");
  foreach ($lista as $cod => $linha) if (isset($validas[$linha])) $st->execute(array($tipo, (int)$cod, $linha));
  return true;
}

// ---------- cálculo ----------
function dem_sql_caixas($col, $caixas) { return $caixas ? " AND $col IN (" . implode(',', array_map('intval', $caixas)) . ")" : " AND 1=0"; }

// Soma das entradas/saídas que contam (sem "saldo anterior"/transferências) entre duas datas
function dem_movimento($ini, $fim, $caixas, $mapE, $mapS) {
  $ign = function ($m) { $x = array(); foreach ($m as $n => $l) if ($l === 'ignorar') $x[] = (int)$n; return $x; };
  $iE = $ign($mapE); $iS = $ign($mapS);
  $wE = dem_sql_caixas('ent_idCaixa', $caixas) . ($iE ? " AND ent_idOperacao NOT IN (" . implode(',', $iE) . ")" : '');
  $wS = dem_sql_caixas('sai_idCaixa', $caixas) . ($iS ? " AND sai_idOperacao NOT IN (" . implode(',', $iS) . ")" : '');
  $e = (float)tema_valor("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE ent_data BETWEEN ? AND ? $wE", array($ini, $fim));
  $s = (float)tema_valor("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_data BETWEEN ? AND ? $wS", array($ini, $fim));
  return $e - $s;
}

// Saldo no início de um mês, conforme o modo escolhido
function dem_saldo_inicial($ano, $mes, $caixas, $mapE, $mapS) {
  $ini = sprintf('%04d-%02d-01', $ano, $mes);
  $modo = dem_cfg('saldo_modo', 'auto');
  $manual = dem_cfg('saldo_ini_' . $ano, '');
  if ($modo === 'manual' || ($modo === 'auto' && $manual !== '')) {
    if ($manual !== '') {
      $v = (float)$manual;
      if ($mes > 1) $v += dem_movimento("$ano-01-01", date('Y-m-d', strtotime("$ini -1 day")), $caixas, $mapE, $mapS);
      return array($v, 'Saldo de 01/01/' . $ano . ' informado na configuração' . ($mes > 1 ? ', somado ao movimento dos meses anteriores' : ''));
    }
  }
  if ($modo === 'lancado' || $modo === 'auto') {
    // lançamentos de "saldo anterior" (códigos de entrada marcados como "não entra" e com "saldo" no nome) do 1º mês
    $cods = array();
    foreach (dem_codigos('E') as $n => $c) if ($c['linha'] === 'ignorar' && (strpos(dem_norm($c['descricao']), 'saldo') !== false || in_array($n, array(90, 91), true))) $cods[] = (int)$n;
    if ($cods) {
      $fimMes = date('Y-m-t', strtotime($ini));
      $q = tema_linhas("SELECT COUNT(*) q, COALESCE(SUM(ent_valor),0) v FROM tb_entrada WHERE ent_data BETWEEN ? AND ? AND ent_idOperacao IN (" . implode(',', $cods) . ")" . dem_sql_caixas('ent_idCaixa', $caixas), array($ini, $fimMes));
      if ($q && (int)$q[0]['q'] > 0) return array((float)$q[0]['v'], 'Conforme o lançamento de "saldo anterior" feito pela tesouraria em ' . tema_mes_nome($mes) . '/' . $ano);
    }
    if ($modo === 'lancado') return array(0.0, 'Não há lançamento de "saldo anterior" em ' . tema_mes_nome($mes) . '/' . $ano);
  }
  $v = dem_movimento('1900-01-01', date('Y-m-d', strtotime("$ini -1 day")), $caixas, $mapE, $mapS);
  return array($v, 'Calculado por todo o movimento registrado no sistema até ' . date('d/m/Y', strtotime("$ini -1 day")));
}

// Monta o demonstrativo. $mes = 0 para o ano inteiro (janeiro a dezembro)
function dem_calcular($ano, $mes = 0) {
  dem_tabelas();
  $ano = (int)$ano; $mes = (int)$mes;
  $ini = $mes ? sprintf('%04d-%02d-01', $ano, $mes) : "$ano-01-01";
  $fim = $mes ? date('Y-m-t', strtotime($ini)) : "$ano-12-31";
  $caixas = dem_caixas(); $sede = dem_sede();
  $mapE = dem_mapa('E'); $mapS = dem_mapa('S');
  list($saldoAnt, $notaSaldo) = dem_saldo_inicial($ano, $mes ?: 1, $caixas, $mapE, $mapS);

  $rec = array(); foreach (dem_linhas_receita() as $k => $n) if ($k !== 'ignorar') $rec[$k] = array('sede' => 0.0, 'cong' => 0.0);
  foreach (tema_linhas("SELECT ent_idOperacao op, (ent_idCongregacao = ?) sede, SUM(ent_valor) v FROM tb_entrada WHERE ent_data BETWEEN ? AND ?" . dem_sql_caixas('ent_idCaixa', $caixas) . " GROUP BY op, sede", array($sede, $ini, $fim)) as $r) {
    $l = $mapE[(int)$r['op']] ?? dem_sugerir('E', $r['op'], '');
    if ($l === 'ignorar' || !isset($rec[$l])) continue;
    $rec[$l][$r['sede'] ? 'sede' : 'cong'] += (float)$r['v'];
  }
  $desp = array(); foreach (dem_linhas_despesa() as $k => $n) if ($k !== 'ignorar') $desp[$k] = 0.0;
  foreach (tema_linhas("SELECT sai_idOperacao op, SUM(sai_valor) v FROM tb_saida WHERE sai_data BETWEEN ? AND ?" . dem_sql_caixas('sai_idCaixa', $caixas) . " GROUP BY op", array($ini, $fim)) as $r) {
    $l = $mapS[(int)$r['op']] ?? dem_sugerir('S', $r['op'], '');
    if ($l === 'ignorar' || !isset($desp[$l])) continue;
    $desp[$l] += (float)$r['v'];
  }
  $nR = dem_linhas_receita(); $nD = dem_linhas_despesa();
  $linhasR = array();
  foreach ($rec as $k => $v) {
    if ($k === 'outras' && abs($v['sede']) < 0.005 && abs($v['cong']) < 0.005) continue; // não está no modelo: só aparece se houver
    $linhasR[] = array($nR[$k] . ' - Sede', round($v['sede'], 2));
    $linhasR[] = array($nR[$k] . ' - Congregações', round($v['cong'], 2));
  }
  $linhasD = array(); foreach ($desp as $k => $v) $linhasD[] = array($nD[$k], round($v, 2));
  $tR = round(array_sum(array_column($linhasR, 1)), 2);
  $tD = round(array_sum(array_column($linhasD, 1)), 2);
  $periodo = $mes ? 'MÊS DE ' . mb_strtoupper(tema_mes_nome($mes), 'UTF-8') . ' DE ' . $ano : 'MÊS DE JANEIRO A DEZEMBRO DE ' . $ano;
  return array(
    'ano' => $ano, 'mes' => $mes, 'ini' => $ini, 'fim' => $fim, 'periodo' => $periodo,
    'saldo_anterior' => round($saldoAnt, 2), 'nota_saldo' => $notaSaldo,
    'receitas' => $linhasR, 'despesas' => $linhasD, 'total_receitas' => $tR, 'total_despesas' => $tD,
    'saldo_receitas' => round($saldoAnt + $tR, 2), 'saldo_final' => round($saldoAnt + $tR - $tD, 2),
    'caixas' => $caixas,
  );
}

// ---------- PDF (mesmo leiaute do modelo da contadora) ----------
function dem_pdf($ano, $mes = 0, $detalhar = false) {
  if (!class_exists('tFPDF')) require_once __DIR__ . '/../commom/tfpdf.php';
  $pdf = new tFPDF('P', 'mm', 'A4');
  $pdf->SetAutoPageBreak(true, 8);
  $pdf->SetTitle('Demonstrativo financeiro ' . ($mes ? sprintf('%02d/', $mes) : '') . $ano, true);
  $pdf->AddFont('DejaVu', '', 'DejaVuSansCondensed.ttf', true);
  $pdf->AddFont('DejaVu', 'B', 'DejaVuSansCondensed-Bold.ttf', true);
  $paginas = array(dem_calcular($ano, $mes));
  if (!$mes && $detalhar) {
    $ate = ((int)$ano === (int)date('Y')) ? (int)date('n') : 12;
    for ($m = 1; $m <= $ate; $m++) $paginas[] = dem_calcular($ano, $m);
  }
  foreach ($paginas as $i => $D) dem_pdf_pagina($pdf, $D, $i > 0);
  return $pdf->Output('S');
}

function dem_pdf_pagina($pdf, $D, $anexo = false) {
  $pdf->AddPage();
  $din = function ($v) { return number_format((float)$v, 2, ',', '.'); };
  $logo = __DIR__ . '/../img/commom/logo-relatorio.png';
  if (is_file($logo)) { try { $pdf->Image($logo, 14, 10, 16); } catch (Throwable $e) {} }
  $pdf->SetXY(34, 11);
  $pdf->SetFont('DejaVu', 'B', 11); $pdf->Cell(0, 5.5, '@@IGREJA_NOME_MAI@@', 0, 2);
  $pdf->SetFont('DejaVu', '', 9);
  $pdf->Cell(0, 4.5, '@@ENDERECO@@ - @@CIDADE_UF@@ - CEP @@CEP@@', 0, 2);
  $pdf->Cell(0, 4.5, 'CNPJ: @@CNPJ@@', 0, 2);
  $pdf->SetY(30);
  $pdf->SetFont('DejaVu', 'B', 14); $pdf->Cell(0, 7, 'DEMONSTRATIVO FINANCEIRO', 0, 1, 'C');
  $pdf->SetFont('DejaVu', 'B', 11); $pdf->Cell(0, 6, $D['periodo'], 0, 1, 'C');
  if ($anexo) { $pdf->SetFont('DejaVu', '', 8); $pdf->Cell(0, 4, '(detalhamento mensal do demonstrativo anual)', 0, 1, 'C'); }
  $pdf->Ln(1);
  $pdf->SetFont('DejaVu', 'B', 10); $pdf->Cell(16, 6, 'NOME:', 0, 0);
  $pdf->SetFont('DejaVu', '', 10); $pdf->MultiCell(0, 6, dem_nome_igreja(), 0, 'L');
  $pdf->Ln(3);
  $w = array(92, 30, 30, 30); $h = 5.5;
  $cab = function ($titulo) use ($pdf, $w, $h) {
    $pdf->SetFillColor(226, 232, 240); $pdf->SetFont('DejaVu', 'B', 10);
    $pdf->Cell($w[0], $h, $titulo, 1, 0, 'C', true); $pdf->Cell($w[1], $h, 'CRÉDITO', 1, 0, 'C', true);
    $pdf->Cell($w[2], $h, 'DÉBITO', 1, 0, 'C', true); $pdf->Cell($w[3], $h, 'SALDO', 1, 1, 'C', true);
  };
  $lin = function ($txt, $c, $d, $s, $neg = false, $fundo = false) use ($pdf, $w, $h) {
    $pdf->SetFont('DejaVu', $neg ? 'B' : '', 9.5);
    if ($fundo) $pdf->SetFillColor(241, 245, 249);
    $pdf->Cell($w[0], $h, $txt, 1, 0, 'L', $fundo); $pdf->Cell($w[1], $h, $c, 1, 0, 'R', $fundo);
    $pdf->Cell($w[2], $h, $d, 1, 0, 'R', $fundo); $pdf->Cell($w[3], $h, $s, 1, 1, 'R', $fundo);
  };
  $cab('RECEITAS');
  $lin('Saldo do mês anterior:', '', '', $din($D['saldo_anterior']), true);
  foreach ($D['receitas'] as $r) $lin($r[0], $r[1] ? $din($r[1]) : '-', '', '');
  $lin('Total:', $din($D['total_receitas']), '', $din($D['saldo_receitas']), true, true);
  $pdf->Ln(3);
  $cab('DESPESAS');
  foreach ($D['despesas'] as $r) $lin($r[0], '', $r[1] ? $din($r[1]) : '-', '');
  $lin('Total:', '', $din($D['total_despesas']), '', true, true);
  $lin('Saldo para o mês seguinte:', '', '', $din($D['saldo_final']), true, true);
  $pdf->Ln(2);
  $pdf->SetFont('DejaVu', '', 7.5); $pdf->SetTextColor(90, 90, 90);
  $pdf->MultiCell(0, 3.8, 'Saldo do mês anterior: ' . $D['nota_saldo'] . '. Valores em reais (R$). Emitido pelo sistema @@SIGLA@@ em ' . date('d/m/Y H:i') . '.', 0, 'L');
  $pdf->SetTextColor(0, 0, 0);
  if ($pdf->GetY() < 258) $pdf->SetY(max($pdf->GetY() + 10, 262));
  else { $pdf->AddPage(); $pdf->SetY(40); }
  $y = $pdf->GetY(); $pdf->SetFont('DejaVu', '', 9);
  $resp = defined('NOME_RESPONSAVEL') ? NOME_RESPONSAVEL : ''; $cargo = defined('CARGO_RESPONSAVEL') ? CARGO_RESPONSAVEL : 'Tesoureiro';
  $pres = defined('PASTOR_PRESIDENTE') ? PASTOR_PRESIDENTE : '';
  $pdf->SetXY(14, $y); $pdf->Cell(85, 4.5, '______________________________________', 0, 2, 'C'); $pdf->Cell(85, 4.5, $resp, 0, 2, 'C'); $pdf->Cell(85, 4.5, $cargo, 0, 2, 'C');
  $pdf->SetXY(111, $y); $pdf->Cell(85, 4.5, '______________________________________', 0, 2, 'C'); $pdf->Cell(85, 4.5, $pres, 0, 2, 'C'); $pdf->Cell(85, 4.5, 'Pastor Presidente', 0, 2, 'C');
}

// Planilha (CSV, abre no Excel) com as mesmas linhas
function dem_csv($D) {
  $o = fopen('php://temp', 'w+'); fwrite($o, "\xEF\xBB\xBF");
  $n = function ($v) { return $v === '' ? '' : number_format((float)$v, 2, ',', ''); };
  fputcsv($o, array('DEMONSTRATIVO FINANCEIRO'), ';'); fputcsv($o, array($D['periodo']), ';'); fputcsv($o, array('NOME: ' . dem_nome_igreja()), ';'); fputcsv($o, array(), ';');
  fputcsv($o, array('RECEITAS', 'CRÉDITO', 'DÉBITO', 'SALDO'), ';');
  fputcsv($o, array('Saldo do mês anterior:', '', '', $n($D['saldo_anterior'])), ';');
  foreach ($D['receitas'] as $r) fputcsv($o, array($r[0], $n($r[1]), '', ''), ';');
  fputcsv($o, array('Total:', $n($D['total_receitas']), '', $n($D['saldo_receitas'])), ';'); fputcsv($o, array(), ';');
  fputcsv($o, array('DESPESAS', 'CRÉDITO', 'DÉBITO', 'SALDO'), ';');
  foreach ($D['despesas'] as $r) fputcsv($o, array($r[0], '', $n($r[1]), ''), ';');
  fputcsv($o, array('Total:', '', $n($D['total_despesas']), ''), ';');
  fputcsv($o, array('Saldo para o mês seguinte:', '', '', $n($D['saldo_final'])), ';');
  rewind($o); $s = stream_get_contents($o); fclose($o); return $s;
}

// ---------- e-mail ----------
function dem_smtp() {
  return array(
    'host' => dem_cfg('smtp_host', ''), 'porta' => (int)dem_cfg('smtp_porta', '465'), 'usuario' => dem_cfg('smtp_usuario', ''),
    'senha' => dem_cfg('smtp_senha', ''), 'remetente' => dem_cfg('smtp_remetente', '@@IGREJA_NOME_CURTO@@'),
  );
}
function dem_carregar_mailer() {
  if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) return true;
  $a = __DIR__ . '/../vendor/autoload.php';
  if (is_file($a)) { try { require_once $a; } catch (Throwable $e) { return false; } }
  return class_exists('PHPMailer\\PHPMailer\\PHPMailer');
}
// Envia o PDF por e-mail. Retorna array(ok, mensagem)
function dem_enviar_email($para, $ano, $mes = 0, $detalhar = true, $assuntoExtra = '') {
  $para = trim((string)$para);
  if (!filter_var($para, FILTER_VALIDATE_EMAIL)) return array(false, 'E-mail de destino inválido. Confira na configuração.');
  if (!dem_carregar_mailer()) return array(false, 'A biblioteca de e-mail (PHPMailer) não foi encontrada no servidor.');
  $S = dem_smtp();
  if (!$S['host'] || !$S['usuario']) return array(false, 'O envio de e-mail ainda não está configurado (servidor SMTP).');
  try {
    $D = dem_calcular($ano, $mes);
    $pdf = dem_pdf($ano, $mes, $detalhar);
    $nomeArq = 'Demonstrativo-financeiro-' . ($mes ? sprintf('%02d-', $mes) : '') . $ano . '.pdf';
    $m = new PHPMailer\PHPMailer\PHPMailer(true);
    $m->isSMTP(); $m->Host = $S['host']; $m->SMTPAuth = true; $m->Username = $S['usuario']; $m->Password = $S['senha'];
    $m->Port = $S['porta'] ?: 465; $m->SMTPSecure = $m->Port == 465 ? 'ssl' : ($m->Port == 587 ? 'tls' : ''); $m->Timeout = 25;
    $m->SMTPOptions = array('ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true));
    $m->CharSet = 'UTF-8'; $m->setLanguage('pt');
    $m->setFrom($S['usuario'], $S['remetente']);
    $m->addAddress($para);
    $per = $mes ? tema_mes_nome($mes) . '/' . $ano : 'ano de ' . $ano;
    $m->Subject = 'Demonstrativo financeiro — ' . $per . ' — @@SIGLA@@' . $assuntoExtra;
    $din = function ($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); };
    $m->isHTML(true);
    $m->Body = '<div style="font-family:Arial,sans-serif;font-size:14px;color:#111">'
      . '<p>Segue em anexo o <b>demonstrativo financeiro</b> (' . tema_h($D['periodo']) . '), gerado pelo sistema da igreja, no modelo pedido pela contadora.</p>'
      . '<table cellpadding="6" style="border-collapse:collapse;font-size:14px">'
      . '<tr><td>Saldo do mês anterior</td><td align="right"><b>' . $din($D['saldo_anterior']) . '</b></td></tr>'
      . '<tr><td>Total de receitas</td><td align="right" style="color:#047857"><b>' . $din($D['total_receitas']) . '</b></td></tr>'
      . '<tr><td>Total de despesas</td><td align="right" style="color:#be123c"><b>' . $din($D['total_despesas']) . '</b></td></tr>'
      . '<tr><td>Saldo para o mês seguinte</td><td align="right"><b>' . $din($D['saldo_final']) . '</b></td></tr></table>'
      . '<p style="color:#555;font-size:12px">Você pode encaminhar o PDF para a contadora pelo WhatsApp. ' . (!$mes && $detalhar ? 'O arquivo traz o resumo do ano e, em seguida, uma página para cada mês.' : '') . '</p></div>';
    $m->AltBody = 'Demonstrativo financeiro ' . $D['periodo'] . ' em anexo.';
    $m->addStringAttachment($pdf, $nomeArq, 'base64', 'application/pdf');
    $m->send();
    return array(true, 'Enviado para ' . $para);
  } catch (Throwable $e) {
    return array(false, 'Falha no envio: ' . mb_substr($e->getMessage(), 0, 300, 'UTF-8'));
  }
}
function dem_registrar($periodo, $para, $ok, $msg, $chave = null) {
  dem_tabelas(); $db = tema_db(); if (!$db) return;
  try {
    if ($chave) {
      $db->prepare("UPDATE tb_demonstrativo_envio SET para = ?, ok = ?, msg = ?, ultima = NOW() WHERE chave = ?")->execute(array($para, $ok ? 1 : 0, mb_substr($msg, 0, 500, 'UTF-8'), $chave));
    } else {
      $db->prepare("INSERT INTO tb_demonstrativo_envio (periodo, para, ok, msg, criado, ultima) VALUES (?,?,?,?,NOW(),NOW())")->execute(array($periodo, $para, $ok ? 1 : 0, mb_substr($msg, 0, 500, 'UTF-8')));
    }
  } catch (Throwable $e) {}
}

// ---------- envio automático (chamado pelo menu, 1 vez por dia no máximo) ----------
// Reserva a tarefa no banco antes de executar, para nunca enviar duas vezes.
function dem_reservar($chave, $periodo) {
  dem_tabelas(); $db = tema_db(); if (!$db) return false;
  try {
    $st = $db->prepare("INSERT IGNORE INTO tb_demonstrativo_envio (chave, periodo, ok, msg, criado, ultima) VALUES (?,?,0,'Em andamento',NOW(),NOW())");
    $st->execute(array($chave, $periodo));
    if ($st->rowCount() === 1) return true;
    // já existe: tenta de novo só se falhou, no máximo 1 vez por dia e até 5 tentativas
    $st = $db->prepare("UPDATE tb_demonstrativo_envio SET tentativas = tentativas + 1, ultima = NOW(), msg = 'Em andamento' WHERE chave = ? AND ok = 0 AND tentativas < 5 AND DATE(ultima) < CURDATE()");
    $st->execute(array($chave));
    return $st->rowCount() === 1;
  } catch (Throwable $e) { return false; }
}
function dem_auto_tarefas() {
  $t = array();
  $dia = max(1, min(28, (int)dem_cfg('auto_dia', '10')));
  $hoje = (int)date('j');
  // o do ano anterior fica pronto a partir do dia escolhido de janeiro
  if (dem_cfg('auto_anual', '1') === '1' && ((int)date('n') > 1 || $hoje >= $dia)) {
    $a = (int)date('Y') - 1;
    $t[] = array('auto-ano-' . $a, (string)$a, $a, 0);
  }
  if (dem_cfg('auto_mensal', '0') === '1' && $hoje >= $dia) {
    $ref = strtotime(date('Y-m-01') . ' -1 month');
    $t[] = array('auto-mes-' . date('Y-m', $ref), date('m/Y', $ref), (int)date('Y', $ref), (int)date('n', $ref));
  }
  return $t;
}
function dem_auto_executar() {
  $para = dem_cfg('email', '');
  if (!$para) return;
  foreach (dem_auto_tarefas() as $tf) {
    list($chave, $periodo, $ano, $mes) = $tf;
    if (!dem_reservar($chave, $periodo)) continue;
    list($ok, $msg) = dem_enviar_email($para, $ano, $mes, dem_cfg('detalhar', '1') === '1', ' (envio automático)');
    dem_registrar($periodo, $para, $ok, $msg, $chave);
  }
}
