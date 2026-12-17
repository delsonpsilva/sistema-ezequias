<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/**
 * LANÇAMENTOS (substitui a antiga Gestão de Lançamentos) - out/2026
 * Histórico de chamadas por mês, correção, exclusão com LIXEIRA e restauração.
 */
require_once __DIR__ . '/app/chamada_regras.php';
ebd_exigir_equipe();
$u = eu();
$podeExcluir = in_array($u['nivel'], ['ADMIN', 'SEDE', 'SECRETARIO'], true);
$classes = ebd_classes_visiveis();
$ids = array_map(fn($c) => (int)$c['id'], $classes) ?: [0];
$in = implode(',', $ids);
$nomeClasse = array_column($classes, 'nome_classe', 'id');
$aba = ($_GET['aba'] ?? '') === 'lixeira' ? 'lixeira' : 'lista';
$mes = preg_match('/^\d{4}-\d{2}$/', $_GET['mes'] ?? '') ? $_GET['mes'] : date('Y-m');

/* ------------------------------ Ações ------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ebd_csrf_validar();
    $acao = (string)($_POST['acao'] ?? '');
    try {
        if (!$podeExcluir) throw new RuntimeException('Seu perfil não pode excluir lançamentos.');
        if ($acao === 'excluir') {
            $cid = (int)($_POST['classe_id'] ?? 0); $d = (string)($_POST['data'] ?? '');
            if (!in_array($cid, $ids, true) || !ebd_data_valida($d)) throw new RuntimeException('Lançamento inválido.');
            $dados = [
                'resumo'     => db_all('SELECT * FROM resumo_classe WHERE classe_id=? AND data_aula=?', [$cid, $d]),
                'presencas'  => db_all('SELECT aluno_id, classe_id, congregacao_id, data_aula, presente, tem_biblia, tem_revista, valor_oferta, chegou_cedo, visitantes FROM registros_presenca WHERE classe_id=? AND data_aula=?', [$cid, $d]),
                'finalizada' => db_all('SELECT * FROM ebd_chamada_finalizadas WHERE classe_id=? AND data_aula=?', [$cid, $d]),
            ];
            $conn->begin_transaction();
            db_q('INSERT INTO ebd_lixeira (tipo, classe_id, data_aula, resumo, dados, usuario_id) VALUES (?,?,?,?,?,?)',
                ['CHAMADA', $cid, $d, ($nomeClasse[$cid] ?? '') . ' · ' . count($dados['presencas']) . ' marcações', json_encode($dados, JSON_UNESCAPED_UNICODE), $u['id']])->close();
            db_q('DELETE FROM registros_presenca WHERE classe_id=? AND data_aula=?', [$cid, $d])->close();
            db_q('DELETE FROM resumo_classe WHERE classe_id=? AND data_aula=?', [$cid, $d])->close();
            db_q('DELETE FROM ebd_chamada_finalizadas WHERE classe_id=? AND data_aula=?', [$cid, $d])->close();
            $conn->commit();
            ebd_log('LANCAMENTOS', 'EXCLUIR', ($nomeClasse[$cid] ?? $cid) . ' ' . $d);
            ebd_flash('Lançamento de ' . ($nomeClasse[$cid] ?? '') . ' em ' . ebd_data_br($d) . ' foi para a lixeira. Dá para restaurar.');
        } elseif ($acao === 'restaurar') {
            $lx = db_one('SELECT * FROM ebd_lixeira WHERE id=? AND restaurado_em IS NULL', [(int)($_POST['id'] ?? 0)]);
            if (!$lx || !in_array((int)$lx['classe_id'], $ids, true)) throw new RuntimeException('Item não encontrado.');
            $cid = (int)$lx['classe_id']; $d = $lx['data_aula'];
            if (db_val('SELECT 1 FROM registros_presenca WHERE classe_id=? AND data_aula=? LIMIT 1', [$cid, $d]) || db_val('SELECT 1 FROM resumo_classe WHERE classe_id=? AND data_aula=? LIMIT 1', [$cid, $d]))
                throw new RuntimeException('Já existe uma chamada nova nesta classe e data. Exclua a nova antes de restaurar.');
            $dados = json_decode($lx['dados'], true) ?: [];
            $conn->begin_transaction();
            foreach ($dados['presencas'] ?? [] as $p)
                db_q('INSERT INTO registros_presenca (aluno_id, classe_id, congregacao_id, data_aula, presente, tem_biblia, tem_revista, valor_oferta, chegou_cedo, visitantes) VALUES (?,?,?,?,?,?,?,?,?,?)',
                    [(int)$p['aluno_id'], (int)$p['classe_id'], (int)$p['congregacao_id'], $p['data_aula'], (int)$p['presente'], (int)$p['tem_biblia'], (int)$p['tem_revista'], (float)$p['valor_oferta'], (int)$p['chegou_cedo'], (int)$p['visitantes']])->close();
            foreach ($dados['resumo'] ?? [] as $r)
                db_q('INSERT INTO resumo_classe (classe_id, data_aula, professor_nome, presentes, oferta_total, visitantes, congregacao_id) VALUES (?,?,?,?,?,?,?)',
                    [(int)$r['classe_id'], $r['data_aula'], (string)$r['professor_nome'], (int)$r['presentes'], (float)$r['oferta_total'], (int)$r['visitantes'], (int)$r['congregacao_id']])->close();
            foreach ($dados['finalizada'] ?? [] as $f)
                db_q('INSERT IGNORE INTO ebd_chamada_finalizadas (classe_id, data_aula, usuario_id, observacao, created_at) VALUES (?,?,?,?,?)',
                    [(int)$f['classe_id'], $f['data_aula'], (int)$f['usuario_id'], (string)$f['observacao'], $f['created_at'] ?? date('Y-m-d H:i:s')])->close();
            db_q('UPDATE ebd_lixeira SET restaurado_em=NOW() WHERE id=?', [(int)$lx['id']])->close();
            $conn->commit();
            ebd_log('LANCAMENTOS', 'RESTAURAR', ($nomeClasse[$cid] ?? $cid) . ' ' . $d);
            ebd_flash('Lançamento restaurado.');
        }
    } catch (Throwable $e) {
        try { $conn->rollback(); } catch (Throwable $x) {}
        ebd_flash($e->getMessage(), 'erro');
    }
    ebd_redirecionar('lancamentos.php?' . http_build_query(['mes' => $mes, 'aba' => $aba]));
}

/* ------------------------------ Dados ------------------------------ */
$de = $mes . '-01'; $ate = date('Y-m-t', strtotime($de));
$linhas = [];
foreach (db_all("SELECT classe_id, data_aula FROM resumo_classe WHERE classe_id IN ($in) AND data_aula BETWEEN ? AND ?
                 UNION SELECT classe_id, data_aula FROM registros_presenca WHERE classe_id IN ($in) AND data_aula BETWEEN ? AND ?
                 UNION SELECT classe_id, data_aula FROM ebd_chamada_finalizadas WHERE classe_id IN ($in) AND data_aula BETWEEN ? AND ?",
                 [$de, $ate, $de, $ate, $de, $ate]) as $r) {
    $cid = (int)$r['classe_id']; $d = $r['data_aula'];
    $res = db_one('SELECT professor_nome, visitantes, oferta_total FROM resumo_classe WHERE classe_id=? AND data_aula=? ORDER BY id DESC LIMIT 1', [$cid, $d]);
    $fin = db_one('SELECT observacao FROM ebd_chamada_finalizadas WHERE classe_id=? AND data_aula=?', [$cid, $d]);
    $pres = (int)db_val('SELECT COUNT(*) FROM registros_presenca WHERE classe_id=? AND data_aula=? AND presente=1', [$cid, $d], 0);
    $st = $fin ? (($fin['observacao'] ?? '') === 'NÃO HOUVE AULA' ? ['sem', 'Não houve aula'] : ['ok', 'Finalizada']) : ['and', 'Em andamento'];
    $linhas[$d][] = ['classe_id' => $cid, 'classe' => $nomeClasse[$cid] ?? '', 'pres' => $pres, 'res' => $res, 'st' => $st];
}
krsort($linhas);
foreach ($linhas as &$l) usort($l, fn($a, $b) => strcmp($a['classe'], $b['classe'])); unset($l);
$lixeira = db_all("SELECT l.*, us.nome AS quem FROM ebd_lixeira l LEFT JOIN usuarios us ON us.id=l.usuario_id
                   WHERE l.classe_id IN ($in) ORDER BY l.id DESC LIMIT 100");
$naLixeira = count(array_filter($lixeira, fn($x) => !$x['restaurado_em']));
$mesAnt = date('Y-m', strtotime("$de -1 month")); $mesPro = date('Y-m', strtotime("$de +1 month"));
$meses = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
function moeda($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }

ui_inicio('Lançamentos', ['body' => 'com-nav']);
ui_topo('Lançamentos', 'Histórico das chamadas', 'inicio.php', '<a class="topo-acao" href="chamada.php">+ Lançar</a>');
?>
<main class="conteudo largo">
  <?= ebd_flash_mostrar() ?>
  <nav class="abas" role="tablist">
    <a href="lancamentos.php?mes=<?= e($mes) ?>" <?= $aba === 'lista' ? 'aria-selected="true"' : '' ?>>Chamadas</a>
    <a href="lancamentos.php?mes=<?= e($mes) ?>&aba=lixeira" <?= $aba === 'lixeira' ? 'aria-selected="true"' : '' ?>>Lixeira <small><?= $naLixeira ?></small></a>
  </nav>

  <?php if ($aba === 'lista'): ?>
  <nav class="trocar-tri">
    <a class="btn btn-claro btn-mini" href="lancamentos.php?mes=<?= $mesAnt ?>">‹ <?= e(mb_substr($meses[(int)substr($mesAnt, 5)], 0, 3)) ?></a>
    <strong><?= e(ucfirst($meses[(int)substr($mes, 5)])) ?> de <?= e(substr($mes, 0, 4)) ?></strong>
    <a class="btn btn-claro btn-mini" href="lancamentos.php?mes=<?= $mesPro ?>"><?= e(mb_substr($meses[(int)substr($mesPro, 5)], 0, 3)) ?> ›</a>
  </nav>
  <?php if (!$linhas): ?><div class="cartao vazio">Nenhuma chamada neste mês.</div><?php endif; ?>
  <?php foreach ($linhas as $d => $lista): ?>
    <section class="cartao">
      <div class="cartao-cab"><h2 class="cartao-titulo com-ic"><?= ui_icone('calendario') ?><?= e(ucfirst(ebd_dia_semana($d))) ?>, <?= e(ebd_data_br($d)) ?></h2>
        <span class="sub"><?= array_sum(array_column($lista, 'pres')) ?> presentes · <?= e(moeda(array_sum(array_map(fn($x) => (float)($x['res']['oferta_total'] ?? 0), $lista)))) ?></span></div>
      <div class="tabela-rolagem"><table class="tabela">
        <thead><tr><th>Classe</th><th>Professor(a)</th><th>Presentes</th><th>Visit.</th><th>Oferta</th><th>Situação</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($lista as $l): ?>
          <tr><td><strong><?= e($l['classe']) ?></strong></td><td><?= e($l['res']['professor_nome'] ?? '—') ?></td>
            <td><?= $l['pres'] ?></td><td><?= (int)($l['res']['visitantes'] ?? 0) ?></td><td class="num"><?= e(moeda($l['res']['oferta_total'] ?? 0)) ?></td>
            <td><span class="selo selo-<?= $l['st'][0] ?>"><?= e($l['st'][1]) ?></span></td>
            <td class="acoes-linha">
              <a class="btn btn-claro btn-mini" href="chamada.php?id=<?= $l['classe_id'] ?>&data=<?= e($d) ?><?= $l['st'][0] === 'ok' ? '&auditoria=1' : '' ?>">Abrir</a>
              <?php if ($podeExcluir): ?>
              <form method="post" onsubmit="return confirm('Enviar para a lixeira o lançamento de <?= e($l['classe']) ?> em <?= e(ebd_data_br($d)) ?>? Você poderá restaurar depois.')">
                <?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="classe_id" value="<?= $l['classe_id'] ?>"><input type="hidden" name="data" value="<?= e($d) ?>">
                <button class="btn btn-perigo btn-mini" title="Excluir"><?= $l['st'][0] === 'sem' ? 'Desfazer' : 'Excluir' ?></button></form>
              <?php endif; ?>
            </td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>
  <?php endforeach; ?>

  <?php else: ?>
  <section class="cartao">
    <h2 class="cartao-titulo">Lixeira</h2>
    <p class="sub">Lançamentos excluídos ficam guardados aqui com todas as marcações. Restaure se foi engano.</p>
    <?php if (!$lixeira): ?><p class="sub">A lixeira está vazia.</p><?php endif; ?>
    <div class="tabela-rolagem"><table class="tabela">
      <thead><tr><th>Data da aula</th><th>O que era</th><th>Excluído em</th><th>Por</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($lixeira as $x): ?>
        <tr><td><strong><?= e(ebd_data_br($x['data_aula'])) ?></strong></td><td><?= e($x['resumo']) ?></td>
          <td><?= e(date('d/m/Y H:i', strtotime($x['criado_em']))) ?></td><td><?= e($x['quem'] ?? '') ?></td>
          <td><?php if ($x['restaurado_em']): ?><span class="selo selo-ok">Restaurado</span>
            <?php elseif ($podeExcluir): ?><form method="post"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="restaurar"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
              <button class="btn btn-claro btn-mini">Restaurar</button></form><?php endif; ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
  </section>
  <?php endif; ?>
</main>
<?php ui_nav('lancamentos'); ui_fim(); ?>
