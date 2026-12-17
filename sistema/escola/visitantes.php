<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/** VISITANTES (Pacote A · out/2026) - quem visitou, boas-vindas pelo WhatsApp e "tornar aluno". */
require_once __DIR__ . '/app/extras.php';
ebd_exigir_equipe();
$u = eu();
$classes = ebd_classes_visiveis();
$ids = array_map(fn($c) => (int)$c['id'], $classes) ?: [0];
$in = implode(',', $ids);
$nomeClasse = array_column($classes, 'nome_classe', 'id');
[$anoA, $triA] = ebd_trimestre_atual();
$per = in_array($_GET['per'] ?? '', ['30', 'tri', 'ano'], true) ? $_GET['per'] : '30';
$de = $per === 'ano' ? date('Y-01-01') : ($per === 'tri' ? ebd_trimestre_inicio($anoA, $triA) : date('Y-m-d', strtotime('-30 days')));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ebd_csrf_validar();
    $v = db_one("SELECT * FROM ebd_visitantes WHERE id=? AND classe_id IN ($in)", [(int)($_POST['id'] ?? 0)]);
    try {
        if (!$v) throw new RuntimeException('Visitante não encontrado.');
        $acao = (string)($_POST['acao'] ?? '');
        if ($acao === 'contato') {
            db_q('UPDATE ebd_visitantes SET contato_em=NOW() WHERE id=?', [(int)$v['id']])->close();
            ebd_flash('Contato com ' . $v['nome'] . ' marcado como feito.');
        } elseif ($acao === 'tornar_aluno') {
            if ($v['aluno_id']) throw new RuntimeException('Este visitante já virou aluno.');
            $classe = (int)($_POST['classe_id'] ?? $v['classe_id']);
            if (!in_array($classe, $ids, true)) throw new RuntimeException('Classe não permitida.');
            $congId = (int)db_val('SELECT congregacao_id FROM classes WHERE id=?', [$classe], 1);
            $conn->begin_transaction();
            db_q("INSERT INTO alunos (nome_aluno, classe_id, congregacao_id, status, whatsapp, observacoes_secretaria) VALUES (?,?,?,'ATIVO',?,?)",
                [$v['nome'], $classe, $congId, (string)$v['telefone'], 'Veio como visitante em ' . ebd_data_br($v['data_aula']) . ($v['convidado_por'] ? ', convidado(a) por ' . $v['convidado_por'] : '') . '.'])->close();
            $aid = (int)$conn->insert_id;
            db_q('UPDATE alunos SET codigo_ebd=? WHERE id=?', [sprintf('EBD-%d-%05d', (int)date('Y'), $aid), $aid])->close();
            db_q("INSERT INTO matriculas_trimestrais (aluno_id, classe_id, ano, trimestre, status) VALUES (?,?,?,?,'MATRICULADO') ON DUPLICATE KEY UPDATE status='MATRICULADO'", [$aid, $classe, $anoA, $triA])->close();
            db_q('UPDATE ebd_visitantes SET aluno_id=? WHERE id=?', [$aid, (int)$v['id']])->close();
            $conn->commit();
            if (!empty($v['id_membro'])) {   // veio do cadastro da igreja: a ficha já nasce ligada ao membro
                try { require_once __DIR__ . '/app/integracao_igreja.php'; ig_ligar($aid, (int)$v['id_membro'], 'ligar_visitante'); } catch (Throwable $e) { error_log('visitantes ig_ligar: ' . $e->getMessage()); }
            }
            ebd_log('VISITANTES', 'TORNAR_ALUNO', $v['nome'] . ' -> ' . ($nomeClasse[$classe] ?? ''));
            ebd_flash($v['nome'] . ' agora é aluno(a) de ' . ($nomeClasse[$classe] ?? '') . '. Complete o cadastro na ficha.');
            ebd_redirecionar('aluno.php?id=' . $aid);
        }
    } catch (Throwable $e) { try { $conn->rollback(); } catch (Throwable $x) {} ebd_flash($e->getMessage(), 'erro'); }
    ebd_redirecionar('visitantes.php?per=' . $per);
}

$lista = db_all("SELECT v.*, us.nome AS quem FROM ebd_visitantes v LEFT JOIN usuarios us ON us.id=v.usuario_id
                 WHERE v.classe_id IN ($in) AND v.data_aula >= ? ORDER BY v.data_aula DESC, v.id DESC", [$de]);
$totalNum = (int)db_val("SELECT COALESCE(SUM(visitantes),0) FROM resumo_classe WHERE classe_id IN ($in) AND data_aula >= ?", [$de], 0);
$convertidos = count(array_filter($lista, fn($v) => $v['aluno_id']));

ui_inicio('Visitantes', ['body' => 'com-nav']);
ui_topo('Visitantes', count($lista) . ' com nome · ' . $totalNum . ' no total', 'inicio.php');
?>
<main class="conteudo largo">
  <?= ebd_flash_mostrar() ?>
  <section class="kpis">
    <div class="kpi kpi-roxo"><span class="kpi-ic"><?= ui_icone('visitantes') ?></span><div><small>Visitantes (contagem)</small><b><?= $totalNum ?></b><span class="kpi-sub">soma das chamadas</span></div></div>
    <div class="kpi kpi-azul"><span class="kpi-ic"><?= ui_icone('alunos') ?></span><div><small>Registrados com nome</small><b><?= count($lista) ?></b></div></div>
    <div class="kpi kpi-verde"><span class="kpi-ic"><?= ui_icone('check') ?></span><div><small>Viraram alunos</small><b><?= $convertidos ?></b></div></div>
    <div class="kpi kpi-chama"><span class="kpi-ic"><?= ui_icone('alerta') ?></span><div><small>Sem contato ainda</small><b><?= count(array_filter($lista, fn($v) => !$v['contato_em'] && !$v['aluno_id'])) ?></b></div></div>
  </section>
  <form class="lista-cab" method="get"><div class="filtro-tipos" style="margin:0">
    <?php foreach (['30' => 'Últimos 30 dias', 'tri' => 'Trimestre', 'ano' => 'Ano'] as $k => $r): ?><button name="per" value="<?= $k ?>" class="chip<?= $per === $k ? ' on' : '' ?>"><?= $r ?></button><?php endforeach; ?>
  </div></form>
  <?php if (!$lista): ?><div class="cartao vazio">Nenhum visitante registrado com nome neste período. Na chamada, use “+ Registrar visitante com nome”.</div><?php endif; ?>
  <div class="faltosos">
  <?php foreach ($lista as $v): $zap = ebd_link_whatsapp($v['telefone'], visitante_mensagem($v['nome'])); ?>
    <article class="cartao faltoso <?= $v['aluno_id'] ? 'virou-aluno' : '' ?>">
      <div class="fa-topo"><span class="avatar"><?= e(mb_substr($v['nome'], 0, 1)) ?></span>
        <div class="fa-nome"><strong><?= e($v['nome']) ?></strong><?= !empty($v['id_membro']) ? ' <em class="selo selo-ok">membro da igreja nº ' . (int)$v['id_membro'] . '</em>' : '' ?>
          <small><?= e(ebd_data_br($v['data_aula'])) ?> · <?= e($nomeClasse[(int)$v['classe_id']] ?? '') ?><?= $v['convidado_por'] ? ' · convidado(a) por ' . e($v['convidado_por']) : '' ?></small></div></div>
      <?php if ($v['aluno_id']): ?><span class="selo selo-ok">Virou aluno(a)</span> <a href="aluno.php?id=<?= (int)$v['aluno_id'] ?>">abrir ficha</a>
      <?php else: ?>
        <?php if ($v['contato_em']): ?><span class="selo selo-ok">Contato feito em <?= e(date('d/m', strtotime($v['contato_em']))) ?></span><?php endif; ?>
        <div class="fa-acoes">
          <?php if ($zap): ?><a class="btn btn-zap btn-mini" href="<?= e($zap) ?>" target="_blank" rel="noopener">Boas-vindas no WhatsApp</a><?php else: ?><span class="sub">Sem telefone</span><?php endif; ?>
          <?php if (!$v['contato_em']): ?><form method="post"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="contato"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>"><button class="btn btn-claro btn-mini">Marcar contato feito</button></form><?php endif; ?>
          <details class="fa-registro"><summary class="btn btn-primario btn-mini">Tornar aluno</summary>
            <form method="post" class="fa-form linha-form" onsubmit="return confirm('Cadastrar <?= e(addslashes($v['nome'])) ?> como aluno e matricular no trimestre atual?')"><?= ebd_csrf_campo() ?>
              <input type="hidden" name="acao" value="tornar_aluno"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
              <select name="classe_id"><?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === (int)$v['classe_id'] ? 'selected' : '' ?>><?= e($c['nome_classe']) ?></option><?php endforeach; ?></select>
              <button class="btn btn-primario btn-mini">Cadastrar e matricular</button></form></details>
        </div>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  </div>
</main>
<?php ui_nav('visitantes'); ui_fim(); ?>
