<?php
/**
 * MINHA CLASSE (Pacote A · out/2026) - a casa do professor.
 * Chamada do domingo, frequência dos alunos, faltosos e aniversariantes da classe.
 * A equipe também pode abrir: minha_classe.php?classe=ID
 */
require_once __DIR__ . '/app/chamada_regras.php';
require_once __DIR__ . '/app/extras.php';
ebd_exigir_login();
$u = eu();
$ehProf = $u['nivel'] === 'PROFESSOR';
$classeId = $ehProf ? $u['classe_id'] : (int)($_GET['classe'] ?? 0);
if (!$ehProf) {
    ebd_exigir_equipe();
    $vis = array_map(fn($c) => (int)$c['id'], ebd_classes_visiveis());
    if (!in_array($classeId, $vis, true)) $classeId = $vis[0] ?? 0;
}
if (!$classeId) ebd_tela_aviso('Classe não definida', 'Seu usuário ainda não tem uma classe vinculada. Fale com a secretaria.', '🏷️');
$classe = db_one('SELECT c.*, g.nome_congregacao FROM classes c LEFT JOIN congregacoes g ON g.id=c.congregacao_id WHERE c.id=?', [$classeId]);
if (!$classe) ebd_tela_aviso('Classe não encontrada', 'Fale com a secretaria.');
$classeArr = [['id' => $classeId, 'nome_classe' => $classe['nome_classe'], 'congregacao_id' => $classe['congregacao_id'], 'nome_congregacao' => $classe['nome_congregacao']]];

$hoje = ebd_hoje();
$ehDomingo = (bool)ebd_dia_de_aula((int)($classe['congregacao_id'] ?: 1), $hoje);   // domingo ou data especial
[$ano, $tri] = ebd_trimestre_atual();
$freq = freq_por_aluno([$classeId], ebd_trimestre_inicio($ano, $tri), $hoje);
$alunos = db_all("SELECT a.id, a.nome_aluno, a.whatsapp, a.telefone FROM matriculas_trimestrais m JOIN alunos a ON a.id=m.aluno_id
                  WHERE m.classe_id=? AND m.ano=? AND m.trimestre=? AND a.status='ATIVO' ORDER BY a.nome_aluno", [$classeId, $ano, $tri]);
$somaPos = 0; $somaPres = 0;
foreach ($alunos as $a) { $somaPos += $freq[(int)$a['id']]['pos'] ?? 0; $somaPres += $freq[(int)$a['id']]['pres'] ?? 0; }
$freqClasse = $somaPos ? round($somaPres / $somaPos * 100) : 0;
$faltosos = freq_faltosos($classeArr, 3);
$aniv = aniversariantes($hoje, date('Y-m-d', strtotime('+30 days')), $classeId);
$ultimas = db_all('SELECT r.data_aula, r.professor_nome, r.visitantes, r.oferta_total,
                     (SELECT COUNT(*) FROM registros_presenca p WHERE p.classe_id=r.classe_id AND p.data_aula=r.data_aula AND p.presente=1) AS pres
                   FROM resumo_classe r WHERE r.classe_id=? AND r.data_aula <= CURDATE() ORDER BY r.data_aula DESC LIMIT 6', [$classeId]);
$finalHoje = $ehDomingo ? chamada_finalizada_simples($classeId, $hoje) : null;
function chamada_finalizada_simples(int $c, string $d): ?array { return db_one('SELECT * FROM ebd_chamada_finalizadas WHERE classe_id=? AND data_aula=?', [$c, $d]); }
$meses = ['', 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
$domLicao = $ehDomingo ? $hoje : ebd_proximo_domingo();
$licao = licao_do_dia($classeId, $domLicao);
$primeiro = explode(' ', trim($u['nome']))[0] ?: 'Professor';

ui_inicio('Minha classe', ['body' => 'com-nav']);
ui_topo($classe['nome_classe'], $classe['nome_congregacao'] ?? 'Escola Bíblica Dominical', $ehProf ? null : 'inicio.php',
    $ehProf ? '<a class="topo-acao" href="logout.php">Sair</a>' : '');
?>
<main class="conteudo largo">
  <section class="hero hero-prof">
    <div class="hero-txt">
      <small>Paz do Senhor!</small>
      <h1>Classe <?= e(mb_convert_case(mb_strtolower($classe['nome_classe']), MB_CASE_TITLE)) ?></h1>
      <p><?= $tri ?>º trimestre de <?= $ano ?> · <?= count($alunos) ?> aluno(s)</p>
      <?php if ($licao): ?><p class="hero-licao">📖 <?= $ehDomingo ? 'Hoje' : 'Domingo' ?>: <b><?= e(licao_rotulo($licao)) ?></b></p><?php endif; ?>
    </div>
    <div class="hero-acoes" style="display:flex">
      <?php if ($ehDomingo): ?>
        <a class="btn btn-chama" href="chamada.php<?= $ehProf ? '' : '?id=' . $classeId . '&data=' . $hoje ?>"><?= ui_icone('chamada') ?><?= $finalHoje ? 'Ver chamada de hoje' : 'Fazer a chamada de hoje' ?></a>
      <?php else: ?>
        <span class="btn btn-vidro"><?= ui_icone('calendario') ?>Próxima aula: domingo, <?= e(date('d/m', strtotime(ebd_proximo_domingo()))) ?></span>
      <?php endif; ?>
    </div>
  </section>

  <section class="kpis">
    <div class="kpi kpi-verde"><span class="kpi-ic"><?= ui_icone('presentes') ?></span><div><small>Frequência no trimestre</small><b><?= $freqClasse ?>%</b><div class="barra"><i style="width:<?= $freqClasse ?>%"></i></div></div></div>
    <div class="kpi kpi-azul"><span class="kpi-ic"><?= ui_icone('calendario') ?></span><div><small>Último domingo</small><b><?= $ultimas ? (int)$ultimas[0]['pres'] : 0 ?></b><span class="kpi-sub"><?= $ultimas ? 'presentes em ' . e(date('d/m', strtotime($ultimas[0]['data_aula']))) : 'sem chamadas' ?></span></div></div>
    <div class="kpi kpi-chama"><span class="kpi-ic"><?= ui_icone('alerta') ?></span><div><small>Faltando</small><b><?= count($faltosos) ?></b><span class="kpi-sub">3+ domingos seguidos</span></div></div>
    <div class="kpi kpi-roxo"><span class="kpi-ic">🎂</span><div><small>Aniversários</small><b><?= count($aniv) ?></b><span class="kpi-sub">próximos 30 dias</span></div></div>
  </section>

  <div class="painel-grade">
    <div class="col-principal">
      <section class="cartao">
        <h2 class="cartao-titulo">Meus alunos · frequência no <?= $tri ?>º trimestre</h2>
        <?php if (!$alunos): ?><p class="sub">Nenhum aluno matriculado neste trimestre. Fale com a secretaria.</p><?php endif; ?>
        <ul class="lista-pessoas grade-cartoes">
          <?php foreach ($alunos as $a): $f = $freq[(int)$a['id']] ?? ['pres' => 0, 'pos' => 0, 'freq' => 0]; $pc = $f['pos'] ? $f['freq'] : null; ?>
            <li><div class="lp-link"><span class="avatar"><?= e(mb_strtoupper(mb_substr($a['nome_aluno'], 0, 1))) ?></span>
              <span class="lp-nome"><?= e($a['nome_aluno']) ?><small><?= $f['pres'] ?> de <?= $f['pos'] ?> aulas</small></span>
              <span class="pct pct-<?= $pc === null ? 'and' : ($pc >= 75 ? 'ok' : ($pc >= 50 ? 'and' : 'pend')) ?>"><?= $pc === null ? '—' : $pc . '%' ?></span></div></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <section class="cartao">
        <h2 class="cartao-titulo">Últimas chamadas</h2>
        <div class="tabela-rolagem"><table class="tabela">
          <thead><tr><th>Data</th><th>Professor(a)</th><th>Presentes</th><th>Visit.</th><th>Oferta</th></tr></thead>
          <tbody><?php foreach ($ultimas as $l): ?><tr><td><strong><?= e(ebd_data_br($l['data_aula'])) ?></strong></td><td><?= e($l['professor_nome'] ?: '—') ?></td><td><?= (int)$l['pres'] ?></td><td><?= (int)$l['visitantes'] ?></td><td class="num">R$ <?= e(number_format((float)$l['oferta_total'], 2, ',', '.')) ?></td></tr><?php endforeach; ?></tbody>
        </table></div>
      </section>
    </div>
    <div class="col-lateral">
      <section class="cartao">
        <h2 class="cartao-titulo">Quem está faltando</h2>
        <?php if (!$faltosos): ?><div class="vazio-ok"><?= ui_icone('check') ?><p>Ninguém com 3 faltas seguidas. Glória a Deus!</p></div><?php endif; ?>
        <ul class="linhas-info">
        <?php foreach ($faltosos as $fa):
            $pn = mb_convert_case(mb_strtolower(explode(' ', $fa['nome_aluno'])[0]), MB_CASE_TITLE);
            $zap = ebd_link_whatsapp($fa['whatsapp'] ?: $fa['telefone'], "Paz do Senhor, $pn! Aqui é da sua classe na EBD. Sentimos sua falta! Está tudo bem? Estamos orando por você e te esperando no domingo. 🙏"); ?>
          <li><span><?= e($fa['nome_aluno']) ?> <small>· <?= $fa['seguidas'] ?> faltas</small></span>
            <?= $zap ? '<a class="btn btn-zap btn-mini" target="_blank" rel="noopener" href="' . e($zap) . '">WhatsApp</a>' : '<small class="m-n">sem telefone</small>' ?></li>
        <?php endforeach; ?>
        </ul>
      </section>
      <section class="cartao">
        <h2 class="cartao-titulo">🎂 Aniversariantes</h2>
        <?php if (!$aniv): ?><p class="sub">Nenhum nos próximos 30 dias.</p><?php endif; ?>
        <ul class="linhas-info">
        <?php foreach ($aniv as $an): $zap = ebd_link_whatsapp($an['whatsapp'] ?: $an['telefone'], aniv_mensagem($an['nome'])); ?>
          <li><span><?= e($an['nome']) ?> <small>· <?= e(date('d', strtotime($an['dia']))) ?>/<?= e($meses[(int)date('n', strtotime($an['dia']))]) ?><?= $an['dia'] === $hoje ? ' · HOJE 🎉' : '' ?></small></span>
            <?= $zap ? '<a class="btn btn-zap btn-mini" target="_blank" rel="noopener" href="' . e($zap) . '">Parabéns</a>' : '' ?></li>
        <?php endforeach; ?>
        </ul>
      </section>
    </div>
  </div>
</main>
<?php if ($ehProf) ui_nav_professor('classe'); else ui_nav('turmas'); ui_fim(); ?>
