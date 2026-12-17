<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Tema novo — leitura de dados para os painéis (somente leitura).
// Qualquer erro de consulta vira "—" na tela, nunca quebra a página.
if (defined('TEMA_DADOS_OK')) return;
define('TEMA_DADOS_OK', 1);
@include_once __DIR__ . '/../bd/PDOConn.php';
date_default_timezone_set('America/Fortaleza');

function tema_db() {
  static $pdo = null, $falhou = false;
  if ($pdo || $falhou) return $pdo;
  try {
    $pdo = new PDO('mysql:host=' . SERVER . ';dbname=' . DBNAME . ';charset=utf8', USER, PASSWORD,
      array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 5));
  } catch (Throwable $e) { $falhou = true; $pdo = null; }
  return $pdo;
}

// Retorna o primeiro valor da primeira linha (ou null se der erro)
function tema_valor($sql, $p = array()) {
  $db = tema_db(); if (!$db) return null;
  try { $st = $db->prepare($sql); $st->execute($p); $v = $st->fetchColumn(); return $v === false ? null : $v; }
  catch (Throwable $e) { return null; }
}

// Retorna todas as linhas (ou lista vazia se der erro)
function tema_linhas($sql, $p = array()) {
  $db = tema_db(); if (!$db) return array();
  try { $st = $db->prepare($sql); $st->execute($p); return $st->fetchAll(); }
  catch (Throwable $e) { return array(); }
}

function tema_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function tema_dinheiro($v) {
  if ($v === null) return '—';
  return 'R$ ' . number_format((float)$v, 2, ',', '.');
}

function tema_numero($v) {
  if ($v === null) return '—';
  return number_format((float)$v, 0, ',', '.');
}

function tema_mes_nome($m, $curto = false) {
  $n = array(1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro');
  $x = $n[(int)$m];
  return $curto ? mb_substr($x, 0, 3, 'UTF-8') : $x;
}

function tema_saudacao() {
  $h = (int)date('G');
  if ($h < 12) return 'Bom dia';
  if ($h < 18) return 'Boa tarde';
  return 'Boa noite';
}

function tema_data_extenso() {
  $d = array('domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado');
  return ucfirst($d[(int)date('w')]) . ', ' . date('j') . ' de ' . tema_mes_nome(date('n')) . ' de ' . date('Y');
}

// Remove títulos (Pr., Pra., Ev., Dc., Pb., Miss., Ir.) para a saudação e as iniciais
function tema_sem_titulo($nome) {
  $p = preg_split('/\s+/', trim((string)$nome));
  while (count($p) > 1 && preg_match('/^(pr|pra|pastor|pastora|ev|evang|dc|di[aá]c|pb|presb|miss|ir|irm[aã]|sr|sra|dr|dra|coop)\.?$/iu', $p[0])) array_shift($p);
  return $p;
}

// Primeiro nome (para a saudação)
function tema_primeiro_nome($nome) {
  $p = tema_sem_titulo($nome);
  return $p ? mb_convert_case(mb_strtolower($p[0], 'UTF-8'), MB_CASE_TITLE, 'UTF-8') : '';
}

// Iniciais para o avatar
function tema_iniciais($nome) {
  $p = tema_sem_titulo($nome);
  $i = mb_substr($p[0] ?? '', 0, 1, 'UTF-8');
  if (count($p) > 1) $i .= mb_substr(end($p), 0, 1, 'UTF-8');
  return mb_strtoupper($i, 'UTF-8');
}

// Série dos últimos 12 meses: entradas e saídas (para o gráfico)
// $filtroE / $filtroS = trecho SQL extra (ex.: "AND ent_idCongregacao = ?")
function tema_serie_12m($filtroE, $pE, $filtroS, $pS) {
  $ini = date('Y-m-01', strtotime('-11 months', strtotime(date('Y-m-01'))));
  $e = tema_linhas("SELECT DATE_FORMAT(ent_data,'%Y-%m') m, SUM(ent_valor) t FROM tb_entrada WHERE ent_data >= ? $filtroE GROUP BY m", array_merge(array($ini), $pE));
  $s = tema_linhas("SELECT DATE_FORMAT(sai_data,'%Y-%m') m, SUM(sai_valor) t FROM tb_saida WHERE sai_data >= ? $filtroS GROUP BY m", array_merge(array($ini), $pS));
  $mE = array(); foreach ($e as $r) $mE[$r['m']] = (float)$r['t'];
  $mS = array(); foreach ($s as $r) $mS[$r['m']] = (float)$r['t'];
  $out = array();
  for ($i = 11; $i >= 0; $i--) {
    $k = date('Y-m', strtotime("-$i months", strtotime(date('Y-m-01'))));
    $out[] = array('mes' => tema_mes_nome((int)substr($k, 5, 2), true), 'ano' => substr($k, 0, 4),
                   'e' => $mE[$k] ?? 0, 's' => $mS[$k] ?? 0);
  }
  return $out;
}
