<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Aniversariantes do departamento (mês escolhido)
require __DIR__ . '/../_tema/dep_inicio.php';
$mes = max(1, min(12, (int)($_GET['mes'] ?? date('n'))));
$l = tema_linhas("SELECT m.idMembro, MAX(m.mem_nome) mem_nome, MAX(m.mem_foto) mem_foto, MAX(DAY(m.mem_nascimento)) dia, MAX(dm.dm_funcao) cong_nome
  FROM tb_departamento_membro dm JOIN tb_membro m ON m.idMembro = dm.dm_idMembro
  WHERE dm.dm_idDepartamento = ? AND MONTH(m.mem_nascimento) = ? AND m.mem_status = 1 GROUP BY m.idMembro ORDER BY dia, mem_nome", array($DEPID, $mes));
tema_inicio('Aniversariantes · ' . $DEP['dep_nome']);
include __DIR__ . '/Menu.php';
?>
    <div class="content-wrapper">
      <section class="content-header"><h1>Aniversariantes <small><?= tema_h($DEP['dep_nome']) ?></small></h1></section>
      <section class="content tp">
        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:16px">
          <?php for ($i = 1; $i <= 12; $i++) echo '<a class="btn ' . ($i === $mes ? 'btn-primary' : 'btn-default') . ' btn-sm" href="?mes=' . $i . '">' . ucfirst(tema_mes_nome($i, true)) . '</a>'; ?>
        </div>
        <?php tema_card_ini('Aniversariantes de ' . tema_mes_nome($mes), 'fa-birthday-cake');
        if (!$l) tema_vazio('Nenhum aniversariante do departamento neste mês.', 'fa-birthday-cake');
        else {
          echo '<ul class="tp-lista">';
          foreach ($l as $r) {
            $f = tema_foto_membro($r['mem_foto']);
            echo '<li><span class="tp-dia">' . str_pad((int)$r['dia'], 2, '0', STR_PAD_LEFT) . '<small>' . tema_mes_nome($mes, true) . '</small></span><span class="tp-av">'
              . ($f ? '<img src="' . tema_h($f) . '" alt="" onerror="this.remove()">' : tema_h(tema_iniciais($r['mem_nome']))) . '</span><span class="tp-meio"><strong>'
              . tema_h(mb_convert_case(mb_strtolower($r['mem_nome'], 'UTF-8'), MB_CASE_TITLE, 'UTF-8'))
              . (($mes === (int)date('n') && (int)$r['dia'] === (int)date('j')) ? ' <span class="tp-hoje">hoje</span>' : '') . '</strong><small>' . tema_h($r['cong_nome'] ?: 'Membro') . '</small></span></li>';
          }
          echo '</ul>';
        }
        tema_card_fim(); ?>
      </section>
    </div>
    <?php include __DIR__ . '/rodape.php'; ?>
<?php tema_fim(); ?>
