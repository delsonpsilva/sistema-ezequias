<?php
// Ponte EBD -> caixa da EBD (sistema da igreja). 06/11/2026.
// Recebe, do sistema da EBD, as ofertas de um domingo (uma por classe) e lança no caixa da EBD.
// Segurança: só POST, chave secreta compartilhada (a mesma da ponte de auditoria), nunca lança duas vezes a mesma oferta.
if (!defined('EZ_PONTE_LOCAL')) header('Content-Type: application/json; charset=utf-8');
if (!defined('EZ_PONTE_LOCAL')) header('X-Content-Type-Options: nosniff');
// Quando a Escola Dominical mora na mesma instalacao, esta ponte e chamada por include
// (sem passar pela internet): ai a resposta volta por excecao, em vez de ser impressa.
if (!class_exists('EzPonteSaida')) {
  class EzPonteSaida extends Exception {
    public $cod; public $dados;
    public function __construct($cod, $dados) { $this->cod = $cod; $this->dados = $dados; parent::__construct('ponte'); }
  }
}
if (!function_exists('po_sai')) {
  function po_sai($cod, $dados) {
    if (defined('EZ_PONTE_LOCAL')) throw new EzPonteSaida($cod, $dados);
    http_response_code($cod); echo json_encode($dados, JSON_UNESCAPED_UNICODE); exit;
  }
}
if (!defined('EZ_PONTE_LOCAL') && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') po_sai(404, new stdClass());
$cfg = @include __DIR__ . '/_aud/ebd_chave.php';
$chave = is_array($cfg) ? (string)($cfg['chave'] ?? '') : '';
$entrada = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($entrada)) $entrada = $_POST;
if (!defined('EZ_PONTE_LOCAL') && (strlen($chave) < 32 || !hash_equals($chave, (string)($entrada['chave'] ?? '')))) { usleep(400000); po_sai(403, array('ok' => false, 'erro' => 'chave')); }
@include_once __DIR__ . '/bd/PDOConn.php';
try {
  $db = new PDO('mysql:host=' . SERVER . ';dbname=' . DBNAME . ';charset=utf8', USER, PASSWORD, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC));
  $db->exec("CREATE TABLE IF NOT EXISTS tb_ebd_oferta (idOf INT AUTO_INCREMENT PRIMARY KEY, of_data DATE NOT NULL, of_classe INT NOT NULL, of_classe_nome VARCHAR(80) NULL, of_valor DECIMAL(10,2) NOT NULL, of_idEntrada INT NOT NULL, of_enviado_por VARCHAR(150) NULL, of_quando DATETIME NULL, KEY k (of_data, of_classe)) DEFAULT CHARSET=utf8");
  $db->exec("CREATE TABLE IF NOT EXISTS tb_ebd_oferta_manual (idOm INT AUTO_INCREMENT PRIMARY KEY, om_data DATE NOT NULL, om_classe INT NOT NULL, om_classe_nome VARCHAR(80) NULL, om_valor DECIMAL(10,2) NOT NULL, om_por VARCHAR(150) NULL, om_quando DATETIME NULL, KEY k (om_data, om_classe)) DEFAULT CHARSET=utf8");
} catch (Throwable $e) { po_sai(500, array('ok' => false, 'erro' => 'banco')); }
$um = function ($sql, $p = array()) use ($db) { $s = $db->prepare($sql); $s->execute($p); return $s->fetch(); };
// caixa da EBD: o do departamento EBD; senão o caixa chamado "EBD"
$cx = 0; try { $r = $um("SELECT dep_idCaixa FROM tb_departamento WHERE dep_nome LIKE 'EBD%' AND dep_idCaixa > 0 LIMIT 1"); if ($r) $cx = (int)$r['dep_idCaixa']; } catch (Throwable $e) { }
if (!$cx) { $r = $um("SELECT idCaixa FROM tb_tipo_caixa WHERE caixa_nome = 'EBD' LIMIT 1"); if ($r) $cx = (int)$r['idCaixa']; }
$cod = 0; try { $r = $um("SELECT cf_valor FROM tb_af_config WHERE cf_chave = 'ebd_oferta_codigo'"); if ($r) $cod = (int)$r['cf_valor']; } catch (Throwable $e) { }
if (!$cx || !$cod) po_sai(500, array('ok' => false, 'erro' => 'configuração: caixa da EBD ou código da oferta não definidos'));
// já enviado: soma do que entrou por classe/domingo
$ja = function ($data, $classe) use ($db) { $s = $db->prepare("SELECT COALESCE(SUM(o.of_valor),0) FROM tb_ebd_oferta o INNER JOIN tb_entrada e ON e.idEntrada = o.of_idEntrada WHERE o.of_data = ? AND o.of_classe = ?"); $s->execute(array($data, $classe)); return round((float)$s->fetchColumn(), 2); };
$acao = (string)($entrada['acao'] ?? 'status');
$datas = array_slice(array_values(array_filter((array)($entrada['datas'] ?? array()), function ($d) { return preg_match('#^\d{4}-\d{2}-\d{2}$#', (string)$d); })), 0, 60);

if ($acao === 'status') {   // quanto já entrou no caixa, por domingo e classe (+ confirmados como lançados à mão + o que há no caixa)
  $out = array(); $man = array(); $cxDia = array(); $cxMes = array();
  if ($datas) { $in = implode(',', array_fill(0, count($datas), '?')); $s = $db->prepare("SELECT o.of_data, o.of_classe, ROUND(SUM(o.of_valor),2) v, MAX(o.of_quando) q, MAX(o.of_enviado_por) por FROM tb_ebd_oferta o INNER JOIN tb_entrada e ON e.idEntrada = o.of_idEntrada WHERE o.of_data IN ($in) GROUP BY 1, 2"); $s->execute($datas);
    foreach ($s->fetchAll() as $r) $out[$r['of_data']][(int)$r['of_classe']] = array('v' => (float)$r['v'], 'q' => $r['q'], 'por' => $r['por']); }
  if ($datas) {
    $in = implode(',', array_fill(0, count($datas), '?'));
    $s = $db->prepare("SELECT om_data, om_classe, ROUND(SUM(om_valor),2) v, MAX(om_quando) q, MAX(om_por) por FROM tb_ebd_oferta_manual WHERE om_data IN ($in) GROUP BY 1, 2"); $s->execute($datas);
    foreach ($s->fetchAll() as $r) $man[$r['om_data']][(int)$r['om_classe']] = array('v' => (float)$r['v'], 'q' => $r['q'], 'por' => $r['por']);
    // entradas lançadas à mão no caixa da EBD (fora as que vieram pela ponte): no dia e no mês
    $s = $db->prepare("SELECT ent_data d, ROUND(SUM(ent_valor),2) v FROM tb_entrada WHERE ent_idCaixa = ? AND ent_data IN ($in) AND ent_idOperacao NOT IN (90,91) AND idEntrada NOT IN (SELECT of_idEntrada FROM tb_ebd_oferta) GROUP BY ent_data");
    $s->execute(array_merge(array($cx), $datas)); foreach ($s->fetchAll() as $r) $cxDia[$r['d']] = (float)$r['v'];
    $meses = array_values(array_unique(array_map(function ($d) { return substr($d, 0, 7); }, $datas)));
    foreach ($meses as $mm) { $s = $db->prepare("SELECT ROUND(COALESCE(SUM(ent_valor),0),2) FROM tb_entrada WHERE ent_idCaixa = ? AND ent_data BETWEEN ? AND LAST_DAY(?) AND ent_idOperacao = ? AND idEntrada NOT IN (SELECT of_idEntrada FROM tb_ebd_oferta)"); $s->execute(array($cx, "$mm-01", "$mm-01", $cod)); $cxMes[$mm] = (float)$s->fetchColumn(); }
  }
  po_sai(200, array('ok' => true, 'enviado' => $out, 'manual' => $man, 'caixa_dia' => $cxDia, 'caixa_mes' => $cxMes));
}
// confirmar que a oferta do domingo JÁ FOI LANÇADA À MÃO no caixa da EBD (não cria entrada nenhuma; só tira da lista de pendentes)
if ($acao === 'confirmar' || $acao === 'desconfirmar') {
  $data = (string)($entrada['data'] ?? '');
  if (!preg_match('#^\d{4}-\d{2}-\d{2}$#', $data)) po_sai(400, array('ok' => false, 'erro' => 'data'));
  $por = mb_substr(trim((string)($entrada['usuario'] ?? 'EBD')), 0, 100);
  if ($acao === 'desconfirmar') { $s = $db->prepare("DELETE FROM tb_ebd_oferta_manual WHERE om_data = ?"); $s->execute(array($data)); po_sai(200, array('ok' => true, 'removidos' => $s->rowCount())); }
  $n = 0; $tot = 0;
  foreach (array_slice((array)($entrada['itens'] ?? array()), 0, 80) as $it) {
    $classe = (int)($it['classe_id'] ?? 0); $valor = round((float)($it['valor'] ?? 0), 2); if ($classe <= 0 || $valor <= 0) continue;
    $falta = round($valor - $ja($data, $classe), 2);
    $s = $db->prepare("SELECT COALESCE(SUM(om_valor),0) FROM tb_ebd_oferta_manual WHERE om_data = ? AND om_classe = ?"); $s->execute(array($data, $classe)); $falta = round($falta - (float)$s->fetchColumn(), 2);
    if ($falta < 0.005) continue;
    $db->prepare("INSERT INTO tb_ebd_oferta_manual (om_data, om_classe, om_classe_nome, om_valor, om_por, om_quando) VALUES (?,?,?,?,?,NOW())")->execute(array($data, $classe, mb_substr(trim((string)($it['classe'] ?? '')), 0, 60), $falta, $por));
    $n++; $tot += $falta;
  }
  po_sai(200, array('ok' => true, 'confirmados' => $n, 'total' => round($tot, 2)));
}
if ($acao !== 'enviar') po_sai(400, array('ok' => false, 'erro' => 'ação'));
$data = (string)($entrada['data'] ?? ''); $hoje = date('Y-m-d');
if (!preg_match('#^\d{4}-\d{2}-\d{2}$#', $data) || $data > $hoje || $data < date('Y-m-d', strtotime('-120 days'))) po_sai(400, array('ok' => false, 'erro' => 'data fora do período permitido (até 120 dias atrás)'));
$por = mb_substr(trim((string)($entrada['usuario'] ?? 'EBD')), 0, 100);
// congregação: EBD "SEDE" = Templo Sede; demais pelo nome mais parecido
$congs = $db->query("SELECT idCongregacao, cong_nome FROM tb_congregacao")->fetchAll();
$sede = 1; foreach ($congs as $c) if (preg_match('/sede/i', $c['cong_nome'])) { $sede = (int)$c['idCongregacao']; break; }
$mapa = function ($nome, $tipo) use ($congs, $sede) {
  if (strtoupper((string)$tipo) === 'SEDE' || preg_match('/sede/i', (string)$nome)) return $sede;
  $n = mb_strtolower(preg_replace('/[^a-z0-9 ]/i', '', iconv('UTF-8', 'ASCII//TRANSLIT', (string)$nome)));
  $melhor = $sede; $pct = 0;
  foreach ($congs as $c) { $m = mb_strtolower(preg_replace('/[^a-z0-9 ]/i', '', iconv('UTF-8', 'ASCII//TRANSLIT', $c['cong_nome']))); similar_text($n, $m, $p); if ($p > $pct) { $pct = $p; $melhor = (int)$c['idCongregacao']; } }
  return $pct >= 60 ? $melhor : $sede;
};
$db->exec("SET @aud_uid = NULL, @aud_nome = " . $db->quote('Ponte EBD — enviado por ' . $por) . ", @aud_tela = 'ponte-ebd-oferta'");
$res = array('criados' => array(), 'iguais' => array(), 'menor' => array());
try {
  $db->beginTransaction();
  foreach (array_slice((array)($entrada['itens'] ?? array()), 0, 80) as $it) {
    $classe = (int)($it['classe_id'] ?? 0); $valor = round((float)($it['valor'] ?? 0), 2); $nomeC = mb_substr(trim((string)($it['classe'] ?? '')), 0, 60);
    if ($classe <= 0 || $valor < 0) continue;
    $sm = $db->prepare("SELECT COALESCE(SUM(om_valor),0) FROM tb_ebd_oferta_manual WHERE om_data = ? AND om_classe = ?"); $sm->execute(array($data, $classe));
    $enviado = round($ja($data, $classe) + (float)$sm->fetchColumn(), 2); $dif = round($valor - $enviado, 2);   // o que foi confirmado como lançado à mão não é enviado de novo
    if (abs($dif) < 0.005) { $res['iguais'][] = $classe; continue; }
    if ($dif < 0) { $res['menor'][] = array('classe' => $classe, 'nome' => $nomeC, 'enviado' => $enviado, 'agora' => $valor); continue; }
    $txt = 'OFERTA EBD — ' . mb_strtoupper($nomeC ?: ('CLASSE ' . $classe)) . ' — ' . date('d/m/Y', strtotime($data)) . ($enviado > 0 ? ' (complemento)' : '');
    $cols = array('ent_idMembro' => 0, 'ent_nomeContribuinte' => mb_substr($txt, 0, 200), 'ent_idOperacao' => $cod, 'ent_idCaixa' => $cx, 'ent_valor' => $dif, 'ent_data' => $data, 'ent_idCongregacao' => $mapa($it['congregacao'] ?? '', $it['tipo'] ?? ''), 'ent_idUsuario' => 0);
    $exist = $db->query("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'tb_entrada'")->fetchAll(PDO::FETCH_COLUMN);
    foreach (array_keys($cols) as $k) if (!in_array($k, $exist, true)) unset($cols[$k]);
    $db->prepare("INSERT INTO tb_entrada (`" . implode('`,`', array_keys($cols)) . "`) VALUES (" . implode(',', array_fill(0, count($cols), '?')) . ")")->execute(array_values($cols));
    $idE = (int)$db->lastInsertId();
    $db->prepare("INSERT INTO tb_ebd_oferta (of_data, of_classe, of_classe_nome, of_valor, of_idEntrada, of_enviado_por, of_quando) VALUES (?,?,?,?,?,?,NOW())")->execute(array($data, $classe, $nomeC, $dif, $idE, $por));
    $res['criados'][] = array('classe' => $classe, 'nome' => $nomeC, 'valor' => $dif, 'idEntrada' => $idE);
  }
  $db->commit();
} catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); po_sai(500, array('ok' => false, 'erro' => 'não gravou (' . $e->getMessage() . ')')); }
$tot = 0; foreach ($res['criados'] as $c) $tot += $c['valor'];
po_sai(200, array('ok' => true, 'total' => round($tot, 2)) + $res);
