<?php
/** Tela: certificado de apresentação de criança. */
require __DIR__ . '/cert_inicio.php';
$congs = cert_congregacoes();
cert_topo('Certificado de Apresentação de Criança');
@include_once $CERT_PASTA . '/Menu.php';   // menu do sistema, no escopo global
cert_titulo('Certificado de Apresentação de Criança');
?>
<div class="row"><div class="col-lg-12 cert-barra">
  <a href="certificados-emitidos" class="btn btn-default btn-sm"><i class="fa fa-list"></i> Certificados emitidos</a>
  <a href="certificados-config" class="btn btn-default btn-sm"><i class="fa fa-cog"></i> Configurações</a>
  <a href="CertificadoAmostras?tipo=apresentacao" target="_blank" class="btn btn-default btn-sm"><i class="fa fa-eye"></i> Ver os modelos em PDF</a>
</div></div>
<form class="form form-horizontal" action="GerarCertificadoApresentacao" method="POST" target="_blank">
<div class="row">
  <section class="col-lg-7">
    <div class="box box-info">
      <div class="box-body"><fieldset><br>
        <legend>Dados da criança</legend>
        <div class="form-group">
          <label class="col-md-3 control-label" for="nome">Nome</label>
          <div class="col-md-9"><input id="nome" name="nome" type="text" required placeholder="Nome completo da criança" class="form-control input-md"></div>
        </div>
        <div class="form-group">
          <label class="col-md-3 control-label" for="nascimento">Data de nascimento</label>
          <div class="col-md-4"><input name="nascimento" id="nascimento" type="text" placeholder="dd/mm/aaaa" class="form-control input-md date"></div>
          <div class="col-md-5">
            <label class="radio-inline"><input type="radio" required name="sexo" value="1"> Masculino</label>
            <label class="radio-inline"><input type="radio" required name="sexo" value="2"> Feminino</label>
          </div>
        </div>
        <div class="form-group">
          <label class="col-md-3 control-label" for="pai">Pai</label>
          <div class="col-md-9"><input id="pai" name="pai" type="text" placeholder="Nome do pai" class="form-control input-md"></div>
        </div>
        <div class="form-group">
          <label class="col-md-3 control-label" for="mae">Mãe</label>
          <div class="col-md-9"><input id="mae" name="mae" type="text" placeholder="Nome da mãe" class="form-control input-md"></div>
        </div>
        <legend>Dados da cerimônia</legend>
        <div class="form-group">
          <label class="col-md-3 control-label" for="congregacao">Congregação</label>
          <div class="col-md-5">
            <select name="congregacao" id="congregacao" class="form-control input-md">
              <?php foreach ($congs as $id => $nm) { echo '<option value="' . (int)$id . '">' . cert_h($nm) . '</option>'; } ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="col-md-3 control-label" for="data_evento">Data da apresentação</label>
          <div class="col-md-4"><input name="data_evento" id="data_evento" type="text" class="form-control input-md date" value="<?= date('d/m/Y') ?>"></div>
          <div class="col-md-5"><p class="help-block" style="margin-top:7px">É a data que sai no certificado.</p></div>
        </div>
        <div class="form-group">
          <label class="col-md-3 control-label" for="ministrante">Ministrante <small>(opcional)</small></label>
          <div class="col-md-9"><input id="ministrante" name="ministrante" type="text" placeholder="Pastor ou dirigente que apresentou a criança" class="form-control input-md"></div>
        </div>
      </fieldset></div>
      <div class="box-footer clearfix">
        <button type="submit" class="pull-right btn btn-primary"><i class="fa fa-print"></i> Gerar certificado</button>
      </div>
    </div>
  </section>
  <section class="col-lg-5">
    <div class="box box-primary">
      <div class="box-header with-border"><h3 class="box-title">Modelo do certificado</h3></div>
      <div class="box-body">
        <?php cert_caixa_modelos('apresentacao', $CERT_CFG['modelo_apresentacao']); ?>
        <p class="help-block">O modelo escolhido aqui vale só para este certificado. Para mudar o padrão da igreja, use as Configurações.</p>
      </div>
    </div>
  </section>
</div>
</form>
<?php cert_fim_conteudo();
@include_once $CERT_PASTA . '/rodape.php';
cert_fim_pagina(); ?>
