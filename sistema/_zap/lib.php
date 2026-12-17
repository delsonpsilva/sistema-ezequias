<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// VOX ZAP — avisos pelo WhatsApp (grupos e individuais) usando a API em zap.voxapps.app
if (defined('ZAP_OK')) return;
define('ZAP_OK', 1);
require_once __DIR__ . '/../_tema/dados.php';

/**
 * De onde vem a API de WhatsApp desta igreja.
 *
 * Dois caminhos, e a igreja escolhe na tela de Avisos:
 *  1) servico contratado de quem entrega o sistema — os dados chegam dentro da
 *     licenca assinada, e a igreja nunca ve a chave da API de verdade;
 *  2) API propria da igreja — ela mesma informa endereco e chave, guardados
 *     em _zap_chave.php.
 * Se a licenca do servico cair, o WhatsApp para: nada fica valendo por conta.
 */
function zap_cfg() {
    static $c = null;
    if ($c !== null) return $c;

    $lic = dirname(__DIR__) . '/_ezequias/licenca.php';
    if (is_file($lic)) {
        require_once $lic;
        if (function_exists('ez_lic_renovar_sozinho')) @ez_lic_renovar_sozinho('whatsapp');
        $e = function_exists('ez_lic_estado') ? ez_lic_estado('whatsapp') : array();
        if (!empty($e['liberada']) && !empty($e['zap_url']) && !empty($e['zap_chave'])) {
            return $c = array(
                'url' => $e['zap_url'], 'chave' => $e['zap_chave'],
                'instancia' => isset($e['zap_instancia']) ? $e['zap_instancia'] : '@@SLUG@@',
                'origem' => 'servico', 'vence_em' => (string)($e['vence_em'] ?? ''),
                'igreja_licenca' => (string)($e['igreja'] ?? ''), 'serial' => (string)($e['serial'] ?? ''),
            );
        }
    }

    $p = @include dirname(__DIR__) . '/_zap_chave.php';
    if (!is_array($p)) $p = array();
    if (!empty($p['url']) && !empty($p['chave'])) { $p['origem'] = 'propria'; return $c = $p; }
    return $c = array('origem' => 'nenhuma');
}

/** Situacao do WhatsApp desta igreja, para a tela explicar o que falta. */
function zap_origem() { $c = zap_cfg(); return isset($c['origem']) ? $c['origem'] : 'nenhuma'; }

// Conexão própria em utf8mb4 (para os emojis das mensagens) — só para as tabelas tb_zap_*
function zap_db() {
  static $db = null, $falhou = false;
  if ($db || $falhou) return $db;
  try {
    if (defined('ZAP_DSN_TESTE')) $db = new PDO(ZAP_DSN_TESTE);
    else $db = new PDO('mysql:host=' . SERVER . ';dbname=' . DBNAME . ';charset=utf8mb4', USER, PASSWORD, array(PDO::ATTR_TIMEOUT => 5));
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
  } catch (Throwable $e) { $falhou = true; $db = null; }
  return $db;
}
function zap_q($sql, $p = array()) { $db = zap_db(); if (!$db) return false; try { $st = $db->prepare($sql); $st->execute($p); return $st; } catch (Throwable $e) { return false; } }
function zap_linhas($sql, $p = array()) { $st = zap_q($sql, $p); return $st ? $st->fetchAll() : array(); }
function zap_valor($sql, $p = array()) { $st = zap_q($sql, $p); if (!$st) return null; $v = $st->fetchColumn(); return $v === false ? null : $v; }

function zap_tabelas() {
  $db = zap_db(); if (!$db) return false;
  if (defined('ZAP_DSN_TESTE')) return true;
  try {
    $db->exec("CREATE TABLE IF NOT EXISTS tb_zap_config (chave VARCHAR(60) NOT NULL PRIMARY KEY, valor MEDIUMTEXT NOT NULL) DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS tb_zap_fila (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, tipo VARCHAR(20) NOT NULL, destino VARCHAR(80) NOT NULL, nome VARCHAR(150) NOT NULL DEFAULT '', texto TEXT NOT NULL, status VARCHAR(10) NOT NULL DEFAULT 'pendente', tentativas INT NOT NULL DEFAULT 0, erro VARCHAR(255) NOT NULL DEFAULT '', unica VARCHAR(90) NULL, criado DATETIME NOT NULL, enviado DATETIME NULL, por VARCHAR(100) NOT NULL DEFAULT '', UNIQUE KEY u_unica (unica), KEY k_status (status, id)) DEFAULT CHARSET=utf8mb4");
    return true;
  } catch (Throwable $e) { return false; }
}

function zc_get($k, $padrao = null) { $v = zap_valor("SELECT valor FROM tb_zap_config WHERE chave = ?", array($k)); return $v === null ? $padrao : $v; }
function zc_set($k, $v) {
  if (zap_valor("SELECT COUNT(*) FROM tb_zap_config WHERE chave = ?", array($k))) return (bool)zap_q("UPDATE tb_zap_config SET valor = ? WHERE chave = ?", array((string)$v, $k));
  return (bool)zap_q("INSERT INTO tb_zap_config (chave, valor) VALUES (?, ?)", array($k, (string)$v));
}
function zap_padroes() {
  return array(
    'aniv_dia_on' => '1', 'aniv_dia_hora' => '07:00',
    'aniv_dia_texto' => "🎉 *Aniversariantes de hoje*\n\n{lista}\n\nQue Deus abençoe grandemente a sua vida! 🙏\n_@@SIGLA@@_",
    'aniv_sem_on' => '1', 'aniv_sem_dia' => '1', 'aniv_sem_hora' => '07:30',
    'aniv_sem_texto' => "🎂 *Aniversariantes da semana*\n\n{lista}\n\nParabéns a todos! Deus abençoe. 🙏\n_@@SIGLA@@_",
    'ebd_on' => '0', 'ebd_dia' => '0', 'ebd_hora' => '12:00',
    'cultos' => '[]', 'limite_hora' => '60', 'intervalo_min' => '8', 'intervalo_max' => '15',
  );
}
function zc($k) { $p = zap_padroes(); return zc_get($k, isset($p[$k]) ? $p[$k] : ''); }

// ---------- API ----------
function zap_api($metodo, $caminho, $corpo = null, $tempo = 25) {
  $c = zap_cfg(); if (empty($c['url']) || empty($c['chave'])) return array(0, null, 'sem configuracao');
  $url = rtrim($c['url'], '/') . $caminho; $dados = $corpo === null ? null : json_encode($corpo, JSON_UNESCAPED_UNICODE);
  $cab = array('apikey: ' . $c['chave'], 'Content-Type: application/json', 'Accept: application/json');
  if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_HTTPHEADER => $cab, CURLOPT_TIMEOUT => $tempo, CURLOPT_CONNECTTIMEOUT => 8));
    if ($dados !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $dados);
    $r = curl_exec($ch); $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $e = $r === false ? curl_error($ch) : ''; curl_close($ch);
  } else {
    $ctx = stream_context_create(array('http' => array('method' => $metodo, 'header' => implode("\r\n", $cab), 'content' => (string)$dados, 'timeout' => $tempo, 'ignore_errors' => true)));
    $r = @file_get_contents($url, false, $ctx); $http = 0; $e = $r === false ? 'sem resposta' : '';
    if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) $http = (int)$m[1];
  }
  $j = is_string($r) ? json_decode($r, true) : null;
  if ($e === '' && $http >= 400) { $e = 'HTTP ' . $http; $msg = is_array($j) ? (isset($j['response']['message']) ? $j['response']['message'] : (isset($j['message']) ? $j['message'] : (isset($j['error']) ? $j['error'] : ''))) : ''; if (is_array($msg)) $msg = json_encode($msg, JSON_UNESCAPED_UNICODE); if ($msg) $e .= ': ' . $msg; }
  return array($http, $j, mb_substr((string)$e, 0, 240, 'UTF-8'));
}
function zap_inst() { $c = zap_cfg(); return rawurlencode(isset($c['instancia']) ? $c['instancia'] : '@@SLUG@@'); }
// Estado: open (conectado) | connecting | close | fora (API sem resposta). Cria a instância na primeira vez.
function zap_estado($criar = true) {
  list($h, $j) = zap_api('GET', '/instance/connectionState/' . zap_inst(), null, 12);
  if ($h === 404 && $criar) {
    $c = zap_cfg();
    zap_api('POST', '/instance/create', array('instanceName' => isset($c['instancia']) ? $c['instancia'] : '@@SLUG@@', 'integration' => 'WHATSAPP-BAILEYS', 'qrcode' => false), 30);
    list($h, $j) = zap_api('GET', '/instance/connectionState/' . zap_inst(), null, 12);
  }
  if ($h !== 200 || !is_array($j)) return 'fora';
  $s = isset($j['instance']['state']) ? $j['instance']['state'] : (isset($j['state']) ? $j['state'] : '');
  return in_array($s, array('open', 'connecting', 'close'), true) ? $s : 'close';
}
function zap_qr() {
  list($h, $j, $e) = zap_api('GET', '/instance/connect/' . zap_inst(), null, 30);
  if ($h !== 200 || !is_array($j)) return array(null, $e ?: 'sem resposta');
  $b = isset($j['base64']) ? $j['base64'] : (isset($j['qrcode']['base64']) ? $j['qrcode']['base64'] : '');
  if (!$b) return array(null, 'a API não devolveu o QR Code (tente de novo em alguns segundos)');
  if (strpos($b, 'data:image') !== 0) $b = 'data:image/png;base64,' . $b;
  return array($b, '');
}
function zap_grupos() {
  list($h, $j, $e) = zap_api('GET', '/group/fetchAllGroups/' . zap_inst() . '?getParticipants=false', null, 40);
  if ($h !== 200 || !is_array($j)) return array(array(), $e ?: 'sem resposta');
  $o = array();
  foreach ($j as $g) if (is_array($g) && !empty($g['id'])) $o[$g['id']] = isset($g['subject']) ? (string)$g['subject'] : $g['id'];
  asort($o, SORT_FLAG_CASE | SORT_STRING);
  return array($o, '');
}
function zap_enviar($destino, $texto) {
  list($h, $j, $e) = zap_api('POST', '/message/sendText/' . zap_inst(), array('number' => $destino, 'text' => $texto, 'delay' => 1200), 45);
  if (($h === 200 || $h === 201) && is_array($j)) return array(true, '');
  return array(false, $e ?: ('HTTP ' . $h));
}

// ---------- Dados da igreja ----------
// Celular -> formato do WhatsApp (55 + DDD + número). Devolve '' se não der para usar.
function zap_numero($t) {
  $d = preg_replace('/\D+/', '', (string)$t); $d = ltrim($d, '0');
  if (strlen($d) === 10 || strlen($d) === 11) $d = '55' . $d;
  if (strpos($d, '55') !== 0 || (strlen($d) !== 12 && strlen($d) !== 13)) return '';
  return $d;
}
function zap_md($nasc) {
  $n = trim((string)$nasc);
  if (preg_match('#^(\d{4})-(\d{2})-(\d{2})#', $n, $x) && checkdate((int)$x[2], (int)$x[3], (int)$x[1])) return sprintf('%02d-%02d', $x[2], $x[3]);
  if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})#', $n, $x) && checkdate((int)$x[2], (int)$x[1], (int)$x[3])) return sprintf('%02d-%02d', $x[2], $x[1]);
  return '';
}
function zap_titulo($n) { return mb_convert_case(mb_strtolower(trim((string)$n), 'UTF-8'), MB_CASE_TITLE, 'UTF-8'); }
// Somente membros ATIVOS (mem_status = 1), um por pessoa
function zap_membros() {
  static $m = null; if ($m !== null) return $m; $m = array();
  $l = tema_linhas("SELECT m.idMembro id, m.mem_nome nome, m.mem_telefone tel, m.mem_nascimento nasc, c.comp_congregacao idc, g.cong_nome cong
    FROM tb_membro m LEFT JOIN tb_complemento c ON c.comp_idMembro = m.idMembro LEFT JOIN tb_congregacao g ON g.idCongregacao = c.comp_congregacao
    WHERE m.mem_status = 1 ORDER BY m.mem_nome");
  foreach ($l as $r) { $id = (int)$r['id']; if (isset($m[$id])) continue;
    $m[$id] = array('id' => $id, 'nome' => zap_titulo($r['nome']), 'zap' => zap_numero($r['tel']), 'md' => zap_md($r['nasc']), 'idc' => (int)$r['idc'], 'cong' => trim((string)$r['cong'])); }
  return $m;
}
function zap_congregacoes() { $o = array(); foreach (tema_linhas("SELECT idCongregacao, cong_nome FROM tb_congregacao ORDER BY idCongregacao") as $r) $o[(int)$r['idCongregacao']] = trim((string)$r['cong_nome']); return $o; }
function zap_aniv_dia($t) { $md = date('m-d', $t); $o = array(); foreach (zap_membros() as $r) if ($r['md'] === $md) $o[] = '• ' . $r['nome'] . ($r['cong'] ? ' (' . $r['cong'] . ')' : ''); return $o; }
function zap_aniv_semana($t) {
  $ds = array('dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb');
  $ini = strtotime('-' . (((int)date('w', $t) + 6) % 7) . ' day', strtotime(date('Y-m-d', $t))); $o = array();
  for ($i = 0; $i <= 6; $i++) { $d = strtotime("+$i day", $ini); $md = date('m-d', $d);
    foreach (zap_membros() as $r) if ($r['md'] === $md) $o[] = '• ' . $ds[(int)date('w', $d)] . ' ' . date('d/m', $d) . ' — ' . $r['nome'] . ($r['cong'] ? ' (' . $r['cong'] . ')' : ''); }
  return $o;
}

// Relatório do domingo, pedido ao sistema da EBD. Devolve [texto ou null, motivo]
function zap_ebd_texto($data = '') {
  $c = @include __DIR__ . '/../_zap_ebd.php';
  if (!is_array($c) || empty($c['url']) || empty($c['chave'])) return array(null, 'a ligação com a EBD não está instalada');
  $corpo = http_build_query(array('k' => $c['chave'], 'data' => $data));
  if (function_exists('curl_init')) { $ch = curl_init($c['url']);
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $corpo, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 8));
    $r = curl_exec($ch); curl_close($ch);
  } else { $r = @file_get_contents($c['url'], false, stream_context_create(array('http' => array('method' => 'POST', 'header' => 'Content-Type: application/x-www-form-urlencoded', 'content' => $corpo, 'timeout' => 25, 'ignore_errors' => true)))); }
  $j = is_string($r) ? json_decode($r, true) : null;
  if (!is_array($j) || empty($j['ok'])) return array(null, 'o sistema da EBD não respondeu');
  if (empty($j['tem']) || trim((string)$j['texto']) === '') return array(null, 'ainda não há chamada lançada nesse domingo');
  return array((string)$j['texto'], '');
}

// ---------- Fila ----------
function zap_enfileirar($tipo, $destino, $nome, $texto, $unica = null, $por = '') {
  if ($destino === '' || trim($texto) === '') return false;
  if ($unica !== null && zap_valor("SELECT COUNT(*) FROM tb_zap_fila WHERE unica = ?", array($unica))) return false;
  return (bool)zap_q("INSERT INTO tb_zap_fila (tipo, destino, nome, texto, unica, criado, por) VALUES (?, ?, ?, ?, ?, ?, ?)",
    array($tipo, $destino, mb_substr($nome, 0, 150, 'UTF-8'), $texto, $unica, date('Y-m-d H:i:s'), mb_substr($por, 0, 100, 'UTF-8')));
}
function zap_na_janela($hora, $t, $min = 180) {
  if (!preg_match('/^(\d{1,2}):(\d{2})$/', (string)$hora, $x)) return false;
  $ini = strtotime(date('Y-m-d', $t) . sprintf(' %02d:%02d:00', $x[1], $x[2]));
  return $t >= $ini && $t < $ini + $min * 60;
}
// Coloca na fila os avisos automáticos do momento (cada um só uma vez por dia)
function zap_agendados($t = null) {
  $t = $t ?: time(); $hoje = date('Y-m-d', $t); $dow = (int)date('w', $t); $n = 0;
  $gi = (string)zc('grupo_igreja');
  if ($gi !== '' && zc('aniv_dia_on') === '1' && zap_na_janela(zc('aniv_dia_hora'), $t)) {
    $l = zap_aniv_dia($t);
    if ($l && zap_enfileirar('grupo', $gi, 'Grupo da igreja', str_replace('{lista}', implode("\n", $l), zc('aniv_dia_texto')), "anivdia|$hoje", 'automático')) $n++;
  }
  if ($gi !== '' && zc('aniv_sem_on') === '1' && $dow === (int)zc('aniv_sem_dia') && zap_na_janela(zc('aniv_sem_hora'), $t)) {
    $l = zap_aniv_semana($t);
    if ($l && zap_enfileirar('grupo', $gi, 'Grupo da igreja', str_replace('{lista}', implode("\n", $l), zc('aniv_sem_texto')), "anivsem|$hoje", 'automático')) $n++;
  }
  if ($gi !== '' && zc('ebd_on') === '1' && $dow === (int)zc('ebd_dia') && zap_na_janela(zc('ebd_hora'), $t) && !zap_valor("SELECT COUNT(*) FROM tb_zap_fila WHERE unica = ?", array("ebd|$hoje"))) {
    list($tx) = zap_ebd_texto('');
    if ($tx !== null && zap_enfileirar('grupo', $gi, 'Grupo da igreja', $tx, "ebd|$hoje", 'automático')) $n++;
  }
  $cultos = json_decode((string)zc('cultos'), true); if (!is_array($cultos)) $cultos = array();
  $congs = null;
  foreach ($cultos as $i => $c) {
    if (!is_array($c) || empty($c['on']) || (int)$c['dia'] !== $dow || !zap_na_janela(isset($c['hora']) ? $c['hora'] : '', $t) || trim((string)$c['texto']) === '') continue;
    $id = isset($c['id']) ? $c['id'] : $i;
    if (!empty($c['igreja']) && $gi !== '' && zap_enfileirar('grupo', $gi, 'Grupo da igreja', $c['texto'], "culto|$id|$hoje|i", 'automático')) $n++;
    if (!empty($c['congs'])) { if ($congs === null) $congs = zap_congregacoes();
      foreach ($congs as $idc => $nm) { $g = (string)zc('grupo_cong_' . $idc); if ($g !== '' && $g !== $gi && zap_enfileirar('grupo', $g, 'Grupo ' . $nm, $c['texto'], "culto|$id|$hoje|c$idc", 'automático')) $n++; } }
  }
  return $n;
}
// Envia o que está na fila, com intervalo entre as mensagens. Devolve [enviadas, erros, motivo]
function zap_processar($orcamento = 45) {
  $trava = @fopen(sys_get_temp_dir() . '/voxzap-fila.lock', 'c');
  if (!$trava || !flock($trava, LOCK_EX | LOCK_NB)) return array(0, 0, 'já tem um envio em andamento');
  $ok = 0; $er = 0; $motivo = ''; $ini = time();
  $pend = (int)zap_valor("SELECT COUNT(*) FROM tb_zap_fila WHERE status = 'pendente'");
  if (!$pend) { flock($trava, LOCK_UN); return array(0, 0, 'fila vazia'); }
  if (zap_estado(false) !== 'open') { flock($trava, LOCK_UN); return array(0, 0, 'WhatsApp desconectado'); }
  $lim = max(1, (int)zc('limite_hora')); $imin = max(3, (int)zc('intervalo_min')); $imax = max($imin, (int)zc('intervalo_max'));
  while (time() - $ini < $orcamento) {
    $naHora = (int)zap_valor("SELECT COUNT(*) FROM tb_zap_fila WHERE tipo = 'pessoa' AND status = 'enviado' AND enviado >= ?", array(date('Y-m-d H:i:s', time() - 3600)));
    $so = $naHora >= $lim ? " AND tipo = 'grupo'" : '';
    $r = zap_linhas("SELECT * FROM tb_zap_fila WHERE status = 'pendente'$so ORDER BY (tipo = 'grupo') DESC, id LIMIT 1");
    if (!$r) { if ($so) $motivo = 'limite de mensagens individuais por hora atingido'; break; }
    $r = $r[0];
    list($foi, $e) = zap_enviar($r['destino'], $r['texto']);
    if ($foi) { zap_q("UPDATE tb_zap_fila SET status = 'enviado', enviado = ?, erro = '' WHERE id = ?", array(date('Y-m-d H:i:s'), $r['id'])); $ok++; }
    else { $tt = (int)$r['tentativas'] + 1; if (strpos($e, '"exists":false') !== false) { $tt = 3; $e = 'este número não tem WhatsApp'; } zap_q("UPDATE tb_zap_fila SET tentativas = ?, erro = ?, status = ? WHERE id = ?", array($tt, $e, $tt >= 3 ? 'erro' : 'pendente', $r['id'])); $er++; if ($tt < 3) break; }
    $espera = $r['tipo'] === 'grupo' ? 3 : mt_rand($imin, $imax);
    if (time() - $ini + $espera >= $orcamento) break;
    if (!defined('ZAP_SEM_ESPERA')) sleep($espera);
  }
  flock($trava, LOCK_UN);
  return array($ok, $er, $motivo);
}
function zap_chave_cron() { $c = zap_cfg(); return empty($c['chave']) ? '' : hash('sha256', 'cron|' . $c['chave']); }
