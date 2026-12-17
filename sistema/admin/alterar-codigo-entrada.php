<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
@include_once("../absolut.php");
session_start();
verifica();
testeNivel(1);

$id = @$_REQUEST["id"];
$conn = new ManipulaDados();

$conn->setTable("tb_codigo_entrada");
$conn->setFields("*");
$qrCodE = $conn->getDados("WHERE idCodigoEntrada = $id");
$codE = mysql_fetch_assoc($qrCodE);

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Alterar Código de Entrada - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../cssbootstrap-wysihtml5.css">

  <link rel="shortcut icon" href="../img/favicon.png">
  <script src="../js/jquery.min.js"></script>

</head>
<body class="hold-transition skin-red sidebar-mini">

  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-9">
          <h3>Alterar Código de Entrada <a class="btn btn-default pull-right" href="gerenciar-codigos"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-9">
            <div class="box box-info">
              <form class="form form-horizontal" action="AlterarCodigoEntrada" method="POST" enctype="multipart/form-data">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <input type="hidden" name="id" value="<?=$_GET['id']?>" />
                    <input type="hidden" name="idCodigoAtual" value="<?=$codE['codE_numero']?>" />

                    <div class="form-group">
                      <label class="col-md-3 control-label" for="numCodigo">Número do Código</label>
                      <div class="col-md-3">
                        <input id="numCodigo" name="numCodigo" type="text" value="<?=$codE['codE_numero']?>" required placeholder="Número do Código" class="form-control input-md" maxlength="10" readonly="readonly">
                      </div>
                      <label class="col-md-1 control-label" for="descCodigo">Descrição</label>
                      <div class="col-md-4">
                        <input id="descCodigo" name="descCodigo" type="text" value="<?=$codE['codE_descricao']?>" required placeholder="Digite a descição do código" class="form-control input-md">
                      </div>
                    </div>
                  </fieldset>
                </div>
                <div class="box-footer clearfix">
                  <button type="submit" class="pull-right btn btn-primary"><i class="fa fa-save"></i> Salvar</button>
                </div>
              </form>
            </div>

          </section>
        </div>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
  </div>
  <!-- ./wrapper -->
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>
</body>
</html>