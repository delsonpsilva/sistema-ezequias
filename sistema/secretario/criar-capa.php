<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(3);
@include_once("../bd/ManipulaDados.php");

$conn = new ManipulaDados();
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Criar Capa - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/date/jquery.min.js"></script>
  <script src="../js/date/bootstrap.min.js"></script>

  <script type="text/javascript" src="../js/bootstrap-filestyle.js"></script>

  <script type="text/javascript">
    $(document).ready(function() {
      $("#selec-cat").hide();
    });
  </script>
  <script type="text/javascript">
    function mostraCampo(valor){
      if(valor == "2"){
        $('#selec-cat').fadeIn(500);
      } else {
        $('#selec-cat').fadeOut(500);
      }
    }
  </script>

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-12">
            <h3>Capa para Relatório</h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <?php echo @base64_decode($_GET["msg"]);?>
            <div class="box box-info">
              <form class="form form-horizontal" action="Capa" method="POST" enctype="multipart/form-data">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="titulo">Título</label>
                      <div class="col-md-6">
                        <input id="titulo" name="titulo" type="text" placeholder="Título do Relatório" class="form-control input-md">
                      </div>
                    </div>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="referencia">Mês/Ano</label>
                      <div class="col-md-6">
                        <input id="referencia" name="referencia" type="text" placeholder="Mês / Ano de referência, caso haja" class="form-control input-md">
                      </div>
                    </div>

                    <div class="form-group" id="input-resumo">
                      <label class="col-md-2 control-label" for="imagem">Imagem</label>
                      <div class="col-md-6">
                        <input id="imagem" name="imagem[]" type="file" class="form-control input-md filestyle" data-buttonText="Escolher Arquivo" data-size="md" accept="image/gif, image/jpg, image/jpeg, image/png">
                      </div>
                    </div>
                  </fieldset>
                </div>
                <div class="box-footer clearfix">
                  <button type="submit" id="btn-salvar" name="btn-salvar" class="pull-right btn btn-primary"><i class="fa fa-save"></i> Gerar</button>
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
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>
</body>
</html>