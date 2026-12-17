<?php
/**
 * AULA EM DATA ESPECIAL (Pacote Portaria 1 · nov/2026)
 * Quando a EBD acontece fora do domingo (ex.: numa sexta-feira), a secretaria
 * abre a data aqui. Nesse dia a portaria e a chamada dos professores funcionam
 * igual ao domingo e a presença conta normalmente no trimestre.
 * Aqui também se define o horário de início (para o "chegou cedo").
 */
require_once __DIR__ . '/app/portaria_lib.php';
ebd_exigir_equipe();
$u = eu();
$congs = eu_geral()
    ? db_all("SELECT id, nome_congregacao FROM congregacoes ORDER BY (tipo='SEDE') DESC, nome_congregacao")
    : db_all('SELECT id, nome_congregacao FROM congregacoes WHERE id=?', [$u['congregacao_id']]);
$nomeCong = [0 => 'Todas as congregações'] + array_column($congs, 'nome_congregacao', 'id');
$horaOk = fn($h) => (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$h);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ebd_csrf_validar();
    $acao = (string)($_POST['acao'] ?? '');

    if ($acao === 'abrir') {
        $data = (string)($_POST['data'] ?? ''); $hora = substr((string)($_POST['hora'] ?? ''), 0, 5);
        $cong = (int)($_POST['congregacao_id'] ?? $u['congregacao_id']);
        $desc = mb_substr(trim((string)($_POST['descricao'] ?? '')), 0, 150);
        if (!eu_geral()) $cong = $u['congregacao_id'];
        if (!ebd_data_valida($data)) ebd_flash('Informe a data da aula.', 'erro');
        elseif ($data < date('Y-m-d', strtotime('-60 days'))) ebd_flash('Data muito antiga. Para lançar chamadas antigas use Lançar chamada.', 'erro');
        elseif (!$horaOk($hora)) ebd_flash('Informe o horário de início (ex.: 19:00).', 'erro');
        elseif ($cong !== 0 && !isset($nomeCong[$cong])) ebd_flash('Congregação inválida.', 'erro');
        else {
            db_q('INSERT INTO ebd_aulas_especiais (congregacao_id, data_aula, hora_inicio, descricao, criado_por) VALUES (?,?,?,?,?)
                  ON DUPLICATE KEY UPDATE hora_inicio=VALUES(hora_inicio), descricao=VALUES(descricao)', [$cong, $data, $hora . ':00', $desc, $u['id']])->close();
            ebd_log('AULA_ESPECIAL', 'ABRIU', $data . ' ' . $hora . ' ' . $nomeCong[$cong] . ($desc ? ' · ' . $desc : ''), $cong ?: null);
            ebd_flash('Aula aberta para ' . ebd_dia_semana($data) . ', ' . ebd_data_br($data) . ', às ' . $hora . '. Nesse dia a portaria e a chamada funcionam como no domingo.');
        }
        ebd_redirecionar('aulas_especiais.php');
    }

    if ($acao === 'fechar') {
        $id = (int)($_POST['id'] ?? 0);
        $l = db_one('SELECT * FROM ebd_aulas_especiais WHERE id=?', [$id]);
        if ($l && (eu_geral() || (int)$l['congregacao_id'] === $u['congregacao_id'])) {
            db_q('DELETE FROM ebd_aulas_especiais WHERE id=?', [$id])->close();
            ebd_log('AULA_ESPECIAL', 'FECHOU', $l['data_aula'], (int)$l['congregacao_id'] ?: null);
            ebd_flash('Data especial de ' . ebd_data_br($l['data_aula']) . ' removida. As presenças já lançadas nesse dia continuam guardadas.');
        } else ebd_flash('Você não pode remover esta data.', 'erro');
        ebd_redirecionar('aulas_especiais.php');
    }

    if ($acao === 'hora_domingo' && eu_geral()) {
        $hora = substr((string)($_POST['hora'] ?? ''), 0, 5);
        if ($horaOk($hora)) {
            db_q("INSERT INTO sistema_config (parametro, valor) VALUES ('ebd_hora_inicio', ?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)", [$hora])->close();
            ebd_log('AULA_ESPECIAL', 'HORA_DOMINGO', $hora);
            ebd_flash('Horário de início aos domingos: ' . $hora . '. Quem registrar presença até esse horário conta como "chegou cedo".');
        } else ebd_flash('Horário inválido.', 'erro');
        ebd_redirecionar('aulas_especiais.php');
    }
    ebd_redirecionar('aulas_especiais.php');
}

$hoje = ebd_hoje();
$filtroCong = eu_geral() ? '' : ' AND congregacao_id IN (0,' . (int)$u['congregacao_id'] . ')';
$lista = db_all("SELECT a.*, (SELECT COUNT(*) FROM registros_presenca p WHERE p.data_aula=a.data_aula AND p.presente=1
                                AND (a.congregacao_id=0 OR p.congregacao_id=a.congregacao_id)) AS presentes
                 FROM ebd_aulas_especiais a WHERE a.data_aula >= ? $filtroCong ORDER BY a.data_aula DESC LIMIT 60", [date('Y-m-d', strtotime('-120 days'))]);
$dataSugerida = ebd_data_valida((string)($_GET['data'] ?? '')) ? (string)$_GET['data'] : $hoje;
$horaDomingo = ebd_hora_inicio_padrao();

ui_inicio('Aula em data especial', ['body' => 'com-nav']);
ui_topo('Aula em data especial', 'EBD fora do domingo', 'inicio.php');
?>
<main class="conteudo">
  <?= ebd_flash_mostrar() ?>
  <section class="cartao">
    <h2 class="cartao-titulo">Abrir a EBD em outro dia</h2>
    <p class="sub">Use quando a Escola Dominical não for no domingo (por exemplo, numa sexta-feira). No dia escolhido, a portaria e a chamada dos professores abrem normalmente e a presença conta no trimestre. O domingo que ficar sem aula não gera falta para ninguém.</p>
    <form method="post" action="aulas_especiais.php">
      <?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="abrir">
      <div class="grade2">
        <label class="campo"><span>Data da aula</span><input type="date" name="data" value="<?= e($dataSugerida) ?>" required></label>
        <label class="campo"><span>Horário de início</span><input type="time" name="hora" value="19:00" required></label>
      </div>
      <?php if (eu_geral()): ?>
      <label class="campo"><span>Para quem</span>
        <select name="congregacao_id">
          <option value="0">Todas as congregações</option>
          <?php foreach ($congs as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['nome_congregacao']) ?></option><?php endforeach; ?>
        </select></label>
      <?php endif; ?>
      <label class="campo"><span>Motivo (opcional)</span><input name="descricao" maxlength="150" placeholder="Ex.: EBD transferida do domingo 22/11"></label>
      <button class="btn btn-primario btn-bloco" type="submit">Abrir aula nesta data</button>
    </form>
  </section>

  <section class="cartao">
    <h2 class="cartao-titulo">Datas especiais abertas</h2>
    <?php if (!$lista): ?><p class="sub">Nenhuma data especial aberta.</p><?php endif; ?>
    <ul class="linhas-info">
      <?php foreach ($lista as $l): $passou = $l['data_aula'] < $hoje; ?>
      <li>
        <span><b><?= e(ucfirst(ebd_dia_semana($l['data_aula']))) ?>, <?= e(ebd_data_br($l['data_aula'])) ?></b> às <?= e(substr($l['hora_inicio'], 0, 5)) ?>
          <small>· <?= e($nomeCong[(int)$l['congregacao_id']] ?? 'Congregação') ?><?= $l['descricao'] ? ' · ' . e($l['descricao']) : '' ?><?= $l['data_aula'] === $hoje ? ' · HOJE' : '' ?><?= (int)$l['presentes'] ? ' · ' . (int)$l['presentes'] . ' presente(s)' : '' ?></small></span>
        <?php if (!$passou || !(int)$l['presentes']): ?>
        <form method="post" action="aulas_especiais.php" onsubmit="return confirm('Remover esta data especial?')">
          <?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="fechar"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
          <button class="btn btn-claro btn-mini" type="submit">Remover</button>
        </form>
        <?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="cartao">
    <h2 class="cartao-titulo">Horário de início aos domingos</h2>
    <p class="sub">Quem registrar presença na portaria até este horário conta como <b>chegou cedo</b>.</p>
    <?php if (eu_geral()): ?>
    <form method="post" action="aulas_especiais.php" class="linha-form">
      <?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="hora_domingo">
      <input type="time" name="hora" value="<?= e($horaDomingo) ?>" required style="flex:1">
      <button class="btn btn-primario" type="submit">Salvar</button>
    </form>
    <?php else: ?><p><b><?= e($horaDomingo) ?></b> <small class="sub">(alterado pela sede)</small></p><?php endif; ?>
  </section>
</main>
<?php ui_nav('aulas_especiais'); ui_fim(); ?>
