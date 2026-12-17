<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/**
 * TELÃO (Pacote C · out/2026  ·  Relatório em slides · 10/out/2026)
 * Apresentação para o projetor no encerramento da EBD.
 *
 *   telao.php                 -> telão completo: lição, números, RELATÓRIO GERAL,
 *                                classe destaque, trimestre, aniversariantes, visitantes
 *   telao.php?modo=relatorio  -> só o RELATÓRIO DO DOMINGO em slides: capa, quadro geral
 *                                (matriculados, presentes, ausentes, visitantes, total,
 *                                Bíblias, revistas, ofertas), um slide por classe e o total
 *                                geral comparado com o domingo anterior.
 *   &data=AAAA-MM-DD  &cong=ID   (opcionais)
 *
 * Troca sozinho (cada slide tem seu tempo); setas do teclado, espaço ou toque também trocam.
 * Ao fim de cada volta, atualiza os números.
 */
require_once __DIR__ . '/app/extras.php';
ebd_exigir_equipe();
$classes = ebd_classes_visiveis();
$g = (int)($_GET['cong'] ?? 0);
if ($g) $classes = array_values(array_filter($classes, fn($c) => (int)$c['congregacao_id'] === $g));
$ids = array_map(fn($c) => (int)$c['id'], $classes) ?: [0];
$in = implode(',', $ids);
$modoRel = ($_GET['modo'] ?? '') === 'relatorio';

$data = (string)($_GET['data'] ?? '');
if (!ebd_data_valida($data)) {
    $data = (int)date('w') === 0 ? ebd_hoje()
          : (string)db_val("SELECT MAX(data_aula) FROM resumo_classe WHERE classe_id IN ($in) AND data_aula <= ?", [ebd_hoje()], ebd_ultimo_domingo());
}
[$ano, $tri] = ebd_trimestre_de($data);
$rk = ranking_domingo($data, $classes);
$com = array_values(array_filter($rk, fn($r) => $r['tem']));
$T = ['pres' => 0, 'mat' => 0, 'visit' => 0, 'oferta' => 0.0, 'biblias' => 0, 'revistas' => 0];
foreach ($rk as $r) { foreach (['pres', 'visit', 'biblias', 'revistas'] as $k) $T[$k] += $r[$k]; $T['oferta'] += $r['oferta']; if ($r['tem']) $T['mat'] += $r['mat']; }
$T['aus'] = max(0, $T['mat'] - $T['pres']);
$T['total'] = $T['pres'] + $T['visit'];
$T['pct'] = $T['mat'] ? min(100, (int)round($T['pres'] / $T['mat'] * 100)) : 0;
$destaque = count($com) >= 2 ? $com[0] : null;
$rkTri = array_values(array_filter(ranking_trimestre($classes, $ano, $tri, $data), fn($r) => $r['aulas'] > 0));
$licao = licao_do_dia(0, $data);
$tema = licao_tema($ano, $tri);
$aniv = aniversariantes(date('Y-m-d', strtotime("$data -6 days")), date('Y-m-d', strtotime("$data +6 days")));
$visit = db_all("SELECT nome FROM ebd_visitantes WHERE data_aula=? AND classe_id IN ($in) ORDER BY id", [$data]);
$meses = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$dataExt = (int)date('j', strtotime($data)) . ' de ' . $meses[(int)date('n', strtotime($data))] . ' de ' . date('Y', strtotime($data));
$titulo = fn($s) => mb_convert_case(mb_strtolower($s), MB_CASE_TITLE);
$primeiro2 = function ($n) use ($titulo) { $p = preg_split('/\s+/', trim($n)); return $titulo(implode(' ', array_slice($p, 0, 2))); };
$moeda = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');

/* ---------------- Relatório do domingo (quadro por classe) ---------------- */
$porId = [];
foreach ($rk as $pos => $r) { $r['lugar'] = $r['tem'] ? $pos + 1 : 0; $porId[$r['id']] = $r; }
$profs = [];
foreach (db_all("SELECT classe_id, professor_nome FROM resumo_classe WHERE classe_id IN ($in) AND data_aula=? ORDER BY id", [$data]) as $p)
    if (trim((string)$p['professor_nome']) !== '') $profs[(int)$p['classe_id']] = trim($p['professor_nome']);
$congsNomes = array_unique(array_map(fn($c) => (string)$c['nome_congregacao'], $classes));
$variasCongs = count($congsNomes) > 1;
$linhasRel = [];   // na ordem normal das classes (como o relatório da secretaria)
foreach ($classes as $c) {
    $r = $porId[(int)$c['id']] ?? null;
    if (!$r || (!$r['mat'] && !$r['pres'] && !$r['visit'] && $r['oferta'] <= 0)) continue;   // classe vazia (sem alunos nem movimento) não aparece
    $r['aus'] = $r['tem'] ? max(0, $r['mat'] - $r['pres']) : 0;
    $r['total'] = $r['pres'] + $r['visit'];
    $r['prof'] = $profs[(int)$c['id']] ?? '';
    $r['cong'] = (string)$c['nome_congregacao'];
    $linhasRel[] = $r;
}
$semChamada = count(array_filter($linhasRel, fn($r) => !$r['tem']));
$paginasRel = $linhasRel ? array_chunk($linhasRel, 9) : [];   // mais de 9 classes: o quadro vira 2+ slides

/* Domingo anterior, para comparar */
$dataAnt = (string)db_val("SELECT MAX(data_aula) FROM resumo_classe WHERE classe_id IN ($in) AND data_aula < ?", [$data], '');
$A = null;
if ($dataAnt) {
    $A = ['pres' => 0, 'visit' => 0, 'oferta' => 0.0, 'biblias' => 0, 'revistas' => 0, 'mat' => 0];
    foreach (ranking_domingo($dataAnt, $classes) as $r) {
        foreach (['pres', 'visit', 'biblias', 'revistas'] as $k) $A[$k] += $r[$k];
        $A['oferta'] += $r['oferta']; if ($r['tem']) $A['mat'] += $r['mat'];
    }
    $A['total'] = $A['pres'] + $A['visit'];
    if (!$A['pres'] && !$A['visit'] && !$A['oferta']) $A = null;
}
/** Setinha de comparação com o domingo anterior. */
$compara = function (string $k, bool $dinheiro = false) use ($A, $T, $moeda): string {
    if (!$A) return '';
    $d = $T[$k] - $A[$k];
    if (abs($d) < 0.005) return '<em class="tl-cmp igual">= igual ao domingo anterior</em>';
    $txt = $dinheiro ? $moeda(abs($d)) : (string)abs($d);
    return '<em class="tl-cmp ' . ($d > 0 ? 'sobe">▲ ' : 'desce">▼ ') . e($txt) . ' que no domingo anterior</em>';
};
$classePct = fn(int $p): string => $p >= 75 ? 'ok' : ($p >= 50 ? 'and' : 'pend');

$linkModo = 'telao.php?' . http_build_query(array_filter(['data' => $data, 'cong' => $g ?: null, 'modo' => $modoRel ? null : 'relatorio']));

/* ---------- Pontualidade: quem chegou até o início da EBD ---------- */
$pontNome = function ($n) use ($titulo) {
    $ps = preg_split('/\s+/', trim((string)$n));
    $ps = array_values(array_filter($ps, fn($w) => $w !== '' && !in_array(mb_strtolower($w), ['de','da','do','dos','das','e'], true)));
    return $titulo(implode(' ', array_slice($ps, 0, 2)));
};
$pontCedo = (int)db_val("SELECT COUNT(*) FROM registros_presenca WHERE data_aula=? AND presente=1 AND chegou_cedo=1 AND aluno_id>0 AND classe_id IN ($in)", [$data], 0);
$pontPorClasse = [];
foreach (db_all("SELECT r.classe_id, a.nome_aluno, r.hora_chegada FROM registros_presenca r JOIN alunos a ON a.id=r.aluno_id WHERE r.data_aula=? AND r.presente=1 AND r.chegou_cedo=1 AND r.aluno_id>0 AND r.classe_id IN ($in) ORDER BY r.classe_id, (r.hora_chegada IS NULL), r.hora_chegada, a.nome_aluno", [$data]) as $p)
    $pontPorClasse[(int)$p['classe_id']][] = $p;
$pontSlides = [];
foreach ($classes as $c) {
    $cid = (int)$c['id'];
    if (empty($pontPorClasse[$cid])) continue;
    $todos = $pontPorClasse[$cid];
    $tot = count($todos);
    $pres = (int)db_val("SELECT COUNT(*) FROM registros_presenca WHERE data_aula=? AND presente=1 AND aluno_id>0 AND classe_id=?", [$data, $cid], 0);
    $itens = array_slice($todos, 0, 24);
    $n = count($itens);
    $cols = $n <= 7 ? 1 : ($n <= 16 ? 2 : 3);
    $pontSlides[] = ['nome' => (string)$c['nome_classe'], 'itens' => $itens, 'total' => $tot, 'pres' => $pres, 'cols' => $cols, 'extra' => max(0, $tot - $n)];
}

ui_inicio($modoRel ? 'Relatório no telão' : 'Telão', ['body' => 'telao']);

/* ---------- peças reutilizadas ---------- */
$slideQuadro = function () use ($paginasRel, $T, $moeda, $titulo, $variasCongs, $semChamada, $classePct, $dataExt) {
    $n = count($paginasRel);
    foreach ($paginasRel as $pg => $linhas): ?>
  <section class="tl-slide tl-slide-rel" data-tempo="<?= 14 + 2 * count($linhas) ?>">
    <p class="tl-sobre">Relatório da EBD · <?= e($dataExt) ?><?= $n > 1 ? ' · ' . ($pg + 1) . '/' . $n : '' ?></p>
    <table class="tl-quadro">
      <thead><tr><th class="tl-q-classe">Classe</th><th>Matric.</th><th>Presentes</th><th>Ausentes</th><th>Visit.</th><th>Total</th><th>Bíblias</th><th>Revistas</th><th>Ofertas</th><th>Freq.</th></tr></thead>
      <tbody>
      <?php foreach ($linhas as $r): ?>
        <tr class="<?= $r['tem'] ? '' : 'sem' ?>">
          <td class="tl-q-classe"><b><?= e($titulo($r['nome'])) ?></b><?php if ($variasCongs): ?><small><?= e($titulo($r['cong'])) ?></small><?php endif; ?></td>
          <td><?= $r['mat'] ?></td>
          <?php if ($r['tem']): ?>
            <td class="tl-q-pres"><?= $r['pres'] ?></td><td class="tl-q-aus"><?= $r['aus'] ?></td><td><?= $r['visit'] ?></td>
            <td class="tl-q-total"><?= $r['total'] ?></td><td><?= $r['biblias'] ?></td><td><?= $r['revistas'] ?></td>
            <td class="tl-q-din"><?= e($moeda($r['oferta'])) ?></td>
            <td><span class="tl-pct tl-pct-<?= $classePct($r['pct']) ?>"><?= $r['pct'] ?>%</span></td>
          <?php else: ?>
            <td colspan="8" class="tl-q-sem">sem chamada neste domingo</td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <?php if ($pg === $n - 1): ?>
      <tfoot><tr>
        <td class="tl-q-classe">Total geral</td><td><?= $T['mat'] ?></td><td class="tl-q-pres"><?= $T['pres'] ?></td><td class="tl-q-aus"><?= $T['aus'] ?></td>
        <td><?= $T['visit'] ?></td><td class="tl-q-total"><?= $T['total'] ?></td><td><?= $T['biblias'] ?></td><td><?= $T['revistas'] ?></td>
        <td class="tl-q-din"><?= e($moeda($T['oferta'])) ?></td><td><span class="tl-pct tl-pct-<?= $classePct($T['pct']) ?>"><?= $T['pct'] ?>%</span></td>
      </tr></tfoot>
      <?php endif; ?>
    </table>
    <?php if ($pg === $n - 1 && $semChamada): ?><p class="tl-nota"><?= $semChamada ?> classe(s) sem chamada não entram no total.</p><?php endif; ?>
  </section>
<?php endforeach;
};
?>
<div class="tl-slides" id="slides">
<?php if ($modoRel): ?>

  <!-- R1. Capa do relatório -->
  <section class="tl-slide ativo" data-tempo="10">
    <img class="tl-logo" src="assets/ebd-simbolo.png" alt="">
    <p class="tl-sobre">Escola Bíblica Dominical · @@SIGLA@@</p>
    <h1 class="tl-grande">Relatório do domingo</h1>
    <h2 class="tl-licao tl-ouro"><?= e(ucfirst(ebd_dia_semana($data))) ?>, <?= e($dataExt) ?></h2>
    <?php if ($licao): ?>
      <p class="tl-rotulo"><?= $licao['numero'] ? 'Lição ' . (int)$licao['numero'] . ' · ' : '' ?><?= e($licao['titulo']) ?></p>
    <?php endif; ?>
    <p class="tl-rotulo"><?= $tri ?>º trimestre de <?= $ano ?><?= $tema && $tema['tema'] ? ' · ' . e($tema['tema']) : '' ?></p>
  </section>

  <?php if (!$linhasRel): ?>
  <section class="tl-slide">
    <p class="tl-sobre">Relatório da EBD</p>
    <h1 class="tl-grande">Ainda não há chamada lançada neste domingo.</h1>
    <p class="tl-rotulo">Assim que os professores finalizarem, os números aparecem aqui sozinhos.</p>
  </section>
  <?php endif; ?>

  <!-- R2. Quadro geral -->
  <?php $slideQuadro(); ?>

  <!-- R3. Um slide por classe -->
  <?php foreach ($linhasRel as $r): if (!$r['tem']) continue; ?>
  <section class="tl-slide tl-slide-classe" data-tempo="12">
    <p class="tl-sobre">Relatório da classe<?= $r['lugar'] && count($com) >= 2 ? ' · ' . $r['lugar'] . 'º lugar no domingo' : '' ?></p>
    <h1 class="tl-grande<?= $r['lugar'] === 1 && count($com) >= 2 ? ' tl-ouro' : '' ?>"><?= $r['lugar'] === 1 && count($com) >= 2 ? '🏆 ' : '' ?><?= e($titulo($r['nome'])) ?></h1>
    <?php if ($r['prof'] || $variasCongs): ?><p class="tl-rotulo tl-prof"><?= $r['prof'] ? 'Professor(a): ' . e($titulo($r['prof'])) : '' ?><?= $r['prof'] && $variasCongs ? ' · ' : '' ?><?= $variasCongs ? e($titulo($r['cong'])) : '' ?></p><?php endif; ?>
    <div class="tl-classe">
      <div class="tl-anel" style="--p:<?= $r['pct'] ?>"><b data-conta="<?= $r['pct'] ?>"><?= $r['pct'] ?></b><span>% de presença</span></div>
      <div class="tl-cartoes">
        <div><b data-conta="<?= $r['mat'] ?>"><?= $r['mat'] ?></b><span>matriculados</span></div>
        <div class="tl-c-pres"><b data-conta="<?= $r['pres'] ?>"><?= $r['pres'] ?></b><span>presentes</span></div>
        <div class="tl-c-aus"><b data-conta="<?= $r['aus'] ?>"><?= $r['aus'] ?></b><span>ausentes</span></div>
        <div><b data-conta="<?= $r['visit'] ?>"><?= $r['visit'] ?></b><span>visitantes</span></div>
        <div class="tl-c-total"><b data-conta="<?= $r['total'] ?>"><?= $r['total'] ?></b><span>total na sala</span></div>
        <div><b data-conta="<?= $r['biblias'] ?>"><?= $r['biblias'] ?></b><span>com Bíblia</span></div>
        <div><b data-conta="<?= $r['revistas'] ?>"><?= $r['revistas'] ?></b><span>com revista</span></div>
        <div class="tl-c-din"><b><?= e($moeda($r['oferta'])) ?></b><span>oferta</span></div>
      </div>
    </div>
  </section>
  <?php endforeach; ?>

  <?php if ($linhasRel): ?>
  <!-- R4. Total geral -->
  <section class="tl-slide" data-tempo="16">
    <p class="tl-sobre">Total geral da Escola Bíblica · <?= e($dataExt) ?></p>
    <div class="tl-classe">
      <div class="tl-anel" style="--p:<?= $T['pct'] ?>"><b data-conta="<?= $T['pct'] ?>"><?= $T['pct'] ?></b><span>% de presença</span></div>
      <div class="tl-cartoes">
        <div><b data-conta="<?= $T['mat'] ?>"><?= $T['mat'] ?></b><span>matriculados</span></div>
        <div class="tl-c-pres"><b data-conta="<?= $T['pres'] ?>"><?= $T['pres'] ?></b><span>presentes</span><?= $compara('pres') ?></div>
        <div class="tl-c-aus"><b data-conta="<?= $T['aus'] ?>"><?= $T['aus'] ?></b><span>ausentes</span></div>
        <div><b data-conta="<?= $T['visit'] ?>"><?= $T['visit'] ?></b><span>visitantes</span><?= $compara('visit') ?></div>
        <div class="tl-c-total"><b data-conta="<?= $T['total'] ?>"><?= $T['total'] ?></b><span>total geral</span><?= $compara('total') ?></div>
        <div><b data-conta="<?= $T['biblias'] ?>"><?= $T['biblias'] ?></b><span>com Bíblia</span><?= $compara('biblias') ?></div>
        <div><b data-conta="<?= $T['revistas'] ?>"><?= $T['revistas'] ?></b><span>com revista</span><?= $compara('revistas') ?></div>
        <div class="tl-c-din"><b><?= e($moeda($T['oferta'])) ?></b><span>ofertas</span><?= $compara('oferta', true) ?></div>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($destaque): ?>
  <!-- R5. Classe destaque -->
  <section class="tl-slide" data-tempo="12">
    <p class="tl-sobre">Classe destaque do domingo</p>
    <div class="tl-trofeu">🏆</div>
    <h1 class="tl-grande tl-ouro"><?= e($titulo($destaque['nome'])) ?></h1>
    <p class="tl-rotulo"><?= $destaque['pct'] ?>% de presença · <?= $destaque['pres'] ?> de <?= $destaque['mat'] ?> alunos<?= $destaque['biblias'] ? ' · ' . $destaque['biblias'] . ' com Bíblia' : '' ?></p>
    <blockquote class="tl-verso">“Examinais as Escrituras, porque vós cuidais ter nelas a vida eterna, e são elas que de mim testificam.”<cite>João 5:39</cite></blockquote>
  </section>
  <?php endif; ?>


  <?php if ($pontSlides): ?>
  <!-- R6. Quem chegou no horário - um slide por classe -->
  <?php foreach ($pontSlides as $cl): ?>
  <section class="tl-slide tl-slide-pont" data-tempo="<?= 9 + (int)ceil(count($cl['itens']) * 1.1) ?>">
    <style>
    .tl-slide-pont .tl-pont-lista{list-style:none;margin:2.6vh 0 0;padding:0;display:grid;gap:1.1vh 2.4vw;justify-content:center;align-self:stretch}
    .tl-slide-pont .tl-pont-lista li{display:flex;align-items:center;gap:1.2vw;padding:1.05vh 1.5vw;font-size:3.1vh;background:rgba(255,255,255,.055);border:1px solid rgba(255,255,255,.09);border-radius:1.1vh}
    .tl-slide-pont .tl-pont-pos{font-size:.68em;opacity:.5;font-variant-numeric:tabular-nums;min-width:2.4em;text-align:right}
    .tl-slide-pont .tl-pont-lista b{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .tl-slide-pont .tl-pont-lista em{opacity:.72;font-style:normal;font-variant-numeric:tabular-nums;font-size:.82em}
    .tl-slide-pont .tl-pont-mais{opacity:.6;font-size:2.2vh;margin:1.4vh 0 0}
    </style>
    <p class="tl-sobre">Quem chegou no horário · <?= e($dataExt) ?></p>
    <h1 class="tl-grande tl-ouro"><?= e($titulo($cl['nome'])) ?></h1>
    <p class="tl-rotulo"><?= (int)$cl['total'] ?> de <?= (int)$cl['pres'] ?> presentes chegaram até o início da EBD</p>
    <ul class="tl-pont-lista" style="grid-template-columns:repeat(<?= (int)$cl['cols'] ?>,minmax(0,<?= $cl['cols'] == 1 ? '44vw' : ($cl['cols'] == 2 ? '33vw' : '26vw') ?>))">
      <?php foreach ($cl['itens'] as $k => $p): ?>
      <li><span class="tl-pont-pos"><?= $k + 1 ?>º</span><b><?= e($pontNome($p['nome_aluno'])) ?></b><em><?= $p['hora_chegada'] ? e(substr((string)$p['hora_chegada'], 0, 5)) : '' ?></em></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($cl['extra']): ?><p class="tl-pont-mais">+<?= (int)$cl['extra'] ?> também no horário</p><?php endif; ?>
  </section>
  <?php endforeach; ?>
  <?php endif; ?>
<?php else: ?>

  <!-- 1. Abertura / lição -->
  <section class="tl-slide ativo">
    <img class="tl-logo" src="assets/ebd-simbolo.png" alt="">
    <p class="tl-sobre">Escola Bíblica Dominical · @@SIGLA@@</p>
    <h1 class="tl-grande"><?= e(ucfirst(ebd_dia_semana($data))) ?>, <?= e($dataExt) ?></h1>
    <?php if ($licao): ?>
      <p class="tl-rotulo"><?= $licao['numero'] ? 'Lição ' . (int)$licao['numero'] : 'Lição de hoje' ?><?= $tema && $tema['tema'] ? ' · ' . e($tema['tema']) : '' ?></p>
      <h2 class="tl-licao"><?= e($licao['titulo']) ?></h2>
      <?php if ($licao['texto_aureo']): ?><blockquote class="tl-verso">“<?= e(trim($licao['texto_aureo'], '"“” ')) ?>”</blockquote><?php endif; ?>
    <?php else: ?>
      <blockquote class="tl-verso">“Examinais as Escrituras, porque vós cuidais ter nelas a vida eterna, e são elas que de mim testificam.”<cite>João 5:39</cite></blockquote>
    <?php endif; ?>
  </section>

  <!-- 2. Números -->
  <section class="tl-slide">
    <p class="tl-sobre">Nosso domingo em números</p>
    <div class="tl-numeros">
      <div><b data-conta="<?= $T['pres'] ?>"><?= $T['pres'] ?></b><span>presentes<?= $T['mat'] ? '<small>de ' . $T['mat'] . ' matriculados</small>' : '' ?></span></div>
      <div><b data-conta="<?= $T['visit'] ?>"><?= $T['visit'] ?></b><span>visitantes</span></div>
      <div><b data-conta="<?= $T['biblias'] ?>"><?= $T['biblias'] ?></b><span>com Bíblia</span></div>
      <div><b data-conta="<?= $T['revistas'] ?>"><?= $T['revistas'] ?></b><span>com revista</span></div>
      <div class="tl-oferta"><b>R$ <?= e(number_format($T['oferta'], 2, ',', '.')) ?></b><span>ofertas</span></div>
    </div>
  </section>

  <!-- 2b. Relatório geral (quadro por classe) -->
  <?php $slideQuadro(); ?>

  <!-- 3. Classe destaque do domingo -->
  <section class="tl-slide">
    <p class="tl-sobre">Classe destaque do domingo</p>
    <?php if ($destaque): ?>
      <div class="tl-trofeu">🏆</div>
      <h1 class="tl-grande tl-ouro"><?= e($titulo($destaque['nome'])) ?></h1>
      <p class="tl-rotulo"><?= $destaque['pct'] ?>% de presença · <?= $destaque['pres'] ?> de <?= $destaque['mat'] ?> alunos<?= $destaque['biblias'] ? ' · ' . $destaque['biblias'] . ' com Bíblia' : '' ?></p>
    <?php endif; ?>
    <ul class="tl-ranking">
      <?php foreach ($rk as $i => $r): ?>
        <li class="<?= $r['tem'] ? '' : 'sem' ?>"><span class="tl-pos"><?= $r['tem'] ? ($i + 1) . 'º' : '—' ?></span><span class="tl-nome"><?= e($titulo($r['nome'])) ?></span>
          <span class="tl-barra"><i style="width:<?= $r['pct'] ?>%"></i></span><b><?= $r['tem'] ? $r['pct'] . '%' : 'sem chamada' ?></b></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <?php if ($rkTri): ?>
  <!-- 4. Destaque do trimestre -->
  <section class="tl-slide">
    <p class="tl-sobre">Frequência no <?= $tri ?>º trimestre de <?= $ano ?></p>
    <h1 class="tl-grande"><span class="tl-ouro"><?= e($titulo($rkTri[0]['nome'])) ?></span> lidera com <?= $rkTri[0]['pct'] ?>%</h1>
    <ul class="tl-ranking">
      <?php foreach ($rkTri as $i => $r): ?>
        <li><span class="tl-pos"><?= $i + 1 ?>º</span><span class="tl-nome"><?= e($titulo($r['nome'])) ?></span>
          <span class="tl-barra"><i style="width:<?= $r['pct'] ?>%"></i></span><b><?= $r['pct'] ?>%</b></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <?php if ($aniv): ?>
  <!-- 5. Aniversariantes -->
  <section class="tl-slide">
    <p class="tl-sobre">Aniversariantes da semana</p>
    <div class="tl-trofeu">🎂</div>
    <ul class="tl-nomes">
      <?php foreach (array_slice($aniv, 0, 12) as $a): ?><li><b><?= e($primeiro2($a['nome'])) ?></b><span><?= e(date('d/m', strtotime($a['dia']))) ?></span></li><?php endforeach; ?>
    </ul>
    <p class="tl-rotulo">“O Senhor te abençoe e te guarde.” Números 6:24</p>
  </section>
  <?php endif; ?>

  <?php if ($visit || $T['visit']): ?>
  <!-- 6. Visitantes -->
  <section class="tl-slide">
    <p class="tl-sobre">Sejam bem-vindos!</p>
    <h1 class="tl-grande">Hoje recebemos <span class="tl-ouro"><?= max($T['visit'], count($visit)) ?></span> visitante<?= max($T['visit'], count($visit)) > 1 ? 's' : '' ?></h1>
    <?php if ($visit): ?><ul class="tl-nomes"><?php foreach (array_slice($visit, 0, 12) as $v): ?><li><b><?= e($primeiro2($v['nome'])) ?></b></li><?php endforeach; ?></ul><?php endif; ?>
    <p class="tl-rotulo">Volte no próximo domingo! Deus abençoe você.</p>
  </section>
  <?php endif; ?>

<?php endif; ?>
</div>

<div class="tl-controles">
  <a href="inicio.php" title="Sair do telão">✕</a>
  <a href="<?= e($linkModo) ?>" class="tl-modo" title="<?= $modoRel ? 'Voltar ao telão completo' : 'Mostrar só o relatório do domingo' ?>"><?= $modoRel ? 'Telão completo' : 'Só o relatório' ?></a>
  <label class="tl-data" title="Escolher outro domingo"><input type="date" id="tlData" value="<?= e($data) ?>" max="<?= e(ebd_hoje()) ?>"></label>
  <button type="button" id="tlAnt" title="Anterior">‹</button>
  <span id="tlPontos"></span>
  <button type="button" id="tlProx" title="Próximo">›</button>
  <button type="button" id="tlPausa" title="Pausar">❚❚</button>
  <button type="button" id="tlTela" title="Tela cheia (F)">⛶</button>
</div>
<script>
(function () {
  var s = [].slice.call(document.querySelectorAll('.tl-slide')), i = 0, pausa = false, t, inicio = Date.now();
  var pontos = document.getElementById('tlPontos'), chave = 'tl_slide_<?= $modoRel ? 'rel' : 'tel' ?>';
  try { var h = parseInt(sessionStorage.getItem(chave) || '0', 10); if (h > 0 && h < s.length) i = h; } catch (e) {}
  s.forEach(function (_, k) { var p = document.createElement('i'); p.onclick = function () { ir(k); }; pontos.appendChild(p); });
  // números "contando" quando o slide aparece
  function contar(sl) {
    [].forEach.call(sl.querySelectorAll('[data-conta]'), function (b) {
      var alvo = parseInt(b.getAttribute('data-conta'), 10) || 0, t0 = null;
      if (alvo < 2) { b.textContent = alvo; return; }
      function passo(ts) { if (!t0) t0 = ts; var x = Math.min(1, (ts - t0) / 1100); b.textContent = Math.round(alvo * (1 - Math.pow(1 - x, 3))); if (x < 1) requestAnimationFrame(passo); }
      requestAnimationFrame(passo);
    });
  }
  function ir(k) {
    s[i].classList.remove('ativo'); pontos.children[i].className = '';
    i = (k + s.length) % s.length;
    s[i].classList.add('ativo'); pontos.children[i].className = 'on';
    contar(s[i]);
    try { sessionStorage.setItem(chave, i); } catch (e) {}
    clearTimeout(t); if (!pausa) t = setTimeout(avancar, (parseInt(s[i].getAttribute('data-tempo'), 10) || 12) * 1000);
  }
  function avancar() {
    // ao terminar a volta, recarrega para trazer os números novos (chamadas que acabaram de finalizar)
    if (i === s.length - 1 && Date.now() - inicio > 55000 && navigator.onLine) {
      try { sessionStorage.setItem(chave, 0); } catch (e) {}
      location.reload(); return;
    }
    ir(i + 1);
  }
  document.getElementById('tlProx').onclick = function () { ir(i + 1); };
  document.getElementById('tlAnt').onclick = function () { ir(i - 1); };
  document.getElementById('tlPausa').onclick = function () { pausa = !pausa; this.textContent = pausa ? '▶' : '❚❚'; ir(i); };
  document.getElementById('tlTela').onclick = function () { if (document.fullscreenElement) document.exitFullscreen(); else document.documentElement.requestFullscreen().catch(function () {}); };
  document.getElementById('tlData').onchange = function () {
    if (!this.value) return;
    var u = new URL(location.href); u.searchParams.set('data', this.value);
    try { sessionStorage.setItem(chave, 0); } catch (e) {}
    location.href = u.toString();
  };
  document.addEventListener('keydown', function (e) {
    if (e.target && e.target.tagName === 'INPUT') return;
    if (e.key === 'ArrowRight' || e.key === ' ' || e.key === 'PageDown') { e.preventDefault(); ir(i + 1); }
    if (e.key === 'ArrowLeft' || e.key === 'PageUp') ir(i - 1);
    if (e.key === 'f' || e.key === 'F') document.getElementById('tlTela').click();
    if (e.key === 'p' || e.key === 'P') document.getElementById('tlPausa').click();
  });
  s.forEach(function (x) { x.classList.remove('ativo'); });
  ir(i);
})();
</script>
<?php ui_fim(); ?>
