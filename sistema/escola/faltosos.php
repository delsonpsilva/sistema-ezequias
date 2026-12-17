<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/**
 * FALTOSOS - alunos com 3 ou mais faltas seguidas nas aulas da própria classe.
 * Contato pelo WhatsApp e registro do acompanhamento (ebd_followup_pastoral).
 */
require_once __DIR__ . '/app/frequencia.php';
ebd_exigir_equipe();
$u = eu();
$classes = ebd_classes_visiveis();
$fClasse = (int)($_GET['classe'] ?? 0);
$minimo = max(2, min(10, (int)($_GET['min'] ?? 3)));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'contato') {
    ebd_csrf_validar();
    $aid = (int)($_POST['aluno_id'] ?? 0);
    $a = db_one('SELECT id, nome_aluno, congregacao_id FROM alunos WHERE id=?', [$aid]);
    if ($a && ebd_pode_congregacao((int)($a['congregacao_id'] ?: 1))) {
        $tipo = in_array($_POST['tipo'] ?? '', ['WhatsApp', 'Ligação', 'Visita', 'Conversa na igreja'], true) ? $_POST['tipo'] : 'WhatsApp';
        $sit  = in_array($_POST['situacao'] ?? '', ['Vai voltar', 'Viajando', 'Doente', 'Trabalho', 'Sem resposta', 'Outro'], true) ? $_POST['situacao'] : 'Outro';
        db_q('INSERT INTO ebd_followup_pastoral (aluno_id, data_contato, tipo_contato, situacao, observacao, usuario_id) VALUES (?,?,?,?,?,?)',
            [$aid, ebd_hoje(), $tipo, $sit, mb_substr(trim((string)($_POST['observacao'] ?? '')), 0, 1000), $u['id']])->close();
        ebd_log('FALTOSOS', 'CONTATO', $a['nome_aluno'] . " ($tipo: $sit)");
        ebd_flash('Contato com ' . $a['nome_aluno'] . ' registrado.');
    }
    ebd_redirecionar('faltosos.php?' . http_build_query(['classe' => $fClasse, 'min' => $minimo]));
}

$escopo = $fClasse ? array_values(array_filter($classes, fn($c) => (int)$c['id'] === $fClasse)) : $classes;
$lista = freq_faltosos($escopo, $minimo);
$ultimosContatos = [];
if ($lista) {
    $ids = implode(',', array_map(fn($l) => (int)$l['aluno_id'], $lista));
    foreach (db_all("SELECT f.aluno_id, f.data_contato, f.tipo_contato, f.situacao, f.observacao, us.nome AS quem
                     FROM ebd_followup_pastoral f LEFT JOIN usuarios us ON us.id=f.usuario_id
                     WHERE f.aluno_id IN ($ids) ORDER BY f.id DESC") as $c)
        if (!isset($ultimosContatos[(int)$c['aluno_id']])) $ultimosContatos[(int)$c['aluno_id']] = $c;
}
$cont = ['atencao' => 0, 'risco' => 0, 'evasao' => 0];
foreach ($lista as $l) $cont[$l['nivel'][0]]++;

ui_inicio('Faltosos', ['body' => 'com-nav']);
ui_topo('Faltosos', count($lista) . ' aluno(s) com ' . $minimo . '+ faltas seguidas', 'inicio.php');
?>
<main class="conteudo largo">
  <?= ebd_flash_mostrar() ?>
  <section class="kpis">
    <div class="kpi kpi-chama"><span class="kpi-ic"><?= ui_icone('alerta') ?></span><div><small>Atenção (3–4 faltas)</small><b><?= $cont['atencao'] ?></b></div></div>
    <div class="kpi kpi-roxo"><span class="kpi-ic"><?= ui_icone('alerta') ?></span><div><small>Risco (5–7 faltas)</small><b><?= $cont['risco'] ?></b></div></div>
    <div class="kpi kpi-azul"><span class="kpi-ic"><?= ui_icone('alunos') ?></span><div><small>Afastados (8+)</small><b><?= $cont['evasao'] ?></b></div></div>
    <div class="kpi kpi-verde"><span class="kpi-ic"><?= ui_icone('check') ?></span><div><small>Já contatados</small><b><?= count(array_filter($lista, fn($l) => $l['contato'])) ?></b></div></div>
  </section>

  <form class="lista-cab" method="get">
    <select name="classe" class="sel-mini" onchange="this.form.submit()"><option value="0">Todas as classes</option>
      <?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $fClasse ? 'selected' : '' ?>><?= e($c['nome_classe']) ?></option><?php endforeach; ?></select>
    <select name="min" class="sel-mini" onchange="this.form.submit()">
      <?php foreach ([2, 3, 4, 5, 8] as $m): ?><option value="<?= $m ?>" <?= $m === $minimo ? 'selected' : '' ?>><?= $m ?>+ faltas seguidas</option><?php endforeach; ?></select>
  </form>

  <?php if (!$lista): ?>
    <div class="cartao vazio-ok"><?= ui_icone('check') ?><p>Nenhum aluno com <?= $minimo ?> ou mais faltas seguidas. Glória a Deus!</p></div>
  <?php endif; ?>

  <div class="faltosos">
  <?php foreach ($lista as $l):
      $primeiro = mb_convert_case(mb_strtolower(explode(' ', trim($l['nome_aluno']))[0]), MB_CASE_TITLE);
      $msg = "Paz do Senhor, $primeiro! Sentimos sua falta na Escola Bíblica Dominical, na classe {$l['classe']}. Está tudo bem? Estamos orando por você e esperamos você no próximo domingo! 🙏";
      $zap = ebd_link_whatsapp($l['whatsapp'] ?: $l['telefone'], $msg);
      $uc = $ultimosContatos[(int)$l['aluno_id']] ?? null; ?>
    <article class="cartao faltoso nivel-<?= $l['nivel'][0] ?>">
      <div class="fa-topo">
        <span class="avatar"><?= e(mb_strtoupper(mb_substr($l['nome_aluno'], 0, 1))) ?></span>
        <div class="fa-nome"><a href="aluno.php?id=<?= (int)$l['aluno_id'] ?>"><strong><?= e($l['nome_aluno']) ?></strong></a>
          <small><?= e($l['classe']) ?> · última presença: <?= $l['ultima'] ? e(ebd_data_br($l['ultima'])) : 'nunca' ?></small></div>
        <div class="fa-num"><b><?= $l['seguidas'] ?></b><span>faltas</span></div>
      </div>
      <span class="selo selo-<?= $l['nivel'][0] === 'atencao' ? 'and' : ($l['nivel'][0] === 'risco' ? 'pend' : 'sem') ?>"><?= e($l['nivel'][1]) ?></span>
      <?php if ($uc): ?><p class="fa-contato">Último contato <?= e(ebd_data_br($uc['data_contato'])) ?> · <?= e($uc['tipo_contato']) ?> · <strong><?= e($uc['situacao']) ?></strong><?= $uc['quem'] ? ' · ' . e($uc['quem']) : '' ?><?= $uc['observacao'] ? '<br><em>' . e($uc['observacao']) . '</em>' : '' ?></p><?php endif; ?>
      <div class="fa-acoes">
        <?php if ($zap): ?><a class="btn btn-zap btn-mini" href="<?= e($zap) ?>" target="_blank" rel="noopener">Mandar WhatsApp</a>
        <?php else: ?><span class="sub">Sem WhatsApp cadastrado · <a href="aluno.php?id=<?= (int)$l['aluno_id'] ?>">cadastrar</a></span><?php endif; ?>
        <details class="fa-registro"><summary class="btn btn-claro btn-mini">Registrar contato</summary>
          <form method="post" class="fa-form"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="contato"><input type="hidden" name="aluno_id" value="<?= (int)$l['aluno_id'] ?>">
            <div class="grade2">
              <label class="campo"><span>Como</span><select name="tipo"><option>WhatsApp</option><option>Ligação</option><option>Visita</option><option>Conversa na igreja</option></select></label>
              <label class="campo"><span>Situação</span><select name="situacao"><option>Vai voltar</option><option>Viajando</option><option>Doente</option><option>Trabalho</option><option>Sem resposta</option><option>Outro</option></select></label>
            </div>
            <label class="campo"><span>Observação</span><input name="observacao" maxlength="1000" placeholder="Opcional"></label>
            <button class="btn btn-primario btn-bloco">Salvar contato</button>
          </form></details>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
</main>
<?php ui_nav('faltosos'); ui_fim(); ?>
