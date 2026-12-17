<?php
// Auditoria financeira (06/11/2026): registro de toda mudança em entradas/saídas + fechamento formal do mês.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (defined('AF_BASE')) return; define('AF_BASE', 1);
@include_once __DIR__ . '/../bd/PDOConn.php';
function af_db() {
  static $d = null;
  if (!$d) {
    $d = new PDO('mysql:host=' . SERVER . ';dbname=' . DBNAME . ';charset=utf8', USER, PASSWORD, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC));
    if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['idUsuario'])) {
      try { $d->prepare("SET @aud_uid = ?, @aud_nome = ?, @aud_tela = ?")->execute(array((int)$_SESSION['idUsuario'], (string)($_SESSION['nomeUsuario'] ?? ''), (string)($_SERVER['REQUEST_URI'] ?? ''))); } catch (Throwable $e) { }
    }
  }
  return $d;
}
function af_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function af_moeda($v) { $v = round((float)$v, 2); return ($v < 0 ? '- ' : '') . 'R$ ' . number_format(abs($v), 2, ',', '.'); }
function af_br($d) { return preg_match('#^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}:\d{2}))?#', (string)$d, $m) ? "$m[3]/$m[2]/$m[1]" . (isset($m[4]) ? " $m[4]" : '') : (string)$d; }
// o registro guarda a hora em UTC (igual para todas as conexões); aqui vira hora do Piauí
function af_local($utc) { try { $d = new DateTime((string)$utc, new DateTimeZone('UTC')); $d->setTimezone(new DateTimeZone('America/Fortaleza')); return $d->format('d/m/Y H:i:s'); } catch (Throwable $e) { return (string)$utc; } }
function af_utc($local) { $d = new DateTime($local, new DateTimeZone('America/Fortaleza')); $d->setTimezone(new DateTimeZone('UTC')); return $d->format('Y-m-d H:i:s'); }
function af_mes_nome($m) { $n = array(1 => 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'); return $n[(int)$m] ?? ''; }

function af_tabelas() {
  static $ok = false; if ($ok) return; $ok = true;
  $db = af_db();
  $db->exec("CREATE TABLE IF NOT EXISTS tb_aud_lanc (idAud BIGINT AUTO_INCREMENT PRIMARY KEY, al_tabela VARCHAR(10) NOT NULL, al_acao VARCHAR(10) NOT NULL, al_idLanc INT NOT NULL, al_antes LONGTEXT NULL, al_depois LONGTEXT NULL, al_quando DATETIME(6) NOT NULL, al_idUsuario INT NULL, al_nomeUsuario VARCHAR(150) NULL, al_tela VARCHAR(200) NULL, al_ip VARCHAR(45) NULL, KEY k_quando (al_quando), KEY k_lanc (al_tabela, al_idLanc), KEY k_usu (al_idUsuario)) DEFAULT CHARSET=utf8");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_fechamento (idFech INT AUTO_INCREMENT PRIMARY KEY, fc_ano INT NOT NULL, fc_mes INT NOT NULL, fc_versao INT NOT NULL DEFAULT 1, fc_dados LONGTEXT NOT NULL, fc_hash CHAR(64) NOT NULL, fc_idUsuario INT NULL, fc_nomeUsuario VARCHAR(150) NULL, fc_quando DATETIME NULL, fc_obs TEXT NULL, KEY k_mes (fc_ano, fc_mes)) DEFAULT CHARSET=utf8");
}

/* ---------------- gatilhos no banco (registram mudanças feitas por QUALQUER tela) ---------------- */
function af_colunas($tabela) {
  return af_db()->query("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = " . af_db()->quote($tabela) . " ORDER BY ordinal_position")->fetchAll(PDO::FETCH_COLUMN);
}
function af_criar_gatilhos() {
  $db = af_db(); af_tabelas(); $res = array();
  foreach (array('tb_entrada' => array('entrada', 'idEntrada'), 'tb_saida' => array('saida', 'idSaida')) as $tb => $x) {
    list($rot, $pk) = $x; $cols = af_colunas($tb);
    if (!$cols || !in_array($pk, $cols, true)) { $res[] = array(false, "$tb sem a coluna $pk"); continue; }
    $obj = function ($pref) use ($cols) { $p = array(); foreach ($cols as $c) $p[] = "'" . $c . "', " . $pref . ".`" . $c . "`"; return 'JSON_OBJECT(' . implode(', ', $p) . ')'; };
    $ins = "INSERT INTO tb_aud_lanc (al_tabela, al_acao, al_idLanc, al_antes, al_depois, al_quando, al_idUsuario, al_nomeUsuario, al_tela) VALUES ";
    $sqls = array(
      "trg_aud_{$rot}_ins" => "CREATE TRIGGER trg_aud_{$rot}_ins AFTER INSERT ON $tb FOR EACH ROW $ins ('$rot', 'incluiu', NEW.`$pk`, NULL, " . $obj('NEW') . ", UTC_TIMESTAMP(6), @aud_uid, @aud_nome, @aud_tela)",
      "trg_aud_{$rot}_upd" => "CREATE TRIGGER trg_aud_{$rot}_upd AFTER UPDATE ON $tb FOR EACH ROW BEGIN IF " . $obj('OLD') . " <> " . $obj('NEW') . " THEN $ins ('$rot', 'alterou', OLD.`$pk`, " . $obj('OLD') . ", " . $obj('NEW') . ", UTC_TIMESTAMP(6), @aud_uid, @aud_nome, @aud_tela); END IF; END",
      "trg_aud_{$rot}_del" => "CREATE TRIGGER trg_aud_{$rot}_del AFTER DELETE ON $tb FOR EACH ROW $ins ('$rot', 'excluiu', OLD.`$pk`, " . $obj('OLD') . ", NULL, UTC_TIMESTAMP(6), @aud_uid, @aud_nome, @aud_tela)",
    );
    foreach ($sqls as $nome => $sql) {
      try { $db->exec("DROP TRIGGER IF EXISTS $nome"); $db->exec($sql); $res[] = array(true, $nome); }
      catch (Throwable $e) { $res[] = array(false, "$nome: " . $e->getMessage()); }
    }
  }
  return $res;
}
function af_gatilhos_ativos() {
  try { return (int)af_db()->query("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema = DATABASE() AND trigger_name LIKE 'trg_aud_%'")->fetchColumn(); } catch (Throwable $e) { return 0; }
}

/* ---------------- fechamento do mês ---------------- */
function af_caixas() { return af_db()->query("SELECT idCaixa, caixa_nome FROM tb_tipo_caixa ORDER BY idCaixa")->fetchAll(); }
// "fotografia" de um caixa num mês: todos os lançamentos (id, data, código, valor, nome) e os totais
function af_foto_caixa($cx, $ano, $mes) {
  $db = af_db(); $ini = sprintf('%04d-%02d-01', $ano, $mes); $fim = date('Y-m-t', strtotime($ini));
  $st = $db->prepare("SELECT idEntrada AS id, ent_data AS d, ent_idOperacao AS op, ROUND(ent_valor, 2) AS v, ent_nomeContribuinte AS n FROM tb_entrada WHERE ent_idCaixa = ? AND ent_data BETWEEN ? AND ? ORDER BY idEntrada"); $st->execute(array($cx, $ini, $fim)); $e = $st->fetchAll();
  $st = $db->prepare("SELECT idSaida AS id, sai_data AS d, sai_idOperacao AS op, ROUND(sai_valor, 2) AS v, sai_nomeRecebedor AS n FROM tb_saida WHERE sai_idCaixa = ? AND sai_data BETWEEN ? AND ? ORDER BY idSaida"); $st->execute(array($cx, $ini, $fim)); $s = $st->fetchAll();
  $norm = function ($l) { return array('id' => (int)$l['id'], 'd' => (string)$l['d'], 'op' => (int)$l['op'], 'v' => round((float)$l['v'], 2), 'n' => trim((string)$l['n'])); };
  $e = array_map($norm, $e); $s = array_map($norm, $s);
  $te = 0.0; foreach ($e as $l) $te += $l['v']; $ts = 0.0; foreach ($s as $l) $ts += $l['v'];
  // saldo: fundos usam o cálculo dos fundos (transporte de saldo); os demais, entradas - saídas acumuladas
  $saldoIni = null; $saldoFim = null;
  if (is_file(__DIR__ . '/../_fundos/base.php')) {
    try { require_once __DIR__ . '/../_fundos/base.php'; $f = $db->prepare("SELECT COUNT(*) FROM tb_fundo WHERE fu_idCaixa = ?"); $f->execute(array($cx));
      if ((int)$f->fetchColumn()) { $x = fp_extrato($cx, $ano, $mes); $saldoIni = $x['mes']['abertura'] ? $x['mes']['ini'] : $x['mes']['antes'] + $x['mes']['aj']; $saldoFim = $x['mes']['fim']; } } catch (Throwable $ex) { }
  }
  if ($saldoFim === null) {
    $a = $db->prepare("SELECT (SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE ent_idCaixa = ? AND ent_data < ?) - (SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_idCaixa = ? AND sai_data < ?)"); $a->execute(array($cx, $ini, $cx, $ini));
    $saldoIni = round((float)$a->fetchColumn(), 2); $saldoFim = round($saldoIni + $te - $ts, 2);
  }
  return array('e' => $e, 's' => $s, 'te' => round($te, 2), 'ts' => round($ts, 2), 'ini' => round((float)$saldoIni, 2), 'fim' => round((float)$saldoFim, 2));
}
function af_foto_mes($ano, $mes) { $r = array(); foreach (af_caixas() as $c) { $f = af_foto_caixa((int)$c['idCaixa'], $ano, $mes); $f['nome'] = $c['caixa_nome']; $r[(int)$c['idCaixa']] = $f; } return $r; }
function af_hash_caixa($f) { return hash('sha256', json_encode(array($f['e'], $f['s']), JSON_UNESCAPED_UNICODE)); }
function af_hash_mes($foto) { $h = array(); foreach ($foto as $cx => $f) $h[$cx] = af_hash_caixa($f); ksort($h); return hash('sha256', json_encode($h)); }
function af_ultimo_fechamento($ano, $mes) { $st = af_db()->prepare("SELECT * FROM tb_fechamento WHERE fc_ano = ? AND fc_mes = ? ORDER BY fc_versao DESC LIMIT 1"); $st->execute(array($ano, $mes)); return $st->fetch() ?: null; }
// compara a fotografia guardada com o que está no banco hoje
function af_diferencas($guardada, $atual) {
  $out = array();
  foreach ($guardada as $cx => $g) {
    $a = $atual[$cx] ?? array('e' => array(), 's' => array());
    foreach (array('e' => 'Entrada', 's' => 'Saída') as $t => $rot) {
      $ga = array(); foreach ($g[$t] as $l) $ga[$l['id']] = $l; $aa = array(); foreach ($a[$t] as $l) $aa[$l['id']] = $l;
      foreach ($ga as $id => $l) { if (!isset($aa[$id])) $out[] = array('cx' => $g['nome'], 'tipo' => $rot, 'id' => $id, 'o' => 'saiu do mês ou foi excluído', 'antes' => $l, 'agora' => null);
        elseif ($aa[$id] != $l) $out[] = array('cx' => $g['nome'], 'tipo' => $rot, 'id' => $id, 'o' => 'alterado', 'antes' => $l, 'agora' => $aa[$id]); }
      foreach ($aa as $id => $l) if (!isset($ga[$id])) $out[] = array('cx' => $g['nome'], 'tipo' => $rot, 'id' => $id, 'o' => 'incluído depois do fechamento', 'antes' => null, 'agora' => $l);
    }
  }
  foreach ($atual as $cx => $a) if (!isset($guardada[$cx]) && ($a['e'] || $a['s'])) foreach (array('e' => 'Entrada', 's' => 'Saída') as $t => $rot) foreach ($a[$t] as $l) $out[] = array('cx' => $a['nome'], 'tipo' => $rot, 'id' => $l['id'], 'o' => 'incluído depois do fechamento', 'antes' => null, 'agora' => $l);
  return $out;
}

/* =================== Pacote 2: códigos e transferências (06/11/2026) =================== */
function af_tabelas2() {
  static $ok = false; if ($ok) return; $ok = true; af_tabelas();
  $db = af_db();
  $db->exec("CREATE TABLE IF NOT EXISTS tb_codigo_caixa (cc_tipo CHAR(1) NOT NULL, cc_numero INT NOT NULL, cc_idCaixa INT NOT NULL, PRIMARY KEY (cc_tipo, cc_idCaixa, cc_numero)) DEFAULT CHARSET=utf8");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_aud_codigo (idAudCod BIGINT AUTO_INCREMENT PRIMARY KEY, ac_tipo CHAR(1) NOT NULL, ac_acao VARCHAR(10) NOT NULL, ac_antes LONGTEXT NULL, ac_depois LONGTEXT NULL, ac_quando DATETIME(6) NOT NULL, ac_idUsuario INT NULL, ac_nomeUsuario VARCHAR(150) NULL, ac_tela VARCHAR(200) NULL, KEY k_q (ac_quando)) DEFAULT CHARSET=utf8");
}
// trava: código com lançamentos não muda de número nem é excluído; toda mudança de código fica registrada
function af_criar_gatilhos_codigos() {
  $db = af_db(); af_tabelas2(); $res = array();
  foreach (array('e' => array('tb_codigo_entrada', 'codE_numero', 'tb_entrada', 'ent_idOperacao'), 's' => array('tb_codigo_saida', 'codS_numero', 'tb_saida', 'sai_idOperacao')) as $t => $x) {
    list($tb, $num, $tl, $op) = $x; $cols = af_colunas($tb);
    if (!$cols || !in_array($num, $cols, true)) { $res[] = array(false, "$tb sem a coluna $num"); continue; }
    $obj = function ($pref) use ($cols) { $p = array(); foreach ($cols as $c) $p[] = "'" . $c . "', " . $pref . ".`" . $c . "`"; return 'JSON_OBJECT(' . implode(', ', $p) . ')'; };
    $ins = "INSERT INTO tb_aud_codigo (ac_tipo, ac_acao, ac_antes, ac_depois, ac_quando, ac_idUsuario, ac_nomeUsuario, ac_tela) VALUES ";
    $sqls = array(
      "trg_cod_{$t}_trava_upd" => "CREATE TRIGGER trg_cod_{$t}_trava_upd BEFORE UPDATE ON $tb FOR EACH ROW BEGIN IF NEW.`$num` <> OLD.`$num` AND EXISTS (SELECT 1 FROM $tl WHERE `$op` = OLD.`$num` LIMIT 1) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Este codigo ja tem lancamentos: o numero dele nao pode mudar (so a descricao).'; END IF; END",
      "trg_cod_{$t}_trava_del" => "CREATE TRIGGER trg_cod_{$t}_trava_del BEFORE DELETE ON $tb FOR EACH ROW BEGIN IF EXISTS (SELECT 1 FROM $tl WHERE `$op` = OLD.`$num` LIMIT 1) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Este codigo ja tem lancamentos: nao pode ser excluido.'; END IF; END",
      "trg_cod_{$t}_log_ins" => "CREATE TRIGGER trg_cod_{$t}_log_ins AFTER INSERT ON $tb FOR EACH ROW $ins ('$t', 'incluiu', NULL, " . $obj('NEW') . ", UTC_TIMESTAMP(6), @aud_uid, @aud_nome, @aud_tela)",
      "trg_cod_{$t}_log_upd" => "CREATE TRIGGER trg_cod_{$t}_log_upd AFTER UPDATE ON $tb FOR EACH ROW BEGIN IF " . $obj('OLD') . " <> " . $obj('NEW') . " THEN $ins ('$t', 'alterou', " . $obj('OLD') . ", " . $obj('NEW') . ", UTC_TIMESTAMP(6), @aud_uid, @aud_nome, @aud_tela); END IF; END",
      "trg_cod_{$t}_log_del" => "CREATE TRIGGER trg_cod_{$t}_log_del AFTER DELETE ON $tb FOR EACH ROW $ins ('$t', 'excluiu', " . $obj('OLD') . ", NULL, UTC_TIMESTAMP(6), @aud_uid, @aud_nome, @aud_tela)",
    );
    foreach ($sqls as $nome => $sql) { try { $db->exec("DROP TRIGGER IF EXISTS $nome"); $db->exec($sql); $res[] = array(true, $nome); } catch (Throwable $e) { $res[] = array(false, "$nome: " . $e->getMessage()); } }
  }
  return $res;
}
function af_codigos($t) {
  try { return $t === 'e' ? af_db()->query("SELECT codE_numero AS num, codE_descricao AS descr FROM tb_codigo_entrada ORDER BY codE_numero")->fetchAll() : af_db()->query("SELECT codS_numero AS num, codS_descricao AS descr FROM tb_codigo_saida ORDER BY codS_numero")->fetchAll(); } catch (Throwable $e) { return array(); }
}
function af_codigos_do_caixa($t, $cx) { $st = af_db()->prepare("SELECT cc_numero FROM tb_codigo_caixa WHERE cc_tipo = ? AND cc_idCaixa = ?"); $st->execute(array($t, $cx)); return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN)); }
// sugestão pelo histórico: códigos usados no caixa nos últimos 24 meses
function af_codigos_historico($t, $cx) {
  $sql = $t === 'e' ? "SELECT DISTINCT ent_idOperacao FROM tb_entrada WHERE ent_idCaixa = ? AND ent_data >= DATE_SUB(CURDATE(), INTERVAL 24 MONTH)" : "SELECT DISTINCT sai_idOperacao FROM tb_saida WHERE sai_idCaixa = ? AND sai_data >= DATE_SUB(CURDATE(), INTERVAL 24 MONTH)";
  $st = af_db()->prepare($sql); $st->execute(array($cx)); return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/* ---------------- alertas ---------------- */
function af_alertas($de, $ate) {
  $db = af_db(); af_tabelas2(); $out = array('fora' => array(), 'sempar' => array(), 'dup' => array(), 'alto' => array());
  // 1) código fora da lista do caixa (só caixas que já têm lista definida)
  foreach (array('e' => array('tb_entrada', 'ent', 'idEntrada', 'ent_nomeContribuinte'), 's' => array('tb_saida', 'sai', 'idSaida', 'sai_nomeRecebedor')) as $t => $x) {
    list($tb, $p, $pk, $nm) = $x;
    $st = $db->prepare("SELECT l.$pk AS id, l.{$p}_data AS data, l.{$p}_idCaixa AS cx, l.{$p}_idOperacao AS op, l.{$p}_valor AS valor, l.$nm AS nome FROM $tb l WHERE l.{$p}_data BETWEEN ? AND ? AND EXISTS (SELECT 1 FROM tb_codigo_caixa c WHERE c.cc_tipo = '$t' AND c.cc_idCaixa = l.{$p}_idCaixa) AND NOT EXISTS (SELECT 1 FROM tb_codigo_caixa c WHERE c.cc_tipo = '$t' AND c.cc_idCaixa = l.{$p}_idCaixa AND c.cc_numero = l.{$p}_idOperacao) ORDER BY l.{$p}_data DESC LIMIT 200");
    $st->execute(array($de, $ate)); foreach ($st->fetchAll() as $r) { $r['tipo'] = $t; $out['fora'][] = $r; }
  }
  // 2) transferência sem par: saída com código 290 (Fundo Patrimonial) ou 218 (Repasse) sem entrada do mesmo valor em outro caixa (até 3 dias de diferença);
  //    entrada 99 (Fundo Patrimonial) sem saída do mesmo valor em outro caixa (fora transporte de saldo e saldo de abertura)
  $temFR = (int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'tb_fundo_repasse'")->fetchColumn() > 0;
  $temFT = (int)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'tb_fundo_transporte'")->fetchColumn() > 0;
  $st = $db->prepare("SELECT s.idSaida AS id, s.sai_data AS data, s.sai_idCaixa AS cx, s.sai_idOperacao AS op, s.sai_valor AS valor, s.sai_nomeRecebedor AS nome FROM tb_saida s
    WHERE s.sai_data BETWEEN ? AND ? AND s.sai_idOperacao IN (290, 218)" . ($temFR ? " AND s.idSaida NOT IN (SELECT fr_idSaida FROM tb_fundo_repasse WHERE fr_idSaida IS NOT NULL)" : "") . "
    AND NOT EXISTS (SELECT 1 FROM tb_entrada e WHERE e.ent_idCaixa <> s.sai_idCaixa AND ABS(e.ent_valor - s.sai_valor) < 0.005 AND ABS(DATEDIFF(e.ent_data, s.sai_data)) <= 3) ORDER BY s.sai_data DESC LIMIT 200");
  $st->execute(array($de, $ate)); foreach ($st->fetchAll() as $r) { $r['tipo'] = 's'; $out['sempar'][] = $r; }
  $st = $db->prepare("SELECT e.idEntrada AS id, e.ent_data AS data, e.ent_idCaixa AS cx, e.ent_idOperacao AS op, e.ent_valor AS valor, e.ent_nomeContribuinte AS nome FROM tb_entrada e
    WHERE e.ent_data BETWEEN ? AND ? AND e.ent_idOperacao = 99 AND e.ent_nomeContribuinte NOT LIKE 'SALDO DE ABERTURA%'" . ($temFT ? " AND e.idEntrada NOT IN (SELECT idEntrada FROM tb_fundo_transporte)" : "") . ($temFR ? " AND e.idEntrada NOT IN (SELECT fr_idEntrada FROM tb_fundo_repasse WHERE fr_idEntrada IS NOT NULL)" : "") . "
    AND NOT EXISTS (SELECT 1 FROM tb_saida s WHERE s.sai_idCaixa <> e.ent_idCaixa AND ABS(s.sai_valor - e.ent_valor) < 0.005 AND ABS(DATEDIFF(s.sai_data, e.ent_data)) <= 3) ORDER BY e.ent_data DESC LIMIT 200");
  $st->execute(array($de, $ate)); foreach ($st->fetchAll() as $r) { $r['tipo'] = 'e'; $out['sempar'][] = $r; }
  // 3) possíveis duplicados: mesmo caixa, código, valor, data e nome
  foreach (array('e' => array('tb_entrada', 'ent', 'idEntrada', 'ent_nomeContribuinte'), 's' => array('tb_saida', 'sai', 'idSaida', 'sai_nomeRecebedor')) as $t => $x) {
    list($tb, $p, $pk, $nm) = $x;
    $st = $db->prepare("SELECT GROUP_CONCAT($pk ORDER BY $pk) AS ids, COUNT(*) AS n, {$p}_data AS data, {$p}_idCaixa AS cx, {$p}_idOperacao AS op, {$p}_valor AS valor, MIN($nm) AS nome FROM $tb WHERE {$p}_data BETWEEN ? AND ? GROUP BY {$p}_idCaixa, {$p}_idOperacao, ROUND({$p}_valor, 2), {$p}_data, UPPER(TRIM($nm)) HAVING COUNT(*) > 1 ORDER BY {$p}_data DESC LIMIT 100");
    $st->execute(array($de, $ate)); foreach ($st->fetchAll() as $r) { $r['tipo'] = $t; $out['dup'][] = $r; }
  }
  // 4) valor muito acima do comum para aquele caixa e código (mais de 3x a mediana dos últimos 12 meses, e pelo menos R$ 300 acima)
  foreach (array('e' => array('tb_entrada', 'ent', 'idEntrada', 'ent_nomeContribuinte'), 's' => array('tb_saida', 'sai', 'idSaida', 'sai_nomeRecebedor')) as $t => $x) {
    list($tb, $p, $pk, $nm) = $x;
    $hist = array(); $st = $db->prepare("SELECT {$p}_idCaixa AS cx, {$p}_idOperacao AS op, {$p}_valor AS v FROM $tb WHERE {$p}_data BETWEEN DATE_SUB(?, INTERVAL 12 MONTH) AND ? AND {$p}_idOperacao NOT IN (290, 99)");
    $st->execute(array($ate, $ate)); foreach ($st->fetchAll() as $r) $hist[$r['cx'] . '|' . $r['op']][] = (float)$r['v'];
    $med = array(); foreach ($hist as $k => $vs) { if (count($vs) < 6) continue; sort($vs); $med[$k] = $vs[(int)floor(count($vs) / 2)]; }
    $st = $db->prepare("SELECT $pk AS id, {$p}_data AS data, {$p}_idCaixa AS cx, {$p}_idOperacao AS op, {$p}_valor AS valor, $nm AS nome FROM $tb WHERE {$p}_data BETWEEN ? AND ? AND {$p}_idOperacao NOT IN (290, 99) ORDER BY {$p}_valor DESC LIMIT 2000");
    $st->execute(array($de, $ate));
    foreach ($st->fetchAll() as $r) { $k = $r['cx'] . '|' . $r['op']; if (!isset($med[$k]) || $med[$k] <= 0) continue; if ((float)$r['valor'] > 3 * $med[$k] && (float)$r['valor'] - $med[$k] >= 300) { $r['tipo'] = $t; $r['mediana'] = $med[$k]; $out['alto'][] = $r; } }
  }
  return $out;
}

/* =================== Pacote 3: Conselho, banco, comprovantes, aviso (06/11/2026) =================== */
function af_tabelas3() {
  static $ok = false; if ($ok) return; $ok = true; af_tabelas2();
  $db = af_db();
  $db->exec("CREATE TABLE IF NOT EXISTS tb_conciliacao (idConc INT AUTO_INCREMENT PRIMARY KEY, co_ano INT NOT NULL, co_mes INT NOT NULL, co_idCaixa INT NOT NULL, co_banco DECIMAL(12,2) NOT NULL DEFAULT 0, co_especie DECIMAL(12,2) NOT NULL DEFAULT 0, co_sistema DECIMAL(12,2) NOT NULL DEFAULT 0, co_obs TEXT NULL, co_arquivo VARCHAR(200) NULL, co_idUsuario INT NULL, co_nomeUsuario VARCHAR(150) NULL, co_quando DATETIME NULL, UNIQUE KEY uk (co_ano, co_mes, co_idCaixa)) DEFAULT CHARSET=utf8");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_comprovante (idComp INT AUTO_INCREMENT PRIMARY KEY, cp_idSaida INT NOT NULL, cp_arquivo VARCHAR(200) NOT NULL, cp_nome VARCHAR(200) NULL, cp_mime VARCHAR(80) NULL, cp_tamanho INT NULL, cp_idUsuario INT NULL, cp_nomeUsuario VARCHAR(150) NULL, cp_quando DATETIME NULL, cp_status TINYINT NOT NULL DEFAULT 1, KEY k_s (cp_idSaida)) DEFAULT CHARSET=utf8");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_af_config (cf_chave VARCHAR(40) PRIMARY KEY, cf_valor TEXT NULL) DEFAULT CHARSET=utf8");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_alerta_visto (av_chave CHAR(40) PRIMARY KEY, av_quando DATETIME NULL) DEFAULT CHARSET=utf8");
}
function af_config($k, $padrao = null) { try { $st = af_db()->prepare("SELECT cf_valor FROM tb_af_config WHERE cf_chave = ?"); $st->execute(array($k)); $v = $st->fetchColumn(); return $v === false ? $padrao : $v; } catch (Throwable $e) { return $padrao; } }
function af_config_grava($k, $v) { af_db()->prepare("REPLACE INTO tb_af_config (cf_chave, cf_valor) VALUES (?, ?)")->execute(array($k, (string)$v)); }
// pasta dos comprovantes: FORA da pasta pública do site (ninguém abre pelo endereço, só pelo sistema com permissão)
function af_pasta_arquivos() { $p = dirname(realpath(__DIR__ . '/..')) . '/arquivos-@@SLUG@@'; if (!is_dir($p)) @mkdir($p, 0750, true); return $p; }

// caixas que o usuário logado cuida (mesma regra do resto do sistema)
function af_caixas_do_usuario($uid, $niv) {
  $todos = array_map('intval', array_column(af_caixas(), 'idCaixa'));
  if ($niv === 1) return $todos;
  $mis = 2; try { if (function_exists('alt_caixa_missoes')) { $m = (int)alt_caixa_missoes(); if ($m > 0) $mis = $m; } } catch (Throwable $e) { }
  $dep = array(); try { $dep = array_map('intval', af_db()->query("SELECT dep_idCaixa FROM tb_departamento WHERE dep_idCaixa > 0")->fetchAll(PDO::FETCH_COLUMN)); } catch (Throwable $e) { }
  $fundos = array(); try { foreach (af_db()->query("SELECT fu_idCaixa, fu_idCaixaOrigem FROM tb_fundo WHERE fu_status = 1") as $f) $fundos[(int)$f['fu_idCaixa']] = (int)$f['fu_idCaixaOrigem']; } catch (Throwable $e) { }
  $base = array();
  if ($niv === 2 || $niv === 4) { foreach ($todos as $c) if ($c !== $mis && !in_array($c, $dep, true) && !isset($fundos[$c])) $base[] = $c; }
  elseif ($niv === 6) $base = array($mis);
  elseif ($niv === 7) { $c = 0; if (is_file(__DIR__ . '/../_fundos/base.php')) { require_once __DIR__ . '/../_fundos/base.php'; $c = fp_cx_departamento($uid); } else $c = (int)($_SESSION['__alt_cx_dep'] ?? 0); if ($c) $base = array($c); }
  foreach ($fundos as $fc => $orig) if (in_array($orig, $base, true)) $base[] = $fc;   // + o fundo do seu setor
  return array_values(array_unique($base));
}

// saídas sem comprovante acima do limite
function af_sem_comprovante($de, $ate) {
  $lim = (float)af_config('limite_comprovante', '300');
  $st = af_db()->prepare("SELECT s.idSaida AS id, s.sai_data AS data, s.sai_idCaixa AS cx, s.sai_idOperacao AS op, s.sai_valor AS valor, s.sai_nomeRecebedor AS nome FROM tb_saida s WHERE s.sai_data BETWEEN ? AND ? AND s.sai_valor >= ? AND s.sai_idOperacao NOT IN (290) AND NOT EXISTS (SELECT 1 FROM tb_comprovante c WHERE c.cp_idSaida = s.idSaida AND c.cp_status = 1) ORDER BY s.sai_data DESC LIMIT 300");
  $st->execute(array($de, $ate, $lim)); $r = $st->fetchAll(); foreach ($r as &$x) $x['tipo'] = 's'; return $r;
}
// aviso para o presidente: alertas que ele ainda não viu (últimos 60 dias)
function af_alertas_todos($de, $ate) { af_tabelas3(); $A = af_alertas($de, $ate); $A['semcomp'] = af_sem_comprovante($de, $ate); return $A; }
function af_chave_alerta($k, $r) { return sha1($k . '|' . ($r['tipo'] ?? '') . '|' . ($r['ids'] ?? $r['id'] ?? '') . '|' . round((float)($r['valor'] ?? 0), 2)); }
function af_alertas_novos() {
  try {
    $hoje = date('Y-m-d'); $A = af_alertas_todos(date('Y-m-d', strtotime('-60 days')), $hoje);
    $vistos = array_flip(af_db()->query("SELECT av_chave FROM tb_alerta_visto")->fetchAll(PDO::FETCH_COLUMN)); $n = 0;
    foreach ($A as $k => $lista) foreach ($lista as $r) if (!isset($vistos[af_chave_alerta($k, $r)])) $n++;
    return $n;
  } catch (Throwable $e) { return 0; }
}
function af_marcar_vistos($A) { $st = af_db()->prepare("INSERT IGNORE INTO tb_alerta_visto (av_chave, av_quando) VALUES (?, NOW())"); foreach ($A as $k => $lista) foreach ($lista as $r) $st->execute(array(af_chave_alerta($k, $r))); }

/* =================== Comprovantes leves + relatório com as notas (06/11/2026) =================== */
function af_tabelas4() {
  static $ok = false; if ($ok) return; $ok = true; af_tabelas3();
  try { af_db()->exec("ALTER TABLE tb_comprovante ADD COLUMN IF NOT EXISTS cp_preview TEXT NULL"); } catch (Throwable $e) { }
}
// reduz a foto (celular ~4 MB -> ~250 KB) mantendo a nota legível; devolve [arquivo final, mime, tamanho]
function af_reduzir_imagem($origem, $destinoSemExt) {
  if (!function_exists('imagecreatefromstring')) return null;
  $bin = @file_get_contents($origem); if ($bin === false) return null;
  $im = @imagecreatefromstring($bin); if (!$im) return null;
  // corrige a rotação de fotos de celular
  if (function_exists('exif_read_data')) { $ex = @exif_read_data($origem); $o = (int)($ex['Orientation'] ?? 1);
    if ($o === 3) $im = imagerotate($im, 180, 0); elseif ($o === 6) $im = imagerotate($im, -90, 0); elseif ($o === 8) $im = imagerotate($im, 90, 0); }
  $w = imagesx($im); $h = imagesy($im); $max = 1800; $esc = min(1, $max / max($w, $h));
  $nw = (int)round($w * $esc); $nh = (int)round($h * $esc);
  $novo = imagecreatetruecolor($nw, $nh); imagefill($novo, 0, 0, imagecolorallocate($novo, 255, 255, 255));
  imagecopyresampled($novo, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
  $dest = $destinoSemExt . '.jpg'; imagejpeg($novo, $dest, 78); imagedestroy($im); imagedestroy($novo);
  return is_file($dest) ? array(basename($dest), 'image/jpeg', filesize($dest)) : null;
}
// PDF -> imagens das páginas (até 4), para imprimir junto do relatório. Usa o que o servidor tiver (Imagick ou pdftoppm).
function af_pdf_para_imagens($pdf, $baseSemExt) {
  $saida = array();
  try {
    if (class_exists('Imagick')) {
      $im = new Imagick(); $im->setResolution(130, 130); $im->readImage($pdf . '[0-3]');
      foreach ($im as $i => $pg) { $pg->setImageBackgroundColor('white'); $pg = $pg->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN); $pg->setImageFormat('jpeg'); $pg->setImageCompressionQuality(78); $f = $baseSemExt . '_p' . ($i + 1) . '.jpg'; $pg->writeImage($f); $saida[] = basename($f); }
      if ($saida) return $saida;
    }
  } catch (Throwable $e) { }
  if (function_exists('shell_exec') && trim((string)@shell_exec('command -v pdftoppm 2>/dev/null')) !== '') {
    @shell_exec('pdftoppm -jpeg -jpegopt quality=78 -r 130 -l 4 ' . escapeshellarg($pdf) . ' ' . escapeshellarg($baseSemExt . '_p') . ' 2>/dev/null');
    foreach (glob($baseSemExt . '_p*.jpg') ?: array() as $f) $saida[] = basename($f);
    sort($saida);
  }
  return $saida;
}
function af_preview_comprovante($c) {
  $pasta = af_pasta_arquivos();
  if (strpos((string)$c['cp_mime'], 'image/') === 0) return array(basename($c['cp_arquivo']));
  if (!empty($c['cp_preview'])) { $l = array_filter(explode(',', $c['cp_preview'])); $ok = true; foreach ($l as $f) if (!is_file($pasta . '/' . $f)) $ok = false; if ($ok && $l) return $l; }
  $l = af_pdf_para_imagens($pasta . '/' . basename($c['cp_arquivo']), $pasta . '/prev_' . (int)$c['idComp']);
  if ($l) { try { af_db()->prepare("UPDATE tb_comprovante SET cp_preview = ? WHERE idComp = ?")->execute(array(implode(',', $l), (int)$c['idComp'])); } catch (Throwable $e) { } }
  return $l;
}
