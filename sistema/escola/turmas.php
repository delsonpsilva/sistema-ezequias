<?php
/**
 * TURMAS DO TRIMESTRE (matrículas) - out/2026
 * Quem está em cada classe em cada trimestre. A lista da chamada vem daqui.
 * Regra: um aluno fica em UMA classe por trimestre.
 */
require_once __DIR__ . '/app/nucleo.php';
ebd_exigir_equipe();
$u = eu();

$classes = ebd_classes_visiveis();
$idsPermitidos = array_map(fn($c) => (int)$c['id'], $classes);
$nomeClasse = array_column($classes, 'nome_classe', 'id');

[$anoA, $triA] = ebd_trimestre_atual();
$ano = (int)($_GET['ano'] ?? $_POST['ano'] ?? $anoA);
$tri = (int)($_GET['tri'] ?? $_POST['tri'] ?? $triA);
if ($tri < 1 || $tri > 4 || $ano < 2020 || $ano > 2100) { $ano = $anoA; $tri = $triA; }
$classeId = (int)($_GET['classe'] ?? $_POST['classe'] ?? ($idsPermitidos[0] ?? 0));
if (!in_array($classeId, $idsPermitidos, true)) $classeId = $idsPermitidos[0] ?? 0;
$ehAtual = ($ano === $anoA && $tri === $triA);
$url = fn($extra = []) => 'turmas.php?' . http_build_query(array_merge(['ano' => $ano, 'tri' => $tri, 'classe' => $classeId], $extra));

/** Aluno pode ser mexido por este usuário? */
function aluno_permitido(int $alunoId): ?array {
    $a = db_one("SELECT id, nome_aluno, congregacao_id, status FROM alunos WHERE id=?", [$alunoId]);
    if (!$a) return null;
    return ebd_pode_congregacao((int)($a['congregacao_id'] ?: 1)) ? $a : null;
}

/** Coloca o aluno na classe no trimestre (tirando de outra classe do mesmo trimestre). */
function matricular(int $alunoId, int $classeId, int $ano, int $tri, bool $ehAtual): void {
    global $conn;
    $conn->begin_transaction();
    try {
        db_q('DELETE FROM matriculas_trimestrais WHERE aluno_id=? AND ano=? AND trimestre=? AND classe_id<>?', [$alunoId, $ano, $tri, $classeId])->close();
        db_q("INSERT INTO matriculas_trimestrais (aluno_id, classe_id, ano, trimestre, status) VALUES (?,?,?,?,'MATRICULADO')
              ON DUPLICATE KEY UPDATE status='MATRICULADO'", [$alunoId, $classeId, $ano, $tri])->close();
        if ($ehAtual) db_q('UPDATE alunos SET classe_id=? WHERE id=?', [$classeId, $alunoId])->close();
        $conn->commit();
    } catch (Throwable $e) { $conn->rollback(); throw $e; }
}

/* ------------------------------ Ações ------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ebd_csrf_validar();
    $acao = (string)($_POST['acao'] ?? '');
    try {
        if ($acao === 'matricular' || $acao === 'mover') {
            $alunoId = (int)($_POST['aluno_id'] ?? 0);
            $destino = (int)($_POST['destino'] ?? $classeId);
            $a = aluno_permitido($alunoId);
            if (!$a || !in_array($destino, $idsPermitidos, true)) throw new RuntimeException('Aluno ou classe não permitidos.');
            matricular($alunoId, $destino, $ano, $tri, $ehAtual);
            ebd_log('MATRICULAS', strtoupper($acao), "{$a['nome_aluno']} -> {$nomeClasse[$destino]} ({$tri}º tri/{$ano})");
            ebd_flash($a['nome_aluno'] . ' agora está em ' . $nomeClasse[$destino] . '.');
        } elseif ($acao === 'remover') {
            $alunoId = (int)($_POST['aluno_id'] ?? 0);
            $a = aluno_permitido($alunoId);
            if (!$a) throw new RuntimeException('Aluno não permitido.');
            db_q('DELETE FROM matriculas_trimestrais WHERE aluno_id=? AND classe_id=? AND ano=? AND trimestre=?', [$alunoId, $classeId, $ano, $tri])->close();
            ebd_log('MATRICULAS', 'REMOVER', "{$a['nome_aluno']} saiu de {$nomeClasse[$classeId]} ({$tri}º tri/{$ano})");
            ebd_flash($a['nome_aluno'] . ' saiu da turma. As presenças já lançadas continuam guardadas.');
        } elseif ($acao === 'copiar') {
            [$anoO, $triO] = ebd_trimestre_vizinho($ano, $tri, -1);
            $in = implode(',', $idsPermitidos ?: [0]);
            $st = db_q("INSERT IGNORE INTO matriculas_trimestrais (aluno_id, classe_id, ano, trimestre, status)
                  SELECT m.aluno_id, m.classe_id, ?, ?, 'MATRICULADO' FROM matriculas_trimestrais m
                  JOIN alunos a ON a.id=m.aluno_id AND a.status='ATIVO'
                  WHERE m.ano=? AND m.trimestre=? AND m.classe_id IN ($in)
                    AND (m.status='MATRICULADO' OR m.status IS NULL)
                    AND NOT EXISTS (SELECT 1 FROM matriculas_trimestrais x WHERE x.aluno_id=m.aluno_id AND x.ano=? AND x.trimestre=?)",
                [$ano, $tri, $anoO, $triO, $ano, $tri]);
            $n = max(0, (int)$st->affected_rows); $st->close();
            ebd_log('MATRICULAS', 'COPIAR_TRIMESTRE', "$n matrículas do {$triO}º/{$anoO} para {$tri}º/{$ano}");
            ebd_flash("$n aluno(s) copiados do " . ebd_trimestre_rotulo($anoO, $triO) . '. Agora ajuste quem mudou de classe.');
        }
    } catch (Throwable $e) {
        ebd_flash('Não foi possível salvar: ' . $e->getMessage(), 'erro');
    }
    ebd_redirecionar($url());
}

/* ------------------------------ Dados ------------------------------ */
$in = implode(',', $idsPermitidos ?: [0]);
$contagem = [];
foreach (db_all("SELECT classe_id, COUNT(*) n FROM matriculas_trimestrais WHERE ano=? AND trimestre=? AND classe_id IN ($in) GROUP BY classe_id", [$ano, $tri]) as $r)
    $contagem[(int)$r['classe_id']] = (int)$r['n'];
$totalTri = array_sum($contagem);

$matriculados = db_all("SELECT a.id, a.nome_aluno, a.data_nascimento, a.status,
        (SELECT COUNT(*) FROM registros_presenca rp WHERE rp.aluno_id=a.id AND rp.classe_id=m.classe_id AND rp.presente=1
          AND rp.data_aula BETWEEN ? AND LAST_DAY(DATE_ADD(?, INTERVAL 2 MONTH))) AS presencas
    FROM matriculas_trimestrais m JOIN alunos a ON a.id=m.aluno_id
    WHERE m.classe_id=? AND m.ano=? AND m.trimestre=? ORDER BY a.nome_aluno",
    [ebd_trimestre_inicio($ano, $tri), ebd_trimestre_inicio($ano, $tri), $classeId, $ano, $tri]);

// Alunos ativos que NÃO estão nesta classe neste trimestre (para adicionar)
$escopoAluno = eu_geral() ? '' : ' AND a.congregacao_id=' . (int)$u['congregacao_id'];
$disponiveis = db_all("SELECT a.id, a.nome_aluno, MAX(m.classe_id) AS classe_atual
    FROM alunos a
    LEFT JOIN matriculas_trimestrais m ON m.aluno_id=a.id AND m.ano=? AND m.trimestre=?
    WHERE a.status='ATIVO' $escopoAluno
    GROUP BY a.id, a.nome_aluno
    HAVING COALESCE(SUM(m.classe_id = ?), 0) = 0
    ORDER BY (MAX(m.classe_id) IS NOT NULL), a.nome_aluno", [$ano, $tri, $classeId]);
$semTurma = count(array_filter($disponiveis, fn($d) => $d['classe_atual'] === null));

[$anoAnt, $triAnt] = ebd_trimestre_vizinho($ano, $tri, -1);
[$anoPro, $triPro] = ebd_trimestre_vizinho($ano, $tri, 1);
$temAnterior = (int)db_val("SELECT COUNT(*) FROM matriculas_trimestrais WHERE ano=? AND trimestre=? AND classe_id IN ($in)", [$anoAnt, $triAnt], 0);

ui_inicio('Turmas', ['body' => 'com-nav']);
ui_topo('Turmas do trimestre', ebd_trimestre_rotulo($ano, $tri) . ($ehAtual ? ' · atual' : ''), 'inicio.php');
?>
<main class="conteudo">
  <?= ebd_flash_mostrar() ?>

  <nav class="trocar-tri" aria-label="Trimestre">
    <a class="btn btn-claro btn-mini" href="turmas.php?ano=<?= $anoAnt ?>&tri=<?= $triAnt ?>&classe=<?= $classeId ?>">‹ <?= $triAnt ?>º/<?= substr((string)$anoAnt, 2) ?></a>
    <strong><?= $tri ?>º tri · <?= $ano ?></strong>
    <a class="btn btn-claro btn-mini" href="turmas.php?ano=<?= $anoPro ?>&tri=<?= $triPro ?>&classe=<?= $classeId ?>"><?= $triPro ?>º/<?= substr((string)$anoPro, 2) ?> ›</a>
  </nav>

  <?php if ($totalTri === 0): ?>
  <section class="cartao destaque">
    <h2 class="cartao-titulo">Trimestre ainda sem matrículas</h2>
    <?php if ($temAnterior): ?>
      <p>Copie as turmas do <?= e(ebd_trimestre_rotulo($anoAnt, $triAnt)) ?> (<?= $temAnterior ?> alunos ativos) e depois ajuste só quem mudou de classe.</p>
      <form method="post"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="copiar">
        <input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="tri" value="<?= $tri ?>"><input type="hidden" name="classe" value="<?= $classeId ?>">
        <button class="btn btn-primario btn-bloco">Copiar turmas do trimestre anterior</button></form>
    <?php else: ?>
      <p>Adicione os alunos em cada classe usando a lista abaixo.</p>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <div class="abas" role="tablist">
    <?php foreach ($classes as $c): $cid = (int)$c['id']; ?>
      <a role="tab" href="turmas.php?ano=<?= $ano ?>&tri=<?= $tri ?>&classe=<?= $cid ?>" <?= $cid === $classeId ? 'aria-selected="true"' : '' ?>>
        <?= e($c['nome_classe']) ?> <small><?= $contagem[$cid] ?? 0 ?></small></a>
    <?php endforeach; ?>
  </div>

  <div class="colunas-2">
  <section class="cartao">
    <div class="cartao-cab">
      <h2 class="cartao-titulo"><?= e($nomeClasse[$classeId] ?? '') ?> · <?= count($matriculados) ?> aluno(s)</h2>
    </div>
    <?php if (!$matriculados): ?><p class="sub">Nenhum aluno nesta classe neste trimestre.</p><?php endif; ?>
    <ul class="lista-pessoas">
      <?php foreach ($matriculados as $a): ?>
      <li>
        <details>
          <summary>
            <span class="lp-nome"><?= e($a['nome_aluno']) ?><?= $a['status'] !== 'ATIVO' ? ' <em class="selo selo-sem">inativo</em>' : '' ?></span>
            <span class="lp-info"><?= (int)$a['presencas'] ?> presença(s)</span>
          </summary>
          <div class="lp-acoes">
            <form method="post" class="linha-form"><?= ebd_csrf_campo() ?>
              <input type="hidden" name="acao" value="mover"><input type="hidden" name="aluno_id" value="<?= (int)$a['id'] ?>">
              <input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="tri" value="<?= $tri ?>"><input type="hidden" name="classe" value="<?= $classeId ?>">
              <select name="destino" aria-label="Mudar para a classe">
                <?php foreach ($classes as $c): if ((int)$c['id'] === $classeId) continue; ?>
                  <option value="<?= (int)$c['id'] ?>"><?= e($c['nome_classe']) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-claro btn-mini">Mudar de classe</button>
            </form>
            <div class="linha-form">
              <a class="btn btn-texto btn-mini" href="aluno.php?id=<?= (int)$a['id'] ?>">Ver cadastro</a>
              <form method="post" onsubmit="return confirm('Tirar <?= e(addslashes($a['nome_aluno'])) ?> desta turma no <?= $tri ?>º trimestre?')"><?= ebd_csrf_campo() ?>
                <input type="hidden" name="acao" value="remover"><input type="hidden" name="aluno_id" value="<?= (int)$a['id'] ?>">
                <input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="tri" value="<?= $tri ?>"><input type="hidden" name="classe" value="<?= $classeId ?>">
                <button class="btn btn-perigo btn-mini">Tirar da turma</button>
              </form>
            </div>
          </div>
        </details>
      </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="cartao">
    <h2 class="cartao-titulo">Adicionar a <?= e($nomeClasse[$classeId] ?? '') ?></h2>
    <p class="sub"><?= $semTurma ?> aluno(s) ativo(s) sem turma neste trimestre aparecem primeiro. <a href="aluno.php?novo=1&classe=<?= $classeId ?>&ano=<?= $ano ?>&tri=<?= $tri ?>">Cadastrar aluno novo</a></p>
    <input type="search" class="busca" id="buscaAdd" placeholder="Buscar pelo nome…" autocomplete="off">
    <ul class="lista-pessoas" id="listaAdd">
      <?php foreach ($disponiveis as $d): ?>
      <li data-nome="<?= e(mb_strtolower($d['nome_aluno'])) ?>">
        <form method="post" class="linha-add"><?= ebd_csrf_campo() ?>
          <input type="hidden" name="acao" value="matricular"><input type="hidden" name="aluno_id" value="<?= (int)$d['id'] ?>">
          <input type="hidden" name="destino" value="<?= $classeId ?>">
          <input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="tri" value="<?= $tri ?>"><input type="hidden" name="classe" value="<?= $classeId ?>">
          <span class="lp-nome"><?= e($d['nome_aluno']) ?>
            <small><?= $d['classe_atual'] ? 'está em ' . e($nomeClasse[(int)$d['classe_atual']] ?? 'outra classe') : 'sem turma' ?></small></span>
          <button class="btn btn-claro btn-mini"><?= $d['classe_atual'] ? 'Trazer' : 'Adicionar' ?></button>
        </form>
      </li>
      <?php endforeach; ?>
    </ul>
  </section>
  </div>
</main>
<script>
(function () {
  var b = document.getElementById('buscaAdd'); if (!b) return;
  var itens = Array.prototype.slice.call(document.querySelectorAll('#listaAdd li'));
  var sem = function (s) { return s.normalize('NFD').replace(/[̀-ͯ]/g, ''); };
  b.addEventListener('input', function () {
    var q = sem(b.value.trim().toLowerCase());
    itens.forEach(function (li) { li.hidden = q !== '' && sem(li.dataset.nome).indexOf(q) === -1; });
  });
})();
</script>
<?php ui_nav('turmas'); ui_fim(); ?>
