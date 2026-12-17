<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Agenda do departamento
require __DIR__ . '/../_tema/dep_inicio.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!dep_token_ok()) { dep_aviso('A página expirou. Tente de novo.', 'erro'); dep_volta('agenda'); }
  $acao = $_POST['acao'] ?? '';
  if ($acao === 'novo') {
    $tit = mb_substr(trim($_POST['titulo'] ?? ''), 0, 200); $data = $_POST['data'] ?? '';
    $d = DateTime::createFromFormat('Y-m-d', $data);
    if ($tit === '' || !$d) { dep_aviso('Informe o título e a data do evento.', 'erro'); dep_volta('agenda#novo'); }
    dep_exec("INSERT INTO tb_departamento_evento (de_idDepartamento, de_titulo, de_data, de_hora, de_local, de_descricao, de_idUsuario) VALUES (?,?,?,?,?,?,?)",
      array($DEPID, $tit, $d->format('Y-m-d'), mb_substr(trim($_POST['hora'] ?? ''), 0, 10), mb_substr(trim($_POST['local'] ?? ''), 0, 200), mb_substr(trim($_POST['descricao'] ?? ''), 0, 1000), $idUser));
    dep_aviso('Evento marcado na agenda.');
  } elseif ($acao === 'excluir') {
    dep_exec("DELETE FROM tb_departamento_evento WHERE idDepEvento = ? AND de_idDepartamento = ?", array((int)($_POST['id'] ?? 0), $DEPID));
    dep_aviso('Evento excluído.');
  }
  dep_volta('agenda');
}
$prox = tema_linhas("SELECT * FROM tb_departamento_evento WHERE de_idDepartamento = ? AND de_data >= CURDATE() ORDER BY de_data, de_hora", array($DEPID));
$pass = tema_linhas("SELECT * FROM tb_departamento_evento WHERE de_idDepartamento = ? AND de_data < CURDATE() ORDER BY de_data DESC LIMIT 20", array($DEPID));
tema_inicio('Agenda · ' . $DEP['dep_nome']);
include __DIR__ . '/Menu.php';
function dep_ev_linha($e, $apagar) {
  $t = strtotime($e['de_data']);
  echo '<li><span class="tp-dia">' . date('d', $t) . '<small>' . tema_mes_nome(date('n', $t), true) . '</small></span><span class="tp-meio"><strong>' . tema_h($e['de_titulo']) . '</strong><small>'
    . tema_h(implode(' · ', array_filter(array(ucfirst(array('domingo','segunda','terça','quarta','quinta','sexta','sábado')[(int)date('w', $t)]) . ', ' . date('d/m/Y', $t), $e['de_hora'], $e['de_local'])))) . '</small>'
    . ($e['de_descricao'] ? '<small style="display:block;color:var(--texto2)">' . nl2br(tema_h($e['de_descricao'])) . '</small>' : '') . '</span>';
  if ($apagar) echo '<form method="post" onsubmit="return confirm(\'Excluir este evento?\')">' . dep_token_campo() . '<input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="' . (int)$e['idDepEvento'] . '"><button class="btn btn-default btn-xs" title="Excluir"><i class="fa fa-trash"></i></button></form>';
  echo '</li>';
}
?>
    <div class="content-wrapper">
      <section class="content-header"><h1>Agenda <small><?= tema_h($DEP['dep_nome']) ?></small></h1></section>
      <section class="content tp">
        <?php dep_mostra_aviso(); ?>
        <div class="tp-grid tp-g21">
          <div>
          <?php tema_card_ini('Próximos eventos', 'fa-calendar');
            if (!$prox) tema_vazio('Nenhum evento marcado. Use o formulário ao lado.', 'fa-calendar');
            else { echo '<ul class="tp-lista">'; foreach ($prox as $e) dep_ev_linha($e, true); echo '</ul>'; }
          tema_card_fim(); ?>
          <div style="height:22px"></div>
          <?php if ($pass) { tema_card_ini('Eventos que já aconteceram', 'fa-history'); echo '<ul class="tp-lista">'; foreach ($pass as $e) dep_ev_linha($e, true); echo '</ul>'; tema_card_fim(); } ?>
          </div>
          <div id="novo">
          <?php tema_card_ini('Novo evento', 'fa-calendar-plus-o'); ?>
            <form method="post"><?= dep_token_campo() ?><input type="hidden" name="acao" value="novo">
              <div class="form-group"><label>Título</label><input name="titulo" class="form-control" required maxlength="200" placeholder="Ex.: Ensaio, culto de jovens, reunião"></div>
              <div class="row">
                <div class="col-xs-7 form-group"><label>Data</label><input name="data" type="date" class="form-control" required value="<?= date('Y-m-d') ?>"></div>
                <div class="col-xs-5 form-group"><label>Hora</label><input name="hora" type="time" class="form-control"></div>
              </div>
              <div class="form-group"><label>Local</label><input name="local" class="form-control" maxlength="200" placeholder="Ex.: Templo Sede"></div>
              <div class="form-group"><label>Observações</label><textarea name="descricao" class="form-control" rows="3" maxlength="1000"></textarea></div>
              <button class="btn btn-primary btn-block"><i class="fa fa-check"></i> Marcar na agenda</button>
            </form>
          <?php tema_card_fim(); ?>
          </div>
        </div>
      </section>
    </div>
    <?php include __DIR__ . '/rodape.php'; ?>
<?php tema_fim(); ?>
