<?php
require_once __DIR__ . '/_lanc.php';
$obra = obra_atual();
$idObra = (int)$obra['idObra'];
$papel = obra_papel($idObra);
$pode = obra_pode_lancar($obra);
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$l = null;
if ($id) {
  $l = obra_lanc_get($id);
  if (!$l || (int)$l['ol_idObra'] !== $idObra) { obra_aviso('Lançamento não encontrado nesta obra.', 'erro'); obra_volta('lancamentos.php'); }
}
$editar = $l && isset($_GET['editar']) && $pode && $l['ol_status'] == 1 && (empty($l['ol_idRepasse']) || obra_admin());
$tipo = $l ? $l['ol_tipo'] : (($_GET['tipo'] ?? $_POST['tipo'] ?? 'E') === 'S' ? 'S' : 'E');
$erros = array();

// ------------------- ações -------------------
if (obra_post_ok()) {
  $acao = $_POST['acao'] ?? '';
  if (!$pode && $acao !== '') { obra_aviso('Você não tem permissão para lançar neste caixa.', 'erro'); obra_volta('index.php'); }
  if ($l && !empty($l['ol_idRepasse']) && !obra_admin() && in_array($acao, array('salvar', 'excluir'), true)) { obra_aviso('Este lançamento veio de um repasse do caixa da Igreja: só o pastor presidente pode corrigir.', 'erro'); obra_volta('lancamento.php?id=' . $id); }

  if ($acao === 'salvar' && !$l) {
    list($d, $erros) = obra_ler_form($tipo);
    if (!$erros) {
      $novo = obra_inserir($idObra, $d);
      list($qa, $ea) = obra_receber_anexos($novo);
      if ($qa) obra_log($idObra, $novo, 'anexou', "$qa comprovante(s)");
      obra_aviso(($tipo === 'E' ? 'Entrada' : 'Saída') . ' de ' . obra_moeda($d['ol_valor']) . ' lançada' . ($qa ? " com $qa comprovante(s)" : '') . '.');
      foreach ($ea as $x) obra_aviso($x, 'erro');
      obra_volta(isset($_POST['outro']) ? 'lancamento.php?tipo=' . $tipo : 'lancamento.php?id=' . $novo);
    }
  }
  elseif ($acao === 'salvar' && $l && $l['ol_status'] == 1) {
    list($d, $erros) = obra_ler_form($tipo);
    $motivo = trim($_POST['motivo'] ?? '');
    if (!obra_admin() && $motivo === '') $erros[] = 'Escreva o motivo da alteração (vai para o pastor presidente aprovar).';
    if (!$erros) {
      if (obra_admin()) { obra_aplicar_alteracao($id, $d, $motivo); obra_aviso('Lançamento alterado (registrado no histórico).'); }
      elseif (obra_tem_pedido($id)) obra_aviso('Já existe um pedido aguardando o pastor para este lançamento.', 'erro');
      else { obra_solicitar($id, 'alterar', $d, $motivo); obra_aviso('Pedido de alteração enviado ao pastor presidente. O lançamento muda assim que ele aprovar.'); }
      obra_volta('lancamento.php?id=' . $id);
    }
    $editar = true;
  }
  elseif ($acao === 'excluir' && $l && $l['ol_status'] == 1) {
    $motivo = trim($_POST['motivo'] ?? '');
    if ($motivo === '') { obra_aviso('Escreva o motivo da exclusão.', 'erro'); obra_volta('lancamento.php?id=' . $id); }
    if (obra_admin()) { obra_aplicar_exclusao($id, $motivo); obra_aviso('Lançamento excluído (fica guardado no histórico).'); obra_volta('lancamentos.php'); }
    if (obra_tem_pedido($id)) obra_aviso('Já existe um pedido aguardando o pastor para este lançamento.', 'erro');
    else { obra_solicitar($id, 'excluir', null, $motivo); obra_aviso('Pedido de exclusão enviado ao pastor presidente.'); }
    obra_volta('lancamento.php?id=' . $id);
  }
  elseif ($acao === 'anexar' && $l && $l['ol_status'] == 1) {
    list($qa, $ea) = obra_receber_anexos($id);
    if ($qa) { obra_log($idObra, $id, 'anexou', "$qa comprovante(s)"); obra_aviso("$qa comprovante(s) anexado(s)."); }
    foreach ($ea as $x) obra_aviso($x, 'erro');
    if (!$qa && !$ea) obra_aviso('Escolha pelo menos um arquivo.', 'erro');
    obra_volta('lancamento.php?id=' . $id);
  }
  elseif ($acao === 'remover_anexo' && $l && obra_admin()) {
    $a = obra_linha("SELECT * FROM tb_obra_anexo WHERE idAnexo = ? AND an_idLanc = ?", array((int)$_POST['anexo'], $id));
    if ($a) { obra_q("UPDATE tb_obra_anexo SET an_status = 0 WHERE idAnexo = ?", array($a['idAnexo'])); obra_log($idObra, $id, 'removeu_anexo', $a['an_nome']); obra_aviso('Comprovante removido.'); }
    obra_volta('lancamento.php?id=' . $id);
  }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $erros[] = 'O formulário expirou. Confira os dados e salve de novo.';
  if (empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) $erros[] = 'Os arquivos enviados passaram do limite do servidor. Envie menos arquivos por vez.';
}

// valores para o formulário
$v = function ($campo, $padrao = '') use ($l) {
  $mapa = array('data' => 'ol_data', 'valor' => 'ol_valor', 'categoria' => 'ol_categoria', 'forma' => 'ol_forma', 'descricao' => 'ol_descricao', 'documento' => 'ol_documento');
  if (isset($_POST[$campo])) return $_POST[$campo];
  if ($l && isset($mapa[$campo])) return $campo === 'valor' ? obra_num($l['ol_valor']) : $l[$mapa[$campo]];
  return $padrao;
};

// ------------------- formulário (novo / editar) -------------------
if (!$l || $editar) {
  if (!$pode) { obra_aviso('Você não tem permissão para lançar neste caixa.', 'erro'); obra_volta('index.php'); }
  $origemSel = $_POST['origem'] ?? ($l ? ($l['ol_idCongregacao'] ? 'c' . $l['ol_idCongregacao'] : ($l['ol_origem'] === 'Templo Central (sede)' ? 'sede' : 'outro')) : '');
  $origemOutro = $_POST['origem_outro'] ?? ($l && $origemSel === 'outro' ? $l['ol_origem'] : '');
  $fornSel = $_POST['fornecedor'] ?? ($l ? (string)$l['ol_idFornecedor'] : '');
  $fornecedores = obra_linhas("SELECT idFornecedor, of_nome FROM tb_obra_fornecedor WHERE of_status = 1 ORDER BY of_nome");
  obra_topo($l ? 'Alterar lançamento' : ($tipo === 'E' ? 'Nova entrada' : 'Nova saída'), $l ? 'lanc' : ($tipo === 'E' ? 'novaE' : 'novaS'), $obra);
  ?>
  <h1><?= $l ? 'Alterar lançamento nº ' . $id : ($tipo === 'E' ? 'Lançar entrada' : 'Lançar saída (pagamento)') ?></h1>
  <?php foreach ($erros as $x) echo '<div class="aviso erro"><i class="fa fa-exclamation-circle"></i> ' . h($x) . '</div>'; ?>
  <?php if ($l && !obra_admin()): ?><div class="aviso info"><i class="fa fa-info-circle"></i> A alteração vai como <b>pedido</b> para o pastor presidente aprovar. Até lá, o lançamento continua como está.</div><?php endif; ?>
  <?php if (!$l): ?><div class="tipo-sel"><a class="e <?= $tipo === 'E' ? 'on' : '' ?>" href="lancamento.php?tipo=E"><i class="fa fa-arrow-down"></i> Entrada (recebemos)</a><a class="s <?= $tipo === 'S' ? 'on' : '' ?>" href="lancamento.php?tipo=S"><i class="fa fa-arrow-up"></i> Saída (pagamos)</a></div><?php endif; ?>
  <form class="f box" method="post" enctype="multipart/form-data" action="lancamento.php<?= $l ? '?id=' . $id : '' ?>">
    <?= obra_token_campo() ?><input type="hidden" name="acao" value="salvar"><input type="hidden" name="tipo" value="<?= $tipo ?>"><?php if ($l): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
    <div class="linha">
      <div class="campo"><label>Data</label><input type="date" name="data" max="<?= date('Y-m-d') ?>" value="<?= h($v('data', date('Y-m-d'))) ?>" required></div>
      <div class="campo"><label>Valor (R$)</label><input type="text" class="moeda" name="valor" inputmode="decimal" placeholder="0,00" value="<?= h($v('valor')) ?>" required></div>
      <div class="campo"><label>Categoria</label><select name="categoria" required><option value="">— escolha —</option>
        <?php foreach ($tipo === 'E' ? obra_cat_entrada() : obra_cat_saida() as $c): ?><option <?= $v('categoria') === $c ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></select></div>
      <div class="campo"><label><?= $tipo === 'E' ? 'Recebido em' : 'Pago com' ?></label><select name="forma" required><option value="">— escolha —</option>
        <?php foreach (obra_formas() as $c): ?><option <?= $v('forma') === $c ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></select></div>
    </div>
    <?php if ($tipo === 'E'): ?>
      <div class="linha">
        <div class="campo"><label>Local (de onde veio)</label><select name="origem" id="origem" required><option value="">— escolha —</option>
          <option value="sede" <?= $origemSel === 'sede' ? 'selected' : '' ?>>Templo Central (sede)</option>
          <?php foreach (obra_congregacoes() as $cid => $cn): ?><option value="c<?= $cid ?>" <?= $origemSel === 'c' . $cid ? 'selected' : '' ?>><?= h($cn) ?></option><?php endforeach; ?>
          <option value="outro" <?= $origemSel === 'outro' ? 'selected' : '' ?>>Outro (escrever)</option></select></div>
        <div class="campo" id="origemOutroBox" style="<?= $origemSel === 'outro' ? '' : 'display:none' ?>"><label>Escreva o local / origem</label><input type="text" name="origem_outro" maxlength="150" value="<?= h($origemOutro) ?>" placeholder="Ex.: Campanha do Círculo de Oração"></div>
      </div>
    <?php else: ?>
      <div class="linha">
        <div class="campo"><label>Fornecedor / construtora (a quem pagamos)</label><select name="fornecedor" id="fornecedor" required><option value="">— escolha —</option>
          <?php foreach ($fornecedores as $f): ?><option value="<?= $f['idFornecedor'] ?>" <?= $fornSel === (string)$f['idFornecedor'] ? 'selected' : '' ?>><?= h($f['of_nome']) ?></option><?php endforeach; ?>
          <option value="novo" <?= $fornSel === 'novo' ? 'selected' : '' ?>>+ Cadastrar novo fornecedor</option></select></div>
        <div class="campo" id="fornNovoBox" style="<?= $fornSel === 'novo' ? '' : 'display:none' ?>"><label>Nome do novo fornecedor</label><input type="text" name="fornecedor_novo" maxlength="150" value="<?= h($_POST['fornecedor_novo'] ?? '') ?>" placeholder="Ex.: Construtora Silva / Casa do Construtor"></div>
      </div>
    <?php endif; ?>
    <div class="linha">
      <div class="campo"><label>Descrição <small style="font-weight:400;color:#6b7280">(o que foi)</small></label><textarea name="descricao" maxlength="600" placeholder="<?= $tipo === 'E' ? 'Ex.: Oferta do culto de domingo à noite' : 'Ex.: 50 sacos de cimento + 2 milheiros de tijolo' ?>"><?= h($v('descricao')) ?></textarea></div>
      <div class="campo"><label>Nº do documento <small style="font-weight:400;color:#6b7280">(nota fiscal, recibo, comprovante — opcional)</small></label><input type="text" name="documento" maxlength="80" value="<?= h($v('documento')) ?>"></div>
    </div>
    <?php if (!$l): ?>
      <div class="campo"><label><i class="fa fa-paperclip"></i> Comprovantes <small style="font-weight:400;color:#6b7280">(foto ou PDF da nota fiscal, recibo, transferência — pode escolher vários)</small></label>
        <input type="file" name="anexos[]" multiple accept="image/jpeg,image/png,image/webp,application/pdf"></div>
    <?php else: ?>
      <div class="campo"><label>Motivo da alteração <?= obra_admin() ? '<small style="font-weight:400;color:#6b7280">(opcional para o pastor)</small>' : '' ?></label><input type="text" name="motivo" maxlength="600" value="<?= h($_POST['motivo'] ?? '') ?>" <?= obra_admin() ? '' : 'required' ?> placeholder="Ex.: valor digitado errado, o certo é R$ 350,00"></div>
    <?php endif; ?>
    <div class="acoes">
      <button class="btn <?= $tipo === 'E' ? 'ver' : 'ver2' ?>" type="submit"><i class="fa fa-check"></i> <?= $l ? (obra_admin() ? 'Salvar alteração' : 'Enviar pedido de alteração') : 'Salvar' ?></button>
      <?php if (!$l): ?><button class="btn" type="submit" name="outro" value="1"><i class="fa fa-plus"></i> Salvar e lançar outra</button><?php endif; ?>
      <a class="btn" href="<?= $l ? 'lancamento.php?id=' . $id : 'index.php' ?>">Cancelar</a>
    </div>
  </form>
  <script>
  (function(){var o=document.getElementById('origem');if(o)o.addEventListener('change',function(){document.getElementById('origemOutroBox').style.display=o.value==='outro'?'':'none';});
  var f=document.getElementById('fornecedor');if(f)f.addEventListener('change',function(){document.getElementById('fornNovoBox').style.display=f.value==='novo'?'':'none';});})();
  </script>
  <?php obra_rodape(); exit;
}

// ------------------- ver lançamento -------------------
$anexos = obra_anexos($id);
$pedido = obra_linha("SELECT * FROM tb_obra_solicitacao WHERE os_idLanc = ? AND os_status = 0 LIMIT 1", array($id));
$hist = obra_linhas("SELECT * FROM tb_obra_log WHERE lg_idLanc = ? ORDER BY idLog", array($id));
obra_topo('Lançamento nº ' . $id, 'lanc', $obra);
?>
<div class="acoes" style="justify-content:space-between"><h1>Lançamento nº <?= $id ?> <span class="tag <?= strtolower($l['ol_tipo']) ?>"><?= $l['ol_tipo'] === 'E' ? 'ENTRADA' : 'SAÍDA' ?></span><?= $l['ol_status'] ? '' : ' <span class="tag c">EXCLUÍDO</span>' ?></h1><span><?php if ($l['ol_status']) { ?><a class="btn peq" target="_blank" href="cupom.php?id=<?= $id ?>"><i class="fa fa-print"></i> Imprimir cupom</a> <?php } ?><a class="btn peq" href="lancamentos.php"><i class="fa fa-arrow-left"></i> Lançamentos</a></span></div>
<?php if ($pedido): ?><div class="aviso atencao"><i class="fa fa-hourglass-half"></i> Pedido de <b><?= $pedido['os_tipo'] === 'excluir' ? 'exclusão' : 'alteração' ?></b> aguardando o pastor presidente (motivo: <?= h($pedido['os_motivo']) ?>).<?= obra_admin() ? ' <a href="solicitacoes.php">Decidir agora</a>' : '' ?></div><?php endif; ?>
<div class="grid2">
  <div class="box"><dl class="det">
    <dt>Valor</dt><dd class="<?= $l['ol_tipo'] === 'E' ? 've' : 'vs' ?>" style="font-size:24px"><?= obra_moeda($l['ol_valor']) ?></dd>
    <dt>Data</dt><dd><?= obra_data_br($l['ol_data']) ?></dd>
    <dt>Categoria</dt><dd><?= h($l['ol_categoria']) ?></dd>
    <dt><?= $l['ol_tipo'] === 'E' ? 'Local / origem' : 'Fornecedor / construtora' ?></dt><dd><?= h($l['ol_tipo'] === 'E' ? $l['ol_origem'] : ($l['of_nome'] ?? '—')) ?></dd>
    <dt><?= $l['ol_tipo'] === 'E' ? 'Recebido em' : 'Pago com' ?></dt><dd><?= h($l['ol_forma']) ?></dd>
    <?php if ($l['ol_descricao'] !== ''): ?><dt>Descrição</dt><dd><?= nl2br(h($l['ol_descricao'])) ?></dd><?php endif; ?>
    <?php if ($l['ol_documento'] !== ''): ?><dt>Nº do documento</dt><dd><?= h($l['ol_documento']) ?></dd><?php endif; ?>
    <dt>Lançado por</dt><dd><?= h(obra_usuario_nome($l['ol_criado_por'])) ?> em <?= date('d/m/Y H:i', strtotime($l['ol_criado_em'])) ?></dd>
  </dl>
  <?php if (!empty($l['ol_idRepasse'])): ?><div class="aviso info" style="margin-top:14px"><i class="fa fa-exchange"></i> Entrada vinda do <b>repasse nº <?= (int)$l['ol_idRepasse'] ?></b> do caixa da Igreja<?= obra_admin() ? ' (<a href="repasses.php">ver repasses</a>). Se corrigir aqui, corrija também a saída no caixa da Igreja.' : '. Para corrigir, fale com o pastor presidente.' ?></div><?php endif; ?>
  <?php if ($pode && $l['ol_status'] == 1 && !$pedido && (empty($l['ol_idRepasse']) || obra_admin())): ?>
    <div class="acoes" style="margin-top:16px">
      <a class="btn" href="lancamento.php?id=<?= $id ?>&editar=1"><i class="fa fa-pencil"></i> <?= obra_admin() ? 'Alterar' : 'Pedir alteração' ?></a>
      <button class="btn" type="button" onclick="document.getElementById('excl').style.display='block';this.style.display='none'"><i class="fa fa-trash"></i> <?= obra_admin() ? 'Excluir' : 'Pedir exclusão' ?></button>
    </div>
    <form id="excl" method="post" class="f" style="display:none;margin-top:14px"><?= obra_token_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= $id ?>">
      <div class="campo"><label>Motivo da exclusão</label><input type="text" name="motivo" maxlength="600" required placeholder="Ex.: lançado em duplicidade"></div>
      <button class="btn ver2" type="submit"><i class="fa fa-trash"></i> <?= obra_admin() ? 'Confirmar exclusão' : 'Enviar pedido ao pastor' ?></button></form>
  <?php endif; ?>
  </div>
  <div class="box"><h2><i class="fa fa-paperclip"></i> Comprovantes (<?= count($anexos) ?>)</h2>
    <?php if (!$anexos): ?><p class="clip <?= $l['ol_tipo'] === 'S' ? 'sem' : '' ?>"><?= $l['ol_tipo'] === 'S' ? '<i class="fa fa-exclamation-triangle"></i> Nenhum comprovante anexado ainda.' : 'Nenhum comprovante anexado.' ?></p><?php endif; ?>
    <div class="anexos">
    <?php foreach ($anexos as $a): $img = strpos($a['an_mime'], 'image/') === 0; ?>
      <div><a class="anexo" href="anexo.php?id=<?= $a['idAnexo'] ?>" target="_blank"><div class="mini" <?= $img ? 'style="background-image:url(anexo.php?id=' . $a['idAnexo'] . ')"' : '' ?>><?= $img ? '' : '<i class="fa fa-file-pdf-o"></i>' ?></div><span title="<?= h($a['an_nome']) ?>"><?= h($a['an_nome']) ?></span></a>
      <?php if (obra_admin()): ?><form method="post" style="margin-top:4px"><?= obra_token_campo() ?><input type="hidden" name="acao" value="remover_anexo"><input type="hidden" name="anexo" value="<?= $a['idAnexo'] ?>"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn peq" data-confirma="Remover este comprovante?" type="submit"><i class="fa fa-times"></i> remover</button></form><?php endif; ?></div>
    <?php endforeach; ?>
    </div>
    <?php if ($pode && $l['ol_status'] == 1): ?>
      <form class="f" method="post" enctype="multipart/form-data" style="margin-top:16px"><?= obra_token_campo() ?><input type="hidden" name="acao" value="anexar"><input type="hidden" name="id" value="<?= $id ?>">
        <div class="campo"><label>Anexar mais comprovantes</label><input type="file" name="anexos[]" multiple accept="image/jpeg,image/png,image/webp,application/pdf" required></div>
        <button class="btn pri" type="submit"><i class="fa fa-upload"></i> Enviar</button></form>
    <?php endif; ?>
  </div>
</div>
<div class="box"><h2><i class="fa fa-history"></i> Histórico deste lançamento</h2>
  <table class="tab"><?php foreach ($hist as $hh): ?><tr><td style="white-space:nowrap"><?= date('d/m/Y H:i', strtotime($hh['lg_em'])) ?></td><td><?= h(obra_usuario_nome($hh['lg_idUsuario'])) ?></td><td><b><?= h(str_replace('_', ' ', $hh['lg_acao'])) ?></b> — <?= h($hh['lg_detalhe']) ?></td></tr><?php endforeach; ?></table>
</div>
<?php obra_rodape();
