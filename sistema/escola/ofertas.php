<?php
/**
 * OFERTAS DO DIA E FECHAMENTO (Pacote Ofertas · nov/2026)
 * Depois que as classes recolhem a oferta, a secretaria lança aqui o valor de
 * cada classe (salva sozinho) e fecha o relatório do dia.
 * O valor vai para o mesmo lugar de sempre (resumo da chamada), então o
 * Financeiro, os Relatórios, o Telão e o envio ao caixa continuam iguais.
 */
require_once __DIR__ . '/app/chamada_regras.php';
require_once __DIR__ . '/app/extras.php';
ebd_exigir_equipe();
$u = eu();
$hoje = ebd_hoje();
$dinheiro = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');

/** "1.234,50", "25", "25,5", "25.50" -> float (ou null se inválido) */
function of_valor($s): ?float {
    $s = trim(str_replace(['R$', ' '], '', (string)$s));
    if ($s === '') return 0.0;
    if (strpos($s, ',') !== false) $s = str_replace(',', '.', str_replace('.', '', $s));
    if (!is_numeric($s)) return null;
    $v = round((float)$s, 2);
    return ($v < 0 || $v > 100000) ? null : $v;
}
function of_dia_valido(string $d, string $hoje): bool {
    return ebd_data_valida($d) && $d <= $hoje && $d >= date('Y-m-d', strtotime("$hoje -90 days"));
}
function of_lancada(int $classeId, string $data): ?array {
    try { return db_one('SELECT l.*, u.nome AS usuario_nome FROM ebd_ofertas_lancadas l LEFT JOIN usuarios u ON u.id=l.usuario_id WHERE l.classe_id=? AND l.data_aula=?', [$classeId, $data]); }
    catch (Throwable $e) { return null; }
}

$classes = ebd_classes_visiveis();
$porId = [];
foreach ($classes as $c) $porId[(int)$c['id']] = $c;

/* ------------------------------------------------------------------ */
/* Salvar a oferta de uma classe (chamado pela própria tela, sem recarregar) */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'salvar') {
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    $sai = function (bool $ok, string $msg, array $x = []) { echo json_encode(['ok' => $ok, 'msg' => $msg] + $x, JSON_UNESCAPED_UNICODE); exit; };
    try {
        if (!hash_equals((string)ebd_csrf_token(), (string)($_POST['csrf_token'] ?? ''))) $sai(false, 'Página antiga. Atualize a tela e lance de novo.', ['recarregar' => true]);
        $cid = (int)($_POST['classe_id'] ?? 0); $data = (string)($_POST['data'] ?? '');
        if (!isset($porId[$cid])) $sai(false, 'Classe não encontrada.');
        if (!of_dia_valido($data, $hoje)) $sai(false, 'Data inválida.');
        $valor = of_valor($_POST['valor'] ?? '');
        if ($valor === null) $sai(false, 'Valor inválido. Use só números, por exemplo 25,50.');
        $cong = (int)($porId[$cid]['congregacao_id'] ?: 1);
        $pres = (int)db_val('SELECT COUNT(*) FROM registros_presenca WHERE classe_id=? AND data_aula=? AND presente=1', [$cid, $data], 0);
        $ids = array_column(db_all('SELECT id FROM resumo_classe WHERE classe_id=? AND data_aula=? ORDER BY id DESC', [$cid, $data]), 'id');
        if ($ids) {
            db_q('UPDATE resumo_classe SET oferta_total=? WHERE id=?', [$valor, (int)$ids[0]])->close();
            // resumo repetido do mesmo dia (herança antiga): o valor fica só no mais novo, para não somar em dobro
            foreach (array_slice($ids, 1) as $velho) db_q('UPDATE resumo_classe SET oferta_total=0 WHERE id=?', [(int)$velho])->close();
        } else {
            $prof = function_exists('escala_professor') ? escala_professor($cid, $data) : '';
            db_q('INSERT INTO resumo_classe (classe_id,data_aula,professor_nome,presentes,oferta_total,visitantes,congregacao_id) VALUES (?,?,?,?,?,0,?)', [$cid, $data, $prof, $pres, $valor, $cong])->close();
        }
        db_q('INSERT INTO ebd_ofertas_lancadas (classe_id, data_aula, valor, usuario_id, lancado_em) VALUES (?,?,?,?,NOW())
              ON DUPLICATE KEY UPDATE valor=VALUES(valor), usuario_id=VALUES(usuario_id), lancado_em=NOW()', [$cid, $data, $valor, $u['id']])->close();
        ebd_log('OFERTAS', 'LANCOU', $porId[$cid]['nome_classe'] . ' · ' . $data . ' · ' . number_format($valor, 2, ',', '.'), $cong);
        $sai(true, 'Salvo.', ['valor' => $valor, 'texto' => number_format($valor, 2, ',', '.')]);
    } catch (Throwable $e) { error_log('ofertas.php: ' . $e->getMessage()); $sai(false, 'Erro ao salvar. Tente de novo.'); }
}

/* ------------------------------------------------------------------ */
/* Fechar / reabrir o dia (mesma trava que já existe na tela inicial)  */
/* ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['acao'] ?? '', ['fechar', 'reabrir'], true)) {
    ebd_csrf_validar();
    $gid = (int)($_POST['congregacao_id'] ?? 0); $d = (string)($_POST['data'] ?? '');
    $novo = $_POST['acao'] === 'fechar' ? 'FECHADA' : 'ABERTA';
    if (ebd_pode_congregacao($gid) && of_dia_valido($d, $hoje)) {
        db_q("INSERT INTO ebd_travas_congregacao (congregacao_id, data_aula, status, fechado_por, fechado_em, reaberto_por, reaberto_em, observacao, atualizado_em)
              VALUES (?,?,?,?,?,?,?,'',NOW())
              ON DUPLICATE KEY UPDATE status=VALUES(status), fechado_por=COALESCE(VALUES(fechado_por),fechado_por), fechado_em=COALESCE(VALUES(fechado_em),fechado_em),
                reaberto_por=COALESCE(VALUES(reaberto_por),reaberto_por), reaberto_em=COALESCE(VALUES(reaberto_em),reaberto_em), atualizado_em=NOW()",
            [$gid, $d, $novo, $novo === 'FECHADA' ? $u['id'] : null, $novo === 'FECHADA' ? date('Y-m-d H:i:s') : null,
             $novo === 'ABERTA' ? $u['id'] : null, $novo === 'ABERTA' ? date('Y-m-d H:i:s') : null])->close();
        ebd_log('TRAVA', $novo === 'FECHADA' ? 'FECHOU_RELATORIO' : 'REABRIU_RELATORIO', $d, $gid);
        ebd_flash($novo === 'FECHADA' ? 'Relatório de ' . ebd_data_br($d) . ' FECHADO. A portaria e a chamada dos professores ficam travadas para esse dia.'
                                      : 'Relatório de ' . ebd_data_br($d) . ' reaberto.');
    }
    ebd_redirecionar('ofertas.php?data=' . urlencode($d) . ($novo === 'FECHADA' ? '#final' : ''));
}

/* ------------------------------------------------------------------ */
/* Dados do dia                                                        */
/* ------------------------------------------------------------------ */
$in = implode(',', array_keys($porId) ?: [0]);
$dias = array_column(db_all("SELECT DISTINCT data_aula FROM resumo_classe WHERE classe_id IN ($in) AND data_aula BETWEEN ? AND ? ORDER BY data_aula DESC LIMIT 12", [date('Y-m-d', strtotime("$hoje -90 days")), $hoje]), 'data_aula');
$temAulaHoje = false;
foreach ($classes as $c) if (function_exists('ebd_dia_de_aula') ? ebd_dia_de_aula((int)($c['congregacao_id'] ?: 1), $hoje) : (int)date('w') === 0) { $temAulaHoje = true; break; }
if ($temAulaHoje && !in_array($hoje, $dias, true)) array_unshift($dias, $hoje);
$data = (string)($_GET['data'] ?? '');
if (!of_dia_valido($data, $hoje)) $data = $temAulaHoje ? $hoje : ($dias[0] ?? $hoje);
if (!in_array($data, $dias, true)) { $dias[] = $data; rsort($dias); }

$grupos = []; $T = ['pres' => 0, 'vis' => 0, 'oferta' => 0.0, 'classes' => 0, 'lancadas' => 0];
foreach ($classes as $c) {
    $cid = (int)$c['id']; $cong = (int)($c['congregacao_id'] ?: 1);
    $res = db_one('SELECT professor_nome, visitantes FROM resumo_classe WHERE classe_id=? AND data_aula=? ORDER BY id DESC LIMIT 1', [$cid, $data]);
    $oferta = (float)db_val('SELECT COALESCE(SUM(oferta_total),0) FROM resumo_classe WHERE classe_id=? AND data_aula=?', [$cid, $data], 0);
    $pres = (int)db_val('SELECT COUNT(*) FROM registros_presenca WHERE classe_id=? AND data_aula=? AND presente=1', [$cid, $data], 0);
    $aula = function_exists('ebd_dia_de_aula') ? (bool)ebd_dia_de_aula($cong, $data) : (int)date('w', strtotime($data)) === 0;
    if (!$aula && !$res && !$pres) continue;   // classe sem aula nesse dia
    $visNomes = (int)db_val('SELECT COUNT(*) FROM ebd_visitantes WHERE classe_id=? AND data_aula=?', [$cid, $data], 0);
    $l = of_lancada($cid, $data);
    $prof = trim((string)($res['professor_nome'] ?? ''));
    if ($prof === '' && function_exists('escala_professor')) $prof = escala_professor($cid, $data);
    $linha = ['id' => $cid, 'nome' => $c['nome_classe'], 'prof' => $prof, 'pres' => $pres, 'vis' => max((int)($res['visitantes'] ?? 0), $visNomes),
              'oferta' => $oferta, 'lancada' => (bool)$l || $oferta > 0, 'quem' => $l ? trim((string)$l['usuario_nome']) : '', 'final' => (bool)chamada_finalizada($cid, $data)];
    if (!isset($grupos[$cong])) $grupos[$cong] = ['id' => $cong, 'nome' => (string)($c['nome_congregacao'] ?? 'Congregação'), 'linhas' => [], 'total' => 0.0, 'pres' => 0, 'vis' => 0,
        'trava' => db_one('SELECT t.status, t.fechado_em, u.nome AS quem FROM ebd_travas_congregacao t LEFT JOIN usuarios u ON u.id=t.fechado_por WHERE t.congregacao_id=? AND t.data_aula=? ORDER BY t.id DESC LIMIT 1', [$cong, $data])];
    $grupos[$cong]['linhas'][] = $linha; $grupos[$cong]['total'] += $oferta; $grupos[$cong]['pres'] += $pres; $grupos[$cong]['vis'] += $linha['vis'];
    $T['pres'] += $pres; $T['vis'] += $linha['vis']; $T['oferta'] += $oferta; $T['classes']++; if ($linha['lancada']) $T['lancadas']++;
}
$todasFechadas = $grupos && !array_filter($grupos, fn($g) => strtoupper((string)($g['trava']['status'] ?? '')) !== 'FECHADA');
$textoZap = $grupos ? resumo_domingo_texto($data, array_values(array_filter($classes, fn($c) => isset($grupos[(int)($c['congregacao_id'] ?: 1)])))) : '';

ui_inicio('Ofertas do dia', ['body' => 'com-nav']);
ui_topo('Ofertas do dia', ucfirst(ebd_dia_semana($data)) . ', ' . ebd_data_br($data), 'inicio.php');
?>
<style>
.of-linha{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--linha)}
.of-linha:last-child{border-bottom:0}
.of-nome{flex:1;min-width:0;font-weight:800;font-size:16px}
.of-nome small{display:block;font-weight:600;color:var(--texto-2);font-size:12.5px}
.of-campo{flex:none;display:flex;align-items:center;gap:6px;border:2px solid var(--linha);border-radius:12px;padding:0 10px;background:#fff;min-height:52px}
.of-campo span{font-weight:700;color:var(--texto-2)}
.of-campo input{border:0;outline:0;width:96px;font-size:20px;font-weight:800;text-align:right;background:transparent;padding:8px 0;color:var(--texto)}
.of-linha.ok .of-campo{border-color:var(--verde);background:#f4fff7}
.of-linha.salvando .of-campo{border-color:var(--chama)}
.of-linha.erro .of-campo{border-color:var(--vermelho);background:#fff5f5}
.of-st{flex:none;width:22px;text-align:center;font-weight:800;color:var(--verde)}
.of-linha.erro .of-st{color:var(--vermelho)}
.of-barra{position:sticky;bottom:74px;z-index:5;background:var(--azul-800);color:#fff;border-radius:16px;padding:12px 16px;display:flex;justify-content:space-between;align-items:center;gap:10px;box-shadow:0 8px 24px rgba(7,26,39,.3);margin:12px 0}
.of-barra b{font-size:24px}.of-barra small{display:block;opacity:.85;font-weight:600}
.of-zap{width:100%;min-height:210px;border:1.5px solid var(--linha);border-radius:12px;padding:10px;font:14px/1.45 ui-monospace,Menlo,Consolas,monospace;background:#fff}
.of-erro{color:var(--vermelho);font-weight:700;font-size:13px;margin:2px 0 0}
@media(min-width:900px){.of-barra{bottom:14px}}
@media print{.lateral,.nav-inferior,.topo,.nao-imprime,.of-barra{display:none!important}.conteudo{padding:0!important;max-width:none!important}body{background:#fff!important;padding:0!important}.of-campo{border:0;min-height:0}}
</style>
<main class="conteudo">
  <?= ebd_flash_mostrar() ?>
  <form class="cartao nao-imprime" method="get" action="ofertas.php">
    <label class="campo" style="margin:0"><span>Dia da aula</span>
      <select name="data" onchange="this.form.submit()">
        <?php foreach ($dias as $d): ?><option value="<?= e($d) ?>" <?= $d === $data ? 'selected' : '' ?>><?= e(ucfirst(ebd_dia_semana($d)) . ', ' . ebd_data_br($d) . ($d === $hoje ? ' (hoje)' : '')) ?></option><?php endforeach; ?>
      </select></label>
  </form>

  <?php if (!$grupos): ?>
    <div class="vazio">Nenhuma classe teve aula em <?= e(ebd_data_br($data)) ?>.</div>
  <?php endif; ?>

  <?php foreach ($grupos as $g): $fechado = strtoupper((string)($g['trava']['status'] ?? '')) === 'FECHADA';
        $faltam = count(array_filter($g['linhas'], fn($l) => !$l['lancada'])); ?>
  <section class="cartao" data-grupo="<?= $g['id'] ?>">
    <div class="cartao-cab"><h2 class="cartao-titulo"><?= e($g['nome']) ?></h2>
      <?= $fechado ? '<span class="selo selo-ok">🔒 relatório fechado</span>' : '<span class="selo selo-and">em aberto</span>' ?></div>
    <p class="sub nao-imprime">Digite o valor que cada classe trouxe. Salva sozinho ao sair do campo. Classe sem oferta: digite 0.</p>
    <?php foreach ($g['linhas'] as $l): ?>
    <div class="of-linha<?= $l['lancada'] ? ' ok' : '' ?>" data-classe="<?= $l['id'] ?>">
      <div class="of-nome"><?= e($l['nome']) ?>
        <small><?= $l['prof'] !== '' ? 'Prof. ' . e($l['prof']) . ' · ' : '' ?><?= $l['pres'] ?> presente(s)<?= $l['vis'] ? ' · ' . $l['vis'] . ' visit.' : '' ?><?= $l['final'] ? '' : ' · chamada não finalizada' ?></small>
        <p class="of-erro" hidden></p></div>
      <label class="of-campo"><span>R$</span><input type="text" inputmode="decimal" autocomplete="off" aria-label="Oferta de <?= e($l['nome']) ?>"
             value="<?= $l['lancada'] ? e(number_format($l['oferta'], 2, ',', '.')) : '' ?>" placeholder="0,00"></label>
      <span class="of-st"><?= $l['lancada'] ? '✓' : '' ?></span>
    </div>
    <?php endforeach; ?>
    <div class="of-linha" style="font-weight:800"><div class="of-nome">Total de <?= e($g['nome']) ?><small><?= $g['pres'] ?> presente(s) · <?= $g['vis'] ?> visitante(s)</small></div>
      <span data-total-grupo style="font-size:20px"><?= e($dinheiro($g['total'])) ?></span><span class="of-st"></span></div>

    <div class="nao-imprime" style="margin-top:12px">
    <?php if (!$fechado): ?>
      <form method="post" action="ofertas.php" data-fechar data-faltam="<?= $faltam ?>">
        <?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="fechar"><input type="hidden" name="congregacao_id" value="<?= $g['id'] ?>"><input type="hidden" name="data" value="<?= e($data) ?>">
        <button class="btn btn-primario btn-bloco" type="submit">🔒 Fechar o relatório de <?= e($g['nome']) ?></button>
      </form>
    <?php else: ?>
      <p class="sub">Fechado<?= !empty($g['trava']['quem']) ? ' por ' . e($g['trava']['quem']) : '' ?><?= !empty($g['trava']['fechado_em']) ? ' em ' . e(date('d/m H:i', strtotime($g['trava']['fechado_em']))) : '' ?>. A oferta ainda pode ser corrigida aqui pela secretaria.</p>
      <form method="post" action="ofertas.php" onsubmit="return confirm('Reabrir o relatório deste dia? A portaria e a chamada dos professores voltam a aceitar lançamentos.')">
        <?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="reabrir"><input type="hidden" name="congregacao_id" value="<?= $g['id'] ?>"><input type="hidden" name="data" value="<?= e($data) ?>">
        <button class="btn btn-claro btn-mini" type="submit">Reabrir</button>
      </form>
    <?php endif; ?>
    </div>
  </section>
  <?php endforeach; ?>

  <?php if ($grupos): ?>
  <div class="of-barra nao-imprime" aria-live="polite">
    <div><small>Total das ofertas</small><b id="ofTotal"><?= e($dinheiro($T['oferta'])) ?></b></div>
    <div style="text-align:right"><small>Classes lançadas</small><b><span id="ofFeitas"><?= $T['lancadas'] ?></span> de <?= $T['classes'] ?></b></div>
  </div>

  <section class="cartao" id="final">
    <div class="cartao-cab"><h2 class="cartao-titulo">Relatório final do dia</h2>
      <?= $todasFechadas ? '<span class="selo selo-ok">fechado</span>' : '<span class="selo selo-and">parcial — ainda em aberto</span>' ?></div>
    <section class="kpis" style="margin:8px 0 12px">
      <div class="kpi kpi-azul"><span class="kpi-ic"><?= ui_icone('presentes') ?></span><div><small>Presentes</small><b><?= $T['pres'] ?></b></div></div>
      <div class="kpi kpi-roxo"><span class="kpi-ic"><?= ui_icone('visitantes') ?></span><div><small>Visitantes</small><b><?= $T['vis'] ?></b></div></div>
      <div class="kpi kpi-chama"><span class="kpi-ic"><?= ui_icone('oferta') ?></span><div><small>Ofertas</small><b data-total-geral><?= e($dinheiro($T['oferta'])) ?></b></div></div>
    </section>
    <div class="nao-imprime">
      <label class="campo"><span>Resumo pronto para o WhatsApp</span><textarea class="of-zap" id="ofZap" rows="14" style="height:270px" readonly><?= e($textoZap) ?></textarea></label>
      <div class="acoes-linha" style="display:flex;gap:8px;flex-wrap:wrap">
        <button type="button" class="btn btn-primario" id="ofCopiar">Copiar o resumo</button>
        <a class="btn btn-claro" id="ofZapLink" href="https://wa.me/?text=<?= rawurlencode($textoZap) ?>" target="_blank" rel="noopener">Enviar no WhatsApp</a>
        <button type="button" class="btn btn-claro" onclick="window.print()">🖨️ Imprimir</button>
        <a class="btn btn-claro" href="ofertas-caixa.php">Enviar ao caixa da EBD</a>
        <a class="btn btn-claro" href="telao.php" target="_blank" rel="noopener">Abrir o telão</a>
      </div>
      <p class="dica">O resumo e o telão usam os valores salvos. Se você acabou de lançar uma oferta, <a href="ofertas.php?data=<?= e($data) ?>#final">atualize esta página</a> para o texto sair com o total novo.</p>
    </div>
  </section>
  <?php endif; ?>
</main>
<script>
(function () {
  var CSRF = <?= json_encode(ebd_csrf_token()) ?>, DATA = <?= json_encode($data) ?>;
  var linhas = Array.prototype.slice.call(document.querySelectorAll('.of-linha[data-classe]'));
  function ler(txt) { txt = String(txt).replace(/R\$|\s/g, ''); if (txt === '') return null; if (txt.indexOf(',') > -1) txt = txt.replace(/\./g, '').replace(',', '.'); var v = Number(txt); return isFinite(v) && v >= 0 && v <= 100000 ? Math.round(v * 100) / 100 : NaN; }
  function fmt(v) { return v.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function totais() {
    var geral = 0, feitas = 0;
    document.querySelectorAll('section[data-grupo]').forEach(function (g) {
      var t = 0;
      g.querySelectorAll('.of-linha[data-classe]').forEach(function (l) { var v = ler(l.querySelector('input').value); if (v && !isNaN(v)) t += v; if (l.classList.contains('ok')) feitas++; });
      g.querySelector('[data-total-grupo]').textContent = 'R$ ' + fmt(t); geral += t;
      var f = g.querySelector('form[data-fechar]'); if (f) f.dataset.faltam = g.querySelectorAll('.of-linha[data-classe]:not(.ok)').length;
    });
    document.getElementById('ofTotal').textContent = 'R$ ' + fmt(geral); document.getElementById('ofFeitas').textContent = feitas;
    var tg = document.querySelector('[data-total-geral]'); if (tg) tg.textContent = 'R$ ' + fmt(geral);
  }
  function salvar(l) {
    var inp = l.querySelector('input'), err = l.querySelector('.of-erro'), st = l.querySelector('.of-st');
    var v = ler(inp.value);
    if (v === null) { if (!l.classList.contains('ok')) return Promise.resolve(); v = 0; }   // campo apagado numa classe já lançada = zero
    if (isNaN(v)) { l.classList.remove('ok', 'salvando'); l.classList.add('erro'); st.textContent = '!'; err.textContent = 'Valor inválido. Use só números, por exemplo 25,50.'; err.hidden = false; return Promise.resolve(); }
    if (l.dataset.salvo === String(v)) return Promise.resolve();
    err.hidden = true; l.classList.remove('erro', 'ok'); l.classList.add('salvando'); st.textContent = '…';
    var fd = new FormData(); fd.append('acao', 'salvar'); fd.append('csrf_token', CSRF); fd.append('classe_id', l.dataset.classe); fd.append('data', DATA); fd.append('valor', String(v));
    return fetch('ofertas.php', { method: 'POST', body: fd, credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (r) {
      l.classList.remove('salvando');
      if (!r.ok) throw new Error(r.msg || 'Não salvou.');
      l.classList.add('ok'); st.textContent = '✓'; l.dataset.salvo = String(v); inp.value = r.texto; totais();
    }).catch(function (e) {
      l.classList.remove('salvando'); l.classList.add('erro'); st.textContent = '!';
      err.textContent = (navigator.onLine ? (e && e.message && e.message.length < 90 ? e.message : 'Não salvou.') : 'Sem internet.') + ' Toque no valor e confirme de novo.'; err.hidden = false; totais();
    });
  }
  linhas.forEach(function (l, i) {
    var inp = l.querySelector('input');
    if (l.classList.contains('ok')) l.dataset.salvo = String(ler(inp.value));
    inp.addEventListener('focus', function () { inp.select(); });
    inp.addEventListener('input', function () { l.querySelector('.of-erro').hidden = true; totais(); });
    inp.addEventListener('change', function () { salvar(l); });
    inp.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); var p = linhas[i + 1]; if (p) p.querySelector('input').focus(); else inp.blur(); } });
  });
  document.querySelectorAll('form[data-fechar]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (document.querySelector('.of-linha.salvando')) { ev.preventDefault(); alert('Espere terminar de salvar e toque de novo.'); return; }
      if (document.querySelector('.of-linha.erro')) { ev.preventDefault(); alert('Há uma oferta que não foi salva (marcada em vermelho). Corrija antes de fechar.'); return; }
      var n = +f.dataset.faltam;
      var msg = n > 0 ? 'ATENÇÃO: ' + n + ' classe(s) ainda sem oferta lançada.\n\nFechar o relatório mesmo assim?' : 'Fechar o relatório deste dia?\n\nA portaria e a chamada dos professores ficam travadas para esse dia.';
      if (!confirm(msg)) ev.preventDefault();
    });
  });
  var cp = document.getElementById('ofCopiar');
  if (cp) cp.addEventListener('click', function () {
    var t = document.getElementById('ofZap'); t.select();
    var ok = function () { cp.textContent = 'Copiado ✓'; setTimeout(function () { cp.textContent = 'Copiar o resumo'; }, 2500); };
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(t.value).then(ok, function () { document.execCommand('copy'); ok(); }); else { document.execCommand('copy'); ok(); }
  });
  window.addEventListener('beforeunload', function (ev) { if (document.querySelector('.of-linha.salvando, .of-linha.erro')) { ev.preventDefault(); ev.returnValue = ''; } });
})();
</script>
<?php ui_nav('ofertas'); ui_fim(); ?>
