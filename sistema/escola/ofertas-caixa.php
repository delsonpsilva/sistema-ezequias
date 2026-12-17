<?php
// EBD -> caixa da EBD no sistema da igreja: envia a oferta de cada domingo (uma entrada por classe). 06/11/2026.
// Só a equipe (secretaria, coordenação e pastor). Professor não acessa.
require_once __DIR__ . '/app/nucleo.php';
require_once __DIR__ . '/app/ponte_local.php';
if (function_exists('ebd_exigir_login')) ebd_exigir_login();
if (function_exists('ebd_exigir_equipe')) ebd_exigir_equipe();
if (function_exists('eu_professor') && eu_professor() && !(function_exists('eu_geral') && eu_geral())) { http_response_code(403); echo 'Somente secretaria, coordenação e pastor.'; exit; }
$cfg = @include __DIR__ . '/_ponte_auditoria_chave.php';
$CHAVE = is_array($cfg) ? (string)($cfg['chave'] ?? '') : '';
$URL = is_array($cfg) && !empty($cfg['url_oferta']) ? (string)$cfg['url_oferta'] : '@@URL_SISTEMA@@/ponte-ebd-oferta.php';
$eu = function_exists('eu') ? eu() : array();
$meuNome = is_array($eu) ? (string)($eu['nome'] ?? $eu['nome_completo'] ?? $eu['usuario'] ?? $eu['login'] ?? 'EBD') : 'EBD';
function of_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function of_moeda($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }
function of_br($d) { return preg_match('#^(\d{4})-(\d{2})-(\d{2})#', (string)$d, $m) ? "$m[3]/$m[2]/$m[1]" : (string)$d; }
function of_ponte($url, $dados) {
  // mesma instalacao: chama a ponte por include, sem sair para a internet
  $local = function_exists('ebd_ponte_local') ? ebd_ponte_local('ponte-ebd-oferta.php', $dados) : null;
  if (is_array($local)) {
    list($cod, $j) = $local;
    if (is_array($j)) return $j;
    return array('ok' => false, 'erro' => 'resposta invalida da ponte (codigo ' . $cod . ')');
  }
  $corpo = json_encode($dados);
  if (function_exists('curl_init')) {
    $c = curl_init($url); curl_setopt_array($c, array(CURLOPT_POST => true, CURLOPT_POSTFIELDS => $corpo, CURLOPT_HTTPHEADER => array('Content-Type: application/json'), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 8));
    $r = curl_exec($c); $cod = (int)curl_getinfo($c, CURLINFO_HTTP_CODE); $err = curl_error($c); curl_close($c);
  } else {
    $ctx = stream_context_create(array('http' => array('method' => 'POST', 'header' => "Content-Type: application/json\r\n", 'content' => $corpo, 'timeout' => 25, 'ignore_errors' => true)));
    $r = @file_get_contents($url, false, $ctx); $cod = 0; foreach ((array)($http_response_header ?? array()) as $h) if (preg_match('#^HTTP/\S+\s+(\d+)#', $h, $m)) $cod = (int)$m[1]; $err = $r === false ? 'sem resposta' : '';
  }
  $j = json_decode((string)$r, true);
  if (!is_array($j)) return array('ok' => false, 'erro' => $err ?: ('resposta inválida (código ' . $cod . ')'));
  return $j;
}
// domingos e ofertas por classe (resumo da chamada)
function of_classes_do_dia($data) {
  $rows = db_all("SELECT r.classe_id, MAX(c.nome_classe) AS classe, MAX(r.congregacao_id) AS cong_id, MAX(cg.nome_congregacao) AS congregacao, MAX(cg.tipo) AS tipo, ROUND(SUM(r.oferta_total), 2) AS valor
    FROM resumo_classe r LEFT JOIN classes c ON c.id = r.classe_id LEFT JOIN congregacoes cg ON cg.id = r.congregacao_id WHERE r.data_aula = ? GROUP BY r.classe_id ORDER BY MAX(cg.tipo) DESC, MAX(c.nome_classe)", array($data));
  if (function_exists('ebd_pode_congregacao')) $rows = array_values(array_filter($rows, function ($r) { return ebd_pode_congregacao((int)$r['cong_id']); }));
  return $rows;
}
$msg = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'enviar') {
  if (function_exists('ebd_csrf_validar')) ebd_csrf_validar();
  $data = (string)($_POST['data'] ?? '');
  if (!preg_match('#^\d{4}-\d{2}-\d{2}$#', $data)) $msg = array('erro', 'Domingo inválido.');
  elseif (strlen($CHAVE) < 32) $msg = array('erro', 'A ponte com o sistema da igreja não está configurada.');
  else {
    $itens = array(); foreach (of_classes_do_dia($data) as $r) $itens[] = array('classe_id' => (int)$r['classe_id'], 'classe' => $r['classe'], 'congregacao' => $r['congregacao'], 'tipo' => $r['tipo'], 'valor' => (float)$r['valor']);
    $resp = of_ponte($URL, array('chave' => $CHAVE, 'acao' => 'enviar', 'data' => $data, 'usuario' => $meuNome, 'itens' => $itens));
    if (empty($resp['ok'])) $msg = array('erro', 'Não foi enviado: ' . ($resp['erro'] ?? 'erro desconhecido') . '. Nada entrou no caixa.');
    else {
      $t = (float)($resp['total'] ?? 0); $n = count($resp['criados'] ?? array());
      $txt = $n ? 'Enviado! ' . of_moeda($t) . ' entraram no caixa da EBD (' . $n . ' classe' . ($n > 1 ? 's' : '') . ', domingo ' . of_br($data) . ').' : 'Nada novo para enviar: o caixa da EBD já tem a oferta deste domingo.';
      if (!empty($resp['menor'])) $txt .= ' Atenção: em ' . count($resp['menor']) . ' classe(s) a oferta diminuiu depois do envio — avise o tesoureiro da EBD para corrigir no sistema da igreja.';
      $msg = array($n || empty($resp['menor']) ? 'ok' : 'aviso', $txt);
      if (function_exists('ebd_log')) @ebd_log('ofertas', 'enviar_caixa', 'domingo ' . $data . ' total ' . $t);
    }
  }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['acao'] ?? '', array('confirmar', 'desconfirmar'), true)) {
  if (function_exists('ebd_csrf_validar')) ebd_csrf_validar();
  $data = (string)($_POST['data'] ?? ''); $ac = $_POST['acao'];
  if (!preg_match('#^\d{4}-\d{2}-\d{2}$#', $data)) $msg = array('erro', 'Domingo inválido.');
  elseif (strlen($CHAVE) < 32) $msg = array('erro', 'A ponte com o sistema da igreja não está configurada.');
  else {
    $itens = array(); foreach (of_classes_do_dia($data) as $r) $itens[] = array('classe_id' => (int)$r['classe_id'], 'classe' => $r['classe'], 'valor' => (float)$r['valor']);
    $resp = of_ponte($URL, array('chave' => $CHAVE, 'acao' => $ac, 'data' => $data, 'usuario' => $meuNome, 'itens' => $itens));
    if (empty($resp['ok'])) $msg = array('erro', 'Não foi possível: ' . ($resp['erro'] ?? 'erro desconhecido') . '.');
    elseif ($ac === 'confirmar') { $msg = array('ok', 'Confirmado: a oferta do domingo ' . of_br($data) . ' (' . of_moeda($resp['total'] ?? 0) . ') já foi lançada à mão no caixa da EBD. Ela não será enviada de novo.'); if (function_exists('ebd_log')) @ebd_log('ofertas', 'confirmar_manual', 'domingo ' . $data); }
    else { $msg = array('aviso', 'Confirmação desfeita: o domingo ' . of_br($data) . ' voltou para a lista de ofertas a enviar.'); if (function_exists('ebd_log')) @ebd_log('ofertas', 'desfazer_confirmacao', 'domingo ' . $data); }
  }
}
$dias = db_all("SELECT data_aula, ROUND(SUM(oferta_total), 2) AS total FROM resumo_classe WHERE data_aula <= CURDATE() AND data_aula >= DATE_SUB(CURDATE(), INTERVAL 120 DAY) GROUP BY data_aula ORDER BY data_aula DESC LIMIT 10");
$status = array(); $manual = array(); $cxDia = array(); $cxMes = array(); $conexaoOk = true;
if ($dias && strlen($CHAVE) >= 32) { $r = of_ponte($URL, array('chave' => $CHAVE, 'acao' => 'status', 'datas' => array_column($dias, 'data_aula'))); if (!empty($r['ok'])) { $status = (array)($r['enviado'] ?? array()); $manual = (array)($r['manual'] ?? array()); $cxDia = (array)($r['caixa_dia'] ?? array()); $cxMes = (array)($r['caixa_mes'] ?? array()); } else $conexaoOk = false; }
?>
<!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Ofertas → caixa da EBD</title>
<style>
:root{--azul:#4f46e5;--verde:#059669;--verm:#dc2626}*{box-sizing:border-box}body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:#f1f5f9;color:#0f172a}
.top{background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;padding:18px 16px}.top a{color:#fff;text-decoration:none;font-weight:600;opacity:.9}.top h1{margin:8px 0 4px;font-size:22px}.top p{margin:0;opacity:.9;font-size:14px}
.wrap{max-width:900px;margin:0 auto;padding:14px}.msg{padding:12px 14px;border-radius:12px;margin-bottom:12px;font-weight:600}.msg.ok{background:#dcfce7;color:#166534}.msg.erro{background:#fee2e2;color:#991b1b}.msg.aviso{background:#fef9c3;color:#854d0e}
.dia{background:#fff;border-radius:16px;padding:14px;margin-bottom:12px;box-shadow:0 1px 3px rgba(15,23,42,.08)}.dia h2{margin:0;font-size:17px;display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;align-items:center}
.tag{display:inline-block;padding:3px 10px;border-radius:999px;font-size:12.5px;font-weight:700}.tag.ok{background:#dcfce7;color:#166534}.tag.pend{background:#fef9c3;color:#854d0e}.tag.er{background:#fee2e2;color:#991b1b}.tag.ci{background:#e2e8f0;color:#334155}
table{width:100%;border-collapse:collapse;margin-top:8px;font-size:14px}td{padding:7px 4px;border-bottom:1px solid #eef0f6}td.v{text-align:right;white-space:nowrap}tr.tot td{font-weight:800;border-bottom:0}
.btn{display:block;width:100%;margin-top:10px;padding:13px;border:0;border-radius:12px;background:var(--verde);color:#fff;font-size:15.5px;font-weight:800;cursor:pointer}.btn:disabled{background:#94a3b8}.btn.sec{background:#fff;color:#0f766e;border:2px solid #0f766e;padding:11px}.msg.info{background:#e0f2fe;color:#075985;font-weight:500;font-size:13.5px}.lnk{background:none;border:0;color:#b91c1c;text-decoration:underline;cursor:pointer;font-size:12.5px;padding:0 0 0 6px}
small{color:#64748b}
</style></head><body>
<div class="top"><a href="inicio.php">← Início</a><h1>Ofertas → caixa da EBD</h1><p>Envie a oferta de cada domingo para o caixa da EBD no sistema da igreja. Cada classe vira uma entrada. O sistema não deixa enviar duas vezes. Se o tesoureiro já lançou a oferta à mão no caixa, use <b>“Já foi lançado — confirmar”</b> para tirar o domingo da lista sem enviar.</p></div>
<div class="wrap">
<?php if ($msg) { ?><div class="msg <?= of_h($msg[0]) ?>"><?= of_h($msg[1]) ?></div><?php } ?>
<?php if (!$conexaoOk) { ?><div class="msg erro">Não consegui falar com o sistema da igreja agora. Tente de novo em instantes.</div><?php } ?>
<?php if (!$dias) { ?><div class="dia">Nenhum domingo com chamada nos últimos 4 meses.</div><?php } ?>
<?php foreach ($dias as $d) { $data = $d['data_aula']; $cls = of_classes_do_dia($data); $st = (array)($status[$data] ?? array()); $mn = (array)($manual[$data] ?? array()); $falta = 0; $menor = 0; $tot = 0; $env = 0; $man = 0; $manPor = ''; $manQ = '';
  foreach ($mn as $x) { $man += (float)$x['v']; $manPor = (string)($x['por'] ?? ''); $manQ = (string)($x['q'] ?? ''); }
  foreach ($cls as $c) { $v = (float)$c['valor']; $e = (float)($st[(int)$c['classe_id']]['v'] ?? 0) + (float)($mn[(int)$c['classe_id']]['v'] ?? 0); $tot += $v; $env += $e; if ($v - $e > 0.005) $falta += $v - $e; if ($e - $v > 0.005) $menor++; }
  $tudo = $tot > 0 && $falta < 0.005; ?>
  <div class="dia"><h2><span>Domingo <?= of_h(of_br($data)) ?></span>
    <?php if ($tot <= 0) { ?><span class="tag ci">sem oferta</span><?php } elseif ($tudo && $man > 0.004) { ?><span class="tag ok">✓ lançado à mão no caixa</span><?php } elseif ($tudo) { ?><span class="tag ok">✓ no caixa da EBD</span><?php } elseif ($env > 0) { ?><span class="tag pend">falta enviar <?= of_moeda($falta) ?></span><?php } else { ?><span class="tag pend">não enviado</span><?php } ?></h2>
    <table><?php foreach ($cls as $c) { $v = (float)$c['valor']; $e = (float)($st[(int)$c['classe_id']]['v'] ?? 0); ?>
      <tr><td><?= of_h($c['classe']) ?><br><small><?= of_h($c['congregacao']) ?></small></td><td class="v"><?= of_moeda($v) ?><br>
        <?php $e = (float)($st[(int)$c['classe_id']]['v'] ?? 0) + (float)($mn[(int)$c['classe_id']]['v'] ?? 0); $ehMan = !empty($mn[(int)$c['classe_id']]); ?>
        <?php if ($v > 0 && $ehMan && abs($v - $e) < 0.005) { ?><span class="tag ok">lançado à mão</span><?php } elseif ($v <= 0) { ?><small>—</small><?php } elseif (abs($v - $e) < 0.005) { ?><span class="tag ok">enviado</span><?php } elseif ($e > $v) { ?><span class="tag er">no caixa: <?= of_moeda($e) ?></span><?php } elseif ($e > 0) { ?><span class="tag pend">falta <?= of_moeda($v - $e) ?></span><?php } else { ?><span class="tag ci">não enviado</span><?php } ?></td></tr>
    <?php } ?><tr class="tot"><td>Total do domingo</td><td class="v"><?= of_moeda($tot) ?></td></tr></table>
    <?php if ($menor) { ?><p class="msg aviso" style="margin:8px 0 0">A oferta de <?= $menor ?> classe(s) diminuiu depois do envio. O tesoureiro da EBD corrige no sistema da igreja (Corrigir um lançamento).</p><?php } ?>
    <?php $dMes = substr($data, 0, 7); $noDia = (float)($cxDia[$data] ?? 0); $noMes = (float)($cxMes[$dMes] ?? 0);
    if ($falta >= 0.005 && ($noDia > 0.004 || $noMes > 0.004)) { ?><p class="msg info" style="margin:8px 0 0">No caixa da EBD já há lançamentos feitos à mão: <?= of_moeda($noDia) ?> neste dia · <?= of_moeda($noMes) ?> de oferta no mês. Pergunte ao tesoureiro se a oferta deste domingo já está aí.</p><?php } ?>
    <?php if ($man > 0.004) { ?><p style="margin:8px 0 0"><small>Confirmado como lançado à mão<?= $manPor ? ' por ' . of_h($manPor) : '' ?><?= !empty($manQ) ? ' em ' . of_h(of_br(substr($manQ, 0, 10))) : '' ?>.</small>
      <form method="post" style="display:inline" onsubmit="return confirm('Desfazer a confirmação do domingo <?= of_h(of_br($data)) ?>? Ele volta para a lista de ofertas a enviar.')"><?= function_exists('ebd_csrf_campo') ? ebd_csrf_campo() : '' ?><input type="hidden" name="acao" value="desconfirmar"><input type="hidden" name="data" value="<?= of_h($data) ?>"><button class="lnk">desfazer confirmação</button></form></p><?php } ?>
    <?php if ($falta >= 0.005 && $conexaoOk) { ?>
      <form method="post" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Enviando…'"><?= function_exists('ebd_csrf_campo') ? ebd_csrf_campo() : '' ?><input type="hidden" name="acao" value="enviar"><input type="hidden" name="data" value="<?= of_h($data) ?>">
        <button class="btn" onclick="return confirm('Enviar <?= of_h(of_moeda($falta)) ?> do domingo <?= of_h(of_br($data)) ?> para o caixa da EBD?')">Enviar <?= of_moeda($falta) ?> para o caixa da EBD</button></form>
      <form method="post" onsubmit="this.querySelector('button').disabled=true"><?= function_exists('ebd_csrf_campo') ? ebd_csrf_campo() : '' ?><input type="hidden" name="acao" value="confirmar"><input type="hidden" name="data" value="<?= of_h($data) ?>">
        <button class="btn sec" onclick="return confirm('O tesoureiro JÁ LANÇOU à mão a oferta do domingo <?= of_h(of_br($data)) ?> (<?= of_h(of_moeda($falta)) ?>) no caixa da EBD?\n\nSe confirmar, este domingo sai da lista e NÃO será enviado.')">✓ Já foi lançado no caixa — confirmar</button></form>
    <?php } ?>
  </div>
<?php } ?>
<p style="text-align:center"><small>Enviando como <?= of_h($meuNome) ?>. Cada envio fica registrado na auditoria do sistema da igreja.</small></p>
</div></body></html>
