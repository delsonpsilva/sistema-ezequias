<?php
/** Tela: configurações dos certificados. */
require __DIR__ . '/cert_inicio.php';

$soLeitura = ($CERT_NIVEL !== 1);
$aviso = ''; $erro = '';

function cert_sobe_imagem($campo, $destino, &$erro)
{
    if (empty($_FILES[$campo]['name']) || $_FILES[$campo]['error'] !== UPLOAD_ERR_OK) return '';
    $ext = strtolower(pathinfo($_FILES[$campo]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, array('png', 'jpg', 'jpeg'))) { $erro = 'A assinatura precisa ser PNG ou JPG.'; return ''; }
    if ($_FILES[$campo]['size'] > 3 * 1024 * 1024) { $erro = 'A imagem passa de 3 MB.'; return ''; }
    $info = @getimagesize($_FILES[$campo]['tmp_name']);
    if (!$info) { $erro = 'O arquivo enviado não é uma imagem válida.'; return ''; }
    $nome = $destino . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    if (!@move_uploaded_file($_FILES[$campo]['tmp_name'], CERT_IMG . '/' . $nome)) {
        $erro = 'Não consegui gravar a imagem na pasta img/commom.'; return '';
    }
    @chmod(CERT_IMG . '/' . $nome, 0644);
    return $nome;
}

if (!$soLeitura && cert_post('acao') === 'salvar') {
    $novo = array(
        'igreja_nome'      => cert_post('igreja_nome'),
        'igreja_completo'  => cert_post('igreja_completo'),
        'endereco'         => cert_post('endereco'),
        'cidade'           => cert_post('cidade'),
        'presidente_nome'  => cert_post('presidente_nome'),
        'presidente_cargo' => cert_post('presidente_cargo'),
        'secretario_nome'  => cert_post('secretario_nome'),
        'secretario_cargo' => cert_post('secretario_cargo'),
        'vers_apresentacao'=> cert_post('vers_apresentacao'),
        'vers_batismo'     => cert_post('vers_batismo'),
        'modelo_apresentacao' => cert_post('modelo_apresentacao', 'dourado'),
        'modelo_batismo'      => cert_post('modelo_batismo', 'dourado'),
        'qr_ativo'         => cert_post('qr_ativo') ? 1 : 0,
        'registro_ativo'   => cert_post('registro_ativo') ? 1 : 0,
        'livro'            => max(1, (int)cert_post('livro', 1)),
    );
    if (cert_post('limpar_pres')) $novo['presidente_assin'] = '';
    if (cert_post('limpar_sec'))  $novo['secretario_assin'] = '';
    $a = cert_sobe_imagem('arq_pres', 'sig-presidente-cert', $erro); if ($a) $novo['presidente_assin'] = $a;
    $b = cert_sobe_imagem('arq_sec',  'sig-secretario-cert', $erro); if ($b) $novo['secretario_assin'] = $b;
    if (cert_cfg_grava($novo)) { $aviso = 'Configurações salvas.'; $CERT_CFG = cert_cfg(); }
    else { $erro = $erro ?: 'Não consegui gravar o arquivo de configuração (permissão da pasta).'; }
}

cert_topo('Configurações dos Certificados');
@include_once $CERT_PASTA . '/Menu.php';   // menu do sistema, no escopo global
cert_titulo('Configurações dos Certificados');
$c = $CERT_CFG;
?>
<div class="row"><div class="col-lg-12 cert-barra">
  <a href="apresentacao-infantil" class="btn btn-default btn-sm"><i class="fa fa-child"></i> Apresentação de criança</a>
  <a href="batismo" class="btn btn-default btn-sm"><i class="fa fa-tint"></i> Batismo</a>
  <a href="certificados-emitidos" class="btn btn-default btn-sm"><i class="fa fa-list"></i> Certificados emitidos</a>
</div></div>
<?php if ($aviso) echo '<div class="alert alert-success">' . cert_h($aviso) . '</div>';
      if ($erro)  echo '<div class="alert alert-warning">' . cert_h($erro) . '</div>';
      if ($soLeitura) echo '<div class="alert alert-info">Só o administrador geral pode alterar estas configurações.</div>'; ?>
<form method="POST" action="certificados-config" enctype="multipart/form-data" class="form-horizontal">
<input type="hidden" name="acao" value="salvar">
<div class="row">
  <section class="col-lg-6">
    <div class="box box-info">
      <div class="box-header with-border"><h3 class="box-title">Identificação da igreja</h3></div>
      <div class="box-body">
        <div class="form-group"><label class="col-md-4 control-label">Nome no topo</label>
          <div class="col-md-8"><input name="igreja_nome" class="form-control" value="<?= cert_h($c['igreja_nome']) ?>"></div></div>
        <div class="form-group"><label class="col-md-4 control-label">Nome por extenso</label>
          <div class="col-md-8"><input name="igreja_completo" class="form-control" value="<?= cert_h($c['igreja_completo']) ?>"></div></div>
        <div class="form-group"><label class="col-md-4 control-label">Endereço e CNPJ</label>
          <div class="col-md-8"><textarea name="endereco" class="form-control" rows="2"><?= cert_h($c['endereco']) ?></textarea></div></div>
        <div class="form-group"><label class="col-md-4 control-label">Cidade (no rodapé)</label>
          <div class="col-md-8"><input name="cidade" class="form-control" value="<?= cert_h($c['cidade']) ?>"></div></div>
      </div>
    </div>
    <div class="box box-info">
      <div class="box-header with-border"><h3 class="box-title">Quem assina</h3></div>
      <div class="box-body">
        <div class="form-group"><label class="col-md-4 control-label">Pastor presidente</label>
          <div class="col-md-8"><input name="presidente_nome" class="form-control" value="<?= cert_h($c['presidente_nome']) ?>"></div></div>
        <div class="form-group"><label class="col-md-4 control-label">Cargo</label>
          <div class="col-md-8"><input name="presidente_cargo" class="form-control" value="<?= cert_h($c['presidente_cargo']) ?>"></div></div>
        <div class="form-group"><label class="col-md-4 control-label">Assinatura (PNG)</label>
          <div class="col-md-8"><input type="file" name="arq_pres" accept="image/png,image/jpeg">
            <p class="help-block">Atual: <?= $c['presidente_assin'] ? cert_h($c['presidente_assin']) : 'nenhuma (só a linha para assinar à mão)' ?>
            <?php if ($c['presidente_assin']) { ?><br><label><input type="checkbox" name="limpar_pres" value="1"> tirar a assinatura digitalizada</label><?php } ?></p>
          </div></div>
        <hr>
        <div class="form-group"><label class="col-md-4 control-label">Secretário(a)</label>
          <div class="col-md-8"><input name="secretario_nome" class="form-control" value="<?= cert_h($c['secretario_nome']) ?>" placeholder="Deixe em branco para sair só a linha"></div></div>
        <div class="form-group"><label class="col-md-4 control-label">Cargo</label>
          <div class="col-md-8"><input name="secretario_cargo" class="form-control" value="<?= cert_h($c['secretario_cargo']) ?>"></div></div>
        <div class="form-group"><label class="col-md-4 control-label">Assinatura (PNG)</label>
          <div class="col-md-8"><input type="file" name="arq_sec" accept="image/png,image/jpeg">
            <p class="help-block">Atual: <?= $c['secretario_assin'] ? cert_h($c['secretario_assin']) : 'nenhuma' ?>
            <?php if ($c['secretario_assin']) { ?><br><label><input type="checkbox" name="limpar_sec" value="1"> tirar a assinatura digitalizada</label><?php } ?></p>
          </div></div>
      </div>
    </div>
  </section>
  <section class="col-lg-6">
    <div class="box box-info">
      <div class="box-header with-border"><h3 class="box-title">Modelos padrão</h3></div>
      <div class="box-body">
        <label>Apresentação de criança</label>
        <?php $ms = cert_modelos_disponiveis('apresentacao');
          echo '<select name="modelo_apresentacao" class="form-control" style="margin-bottom:14px">';
          foreach ($ms as $id => $m) echo '<option value="' . cert_h($id) . '"' . ($c['modelo_apresentacao'] === $id ? ' selected' : '') . '>' . cert_h($m['nome']) . '</option>';
          echo '</select>'; ?>
        <label>Batismo</label>
        <?php $mb = cert_modelos_disponiveis('batismo');
          echo '<select name="modelo_batismo" class="form-control">';
          foreach ($mb as $id => $m) echo '<option value="' . cert_h($id) . '"' . ($c['modelo_batismo'] === $id ? ' selected' : '') . '>' . cert_h($m['nome']) . '</option>';
          echo '</select>'; ?>
      </div>
    </div>
    <div class="box box-info">
      <div class="box-header with-border"><h3 class="box-title">Versículos</h3></div>
      <div class="box-body">
        <label>Apresentação</label>
        <textarea name="vers_apresentacao" class="form-control" rows="3"><?= cert_h($c['vers_apresentacao']) ?></textarea>
        <label style="margin-top:12px">Batismo</label>
        <textarea name="vers_batismo" class="form-control" rows="3"><?= cert_h($c['vers_batismo']) ?></textarea>
      </div>
    </div>
    <div class="box box-info">
      <div class="box-header with-border"><h3 class="box-title">Registro e autenticidade</h3></div>
      <div class="box-body">
        <label><input type="checkbox" name="registro_ativo" value="1" <?= !empty($c['registro_ativo']) ? 'checked' : '' ?>> Imprimir o número de registro (livro, folha e número)</label><br>
        <label><input type="checkbox" name="qr_ativo" value="1" <?= !empty($c['qr_ativo']) ? 'checked' : '' ?>> Imprimir o QR Code de validação</label>
        <div class="form-group" style="margin-top:12px">
          <label class="col-md-4 control-label" style="padding-left:0">Livro atual</label>
          <div class="col-md-4"><input name="livro" type="number" min="1" class="form-control" value="<?= (int)$c['livro'] ?>"></div>
        </div>
        <div class="clearfix"></div>
        <p class="help-block">Cada folha do livro recebe 25 certificados. O QR Code abre a página pública de conferência, que mostra só o nome, o tipo e a data.</p>
      </div>
    </div>
  </section>
</div>
<?php if (!$soLeitura) { ?>
<div class="row"><div class="col-lg-12" style="margin-bottom:25px">
  <button type="submit" class="btn btn-primary pull-right"><i class="fa fa-save"></i> Salvar configurações</button>
</div></div>
<?php } ?>
</form>
<?php cert_fim_conteudo();
@include_once $CERT_PASTA . '/rodape.php';
cert_fim_pagina(); ?>
