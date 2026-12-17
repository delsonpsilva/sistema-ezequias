<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/** ANIVERSARIANTES (Pacote A · out/2026) - alunos e professores, com parabéns pelo WhatsApp. */
require_once __DIR__ . '/app/extras.php';
ebd_exigir_login();
$u = eu();
$ehProf = $u['nivel'] === 'PROFESSOR';
if (!$ehProf) ebd_exigir_equipe();

$per = in_array($_GET['per'] ?? '', ['semana', 'mes', '30'], true) ? $_GET['per'] : 'semana';
$mes = preg_match('/^\d{4}-\d{2}$/', $_GET['mes'] ?? '') ? $_GET['mes'] : date('Y-m');
$fClasse = $ehProf ? $u['classe_id'] : (int)($_GET['classe'] ?? 0);
if ($per === 'mes') { $de = "$mes-01"; $ate = date('Y-m-t', strtotime($de)); }
elseif ($per === '30') { $de = ebd_hoje(); $ate = date('Y-m-d', strtotime('+30 days')); }
else { $de = ebd_hoje(); $ate = date('Y-m-d', strtotime('+7 days')); }
$lista = aniversariantes($de, $ate, $fClasse);
$meses = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$semData = (int)db_val("SELECT COUNT(*) FROM alunos WHERE status='ATIVO' AND (data_nascimento IS NULL OR data_nascimento < '1900-01-02')", [], 0);

ui_inicio('Aniversariantes', ['body' => 'com-nav']);
ui_topo('Aniversariantes', $per === 'mes' ? ucfirst($meses[(int)substr($mes, 5)]) . ' de ' . substr($mes, 0, 4) : ($per === '30' ? 'Próximos 30 dias' : 'Próximos 7 dias'), $ehProf ? 'minha_classe.php' : 'inicio.php');
?>
<main class="conteudo largo">
  <form class="lista-cab" method="get">
    <div class="filtro-tipos" style="margin:0">
      <?php foreach (['semana' => 'Próximos 7 dias', '30' => 'Próximos 30 dias', 'mes' => 'Mês'] as $k => $r): ?>
        <button name="per" value="<?= $k ?>" class="chip<?= $per === $k ? ' on' : '' ?>"><?= $r ?></button>
      <?php endforeach; ?>
    </div>
    <?php if ($per === 'mes'): ?><input type="month" name="mes" value="<?= e($mes) ?>" class="sel-mini" onchange="this.form.submit()"><?php endif; ?>
    <?php if (!$ehProf): ?>
      <select name="classe" class="sel-mini" onchange="this.form.submit()"><option value="0">Todas as classes</option>
        <?php foreach (ebd_classes_visiveis() as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $fClasse ? 'selected' : '' ?>><?= e($c['nome_classe']) ?></option><?php endforeach; ?></select>
    <?php endif; ?>
  </form>

  <?php if (!$lista): ?><div class="cartao vazio">Nenhum aniversariante neste período.</div><?php endif; ?>
  <div class="aniv-grade">
  <?php foreach ($lista as $a): $hoje = $a['dia'] === ebd_hoje(); $zap = ebd_link_whatsapp($a['whatsapp'] ?: $a['telefone'], aniv_mensagem($a['nome'])); ?>
    <article class="cartao aniv-card<?= $hoje ? ' hoje' : '' ?>">
      <div class="aniv-dia"><b><?= e(date('d', strtotime($a['dia']))) ?></b><small><?= e(mb_substr($meses[(int)date('n', strtotime($a['dia']))], 0, 3)) ?></small></div>
      <div class="aniv-txt">
        <strong><?= e($a['nome']) ?></strong>
        <small><?= $a['tipo'] === 'professor' ? 'Professor(a) · ' : '' ?><?= e($a['classe']) ?> · <?= $a['idade'] ?> anos<?= $hoje ? ' · <b>HOJE! 🎉</b>' : ' · ' . e(ebd_dia_semana($a['dia'])) ?></small>
      </div>
      <?php if ($zap): ?><a class="btn btn-zap btn-mini" href="<?= e($zap) ?>" target="_blank" rel="noopener">Parabéns</a><?php endif; ?>
    </article>
  <?php endforeach; ?>
  </div>
  <?php if (!$ehProf && $semData): ?><p class="sub"><?= $semData ?> aluno(s) ativo(s) sem data de nascimento no cadastro. Complete na ficha de cada aluno para eles aparecerem aqui.</p><?php endif; ?>
</main>
<?php if ($ehProf) ui_nav_professor('aniversariantes'); else ui_nav('aniversariantes'); ui_fim(); ?>
