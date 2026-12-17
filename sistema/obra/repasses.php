<?php
require_once __DIR__ . '/_repasse.php';
if (!rep_pode()) { obra_aviso('Repasses entre caixas: só o pastor presidente e a tesouraria geral.', 'erro'); obra_volta(obra_minhas() ? 'index.php' : '../'); }
$hoje = date('Y-m-d');
$iniMes = date('Y-m-01');

if (obra_post_ok()) {
  $acao = $_POST['acao'] ?? '';
  $rid = (int)($_POST['rid'] ?? 0);
  $rp = $rid ? obra_linha("SELECT * FROM tb_obra_repasse WHERE idRepasse = ?", array($rid)) : null;
  $data = $_POST['data'] ?? $hoje;
  $forma = in_array($_POST['forma'] ?? '', obra_formas(), true) ? $_POST['forma'] : 'Transferência';
  $dataOk = obra_data_ok($data) && $data >= $iniMes && $data <= $hoje;

  if ($acao === 'novo') {
    $dest = $_POST['destino'] ?? ''; $lista = rep_destinos();
    $valor = obra_valor_br($_POST['valor'] ?? '');
    $motivo = mb_substr(trim($_POST['motivo'] ?? ''), 0, 600);
    $origens = rep_origens(); $orig = (int)($_POST['origem'] ?? REP_CAIXA_IGREJA);
    if (!isset($lista[$dest])) obra_aviso('Escolha para qual caixa vai o repasse.', 'erro');
    elseif (!isset($origens[$orig])) obra_aviso('Escolha de qual caixa sai o repasse.', 'erro');
    elseif ($dest === 'c' . $orig) obra_aviso('O repasse não pode sair e entrar no mesmo caixa.', 'erro');
    elseif ($valor <= 0) obra_aviso('Informe o valor do repasse.', 'erro');
    elseif (isset($_POST['agora']) && obra_admin() && !$dataOk) obra_aviso('A data do repasse tem que ser deste mês, até hoje.', 'erro');
    else {
      $status = obra_admin() ? 1 : 0;
      obra_q("INSERT INTO tb_obra_repasse (rp_destino, rp_idObra, rp_idCaixa, rp_destino_nome, rp_valor, rp_motivo, rp_status, rp_solicitante, rp_autorizado_por, rp_autorizado_em, rp_idCaixaOrigem) VALUES (?,?,?,?,?,?,?,?,?,?,?)",
        array($dest[0] === 'o' ? 'obra' : 'caixa', $dest[0] === 'o' ? (int)substr($dest, 1) : null, $dest[0] === 'c' ? (int)substr($dest, 1) : null, $lista[$dest], $valor, $motivo, $status, obra_uid(),
        obra_admin() ? obra_uid() : null, obra_admin() ? date('Y-m-d H:i:s') : null, $orig));
      $novo = (int)obra_db()->lastInsertId();
      if (isset($_POST['agora']) && obra_admin()) {
        $erro = rep_executar(obra_linha("SELECT * FROM tb_obra_repasse WHERE idRepasse = ?", array($novo)), $data, $forma);
        obra_aviso($erro ?: 'Repasse de ' . obra_moeda($valor) . ' lançado: saiu de ' . $origens[$orig] . ' e entrou no ' . $lista[$dest] . '.', $erro ? 'erro' : 'ok');
      } else obra_aviso(obra_admin() ? 'Repasse autorizado. O tesoureiro confirma quando passar o dinheiro.' : 'Pedido de repasse enviado ao pastor presidente.');
    }
    obra_volta('repasses.php');
  }
  if ($rp && $acao === 'autorizar' && obra_admin() && $rp['rp_status'] == 0) {
    obra_q("UPDATE tb_obra_repasse SET rp_status = 1, rp_autorizado_por = ?, rp_autorizado_em = NOW() WHERE idRepasse = ?", array(obra_uid(), $rid));
    if (isset($_POST['agora'])) {
      if (!$dataOk) { obra_aviso('Autorizado. A data para lançar tem que ser deste mês, até hoje — confirme abaixo.', 'erro'); obra_volta('repasses.php'); }
      $erro = rep_executar(obra_linha("SELECT * FROM tb_obra_repasse WHERE idRepasse = ?", array($rid)), $data, $forma);
      obra_aviso($erro ?: 'Repasse autorizado e lançado nos dois caixas.', $erro ? 'erro' : 'ok');
    } else obra_aviso('Repasse autorizado. Falta o tesoureiro confirmar que o dinheiro foi passado.');
    obra_volta('repasses.php');
  }
  if ($rp && $acao === 'executar' && $rp['rp_status'] == 1) {
    if (!$dataOk) { obra_aviso('A data do repasse tem que ser deste mês, até hoje.', 'erro'); obra_volta('repasses.php'); }
    $erro = rep_executar($rp, $data, $forma);
    obra_aviso($erro ?: 'Repasse de ' . obra_moeda($rp['rp_valor']) . ' lançado: saiu de ' . rep_origem_nome($rp) . ' e entrou no ' . $rp['rp_destino_nome'] . '.', $erro ? 'erro' : 'ok');
    obra_volta('repasses.php');
  }
  if ($rp && $acao === 'origem' && obra_admin()) {
    $nova = (int)($_POST['origem'] ?? 0); $erro = rep_trocar_origem($rp, $nova);
    obra_aviso($erro ?: 'Pronto: o repasse nº ' . $rid . ' agora sai de ' . (rep_origens()[$nova] ?? '') . '.', $erro ? 'erro' : 'ok');
    obra_volta('repasses.php');
  }
  if ($rp && $acao === 'recusar' && obra_admin() && $rp['rp_status'] == 0) {
    obra_q("UPDATE tb_obra_repasse SET rp_status = 3, rp_autorizado_por = ?, rp_autorizado_em = NOW(), rp_obs = ? WHERE idRepasse = ?", array(obra_uid(), mb_substr(trim($_POST['obs'] ?? ''), 0, 600), $rid));
    obra_aviso('Pedido de repasse recusado.'); obra_volta('repasses.php');
  }
  if ($rp && $acao === 'cancelar' && in_array((int)$rp['rp_status'], array(0, 1), true) && empty($rp['rp_idSaida']) && (obra_admin() || (int)$rp['rp_solicitante'] === obra_uid())) {
    obra_q("UPDATE tb_obra_repasse SET rp_status = 4 WHERE idRepasse = ?", array($rid));
    obra_aviso('Repasse cancelado.'); obra_volta('repasses.php');
  }
  obra_volta('repasses.php');
}

$destinos = rep_destinos();
$abertos = obra_linhas("SELECT * FROM tb_obra_repasse WHERE rp_status IN (0,1) ORDER BY rp_status, idRepasse");
$hist = obra_linhas("SELECT * FROM tb_obra_repasse WHERE rp_status IN (2,3,4) ORDER BY idRepasse DESC LIMIT 50");
$totMes = (float)obra_valor("SELECT COALESCE(SUM(rp_valor),0) FROM tb_obra_repasse WHERE rp_status = 2 AND rp_data >= ?", array($iniMes));
$formaSel = function () { $h = '<select name="forma">'; foreach (obra_formas() as $f) $h .= '<option' . ($f === 'Transferência' ? ' selected' : '') . '>' . h($f) . '</option>'; return $h . '</select>'; };
obra_topo('Repasses entre caixas', 'rep', obra_atual(false));
?>
<h1><i class="fa fa-exchange"></i> Repasses entre caixas</h1>
<div class="aviso info"><i class="fa fa-info-circle"></i> O repasse sai do <b>caixa da Igreja ou do Fundo Patrimonial da Igreja</b> — você escolhe em "De qual caixa sai" (fica lançado como saída no caixa de onde saiu) e entra no caixa escolhido — Construção, Missões, Fundo Patrimonial ou departamento — já registrado dos dois lados. Só acontece com <b>autorização do pastor presidente</b>. Lançados neste mês: <b><?= obra_moeda($totMes) ?></b>.</div>

<div class="grid2">
  <form class="box f" method="post"><?= obra_token_campo() ?><input type="hidden" name="acao" value="novo">
    <h2><?= obra_admin() ? 'Autorizar um repasse' : 'Pedir um repasse ao pastor' ?></h2>
    <div class="campo"><label>De qual caixa sai</label><select name="origem" required><?php foreach (rep_origens() as $k => $n): ?><option value="<?= (int)$k ?>"><?= h($n) ?></option><?php endforeach; ?></select></div>
    <div class="campo"><label>Para qual caixa</label><select name="destino" required><option value="">— escolha —</option>
      <?php foreach ($destinos as $k => $n): ?><option value="<?= h($k) ?>"><?= h($n) ?></option><?php endforeach; ?></select></div>
    <div class="linha"><div class="campo"><label>Valor (R$)</label><input type="text" class="moeda" name="valor" inputmode="decimal" placeholder="0,00" required></div></div>
    <div class="campo"><label>Motivo / observação</label><input type="text" name="motivo" maxlength="600" placeholder="Ex.: parte das ofertas de outubro para a obra"></div>
    <?php if (obra_admin()): ?>
      <div class="linha"><div class="campo"><label>Data (se for lançar agora)</label><input type="date" name="data" min="<?= $iniMes ?>" max="<?= $hoje ?>" value="<?= $hoje ?>"></div>
      <div class="campo"><label>Forma</label><?= $formaSel() ?></div></div>
      <div class="acoes"><button class="btn pri" type="submit"><i class="fa fa-check"></i> Autorizar (tesoureiro confirma)</button>
        <button class="btn ver" type="submit" name="agora" value="1" data-confirma="Lançar agora? Sai do caixa de origem escolhido e entra no caixa de destino."><i class="fa fa-bolt"></i> Autorizar e lançar agora</button></div>
    <?php else: ?>
      <button class="btn pri" type="submit"><i class="fa fa-paper-plane"></i> Enviar pedido ao pastor</button>
    <?php endif; ?>
  </form>

  <div class="box"><h2>Em andamento</h2>
    <?php if (!$abertos): ?><p class="clip">Nenhum repasse aguardando.</p><?php endif; ?>
    <?php foreach ($abertos as $r): ?>
      <div style="border:1px solid #e5e7eb;border-radius:10px;padding:12px;margin-bottom:10px">
        <div class="acoes" style="justify-content:space-between"><b><?= obra_moeda($r['rp_valor']) ?> · <?= h(rep_origem_nome($r)) ?> → <?= h($r['rp_destino_nome']) ?></b><span class="tag <?= $r['rp_status'] == 0 ? 'a' : 'e' ?>"><?= h(rep_status_nome($r['rp_status'])) ?></span></div>
        <small class="clip">Nº <?= $r['idRepasse'] ?> · pedido por <?= h(obra_usuario_nome($r['rp_solicitante'])) ?> em <?= date('d/m/Y H:i', strtotime($r['rp_criado_em'])) ?><?= $r['rp_motivo'] !== '' ? ' · ' . h($r['rp_motivo']) : '' ?></small>
        <?php if ($r['rp_obs'] !== ''): ?><div class="aviso erro" style="margin:8px 0 0"><?= h($r['rp_obs']) ?></div><?php endif; ?>
        <form method="post" class="f" style="margin-top:10px"><?= obra_token_campo() ?><input type="hidden" name="rid" value="<?= $r['idRepasse'] ?>">
          <?php if ($r['rp_status'] == 1 || obra_admin()): ?>
            <div class="linha"><div class="campo" style="margin-bottom:8px"><label>Data em que o dinheiro foi passado</label><input type="date" name="data" min="<?= $iniMes ?>" max="<?= $hoje ?>" value="<?= $hoje ?>"></div>
            <div class="campo" style="margin-bottom:8px"><label>Forma</label><?= $formaSel() ?></div></div>
          <?php endif; ?>
          <div class="acoes">
            <?php if ($r['rp_status'] == 0 && obra_admin()): ?>
              <button class="btn pri" name="acao" value="autorizar"><i class="fa fa-check"></i> Autorizar</button>
              <button class="btn ver" name="acao" value="autorizar" onclick="this.form.insertAdjacentHTML('beforeend','<input type=hidden name=agora value=1>')"><i class="fa fa-bolt"></i> Autorizar e lançar</button>
              <button class="btn ver2" name="acao" value="recusar" data-confirma="Recusar este pedido de repasse?"><i class="fa fa-times"></i> Recusar</button>
            <?php elseif ($r['rp_status'] == 1): ?>
              <button class="btn ver" name="acao" value="executar" data-confirma="Confirmar o repasse? Será lançada a saída no caixa de origem e a entrada no caixa de destino."><i class="fa fa-check-circle"></i> Confirmar repasse</button>
            <?php endif; ?>
            <?php if (empty($r['rp_idSaida']) && (obra_admin() || (int)$r['rp_solicitante'] === obra_uid())): ?><button class="btn" name="acao" value="cancelar" data-confirma="Cancelar este repasse?"><i class="fa fa-ban"></i> Cancelar</button><?php endif; ?>
          </div>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="box"><h2><i class="fa fa-history"></i> Histórico de repasses</h2>
  <?php if (!$hist): ?><p class="clip">Nenhum repasse ainda.</p><?php else: ?>
  <div class="rol"><table class="tab"><tr><th>Nº</th><th>Data</th><th>Destino</th><th class="dir">Valor</th><th>Situação</th><th class="esconde">Registros</th></tr>
  <?php foreach ($hist as $r): ?><tr>
    <td><?= $r['idRepasse'] ?></td><td><?= $r['rp_data'] ? obra_data_br($r['rp_data']) : date('d/m/Y', strtotime($r['rp_criado_em'])) ?></td>
    <td><?= h($r['rp_destino_nome']) ?><?= $r['rp_motivo'] !== '' ? '<br><small class="clip">' . h($r['rp_motivo']) . '</small>' : '' ?></td>
    <td class="dir"><?= obra_num($r['rp_valor']) ?></td>
    <td><span class="tag <?= $r['rp_status'] == 2 ? 'e' : 'c' ?>"><?= h(rep_status_nome($r['rp_status'])) ?></span><?= $r['rp_status'] == 2 ? '<br><small class="clip">por ' . h(obra_usuario_nome($r['rp_executado_por'])) . ', autorizado por ' . h(obra_usuario_nome($r['rp_autorizado_por'])) . '</small>' : '' ?></td>
    <td class="esconde" style="font-size:13px"><?= $r['rp_idSaida'] ? 'Saída nº ' . $r['rp_idSaida'] . ' (' . h(rep_origem_nome($r)) . ')' : '' ?><?= $r['rp_idEntrada'] ? '<br>Entrada nº ' . $r['rp_idEntrada'] : '' ?><?= $r['rp_idLanc'] && obra_papel($r['rp_idObra']) ? '<br><a href="lancamento.php?id=' . $r['rp_idLanc'] . '&obra=' . $r['rp_idObra'] . '">Lançamento nº ' . $r['rp_idLanc'] . ' na obra</a>' : '' ?><?php if (obra_admin() && $r['rp_status'] == 2 && $r['rp_idSaida'] && (string)$r['rp_data'] >= $iniMes): foreach (rep_origens() as $k => $n): if ($k !== rep_origem_id($r) && !($r['rp_destino'] !== 'obra' && (int)$r['rp_idCaixa'] === $k)): ?><form method="post" style="margin-top:6px"><?= obra_token_campo() ?><input type="hidden" name="acao" value="origem"><input type="hidden" name="rid" value="<?= (int)$r['idRepasse'] ?>"><input type="hidden" name="origem" value="<?= (int)$k ?>"><button class="btn" style="padding:3px 8px;font-size:12px" data-confirma="Trocar a origem deste repasse para <?= h($n) ?>?"><i class="fa fa-exchange"></i> Passar para <?= h($n) ?></button></form><?php endif; endforeach; endif; ?></td>
  </tr><?php endforeach; ?></table></div><?php endif; ?>
</div>
<?php obra_rodape();
