<?php
// Lançamentos das congregações (link + PIN + aprovação) — @@SIGLA@@ — 31/10/2026
// Funções comuns: banco, tabelas, caixas visíveis por nível, aprovação.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (defined('LC_BASE_OK')) return;
define('LC_BASE_OK', 1);
@date_default_timezone_set('America/Fortaleza');

/* ------------------------- banco ------------------------- */
function lc_db() {
  static $db = null;
  if ($db) return $db;
  if (!defined('DBNAME')) { @include_once __DIR__ . '/../bd/PDOConn.php'; }
  $db = new PDO('mysql:host=' . SERVER . ';dbname=' . DBNAME . ';charset=utf8', USER, PASSWORD, array(
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8',
  ));
  lc_instalar($db);
  return $db;
}
function lc_instalar($db) {
  static $feito = false;
  if ($feito) return;
  $feito = true;
  $db->exec("CREATE TABLE IF NOT EXISTS tb_lc_link (
    idLink INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    lk_idCongregacao INT NOT NULL,
    lk_token VARCHAR(64) NOT NULL,
    lk_pin_hash VARCHAR(255) NOT NULL,
    lk_caixas VARCHAR(100) NOT NULL DEFAULT '1',
    lk_responsavel VARCHAR(150) NULL,
    lk_ativo TINYINT NOT NULL DEFAULT 1,
    lk_falhas INT NOT NULL DEFAULT 0,
    lk_bloqueado_ate DATETIME NULL,
    lk_criado DATETIME NULL,
    lk_idUsuario INT NULL,
    lk_nomeUsuario VARCHAR(150) NULL,
    lk_ultimo_uso DATETIME NULL,
    UNIQUE KEY ux_lc_token (lk_token),
    KEY ix_lc_cong (lk_idCongregacao)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_lc_lote (
    idLote INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    lt_idLink INT NOT NULL,
    lt_idCongregacao INT NOT NULL,
    lt_idCaixa INT NOT NULL,
    lt_status VARCHAR(20) NOT NULL DEFAULT 'rascunho',
    lt_responsavel VARCHAR(150) NULL,
    lt_obs TEXT NULL,
    lt_criado DATETIME NULL,
    lt_enviado DATETIME NULL,
    lt_ip VARCHAR(45) NULL,
    lt_idAprovador INT NULL,
    lt_nomeAprovador VARCHAR(150) NULL,
    lt_aprovado_em DATETIME NULL,
    lt_mes_ref CHAR(7) NULL,
    lt_resposta TEXT NULL,
    lt_qtd_aprovada INT NOT NULL DEFAULT 0,
    lt_total_aprovado DECIMAL(12,2) NOT NULL DEFAULT 0,
    KEY ix_lc_status (lt_status),
    KEY ix_lc_link (lt_idLink)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_lc_item (
    idItem INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    it_idLote INT NOT NULL,
    it_idMembro INT NOT NULL DEFAULT 1,
    it_nome VARCHAR(200) NOT NULL,
    it_idOperacao INT NOT NULL,
    it_valor DECIMAL(12,2) NOT NULL,
    it_data DATE NOT NULL,
    it_status VARCHAR(20) NOT NULL DEFAULT 'pendente',
    it_idEntrada INT NULL,
    it_data_caixa DATE NULL,
    it_motivo VARCHAR(255) NULL,
    it_criado DATETIME NULL,
    KEY ix_lc_lote (it_idLote)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

/* ------------------------- utilidades ------------------------- */
function lc_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function lc_agora() { return date('Y-m-d H:i:s'); }
function lc_hoje() { return date('Y-m-d'); }
function lc_br($d) { $d = (string)$d; return preg_match('#^(\d{4})-(\d{2})-(\d{2})#', $d, $m) ? $m[3] . '/' . $m[2] . '/' . $m[1] : $d; }
function lc_br_dt($d) { $d = (string)$d; return preg_match('#^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})#', $d, $m) ? $m[3] . '/' . $m[2] . '/' . $m[1] . ' ' . $m[4] . ':' . $m[5] : lc_br($d); }
function lc_moeda($v) { return number_format((float)$v, 2, ',', '.'); }
function lc_data_ok($d) { return is_string($d) && preg_match('#^(\d{4})-(\d{2})-(\d{2})$#', $d, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]); }
function lc_valor($s) {
  $s = trim(str_replace(array('R$', ' ', "\xc2\xa0"), '', (string)$s));
  if (strpos($s, ',') !== false) $s = str_replace(',', '.', str_replace('.', '', $s));
  if (!preg_match('/^\d{1,9}(\.\d{1,2})?$/', $s)) return null;
  $v = round((float)$s, 2);
  return $v > 0 ? $v : null;
}
function lc_aleatorio($bytes) { return bin2hex(random_bytes($bytes)); }
function lc_pin_novo() { return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT); }
function lc_mes_nome($ym) {
  $n = array('01' => 'Janeiro', '02' => 'Fevereiro', '03' => 'Março', '04' => 'Abril', '05' => 'Maio', '06' => 'Junho',
             '07' => 'Julho', '08' => 'Agosto', '09' => 'Setembro', '10' => 'Outubro', '11' => 'Novembro', '12' => 'Dezembro');
  $p = explode('-', (string)$ym);
  return (isset($p[1], $n[$p[1]]) ? $n[$p[1]] : $ym) . '/' . $p[0];
}
function lc_status_rotulo($s) {
  $m = array('rascunho' => array('cinza', 'Em preparação'), 'enviado' => array('amarelo', 'Aguardando aprovação'),
             'aprovado' => array('ok', 'Aprovado'), 'devolvido' => array('erro', 'Devolvido para correção'),
             'corrigido' => array('cinza', 'Reaberto para correção'));
  $x = isset($m[$s]) ? $m[$s] : array('cinza', $s);
  return '<span class="lc-tag ' . $x[0] . '">' . lc_h($x[1]) . '</span>';
}

/* ------------------------- caixas ------------------------- */
function lc_caixa_missoes() { return defined('TEMA_CAIXA_MISSOES') ? (int)TEMA_CAIXA_MISSOES : 2; }
function lc_caixas_ativas() {
  static $c = null;
  if ($c === null) $c = lc_db()->query("SELECT idCaixa, caixa_nome FROM tb_tipo_caixa WHERE caixa_status = 1 ORDER BY idCaixa")->fetchAll();
  return $c;
}
function lc_caixa_nome($id) {
  foreach (lc_caixas_ativas() as $c) if ((int)$c['idCaixa'] === (int)$id) return $c['caixa_nome'];
  $st = lc_db()->prepare("SELECT caixa_nome FROM tb_tipo_caixa WHERE idCaixa = ?");
  $st->execute(array((int)$id));
  $n = $st->fetchColumn();
  return $n ? $n : ('Caixa ' . (int)$id);
}
// Caixas que não são da igreja: missões + caixas dos departamentos (mesma regra do _tema/caixas.php)
function lc_caixas_separadas() {
  static $l = null;
  if ($l !== null) return $l;
  $l = array(lc_caixa_missoes());
  try {
    $q = lc_db()->query("SHOW COLUMNS FROM tb_departamento LIKE 'dep_idCaixa'");
    if ($q && $q->fetch()) {
      foreach (lc_db()->query("SELECT dep_idCaixa FROM tb_departamento WHERE dep_idCaixa IS NOT NULL AND dep_idCaixa > 0") as $r) $l[] = (int)$r['dep_idCaixa'];
    }
  } catch (Throwable $e) { }
  $l = array_values(array_unique($l));
  return $l;
}
// null = vê todos. Nível 1 todos; 2 (tesouraria) só os caixas da igreja; 6 (missões) só o de missões.
function lc_caixas_visiveis($niv) {
  $niv = (int)$niv;
  if ($niv === 1) return null;
  if ($niv === 6) return array(lc_caixa_missoes());
  if ($niv === 2) {
    $sep = lc_caixas_separadas();
    $ids = array();
    foreach (lc_caixas_ativas() as $c) if (!in_array((int)$c['idCaixa'], $sep, true)) $ids[] = (int)$c['idCaixa'];
    return $ids;
  }
  return array();
}
function lc_sql_caixas($vis, $col) {
  if ($vis === null) return '';
  if (!$vis) return ' AND 1=0';
  return ' AND ' . $col . ' IN (' . implode(',', array_map('intval', $vis)) . ')';
}
function lc_pendentes_qtd($niv) {
  try {
    $vis = lc_caixas_visiveis($niv);
    return (int)lc_db()->query("SELECT COUNT(*) FROM tb_lc_lote WHERE lt_status = 'enviado'" . lc_sql_caixas($vis, 'lt_idCaixa'))->fetchColumn();
  } catch (Throwable $e) { return 0; }
}

/* ------------------------- links ------------------------- */
function lc_link_url($token) {
  $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '@@HOST_SISTEMA@@';
  return 'https://' . $host . '/lancar/?t=' . $token;
}
function lc_link_caixas($link) {
  $ids = array();
  foreach (explode(',', (string)$link['lk_caixas']) as $x) { $x = (int)$x; if ($x > 0) $ids[] = $x; }
  $ativos = array();
  foreach (lc_caixas_ativas() as $c) $ativos[] = (int)$c['idCaixa'];
  return array_values(array_intersect(array_unique($ids), $ativos));
}

/* ------------------------- aprovação ------------------------- */
// Data que vai para o caixa: a do item, se for do mês escolhido; senão hoje (se o mês escolhido é o atual)
// ou o último dia do mês escolhido.
function lc_data_final($dataItem, $ini, $fim, $hoje) {
  if ($dataItem >= $ini && $dataItem <= $fim) return $dataItem;
  if ($hoje >= $ini && $hoje <= $fim) return $hoje;
  return $fim;
}
function lc_aprovar($idLote, $itensSel, $mes, $motivo) {
  list($uid, $niv, $unome) = trava_sessao();
  $db = lc_db();
  $motivo = trim(mb_substr((string)$motivo, 0, 250));
  if (!preg_match('/^\d{4}-\d{2}$/', (string)$mes) || !lc_data_ok($mes . '-01')) return array(false, 'Escolha o mês de lançamento.');
  $ini = $mes . '-01';
  $fim = date('Y-m-t', strtotime($ini));
  $hoje = trava_hoje();
  if ($ini > $hoje) return array(false, 'Não é possível lançar num mês que ainda não começou.');
  $st = $db->prepare("SELECT * FROM tb_lc_lote WHERE idLote = ?");
  $st->execute(array((int)$idLote));
  $lote = $st->fetch();
  if (!$lote || $lote['lt_status'] !== 'enviado') return array(false, 'Esta lista não está mais aguardando aprovação.');
  $vis = lc_caixas_visiveis($niv);
  if ($vis !== null && !in_array((int)$lote['lt_idCaixa'], $vis, true)) return array(false, 'Você não tem permissão para aprovar lançamentos deste caixa.');
  $st = $db->prepare("SELECT * FROM tb_lc_item WHERE it_idLote = ? AND it_status = 'pendente' ORDER BY idItem");
  $st->execute(array((int)$idLote));
  $itens = $st->fetchAll();
  $sel = array_map('intval', (array)$itensSel);
  $aprovar = array(); $recusar = array();
  foreach ($itens as $it) {
    if (in_array((int)$it['idItem'], $sel, true)) {
      $d = lc_data_final($it['it_data'], $ini, $fim, $hoje);
      list($ok, $m, $lib) = trava_verificar($d, $uid, $niv);
      if (!$ok) return array(false, 'Nada foi lançado. ' . $m);
      $it['_data'] = $d; $it['_lib'] = $lib;
      $aprovar[] = $it;
    } else {
      $recusar[] = $it;
    }
  }
  if (!$aprovar) return array(false, 'Marque pelo menos um lançamento para aprovar (ou use "Devolver para correção").');
  if ($recusar && $motivo === '') return array(false, 'Você desmarcou ' . count($recusar) . ' lançamento(s). Escreva o motivo para o tesoureiro da congregação saber.');
  $total = 0.0;
  $db->beginTransaction();
  try {
    $lk = $db->prepare("SELECT lt_status FROM tb_lc_lote WHERE idLote = ? FOR UPDATE");
    $lk->execute(array((int)$idLote));
    if ($lk->fetchColumn() !== 'enviado') { $db->rollBack(); return array(false, 'Esta lista já foi tratada por outra pessoa.'); }
    $ins = $db->prepare("INSERT INTO tb_entrada (ent_idMembro, ent_nomeContribuinte, ent_idOperacao, ent_idCaixa, ent_valor, ent_data, ent_idCongregacao, ent_idUsuario) VALUES (?,?,?,?,?,?,?,?)");
    $upA = $db->prepare("UPDATE tb_lc_item SET it_status = 'aprovado', it_idEntrada = ?, it_data_caixa = ? WHERE idItem = ?");
    foreach ($aprovar as $it) {
      $idM = (int)$it['it_idMembro'];
      $ins->execute(array($idM > 0 ? $idM : 1, $it['it_nome'], (int)$it['it_idOperacao'], (int)$lote['lt_idCaixa'], (float)$it['it_valor'], $it['_data'], (int)$lote['lt_idCongregacao'], (int)$uid));
      $upA->execute(array((int)$db->lastInsertId(), $it['_data'], (int)$it['idItem']));
      $total += (float)$it['it_valor'];
    }
    $upR = $db->prepare("UPDATE tb_lc_item SET it_status = 'recusado', it_motivo = ? WHERE idItem = ?");
    foreach ($recusar as $it) $upR->execute(array($motivo, (int)$it['idItem']));
    $db->prepare("UPDATE tb_lc_lote SET lt_status = 'aprovado', lt_idAprovador = ?, lt_nomeAprovador = ?, lt_aprovado_em = ?, lt_mes_ref = ?, lt_resposta = ?, lt_qtd_aprovada = ?, lt_total_aprovado = ? WHERE idLote = ?")
       ->execute(array((int)$uid, $unome, lc_agora(), $mes, $motivo, count($aprovar), $total, (int)$idLote));
    $db->commit();
  } catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    throw $e;
  }
  foreach ($aprovar as $it) {
    if ($it['_lib'] && function_exists('trava_log')) trava_log($it['_lib'], 'lancamento', $it['_data'], $it['it_valor'], 'Entrada vinda do link da congregação (lista nº ' . (int)$idLote . ')', 'entrada');
  }
  return array(true, count($aprovar) . ' lançamento(s) aprovado(s), total R$ ' . lc_moeda($total) . ' — já estão no caixa de ' . lc_mes_nome($mes) . '.'
               . ($recusar ? ' ' . count($recusar) . ' ficaram recusados.' : ''));
}
function lc_devolver($idLote, $motivo) {
  list($uid, $niv, $unome) = trava_sessao();
  $motivo = trim(mb_substr((string)$motivo, 0, 250));
  if ($motivo === '') return array(false, 'Para devolver, escreva o motivo (o que precisa ser corrigido).');
  $db = lc_db();
  $st = $db->prepare("SELECT * FROM tb_lc_lote WHERE idLote = ?");
  $st->execute(array((int)$idLote));
  $lote = $st->fetch();
  if (!$lote || $lote['lt_status'] !== 'enviado') return array(false, 'Esta lista não está mais aguardando aprovação.');
  $vis = lc_caixas_visiveis($niv);
  if ($vis !== null && !in_array((int)$lote['lt_idCaixa'], $vis, true)) return array(false, 'Você não tem permissão sobre este caixa.');
  $db->prepare("UPDATE tb_lc_lote SET lt_status = 'devolvido', lt_idAprovador = ?, lt_nomeAprovador = ?, lt_aprovado_em = ?, lt_resposta = ? WHERE idLote = ? AND lt_status = 'enviado'")
     ->execute(array((int)$uid, $unome, lc_agora(), $motivo, (int)$idLote));
  return array(true, 'Lista nº ' . (int)$idLote . ' devolvida para a congregação corrigir. Nada entrou no caixa.');
}
