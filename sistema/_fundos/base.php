<?php
// Fundos Patrimoniais independentes (Igreja, Missões, EBD) — @@SIGLA@@, 06/11/2026.
// Cada fundo é um caixa próprio (tb_tipo_caixa). Os lançamentos ficam em tb_entrada / tb_saida, como o resto do sistema.
// "Transporte de saldo" = entradas antigas que só repetiam o saldo dos meses anteriores: ficam guardadas, mas não contam como dinheiro novo.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (defined('FP_BASE')) return; define('FP_BASE', 1);
@include_once __DIR__ . '/../bd/PDOConn.php';

define('FP_COD_ENTRADA', 99);   // código de entrada "Fundo Patrimonial"
define('FP_COD_SAIDA', 290);    // código de saída "Fundo Patrimonial" (repasse da sobra)

function fp_db() {
  static $d = null;
  if (!$d) $d = new PDO('mysql:host=' . SERVER . ';dbname=' . DBNAME . ';charset=utf8', USER, PASSWORD, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC));
  return $d;
}
function fp_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fp_moeda($v) { $v = round((float)$v, 2); return ($v < 0 ? '- ' : '') . 'R$ ' . number_format(abs($v), 2, ',', '.'); }
function fp_br($d) { return preg_match('#^(\d{4})-(\d{2})-(\d{2})#', (string)$d, $m) ? "$m[3]/$m[2]/$m[1]" : (string)$d; }
function fp_iso($d) { $d = trim((string)$d); if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $d, $m) && checkdate((int)$m[2], (int)$m[1], (int)$m[3])) return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]); if (preg_match('#^(\d{4})-(\d{2})-(\d{2})$#', $d, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return $d; return ''; }
function fp_num($v) { $v = trim(str_replace(array('R$', ' '), '', (string)$v)); if ($v === '') return null; if (strpos($v, ',') !== false) $v = str_replace(',', '.', str_replace('.', '', $v)); return is_numeric($v) ? round((float)$v, 2) : null; }
function fp_mes_nome($m) { $n = array(1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'); return $n[(int)$m] ?? ''; }
function fp_hoje() { return function_exists('trava_hoje') ? trava_hoje() : date('Y-m-d'); }

function fp_tabelas() {
  static $ok = false; if ($ok) return; $ok = true;
  $db = fp_db();
  $db->exec("CREATE TABLE IF NOT EXISTS tb_fundo (idFundo INT AUTO_INCREMENT PRIMARY KEY, fu_nome VARCHAR(120) NOT NULL, fu_idCaixa INT NOT NULL, fu_idCaixaOrigem INT NOT NULL, fu_setor VARCHAR(20) NOT NULL DEFAULT 'igreja', fu_status TINYINT NOT NULL DEFAULT 1, fu_criado DATETIME NULL, UNIQUE KEY uk_cx (fu_idCaixa)) DEFAULT CHARSET=utf8");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_fundo_transporte (idEntrada INT PRIMARY KEY, ft_obs VARCHAR(255) NULL, ft_criado DATETIME NULL) DEFAULT CHARSET=utf8");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_fundo_repasse (idFR INT AUTO_INCREMENT PRIMARY KEY, fr_idFundo INT NOT NULL, fr_ano INT NOT NULL, fr_mes INT NOT NULL, fr_valor DECIMAL(12,2) NOT NULL, fr_idSaida INT NULL, fr_idEntrada INT NULL, fr_idUsuario INT NULL, fr_nomeUsuario VARCHAR(150) NULL, fr_criado DATETIME NULL, UNIQUE KEY uk_mes (fr_idFundo, fr_ano, fr_mes)) DEFAULT CHARSET=utf8");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_fundo_log (idLog INT AUTO_INCREMENT PRIMARY KEY, fl_idFundo INT NULL, fl_idUsuario INT NULL, fl_nomeUsuario VARCHAR(150) NULL, fl_acao VARCHAR(40) NOT NULL, fl_detalhe TEXT NULL, fl_quando DATETIME NULL) DEFAULT CHARSET=utf8");
}
function fp_log($idFundo, $acao, $detalhe) {
  try { list($uid, , $nome) = fp_sessao(); fp_db()->prepare("INSERT INTO tb_fundo_log (fl_idFundo, fl_idUsuario, fl_nomeUsuario, fl_acao, fl_detalhe, fl_quando) VALUES (?,?,?,?,?,NOW())")->execute(array($idFundo, $uid, $nome, $acao, is_string($detalhe) ? $detalhe : json_encode($detalhe, JSON_UNESCAPED_UNICODE))); } catch (Throwable $e) { }
}
function fp_sessao() { if (session_status() !== PHP_SESSION_ACTIVE) @session_start(); return array((int)($_SESSION['idUsuario'] ?? 0), (int)($_SESSION['nivelUsuario'] ?? 0), (string)($_SESSION['nomeUsuario'] ?? '')); }

// insere preenchendo sozinho as colunas obrigatórias que o sistema antigo tenha e que não conhecemos
function fp_inserir($tabela, $dados) {
  $db = fp_db();
  $cols = $db->query("SELECT column_name c, is_nullable n, column_default d, extra e, data_type t FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = " . $db->quote($tabela))->fetchAll();
  $existe = array();
  foreach ($cols as $c) {
    $nome = $c['c'] ?? $c['C'] ?? ''; $existe[$nome] = 1;
    if (array_key_exists($nome, $dados)) continue;
    if (stripos((string)($c['e'] ?? ''), 'auto_increment') !== false) continue;
    if (($c['n'] ?? 'YES') === 'YES' || ($c['d'] ?? null) !== null) continue;
    $t = strtolower((string)($c['t'] ?? ''));
    $dados[$nome] = preg_match('/int|dec|float|double|num/', $t) ? 0 : (preg_match('/date|time/', $t) ? date('Y-m-d H:i:s') : '');
  }
  foreach (array_keys($dados) as $k) if (!isset($existe[$k])) unset($dados[$k]);
  $ks = array_keys($dados);
  $db->prepare("INSERT INTO `$tabela` (`" . implode('`,`', $ks) . "`) VALUES (" . implode(',', array_fill(0, count($ks), '?')) . ")")->execute(array_values($dados));
  return (int)$db->lastInsertId();
}

/* ------------------------------ quem vê o quê ------------------------------ */
function fp_cx_missoes() { try { if (function_exists("alt_caixa_missoes")) { $m = (int)alt_caixa_missoes(); if ($m > 0) return $m; } } catch (Throwable $e) { } return 2; }
// caixa do departamento do usuário nível 7 (EBD, Jovens...)
function fp_cx_departamento($uid) {
  $s = (int)($_SESSION['__alt_cx_dep'] ?? 0); if ($s > 0) return $s;
  $db = fp_db();
  try {
    $cols = $db->query("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'tb_departamento_usuario'")->fetchAll(PDO::FETCH_COLUMN);
    $cu = null; $cd = null;
    foreach ($cols as $c) { if ($cu === null && preg_match('/usu/i', $c) && !preg_match('/^id/i', $c)) $cu = $c; if ($cd === null && preg_match('/dep/i', $c) && !preg_match('/^idDep.*Usu/i', $c)) $cd = $c; }
    foreach ($cols as $c) { if ($cu === null && preg_match('/usu/i', $c)) $cu = $c; }
    if ($cu && $cd) {
      $st = $db->prepare("SELECT d.dep_idCaixa FROM tb_departamento_usuario du INNER JOIN tb_departamento d ON d.idDepartamento = du.`$cd` WHERE du.`$cu` = ? AND d.dep_idCaixa > 0 LIMIT 1");
      $st->execute(array($uid)); $r = (int)$st->fetchColumn(); if ($r > 0) return $r;
    }
  } catch (Throwable $e) { }
  return 0;
}
function fp_fundos() { fp_tabelas(); return fp_db()->query("SELECT f.*, c.caixa_nome AS cx_nome, o.caixa_nome AS origem_nome FROM tb_fundo f LEFT JOIN tb_tipo_caixa c ON c.idCaixa = f.fu_idCaixa LEFT JOIN tb_tipo_caixa o ON o.idCaixa = f.fu_idCaixaOrigem WHERE f.fu_status = 1 ORDER BY f.idFundo")->fetchAll(); }
function fp_pode($f, $uid, $niv) {
  if ($niv === 1) return true;
  $o = (int)$f['fu_idCaixaOrigem'];
  if ($niv === 2 || $niv === 4) return $o === 1;
  if ($niv === 6) return $o === fp_cx_missoes();
  if ($niv === 7) { $c = fp_cx_departamento($uid); return $c > 0 && $o === $c; }
  return false;
}
function fp_meus_fundos($uid, $niv) { $r = array(); foreach (fp_fundos() as $f) if (fp_pode($f, $uid, $niv)) $r[] = $f; return $r; }

/* ------------------------------ extrato ------------------------------ */
// Devolve, mês a mês, o saldo do fundo: inicial, entradas, saídas, ajuste de transporte e final.
function fp_movimentos($cx) {
  $db = fp_db();
  $st = $db->prepare("SELECT e.idEntrada AS id, e.ent_data AS data, e.ent_valor AS valor, e.ent_nomeContribuinte AS nome, e.ent_idOperacao AS op, (t.idEntrada IS NOT NULL) AS transp FROM tb_entrada e LEFT JOIN tb_fundo_transporte t ON t.idEntrada = e.idEntrada WHERE e.ent_idCaixa = ? ORDER BY e.ent_data, e.idEntrada");
  $st->execute(array($cx)); $ent = $st->fetchAll();
  $st = $db->prepare("SELECT s.idSaida AS id, s.sai_data AS data, s.sai_valor AS valor, s.sai_nomeRecebedor AS nome, s.sai_idOperacao AS op FROM tb_saida s WHERE s.sai_idCaixa = ? ORDER BY s.sai_data, s.idSaida");
  $st->execute(array($cx)); $sai = $st->fetchAll();
  return array($ent, $sai);
}
function fp_extrato($cx, $ano, $mes) {
  list($ent, $sai) = fp_movimentos($cx);
  $porMes = array(); $transp = array();
  $add = function ($k) use (&$porMes) { if (!isset($porMes[$k])) $porMes[$k] = array('e' => 0.0, 's' => 0.0, 'le' => array(), 'ls' => array(), 'lt' => array()); };
  foreach ($ent as $e) { $k = substr($e['data'], 0, 7); $add($k);
    if ((int)$e['transp']) { $transp[$k] = ($transp[$k] ?? 0) + (float)$e['valor']; $porMes[$k]['lt'][] = $e; }
    else { $porMes[$k]['e'] += (float)$e['valor']; $porMes[$k]['le'][] = $e; } }
  foreach ($sai as $s) { $k = substr($s['data'], 0, 7); $add($k); $porMes[$k]['s'] += (float)$s['valor']; $porMes[$k]['ls'][] = $s; }
  $alvo = sprintf('%04d-%02d', $ano, $mes);
  $inicio = $porMes ? min(array_keys($porMes)) : $alvo; if ($inicio > $alvo) $inicio = $alvo;
  $meses = array(); $final = 0.0; $primeiro = true;
  $k = $inicio;
  while ($k <= $alvo) {
    $m = $porMes[$k] ?? array('e' => 0.0, 's' => 0.0, 'le' => array(), 'ls' => array(), 'lt' => array());
    $ini = $final; $aj = 0.0; $abertura = false;
    if (isset($transp[$k])) { if ($primeiro && abs($final) < 0.005) { $abertura = true; } else { $aj = round($transp[$k] - $final, 2); } $ini = $transp[$k]; }
    $fim = round($ini + $m['e'] - $m['s'], 2);
    $meses[$k] = array('ini' => round($ini, 2), 'antes' => round($final, 2), 'aj' => $aj, 'abertura' => $abertura, 'transp' => $transp[$k] ?? null, 'e' => round($m['e'], 2), 's' => round($m['s'], 2), 'fim' => $fim, 'le' => $m['le'], 'ls' => $m['ls'], 'lt' => $m['lt']);
    $final = $fim; if ($m['e'] || $m['s'] || isset($transp[$k])) $primeiro = false;
    $d = DateTime::createFromFormat('Y-m-d', $k . '-01'); $d->modify('+1 month'); $k = $d->format('Y-m');
  }
  // resumo do ano: saldo com que o ano começou + abertura + entradas - saídas + ajustes = saldo final
  $jan = sprintf('%04d-01', $ano);
  $tab = array(); foreach ($meses as $kk => $m) if ($kk >= $jan) $tab[$kk] = $m;
  $anoAnt = isset($meses[$jan]) ? $meses[$jan]['ini'] : 0.0;   // saldo com que o ano começou (inclui "saldo do ano anterior" lançado em janeiro)
  $eAno = 0.0; $sAno = 0.0; $ajAno = 0.0; $abertAno = 0.0;
  foreach ($tab as $kk => $m) {
    $eAno += $m['e']; $sAno += $m['s'];
    if ($kk === $jan) continue;
    if ($m['abertura']) $abertAno += $m['ini']; else $ajAno += $m['aj'];
  }
  return array('mes' => $meses[$alvo], 'meses' => $tab, 'anoAnterior' => round($anoAnt, 2), 'eAno' => round($eAno, 2), 'sAno' => round($sAno, 2), 'ajAno' => round($ajAno, 2), 'aberturaAno' => round($abertAno, 2), 'saldoAtual' => $meses[$alvo]['fim']);
}
function fp_tem_movimento($cx) { $db = fp_db(); $a = $db->prepare("SELECT (SELECT COUNT(*) FROM tb_entrada WHERE ent_idCaixa = ?) + (SELECT COUNT(*) FROM tb_saida WHERE sai_idCaixa = ?)"); $a->execute(array($cx, $cx)); return (int)$a->fetchColumn() > 0; }
// saldo do caixa de origem até o fim do mês (os caixas zeram todo mês: é a sobra)
function fp_saldo_caixa_ate($cx, $data) {
  $db = fp_db();
  $a = $db->prepare("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE ent_idCaixa = ? AND ent_data <= ?"); $a->execute(array($cx, $data)); $e = (float)$a->fetchColumn();
  $a = $db->prepare("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_idCaixa = ? AND sai_data <= ?"); $a->execute(array($cx, $data)); $s = (float)$a->fetchColumn();
  return round($e - $s, 2);
}
function fp_codigos($tipo) {
  try {
    if ($tipo === 'e') return fp_db()->query("SELECT codE_numero AS num, codE_descricao AS descr FROM tb_codigo_entrada ORDER BY codE_numero")->fetchAll();
    return fp_db()->query("SELECT codS_numero AS num, codS_descricao AS descr FROM tb_codigo_saida ORDER BY codS_numero")->fetchAll();
  } catch (Throwable $e) { return array(); }
}
function fp_congregacoes() { try { return fp_db()->query("SELECT idCongregacao AS id, cong_nome AS nome FROM tb_congregacao ORDER BY idCongregacao")->fetchAll(); } catch (Throwable $e) { return array(); } }
