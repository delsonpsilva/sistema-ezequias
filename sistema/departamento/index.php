<?php require __DIR__ . '/../_ebd/redir.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Painel do departamento
require __DIR__ . '/../_tema/dep_inicio.php';
$qtd = (int)tema_valor("SELECT COUNT(*) FROM tb_departamento_membro WHERE dm_idDepartamento = ?", array($DEPID));
$aniv = tema_linhas("SELECT m.idMembro, MAX(m.mem_nome) mem_nome, MAX(m.mem_foto) mem_foto, MAX(DAY(m.mem_nascimento)) dia, MAX(g.cong_nome) cong_nome
  FROM tb_departamento_membro dm JOIN tb_membro m ON m.idMembro = dm.dm_idMembro
  LEFT JOIN tb_complemento c ON c.comp_idMembro = m.idMembro LEFT JOIN tb_congregacao g ON g.idCongregacao = c.comp_congregacao
  WHERE dm.dm_idDepartamento = ? AND MONTH(m.mem_nascimento) = MONTH(CURDATE()) AND m.mem_status = 1 GROUP BY m.idMembro ORDER BY dia, mem_nome", array($DEPID));
$hoje = 0; foreach ($aniv as $a) if ((int)$a['dia'] === (int)date('j')) $hoje++;
$prox = tema_linhas("SELECT de_titulo evt_titulo, de_data evt_data, de_hora evt_hora, de_local cong_nome FROM tb_departamento_evento
  WHERE de_idDepartamento = ? AND de_data >= CURDATE() ORDER BY de_data, de_hora LIMIT 6", array($DEPID));
$qtdEv = (int)tema_valor("SELECT COUNT(*) FROM tb_departamento_evento WHERE de_idDepartamento = ? AND de_data >= CURDATE()", array($DEPID));
$funcoes = tema_linhas("SELECT dm_funcao, COUNT(*) t FROM tb_departamento_membro WHERE dm_idDepartamento = ? AND dm_funcao <> '' GROUP BY dm_funcao ORDER BY t DESC LIMIT 6", array($DEPID));
$recentes = tema_linhas("SELECT m.mem_nome, m.mem_foto, dm.dm_funcao, dm.dm_create_time FROM tb_departamento_membro dm JOIN tb_membro m ON m.idMembro = dm.dm_idMembro
  WHERE dm.dm_idDepartamento = ? ORDER BY dm.idDepMembro DESC LIMIT 5", array($DEPID));
$mesNome = tema_mes_nome(date('n'));

tema_inicio($DEP['dep_nome']);
include __DIR__ . '/Menu.php';
?>
    <div class="content-wrapper">
      <section class="content tp">
<?php
dep_mostra_aviso();
tema_hero(tema_saudacao() . ', ' . tema_primeiro_nome($nomeUsuario), 'Painel do departamento ' . $DEP['dep_nome'] . ($DEP['dep_descricao'] ? ' — ' . $DEP['dep_descricao'] : '') . '.', array(
  array('membros#adicionar', 'fa-user-plus', 'Adicionar membro'),
  array('agenda#novo', 'fa-calendar-plus-o', 'Novo evento'),
  array('relatorio', 'fa-print', 'Lista para imprimir'),
));
echo '<div class="tp-grid tp-g4">';
tema_kpi('Membros no departamento', tema_numero($qtd), 'fa-users');
tema_kpi("Aniversariantes de $mesNome", tema_numero(count($aniv)), 'fa-birthday-cake', '#d97706', $hoje ? "$hoje fazem aniversário hoje" : 'Nenhum hoje');
tema_kpi('Próximos eventos', tema_numero($qtdEv), 'fa-calendar', '#2563eb', $prox ? 'Próximo: ' . date('d/m', strtotime($prox[0]['evt_data'])) : 'Nenhum marcado');
if (!empty($DEP['dep_idCaixa'])) {
  $cx = (int)$DEP['dep_idCaixa'];
  $sd = (float)tema_valor("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE ent_idCaixa = ?", array($cx)) - (float)tema_valor("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_idCaixa = ?", array($cx));
  tema_kpi('Saldo do caixa', tema_dinheiro($sd), 'fa-money', $sd < 0 ? '#dc2626' : '#059669', 'Caixa próprio do departamento', $sd < 0 ? 'neg' : '');
} else {
  tema_kpi('Funções definidas', tema_numero(count($funcoes)), 'fa-sitemap', '#059669', 'Líder, vice, secretário…');
}
echo '</div>';

tema_titulo('Acesso rápido', 'fa-bolt');
tema_atalhos(array(
  array('membros', 'fa-users', 'Membros', 'Ver, adicionar e remover', ''),
  array('caixa', 'fa-money', 'Caixa', !empty($DEP['dep_idCaixa']) ? 'Entradas e saídas' : 'Ainda não ativado', '#059669'),
  array('agenda', 'fa-calendar', 'Agenda', 'Ensaios, cultos, reuniões', '#2563eb'),
  array('relatorio', 'fa-print', 'Relatório', 'Lista para imprimir', '#475569'),
  array('aniversariantes', 'fa-birthday-cake', 'Aniversariantes', 'Do departamento', '#d97706'),
  array('perfil', 'fa-key', 'Minha senha', 'Trocar a senha', '#7c3aed'),
), __DIR__);

echo '<div class="tp-grid tp-g3">';
tema_card_ini("Aniversariantes de $mesNome", 'fa-birthday-cake', 'aniversariantes', 'Ver todos');
tema_lista_aniversariantes($aniv, 7);
tema_card_fim();
tema_card_ini('Próximos eventos', 'fa-calendar', 'agenda', 'Agenda');
tema_lista_eventos($prox);
tema_card_fim();
tema_card_ini('Entraram por último', 'fa-user-plus', 'membros', 'Ver membros');
if (!$recentes) tema_vazio('Nenhum membro no departamento ainda. Comece adicionando os membros.', 'fa-users');
else {
  echo '<ul class="tp-lista">';
  foreach ($recentes as $r) {
    $f = tema_foto_membro($r['mem_foto']);
    echo '<li><span class="tp-av">' . ($f ? '<img src="' . tema_h($f) . '" alt="" onerror="this.remove()">' : tema_h(tema_iniciais($r['mem_nome']))) . '</span><span class="tp-meio"><strong>'
      . tema_h(mb_convert_case(mb_strtolower($r['mem_nome'], 'UTF-8'), MB_CASE_TITLE, 'UTF-8')) . '</strong><small>' . tema_h($r['dm_funcao'] ?: 'Membro') . ' · desde ' . date('d/m/Y', strtotime($r['dm_create_time'])) . '</small></span></li>';
  }
  echo '</ul>';
}
tema_card_fim();
echo '</div>';
?>
      </section>
    </div>
    <?php include __DIR__ . '/rodape.php'; ?>
<?php tema_fim(); ?>
