<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Aprovação dos pedidos de correção/exclusão de lançamentos — só o administrador (pastor presidente)
require_once __DIR__ . '/../_alteracao.php';
list($uid, $niv, $unome) = trava_sessao();
if ($uid <= 0) { header('Location: /'); exit; }
$tk = trava_token();
$msg = ''; $tipoMsg = '';
if ($niv === 1 && $_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!trava_token_ok()) { $msg = 'A página expirou. Tente de novo.'; $tipoMsg = 'erro'; }
  else {
    $idPed = (int)(isset($_POST['ped']) ? $_POST['ped'] : 0);
    $resp = mb_substr(trim((string)(isset($_POST['resposta']) ? $_POST['resposta'] : '')), 0, 500, 'UTF-8');
    $aprovar = isset($_POST['decisao']) && $_POST['decisao'] === 'aprovar';
    if (!$aprovar && $resp === '') { $msg = 'Para recusar, escreva o motivo da recusa (quem pediu vai ver).'; $tipoMsg = 'erro'; }
    else { list($ok, $m) = alt_responder($idPed, $aprovar, $resp); $msg = $m; $tipoMsg = $ok ? 'ok' : 'erro'; }
  }
}
$pend = $niv === 1 ? alt_linhas("SELECT * FROM tb_alteracao_pedido WHERE ped_status = 'pendente' ORDER BY idPed") : array();
$hist = $niv === 1 ? alt_linhas("SELECT * FROM tb_alteracao_pedido WHERE ped_status <> 'pendente' ORDER BY idPed DESC LIMIT 60") : array();
?><!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Aprovar correções</title><link rel="shortcut icon" href="/img/favicon.png"><?= alt_css() ?></head>
<body class="tv-body"><div class="tv-caixa">
  <div class="alt-topo"><h2>✅ Pedidos de correção e exclusão</h2><a class="tv-btn tv-sec" href="/admin/">← Painel</a></div>
  <?php if ($niv !== 1) { ?>
    <div class="tv-msg erro">Somente o administrador (pastor presidente) pode aprovar correções de lançamentos.</div>
  <?php } else { ?>
  <p class="tv-muted">Tesoureiros, Missões e departamentos não alteram nem excluem lançamentos sozinhos: eles enviam o pedido com o motivo e a mudança só acontece quando você aprova aqui. Tudo fica registrado.</p>
  <?php if ($msg) { ?><div class="tv-msg <?= $tipoMsg ?>"><?= trava_h($msg) ?></div><?php } ?>

  <?php if (!$pend) { ?>
    <div class="tv-msg ok">Nenhum pedido aguardando. Tudo em dia.</div>
  <?php } foreach ($pend as $p) {
    $antes = alt_dejson($p['ped_antes']); $depois = alt_dejson($p['ped_depois']);
    $atual = alt_lanc($p['ped_tipo'], $p['ped_idLanc']);
    $mudou = $atual && (abs((float)$atual['valor'] - (float)(isset($antes['valor']) ? $antes['valor'] : 0)) > 0.004 || $atual['data'] !== (isset($antes['data']) ? $antes['data'] : ''));
  ?>
    <div class="alt-card" style="border-color:<?= $p['ped_acao'] === 'excluir' ? '#fecaca' : '#fde68a' ?>">
      <h3><?= $p['ped_acao'] === 'excluir' ? '🗑️ Excluir' : '✏️ Corrigir' ?> <?= alt_tipo_nome($p['ped_tipo']) ?> nº <?= str_pad((int)$p['ped_idLanc'], 4, '0', STR_PAD_LEFT) ?> <span class="tv-muted" style="font-weight:400">· <?= trava_h($p['ped_origem']) ?></span></h3>
      <div class="alt-meta">Pedido nº <?= (int)$p['idPed'] ?> · por <b><?= trava_h($p['ped_nomeUsuario']) ?></b> (<?= trava_h(trava_nivel_nome($p['ped_nivel'])) ?>) em <?= trava_h(trava_br_dt($p['ped_criado'])) ?></div>
      <?= alt_campos_html($antes, $depois, $p['ped_acao']) ?>
      <div class="alt-meta">Motivo:</div>
      <div class="alt-motivo"><?= trava_h($p['ped_motivo']) ?></div>
      <?php if (!$atual) { ?><div class="tv-msg erro">Este lançamento não existe mais. Recuse o pedido para encerrá-lo.</div><?php } elseif ($mudou) { ?><div class="tv-msg erro">Atenção: o lançamento foi mudado depois do pedido (agora está <?= trava_br($atual['data']) ?>, <?= alt_dinheiro($atual['valor']) ?>). Confira antes de aprovar.</div><?php } ?>
      <form method="post"><input type="hidden" name="tk" value="<?= trava_h($tk) ?>"><input type="hidden" name="ped" value="<?= (int)$p['idPed'] ?>">
        <div class="alt-bloco"><label>Resposta (opcional para aprovar, obrigatória para recusar)</label><input name="resposta" maxlength="500" placeholder="Ex.: Conferido com o recibo."></div>
        <div class="alt-acoes">
          <?php if ($atual) { ?><button class="tv-btn verde" name="decisao" value="aprovar" onclick="return confirm('<?= $p['ped_acao'] === 'excluir' ? 'Aprovar e EXCLUIR este lançamento?' : 'Aprovar e aplicar esta correção?' ?>')">Aprovar</button><?php } ?>
          <button class="tv-btn vermelho" name="decisao" value="recusar">Recusar</button>
        </div>
      </form>
    </div>
  <?php } ?>

  <?php if ($hist) { ?>
    <div class="alt-card">
      <h3>Histórico</h3>
      <div style="overflow-x:auto"><table>
        <tr><th>Nº</th><th>Lançamento</th><th>Pedido</th><th>Quem pediu</th><th>Motivo</th><th>Situação</th><th>Respondido</th></tr>
        <?php foreach ($hist as $h) { $a = alt_dejson($h['ped_antes']); $d = alt_dejson($h['ped_depois']); ?>
          <tr><td><?= (int)$h['idPed'] ?></td>
            <td><?= alt_tipo_nome($h['ped_tipo']) ?> nº <?= (int)$h['ped_idLanc'] ?><br><span class="tv-muted"><?= trava_h($h['ped_origem']) ?></span></td>
            <td><?= trava_h(alt_acao_nome($h['ped_acao'])) ?><br><span class="tv-muted"><?php
              if ($h['ped_acao'] === 'excluir') echo (isset($a['data']) ? trava_br($a['data']) : '') . ' · ' . (isset($a['valor']) ? alt_dinheiro($a['valor']) : '');
              else { $p2 = array(); if (isset($d['data'])) $p2[] = 'data ' . trava_br(isset($a['data']) ? $a['data'] : '') . ' → ' . trava_br($d['data']); if (isset($d['valor'])) $p2[] = 'valor ' . alt_dinheiro(isset($a['valor']) ? $a['valor'] : 0) . ' → ' . alt_dinheiro($d['valor']); if (isset($d['nome'])) $p2[] = 'nome'; if (isset($d['op'])) $p2[] = 'tipo'; echo trava_h(implode('; ', $p2)); }
            ?></span></td>
            <td><?= trava_h($h['ped_nomeUsuario']) ?><br><span class="tv-muted"><?= trava_h(trava_br_dt($h['ped_criado'])) ?></span></td>
            <td><?= trava_h($h['ped_motivo']) ?></td>
            <td><?= alt_status_html($h['ped_status']) ?><?php if ($h['ped_resposta'] !== null && $h['ped_resposta'] !== '') echo '<br><span class="tv-muted">' . trava_h($h['ped_resposta']) . '</span>'; ?></td>
            <td><?= trava_h((string)$h['ped_nomeAdmin']) ?><br><span class="tv-muted"><?= trava_h(trava_br_dt($h['ped_respondido'])) ?></span></td></tr>
        <?php } ?>
      </table></div>
    </div>
  <?php } ?>
  <?php } ?>
</div></body></html>
