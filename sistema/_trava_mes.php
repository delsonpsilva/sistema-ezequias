<?php
// Trava de mês fechado — @@SIGLA@@ (recriado em 13/10/2026)
// Regra: lança-se só no mês atual (do dia 1º até o fim do mês). Meses anteriores ficam fechados.
// O administrador (nível 1) lança em qualquer data. Os demais só lançam em mês fechado
// com uma liberação aprovada pelo administrador (tb_liberacao_mes), dentro do prazo.
if (defined('TRAVA_MES_OK')) return;
define('TRAVA_MES_OK', 1);

/* ------------------------- tempo e datas ------------------------- */
function trava_tz() { static $tz = null; if ($tz === null) $tz = new DateTimeZone('America/Fortaleza'); return $tz; }
function trava_hoje() { $d = new DateTime('now', trava_tz()); return $d->format('Y-m-d'); }
function trava_agora() { $d = new DateTime('now', trava_tz()); return $d->format('Y-m-d H:i:s'); }
function trava_inicio_mes() { $d = new DateTime('now', trava_tz()); return $d->format('Y-m-01'); }
function trava_fim_mes() { $d = new DateTime('now', trava_tz()); return $d->format('Y-m-t'); }
function trava_data_ok($d) {
  if (!is_string($d) || !preg_match('#^(\d{4})-(\d{2})-(\d{2})$#', $d, $m)) return false;
  return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}
function trava_br($d) {
  $d = (string)$d;
  if (preg_match('#^(\d{4})-(\d{2})-(\d{2})#', $d, $m)) return $m[3] . '/' . $m[2] . '/' . $m[1];
  return $d;
}
function trava_br_dt($d) {
  $d = (string)$d;
  if (preg_match('#^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})#', $d, $m)) return $m[3] . '/' . $m[2] . '/' . $m[1] . ' ' . $m[4] . ':' . $m[5];
  return trava_br($d);
}
function trava_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* ------------------------- sessão e segurança ------------------------- */
function trava_sessao() {
  if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
  $id = isset($_SESSION['idUsuario']) ? (int)$_SESSION['idUsuario'] : 0;
  $niv = isset($_SESSION['nivelUsuario']) ? (int)$_SESSION['nivelUsuario'] : 0;
  $nome = isset($_SESSION['nomeUsuario']) ? (string)$_SESSION['nomeUsuario'] : '';
  return array($id, $niv, $nome);
}
function trava_token() {
  if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
  if (empty($_SESSION['__trava_tk'])) {
    $_SESSION['__trava_tk'] = function_exists('random_bytes') ? bin2hex(random_bytes(16)) : md5(uniqid('', true) . mt_rand());
  }
  return $_SESSION['__trava_tk'];
}
function trava_token_ok() {
  if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
  $tk = isset($_SESSION['__trava_tk']) ? (string)$_SESSION['__trava_tk'] : '';
  if ($tk === '') return false;
  foreach (array('tk', 'token', '_tk', 'csrf') as $k) {
    if (isset($_POST[$k]) && is_string($_POST[$k]) && hash_equals($tk, $_POST[$k])) return true;
  }
  foreach ($_POST as $v) { if (is_string($v) && strlen($v) === strlen($tk) && hash_equals($tk, $v)) return true; }
  return false;
}
function trava_nivel_nome($n) {
  $n = (int)$n;
  $nomes = array(1 => 'Administrador', 2 => 'Tesouraria', 3 => 'Secretaria geral', 4 => 'Tesouraria da congregação',
                 5 => 'Secretaria da congregação', 6 => 'Missões', 7 => 'Departamento');
  return isset($nomes[$n]) ? $nomes[$n] : ('Nível ' . $n);
}

/* ------------------------- banco de dados ------------------------- */
function trava_db() {
  static $pronto = false;
  if ($pronto) return true;
  if (!class_exists('ManipulaDados')) { @include_once __DIR__ . '/bd/ManipulaDados.php'; }
  if (class_exists('ManipulaDados') && empty($GLOBALS['__trava_md'])) { $GLOBALS['__trava_md'] = @new ManipulaDados(); }
  $pronto = true;
  trava_instalar();
  return true;
}
function trava_q($sql) {
  trava_db();
  $r = false;
  for ($__t = 0; $__t < 2; $__t++) {
    try { $r = @mysql_query($sql); break; }
    catch (\Throwable $e) {
      @error_log('[trava_mes] conexao fechada, reabrindo');
      if (!class_exists('ManipulaDados')) { @include_once(__DIR__ . '/bd/ManipulaDados.php'); }
      try { $GLOBALS['__trava_md'] = new ManipulaDados(); } catch (\Throwable $e2) { $r = false; break; }
    }
  }
  if ($r === false) { try { if (function_exists('mysql_error')) { @error_log('[trava_mes] ' . @mysql_error() . ' | ' . substr($sql, 0, 300)); } } catch (\Throwable $e3) {} }
  if ($r !== false && preg_match('#^\s*INSERT#i', $sql)) { try { $GLOBALS['__trava_ultimo_id'] = trava_insert_id(); } catch (\Throwable $e4) {} }
  return $r;
}
function trava_linhas($sql) {
  $r = trava_q($sql);
  $l = array();
  if ($r && $r !== true) { while ($x = @mysql_fetch_assoc($r)) $l[] = $x; }
  return $l;
}
function trava_valor($sql) { $l = trava_linhas($sql); if (!$l) return null; $x = array_values($l[0]); return $x[0]; }
function trava_e($s) {
  trava_db();
  $s = (string)$s;
  if (function_exists('mysql_real_escape_string')) { $e = @mysql_real_escape_string($s); if ($e !== false && $e !== null) return $e; }
  return addslashes($s);
}
function trava_insert_id() {
  if (function_exists('mysql_insert_id')) { $i = (int)@mysql_insert_id(); if ($i > 0) return $i; }
  $r = @mysql_query('SELECT LAST_INSERT_ID() AS i');
  if ($r && $r !== true) { $x = @mysql_fetch_assoc($r); if ($x) return (int)$x['i']; }
  return 0;
}
function trava_id() { return isset($GLOBALS['__trava_ultimo_id']) ? (int)$GLOBALS['__trava_ultimo_id'] : trava_insert_id(); }
function trava_ultimo_id() { return trava_id(); }
function trava_instalar() {
  static $feito = false;
  if ($feito) return; $feito = true;
  @mysql_query("CREATE TABLE IF NOT EXISTS tb_liberacao_mes (
    idLib INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    lib_idUsuario INT NOT NULL DEFAULT 0, lib_nomeUsuario VARCHAR(150) NULL, lib_nivel INT NOT NULL DEFAULT 0,
    lib_data_ini DATE NULL, lib_data_fim DATE NULL, lib_motivo TEXT NULL, lib_dias INT NOT NULL DEFAULT 0,
    lib_status VARCHAR(20) NOT NULL DEFAULT 'pendente', lib_criado DATETIME NULL, lib_valido_ate DATETIME NULL,
    lib_idAdmin INT NULL, lib_nomeAdmin VARCHAR(150) NULL, lib_resposta TEXT NULL, lib_respondido DATETIME NULL,
    KEY ix_status (lib_status), KEY ix_usuario (lib_idUsuario)
  ) DEFAULT CHARSET=utf8");
  @mysql_query("CREATE TABLE IF NOT EXISTS tb_liberacao_log (
    idLog INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    log_idLib INT NULL, log_idUsuario INT NULL, log_nomeUsuario VARCHAR(150) NULL, log_acao VARCHAR(30) NULL,
    log_tipo VARCHAR(20) NULL, log_data_lanc DATE NULL, log_valor DECIMAL(12,2) NULL, log_detalhe TEXT NULL,
    log_quando DATETIME NULL
  ) DEFAULT CHARSET=utf8");
}
function trava_colunas($tabela) {
  static $cache = array();
  if (isset($cache[$tabela])) return $cache[$tabela];
  $c = array();
  foreach (trava_linhas("SHOW COLUMNS FROM `" . preg_replace('#[^a-z0-9_]#i', '', $tabela) . "`") as $x) $c[] = $x['Field'];
  return $cache[$tabela] = $c;
}

/* ------------------------- registro (log) ------------------------- */
function trava_log($idLib, $acao, $dataLanc = null, $valor = null, $detalhe = '', $tipo = null) {
  list($uid, , $unome) = trava_sessao();
  $quer = array(
    'log_idLib' => $idLib === null ? null : (int)$idLib,
    'log_idUsuario' => $uid,
    'log_nomeUsuario' => $unome,
    'log_acao' => (string)$acao,
    'log_tipo' => $tipo,
    'log_data_lanc' => trava_data_ok((string)$dataLanc) ? $dataLanc : null,
    'log_valor' => ($valor === null || $valor === '') ? null : (float)str_replace(',', '.', (string)$valor),
    'log_detalhe' => (string)$detalhe,
    'log_quando' => trava_agora(),
  );
  $tem = trava_colunas('tb_liberacao_log');
  $cols = array(); $vals = array();
  foreach ($quer as $k => $v) {
    if ($tem && !in_array($k, $tem, true)) continue;
    $cols[] = $k;
    $vals[] = $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string)$v : "'" . trava_e($v) . "'");
  }
  if ($cols) trava_q("INSERT INTO tb_liberacao_log (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")");
}

/* ------------------------- regra da trava ------------------------- */
function trava_liberacoes_ativas($uid) {
  $uid = (int)$uid;
  if ($uid <= 0) return array();
  return trava_linhas("SELECT * FROM tb_liberacao_mes WHERE lib_idUsuario = $uid AND lib_status = 'aprovado'
    AND lib_valido_ate >= '" . trava_agora() . "' ORDER BY lib_valido_ate");
}
// Retorna array(ok, mensagem, idLiberacaoUsada)
function trava_verificar($data, $uid = null, $niv = null) {
  if ($uid === null || $niv === null) { list($u, $n) = trava_sessao(); if ($uid === null) $uid = $u; if ($niv === null) $niv = $n; }
  if (!trava_data_ok((string)$data)) return array(false, 'Data inválida. Use o formato dd/mm/aaaa.', null);
  if ((int)$niv === 1) return array(true, '', null);
  if ($data >= trava_inicio_mes() && $data <= trava_fim_mes()) return array(true, '', null);
  foreach (trava_liberacoes_ativas($uid) as $l) {
    if ($data >= $l['lib_data_ini'] && $data <= $l['lib_data_fim']) return array(true, '', (int)$l['idLib']);
  }
  if ($data > trava_fim_mes()) return array(false, 'A data ' . trava_br($data) . ' é de um mês que ainda não começou.', null);
  return array(false, 'O mês de ' . trava_br($data) . ' está fechado. Só é possível lançar de ' . trava_br(trava_inicio_mes()) . ' em diante, ou pedir liberação ao administrador.', null);
}
function trava_bloquear($msg) {
  if (!headers_sent()) { header('Content-Type: text/html; charset=utf-8'); }
  echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mês fechado</title>' . trava_css()
     . '</head><body class="tv-body"><div class="tv-caixa"><h2>🔒 Lançamento não gravado</h2><div class="tv-msg erro">' . trava_h($msg) . '</div>'
     . '<p class="tv-muted">Nada foi salvo. Volte, corrija a data ou peça a liberação do período.</p>'
     . '<p><a class="tv-btn tv-sec" href="javascript:history.back()">← Voltar</a> <a class="tv-btn" href="../commom/liberacao.php">Pedir liberação de mês</a></p></div></body></html>';
  exit;
}
function trava_exigir($data, $tipo = '', $valor = null) {
  list($uid, $niv) = trava_sessao();
  list($ok, $msg, $idLib) = trava_verificar($data, $uid, $niv);
  if (!$ok) { trava_bloquear($msg); }
  if ($idLib) trava_log($idLib, 'lancamento', $data, $valor, 'Lançamento de ' . ($tipo ?: 'operação') . ' em período liberado', $tipo);
  return true;
}
function trava_exigir_alteracao($tipo, $id, $novaData, $valor = null) {
  list($uid, $niv) = trava_sessao();
  $id = (int)$id;
  $orig = null;
  if ($tipo === 'entrada') $orig = trava_valor("SELECT ent_data FROM tb_entrada WHERE idEntrada = $id LIMIT 1");
  elseif ($tipo === 'saida') $orig = trava_valor("SELECT sai_data FROM tb_saida WHERE idSaida = $id LIMIT 1");
  $orig = $orig ? substr((string)$orig, 0, 10) : null;
  $usou = null;
  if ($orig && trava_data_ok($orig)) {
    list($ok, $msg, $l1) = trava_verificar($orig, $uid, $niv);
    if (!$ok) trava_bloquear('Este lançamento é de ' . trava_br($orig) . ', um mês fechado. Para alterá-lo, peça liberação ao administrador.');
    if ($l1) $usou = $l1;
  }
  list($ok, $msg, $l2) = trava_verificar($novaData, $uid, $niv);
  if (!$ok) trava_bloquear($msg);
  if ($l2) $usou = $l2;
  if ($usou) trava_log($usou, 'alteracao', $novaData, $valor, 'Alteração de ' . $tipo . ' nº ' . $id . ($orig ? ' (data original ' . trava_br($orig) . ')' : ''), $tipo);
  return true;
}

/* ------------------------- aparência ------------------------- */
function trava_status_html($l) {
  $s = isset($l['lib_status']) ? $l['lib_status'] : '';
  if ($s === 'aprovado') {
    if (!empty($l['lib_valido_ate']) && $l['lib_valido_ate'] >= trava_agora()) return '<span class="tv-tag ok">Liberado até ' . trava_h(trava_br_dt($l['lib_valido_ate'])) . '</span>';
    return '<span class="tv-tag cinza">Prazo encerrado</span>';
  }
  $map = array('pendente' => array('amarelo', 'Aguardando o administrador'), 'recusado' => array('erro', 'Recusado'),
               'cancelado' => array('cinza', 'Cancelado'), 'encerrado' => array('cinza', 'Encerrado'));
  $x = isset($map[$s]) ? $map[$s] : array('cinza', $s);
  return '<span class="tv-tag ' . $x[0] . '">' . trava_h($x[1]) . '</span>';
}
function trava_css() {
  return '<style>
.tv-body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;background:#f1f5f9;color:#0f172a;margin:0;padding:24px 16px}
.tv-caixa{max-width:880px;margin:0 auto;background:#fff;border-radius:14px;padding:22px;box-shadow:0 1px 3px rgba(15,23,42,.08)}
.tv-msg{padding:12px 14px;border-radius:10px;margin:12px 0;font-weight:600;background:#eff6ff;color:#1e40af}
.tv-msg.erro{background:#fef2f2;color:#b91c1c}.tv-msg.ok{background:#ecfdf5;color:#047857}
.tv-muted{color:#64748b;font-size:14px}
.tv-campo{display:inline-block;margin:6px 10px 6px 0;vertical-align:top}.tv-campo label{display:block;font-size:13px;color:#475569;margin-bottom:4px}
.tv-campo input,.tv-campo textarea,.tv-campo select{padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font:inherit}
.tv-btn{display:inline-block;padding:9px 16px;border-radius:9px;border:0;background:#2563eb;color:#fff!important;font-weight:600;cursor:pointer;text-decoration:none;font:inherit}
.tv-btn.tv-sec,.tv-sec{background:#e2e8f0;color:#0f172a!important}
.tv-btn:hover{filter:brightness(.95)}
.tv-tag{display:inline-block;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:600}
.tv-tag.ok{background:#dcfce7;color:#166534}.tv-tag.amarelo{background:#fef9c3;color:#854d0e}.tv-tag.erro{background:#fee2e2;color:#991b1b}.tv-tag.cinza{background:#e2e8f0;color:#334155}
.tv-caixa table{width:100%;border-collapse:collapse;font-size:14px}.tv-caixa th,.tv-caixa td{padding:8px;border-bottom:1px solid #e2e8f0;text-align:left;vertical-align:top}
</style>';
}
