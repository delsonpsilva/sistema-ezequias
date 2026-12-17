<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/**
 * INÍCIO DA EQUIPE (secretaria, coordenação, sede, admin) - out/2026
 * O domingo ao vivo, pendências, trimestre e atalhos. Pensado para celular.
 */
require_once __DIR__ . '/app/chamada_regras.php';
require_once __DIR__ . '/app/extras.php';
ebd_exigir_equipe();
$u = eu();

/* ---------- Ação: travar/abrir a chamada dos professores ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'trava') {
    ebd_csrf_validar();
    $gid = (int)($_POST['congregacao_id'] ?? 0); $d = (string)($_POST['data'] ?? '');
    $novo = ($_POST['status'] ?? '') === 'FECHADA' ? 'FECHADA' : 'ABERTA';
    if (ebd_pode_congregacao($gid) && ebd_data_valida($d)) {
        db_q("INSERT INTO ebd_travas_congregacao (congregacao_id, data_aula, status, fechado_por, fechado_em, reaberto_por, reaberto_em, observacao, atualizado_em)
              VALUES (?,?,?,?,?,?,?,'',NOW())
              ON DUPLICATE KEY UPDATE status=VALUES(status), fechado_por=COALESCE(VALUES(fechado_por),fechado_por), fechado_em=COALESCE(VALUES(fechado_em),fechado_em),
                reaberto_por=COALESCE(VALUES(reaberto_por),reaberto_por), reaberto_em=COALESCE(VALUES(reaberto_em),reaberto_em), atualizado_em=NOW()",
            [$gid, $d, $novo, $novo === 'FECHADA' ? $u['id'] : null, $novo === 'FECHADA' ? date('Y-m-d H:i:s') : null,
             $novo === 'ABERTA' ? $u['id'] : null, $novo === 'ABERTA' ? date('Y-m-d H:i:s') : null])->close();
        if ($novo === 'ABERTA' && eu_geral()) db_q("UPDATE sistema_config SET valor='SIM' WHERE parametro='chamada_aberta'")->close();
        ebd_log('TRAVA', $novo === 'FECHADA' ? 'FECHOU_CHAMADA' : 'REABRIU_CHAMADA', $d, $gid);
        ebd_flash($novo === 'FECHADA' ? 'Chamada dos professores TRAVADA para ' . ebd_data_br($d) . '.' : 'Chamada dos professores ABERTA para ' . ebd_data_br($d) . '.');
    }
    ebd_redirecionar('inicio.php');
}

/* ---------- Ação: marcar "não houve aula" numa pendência ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'sem_aula') {
    ebd_csrf_validar();
    $cid = (int)($_POST['classe_id'] ?? 0); $d = (string)($_POST['data'] ?? '');
    $r = chamada_regras($cid, $d, true);
    if ($r['ok'] && (int)date('w', strtotime($d)) === 0) {
        db_q("INSERT INTO ebd_chamada_finalizadas (classe_id,data_aula,usuario_id,observacao,created_at) VALUES (?,?,?,'NÃO HOUVE AULA',NOW())
              ON DUPLICATE KEY UPDATE observacao='NÃO HOUVE AULA', updated_at=NOW()", [$cid, $d, $u['id']])->close();
        ebd_log('CHAMADA', 'SEM_AULA', $r['classe']['nome_classe'] . ' ' . $d, $r['classe']['congregacao_id']);
        ebd_flash($r['classe']['nome_classe'] . ' · ' . ebd_data_br($d) . ' marcado como "não houve aula".');
    } else {
        ebd_flash($r['erro'] ?: 'Não foi possível marcar.', 'erro');
    }
    ebd_redirecionar('inicio.php#pendencias');
}

$classes = ebd_classes_visiveis();
$domingo = ebd_ultimo_domingo();
$ehHoje  = $domingo === ebd_hoje();
[$anoD, $triD] = ebd_trimestre_de($domingo);

/* ---------- Domingo: situação de cada classe ---------- */
$linhas = []; $tot = ['presentes' => 0, 'visitantes' => 0, 'oferta' => 0.0, 'feitas' => 0, 'fechadas' => 0, 'abertas' => 0];
foreach ($classes as $c) {
    $cid = (int)$c['id'];
    $mat = (int)db_val('SELECT COUNT(*) FROM matriculas_trimestrais WHERE classe_id=? AND ano=? AND trimestre=?', [$cid, $anoD, $triD], 0);
    $pres = (int)db_val('SELECT COUNT(*) FROM registros_presenca WHERE classe_id=? AND data_aula=? AND presente=1', [$cid, $domingo], 0);
    $marc = (int)db_val('SELECT COUNT(*) FROM registros_presenca WHERE classe_id=? AND data_aula=?', [$cid, $domingo], 0);
    $res  = db_one('SELECT visitantes, oferta_total FROM resumo_classe WHERE classe_id=? AND data_aula=? ORDER BY id DESC LIMIT 1', [$cid, $domingo]);
    $fin  = chamada_finalizada($cid, $domingo);
    if ($fin && ($fin['observacao'] ?? '') === 'NÃO HOUVE AULA') $st = ['sem', 'Não houve aula'];
    elseif ($fin) $st = ['ok', 'Finalizada'];
    elseif ($marc || $res) $st = ['and', 'Em andamento'];
    else $st = ['pend', 'Sem chamada'];
    if ($st[0] === 'ok' || $st[0] === 'and') $tot['feitas']++;
    if ($st[0] === 'ok' || $st[0] === 'sem') $tot['fechadas']++;
    if ($st[0] === 'and') $tot['abertas']++;
    $tot['presentes'] += $pres; $tot['visitantes'] += (int)($res['visitantes'] ?? 0); $tot['oferta'] += (float)($res['oferta_total'] ?? 0);
    $linhas[] = $c + ['mat' => $mat, 'pres' => $pres, 'st' => $st, 'oferta' => (float)($res['oferta_total'] ?? 0)];
}

$tot['mat'] = array_sum(array_column($linhas, 'mat'));

/* ---------- Frequência: últimos 8 domingos ---------- */
$inClasses = implode(',', array_map(fn($c) => (int)$c['id'], $classes) ?: [0]);
$serie = [];
for ($i = 7; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("$domingo -$i weeks"));
    $serie[$d] = (int)db_val("SELECT COUNT(*) FROM registros_presenca WHERE data_aula=? AND presente=1 AND classe_id IN ($inClasses)", [$d], 0);
}

/* ---------- Trava do domingo (por congregação) ---------- */
$congs = [];
foreach ($classes as $c) $congs[(int)$c['congregacao_id']] = $c['nome_congregacao'];
$travas = [];
foreach ($congs as $gid => $gn) $travas[$gid] = strtoupper(chamada_trava_status($gid, $domingo));
$chaveGeral = chamada_chave_geral_aberta();
$faltosos = freq_faltosos($classes, 3);
$resumoTxt = resumo_domingo_texto($domingo, $classes);
$domLicao = (int)date('w') === 0 ? ebd_hoje() : ebd_proximo_domingo();
$licaoDom = licao_do_dia(0, $domLicao);
$anivSemana = aniversariantes(ebd_hoje(), date('Y-m-d', strtotime('+7 days')));
$visitNovos = (int)db_val('SELECT COUNT(*) FROM ebd_visitantes WHERE aluno_id IS NULL AND contato_em IS NULL AND data_aula >= ? AND classe_id IN (' . (implode(',', array_map(fn($c) => (int)$c['id'], $classes)) ?: '0') . ')', [date('Y-m-d', strtotime('-30 days'))], 0);

/* ---------- Pendências: domingos anteriores sem chamada (últimas 8 semanas) ---------- */
$pendencias = [];
foreach ($classes as $c) {
    $cid = (int)$c['id'];
    $inicio = db_val('SELECT MIN(data_aula) FROM resumo_classe WHERE classe_id=?', [$cid]);
    if (!$inicio) continue;
    for ($i = 1; $i <= 8; $i++) {
        $d = date('Y-m-d', strtotime("$domingo -$i weeks"));
        if ($d < $inicio) break;
        $tem = db_val('SELECT 1 FROM resumo_classe WHERE classe_id=? AND data_aula=? LIMIT 1', [$cid, $d])
            ?: db_val('SELECT 1 FROM registros_presenca WHERE classe_id=? AND data_aula=? LIMIT 1', [$cid, $d])
            ?: db_val('SELECT 1 FROM ebd_chamada_finalizadas WHERE classe_id=? AND data_aula=? LIMIT 1', [$cid, $d]);
        if (!$tem) $pendencias[] = ['classe' => $c, 'data' => $d];
    }
}
usort($pendencias, fn($a, $b) => strcmp($b['data'], $a['data']));

/* ---------- Trimestre ---------- */
[$anoA, $triA] = ebd_trimestre_atual();
[$anoP, $triP] = ebd_trimestre_vizinho($anoA, $triA, 1);
$idsClasses = array_map(fn($c) => (int)$c['id'], $classes) ?: [0];
$in = implode(',', $idsClasses);
$matAtual = (int)db_val("SELECT COUNT(*) FROM matriculas_trimestrais WHERE ano=? AND trimestre=? AND classe_id IN ($in)", [$anoA, $triA], 0);
$matProx  = (int)db_val("SELECT COUNT(*) FROM matriculas_trimestrais WHERE ano=? AND trimestre=? AND classe_id IN ($in)", [$anoP, $triP], 0);
$diasProx = (int)round((strtotime(ebd_trimestre_inicio($anoP, $triP)) - strtotime(ebd_hoje())) / 86400);
$alunosAtivos = (int)db_val(eu_geral() ? "SELECT COUNT(*) FROM alunos WHERE status='ATIVO'" : "SELECT COUNT(*) FROM alunos WHERE status='ATIVO' AND congregacao_id=?", eu_geral() ? [] : [$u['congregacao_id']], 0);
$semTurma = (int)db_val("SELECT COUNT(*) FROM alunos a WHERE a.status='ATIVO' " . (eu_geral() ? '' : 'AND a.congregacao_id=' . (int)$u['congregacao_id']) . "
    AND NOT EXISTS (SELECT 1 FROM matriculas_trimestrais m WHERE m.aluno_id=a.id AND m.ano=? AND m.trimestre=?)", [$anoA, $triA], 0);

function moeda($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }
$primeiroNome = explode(' ', trim($u['nome']))[0] ?: 'irmão(ã)';
$meses = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$hojeExtenso = ucfirst(ebd_dia_semana(ebd_hoje())) . ', ' . (int)date('d') . ' de ' . $meses[(int)date('n')] . ' de ' . date('Y');
$pctPres = $tot['mat'] ? min(100, round($tot['presentes'] / $tot['mat'] * 100)) : 0;

ui_inicio('Início', ['body' => 'com-nav']);
ui_topo('Início', $congs[$u['congregacao_id']] ?? 'Secretaria', null, '<a class="topo-acao" href="logout.php">Sair</a>');
?>
<main class="conteudo largo">
  <?= ebd_flash_mostrar() ?>

  <section class="hero">
    <div class="hero-txt">
      <small>Paz do Senhor,</small>
      <h1><?= e(mb_convert_case(mb_strtolower($primeiroNome), MB_CASE_TITLE)) ?>!</h1>
      <p><?= e($hojeExtenso) ?> · <?= $triA ?>º trimestre de <?= $anoA ?></p>
    </div>
    <div class="hero-acoes">
      <a class="btn btn-chama" href="chamada.php"><?= ui_icone('chamada') ?>Lançar chamada</a>
      <a class="btn btn-vidro" href="portaria.php"><?= ui_icone('presentes') ?>Portaria</a>
      <a class="btn btn-vidro" href="ofertas.php"><?= ui_icone('oferta') ?>Ofertas do dia</a><?php /* Pacote Ofertas */ ?>
      <a class="btn btn-vidro" href="aluno.php?novo=1"><?= ui_icone('novo') ?>Novo aluno</a>
      <a class="btn btn-vidro" href="telao.php" target="_blank"><?= ui_icone('telao') ?>Telão</a>
    </div>
    <img class="hero-marca" src="assets/ebd-simbolo.png" alt="">
  </section>

  <?php if ($diasProx <= 21 && $matProx === 0): ?>
  <section class="faixa faixa-alerta faixa-acao">
    <?= ui_icone('alerta') ?>
    <span><strong>O <?= e(ebd_trimestre_rotulo($anoP, $triP)) ?> começa em <?= $diasProx ?> dia(s)</strong> e ainda não tem matrículas.</span>
    <a class="btn btn-primario btn-mini" href="turmas.php?ano=<?= $anoP ?>&tri=<?= $triP ?>">Preparar agora</a>
  </section>
  <?php endif; ?>

  <?php // Escala de professores: avisa quando o próximo domingo ainda tem classe sem professor definido
  $escDom = (int)date('w') === 0 ? ebd_hoje() : ebd_proximo_domingo(); $escFaltam = 0; $escTotal = 0;
  try {
      $escIds = array_map(fn($c) => (int)$c['id'], ebd_classes_visiveis()); $escTotal = count($escIds);
      if ($escIds) $escFaltam = $escTotal - (int)db_val("SELECT COUNT(DISTINCT classe_id) FROM ebd_escala_professores WHERE data_aula=? AND COALESCE(professor_nome,'')<>'' AND classe_id IN (" . implode(',', $escIds) . ')', [$escDom], 0);
  } catch (Throwable $e) { $escFaltam = 0; }
  if ($escFaltam > 0): ?>
  <section class="faixa faixa-alerta faixa-acao">
    <?= ui_icone('professor') ?>
    <span><strong>Escala de <?= (int)date('w') === 0 ? 'hoje' : 'domingo, ' . e(date('d/m', strtotime($escDom))) ?>:</strong> <?= $escFaltam === $escTotal ? 'nenhuma classe tem professor definido' : $escFaltam . ' classe(s) sem professor definido' ?>.</span>
    <a class="btn btn-primario btn-mini" href="escala.php">Preencher a escala</a>
  </section>
  <?php endif; ?>

  <?php // Aviso: chamadas lancadas e nao finalizadas no domingo em foco
  $naoFin = array_values(array_filter($linhas, fn($l) => $l['st'][0] === 'and'));
  if ($naoFin): ?>
  <section class="faixa faixa-alerta faixa-acao" id="nao-finalizadas">
    <?= ui_icone('alerta') ?>
    <span><strong><?= count($naoFin) ?> chamada(s) sem finalizar</strong> <?= $ehHoje ? 'hoje' : 'em ' . e(ebd_data_br($domingo)) ?>:
      <?php foreach ($naoFin as $k => $l): ?><?= $k ? ' · ' : '' ?><a href="chamada.php?id=<?= (int)$l['id'] ?>&amp;data=<?= e($domingo) ?>"><?= e($l['nome_classe']) ?></a><?php endforeach; ?>.
      Os números já entram no relatório, mas a chamada continua aberta para edição.</span>
    <a class="btn btn-primario btn-mini" href="lancamentos.php?mes=<?= e(date('Y-m', strtotime($domingo))) ?>">Ver lançamentos</a>
  </section>
  <?php endif; ?>

  <section class="kpis" aria-label="Resumo do domingo <?= e(ebd_data_br($domingo)) ?>">
    <div class="kpi kpi-verde"><span class="kpi-ic"><?= ui_icone('presentes') ?></span>
      <div><small>Presentes · <?= e(date('d/m', strtotime($domingo))) ?></small><b><?= $tot['presentes'] ?></b>
      <span class="kpi-sub"><?= $pctPres ?>% dos <?= $tot['mat'] ?> matriculados</span>
      <div class="barra"><i style="width:<?= $pctPres ?>%"></i></div></div></div>
    <div class="kpi kpi-azul"><span class="kpi-ic"><?= ui_icone('visitantes') ?></span>
      <div><small>Visitantes</small><b><?= $tot['visitantes'] ?></b><span class="kpi-sub">no domingo</span></div></div>
    <div class="kpi kpi-chama"><span class="kpi-ic"><?= ui_icone('oferta') ?></span>
      <div><small>Ofertas</small><b><?= e(moeda($tot['oferta'])) ?></b><span class="kpi-sub">soma das classes</span></div></div>
    <div class="kpi <?= $tot['abertas'] ? 'kpi-chama' : 'kpi-roxo' ?>"><span class="kpi-ic"><?= ui_icone($tot['abertas'] ? 'alerta' : 'check') ?></span>
      <div><small>Chamadas fechadas</small><b><?= $tot['fechadas'] ?><em>/<?= count($linhas) ?></em></b><span class="kpi-sub"><?= $tot['abertas'] ? $tot['abertas'] . ' em andamento · falta finalizar' : 'todas finalizadas' ?></span></div></div>
  </section>

  <section class="atalhos">
    <a href="chamada.php"><span class="at-ic at-verde"><?= ui_icone('chamada') ?></span>Lançar chamada</a>
    <a href="aluno.php?novo=1"><span class="at-ic at-chama"><?= ui_icone('novo') ?></span>Novo aluno</a>
    <a href="turmas.php"><span class="at-ic at-azul"><?= ui_icone('turmas') ?></span>Turmas</a>
    <a href="aluno.php"><span class="at-ic at-roxo"><?= ui_icone('busca') ?></span>Buscar aluno</a>
  </section>

  <div class="painel-grade">
    <div class="col-principal">
      <section class="cartao">
        <div class="cartao-cab">
          <div><h2 class="cartao-titulo"><?= $ehHoje ? 'Hoje' : 'Último domingo' ?> · <?= e(ebd_data_br($domingo)) ?></h2>
            <p class="sub">Toque numa classe para abrir a chamada</p></div>
          <a class="btn btn-claro btn-mini" href="chamada.php">Escolher outro dia</a>
        </div>
        <div class="classes-grade">
          <?php foreach ($linhas as $l): $pc = $l['mat'] ? min(100, round($l['pres'] / $l['mat'] * 100)) : 0; ?>
          <a class="classe-card st-<?= $l['st'][0] ?>" href="chamada.php?id=<?= (int)$l['id'] ?>&data=<?= e($domingo) ?>">
            <div class="cc-topo"><strong><?= e($l['nome_classe']) ?></strong><span class="selo selo-<?= $l['st'][0] ?>"><?= e($l['st'][1]) ?></span></div>
            <?php if (count($congs) > 1): ?><small class="cc-cong"><?= e($l['nome_congregacao']) ?></small><?php endif; ?>
            <div class="cc-num"><b><?= $l['pres'] ?></b><span>de <?= $l['mat'] ?> presentes</span></div>
            <div class="barra"><i style="width:<?= $pc ?>%"></i></div>
            <div class="cc-rodape"><span><?= $pc ?>%</span><span><?= e(moeda($l['oferta'])) ?></span></div>
          </a>
          <?php endforeach; ?>
        </div>
        <div class="travas">
          <?php if (!$chaveGeral): ?><div class="trava trava-fechada"><?= ui_icone('cadeado') ?><span>A <strong>chave geral</strong> da chamada está desligada: professores bloqueados em qualquer dia. Abrir abaixo religa.</span></div><?php endif; ?>
          <?php foreach ($travas as $gid => $st): $fech = $st === 'FECHADA'; ?>
            <form method="post" class="trava trava-<?= $fech ? 'fechada' : 'aberta' ?>"><?= ebd_csrf_campo() ?>
              <input type="hidden" name="acao" value="trava"><input type="hidden" name="congregacao_id" value="<?= $gid ?>"><input type="hidden" name="data" value="<?= e($domingo) ?>">
              <input type="hidden" name="status" value="<?= $fech ? 'ABERTA' : 'FECHADA' ?>">
              <?= ui_icone($fech ? 'cadeado' : 'aberto') ?>
              <span><?= count($travas) > 1 ? e($congs[$gid]) . ': ' : '' ?>chamada dos professores em <?= e(date('d/m', strtotime($domingo))) ?> <strong><?= $fech ? 'travada' : 'aberta' ?></strong></span>
              <button class="btn btn-mini <?= $fech ? 'btn-claro' : 'btn-perigo' ?>" onclick="return confirm('<?= $fech ? 'Reabrir a chamada para os professores?' : 'Travar a chamada? Os professores não conseguirão mais alterar.' ?>')"><?= $fech ? 'Reabrir' : 'Travar' ?></button>
            </form>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="cartao">
        <div class="cartao-cab"><div><h2 class="cartao-titulo">Presentes nos últimos 8 domingos</h2>
          <p class="sub">Total de alunos presentes em todas as classes</p></div></div>
        <?php
          $max = max(1, max($serie)); $n = count($serie); $W = 640; $H = 190; $base = 160; $topo = 22;
          $passo = $W / $n; $larg = min(38, $passo * 0.5);
        ?>
        <figure class="grafico">
          <svg viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Gráfico de barras: presentes por domingo">
            <?php foreach ([0, .5, 1] as $g): $y = $base - ($base - $topo) * $g; ?>
              <line x1="0" x2="<?= $W ?>" y1="<?= $y ?>" y2="<?= $y ?>" class="g-grade"/>
              <text x="0" y="<?= $y - 4 ?>" class="g-eixo"><?= round($max * $g) ?></text>
            <?php endforeach; ?>
            <?php $i = 0; foreach ($serie as $d => $v):
              $h = $v ? max(4, ($base - $topo) * $v / $max) : 0; $x = $passo * $i + ($passo - $larg) / 2; $ult = ($i === $n - 1); ?>
              <g class="g-barra<?= $ult ? ' g-atual' : '' ?>" tabindex="0">
                <title><?= e(date('d/m', strtotime($d))) ?>: <?= $v ?> presentes</title>
                <rect x="<?= $passo * $i ?>" y="<?= $topo - 10 ?>" width="<?= $passo ?>" height="<?= $base - $topo + 10 ?>" class="g-alvo"/>
                <?php if ($h): ?><path d="M<?= $x ?>,<?= $base ?> V<?= $base - $h + 4 ?> Q<?= $x ?>,<?= $base - $h ?> <?= $x + 4 ?>,<?= $base - $h ?> H<?= $x + $larg - 4 ?> Q<?= $x + $larg ?>,<?= $base - $h ?> <?= $x + $larg ?>,<?= $base - $h + 4 ?> V<?= $base ?> Z"/><?php endif; ?>
                <text x="<?= $x + $larg / 2 ?>" y="<?= $base - $h - 6 ?>" class="g-valor"><?= $v ?></text>
                <text x="<?= $x + $larg / 2 ?>" y="<?= $base + 20 ?>" class="g-data"><?= e(date('d/m', strtotime($d))) ?></text>
              </g>
            <?php $i++; endforeach; ?>
            <line x1="0" x2="<?= $W ?>" y1="<?= $base ?>" y2="<?= $base ?>" class="g-base"/>
          </svg>
        </figure>
      </section>
    </div>

    <div class="col-lateral">
      <a class="cartao alerta-faltosos <?= $faltosos ? '' : 'ok' ?>" href="faltosos.php">
        <span class="kpi-ic"><?= ui_icone($faltosos ? 'alerta' : 'check') ?></span>
        <span><b><?= count($faltosos) ?> aluno(s) faltando</b><small><?= $faltosos ? '3 ou mais domingos seguidos · fazer contato' : 'ninguém com 3 faltas seguidas' ?></small></span>
        <?= ui_icone('seta') ?>
      </a>

      <a class="cartao licao-inicio" href="licoes.php">
        <span class="kpi-ic"><?= ui_icone('nominal') ?></span>
        <span><small><?= (int)date('w') === 0 ? 'Lição de hoje' : 'Lição de domingo, ' . e(date('d/m', strtotime($domLicao))) ?></small>
          <b><?= $licaoDom ? e(licao_rotulo($licaoDom)) : 'Cadastrar as lições do trimestre' ?></b></span>
        <?= ui_icone('seta') ?>
      </a>

      <section class="cartao resumo-zap">
        <div class="cartao-cab"><h2 class="cartao-titulo">Resumo do domingo</h2><span class="sub"><?= e(date('d/m', strtotime($domingo))) ?></span></div>
        <pre id="resumoTxt"><?= e($resumoTxt) ?></pre>
        <div class="linha-form">
          <a class="btn btn-zap btn-mini" target="_blank" rel="noopener" href="https://wa.me/?text=<?= e(rawurlencode($resumoTxt)) ?>">Enviar no WhatsApp</a>
          <button type="button" class="btn btn-claro btn-mini" onclick="navigator.clipboard.writeText(document.getElementById('resumoTxt').innerText).then(function(){alert('Resumo copiado! É só colar no grupo.')})">Copiar</button>
        </div>
      </section>

      <section class="cartao">
        <div class="cartao-cab"><h2 class="cartao-titulo">🎂 Aniversariantes · 7 dias</h2><a class="link-mini" href="aniversariantes.php">ver todos</a></div>
        <?php if (!$anivSemana): ?><p class="sub">Nenhum nos próximos 7 dias.</p><?php endif; ?>
        <ul class="linhas-info">
          <?php foreach (array_slice($anivSemana, 0, 6) as $an): $zap = ebd_link_whatsapp($an['whatsapp'] ?: $an['telefone'], aniv_mensagem($an['nome'])); ?>
            <li><span><?= e($an['nome']) ?> <small>· <?= e(date('d/m', strtotime($an['dia']))) ?><?= $an['dia'] === ebd_hoje() ? ' · HOJE 🎉' : '' ?> · <?= e($an['classe']) ?></small></span>
              <?= $zap ? '<a class="btn btn-zap btn-mini" target="_blank" rel="noopener" href="' . e($zap) . '">Parabéns</a>' : '' ?></li>
          <?php endforeach; ?>
        </ul>
      </section>

      <?php if ($visitNovos): ?>
      <a class="cartao alerta-faltosos ok" href="visitantes.php">
        <span class="kpi-ic"><?= ui_icone('visitantes') ?></span>
        <span><b><?= $visitNovos ?> visitante(s) para acolher</b><small>mandar boas-vindas no WhatsApp</small></span><?= ui_icone('seta') ?></a>
      <?php endif; ?>

      <section class="cartao" id="pendencias">
        <div class="cartao-cab"><h2 class="cartao-titulo">Pendências</h2>
          <?php if ($pendencias): ?><span class="contagem"><?= count($pendencias) ?></span><?php endif; ?></div>
        <?php if (!$pendencias): ?>
          <div class="vazio-ok"><?= ui_icone('check') ?><p>Nenhum domingo sem chamada nas últimas 8 semanas.</p></div>
        <?php else: ?>
          <p class="sub">Domingos em que a classe ficou sem chamada.</p>
          <ul class="pendencias">
          <?php foreach ($pendencias as $p): ?>
            <li>
              <span class="pd-data"><b><?= e(date('d', strtotime($p['data']))) ?></b><small><?= e(mb_substr($meses[(int)date('n', strtotime($p['data']))], 0, 3)) ?></small></span>
              <div class="pd-txt"><strong><?= e($p['classe']['nome_classe']) ?></strong>
                <form method="post" onsubmit="return confirm('Marcar que NÃO HOUVE AULA nesta classe neste domingo?')">
                  <?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="sem_aula">
                  <input type="hidden" name="classe_id" value="<?= (int)$p['classe']['id'] ?>"><input type="hidden" name="data" value="<?= e($p['data']) ?>">
                  <button class="link-mini">Não houve aula</button>
                </form></div>
              <a class="btn btn-primario btn-mini" href="chamada.php?id=<?= (int)$p['classe']['id'] ?>&data=<?= e($p['data']) ?>">Lançar</a>
            </li>
          <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>

      <section class="cartao">
        <h2 class="cartao-titulo"><?= e(ebd_trimestre_rotulo($anoA, $triA)) ?></h2>
        <ul class="linhas-info">
          <li><span>Matriculados</span><b><?= $matAtual ?></b></li>
          <li><span>Alunos ativos</span><b><?= $alunosAtivos ?></b></li>
          <li><span>Sem turma no trimestre</span><b class="<?= $semTurma ? 'txt-chama' : '' ?>"><?= $semTurma ?></b></li>
          <li><span><?= e(ebd_trimestre_rotulo($anoP, $triP)) ?></span><b><?= $matProx ?: '—' ?></b></li>
        </ul>
        <a class="btn btn-claro btn-bloco" href="turmas.php">Abrir turmas</a>
      </section>
    </div>
  </div>

  <section class="cartao" id="mais">
    <h2 class="cartao-titulo">Todos os módulos</h2>
    <div class="modulos">
      <?php
      $mods = [
        ['portaria.php', 'presentes', 'Portaria (QR Code)', 'Presença na entrada lendo o crachá'],
        ['crachas.php', 'nominal', 'Crachás com QR Code', 'Imprimir por classe · gerar novo código'],
        ['aulas_especiais.php', 'calendario', 'Aula em data especial', 'Abrir a EBD fora do domingo · horário de início'],
        ['escala.php', 'professor', 'Escala de professores', 'Quem dá aula em cada domingo do trimestre'],
        ['relatorios_ebd.php', 'relatorio', 'Relatórios', 'Domingo, mês, trimestre e ano · imprimir e Excel'],
        ['relatorios_ebd.php?aba=alunos', 'nominal', 'Frequência por aluno', 'Folha de chamada do trimestre'],
        ['pontualidade.php', 'check', 'Pontualidade', 'Quem chega cedo · por classe e por aluno'],
        ['faltosos.php', 'alerta', 'Faltosos', 'Quem está faltando · WhatsApp'],
        ['aniversariantes.php', 'calendario', 'Aniversariantes', 'Da semana e do mês · parabéns'],
        ['visitantes.php', 'visitantes', 'Visitantes', 'Boas-vindas e tornar aluno'],
        ['minha_classe.php', 'turmas', 'Visão do professor', 'Como o professor vê a classe'],
        ['lancamentos.php', 'lancamentos', 'Lançamentos', 'Histórico, correção e lixeira'],
        ['classes_ebd.php', 'classes', 'Classes', 'Criar e renomear classes'],
        ['classes_ebd.php?aba=professores', 'professor', 'Professores', 'Cadastro por classe'],
        ['ofertas.php', 'oferta', 'Ofertas do dia', 'Lançar a oferta de cada classe · fechar o relatório'],   // Pacote Ofertas
        ['financeiro.php', 'financeiro', 'Financeiro', 'Ofertas, entradas, saídas e lixeira'],
        ['licoes.php', 'nominal', 'Lições do trimestre', 'Título, texto áureo e leitura de cada domingo'],
        ['revistas.php', 'livro', 'Revistas', 'Pedido, entrega e pagamento'],
        ['telao.php', 'telao', 'Telão (projetor)', 'Classe destaque e números do dia'],
        ['telao.php?modo=relatorio', 'relatorio', 'Relatório no telão', 'Relatório do domingo em slides · por classe e total'],
        ['ajuda.php', 'ajuda', 'Ajuda e guia', 'Passo a passo · guia do professor para imprimir'],
        ['certificados.php', 'merito', 'Certificados', 'Trimestral, Aluno Ouro e Família'],
        ['familias.php', 'turmas', 'Famílias', 'Agrupar alunos da mesma família'],
      ];
      if ($u['nivel'] === 'ADMIN') {
        $mods[] = ['usuarios.php', 'usuarios', 'Usuários', 'Acessos, senhas e tentativas'];
        $mods[] = ['admin_backup.php', 'backup', 'Backup manual', 'Cópia do banco agora'];
      }
      if ($u['nivel'] === 'ADMIN') $mods[] = ['saude.php', 'backup', 'Saúde do sistema', 'Conferência de todos os dados'];
      foreach ($mods as [$href, $ic, $tit, $desc]): ?>
        <a class="modulo" href="<?= e($href) ?>"><span class="mod-ic"><?= ui_icone($ic) ?></span>
          <span><b><?= e($tit) ?></b><small><?= e($desc) ?></small></span></a>
      <?php endforeach; ?>
    </div>
  </section>
</main>
<?php ui_nav('inicio'); ui_fim(); ?>
<?php if (!(function_exists('eu_professor') && eu_professor() && !(function_exists('eu_geral') && eu_geral()))) { ?><a href="ofertas-caixa.php" style="position:fixed;right:14px;bottom:14px;z-index:9999;background:#059669;color:#fff;padding:12px 16px;border-radius:999px;font-weight:800;text-decoration:none;box-shadow:0 6px 18px rgba(0,0,0,.2);font-family:system-ui,Arial">💰 Ofertas → caixa da EBD</a><?php } ?>
