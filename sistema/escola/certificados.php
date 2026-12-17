<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/**
 * CERTIFICADOS DE MÉRITO (out/2026)
 * Categorias:
 *   trimestral -> Assiduidade 100% / Honra ao mérito 90%+ / Participação 75%+ no trimestre
 *   ouro       -> Aluno OURO: 100% no ano inteiro
 *   familia    -> Família Presente: todos os membros da família com 100% no trimestre (ou no ano)
 * Cada certificado sai em UMA folha A4 deitada.
 */
require_once __DIR__ . '/app/frequencia.php';
ebd_exigir_equipe();
$u = eu();

$modelos = ['classico' => 'Clássico dourado', 'moderno' => 'Moderno azul', 'celebracao' => 'Celebração', 'ouro' => 'Ouro (anual)'];
$criterios = [
    '100' => ['min' => 100, 'titulo' => 'Certificado', 'sub' => 'de Assiduidade', 'faixa' => 'presença 100%'],
    '90'  => ['min' => 90,  'titulo' => 'Honra ao Mérito', 'sub' => 'Frequência Exemplar', 'faixa' => 'frequência acima de 90%'],
    '75'  => ['min' => 75,  'titulo' => 'Certificado', 'sub' => 'de Participação', 'faixa' => 'frequência acima de 75%'],
];

function cfg(string $k, string $padrao = ''): string { return (string)db_val('SELECT valor FROM sistema_config WHERE parametro=?', [$k], $padrao); }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'config') {
    ebd_csrf_validar();
    foreach (['cert_assinatura1' => 'Superintendência da EBD', 'cert_assinatura2' => 'Pastor Presidente', 'cert_cidade' => '@@CIDADE@@'] as $k => $pad) {
        $v = mb_substr(trim((string)($_POST[$k] ?? $pad)), 0, 50) ?: $pad;
        db_q('INSERT INTO sistema_config (parametro, valor) VALUES (?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)', [$k, $v])->close();
    }
    ebd_flash('Assinaturas e cidade salvas.');
    ebd_redirecionar('certificados.php?' . http_build_query(array_intersect_key($_POST, array_flip(['cat', 'tipo', 'ano', 'tri', 'crit', 'modelo', 'classe']))));
}
$ass1 = cfg('cert_assinatura1', 'Superintendência da EBD');
$ass2 = cfg('cert_assinatura2', 'Pastor Presidente');
$cidade = cfg('cert_cidade', '@@CIDADE@@');

/* ------------------------------ Filtros ------------------------------ */
[$anoA, $triA] = ebd_trimestre_atual();
$cat = in_array($_GET['cat'] ?? '', ['trimestral', 'ouro', 'familia'], true) ? $_GET['cat'] : 'trimestral';
$ano = (int)($_GET['ano'] ?? $anoA) ?: $anoA;
$tri = min(4, max(1, (int)($_GET['tri'] ?? $triA)));
$tipo = $cat === 'ouro' ? 'ano' : (($_GET['tipo'] ?? 'trimestre') === 'ano' ? 'ano' : 'trimestre');
$crit = $cat === 'trimestral' && array_key_exists($_GET['crit'] ?? '', $criterios) ? $_GET['crit'] : '100';
$modeloPadrao = $cat === 'ouro' ? 'ouro' : 'classico';
$modelo = array_key_exists($_GET['modelo'] ?? '', $modelos) ? $_GET['modelo'] : $modeloPadrao;
$fClasse = $cat === 'familia' ? 0 : (int)($_GET['classe'] ?? 0);
if ($tipo === 'ano') { $de = "$ano-01-01"; $ate = "$ano-12-31"; $periodoTxt = "durante todo o ano de $ano"; $periodoCurto = "Ano de $ano"; }
else { $de = ebd_trimestre_inicio($ano, $tri); $ate = date('Y-m-t', strtotime("$de +2 months")); $periodoTxt = "no {$tri}º trimestre de $ano"; $periodoCurto = "{$tri}º trimestre de $ano"; }
$minAulas = $tipo === 'ano' ? 4 : 2;

$todasClasses = ebd_classes_visiveis();
$nomeClasse = array_column($todasClasses, 'nome_classe', 'id');
$congClasse = array_column($todasClasses, 'nome_congregacao', 'id');
$classes = $fClasse ? array_values(array_filter($todasClasses, fn($c) => (int)$c['id'] === $fClasse)) : $todasClasses;
$freq = freq_por_aluno(array_map(fn($c) => (int)$c['id'], $classes), $de, $ate);
$nomes = [];
if ($freq) foreach (db_all('SELECT id, nome_aluno, status FROM alunos WHERE id IN (' . implode(',', array_keys($freq)) . ')') as $a) $nomes[(int)$a['id']] = $a;

/* ---- Alunos elegíveis (trimestral / ouro) ---- */
$lista = [];
if ($cat !== 'familia') {
    $min = $criterios[$crit]['min'];
    foreach ($freq as $aid => $f) {
        if (!isset($nomes[$aid]) || $f['pos'] < $minAulas || $f['freq'] < $min) continue;
        $lista[$aid] = ['id' => $aid, 'nome' => $nomes[$aid]['nome_aluno'], 'classe_id' => $f['classe_id'], 'freq' => $f['freq'], 'pres' => $f['pres'], 'aulas' => $f['pos']];
    }
    uasort($lista, fn($a, $b) => strcmp($nomeClasse[$a['classe_id']] ?? '', $nomeClasse[$b['classe_id']] ?? '') ?: strcmp($a['nome'], $b['nome']));
}

/* ---- Famílias 100% ---- */
$familias = [];
if ($cat === 'familia') {
    $escopo = eu_geral() ? '' : ' AND f.congregacao_id=' . (int)$u['congregacao_id'];
    foreach (db_all("SELECT f.id, f.nome_familia, m.aluno_id, a.nome_aluno, a.status
                     FROM ebd_familias f JOIN ebd_familia_membros m ON m.familia_id=f.id JOIN alunos a ON a.id=m.aluno_id
                     WHERE 1=1 $escopo ORDER BY f.nome_familia, a.nome_aluno") as $r) {
        $familias[(int)$r['id']]['id'] = (int)$r['id'];
        $familias[(int)$r['id']]['nome'] = $r['nome_familia'];
        $familias[(int)$r['id']]['membros'][] = $r;
    }
    foreach ($familias as $fid => &$fa) {
        $avaliados = 0; $ok = true; $detalhe = [];
        foreach ($fa['membros'] as $m) {
            $f = $freq[(int)$m['aluno_id']] ?? null;
            if (!$f || $f['pos'] < $minAulas) { $detalhe[] = [$m['nome_aluno'], null]; continue; }   // não estudou no período: não conta
            $avaliados++; $detalhe[] = [$m['nome_aluno'], $f['freq']];
            if ($f['freq'] < 100) $ok = false;
        }
        $fa['detalhe'] = $detalhe; $fa['avaliados'] = $avaliados; $fa['ok'] = $ok && $avaliados >= 2;
    }
    unset($fa);
}

function nome_bonito(string $n): string {
    $min = ['da', 'de', 'do', 'das', 'dos', 'e'];
    $w = explode(' ', mb_strtolower(trim(preg_replace('/\s+/', ' ', $n))));
    foreach ($w as $i => $p) $w[$i] = ($i && in_array($p, $min, true)) ? $p : mb_convert_case($p, MB_CASE_TITLE);
    return implode(' ', $w);
}
function primeiro_nome(string $n): string { return nome_bonito(explode(' ', trim($n))[0] ?? $n); }
$meses = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$qsBase = ['cat' => $cat, 'tipo' => $tipo, 'ano' => $ano, 'tri' => $tri, 'crit' => $crit, 'modelo' => $modelo, 'classe' => $fClasse];

/* ============================ IMPRESSÃO ============================ */
if (!empty($_GET['imprimir'])) {
    $sel = array_filter(array_map('intval', explode(',', (string)($_GET['ids'] ?? ''))));
    $dataTxt = $cidade . ', ' . (int)date('d') . ' de ' . $meses[(int)date('n')] . ' de ' . date('Y');
    $folhas = [];
    if ($cat === 'familia') {
        foreach ($familias as $fa) if ($fa['ok'] && (!$sel || in_array($fa['id'], $sel, true))) {
            $membros = array_values(array_filter($fa['detalhe'], fn($d) => $d[1] !== null));
            $folhas[] = ['titulo' => 'Família Presente', 'sub' => 'Certificado de Honra', 'nome' => 'Família ' . nome_bonito($fa['nome']),
                'linha' => implode(' · ', array_map(fn($d) => primeiro_nome($d[0]), $membros)),
                'texto' => "esteve presente, com todos os seus membros, em todas as aulas da Escola Bíblica Dominical $periodoTxt, dando testemunho de uma família que ama a Palavra de Deus.",
                'versiculo' => '“Eu e a minha casa serviremos ao Senhor.”', 'ref' => 'Josué 24:15', 'selo' => '100%', 'cong' => '', 'familia' => true];
        }
    } else {
        $c = $criterios[$crit];
        $itens = $sel ? array_filter($lista, fn($l) => in_array($l['id'], $sel, true)) : $lista;
        if (!$itens && $sel && $cat === 'trimestral') {   // aluno avulso (link antigo do Quadro de mérito)
            foreach (db_all('SELECT id, nome_aluno AS nome, classe_id FROM alunos WHERE id IN (' . implode(',', $sel) . ')') as $a)
                if (isset($nomeClasse[(int)$a['classe_id']])) $itens[] = ['id' => (int)$a['id'], 'nome' => $a['nome'], 'classe_id' => (int)$a['classe_id'], 'freq' => 100];
        }
        foreach ($itens as $it) {
            $ouro = $cat === 'ouro';
            $folhas[] = ['titulo' => $ouro ? 'Aluno Ouro' : $c['titulo'], 'sub' => $ouro ? "Assiduidade $ano" : $c['sub'],
                'nome' => nome_bonito($it['nome']), 'linha' => 'Classe ' . nome_bonito($nomeClasse[$it['classe_id']] ?? ''),
                'texto' => $ouro ? "alcançou presença 100% durante todo o ano de $ano na Escola Bíblica Dominical, sem nenhuma falta, sendo exemplo de fidelidade, perseverança e amor à Palavra de Deus."
                                 : "alcançou {$c['faixa']} $periodoTxt na Escola Bíblica Dominical, demonstrando dedicação, fidelidade e amor ao estudo da Palavra de Deus.",
                'versiculo' => $ouro ? '“Sê fiel até à morte, e dar-te-ei a coroa da vida.”' : '“Procura apresentar-te a Deus aprovado, como obreiro que não tem de que se envergonhar, que maneja bem a palavra da verdade.”',
                'ref' => $ouro ? 'Apocalipse 2:10' : '2 Timóteo 2:15',
                'selo' => $crit === '100' ? '100%' : $it['freq'] . '%', 'cong' => $congClasse[$it['classe_id']] ?? '', 'familia' => false];
        }
    }
    ?><!doctype html><html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Certificados · <?= e($periodoCurto) ?></title>
<link rel="stylesheet" href="assets/ebd-certificados.css?v=<?= ebd_versao_assets() ?>">
</head><body class="cert-pagina modelo-<?= e($modelo) ?>">
<div class="cert-barra">
  <a href="certificados.php?<?= e(http_build_query($qsBase)) ?>">← Voltar</a>
  <span><?= count($folhas) ?> certificado(s) · A4 deitado · 1 por folha</span>
  <button onclick="window.print()">Imprimir / Salvar PDF</button>
</div>
<?php if (!$folhas): ?><p class="cert-vazio">Nenhum certificado para gerar.</p><?php endif; ?>
<?php foreach ($folhas as $fo): ?>
<section class="cert<?= $fo['familia'] ? ' cert-familia' : '' ?>">
  <div class="cert-fundo" aria-hidden="true"><i class="f1"></i><i class="f2"></i><i class="f3"></i></div>
  <div class="cert-moldura"></div>
  <div class="cert-conteudo">
    <header class="cert-topo">
      <img src="assets/ebd-simbolo.png" alt="">
      <div><b>@@SIGLA@@</b><small><?= e($fo['cong'] ?: '@@IGREJA_NOME_CURTO@@') ?> · Escola Bíblica Dominical</small></div>
    </header>
    <h1 class="cert-titulo"><?= e($fo['titulo']) ?></h1>
    <p class="cert-sub"><?= e($fo['sub']) ?></p>
    <p class="cert-texto1">Certificamos que <?= $fo['familia'] ? 'a' : '' ?></p>
    <p class="cert-nome"><?= e($fo['nome']) ?></p>
    <p class="cert-classe"><?= e($fo['linha']) ?></p>
    <p class="cert-texto2"><?= e($fo['texto']) ?></p>
    <p class="cert-versiculo"><?= e($fo['versiculo']) ?> <span><?= e($fo['ref']) ?></span></p>
    <footer class="cert-rodape">
      <div class="cert-ass"><i></i><span><?= e($ass1) ?></span></div>
      <div class="cert-selo"><span><b><?= e($fo['selo']) ?></b><small><?= $modelo === 'ouro' ? 'OURO' : 'EBD' ?></small></span></div>
      <div class="cert-ass"><i></i><span><?= e($ass2) ?></span></div>
    </footer>
    <p class="cert-data"><?= e($dataTxt) ?></p>
  </div>
</section>
<?php endforeach; ?>
</body></html><?php
    exit;
}

/* ============================ TELA ============================ */
$totalItens = $cat === 'familia' ? count(array_filter($familias, fn($f) => $f['ok'])) : count($lista);
ui_inicio('Certificados', ['body' => 'com-nav']);
ui_topo('Certificados de mérito', $periodoCurto . ' · ' . $totalItens . ($cat === 'familia' ? ' família(s)' : ' aluno(s)'), 'inicio.php');
?>
<main class="conteudo largo">
  <?= ebd_flash_mostrar() ?>

  <nav class="categorias-cert" aria-label="Categoria">
    <?php foreach (['trimestral' => ['🏅', 'Trimestral', 'Assiduidade, honra ao mérito e participação'],
                    'ouro' => ['🥇', 'Aluno Ouro', '100% no ano inteiro'],
                    'familia' => ['👨‍👩‍👧', 'Família Presente', 'Todos da família com 100%']] as $k => [$ic, $t, $d]): ?>
      <a href="certificados.php?<?= e(http_build_query(['cat' => $k, 'ano' => $ano, 'tri' => $tri])) ?>" class="<?= $cat === $k ? 'on' : '' ?>">
        <span class="cc-ic"><?= $ic ?></span><span><b><?= $t ?></b><small><?= $d ?></small></span></a>
    <?php endforeach; ?>
  </nav>

  <form class="filtros cartao" method="get">
    <input type="hidden" name="cat" value="<?= e($cat) ?>"><input type="hidden" name="modelo" value="<?= e($modelo) ?>">
    <div class="filtro-campos">
      <?php if ($cat === 'familia'): ?>
        <label class="campo"><span>Período</span><select name="tipo"><option value="trimestre">Trimestre</option><option value="ano" <?= $tipo === 'ano' ? 'selected' : '' ?>>Ano inteiro</option></select></label>
      <?php elseif ($cat === 'trimestral'): ?>
        <input type="hidden" name="tipo" value="trimestre">
      <?php endif; ?>
      <?php if ($cat !== 'ouro'): ?>
        <label class="campo"><span>Trimestre</span><select name="tri"><?php for ($i = 1; $i <= 4; $i++): ?><option value="<?= $i ?>" <?= $i === $tri ? 'selected' : '' ?>><?= $i ?>º</option><?php endfor; ?></select></label>
      <?php endif; ?>
      <label class="campo"><span>Ano</span><input type="number" name="ano" value="<?= $ano ?>" min="2020" max="2100"></label>
      <?php if ($cat === 'trimestral'): ?>
        <label class="campo"><span>Critério</span><select name="crit">
          <option value="100" <?= $crit === '100' ? 'selected' : '' ?>>Assiduidade 100%</option>
          <option value="90" <?= $crit === '90' ? 'selected' : '' ?>>Honra ao mérito (90%+)</option>
          <option value="75" <?= $crit === '75' ? 'selected' : '' ?>>Participação (75%+)</option></select></label>
      <?php endif; ?>
      <?php if ($cat !== 'familia'): ?>
        <label class="campo"><span>Classe</span><select name="classe"><option value="0">Todas</option>
          <?php foreach ($todasClasses as $cl): ?><option value="<?= (int)$cl['id'] ?>" <?= (int)$cl['id'] === $fClasse ? 'selected' : '' ?>><?= e($cl['nome_classe']) ?></option><?php endforeach; ?></select></label>
      <?php endif; ?>
      <button class="btn btn-primario">Buscar</button>
    </div>
    <?php if ($cat === 'ouro' && $ano === $anoA && ebd_hoje() < "$ano-12-01"): ?>
      <p class="sub" style="margin:10px 0 0">O ano ainda não terminou: a lista mostra quem está com 100% <strong>até agora</strong>. Gere os certificados Ouro no fim de dezembro.</p>
    <?php endif; ?>
  </form>

  <section class="cartao">
    <h2 class="cartao-titulo">Modelo</h2>
    <div class="modelos-cert">
      <?php foreach ($modelos as $k => $r): ?>
        <a class="modelo-cert <?= $k === $modelo ? 'on' : '' ?>" href="certificados.php?<?= e(http_build_query(array_merge($qsBase, ['modelo' => $k]))) ?>">
          <img src="assets/cert-modelo-<?= $k ?>.jpg" alt="Prévia do modelo <?= e($r) ?>" loading="lazy"><span><?= e($r) ?></span></a>
      <?php endforeach; ?>
    </div>
  </section>

  <form class="cartao" method="get" action="certificados.php" target="_blank" id="formGerar">
    <?php foreach ($qsBase as $k => $v): ?><input type="hidden" name="<?= $k ?>" value="<?= e((string)$v) ?>"><?php endforeach; ?>
    <input type="hidden" name="imprimir" value="1"><input type="hidden" name="ids" id="ids">

    <?php if ($cat === 'familia'): ?>
      <div class="cartao-cab"><h2 class="cartao-titulo">Famílias · <?= e($periodoCurto) ?></h2>
        <a class="btn btn-claro btn-mini" href="familias.php">Cadastrar famílias</a></div>
      <?php if (!$familias): ?><p class="sub">Nenhuma família cadastrada ainda. Cadastre em <a href="familias.php">Famílias</a> (o sistema sugere pelos sobrenomes).</p><?php endif; ?>
      <div class="familias-grade">
      <?php foreach ($familias as $fa): ?>
        <label class="familia-card <?= $fa['ok'] ? 'ok' : '' ?>">
          <?php if ($fa['ok']): ?><input type="checkbox" class="sel" value="<?= $fa['id'] ?>" checked><?php endif; ?>
          <strong>Família <?= e(nome_bonito($fa['nome'])) ?></strong>
          <span class="selo <?= $fa['ok'] ? 'selo-ok' : 'selo-sem' ?>"><?= $fa['ok'] ? '100% — recebe certificado' : ($fa['avaliados'] < 2 ? 'menos de 2 membros estudando' : 'ainda não') ?></span>
          <ul><?php foreach ($fa['detalhe'] as [$n, $fq]): ?><li><span><?= e(nome_bonito($n)) ?></span><b class="<?= $fq === null ? 'm-n' : ($fq >= 100 ? 'txt-verde' : 'txt-chama') ?>"><?= $fq === null ? '—' : $fq . '%' ?></b></li><?php endforeach; ?></ul>
        </label>
      <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="cartao-cab"><h2 class="cartao-titulo"><?= count($lista) ?> aluno(s) · <?= $cat === 'ouro' ? '100% no ano' : e($criterios[$crit]['faixa']) ?></h2>
        <?php if ($lista): ?><label class="checks"><input type="checkbox" id="todos" checked> Marcar todos</label><?php endif; ?></div>
      <?php if (!$lista): ?><p class="sub">Nenhum aluno atingiu esse critério no período.</p><?php endif; ?>
      <ul class="lista-pessoas grade-cartoes">
        <?php foreach ($lista as $l): ?>
          <li><label class="lp-link"><input type="checkbox" class="sel" value="<?= $l['id'] ?>" checked>
            <span class="lp-nome"><?= e($l['nome']) ?><small><?= e($nomeClasse[$l['classe_id']] ?? '') ?> · <?= $l['pres'] ?>/<?= $l['aulas'] ?> aulas</small></span>
            <span class="pct pct-ok"><?= $l['freq'] ?>%</span></label></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php if ($totalItens): ?><button class="btn btn-chama btn-bloco" style="margin-top:12px">Gerar certificados (A4 deitado)</button><?php endif; ?>
  </form>

  <form class="cartao" method="post">
    <?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="config">
    <?php foreach ($qsBase as $k => $v): ?><input type="hidden" name="<?= $k ?>" value="<?= e((string)$v) ?>"><?php endforeach; ?>
    <h2 class="cartao-titulo">Assinaturas e cidade</h2>
    <div class="grade2">
      <label class="campo"><span>Assinatura da esquerda</span><input name="cert_assinatura1" maxlength="50" value="<?= e($ass1) ?>"></label>
      <label class="campo"><span>Assinatura da direita</span><input name="cert_assinatura2" maxlength="50" value="<?= e($ass2) ?>"></label>
    </div>
    <label class="campo"><span>Cidade (aparece antes da data)</span><input name="cert_cidade" maxlength="50" value="<?= e($cidade) ?>"></label>
    <button class="btn btn-claro">Salvar</button>
  </form>
</main>
<script>
(function () {
  var f = document.getElementById('formGerar'); if (!f) return;
  var sel = Array.prototype.slice.call(document.querySelectorAll('.sel')), todos = document.getElementById('todos');
  if (todos) todos.addEventListener('change', function () { sel.forEach(function (s) { s.checked = todos.checked; }); });
  f.addEventListener('submit', function (ev) {
    var ids = sel.filter(function (s) { return s.checked; }).map(function (s) { return s.value; });
    if (!ids.length) { ev.preventDefault(); alert('Marque pelo menos um.'); return; }
    document.getElementById('ids').value = ids.join(',');
  });
})();
</script>
<?php ui_nav('certificados'); ui_fim(); ?>
