<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/**
 * FINANCEIRO DA EBD (Pacote B · out/2026) — substitui financeiro_congregacao.php
 * Ofertas das classes (vêm da chamada), revistas pagas pelos alunos (vêm do
 * controle de revistas) e os movimentos manuais (entradas e saídas).
 * Excluir manda para a lixeira: dá para restaurar.
 */
require_once __DIR__ . '/app/extras.php';
ebd_exigir_equipe();
$u = eu();
$podeEditar = in_array($u['nivel'], ['ADMIN', 'SEDE', 'SECRETARIO'], true);
$classes = ebd_classes_visiveis();
$congsVis = [];
foreach ($classes as $c) $congsVis[(int)$c['congregacao_id']] = $c['nome_congregacao'];
if (!$congsVis) $congsVis[(int)$u['congregacao_id']] = 'EBD';
$cong = (int)($_GET['cong'] ?? (count($congsVis) > 1 ? 0 : array_key_first($congsVis)));
if ($cong && !isset($congsVis[$cong])) $cong = 0;
$congIds = $cong ? [$cong] : array_keys($congsVis);
$inCong = implode(',', array_map('intval', $congIds));
$clsIds = array_map(fn($c) => (int)$c['id'], array_filter($classes, fn($c) => in_array((int)$c['congregacao_id'], $congIds, true)));
$inCls = implode(',', $clsIds ?: [0]);
$nomeClasse = array_column($classes, 'nome_classe', 'id');
$mes = preg_match('/^\d{4}-\d{2}$/', $_GET['mes'] ?? '') ? $_GET['mes'] : date('Y-m');
$de = "$mes-01"; $ate = date('Y-m-t', strtotime($de));
$qs = fn(array $x = []) => 'financeiro.php?' . http_build_query(array_merge(['mes' => $mes, 'cong' => $cong], $x));
function moeda($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }
function num_br($v): float { $v = trim((string)$v); if (str_contains($v, ',')) $v = str_replace(['.', ','], ['', '.'], $v); return max(0, round((float)$v, 2)); }
$CATEG = ['ENTRADA' => ['Oferta especial', 'Doação', 'Venda de revistas', 'Evento', 'Outras entradas'],
          'SAIDA'   => ['Compra de revistas', 'Material didático', 'Lanche / confraternização', 'Premiação / certificados', 'Evento', 'Transporte', 'Outras saídas']];

/* ------------------------------ Ações ------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ebd_csrf_validar();
    $acao = (string)($_POST['acao'] ?? '');
    try {
        if (!$podeEditar) throw new RuntimeException('Seu perfil pode ver, mas não alterar o financeiro.');
        if ($acao === 'salvar') {
            $id = (int)($_POST['id'] ?? 0);
            $g = (int)($_POST['congregacao_id'] ?? 0);
            if (!isset($congsVis[$g])) throw new RuntimeException('Congregação não permitida.');
            $data = (string)($_POST['data'] ?? '');
            if (!ebd_data_valida($data)) throw new RuntimeException('Data inválida.');
            $tipo = ($_POST['tipo'] ?? '') === 'SAIDA' ? 'SAIDA' : 'ENTRADA';
            $valor = num_br($_POST['valor'] ?? 0);
            if ($valor <= 0) throw new RuntimeException('Informe o valor.');
            $cat = mb_substr(trim((string)($_POST['categoria'] ?? '')), 0, 100) ?: ($tipo === 'SAIDA' ? 'Outras saídas' : 'Outras entradas');
            $desc = mb_substr(trim((string)($_POST['descricao'] ?? '')), 0, 255);
            if ($id) {
                $st = db_q("UPDATE ebd_financeiro_movimentos SET congregacao_id=?, data_movimento=?, tipo=?, categoria=?, descricao=?, valor=? WHERE id=? AND congregacao_id IN ($inCong)",
                    [$g, $data, $tipo, $cat, $desc, $valor, $id]); $st->close();
                ebd_log('FINANCEIRO', 'EDITAR', "#$id $tipo $cat " . moeda($valor), $g);
                ebd_flash('Movimento atualizado.');
            } else {
                db_q('INSERT INTO ebd_financeiro_movimentos (congregacao_id, data_movimento, tipo, categoria, descricao, valor, usuario_id) VALUES (?,?,?,?,?,?,?)',
                    [$g, $data, $tipo, $cat, $desc, $valor, $u['id']])->close();
                ebd_log('FINANCEIRO', 'LANCAR', "$tipo $cat " . moeda($valor), $g);
                ebd_flash(($tipo === 'SAIDA' ? 'Saída' : 'Entrada') . ' de ' . moeda($valor) . ' registrada.');
            }
            $mes = substr($data, 0, 7);
        } elseif ($acao === 'excluir') {
            $m = db_one("SELECT * FROM ebd_financeiro_movimentos WHERE id=? AND congregacao_id IN ($inCong)", [(int)($_POST['id'] ?? 0)]);
            if (!$m) throw new RuntimeException('Movimento não encontrado.');
            $conn->begin_transaction();
            db_q('INSERT INTO ebd_lixeira (tipo, classe_id, data_aula, resumo, dados, usuario_id) VALUES (?,?,?,?,?,?)',
                ['FINANCEIRO', null, $m['data_movimento'], $m['tipo'] . ' · ' . $m['categoria'] . ' · ' . moeda($m['valor']), json_encode($m, JSON_UNESCAPED_UNICODE), $u['id']])->close();
            db_q('DELETE FROM ebd_financeiro_movimentos WHERE id=?', [(int)$m['id']])->close();
            $conn->commit();
            ebd_log('FINANCEIRO', 'EXCLUIR', "#{$m['id']} " . moeda($m['valor']), (int)$m['congregacao_id']);
            ebd_flash('Movimento enviado para a lixeira. Dá para restaurar logo abaixo.');
        } elseif ($acao === 'restaurar') {
            $lx = db_one("SELECT * FROM ebd_lixeira WHERE id=? AND tipo='FINANCEIRO' AND restaurado_em IS NULL", [(int)($_POST['id'] ?? 0)]);
            $m = $lx ? json_decode($lx['dados'], true) : null;
            if (!$m || !isset($congsVis[(int)$m['congregacao_id']])) throw new RuntimeException('Item não encontrado.');
            $conn->begin_transaction();
            db_q('INSERT INTO ebd_financeiro_movimentos (congregacao_id, data_movimento, tipo, categoria, descricao, valor, usuario_id) VALUES (?,?,?,?,?,?,?)',
                [(int)$m['congregacao_id'], $m['data_movimento'], $m['tipo'], $m['categoria'], $m['descricao'], (float)$m['valor'], $m['usuario_id'] ? (int)$m['usuario_id'] : null])->close();
            db_q('UPDATE ebd_lixeira SET restaurado_em=NOW() WHERE id=?', [(int)$lx['id']])->close();
            $conn->commit();
            ebd_log('FINANCEIRO', 'RESTAURAR', moeda($m['valor']), (int)$m['congregacao_id']);
            ebd_flash('Movimento restaurado.');
        }
    } catch (Throwable $e) { try { $conn->rollback(); } catch (Throwable $x) {} ebd_flash($e->getMessage(), 'erro'); }
    ebd_redirecionar($qs(['mes' => $mes]));
}

/* ------------------------------ Dados ------------------------------ */
$ofertasMes = (float)db_val("SELECT COALESCE(SUM(oferta_total),0) FROM resumo_classe WHERE classe_id IN ($inCls) AND data_aula BETWEEN ? AND ?", [$de, $ate], 0);
$mov = db_all("SELECT m.*, us.nome AS quem FROM ebd_financeiro_movimentos m LEFT JOIN usuarios us ON us.id=m.usuario_id
               WHERE m.congregacao_id IN ($inCong) AND m.data_movimento BETWEEN ? AND ? ORDER BY m.data_movimento DESC, m.id DESC", [$de, $ate]);
$entradas = array_sum(array_map(fn($m) => $m['tipo'] === 'ENTRADA' ? (float)$m['valor'] : 0, $mov));
$saidas = array_sum(array_map(fn($m) => $m['tipo'] === 'SAIDA' ? (float)$m['valor'] : 0, $mov));
$revistasMes = 0.0;
try { $revistasMes = (float)db_val("SELECT COALESCE(SUM(valor_pago),0) FROM ebd_revistas_alunos WHERE pago=1 AND classe_id IN ($inCls) AND pago_em BETWEEN ? AND ?", [$de . ' 00:00:00', $ate . ' 23:59:59'], 0); } catch (Throwable $e) {}
$saldo = $ofertasMes + $entradas + $revistasMes - $saidas;

[$anoM, $triM] = ebd_trimestre_de($de);
$ofTri = (float)db_val("SELECT COALESCE(SUM(oferta_total),0) FROM resumo_classe WHERE classe_id IN ($inCls) AND data_aula BETWEEN ? AND ?", [ebd_trimestre_inicio($anoM, $triM), date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $anoM, $triM * 3)))], 0);
$ofAno = (float)db_val("SELECT COALESCE(SUM(oferta_total),0) FROM resumo_classe WHERE classe_id IN ($inCls) AND YEAR(data_aula)=?", [(int)substr($mes, 0, 4)], 0);
$porDomingo = db_all("SELECT data_aula, SUM(oferta_total) total, SUM(visitantes) visit FROM resumo_classe WHERE classe_id IN ($inCls) AND data_aula BETWEEN ? AND ? GROUP BY data_aula ORDER BY data_aula", [$de, $ate]);
$porClasse = db_all("SELECT classe_id, SUM(oferta_total) total FROM resumo_classe WHERE classe_id IN ($inCls) AND data_aula BETWEEN ? AND ? GROUP BY classe_id ORDER BY total DESC", [$de, $ate]);
$maxCls = max(1, ...array_map(fn($x) => (float)$x['total'], $porClasse ?: [['total' => 1]]));
$excluidos = db_all("SELECT * FROM ebd_lixeira WHERE tipo='FINANCEIRO' AND restaurado_em IS NULL ORDER BY id DESC LIMIT 20");
$excluidos = array_values(array_filter($excluidos, function ($x) use ($congsVis) { $d = json_decode($x['dados'], true); return $d && isset($congsVis[(int)$d['congregacao_id']]); }));
$mesAnt = date('Y-m', strtotime("$de -1 month")); $mesPro = date('Y-m', strtotime("$de +1 month"));
$meses = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$rotMes = ucfirst($meses[(int)substr($mes, 5)]) . ' de ' . substr($mes, 0, 4);

/* ------------------------------ CSV ------------------------------ */
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="financeiro_ebd_' . $mes . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Data', 'Tipo', 'Categoria', 'Descrição', 'Valor'], ';');
    foreach ($porDomingo as $d) fputcsv($o, [ebd_data_br($d['data_aula']), 'ENTRADA', 'Ofertas das classes', 'Chamada do domingo', number_format((float)$d['total'], 2, ',', '')], ';');
    if ($revistasMes) fputcsv($o, [$rotMes, 'ENTRADA', 'Revistas (alunos)', 'Controle de revistas', number_format($revistasMes, 2, ',', '')], ';');
    foreach (array_reverse($mov) as $m) fputcsv($o, [ebd_data_br($m['data_movimento']), $m['tipo'], $m['categoria'], $m['descricao'], number_format((float)$m['valor'], 2, ',', '')], ';');
    fputcsv($o, ['', '', '', 'SALDO DO MÊS', number_format($saldo, 2, ',', '')], ';');
    exit;
}

ui_inicio('Financeiro', ['body' => 'com-nav']);
ui_topo('Financeiro', ($cong ? $congsVis[$cong] : 'Todas as congregações') . ' · ' . $rotMes, 'inicio.php');
?>
<main class="conteudo largo">
  <?= ebd_flash_mostrar() ?>
  <div class="lista-cab fin-cab sem-imprimir">
    <nav class="trocar-tri" style="margin:0;flex:1">
      <a class="btn btn-claro btn-mini" href="<?= e($qs(['mes' => $mesAnt])) ?>">‹ <?= e(mb_substr($meses[(int)substr($mesAnt, 5)], 0, 3)) ?></a>
      <strong><?= e($rotMes) ?></strong>
      <a class="btn btn-claro btn-mini" href="<?= e($qs(['mes' => $mesPro])) ?>"><?= e(mb_substr($meses[(int)substr($mesPro, 5)], 0, 3)) ?> ›</a>
    </nav>
    <?php if (count($congsVis) > 1): ?>
    <form method="get"><input type="hidden" name="mes" value="<?= e($mes) ?>">
      <select name="cong" class="sel-mini" onchange="this.form.submit()"><option value="0">Todas as congregações</option>
        <?php foreach ($congsVis as $gid => $gn): ?><option value="<?= $gid ?>" <?= $gid === $cong ? 'selected' : '' ?>><?= e($gn) ?></option><?php endforeach; ?></select></form>
    <?php endif; ?>
    <a class="btn btn-claro btn-mini" href="<?= e($qs(['csv' => 1])) ?>">Excel (CSV)</a>
    <button class="btn btn-claro btn-mini" onclick="window.print()">Imprimir</button>
  </div>

  <section class="kpis">
    <div class="kpi kpi-verde"><span class="kpi-ic"><?= ui_icone('oferta') ?></span><div><small>Ofertas das classes</small><b><?= e(moeda($ofertasMes)) ?></b><span class="kpi-sub"><?= count($porDomingo) ?> domingo(s) no mês</span></div></div>
    <div class="kpi kpi-azul"><span class="kpi-ic"><?= ui_icone('financeiro') ?></span><div><small>Outras entradas</small><b><?= e(moeda($entradas + $revistasMes)) ?></b><span class="kpi-sub"><?= $revistasMes ? 'inclui ' . e(moeda($revistasMes)) . ' de revistas' : 'lançadas abaixo' ?></span></div></div>
    <div class="kpi kpi-chama"><span class="kpi-ic"><?= ui_icone('alerta') ?></span><div><small>Saídas</small><b><?= e(moeda($saidas)) ?></b><span class="kpi-sub">despesas do mês</span></div></div>
    <div class="kpi kpi-roxo"><span class="kpi-ic"><?= ui_icone('check') ?></span><div><small>Saldo do mês</small><b class="<?= $saldo < 0 ? 'txt-chama' : '' ?>"><?= e(moeda($saldo)) ?></b><span class="kpi-sub">trimestre <?= e(moeda($ofTri)) ?> · ano <?= e(moeda($ofAno)) ?> (ofertas)</span></div></div>
  </section>

  <div class="painel-grade">
    <div class="col-principal">
      <?php if ($podeEditar): ?>
      <details class="cartao novo-mov sem-imprimir" <?= $mov ? '' : 'open' ?>>
        <summary class="cartao-titulo">+ Lançar entrada ou saída</summary>
        <form method="post" class="mov-form"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="salvar">
          <div class="seg-tipo"><label><input type="radio" name="tipo" value="ENTRADA" checked><span>Entrada</span></label><label><input type="radio" name="tipo" value="SAIDA"><span>Saída</span></label></div>
          <label class="campo"><span>Data</span><input type="date" name="data" value="<?= e(min(ebd_hoje(), $ate) >= $de ? min(ebd_hoje(), $ate) : $de) ?>" required></label>
          <label class="campo"><span>Valor (R$)</span><input name="valor" inputmode="decimal" placeholder="0,00" required></label>
          <label class="campo"><span>Categoria</span><input name="categoria" list="catLista" placeholder="Escolha ou escreva"></label>
          <label class="campo"><span>Descrição</span><input name="descricao" placeholder="Ex.: 40 revistas de adultos"></label>
          <?php if (count($congsVis) > 1): ?><label class="campo"><span>Congregação</span><select name="congregacao_id"><?php foreach ($congsVis as $gid => $gn): ?><option value="<?= $gid ?>" <?= $gid === ($cong ?: (int)$u['congregacao_id']) ? 'selected' : '' ?>><?= e($gn) ?></option><?php endforeach; ?></select></label>
          <?php else: ?><input type="hidden" name="congregacao_id" value="<?= array_key_first($congsVis) ?>"><?php endif; ?>
          <button class="btn btn-primario">Salvar</button>
        </form>
        <datalist id="catLista"><?php foreach (array_unique(array_merge(...array_values($CATEG))) as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
      </details>
      <?php endif; ?>

      <section class="cartao">
        <h2 class="cartao-titulo">Movimentos de <?= e($meses[(int)substr($mes, 5)]) ?></h2>
        <?php if (!$mov && !$porDomingo): ?><p class="sub">Nada lançado neste mês.</p><?php endif; ?>
        <ul class="mov-lista">
          <?php foreach ($porDomingo as $d): ?>
            <li class="mov entrada auto"><span class="mov-data"><?= e(date('d/m', strtotime($d['data_aula']))) ?></span>
              <span class="mov-txt"><b>Ofertas das classes</b><small>Chamada do domingo · automático</small></span><b class="mov-valor">+ <?= e(moeda($d['total'])) ?></b></li>
          <?php endforeach; ?>
          <?php if ($revistasMes): ?><li class="mov entrada auto"><span class="mov-data">mês</span><span class="mov-txt"><b>Revistas pagas pelos alunos</b><small>Controle de revistas · automático</small></span><b class="mov-valor">+ <?= e(moeda($revistasMes)) ?></b></li><?php endif; ?>
          <?php foreach ($mov as $m): $s = $m['tipo'] === 'SAIDA'; ?>
            <li class="mov <?= $s ? 'saida' : 'entrada' ?>"><span class="mov-data"><?= e(date('d/m', strtotime($m['data_movimento']))) ?></span>
              <span class="mov-txt"><b><?= e($m['categoria'] ?: ($s ? 'Saída' : 'Entrada')) ?></b><small><?= e($m['descricao'] ?: '—') ?><?= $m['quem'] ? ' · ' . e($m['quem']) : '' ?><?= count($congsVis) > 1 ? ' · ' . e($congsVis[(int)$m['congregacao_id']] ?? '') : '' ?></small></span>
              <b class="mov-valor"><?= $s ? '−' : '+' ?> <?= e(moeda($m['valor'])) ?></b>
              <?php if ($podeEditar): ?>
              <details class="mov-editar sem-imprimir"><summary class="link-mini">editar</summary>
                <form method="post" class="mov-form"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="salvar"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                  <div class="seg-tipo"><label><input type="radio" name="tipo" value="ENTRADA" <?= $s ? '' : 'checked' ?>><span>Entrada</span></label><label><input type="radio" name="tipo" value="SAIDA" <?= $s ? 'checked' : '' ?>><span>Saída</span></label></div>
                  <label class="campo"><span>Data</span><input type="date" name="data" value="<?= e($m['data_movimento']) ?>"></label>
                  <label class="campo"><span>Valor</span><input name="valor" inputmode="decimal" value="<?= e(number_format((float)$m['valor'], 2, ',', '')) ?>"></label>
                  <label class="campo"><span>Categoria</span><input name="categoria" list="catLista" value="<?= e($m['categoria']) ?>"></label>
                  <label class="campo"><span>Descrição</span><input name="descricao" value="<?= e($m['descricao']) ?>"></label>
                  <input type="hidden" name="congregacao_id" value="<?= (int)$m['congregacao_id'] ?>">
                  <div class="linha-form"><button class="btn btn-primario btn-mini">Salvar</button></div>
                </form>
                <form method="post" onsubmit="return confirm('Enviar este movimento para a lixeira?')"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                  <button class="btn btn-perigo btn-mini">Excluir</button></form>
              </details>
              <?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
        <div class="mov-total"><span>Saldo do mês</span><b class="<?= $saldo < 0 ? 'txt-chama' : 'txt-verde' ?>"><?= e(moeda($saldo)) ?></b></div>
      </section>
    </div>

    <div class="col-lateral">
      <section class="cartao">
        <h2 class="cartao-titulo">Ofertas por classe no mês</h2>
        <?php if (!$porClasse): ?><p class="sub">Sem ofertas neste mês.</p><?php endif; ?>
        <ul class="barras-lista">
          <?php foreach ($porClasse as $pc): ?>
            <li><span><?= e($nomeClasse[(int)$pc['classe_id']] ?? 'Classe') ?></span><b><?= e(moeda($pc['total'])) ?></b>
              <div class="barra"><i style="width:<?= round((float)$pc['total'] / $maxCls * 100) ?>%"></i></div></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php if ($excluidos && $podeEditar): ?>
      <section class="cartao sem-imprimir">
        <h2 class="cartao-titulo">Excluídos (lixeira)</h2>
        <ul class="linhas-info">
          <?php foreach ($excluidos as $x): ?>
            <li><span><?= e($x['resumo']) ?><br><small><?= e(ebd_data_br($x['data_aula'])) ?> · excluído em <?= e(date('d/m H:i', strtotime($x['criado_em']))) ?></small></span>
              <form method="post"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="restaurar"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"><button class="btn btn-claro btn-mini">Restaurar</button></form></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>
    </div>
  </div>
</main>
<?php ui_nav('financeiro'); ui_fim(); ?>
