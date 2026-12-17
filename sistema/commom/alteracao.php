<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Pedir correção ou exclusão de um lançamento (vai para aprovação do pastor presidente)
require_once __DIR__ . '/../_alteracao.php';
list($uid, $niv, $unome) = trava_sessao();
if ($uid <= 0) { header('Location: /'); exit; }

$tipo = (isset($_REQUEST['t']) && $_REQUEST['t'] === 's') ? 's' : 'e';
$id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
$voltaCod = isset($_REQUEST['volta']) ? (string)$_REQUEST['volta'] : '';
if (!preg_match('#^[a-z]+-[es]$#', $voltaCod)) $voltaCod = '';
$voltaUrl = alt_volta_url($voltaCod, $tipo, $niv);
$tk = trava_token();
$msg = ''; $tipoMsg = '';
$l = $id ? alt_lanc($tipo, $id) : null;
$prop = (isset($_SESSION['__alt_prop'][$tipo . $id]) && is_array($_SESSION['__alt_prop'][$tipo . $id])) ? $_SESSION['__alt_prop'][$tipo . $id] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!trava_token_ok()) { $msg = 'A página expirou. Tente de novo.'; $tipoMsg = 'erro'; }
  elseif (isset($_POST['cancelar'])) { alt_cancelar((int)$_POST['cancelar']); $msg = 'Pedido cancelado.'; $tipoMsg = 'ok'; }
  elseif (!$l) { $msg = 'Lançamento não encontrado.'; $tipoMsg = 'erro'; }
  elseif (!alt_pode($l)) { $msg = 'Você não tem permissão para mexer neste lançamento.'; $tipoMsg = 'erro'; }
  else {
    $acao = (isset($_POST['acao']) && $_POST['acao'] === 'excluir') ? 'excluir' : 'alterar';
    $motivo = mb_substr(trim((string)(isset($_POST['motivo']) ? $_POST['motivo'] : '')), 0, 1000, 'UTF-8');
    $novos = array();
    $erro = '';
    if ($acao === 'alterar') {
      $data = trim((string)(isset($_POST['data']) ? $_POST['data'] : ''));
      if (!trava_data_ok($data)) $erro = 'Informe uma data válida.';
      $valor = alt_num(isset($_POST['valor']) ? $_POST['valor'] : '');
      if (!$erro && ($valor === null || $valor <= 0)) $erro = 'Informe um valor maior que zero.';
      $op = (int)(isset($_POST['op']) ? $_POST['op'] : 0);
      if (!$erro && $op && alt_op_desc($tipo, $op) === '') $erro = 'Tipo de lançamento inválido.';
      $novos = array('data' => $data, 'valor' => $valor, 'nome' => mb_substr(trim((string)(isset($_POST['nome']) ? $_POST['nome'] : '')), 0, 200, 'UTF-8'), 'op' => $op);
      if ($prop) { if (isset($prop['cong'])) $novos['cong'] = $prop['cong']; if (isset($prop['membro'])) $novos['membro'] = $prop['membro']; }
    }
    if ($erro) { $msg = $erro; $tipoMsg = 'erro'; }
    else {
      list($ok, $m) = alt_criar($l, $acao, $acao === 'alterar' ? alt_diferenca($l, $novos) : array(), $motivo);
      $msg = $m; $tipoMsg = $ok ? 'ok' : 'erro';
      if ($ok) { unset($_SESSION['__alt_prop'][$tipo . $id]); $prop = null; $l = alt_lanc($tipo, $id); }
    }
  }
}

$pend = $l ? alt_pendente_do_lanc($tipo, $l['id']) : null;
$meus = alt_linhas("SELECT * FROM tb_alteracao_pedido WHERE ped_idUsuario = " . (int)$uid . " ORDER BY idPed DESC LIMIT 15");
$v = $l ? array('data' => $l['data'], 'valor' => number_format((float)$l['valor'], 2, ',', '.'), 'nome' => $l['nome'], 'op' => (int)$l['op']) : array();
if ($l && $prop) {
  if (!empty($prop['data']) && trava_data_ok((string)$prop['data'])) $v['data'] = $prop['data'];
  if (isset($prop['valor']) && alt_num($prop['valor']) !== null) $v['valor'] = number_format(alt_num($prop['valor']), 2, ',', '.');
  if (isset($prop['nome']) && trim((string)$prop['nome']) !== '') $v['nome'] = $prop['nome'];
  if (!empty($prop['op'])) $v['op'] = (int)$prop['op'];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tipoMsg === 'erro' && $l) {
  foreach (array('data', 'valor', 'nome', 'op') as $k) if (isset($_POST[$k])) $v[$k] = $_POST[$k];
}
$acaoSel = ($_SERVER['REQUEST_METHOD'] === 'POST' && $tipoMsg === 'erro' && isset($_POST['acao']) && $_POST['acao'] === 'excluir') ? 'excluir' : 'alterar';
?><!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Corrigir lançamento</title><link rel="shortcut icon" href="/img/favicon.png"><?= alt_css() ?></head>
<body class="tv-body"><div class="tv-caixa">
  <div class="alt-topo"><h2>✏️ Corrigir ou excluir lançamento</h2><a class="tv-btn tv-sec" href="<?= trava_h($voltaUrl) ?>">← Voltar</a></div>
  <p class="tv-muted">Depois de lançado, um lançamento só muda com a <b>aprovação do pastor presidente</b>. Você envia o pedido com o motivo; ele analisa e confirma. Até lá, o lançamento continua como está.</p>
  <?php if ($msg) { ?><div class="tv-msg <?= $tipoMsg ?>"><?= trava_h($msg) ?></div><?php } ?>

  <?php if ($id && !$l) { ?>
    <div class="tv-msg erro">Lançamento não encontrado. Ele pode já ter sido excluído.</div>
  <?php } elseif ($l && !alt_pode($l)) { ?>
    <div class="tv-msg erro">Este lançamento é de outro caixa. Você não tem permissão para mexer nele.</div>
  <?php } elseif ($l) { ?>
    <div class="alt-card">
      <h3><?= alt_tipo_nome($tipo) ?> nº <?= str_pad((int)$l['id'], 4, '0', STR_PAD_LEFT) ?> · <?= trava_h(alt_origem($l['caixa'])) ?></h3>
      <?= alt_campos_html(alt_foto($l), array(), 'excluir') ?>
    </div>

    <?php if ($pend) { ?>
      <div class="alt-card">
        <h3>Já existe um pedido para este lançamento <?= alt_status_html('pendente') ?></h3>
        <div class="alt-meta">Pedido nº <?= (int)$pend['idPed'] ?> · <?= trava_h(alt_acao_nome($pend['ped_acao'])) ?> · enviado por <?= trava_h($pend['ped_nomeUsuario']) ?> em <?= trava_h(trava_br_dt($pend['ped_criado'])) ?></div>
        <?= alt_campos_html(alt_dejson($pend['ped_antes']), alt_dejson($pend['ped_depois']), $pend['ped_acao']) ?>
        <div class="alt-motivo"><?= trava_h($pend['ped_motivo']) ?></div>
        <?php if ((int)$pend['ped_idUsuario'] === $uid) { ?>
          <form method="post" onsubmit="return confirm('Cancelar este pedido?')"><input type="hidden" name="tk" value="<?= trava_h($tk) ?>"><input type="hidden" name="t" value="<?= $tipo ?>"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
            <button class="tv-btn tv-sec" name="cancelar" value="<?= (int)$pend['idPed'] ?>">Cancelar meu pedido</button></form>
        <?php } ?>
      </div>
    <?php } else { $cods = alt_codigos($tipo); ?>
      <form method="post" class="alt-card" autocomplete="off" id="altForm">
        <input type="hidden" name="tk" value="<?= trava_h($tk) ?>"><input type="hidden" name="t" value="<?= $tipo ?>"><input type="hidden" name="id" value="<?= (int)$l['id'] ?>"><input type="hidden" name="volta" value="<?= trava_h($voltaCod) ?>">
        <h3>O que precisa ser feito?</h3>
        <?php if ($prop) { ?><div class="tv-msg">Os novos dados que você digitou na tela de alteração já estão preenchidos abaixo. Falta só explicar o motivo e enviar.</div><?php } ?>
        <div class="alt-opc">
          <label><input type="radio" name="acao" value="alterar" <?= $acaoSel === 'alterar' ? 'checked' : '' ?> onclick="altModo()"> Corrigir dados</label>
          <label><input type="radio" name="acao" value="excluir" <?= $acaoSel === 'excluir' ? 'checked' : '' ?> onclick="altModo()"> Excluir lançamento</label>
        </div>
        <div id="altCampos" class="alt-grade">
          <div><label>Data certa</label><input type="date" name="data" value="<?= trava_h($v['data']) ?>"></div>
          <div><label>Valor (R$)</label><input name="valor" inputmode="decimal" value="<?= trava_h($v['valor']) ?>"></div>
          <div><label>Tipo</label><select name="op"><?php foreach ($cods as $c) echo '<option value="' . (int)$c['n'] . '"' . ((int)$c['n'] === (int)$v['op'] ? ' selected' : '') . '>' . trava_h($c['d']) . '</option>'; ?></select></div>
          <div><label><?= $tipo === 's' ? 'Pago a' : 'Contribuinte' ?></label><input name="nome" maxlength="200" value="<?= trava_h($v['nome']) ?>"></div>
        </div>
        <div class="alt-bloco"><label>Motivo (obrigatório — o pastor presidente vai ler)</label>
          <textarea name="motivo" rows="3" required minlength="5" placeholder="Ex.: Lancei com a data errada; o certo é dia 12/10."><?= trava_h(isset($_POST['motivo']) && $tipoMsg === 'erro' ? $_POST['motivo'] : '') ?></textarea></div>
        <div class="alt-acoes">
          <button class="tv-btn" id="altBtn"><?= $niv === 1 ? 'Aplicar agora' : 'Enviar para aprovação' ?></button>
          <a class="tv-btn tv-sec" href="<?= trava_h($voltaUrl) ?>">Cancelar</a>
        </div>
        <?php if ($niv === 1) { ?><p class="tv-muted">Como administrador, a mudança é aplicada na hora e fica registrada no histórico.</p><?php } ?>
      </form>
      <script>
        function altModo(){var ex=document.querySelector('input[name=acao][value=excluir]').checked;document.getElementById('altCampos').style.display=ex?'none':'';
          document.getElementById('altBtn').className='tv-btn'+(ex?' vermelho':'');}
        altModo();
        document.getElementById('altForm').addEventListener('submit',function(e){if(document.querySelector('input[name=acao][value=excluir]').checked&&!confirm('Confirmar o pedido de EXCLUSÃO deste lançamento?'))e.preventDefault();});
      </script>
    <?php } ?>
  <?php } ?>

  <?php if ($meus) { ?>
    <div class="alt-card">
      <h3>Meus pedidos</h3>
      <div style="overflow-x:auto"><table>
        <tr><th>Nº</th><th>Lançamento</th><th>Pedido</th><th>Enviado</th><th>Situação</th><th>Resposta</th></tr>
        <?php foreach ($meus as $m) { $a = alt_dejson($m['ped_antes']); ?>
          <tr><td><?= (int)$m['idPed'] ?></td>
            <td><?= alt_tipo_nome($m['ped_tipo']) ?> nº <?= (int)$m['ped_idLanc'] ?><br><span class="tv-muted"><?= isset($a['data']) ? trava_br($a['data']) : '' ?> · <?= isset($a['valor']) ? alt_dinheiro($a['valor']) : '' ?></span></td>
            <td><?= trava_h(alt_acao_nome($m['ped_acao'])) ?></td>
            <td><?= trava_h(trava_br_dt($m['ped_criado'])) ?></td>
            <td><?= alt_status_html($m['ped_status']) ?></td>
            <td><?= trava_h((string)$m['ped_resposta']) ?></td></tr>
        <?php } ?>
      </table></div>
    </div>
  <?php } elseif (!$l) { ?>
    <p class="tv-muted">Para corrigir um lançamento, abra a lista de entradas ou saídas e toque no lápis ✏️ ao lado dele.</p>
  <?php } ?>
</div></body></html>
