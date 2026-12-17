<?php
/** Tela: candidatos e certificados de batismo. */
require __DIR__ . '/cert_inicio.php';

$aviso = '';
if (cert_post('acao') === 'alterar') {
    $id = (int)cert_post('idBatismo');
    $nm = cert_post('nome');
    if ($id && $nm !== '') {
        cert_q("UPDATE tb_batismo SET mem_nome = '" . cert_esc($nm) . "',
                mem_idCongregacao = " . (int)cert_post('congregacao', 1) . ",
                mem_sexo = " . (int)cert_post('sexo', 1) . " WHERE idBatismo = " . $id);
        $aviso = 'Candidato alterado.';
    }
}

$congs = cert_congregacoes();
$q = cert_q("SELECT * FROM tb_batismo ORDER BY mem_nome ASC");
$lista = array();
if ($q) { while ($l = @mysql_fetch_assoc($q)) $lista[] = $l; }

cert_topo('Certificados de Batismo');
@include_once $CERT_PASTA . '/Menu.php';   // menu do sistema, no escopo global
cert_titulo('Certificados de Batismo');
?>
<div class="row"><div class="col-lg-12 cert-barra">
  <a href="certificados-emitidos" class="btn btn-default btn-sm"><i class="fa fa-list"></i> Certificados emitidos</a>
  <a href="certificados-config" class="btn btn-default btn-sm"><i class="fa fa-cog"></i> Configurações</a>
  <a href="CertificadoAmostras?tipo=batismo" target="_blank" class="btn btn-default btn-sm"><i class="fa fa-eye"></i> Ver os modelos em PDF</a>
</div></div>
<?php if ($aviso) { echo '<div class="alert alert-success">' . cert_h($aviso) . '</div>'; }
if (isset($_GET['msg'])) {
  echo '<div class="alert alert-' . (cert_get('type') == '1' ? 'success' : 'warning') . '"><b>'
     . cert_h(base64_decode($_GET['msg'])) . '</b></div>';
} ?>
<div class="row"><section class="col-lg-12">
  <div class="box box-info">
    <form class="form form-horizontal" action="CadastrarCandidato" method="POST">
      <div class="box-body"><fieldset>
        <legend>Adicionar candidato</legend>
        <div class="form-group">
          <label class="col-md-1 control-label">Nome</label>
          <div class="col-md-4"><input name="nome" type="text" required placeholder="Nome completo do candidato" class="form-control input-md"></div>
          <label class="col-md-1 control-label">Congregação</label>
          <div class="col-md-2">
            <select name="congregacao" class="form-control input-md">
              <?php foreach ($congs as $id => $nm) { echo '<option value="' . (int)$id . '">' . cert_h($nm) . '</option>'; } ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="radio-inline"><input type="radio" required name="sexo" value="1"> M</label>
            <label class="radio-inline"><input type="radio" required name="sexo" value="2"> F</label>
          </div>
          <div class="col-md-2"><button type="submit" class="pull-right btn btn-primary"><i class="fa fa-save"></i> Salvar</button></div>
        </div>
      </fieldset></div>
    </form>
  </div>
</section></div>

<form action="GeraCertificadoBatismo" method="POST" target="_blank">
<div class="row">
  <section class="col-lg-7">
    <legend>Candidatos ao batismo <small>(<?= count($lista) ?>)</small></legend>
    <div class="box box-primary">
      <table class="table table-condensed table-striped table-bordered">
        <thead><tr>
          <th width="5%" class="cent"><input type="checkbox" id="todos" checked title="Marcar todos"></th>
          <th>Nome</th><th width="25%">Congregação</th><th width="18%" class="cent">Opções</th>
        </tr></thead>
        <tbody>
        <?php if (!$lista) { echo '<tr><td colspan="4" class="cent">Nenhum candidato cadastrado.</td></tr>'; }
        foreach ($lista as $c) {
          $cg = (int)$c['mem_idCongregacao']; ?>
          <tr>
            <td class="cent" style="vertical-align:middle"><input type="checkbox" class="cand" name="ids[]" value="<?= (int)$c['idBatismo'] ?>" checked></td>
            <td style="vertical-align:middle"><?= cert_h($c['mem_nome']) ?></td>
            <td style="vertical-align:middle"><?= cert_h(isset($congs[$cg]) ? $congs[$cg] : '') ?></td>
            <td class="cent" style="vertical-align:middle">
              <button type="button" class="btn btn-xs btn-default" onclick="editar(<?= (int)$c['idBatismo'] ?>,'<?= cert_h(addslashes($c['mem_nome'])) ?>',<?= $cg ?>,<?= (int)$c['mem_sexo'] ?>)"><i class="fa fa-pencil"></i> Alterar</button>
              <button type="button" class="btn btn-xs btn-danger" onclick="excluir(<?= (int)$c['idBatismo'] ?>)"><i class="fa fa-trash"></i></button>
            </td>
          </tr>
        <?php } ?>
        </tbody>
      </table>
    </div>
    <?php if ($lista) { ?><a href="#" class="btn btn-danger btn-sm pull-right" onclick="excluirTodos()">Excluir TODOS os candidatos</a><?php } ?>
  </section>
  <section class="col-lg-5">
    <div class="box box-primary">
      <div class="box-header with-border"><h3 class="box-title">Gerar os certificados</h3></div>
      <div class="box-body">
        <div class="form-group">
          <label for="dataBatismo">Data do batismo</label>
          <input type="text" name="dataBatismo" id="dataBatismo" class="form-control date" value="<?= date('d/m/Y') ?>" autocomplete="off">
        </div>
        <div class="form-group">
          <label for="ministrante">Ministrante <small>(opcional)</small></label>
          <input type="text" name="ministrante" id="ministrante" class="form-control" placeholder="Pastor que ministrou o batismo">
        </div>
        <label>Modelo</label>
        <?php cert_caixa_modelos('batismo', $CERT_CFG['modelo_batismo']); ?>
      </div>
      <div class="box-footer">
        <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-print"></i> Gerar certificados dos marcados</button>
      </div>
    </div>
  </section>
</div>
</form>

<div id="mod-editar" class="modal fade" tabindex="-1" role="dialog">
  <div class="modal-dialog"><div class="modal-content">
    <form method="POST" action="batismo">
      <input type="hidden" name="acao" value="alterar">
      <input type="hidden" name="idBatismo" id="e-id">
      <div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button><h4 class="modal-title">Alterar candidato</h4></div>
      <div class="modal-body">
        <div class="form-group"><label>Nome</label><input type="text" name="nome" id="e-nome" class="form-control" required></div>
        <div class="form-group"><label>Congregação</label>
          <select name="congregacao" id="e-cong" class="form-control">
            <?php foreach ($congs as $id => $nm) { echo '<option value="' . (int)$id . '">' . cert_h($nm) . '</option>'; } ?>
          </select>
        </div>
        <div class="form-group"><label>Sexo</label><br>
          <label class="radio-inline"><input type="radio" name="sexo" value="1" id="e-m"> Masculino</label>
          <label class="radio-inline"><input type="radio" name="sexo" value="2" id="e-f"> Feminino</label>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Fechar</button>
        <button type="submit" class="btn btn-primary">Salvar</button></div>
    </form>
  </div></div>
</div>
<script>
function excluir(id){ if(confirm("Deseja realmente excluir o candidato?")) window.location.href="ExcluirCandidato?id="+id; }
function excluirTodos(){ if(confirm("Deseja realmente excluir TODOS os candidatos cadastrados?")) window.location.href="ExcluirTodosCandidatos"; }
function editar(id,nome,cong,sexo){
  document.getElementById("e-id").value=id;
  document.getElementById("e-nome").value=nome;
  document.getElementById("e-cong").value=cong;
  document.getElementById(sexo==2?"e-f":"e-m").checked=true;
  $("#mod-editar").modal("show");
}
$(function(){ $("#todos").on("change", function(){ $(".cand").prop("checked", this.checked); }); });
</script>
<?php cert_fim_conteudo();
@include_once $CERT_PASTA . '/rodape.php';
cert_fim_pagina(); ?>
