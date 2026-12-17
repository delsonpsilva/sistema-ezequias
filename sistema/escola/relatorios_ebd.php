<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/**
 * RELATÓRIOS DA EBD (out/2026) - um módulo só, números conferidos.
 *   Período: domingo | mês | trimestre | ano | intervalo
 *   Abas:    resumo (por classe) | alunos (frequência + folha de chamada) | domingos
 *   Saídas:  tela, impressão/PDF (botão Imprimir) e Excel (CSV)
 */
require_once __DIR__ . '/app/frequencia.php';
ebd_exigir_equipe();
$u = eu();

/* ------------------------------ Filtros ------------------------------ */
$classesTodas = ebd_classes_visiveis();
$congs = [];
foreach ($classesTodas as $c) $congs[(int)$c['congregacao_id']] = $c['nome_congregacao'];
$fCong   = (int)($_GET['cong'] ?? 0);
$fClasse = (int)($_GET['classe'] ?? 0);
$classes = array_values(array_filter($classesTodas, fn($c) =>
    (!$fCong || (int)$c['congregacao_id'] === $fCong) && (!$fClasse || (int)$c['id'] === $fClasse)));
$classeIds = array_map(fn($c) => (int)$c['id'], $classes);
$nomeClasse = array_column($classesTodas, 'nome_classe', 'id');

[$anoA, $triA] = ebd_trimestre_atual();
$tipo = in_array($_GET['tipo'] ?? '', ['domingo', 'mes', 'trimestre', 'ano', 'intervalo'], true) ? $_GET['tipo'] : 'trimestre';
$aba  = in_array($_GET['aba'] ?? '', ['resumo', 'alunos', 'domingos'], true) ? $_GET['aba'] : 'resumo';
$meses = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

switch ($tipo) {
    case 'domingo':
        $d = ebd_data_valida($_GET['data'] ?? '') ? $_GET['data'] : ebd_ultimo_domingo();
        $de = $ate = $d; $titulo = 'Domingo, ' . ebd_data_br($d); break;
    case 'mes':
        $mes = preg_match('/^\d{4}-\d{2}$/', $_GET['mes'] ?? '') ? $_GET['mes'] : date('Y-m');
        $de = $mes . '-01'; $ate = date('Y-m-t', strtotime($de));
        $titulo = ucfirst($meses[(int)substr($mes, 5)]) . ' de ' . substr($mes, 0, 4); break;
    case 'ano':
        $ano = (int)($_GET['ano'] ?? $anoA) ?: $anoA; $de = "$ano-01-01"; $ate = "$ano-12-31"; $titulo = "Ano de $ano"; break;
    case 'intervalo':
        $de  = ebd_data_valida($_GET['de'] ?? '') ? $_GET['de'] : date('Y-m-01');
        $ate = ebd_data_valida($_GET['ate'] ?? '') ? $_GET['ate'] : ebd_hoje();
        if ($ate < $de) [$de, $ate] = [$ate, $de];
        $titulo = ebd_data_br($de) . ' a ' . ebd_data_br($ate); break;
    default:
        $ano = (int)($_GET['ano'] ?? $anoA) ?: $anoA; $tri = min(4, max(1, (int)($_GET['tri'] ?? $triA)));
        $de = ebd_trimestre_inicio($ano, $tri); $ate = date('Y-m-t', strtotime("$de +2 months"));
        $titulo = ebd_trimestre_rotulo($ano, $tri);
}
$ateEfetivo = min($ate, ebd_hoje());

/* ------------------------------ Dados ------------------------------ */
$aulas = freq_aulas($classeIds, $de, $ate);
$mats  = freq_matriculas($classeIds, $de, $ate);
$regs  = freq_registros($classeIds, $de, $ate);
$resumos = [];
if ($classeIds) {
    $in = implode(',', $classeIds);
    foreach (db_all("SELECT classe_id, data_aula, professor_nome, visitantes, oferta_total FROM resumo_classe
                     WHERE classe_id IN ($in) AND data_aula BETWEEN ? AND ? ORDER BY id", [$de, $ate]) as $r)
        $resumos[(int)$r['classe_id']][$r['data_aula']] = $r;
}
$todasDatas = [];
foreach ($aulas as $cid => $ds) foreach ($ds as $d => $_) $todasDatas[$d] = true;
ksort($todasDatas); $todasDatas = array_keys($todasDatas);

// nomes dos alunos envolvidos
$alunoIds = [];
foreach ($mats as $porClasse) foreach ($porClasse as $al) foreach ($al as $aid => $_) $alunoIds[$aid] = true;
foreach ($regs as $porAluno) foreach ($porAluno as $aid => $_) $alunoIds[$aid] = true;
$alunos = [];
if ($alunoIds) foreach (db_all('SELECT id, nome_aluno, status FROM alunos WHERE id IN (' . implode(',', array_keys($alunoIds)) . ')') as $a) $alunos[(int)$a['id']] = $a;

/* ---- Por classe ---- */
$porClasse = []; $geral = ['aulas' => 0, 'possiveis' => 0, 'pres' => 0, 'biblia' => 0, 'revista' => 0, 'visit' => 0, 'oferta' => 0.0];
$porAluno = [];   // [classe][aluno] => stats
foreach ($classes as $c) {
    $cid = (int)$c['id'];
    $ds = array_keys($aulas[$cid] ?? []);
    $l = ['nome' => $c['nome_classe'], 'cong' => $c['nome_congregacao'], 'aulas' => count($ds), 'possiveis' => 0, 'pres' => 0,
          'biblia' => 0, 'revista' => 0, 'visit' => 0, 'oferta' => 0.0, 'mat' => 0];
    $ultTri = null;
    foreach ($ds as $d) {
        $k = freq_chave_tri($d); $ultTri = $k;
        $matDia = $mats[$k][$cid] ?? [];
        $l['possiveis'] += count($matDia);
        foreach ($matDia as $aid => $_) {
            $porAluno[$cid][$aid]['possiveis'] = ($porAluno[$cid][$aid]['possiveis'] ?? 0) + 1;
        }
        $l['visit']  += (int)($resumos[$cid][$d]['visitantes'] ?? 0);
        $l['oferta'] += (float)($resumos[$cid][$d]['oferta_total'] ?? 0);
    }
    foreach ($regs[$cid] ?? [] as $aid => $porData) {
        foreach ($porData as $d => $r) {
            if (!isset($aulas[$cid][$d]) || !(int)$r['presente']) continue;
            $l['pres']++; $l['biblia'] += (int)$r['tem_biblia']; $l['revista'] += (int)$r['tem_revista'];
            $pa = &$porAluno[$cid][$aid];
            $pa['pres'] = ($pa['pres'] ?? 0) + 1;
            $pa['biblia'] = ($pa['biblia'] ?? 0) + (int)$r['tem_biblia'];
            $pa['revista'] = ($pa['revista'] ?? 0) + (int)$r['tem_revista'];
            $pa['cedo'] = ($pa['cedo'] ?? 0) + (int)$r['chegou_cedo'];
            if (($pa['ultima'] ?? '') < $d) $pa['ultima'] = $d;
            unset($pa);
        }
    }
    $l['mat'] = count($mats[$ultTri ?? freq_chave_tri($ateEfetivo)][$cid] ?? []);
    $l['media'] = $l['aulas'] ? round($l['pres'] / $l['aulas'], 1) : 0;
    $l['freq'] = $l['possiveis'] ? min(100, round($l['pres'] / $l['possiveis'] * 100)) : 0;
    $porClasse[$cid] = $l;
    foreach (['aulas', 'possiveis', 'pres', 'biblia', 'revista', 'visit', 'oferta'] as $k) $geral[$k] += $l[$k];
}
$geral['freq'] = $geral['possiveis'] ? min(100, round($geral['pres'] / $geral['possiveis'] * 100)) : 0;
$geral['domingos'] = count($todasDatas);
$geral['media'] = $geral['domingos'] ? round($geral['pres'] / $geral['domingos'], 1) : 0;

/* ---- Série por domingo ---- */
$serie = [];
foreach ($todasDatas as $d) {
    $p = 0; $v = 0; $o = 0.0;
    foreach ($classes as $c) {
        $cid = (int)$c['id'];
        if (!isset($aulas[$cid][$d])) continue;
        foreach ($regs[$cid] ?? [] as $porData) if (!empty($porData[$d]['presente'])) $p++;
        $v += (int)($resumos[$cid][$d]['visitantes'] ?? 0); $o += (float)($resumos[$cid][$d]['oferta_total'] ?? 0);
    }
    $serie[$d] = ['pres' => $p, 'visit' => $v, 'oferta' => $o];
}

/* ---- Linhas por aluno ---- */
$linhasAlunos = [];
foreach ($porAluno as $cid => $lista) foreach ($lista as $aid => $s) {
    if (!isset($alunos[$aid])) continue;
    $pos = $s['possiveis'] ?? 0; $pr = $s['pres'] ?? 0;
    $linhasAlunos[] = ['classe_id' => $cid, 'classe' => $nomeClasse[$cid] ?? '', 'aluno_id' => $aid, 'nome' => $alunos[$aid]['nome_aluno'],
        'possiveis' => $pos, 'pres' => $pr, 'freq' => $pos ? min(100, round($pr / $pos * 100)) : ($pr ? 100 : 0),
        'biblia' => $s['biblia'] ?? 0, 'revista' => $s['revista'] ?? 0, 'cedo' => $s['cedo'] ?? 0, 'ultima' => $s['ultima'] ?? null];
}
usort($linhasAlunos, fn($a, $b) => strcmp($a['classe'], $b['classe']) ?: strcmp($a['nome'], $b['nome']));

/* ---- Destaques ---- */
$elegiveis = array_filter($linhasAlunos, fn($l) => $l['possiveis'] >= 2);
$assiduos = array_values(array_filter($elegiveis, fn($l) => $l['freq'] >= 100));
$topBiblia = $elegiveis; usort($topBiblia, fn($a, $b) => $b['biblia'] <=> $a['biblia']); $topBiblia = array_slice(array_filter($topBiblia, fn($l) => $l['biblia'] > 0), 0, 5);
$baixa = array_values(array_filter($elegiveis, fn($l) => $l['freq'] < 50)); usort($baixa, fn($a, $b) => $a['freq'] <=> $b['freq']);

function moeda($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }
function pct_classe(int $p): string { return $p >= 75 ? 'ok' : ($p >= 50 ? 'and' : 'pend'); }

/* ------------------------------ Excel (CSV) ------------------------------ */
if (isset($_GET['csv'])) {
    $nomeArq = 'ebd_' . $aba . '_' . $de . '_' . $ate . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nomeArq . '"');
    $f = fopen('php://output', 'w'); fwrite($f, "\xEF\xBB\xBF");
    $num = fn($v) => str_replace('.', ',', (string)$v);
    if ($aba === 'alunos') {
        fputcsv($f, ['Classe', 'Aluno', 'Aulas', 'Presenças', 'Frequência %', 'Bíblias', 'Revistas', 'Chegou cedo', 'Última presença'], ';');
        foreach ($linhasAlunos as $l) fputcsv($f, [$l['classe'], $l['nome'], $l['possiveis'], $l['pres'], $l['freq'], $l['biblia'], $l['revista'], $l['cedo'], $l['ultima'] ? ebd_data_br($l['ultima']) : ''], ';');
    } elseif ($aba === 'domingos') {
        fputcsv($f, array_merge(['Data'], array_map(fn($c) => $c['nome_classe'], $classes), ['Total presentes', 'Visitantes', 'Ofertas']), ';');
        foreach ($serie as $d => $s) {
            $linha = [ebd_data_br($d)];
            foreach ($classes as $c) { $cid = (int)$c['id']; $n = 0; foreach ($regs[$cid] ?? [] as $pd) if (!empty($pd[$d]['presente'])) $n++; $linha[] = isset($aulas[$cid][$d]) ? $n : ''; }
            fputcsv($f, array_merge($linha, [$s['pres'], $s['visit'], $num(number_format($s['oferta'], 2, '.', ''))]), ';');
        }
    } else {
        fputcsv($f, ['Classe', 'Congregação', 'Aulas', 'Matriculados', 'Presenças', 'Média por aula', 'Frequência %', 'Bíblias', 'Revistas', 'Visitantes', 'Ofertas'], ';');
        foreach ($porClasse as $l) fputcsv($f, [$l['nome'], $l['cong'], $l['aulas'], $l['mat'], $l['pres'], $num($l['media']), $l['freq'], $l['biblia'], $l['revista'], $l['visit'], $num(number_format($l['oferta'], 2, '.', ''))], ';');
    }
    fclose($f); exit;
}

/* ------------------------------ Tela ------------------------------ */
$qs = fn(array $x = []) => 'relatorios_ebd.php?' . http_build_query(array_merge($_GET, $x));
[$anoSel, $triSel] = [(int)($_GET['ano'] ?? $anoA), (int)($_GET['tri'] ?? $triA)];
ui_inicio('Relatórios', ['body' => 'com-nav pg-relatorio']);
// Relatório do domingo no telão: o domingo escolhido, ou o último domingo com aula no período
$domTelao = $tipo === 'domingo' ? $de : ($todasDatas ? end($todasDatas) : ebd_ultimo_domingo());
$linkTelao = 'telao.php?' . http_build_query(array_filter(['modo' => 'relatorio', 'data' => $domTelao, 'cong' => $fCong ?: null]));
ui_topo('Relatórios', $titulo, 'inicio.php',
    '<a class="topo-acao sem-imprimir" href="' . e($linkTelao) . '" target="_blank" title="Relatório do domingo ' . e(ebd_data_br($domTelao)) . ' em slides">Telão</a>'
  . '<a class="topo-acao sem-imprimir" href="#" onclick="window.print();return false">Imprimir / PDF</a>');
?>
<main class="conteudo largo">
  <!-- Cabeçalho que só aparece na impressão -->
  <header class="cab-impressao">
    <img src="assets/ebd-simbolo.png" alt="">
    <div><strong>Escola Bíblica Dominical · @@SIGLA@@</strong>
      <span>Relatório <?= e(['resumo' => 'por classe', 'alunos' => 'de frequência dos alunos', 'domingos' => 'por domingo'][$aba]) ?> · <?= e($titulo) ?></span>
      <small><?= $fClasse ? 'Classe: ' . e($nomeClasse[$fClasse] ?? '') : ($fCong ? e($congs[$fCong] ?? '') : 'Todas as classes') ?> · emitido em <?= date('d/m/Y H:i') ?></small></div>
  </header>

  <form class="filtros cartao sem-imprimir" method="get">
    <input type="hidden" name="aba" value="<?= e($aba) ?>">
    <div class="filtro-tipos" role="group">
      <?php foreach (['domingo' => 'Domingo', 'mes' => 'Mês', 'trimestre' => 'Trimestre', 'ano' => 'Ano', 'intervalo' => 'Período'] as $k => $r): ?>
        <button name="tipo" value="<?= $k ?>" class="chip<?= $tipo === $k ? ' on' : '' ?>"><?= $r ?></button>
      <?php endforeach; ?>
    </div>
    <div class="filtro-campos">
      <?php if ($tipo === 'domingo'): ?>
        <label class="campo"><span>Data</span><input type="date" name="data" value="<?= e($de) ?>" max="<?= ebd_hoje() ?>"></label>
      <?php elseif ($tipo === 'mes'): ?>
        <label class="campo"><span>Mês</span><input type="month" name="mes" value="<?= e(substr($de, 0, 7)) ?>"></label>
      <?php elseif ($tipo === 'trimestre'): ?>
        <label class="campo"><span>Trimestre</span><select name="tri"><?php for ($i = 1; $i <= 4; $i++): ?><option value="<?= $i ?>" <?= $i === $triSel ? 'selected' : '' ?>><?= $i ?>º trimestre</option><?php endfor; ?></select></label>
        <label class="campo"><span>Ano</span><input type="number" name="ano" value="<?= $anoSel ?>" min="2020" max="2100"></label>
      <?php elseif ($tipo === 'ano'): ?>
        <label class="campo"><span>Ano</span><input type="number" name="ano" value="<?= $anoSel ?>" min="2020" max="2100"></label>
      <?php else: ?>
        <label class="campo"><span>De</span><input type="date" name="de" value="<?= e($de) ?>"></label>
        <label class="campo"><span>Até</span><input type="date" name="ate" value="<?= e($ate) ?>"></label>
      <?php endif; ?>
      <?php if (count($congs) > 1): ?>
        <label class="campo"><span>Congregação</span><select name="cong"><option value="0">Todas</option>
          <?php foreach ($congs as $gid => $gn): ?><option value="<?= $gid ?>" <?= $gid === $fCong ? 'selected' : '' ?>><?= e($gn) ?></option><?php endforeach; ?></select></label>
      <?php endif; ?>
      <label class="campo"><span>Classe</span><select name="classe"><option value="0">Todas</option>
        <?php foreach ($classesTodas as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $fClasse ? 'selected' : '' ?>><?= e($c['nome_classe']) ?></option><?php endforeach; ?></select></label>
      <button class="btn btn-primario">Ver relatório</button>
    </div>
  </form>

  <nav class="abas sem-imprimir" role="tablist">
    <a href="<?= e($qs(['aba' => 'resumo'])) ?>" <?= $aba === 'resumo' ? 'aria-selected="true"' : '' ?>>Por classe</a>
    <a href="<?= e($qs(['aba' => 'alunos'])) ?>" <?= $aba === 'alunos' ? 'aria-selected="true"' : '' ?>>Por aluno</a>
    <a href="<?= e($qs(['aba' => 'domingos'])) ?>" <?= $aba === 'domingos' ? 'aria-selected="true"' : '' ?>>Por domingo</a>
    <a class="aba-acao" href="<?= e($qs(['csv' => 1])) ?>">⬇ Excel</a>
  </nav>

  <section class="kpis">
    <div class="kpi kpi-azul"><span class="kpi-ic"><?= ui_icone('calendario') ?></span><div><small>Domingos com aula</small><b><?= $geral['domingos'] ?></b><span class="kpi-sub"><?= $geral['aulas'] ?> aulas de classe</span></div></div>
    <div class="kpi kpi-verde"><span class="kpi-ic"><?= ui_icone('presentes') ?></span><div><small>Frequência média</small><b><?= $geral['freq'] ?>%</b><span class="kpi-sub"><?= $geral['media'] ?> presentes por domingo</span><div class="barra"><i style="width:<?= $geral['freq'] ?>%"></i></div></div></div>
    <div class="kpi kpi-roxo"><span class="kpi-ic"><?= ui_icone('visitantes') ?></span><div><small>Visitantes</small><b><?= $geral['visit'] ?></b><span class="kpi-sub"><?= $geral['biblia'] ?> Bíblias · <?= $geral['revista'] ?> revistas</span></div></div>
    <div class="kpi kpi-chama"><span class="kpi-ic"><?= ui_icone('oferta') ?></span><div><small>Ofertas</small><b><?= e(moeda($geral['oferta'])) ?></b><span class="kpi-sub"><?= $geral['pres'] ?> presenças no período</span></div></div>
  </section>

  <?php if (!$todasDatas): ?>
    <div class="cartao vazio">Nenhuma aula registrada em <?= e($titulo) ?>.</div>
  <?php elseif ($aba === 'resumo'): ?>

    <section class="cartao">
      <h2 class="cartao-titulo">Por classe</h2>
      <div class="tabela-rolagem"><table class="tabela">
        <thead><tr><th>Classe</th><th>Aulas</th><th>Matric.</th><th>Presenças</th><th>Média/aula</th><th>Frequência</th><th>Bíblias</th><th>Revistas</th><th>Visit.</th><th>Ofertas</th></tr></thead>
        <tbody>
        <?php foreach ($porClasse as $cid => $l): ?>
          <tr><td><a href="<?= e($qs(['aba' => 'alunos', 'classe' => $cid])) ?>"><strong><?= e($l['nome']) ?></strong></a><?= count($congs) > 1 ? '<small>' . e($l['cong']) . '</small>' : '' ?></td>
            <td><?= $l['aulas'] ?></td><td><?= $l['mat'] ?></td><td><?= $l['pres'] ?></td><td><?= str_replace('.', ',', (string)$l['media']) ?></td>
            <td><span class="pct pct-<?= pct_classe($l['freq']) ?>"><?= $l['freq'] ?>%</span></td>
            <td><?= $l['biblia'] ?></td><td><?= $l['revista'] ?></td><td><?= $l['visit'] ?></td><td class="num"><?= e(moeda($l['oferta'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td>Total</td><td><?= $geral['aulas'] ?></td><td><?= array_sum(array_column($porClasse, 'mat')) ?></td><td><?= $geral['pres'] ?></td><td></td>
          <td><span class="pct pct-<?= pct_classe($geral['freq']) ?>"><?= $geral['freq'] ?>%</span></td><td><?= $geral['biblia'] ?></td><td><?= $geral['revista'] ?></td><td><?= $geral['visit'] ?></td><td class="num"><?= e(moeda($geral['oferta'])) ?></td></tr></tfoot>
      </table></div>
    </section>

    <?php if (count($serie) > 1): $max = max(1, max(array_column($serie, 'pres'))); $n = count($serie); $W = 900; $H = 200; $base = 165; $topo = 22; $passo = $W / $n; $larg = min(34, $passo * 0.55); $cada = max(1, (int)ceil($n / 14)); ?>
    <section class="cartao quebra-evitar">
      <h2 class="cartao-titulo">Presentes por domingo</h2>
      <figure class="grafico"><svg viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Presentes por domingo">
        <?php foreach ([0, .5, 1] as $g): $y = $base - ($base - $topo) * $g; ?><line x1="0" x2="<?= $W ?>" y1="<?= $y ?>" y2="<?= $y ?>" class="g-grade"/><text x="0" y="<?= $y - 4 ?>" class="g-eixo"><?= round($max * $g) ?></text><?php endforeach; ?>
        <?php $i = 0; foreach ($serie as $d => $s): $h = $s['pres'] ? max(4, ($base - $topo) * $s['pres'] / $max) : 0; $x = $passo * $i + ($passo - $larg) / 2; ?>
          <g class="g-barra<?= $i === $n - 1 ? ' g-atual' : '' ?>" tabindex="0"><title><?= e(ebd_data_br($d)) ?>: <?= $s['pres'] ?> presentes</title>
            <rect x="<?= $passo * $i ?>" y="<?= $topo - 10 ?>" width="<?= $passo ?>" height="<?= $base - $topo + 10 ?>" class="g-alvo"/>
            <?php if ($h): ?><path d="M<?= $x ?>,<?= $base ?> V<?= $base - $h + 4 ?> Q<?= $x ?>,<?= $base - $h ?> <?= $x + 4 ?>,<?= $base - $h ?> H<?= $x + $larg - 4 ?> Q<?= $x + $larg ?>,<?= $base - $h ?> <?= $x + $larg ?>,<?= $base - $h + 4 ?> V<?= $base ?> Z"/><?php endif; ?>
            <text x="<?= $x + $larg / 2 ?>" y="<?= $base - $h - 6 ?>" class="g-valor"><?= $s['pres'] ?></text>
            <?php if ($i % $cada === 0 || $i === $n - 1): ?><text x="<?= $x + $larg / 2 ?>" y="<?= $base + 20 ?>" class="g-data"><?= e(date('d/m', strtotime($d))) ?></text><?php endif; ?>
          </g>
        <?php $i++; endforeach; ?>
        <line x1="0" x2="<?= $W ?>" y1="<?= $base ?>" y2="<?= $base ?>" class="g-base"/>
      </svg></figure>
    </section>
    <?php endif; ?>

    <?php if ($tipo !== 'domingo'): ?>
    <div class="destaques">
      <section class="cartao quebra-evitar"><h2 class="cartao-titulo">🏆 Frequência 100% (<?= count($assiduos) ?>)</h2>
        <?php if (!$assiduos): ?><p class="sub">Ninguém com todas as presenças neste período.</p><?php endif; ?>
        <ul class="linhas-info"><?php foreach ($assiduos as $l): ?><li><span><?= e($l['nome']) ?></span><b><?= e($l['classe']) ?></b></li><?php endforeach; ?></ul></section>
      <section class="cartao quebra-evitar"><h2 class="cartao-titulo">📖 Mais Bíblias</h2>
        <?php if (!$topBiblia): ?><p class="sub">Sem registros.</p><?php endif; ?>
        <ul class="linhas-info"><?php foreach ($topBiblia as $l): ?><li><span><?= e($l['nome']) ?> <small>· <?= e($l['classe']) ?></small></span><b><?= $l['biblia'] ?></b></li><?php endforeach; ?></ul></section>
      <section class="cartao quebra-evitar"><h2 class="cartao-titulo">⚠ Frequência abaixo de 50% (<?= count($baixa) ?>)</h2>
        <?php if (!$baixa): ?><p class="sub">Nenhum aluno abaixo de 50%. Glória a Deus!</p><?php endif; ?>
        <ul class="linhas-info"><?php foreach (array_slice($baixa, 0, 12) as $l): ?><li><span><?= e($l['nome']) ?> <small>· <?= e($l['classe']) ?></small></span><b class="txt-chama"><?= $l['freq'] ?>%</b></li><?php endforeach; ?></ul>
        <?php if ($baixa): ?><a class="btn btn-claro btn-bloco sem-imprimir" href="faltosos.php">Ver faltosos e fazer contato</a><?php endif; ?></section>
    </div>
    <?php endif; ?>

  <?php elseif ($aba === 'alunos'): ?>

    <?php
    $grupos = [];
    foreach ($linhasAlunos as $l) $grupos[$l['classe_id']][] = $l;
    foreach ($classes as $c): $cid = (int)$c['id']; if (empty($grupos[$cid])) continue;
      $datasClasse = array_keys($aulas[$cid] ?? []); $mostrarGrade = count($datasClasse) <= 16; ?>
    <section class="cartao quebra-pagina">
      <div class="cartao-cab"><h2 class="cartao-titulo"><?= e($c['nome_classe']) ?> · <?= count($grupos[$cid]) ?> aluno(s) · <?= count($datasClasse) ?> aula(s)</h2>
        <span class="pct pct-<?= pct_classe($porClasse[$cid]['freq']) ?>"><?= $porClasse[$cid]['freq'] ?>%</span></div>
      <div class="tabela-rolagem"><table class="tabela tabela-alunos">
        <thead><tr><th>Aluno</th>
          <?php if ($mostrarGrade): foreach ($datasClasse as $d): ?><th class="col-dia"><?= e(date('d/m', strtotime($d))) ?></th><?php endforeach; endif; ?>
          <th>Pres.</th><th>Freq.</th><th>📖</th><th>📘</th></tr></thead>
        <tbody>
        <?php foreach ($grupos[$cid] as $l): ?>
          <tr><td><a href="aluno.php?id=<?= $l['aluno_id'] ?>"><?= e($l['nome']) ?></a></td>
            <?php if ($mostrarGrade): foreach ($datasClasse as $d):
              $r = $regs[$cid][$l['aluno_id']][$d] ?? null; $mat = isset($mats[freq_chave_tri($d)][$cid][$l['aluno_id']]); ?>
              <td class="col-dia"><?= $r && (int)$r['presente'] ? '<span class="m-p" title="Presente">●</span>' : ($mat ? '<span class="m-f" title="Falta">–</span>' : '<span class="m-n" title="Não matriculado">·</span>') ?></td>
            <?php endforeach; endif; ?>
            <td><?= $l['pres'] ?>/<?= $l['possiveis'] ?></td>
            <td><span class="pct pct-<?= pct_classe($l['freq']) ?>"><?= $l['freq'] ?>%</span></td>
            <td><?= $l['biblia'] ?></td><td><?= $l['revista'] ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
      <?php if ($mostrarGrade): ?><p class="legenda">● presente · – falta · · não matriculado no trimestre</p><?php endif; ?>
    </section>
    <?php endforeach; ?>

  <?php else: /* domingos */ ?>

    <section class="cartao">
      <h2 class="cartao-titulo">Presentes por domingo e classe</h2>
      <div class="tabela-rolagem"><table class="tabela">
        <thead><tr><th>Data</th><?php foreach ($classes as $c): ?><th><?= e($c['nome_classe']) ?></th><?php endforeach; ?><th>Total</th><th>Visit.</th><th>Ofertas</th></tr></thead>
        <tbody>
        <?php foreach (array_reverse($serie, true) as $d => $s): ?>
          <tr><td><a href="<?= e($qs(['tipo' => 'domingo', 'data' => $d, 'aba' => 'resumo'])) ?>"><strong><?= e(ebd_data_br($d)) ?></strong></a><small><?= e(ebd_dia_semana($d)) ?></small></td>
          <?php foreach ($classes as $c): $cid = (int)$c['id']; $nP = 0; foreach ($regs[$cid] ?? [] as $pd) if (!empty($pd[$d]['presente'])) $nP++; ?>
            <td><?= isset($aulas[$cid][$d]) ? '<a href="chamada.php?id=' . $cid . '&data=' . e($d) . '">' . $nP . '</a>' : '<span class="m-n">—</span>' ?></td>
          <?php endforeach; ?>
          <td><strong><?= $s['pres'] ?></strong></td><td><?= $s['visit'] ?></td><td class="num"><?= e(moeda($s['oferta'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td>Total</td><?php foreach ($classes as $c): ?><td><?= $porClasse[(int)$c['id']]['pres'] ?></td><?php endforeach; ?><td><?= $geral['pres'] ?></td><td><?= $geral['visit'] ?></td><td class="num"><?= e(moeda($geral['oferta'])) ?></td></tr></tfoot>
      </table></div>
    </section>

  <?php endif; ?>

  <footer class="rodape-impressao">Sistema EBD · @@SIGLA@@ — @@IGREJA_NOME@@</footer>
</main>
<?php ui_nav('relatorios'); ui_fim(); ?>
