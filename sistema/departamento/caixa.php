<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Caixa do departamento — entradas, saídas e saldo (separado do caixa da igreja)
require __DIR__ . '/../_tema/dep_inicio.php';
$CX = (int)($DEP['dep_idCaixa'] ?? 0);
if (session_status() !== PHP_SESSION_ACTIVE) @session_start(); $_SESSION['__alt_cx_dep'] = $CX; // ALT-1910 pedidos de correção
$mes = max(1, min(12, (int)($_GET['mes'] ?? date('n'))));
$ano = max(2000, min(2100, (int)($_GET['ano'] ?? date('Y'))));
$voltar = 'caixa?mes=' . $mes . '&ano=' . $ano;
$idCongUser = (int)($_SESSION['congregacao'] ?? 1) ?: 1;

if ($CX && $_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!dep_token_ok()) { dep_aviso('A página expirou. Tente de novo.', 'erro'); dep_volta($voltar); }
  $acao = $_POST['acao'] ?? '';
  $valor = str_replace(',', '.', str_replace('.', '', trim($_POST['valor'] ?? '')));
  if (strpos(trim($_POST['valor'] ?? ''), ',') === false) $valor = trim($_POST['valor'] ?? '');
  $d = DateTime::createFromFormat('Y-m-d', $_POST['data'] ?? '');
  $nome = mb_substr(trim($_POST['nome'] ?? ''), 0, 200);
  $cod = (int)($_POST['codigo'] ?? 0);
  // trava de mês: lançamento novo no caixa do departamento
  if ($d && ($acao === 'entrada' || $acao === 'saida')) { require_once __DIR__ . '/../_trava_mes.php'; list($__tOk, $__tMsg, $__tLib) = trava_verificar($d->format('Y-m-d')); if (!$__tOk) { dep_aviso($__tMsg . ' Use o botão "Pedir liberação de mês".', 'erro'); dep_volta($voltar); } if ($__tLib && is_numeric($valor) && $valor > 0 && $cod) { trava_log($__tLib, 'lancamento_' . $acao, $d->format('Y-m-d'), $valor, 'Caixa do departamento ' . $DEP['dep_nome']); } }
  if (($acao === 'entrada' || $acao === 'saida') && (!is_numeric($valor) || $valor <= 0 || !$d || !$cod)) {
    dep_aviso('Preencha o tipo, o valor (maior que zero) e a data.', 'erro'); dep_volta($voltar);
  }
  if ($acao === 'entrada') {
    $ok = dep_exec("INSERT INTO tb_entrada (ent_idMembro, ent_nomeContribuinte, ent_idOperacao, ent_idCaixa, ent_valor, ent_data, ent_idCongregacao, ent_idUsuario)
      VALUES (?,?,?,?,?,?,?,?)", array((int)($_POST['idMembro'] ?? 0), $nome !== '' ? $nome : 'Não identificado', $cod, $CX, (float)$valor, $d->format('Y-m-d'), $idCongUser, $idUser));
    dep_aviso($ok ? 'Entrada lançada no caixa do departamento.' : 'Não foi possível lançar.', $ok ? 'success' : 'erro');
  } elseif ($acao === 'saida') {
    $cat = (int)tema_valor("SELECT codS_categoria FROM tb_codigo_saida WHERE codS_numero = ? LIMIT 1", array($cod));
    $ok = dep_exec("INSERT INTO tb_saida (sai_idMembro, sai_nomeRecebedor, sai_idOperacao, sai_idCaixa, sai_valor, sai_data, sai_idCategoria, sai_idCongregacao, sai_idUsuario)
      VALUES ('0',?,?,?,?,?,?,?,?)", array($nome !== '' ? $nome : 'Não identificado', $cod, $CX, (float)$valor, $d->format('Y-m-d'), $cat, $idCongUser, $idUser));
    dep_aviso($ok ? 'Saída lançada no caixa do departamento.' : 'Não foi possível lançar.', $ok ? 'success' : 'erro');
  } elseif ($acao === 'excluir' && false) { // ALT-1910: excluir agora só com aprovação do pastor (/commom/alteracao.php)
    $tipo = $_POST['tipo'] ?? ''; $id = (int)($_POST['id'] ?? 0); $just = mb_substr(trim($_POST['justificativa'] ?? ''), 0, 400);
    if ($just === '') { dep_aviso('Informe o motivo da exclusão.', 'erro'); dep_volta($voltar); }
    $r = $tipo === 'e'
      ? tema_linhas("SELECT idEntrada id, ent_nomeContribuinte nome, ent_valor valor, ent_idOperacao op, ent_data data FROM tb_entrada WHERE idEntrada = ? AND ent_idCaixa = ?", array($id, $CX))
      : tema_linhas("SELECT idSaida id, sai_nomeRecebedor nome, sai_valor valor, sai_idOperacao op, sai_data data FROM tb_saida WHERE idSaida = ? AND sai_idCaixa = ?", array($id, $CX));
    if ($r) {
      $r = $r[0];
      // trava de mês: exclusão no caixa do departamento
      require_once __DIR__ . '/../_trava_mes.php'; $__tData = substr((string)$r['data'], 0, 10); list($__tOk, $__tMsg, $__tLib) = trava_verificar($__tData); if (!$__tOk) { dep_aviso('Este lançamento é de ' . trava_br($__tData) . ', num mês já fechado. Para excluir, peça liberação de mês.', 'erro'); dep_volta($voltar); } if ($__tLib) { trava_log($__tLib, 'exclusao_' . ($tipo === 'e' ? 'entrada' : 'saida'), $__tData, $r['valor'], 'Caixa do departamento ' . $DEP['dep_nome']); }
      // registro de exclusão no mesmo livro de exclusões do sistema antigo
      dep_exec("INSERT INTO tb_exclusao (exc_tipo, exc_idUsuario, exc_controle, exc_justificativa, exc_nome, exc_valor, exc_operacao, exc_data, exc_idCongregacao) VALUES (?,?,?,?,?,?,?,?,?)",
        array($tipo === 'e' ? 1 : 2, $idUser, (string)$r['id'], $just . ' [caixa do departamento ' . $DEP['dep_nome'] . ']', $r['nome'], (string)$r['valor'], (string)$r['op'], $r['data'], (string)$idCongUser));
      if ($tipo === 'e') dep_exec("DELETE FROM tb_entrada WHERE idEntrada = ? AND ent_idCaixa = ?", array($id, $CX));
      else dep_exec("DELETE FROM tb_saida WHERE idSaida = ? AND sai_idCaixa = ?", array($id, $CX));
      dep_aviso('Lançamento excluído (o motivo ficou registrado).');
    }
  }
  dep_volta($voltar);
}

tema_inicio('Caixa · ' . $DEP['dep_nome']);
include __DIR__ . '/Menu.php';
?>
    <div class="content-wrapper">
      <section class="content-header"><h1>Caixa do departamento <small><?= tema_h($DEP['dep_nome']) ?></small></h1></section>
      <section class="content tp">
        <?php dep_mostra_aviso();
        if (!$CX) {
          tema_card_ini('Caixa ainda não ativado', 'fa-money');
          tema_vazio($ehPastor ? 'Ative o caixa deste departamento em Departamentos → Caixa.' : 'O caixa deste departamento ainda não foi ativado. Fale com o pastor.', 'fa-lock');
          tema_card_fim();
        } else {
          $saldo = (float)tema_valor("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE ent_idCaixa = ?", array($CX)) - (float)tema_valor("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_idCaixa = ?", array($CX));
          $eMes = (float)tema_valor("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE ent_idCaixa = ? AND MONTH(ent_data) = ? AND YEAR(ent_data) = ?", array($CX, $mes, $ano));
          $sMes = (float)tema_valor("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_idCaixa = ? AND MONTH(sai_data) = ? AND YEAR(sai_data) = ?", array($CX, $mes, $ano));
          $lanc = array_merge(
            tema_linhas("SELECT 'e' tipo, idEntrada id, ent_data data, ent_nomeContribuinte nome, ent_valor valor, (SELECT codE_descricao FROM tb_codigo_entrada WHERE codE_numero = ent_idOperacao LIMIT 1) descricao FROM tb_entrada WHERE ent_idCaixa = ? AND MONTH(ent_data) = ? AND YEAR(ent_data) = ?", array($CX, $mes, $ano)),
            tema_linhas("SELECT 's' tipo, idSaida id, sai_data data, sai_nomeRecebedor nome, sai_valor valor, (SELECT codS_descricao FROM tb_codigo_saida WHERE codS_numero = sai_idOperacao LIMIT 1) descricao FROM tb_saida WHERE sai_idCaixa = ? AND MONTH(sai_data) = ? AND YEAR(sai_data) = ?", array($CX, $mes, $ano)));
          usort($lanc, function ($a, $b) { return strcmp($b['data'], $a['data']) ?: ($b['id'] - $a['id']); });
          $codE = tema_linhas("SELECT codE_numero n, codE_descricao d FROM tb_codigo_entrada WHERE codE_numero <> 90 ORDER BY codE_descricao");
          $codS = tema_linhas("SELECT s.codS_numero n, s.codS_descricao d, c.cat_nome cat FROM tb_codigo_saida s LEFT JOIN tb_categoria_codigo c ON c.idCategoria = s.codS_categoria WHERE s.codS_numero <> 299 ORDER BY c.cat_nome, s.codS_descricao");
          echo '<div class="tp-grid tp-g3">';
          tema_kpi('Saldo do caixa', tema_dinheiro($saldo), 'fa-balance-scale', $saldo < 0 ? '#dc2626' : '#2563eb', 'Desde o início do caixa', $saldo < 0 ? 'neg' : '');
          tema_kpi('Entradas em ' . tema_mes_nome($mes) . '/' . $ano, tema_dinheiro($eMes), 'fa-arrow-circle-down', '#059669');
          tema_kpi('Saídas em ' . tema_mes_nome($mes) . '/' . $ano, tema_dinheiro($sMes), 'fa-arrow-circle-up', '#e11d48');
          echo '</div>';
        ?>
        <div class="tp-grid tp-g2">
          <?php tema_card_ini('Nova entrada', 'fa-arrow-circle-down'); ?>
            <form method="post" autocomplete="off"><?= dep_token_campo() ?><input type="hidden" name="acao" value="entrada">
              <div class="row">
                <div class="col-sm-6 form-group"><label>Tipo</label><select name="codigo" class="form-control" required><?php foreach ($codE as $c) echo '<option value="' . (int)$c['n'] . '">' . tema_h($c['d']) . '</option>'; ?></select></div>
                <div class="col-sm-6 form-group"><label>Valor (R$)</label><input name="valor" class="form-control" required inputmode="decimal" placeholder="0,00"></div>
                <div class="col-sm-6 form-group"><label>Data</label><input name="data" type="date" class="form-control" required value="<?= date('Y-m-d') ?>"></div>
                <div class="col-sm-6 form-group"><label>Quem entregou (opcional)</label><input name="nome" class="form-control" maxlength="200" placeholder="Nome ou 'Oferta do culto'"></div>
              </div>
              <button class="btn btn-success"><i class="fa fa-plus"></i> Lançar entrada</button>
            </form>
          <?php tema_card_fim(); ?>
          <?php tema_card_ini('Nova saída', 'fa-arrow-circle-up'); ?>
            <form method="post" autocomplete="off"><?= dep_token_campo() ?><input type="hidden" name="acao" value="saida">
              <div class="row">
                <div class="col-sm-6 form-group"><label>Tipo de despesa</label><select name="codigo" class="form-control" required><?php $g = null; foreach ($codS as $c) { if ($c['cat'] !== $g) { if ($g !== null) echo '</optgroup>'; $g = $c['cat']; echo '<optgroup label="' . tema_h($g ?: 'Outros') . '">'; } echo '<option value="' . (int)$c['n'] . '">' . tema_h($c['d']) . '</option>'; } if ($g !== null) echo '</optgroup>'; ?></select></div>
                <div class="col-sm-6 form-group"><label>Valor (R$)</label><input name="valor" class="form-control" required inputmode="decimal" placeholder="0,00"></div>
                <div class="col-sm-6 form-group"><label>Data</label><input name="data" type="date" class="form-control" required value="<?= date('Y-m-d') ?>"></div>
                <div class="col-sm-6 form-group"><label>Pago a (opcional)</label><input name="nome" class="form-control" maxlength="200" placeholder="Loja, pessoa…"></div>
              </div>
              <button class="btn btn-danger"><i class="fa fa-minus"></i> Lançar saída</button>
            </form>
          <?php tema_card_fim(); ?>
        </div>
        <?php tema_card_ini('Lançamentos de ' . tema_mes_nome($mes) . '/' . $ano, 'fa-list', 'caixa-relatorio?mes=' . $mes . '&ano=' . $ano, 'Imprimir o mês'); ?>
          <form method="get" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
            <select name="mes" class="form-control" style="width:auto"><?php for ($i = 1; $i <= 12; $i++) echo '<option value="' . $i . '"' . ($i === $mes ? ' selected' : '') . '>' . ucfirst(tema_mes_nome($i)) . '</option>'; ?></select>
            <select name="ano" class="form-control" style="width:auto"><?php for ($i = (int)date('Y'); $i >= (int)date('Y') - 5; $i--) echo '<option' . ($i === $ano ? ' selected' : '') . '>' . $i . '</option>'; ?></select>
            <button class="btn btn-default"><i class="fa fa-filter"></i> Ver</button>
          </form>
          <?php if (!$lanc) tema_vazio('Nenhum lançamento neste mês.', 'fa-inbox'); else { ?>
          <div class="table-responsive"><table class="table">
            <thead><tr><th>Data</th><th>Tipo</th><th>Descrição</th><th>Nome</th><th style="text-align:right">Valor</th><th style="width:96px">Cupom</th></tr></thead><tbody>
            <?php foreach ($lanc as $l) { $e = $l['tipo'] === 'e'; ?>
              <tr><td><?= date('d/m/Y', strtotime($l['data'])) ?></td>
                <td><span class="label" style="background:<?= $e ? '#ecfdf5;color:#047857' : '#fff1f2;color:#be123c' ?>"><?= $e ? 'Entrada' : 'Saída' ?></span></td>
                <td><?= tema_h($l['descricao']) ?></td><td><?= tema_h($l['nome']) ?></td>
                <td style="text-align:right;font-weight:700;color:<?= $e ? '#059669' : '#e11d48' ?>"><?= ($e ? '+ ' : '− ') . tema_dinheiro($l['valor']) ?></td>
                <td style="white-space:nowrap"><a class="btn btn-warning btn-xs" title="Imprimir cupom" target="_blank" href="GerarCupom?idOperacao=<?= (int)$l['id'] ?>&tipo=<?= $e ? 1 : 2 ?>"><i class="fa fa-print"></i></a> <a class="btn btn-default btn-xs" title="Corrigir ou excluir (com aprovação do pastor)" href="/commom/alteracao.php?t=<?= $l['tipo'] ?>&id=<?= (int)$l['id'] ?>&volta=departamento-<?= $l['tipo'] ?>"><i class="fa fa-pencil"></i></a></td></tr>
            <?php } ?>
            </tbody>
            <tfoot><tr><th colspan="4" style="text-align:right">Resultado do mês</th><th style="text-align:right;color:<?= $eMes - $sMes < 0 ? '#e11d48' : '#059669' ?>"><?= tema_dinheiro($eMes - $sMes) ?></th><th></th></tr></tfoot>
          </table></div>
          <?php } ?>
        <?php tema_card_fim(); } ?>
      </section>
    </div>
    <?php include __DIR__ . '/rodape.php'; ?>
<?php tema_fim(); ?>
