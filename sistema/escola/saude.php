<?php
/**
 * SAÚDE DO SISTEMA (só ADMIN · out/2026)
 * Prova que nenhum dado se perdeu (contagem por trimestre, desde o início)
 * e aponta o que precisa de atenção. Só leitura: não altera nada.
 */
require_once __DIR__ . '/app/nucleo.php';
ebd_require_nivel(['ADMIN']);

$porTri = db_all("SELECT YEAR(data_aula) ano, QUARTER(data_aula) tri,
                    COUNT(DISTINCT classe_id, data_aula) chamadas, COUNT(*) marcacoes, SUM(presente=1) presencas,
                    COUNT(DISTINCT data_aula) dias, MIN(data_aula) primeira, MAX(data_aula) ultima
                  FROM registros_presenca GROUP BY YEAR(data_aula), QUARTER(data_aula) ORDER BY ano, tri");
$resumos = [];
foreach (db_all("SELECT YEAR(data_aula) ano, QUARTER(data_aula) tri, COUNT(*) n, SUM(oferta_total) oferta, SUM(visitantes) visit FROM resumo_classe GROUP BY 1,2") as $r)
    $resumos[$r['ano'] . '-' . $r['tri']] = $r;
$mats = [];
foreach (db_all('SELECT ano, trimestre, COUNT(*) n FROM matriculas_trimestrais GROUP BY 1,2') as $r) $mats[$r['ano'] . '-' . $r['trimestre']] = (int)$r['n'];

[$anoA, $triA] = ebd_trimestre_atual();
$checks = [
    ['Presença duplicada (mesmo aluno, classe e dia)', (int)db_val('SELECT COUNT(*) FROM (SELECT 1 FROM registros_presenca GROUP BY aluno_id, classe_id, data_aula HAVING COUNT(*)>1) x', [], 0), 'erro', 'Deve ser 0. A trava do banco impede novas duplicatas.'],
    ['Presenças de alunos que não existem mais', (int)db_val('SELECT COUNT(*) FROM registros_presenca r LEFT JOIN alunos a ON a.id=r.aluno_id WHERE a.id IS NULL', [], 0), 'aviso', 'Marcações antigas de alunos apagados. Não afetam os relatórios por aluno.'],
    ['Presenças de classes que não existem mais', (int)db_val('SELECT COUNT(*) FROM registros_presenca r LEFT JOIN classes c ON c.id=r.classe_id WHERE c.id IS NULL', [], 0), 'aviso', 'Classes apagadas no sistema antigo.'],
    ['Resumos duplicados (mesma classe e dia)', (int)db_val('SELECT COUNT(*) FROM (SELECT 1 FROM resumo_classe GROUP BY classe_id, data_aula HAVING COUNT(*)>1) x', [], 0), 'aviso', 'Os relatórios usam o mais recente.'],
    ['Alunos ativos sem turma no trimestre atual', (int)db_val("SELECT COUNT(*) FROM alunos a WHERE a.status='ATIVO' AND NOT EXISTS (SELECT 1 FROM matriculas_trimestrais m WHERE m.aluno_id=a.id AND m.ano=? AND m.trimestre=?)", [$anoA, $triA], 0), 'info', 'Veja em Turmas → Adicionar.'],
    ['Alunos ativos sem data de nascimento', (int)db_val("SELECT COUNT(*) FROM alunos WHERE status='ATIVO' AND (data_nascimento IS NULL OR data_nascimento < '1900-01-02')", [], 0), 'info', 'Sem a data, não aparecem nos aniversariantes.'],
    ['Alunos ativos sem WhatsApp', (int)db_val("SELECT COUNT(*) FROM alunos WHERE status='ATIVO' AND COALESCE(whatsapp,'')='' AND COALESCE(telefone,'')=''", [], 0), 'info', 'Sem o número, não dá para mandar mensagem aos faltosos.'],
    ['Acessos com senha antiga sem proteção', (int)db_val("SELECT COUNT(*) FROM usuarios WHERE senha NOT LIKE '\$2y\$%' AND senha NOT LIKE '\$argon%'", [], 0), 'aviso', 'Defina senha nova em Usuários.'],
];
$bkps = glob(__DIR__ . '/backups/auto/ebd_*.sql.gz') ?: [];
rsort($bkps);
$ultimoBkp = $bkps ? filemtime($bkps[0]) : 0;
$tabelasBkp = array_column(db_all("SELECT table_name AS t FROM information_schema.tables WHERE table_schema=DATABASE() AND (table_name LIKE '%\\_bkp\\_%' OR table_name LIKE 'usuarios\\_backup%')"), 't');

ui_inicio('Saúde do sistema', ['body' => 'com-nav']);
ui_topo('Saúde do sistema', 'Conferência dos dados · só leitura', 'inicio.php');
?>
<main class="conteudo largo">
  <section class="cartao">
    <h2 class="cartao-titulo">Todas as chamadas, trimestre a trimestre</h2>
    <p class="sub">Contagem direta do banco de dados. As páginas antigas que saíram do sistema não guardavam dados: tudo continua aqui.</p>
    <div class="tabela-rolagem"><table class="tabela">
      <thead><tr><th>Trimestre</th><th>Dias de aula</th><th>Chamadas (classe × dia)</th><th>Presenças</th><th>Matrículas</th><th>Visitantes</th><th>Ofertas</th><th>Período</th></tr></thead>
      <tbody>
      <?php $tot = ['dias' => 0, 'chamadas' => 0, 'presencas' => 0, 'visit' => 0, 'oferta' => 0];
      foreach ($porTri as $t): $k = $t['ano'] . '-' . $t['tri']; $rs = $resumos[$k] ?? ['visit' => 0, 'oferta' => 0];
        $tot['dias'] += $t['dias']; $tot['chamadas'] += $t['chamadas']; $tot['presencas'] += $t['presencas']; $tot['visit'] += $rs['visit']; $tot['oferta'] += $rs['oferta']; ?>
        <tr><td><strong><?= (int)$t['tri'] ?>º tri/<?= (int)$t['ano'] ?></strong></td><td><?= (int)$t['dias'] ?></td><td><?= (int)$t['chamadas'] ?></td><td><?= (int)$t['presencas'] ?></td>
          <td><?= $mats[$k] ?? 0 ?></td><td><?= (int)$rs['visit'] ?></td><td class="num">R$ <?= number_format((float)$rs['oferta'], 2, ',', '.') ?></td>
          <td><small><?= e(ebd_data_br($t['primeira'])) ?> a <?= e(ebd_data_br($t['ultima'])) ?></small></td></tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td>Total</td><td><?= $tot['dias'] ?></td><td><?= $tot['chamadas'] ?></td><td><?= $tot['presencas'] ?></td><td></td><td><?= $tot['visit'] ?></td><td class="num">R$ <?= number_format($tot['oferta'], 2, ',', '.') ?></td><td></td></tr></tfoot>
    </table></div>
  </section>

  <div class="colunas-2">
    <section class="cartao">
      <h2 class="cartao-titulo">Conferências</h2>
      <ul class="linhas-info">
        <?php foreach ($checks as [$n, $v, $nivel, $dica]): ?>
          <li><span><?= e($n) ?><br><small><?= e($dica) ?></small></span>
            <b class="<?= $v === 0 ? 'txt-verde' : ($nivel === 'erro' ? 'txt-chama' : '') ?>"><?= $v === 0 ? '✓ 0' : $v ?></b></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <section class="cartao">
      <h2 class="cartao-titulo">Cópias de segurança</h2>
      <ul class="linhas-info">
        <li><span>Backup automático diário<br><small><?= $bkps ? count($bkps) . ' arquivo(s) guardados em backups/auto' : 'Configure a Tarefa Cron no cPanel (veja o LEIA-ME).' ?></small></span>
          <b class="<?= $ultimoBkp && time() - $ultimoBkp < 2 * 86400 ? 'txt-verde' : 'txt-chama' ?>"><?= $ultimoBkp ? date('d/m H:i', $ultimoBkp) : 'desligado' ?></b></li>
        <?php foreach ($tabelasBkp as $t): ?><li><span><code><?= e($t) ?></code><br><small>Tabela de cópia antiga. Pode ser apagada no phpMyAdmin quando quiser.</small></span><b></b></li><?php endforeach; ?>
      </ul>
      <a class="btn btn-claro btn-bloco" href="admin_backup.php">Fazer backup manual agora</a>
    </section>
  </div>
</main>
<?php ui_nav('saude'); ui_fim(); ?>
