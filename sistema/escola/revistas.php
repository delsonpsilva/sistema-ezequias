<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/**
 * REVISTAS (Pacote B · out/2026)
 * Pedido por classe (quantas pedir, quantas chegaram, preço) e
 * entrega/pagamento por aluno. Marcações salvam na hora, sem duplicar
 * (uma linha por aluno por trimestre).
 */
require_once __DIR__ . '/app/extras.php';
ebd_exigir_equipe();
$u = eu();
$classes = ebd_classes_visiveis();
$ids = array_map(fn($c) => (int)$c['id'], $classes);
$nomeClasse = array_column($classes, 'nome_classe', 'id');
[$anoA, $triA] = ebd_trimestre_atual();
// perto do fim do trimestre, a secretaria já trabalha com o próximo
$ano = (int)($_GET['ano'] ?? $anoA); $tri = (int)($_GET['tri'] ?? $triA);
if ($tri < 1 || $tri > 4 || $ano < 2020 || $ano > 2100) { $ano = $anoA; $tri = $triA; }
$aba = ($_GET['aba'] ?? '') === 'entregas' ? 'entregas' : 'pedido';
$cls = (int)($_GET['classe'] ?? ($ids[0] ?? 0));
if (!in_array($cls, $ids, true)) $cls = $ids[0] ?? 0;
function moeda($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }
function num_br($v): float { $v = trim((string)$v); if (str_contains($v, ',')) $v = str_replace(['.', ','], ['', '.'], $v); return max(0, round((float)$v, 2)); }

/* ---------- marcação rápida (entregue / pago), responde JSON ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'marcar') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        ebd_csrf_validar();
        $aid = (int)($_POST['aluno_id'] ?? 0); $campo = $_POST['campo'] ?? ''; $val = (int)($_POST['valor'] ?? 0) ? 1 : 0;
        $cid = (int)db_val('SELECT classe_id FROM matriculas_trimestrais WHERE aluno_id=? AND ano=? AND trimestre=? LIMIT 1', [$aid, $ano, $tri], 0);
        if (!$cid || !in_array($cid, $ids, true)) throw new RuntimeException('Aluno fora das suas classes.');
        $preco = (float)db_val('SELECT valor_unit FROM ebd_revistas_pedidos WHERE ano=? AND trimestre=? AND classe_id=?', [$ano, $tri, $cid], 0);
        db_q('INSERT IGNORE INTO ebd_revistas_alunos (aluno_id, ano, trimestre, classe_id) VALUES (?,?,?,?)', [$aid, $ano, $tri, $cid])->close();
        if ($campo === 'entregue') {
            db_q('UPDATE ebd_revistas_alunos SET entregue=?, entregue_em=IF(?=1, COALESCE(entregue_em, NOW()), NULL), usuario_id=? WHERE aluno_id=? AND ano=? AND trimestre=?', [$val, $val, $u['id'], $aid, $ano, $tri])->close();
        } elseif ($campo === 'pago') {
            $valor = isset($_POST['valor_pago']) ? num_br($_POST['valor_pago']) : $preco;
            db_q('UPDATE ebd_revistas_alunos SET pago=?, valor_pago=?, pago_em=IF(?=1, COALESCE(pago_em, NOW()), NULL), usuario_id=? WHERE aluno_id=? AND ano=? AND trimestre=?', [$val, $val ? $valor : 0, $val, $u['id'], $aid, $ano, $tri])->close();
        } else throw new RuntimeException('Campo inválido.');
        echo json_encode(['ok' => true]);
    } catch (Throwable $e) { echo json_encode(['ok' => false, 'msg' => $e->getMessage()]); }
    exit;
}

/* ---------- salvar pedido ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ebd_csrf_validar();
    try {
        $conn->begin_transaction();
        foreach ($_POST['p'] ?? [] as $cid => $p) {
            $cid = (int)$cid; if (!in_array($cid, $ids, true)) continue;
            db_q('INSERT INTO ebd_revistas_pedidos (ano, trimestre, classe_id, qtd_pedida, qtd_recebida, valor_unit, obs) VALUES (?,?,?,?,?,?,?)
                  ON DUPLICATE KEY UPDATE qtd_pedida=VALUES(qtd_pedida), qtd_recebida=VALUES(qtd_recebida), valor_unit=VALUES(valor_unit), obs=VALUES(obs)',
                [$ano, $tri, $cid, max(0, (int)($p['pedida'] ?? 0)), max(0, (int)($p['recebida'] ?? 0)), num_br($p['valor'] ?? 0), mb_substr(trim((string)($p['obs'] ?? '')), 0, 255)])->close();
        }
        $conn->commit();
        ebd_log('REVISTAS', 'PEDIDO', "$tri/$ano");
        ebd_flash('Pedido de revistas salvo.');
    } catch (Throwable $e) { try { $conn->rollback(); } catch (Throwable $x) {} ebd_flash('Não foi possível salvar: ' . $e->getMessage(), 'erro'); }
    ebd_redirecionar('revistas.php?' . http_build_query(['ano' => $ano, 'tri' => $tri]));
}

/* ---------- dados ---------- */
$in = implode(',', $ids ?: [0]);
$ped = [];
foreach (db_all("SELECT * FROM ebd_revistas_pedidos WHERE ano=? AND trimestre=? AND classe_id IN ($in)", [$ano, $tri]) as $r) $ped[(int)$r['classe_id']] = $r;
$mat = array_column(db_all("SELECT classe_id, COUNT(*) n FROM matriculas_trimestrais WHERE ano=? AND trimestre=? AND classe_id IN ($in) GROUP BY classe_id", [$ano, $tri]), 'n', 'classe_id');
$ent = [];
foreach (db_all("SELECT classe_id, SUM(entregue) e, SUM(pago) p, SUM(valor_pago) v FROM ebd_revistas_alunos WHERE ano=? AND trimestre=? AND classe_id IN ($in) GROUP BY classe_id", [$ano, $tri]) as $r) $ent[(int)$r['classe_id']] = $r;
$T = ['mat' => 0, 'ped' => 0, 'rec' => 0, 'custo' => 0.0, 'ent' => 0, 'pag' => 0, 'receb' => 0.0];
foreach ($classes as $c) {
    $cid = (int)$c['id']; $p = $ped[$cid] ?? null;
    $T['mat'] += (int)($mat[$cid] ?? 0); $T['ped'] += (int)($p['qtd_pedida'] ?? 0); $T['rec'] += (int)($p['qtd_recebida'] ?? 0);
    $T['custo'] += (int)($p['qtd_pedida'] ?? 0) * (float)($p['valor_unit'] ?? 0);
    $T['ent'] += (int)($ent[$cid]['e'] ?? 0); $T['pag'] += (int)($ent[$cid]['p'] ?? 0); $T['receb'] += (float)($ent[$cid]['v'] ?? 0);
}
[$anoP, $triP] = ebd_trimestre_vizinho($ano, $tri, -1); [$anoN, $triN] = ebd_trimestre_vizinho($ano, $tri, 1);
$link = fn(array $x = []) => 'revistas.php?' . http_build_query(array_merge(['ano' => $ano, 'tri' => $tri, 'aba' => $aba, 'classe' => $cls], $x));

$alunos = [];
if ($aba === 'entregas' && $cls) {
    $alunos = db_all("SELECT a.id, a.nome_aluno, COALESCE(r.entregue,0) entregue, COALESCE(r.pago,0) pago, COALESCE(r.valor_pago,0) valor_pago
                      FROM matriculas_trimestrais m JOIN alunos a ON a.id=m.aluno_id
                      LEFT JOIN ebd_revistas_alunos r ON r.aluno_id=a.id AND r.ano=m.ano AND r.trimestre=m.trimestre
                      WHERE m.classe_id=? AND m.ano=? AND m.trimestre=? ORDER BY a.nome_aluno", [$cls, $ano, $tri]);
}
$precoCls = (float)($ped[$cls]['valor_unit'] ?? 0);

ui_inicio('Revistas', ['body' => 'com-nav']);
ui_topo('Revistas', ebd_trimestre_rotulo($ano, $tri), 'inicio.php');
?>
<main class="conteudo largo">
  <?= ebd_flash_mostrar() ?>
  <nav class="trocar-tri">
    <a class="btn btn-claro btn-mini" href="<?= e($link(['ano' => $anoP, 'tri' => $triP])) ?>">‹ <?= $triP ?>º tri</a>
    <strong><?= e(ebd_trimestre_rotulo($ano, $tri)) ?></strong>
    <a class="btn btn-claro btn-mini" href="<?= e($link(['ano' => $anoN, 'tri' => $triN])) ?>"><?= $triN ?>º tri ›</a>
  </nav>
  <section class="kpis">
    <div class="kpi kpi-azul"><span class="kpi-ic"><?= ui_icone('livro') ?></span><div><small>Pedidas / chegaram</small><b><?= $T['ped'] ?><em>/<?= $T['rec'] ?></em></b><span class="kpi-sub"><?= $T['mat'] ?> alunos matriculados</span></div></div>
    <div class="kpi kpi-verde"><span class="kpi-ic"><?= ui_icone('check') ?></span><div><small>Entregues</small><b><?= $T['ent'] ?></b><span class="kpi-sub">aos alunos</span></div></div>
    <div class="kpi kpi-chama"><span class="kpi-ic"><?= ui_icone('oferta') ?></span><div><small>Recebido dos alunos</small><b><?= e(moeda($T['receb'])) ?></b><span class="kpi-sub"><?= $T['pag'] ?> pagaram</span></div></div>
    <div class="kpi kpi-roxo"><span class="kpi-ic"><?= ui_icone('financeiro') ?></span><div><small>Custo do pedido</small><b><?= e(moeda($T['custo'])) ?></b><span class="kpi-sub">quantidade × preço</span></div></div>
  </section>
  <nav class="abas" role="tablist">
    <a href="<?= e($link(['aba' => 'pedido'])) ?>" <?= $aba === 'pedido' ? 'aria-selected="true"' : '' ?>>Pedido por classe</a>
    <a href="<?= e($link(['aba' => 'entregas'])) ?>" <?= $aba === 'entregas' ? 'aria-selected="true"' : '' ?>>Entrega e pagamento</a>
  </nav>

  <?php if ($aba === 'pedido'): ?>
  <form method="post" class="cartao"><?= ebd_csrf_campo() ?>
    <h2 class="cartao-titulo">Quantas revistas cada classe precisa</h2>
    <p class="sub">A sugestão é o número de matriculados + 10% (para visitantes e novos alunos).</p>
    <div class="tabela-rolagem"><table class="tabela tabela-form">
      <thead><tr><th>Classe</th><th>Matric.</th><th>Sugestão</th><th>Pedidas</th><th>Chegaram</th><th>Preço (R$)</th><th>Total</th><th>Entregues</th><th>Obs.</th></tr></thead>
      <tbody>
      <?php foreach ($classes as $c): $cid = (int)$c['id']; $p = $ped[$cid] ?? []; $m = (int)($mat[$cid] ?? 0); $sug = (int)ceil($m * 1.1); ?>
        <tr><td><strong><?= e($c['nome_classe']) ?></strong></td><td><?= $m ?></td>
          <td><button type="button" class="link-mini" onclick="this.closest('tr').querySelector('.q-ped').value=<?= $sug ?>"><?= $sug ?> ↓</button></td>
          <td><input class="q-ped" name="p[<?= $cid ?>][pedida]" type="number" min="0" value="<?= (int)($p['qtd_pedida'] ?? 0) ?>"></td>
          <td><input name="p[<?= $cid ?>][recebida]" type="number" min="0" value="<?= (int)($p['qtd_recebida'] ?? 0) ?>"></td>
          <td><input name="p[<?= $cid ?>][valor]" inputmode="decimal" value="<?= e(number_format((float)($p['valor_unit'] ?? 0), 2, ',', '')) ?>"></td>
          <td class="num"><?= e(moeda((int)($p['qtd_pedida'] ?? 0) * (float)($p['valor_unit'] ?? 0))) ?></td>
          <td><?= (int)($ent[$cid]['e'] ?? 0) ?>/<?= $m ?></td>
          <td><input name="p[<?= $cid ?>][obs]" value="<?= e($p['obs'] ?? '') ?>" placeholder="—"></td></tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td>Total</td><td><?= $T['mat'] ?></td><td></td><td><?= $T['ped'] ?></td><td><?= $T['rec'] ?></td><td></td><td class="num"><?= e(moeda($T['custo'])) ?></td><td><?= $T['ent'] ?></td><td></td></tr></tfoot>
    </table></div>
    <div class="linha-form" style="margin-top:12px"><button class="btn btn-primario">Salvar pedido</button>
      <button type="button" class="btn btn-claro" onclick="window.print()">Imprimir</button></div>
  </form>

  <?php else: ?>
  <div class="filtro-tipos">
    <?php foreach ($classes as $c): ?><a class="chip<?= $cls === (int)$c['id'] ? ' on' : '' ?>" href="<?= e($link(['classe' => (int)$c['id']])) ?>"><?= e($c['nome_classe']) ?></a><?php endforeach; ?>
  </div>
  <section class="cartao">
    <div class="cartao-cab"><h2 class="cartao-titulo"><?= e($nomeClasse[$cls] ?? '') ?> · <?= count($alunos) ?> aluno(s)</h2>
      <span class="sub">Preço: <?= $precoCls ? e(moeda($precoCls)) : '<a href="' . e($link(['aba' => 'pedido'])) . '">definir no pedido</a>' ?></span></div>
    <?php if (!$alunos): ?><p class="sub">Nenhum aluno matriculado nesta classe no trimestre.</p><?php endif; ?>
    <p class="sub">Toque para marcar. Salva na hora.</p>
    <ul class="rev-lista" id="revLista" data-csrf="<?= e(ebd_csrf_token()) ?>" data-url="<?= e($link()) ?>">
      <?php foreach ($alunos as $a): ?>
      <li><span class="rev-nome"><?= e($a['nome_aluno']) ?></span>
        <button type="button" class="chip<?= $a['entregue'] ? ' on' : '' ?>" data-aluno="<?= (int)$a['id'] ?>" data-campo="entregue">📘 Recebeu</button>
        <button type="button" class="chip<?= $a['pago'] ? ' on' : '' ?>" data-aluno="<?= (int)$a['id'] ?>" data-campo="pago">💵 Pagou<?= $a['pago'] && (float)$a['valor_pago'] ? ' ' . e(number_format((float)$a['valor_pago'], 2, ',', '.')) : '' ?></button></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
</main>
<script>
(function () {
  var lista = document.getElementById('revLista'); if (!lista) return;
  lista.addEventListener('click', function (ev) {
    var b = ev.target.closest('button[data-campo]'); if (!b || b.disabled) return;
    var novo = b.classList.contains('on') ? 0 : 1;
    var fd = new FormData();
    fd.append('acao', 'marcar'); fd.append('csrf_token', lista.dataset.csrf);
    fd.append('aluno_id', b.dataset.aluno); fd.append('campo', b.dataset.campo); fd.append('valor', novo);
    b.disabled = true; b.classList.toggle('on', !!novo);
    fetch(lista.dataset.url, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.text(); })
      .then(function (t) { try { return JSON.parse(t); } catch (e) { throw new Error('a sessão expirou. Atualize a página.'); } })
      .then(function (r) { if (!r.ok) throw new Error(r.msg || 'erro'); if (b.dataset.campo === 'pago' && !novo) b.textContent = '💵 Pagou'; })
      .catch(function (e) { b.classList.toggle('on', !novo); alert('Não foi possível salvar: ' + e.message); })
      .finally(function () { b.disabled = false; });
  });
})();
</script>
<?php ui_nav('revistas'); ui_fim(); ?>
