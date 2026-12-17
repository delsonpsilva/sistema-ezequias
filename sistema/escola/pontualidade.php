<?php
/**
 * PONTUALIDADE (Pacote Portaria 3 · nov/2026) — só leitura.
 * Quem chega cedo: ranking das classes e lista por aluno, no trimestre ou num dia.
 * "Cedo" = presença registrada na portaria até o horário de início (ou marcada
 * pelo professor no botão ⏰ Cedo da chamada).
 */
require_once __DIR__ . '/app/chamada_regras.php';
ebd_exigir_equipe();

$classes = ebd_classes_visiveis();
$porId = [];
foreach ($classes as $c) $porId[(int)$c['id']] = $c;
[$anoA, $triA] = ebd_trimestre_atual();
$ano = (int)($_GET['ano'] ?? $anoA); $tri = (int)($_GET['tri'] ?? $triA);
if ($ano < 2020 || $ano > 2100 || $tri < 1 || $tri > 4) { $ano = $anoA; $tri = $triA; }
$ini = ebd_trimestre_inicio($ano, $tri);
$fim = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $ano, $tri * 3)));
$dia = ebd_data_valida((string)($_GET['dia'] ?? '')) && $_GET['dia'] >= $ini && $_GET['dia'] <= $fim ? (string)$_GET['dia'] : '';
$classeSel = (int)($_GET['classe'] ?? 0);
if (!isset($porId[$classeSel])) $classeSel = 0;

$in = implode(',', array_keys($porId) ?: [0]);
$de = $dia ?: $ini; $ate = $dia ?: $fim;
$dias = array_column(db_all("SELECT DISTINCT data_aula FROM registros_presenca WHERE classe_id IN ($in) AND data_aula BETWEEN ? AND ? AND presente=1 ORDER BY data_aula DESC", [$ini, $fim]), 'data_aula');

$porClasse = [];
foreach (db_all("SELECT classe_id, COUNT(DISTINCT data_aula) aulas, SUM(presente=1) pres, SUM(presente=1 AND chegou_cedo=1) cedo,
                        SUM(presente=1 AND tem_biblia=1) biblia, SUM(presente=1 AND COALESCE(tem_harpa,0)=1) harpa, SUM(presente=1 AND hora_chegada IS NOT NULL) portaria
                 FROM registros_presenca WHERE classe_id IN ($in) AND data_aula BETWEEN ? AND ? AND aluno_id > 0 GROUP BY classe_id HAVING pres > 0", [$de, $ate]) as $r) {
    $r['pct'] = (int)round($r['cedo'] / max(1, $r['pres']) * 100);
    $porClasse[(int)$r['classe_id']] = $r;
}
uasort($porClasse, fn($a, $b) => $b['pct'] <=> $a['pct'] ?: $b['pres'] <=> $a['pres']);

$filtroClasse = $classeSel ? ' AND r.classe_id=' . $classeSel : '';
$porAluno = db_all("SELECT a.id, a.nome_aluno, r.classe_id, SUM(r.presente=1) pres, SUM(r.presente=1 AND r.chegou_cedo=1) cedo,
                           SUM(r.presente=1 AND r.tem_biblia=1) biblia, SUM(r.presente=1 AND COALESCE(r.tem_harpa,0)=1) harpa,
                           MIN(CASE WHEN r.presente=1 THEN r.hora_chegada END) hora_min, MAX(CASE WHEN r.presente=1 THEN r.hora_chegada END) hora_max
                    FROM registros_presenca r JOIN alunos a ON a.id=r.aluno_id
                    WHERE r.classe_id IN ($in) AND r.data_aula BETWEEN ? AND ? $filtroClasse
                    GROUP BY a.id, a.nome_aluno, r.classe_id HAVING pres > 0
                    ORDER BY cedo DESC, pres DESC, a.nome_aluno", [$de, $ate]);

$T = ['pres' => 0, 'cedo' => 0, 'biblia' => 0, 'harpa' => 0, 'portaria' => 0];
foreach ($porClasse as $r) foreach ($T as $k => $_) $T[$k] += (int)$r[$k];
$pctT = $T['pres'] ? (int)round($T['cedo'] / $T['pres'] * 100) : 0;
[$anoAnt, $triAnt] = ebd_trimestre_vizinho($ano, $tri, -1); [$anoProx, $triProx] = ebd_trimestre_vizinho($ano, $tri, 1);
$link = fn(array $p) => 'pontualidade.php?' . http_build_query($p + ['ano' => $ano, 'tri' => $tri, 'dia' => $dia, 'classe' => $classeSel]);

ui_inicio('Pontualidade', ['body' => 'com-nav']);
ui_topo('Pontualidade', $dia ? ucfirst(ebd_dia_semana($dia)) . ', ' . ebd_data_br($dia) : ebd_trimestre_rotulo($ano, $tri), 'inicio.php');
?>
<style>@media print{.lateral,.nav-inferior,.topo,.nao-imprime{display:none!important}.conteudo{padding:0!important;max-width:none!important}body{background:#fff!important;padding:0!important}}
.pn-nav{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px}.pn-pos{display:inline-grid;place-items:center;width:26px;height:26px;border-radius:50%;background:var(--azul-100);color:var(--azul-800);font-weight:800;font-size:13px;margin-right:6px}.pn-1{background:var(--chama);color:#3b2203}</style>
<main class="conteudo largo">
  <div class="pn-nav nao-imprime">
    <a class="btn btn-claro btn-mini" href="<?= e($link(['ano' => $anoAnt, 'tri' => $triAnt, 'dia' => ''])) ?>">‹ <?= $triAnt ?>º tri</a>
    <strong><?= e(ebd_trimestre_rotulo($ano, $tri)) ?></strong>
    <a class="btn btn-claro btn-mini" href="<?= e($link(['ano' => $anoProx, 'tri' => $triProx, 'dia' => ''])) ?>"><?= $triProx ?>º tri ›</a>
  </div>
  <form class="cartao nao-imprime" method="get" action="pontualidade.php">
    <input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="tri" value="<?= $tri ?>">
    <div class="grade2">
      <label class="campo"><span>Período</span>
        <select name="dia" onchange="this.form.submit()">
          <option value="">Trimestre inteiro</option>
          <?php foreach ($dias as $d): ?><option value="<?= e($d) ?>" <?= $d === $dia ? 'selected' : '' ?>><?= e(ucfirst(ebd_dia_semana($d)) . ', ' . ebd_data_br($d)) ?></option><?php endforeach; ?>
        </select></label>
      <label class="campo"><span>Alunos da classe</span>
        <select name="classe" onchange="this.form.submit()">
          <option value="0">Todas as classes</option>
          <?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $classeSel ? 'selected' : '' ?>><?= e($c['nome_classe'] . ' · ' . ($c['nome_congregacao'] ?? '')) ?></option><?php endforeach; ?>
        </select></label>
    </div>
    <button type="button" class="btn btn-claro btn-mini" onclick="window.print()">🖨️ Imprimir</button>
  </form>

  <section class="kpis">
    <div class="kpi kpi-verde"><span class="kpi-ic"><?= ui_icone('check') ?></span><div><small>Chegaram cedo</small><b><?= $pctT ?>%</b><span class="kpi-sub"><?= $T['cedo'] ?> de <?= $T['pres'] ?> presenças</span><div class="barra"><i style="width:<?= $pctT ?>%"></i></div></div></div>
    <div class="kpi kpi-azul"><span class="kpi-ic"><?= ui_icone('presentes') ?></span><div><small>Pela portaria</small><b><?= $T['portaria'] ?></b><span class="kpi-sub">presenças com hora de chegada</span></div></div>
    <div class="kpi kpi-chama"><span class="kpi-ic"><?= ui_icone('livro') ?></span><div><small>Bíblias</small><b><?= $T['biblia'] ?></b><span class="kpi-sub">trazidas</span></div></div>
    <div class="kpi kpi-roxo"><span class="kpi-ic"><?= ui_icone('nominal') ?></span><div><small>Harpas</small><b><?= $T['harpa'] ?></b><span class="kpi-sub">trazidas</span></div></div>
  </section>

  <section class="cartao">
    <h2 class="cartao-titulo">Classes mais pontuais</h2>
    <?php if (!$porClasse): ?><p class="sub">Nenhuma presença lançada neste período.</p><?php else: ?>
    <div class="tabela-rolagem"><table class="tabela">
      <thead><tr><th>Classe</th><th>Aulas</th><th>Presenças</th><th>Cedo</th><th>% cedo</th><th>Bíblia</th><th>Harpa</th></tr></thead>
      <tbody><?php $pos = 0; foreach ($porClasse as $cid => $r): $pos++; ?>
        <tr><td><span class="pn-pos<?= $pos === 1 ? ' pn-1' : '' ?>"><?= $pos ?></span><strong><?= e($porId[$cid]['nome_classe']) ?></strong> <small><?= e($porId[$cid]['nome_congregacao'] ?? '') ?></small></td>
          <td><?= (int)$r['aulas'] ?></td><td><?= (int)$r['pres'] ?></td><td><?= (int)$r['cedo'] ?></td><td><strong><?= $r['pct'] ?>%</strong></td><td><?= (int)$r['biblia'] ?></td><td><?= (int)$r['harpa'] ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
  </section>

  <section class="cartao">
    <h2 class="cartao-titulo">Por aluno<?= $classeSel ? ' · ' . e($porId[$classeSel]['nome_classe']) : '' ?></h2>
    <?php if (!$porAluno): ?><p class="sub">Nenhuma presença lançada neste período.</p><?php else: ?>
    <div class="tabela-rolagem"><table class="tabela">
      <thead><tr><th>Aluno</th><th>Classe</th><th>Presenças</th><th>Cedo</th><th>% cedo</th><th>Bíblia</th><th>Harpa</th><th><?= $dia ? 'Chegou às' : 'Chegada (mais cedo – mais tarde)' ?></th></tr></thead>
      <tbody><?php foreach ($porAluno as $a): $pc = (int)round($a['cedo'] / max(1, $a['pres']) * 100);
          $h1 = $a['hora_min'] ? substr($a['hora_min'], 0, 5) : ''; $h2 = $a['hora_max'] ? substr($a['hora_max'], 0, 5) : ''; ?>
        <tr><td><strong><?= e($a['nome_aluno']) ?></strong></td><td><?= e($porId[(int)$a['classe_id']]['nome_classe'] ?? '') ?></td>
          <td><?= (int)$a['pres'] ?></td><td><?= (int)$a['cedo'] ?></td><td><span class="pct pct-<?= $pc >= 75 ? 'ok' : ($pc >= 50 ? 'and' : 'pend') ?>"><?= $pc ?>%</span></td>
          <td><?= (int)$a['biblia'] ?></td><td><?= (int)$a['harpa'] ?></td><td><?= e($h1 === '' ? '—' : ($dia || $h1 === $h2 ? $h1 : "$h1 – $h2")) ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
    <p class="dica">A hora de chegada só existe para quem registrou presença pela portaria. Presenças marcadas só pelo professor contam como "cedo" quando ele toca no botão ⏰ Cedo da chamada.</p>
  </section>
</main>
<?php ui_nav('pontualidade'); ui_fim(); ?>
