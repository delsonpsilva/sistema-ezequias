<?php
require_once __DIR__ . '/_lanc.php';
if (!obra_admin()) { obra_aviso('Só o pastor presidente aprova pedidos.', 'erro'); obra_volta('index.php'); }

if (obra_post_ok()) {
  $s = obra_linha("SELECT * FROM tb_obra_solicitacao WHERE idSolic = ? AND os_status = 0", array((int)($_POST['sid'] ?? 0)));
  if ($s) {
    $obs = mb_substr(trim($_POST['obs'] ?? ''), 0, 600);
    $l = obra_lanc_get($s['os_idLanc']);
    if (($_POST['decisao'] ?? '') === 'aprovar' && $l && $l['ol_status'] == 1) {
      $motivo = $s['os_motivo'] . ' (pedido de ' . obra_usuario_nome($s['os_solicitante']) . ', aprovado)';
      if ($s['os_tipo'] === 'excluir') obra_aplicar_exclusao($l['idLanc'], $motivo);
      else obra_aplicar_alteracao($l['idLanc'], json_decode($s['os_dados'], true) ?: array(), $motivo);
      obra_q("UPDATE tb_obra_solicitacao SET os_status = 1, os_decidido_por = ?, os_decidido_em = NOW(), os_obs = ? WHERE idSolic = ?", array(obra_uid(), $obs, $s['idSolic']));
      obra_aviso('Pedido aprovado e aplicado.');
    } else {
      obra_q("UPDATE tb_obra_solicitacao SET os_status = 2, os_decidido_por = ?, os_decidido_em = NOW(), os_obs = ? WHERE idSolic = ?", array(obra_uid(), $obs, $s['idSolic']));
      if ($l) obra_log($l['ol_idObra'], $l['idLanc'], 'recusou_pedido', 'Pedido de ' . $s['os_tipo'] . ' recusado' . ($obs ? ': ' . $obs : ''));
      obra_aviso('Pedido recusado. O lançamento continua como estava.');
    }
  }
  obra_volta('solicitacoes.php');
}

$pend = obra_linhas("SELECT s.*, l.*, o.obr_nome FROM tb_obra_solicitacao s JOIN tb_obra_lanc l ON l.idLanc = s.os_idLanc JOIN tb_obra o ON o.idObra = l.ol_idObra WHERE s.os_status = 0 ORDER BY s.idSolic");
$feitas = obra_linhas("SELECT s.*, l.ol_idObra, o.obr_nome FROM tb_obra_solicitacao s JOIN tb_obra_lanc l ON l.idLanc = s.os_idLanc JOIN tb_obra o ON o.idObra = l.ol_idObra WHERE s.os_status > 0 ORDER BY s.os_decidido_em DESC LIMIT 30");
$forn = array(); foreach (obra_linhas("SELECT idFornecedor, of_nome FROM tb_obra_fornecedor") as $f) $forn[$f['idFornecedor']] = $f['of_nome'];
$rot = array('ol_data' => 'Data', 'ol_valor' => 'Valor', 'ol_categoria' => 'Categoria', 'ol_origem' => 'Local', 'ol_idFornecedor' => 'Fornecedor', 'ol_forma' => 'Forma', 'ol_descricao' => 'Descrição', 'ol_documento' => 'Documento');
$fmt = function ($c, $v) use ($forn) {
  if ($c === 'ol_valor') return obra_moeda($v);
  if ($c === 'ol_data') return obra_data_br($v);
  if ($c === 'ol_idFornecedor') return $v ? ($forn[$v] ?? '#' . $v) : '—';
  return (string)$v === '' ? '—' : $v;
};
obra_topo('Aprovações', 'solic', obra_atual(false));
?>
<h1>Aprovações do pastor presidente</h1>
<?php if (!$pend): ?><div class="box vazio"><i class="fa fa-check-circle" style="color:#86efac"></i><p>Nenhum pedido aguardando.</p></div><?php endif; ?>
<?php foreach ($pend as $p): $d = $p['os_tipo'] === 'alterar' ? (json_decode($p['os_dados'], true) ?: array()) : array(); ?>
  <div class="box">
    <div class="acoes" style="justify-content:space-between"><h2 style="margin:0"><?= $p['os_tipo'] === 'excluir' ? '<span class="tag s">EXCLUIR</span>' : '<span class="tag a">ALTERAR</span>' ?> Lançamento <a href="lancamento.php?id=<?= $p['idLanc'] ?>&obra=<?= $p['ol_idObra'] ?>">nº <?= $p['idLanc'] ?></a> · <?= h($p['obr_nome']) ?></h2>
      <small class="clip">Pedido de <b><?= h(obra_usuario_nome($p['os_solicitante'])) ?></b> em <?= date('d/m/Y H:i', strtotime($p['os_criado_em'])) ?></small></div>
    <p><b>Motivo:</b> <?= h($p['os_motivo']) ?></p>
    <div class="rol"><table class="tab"><tr><th>Campo</th><th>Como está</th><?= $d ? '<th>Como ficará</th>' : '' ?></tr>
    <?php foreach ($rot as $c => $r):
      if ($c === 'ol_origem' && $p['ol_tipo'] === 'S') continue; if ($c === 'ol_idFornecedor' && $p['ol_tipo'] === 'E') continue;
      $novo = $d ? (array_key_exists($c, $d) ? $d[$c] : $p[$c]) : null;
      if ($c === 'ol_idFornecedor' && !empty($d['_fornecedor_novo'])) { $novoTxt = $d['_fornecedor_novo'] . ' (novo)'; } else $novoTxt = $d ? $fmt($c, $novo) : '';
      $mudou = $d && (string)$novoTxt !== (string)$fmt($c, $p[$c]); ?>
      <tr><td><?= $r ?></td><td><?= h($fmt($c, $p[$c])) ?></td><?php if ($d): ?><td style="<?= $mudou ? 'background:#fffbeb;font-weight:600' : '' ?>"><?= h($novoTxt) ?></td><?php endif; ?></tr>
    <?php endforeach; ?></table></div>
    <form class="f" method="post" style="margin-top:12px"><?= obra_token_campo() ?><input type="hidden" name="sid" value="<?= $p['idSolic'] ?>">
      <div class="campo"><label>Observação (opcional)</label><input type="text" name="obs" maxlength="600"></div>
      <div class="acoes"><button class="btn ver" name="decisao" value="aprovar" data-confirma="Aprovar e aplicar este pedido?"><i class="fa fa-check"></i> Aprovar</button><button class="btn ver2" name="decisao" value="recusar"><i class="fa fa-times"></i> Recusar</button></div>
    </form>
  </div>
<?php endforeach; ?>
<?php if ($feitas): ?><div class="box"><h2>Decididos recentemente</h2><div class="rol"><table class="tab">
  <?php foreach ($feitas as $f): ?><tr><td style="white-space:nowrap"><?= date('d/m/Y', strtotime($f['os_decidido_em'])) ?></td><td><?= $f['os_status'] == 1 ? '<span class="tag e">APROVADO</span>' : '<span class="tag c">RECUSADO</span>' ?></td><td><?= $f['os_tipo'] === 'excluir' ? 'Excluir' : 'Alterar' ?> nº <a href="lancamento.php?id=<?= $f['os_idLanc'] ?>&obra=<?= $f['ol_idObra'] ?>"><?= $f['os_idLanc'] ?></a> — <?= h($f['os_motivo']) ?></td><td class="clip"><?= h(obra_usuario_nome($f['os_solicitante'])) ?></td></tr><?php endforeach; ?>
</table></div></div><?php endif; ?>
<?php obra_rodape();
