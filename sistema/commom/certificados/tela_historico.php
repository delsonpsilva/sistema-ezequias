<?php
/** Tela: certificados emitidos, com 2ª via. */
require __DIR__ . '/cert_inicio.php';

$tipo  = cert_get('tipo');
if (!in_array($tipo, array('apresentacao', 'batismo'), true)) $tipo = '';
$busca = cert_get('b');
$lista = cert_historico($tipo, $busca);
$congs = cert_congregacoes();

cert_topo('Certificados Emitidos');
@include_once $CERT_PASTA . '/Menu.php';   // menu do sistema, no escopo global
cert_titulo('Certificados Emitidos');
?>
<div class="row"><div class="col-lg-12 cert-barra">
  <a href="apresentacao-infantil" class="btn btn-default btn-sm"><i class="fa fa-child"></i> Apresentação de criança</a>
  <a href="batismo" class="btn btn-default btn-sm"><i class="fa fa-tint"></i> Batismo</a>
  <a href="certificados-config" class="btn btn-default btn-sm"><i class="fa fa-cog"></i> Configurações</a>
</div></div>
<div class="box box-info">
  <div class="box-body">
    <form method="GET" action="certificados-emitidos" class="form-inline">
      <select name="tipo" class="form-control">
        <option value="">Todos os tipos</option>
        <option value="apresentacao" <?= $tipo === 'apresentacao' ? 'selected' : '' ?>>Apresentação de criança</option>
        <option value="batismo" <?= $tipo === 'batismo' ? 'selected' : '' ?>>Batismo</option>
      </select>
      <input type="text" name="b" class="form-control" placeholder="Procurar pelo nome" value="<?= cert_h($busca) ?>" style="width:280px">
      <button class="btn btn-primary"><i class="fa fa-search"></i> Procurar</button>
    </form>
  </div>
</div>
<div class="box box-primary">
  <table class="table table-condensed table-striped table-bordered">
    <thead><tr>
      <th width="8%">Registro</th><th>Nome</th><th width="15%">Tipo</th><th width="13%">Congregação</th>
      <th width="10%">Data</th><th width="12%" class="cent">2ª via</th>
    </tr></thead>
    <tbody>
    <?php if (!$lista) echo '<tr><td colspan="6" class="cent">Nenhum certificado emitido ainda.</td></tr>';
    foreach ($lista as $c) { $cg = (int)$c['cert_cong']; ?>
      <tr>
        <td style="vertical-align:middle"><small>L<?= str_pad($c['cert_livro'], 2, '0', STR_PAD_LEFT) ?>/F<?= str_pad($c['cert_folha'], 3, '0', STR_PAD_LEFT) ?>/Nº<?= str_pad($c['cert_numero'], 4, '0', STR_PAD_LEFT) ?></small></td>
        <td style="vertical-align:middle"><?= cert_h($c['cert_nome']) ?></td>
        <td style="vertical-align:middle"><?= $c['cert_tipo'] === 'batismo' ? 'Batismo' : 'Apresentação' ?></td>
        <td style="vertical-align:middle"><?= cert_h(isset($congs[$cg]) ? $congs[$cg] : '') ?></td>
        <td style="vertical-align:middle"><?= cert_h(cert_data_br($c['cert_data'])) ?></td>
        <td class="cent" style="vertical-align:middle">
          <a href="GerarCertificado2Via?id=<?= (int)$c['idCertificado'] ?>" target="_blank" class="btn btn-xs btn-default"><i class="fa fa-print"></i> Imprimir</a>
        </td>
      </tr>
    <?php } ?>
    </tbody>
  </table>
</div>
<?php cert_fim_conteudo();
@include_once $CERT_PASTA . '/rodape.php';
cert_fim_pagina(); ?>
