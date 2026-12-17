<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
@include_once("../bd/ManipulaDados.php");

$conn = new ManipulaDados();
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Cadastrar Código de Operação - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/date/jquery.min.js"></script>
  <script src="../js/date/bootstrap.min.js"></script>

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
            <h3>Cadastro de Código de Operação <a class="btn btn-default pull-right" href="gerenciar-codigos"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <?php echo @base64_decode($_GET["msg"]);?>
            <div class="box box-info">
              <form class="form form-horizontal" action="CadastrarCodigo" method="POST" enctype="multipart/form-data">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <legend>Código</legend>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="numCodigo">Número do Código</label>
                      <div class="col-md-2">
                        <input id="numCodigo" name="numCodigo" type="text" required placeholder="Número do Código" class="form-control input-md" maxlength="10">
                      </div>
                      <label class="col-md-1 control-label" for="descCodigo">Descrição</label>
                      <div class="col-md-4">
                        <input id="descCodigo" name="descCodigo" type="text" required placeholder="Digite a descição do código" class="form-control input-md">
                      </div>
                    </div>

                    <?php
                    $conn->setTable("tb_categoria_codigo");
                    $conn->setFields("*");
                    $qrCatCod = $conn->getDados("ORDER BY idCategoria ASC");
                    ?>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="tipoCodigo">Tipo</label>
                      <div class="col-md-2"> 
                        <label class="radio-inline" for="radios-2">
                          <input type="radio" required name="tipoCodigo" id="radios-2" value="1" onchange="mostraCampo(this.value);">
                          Entrada
                        </label> 
                        <label class="radio-inline" for="radios-3">
                          <input type="radio" required name="tipoCodigo" id="radios-3" value="2" onchange="mostraCampo(this.value);">
                          Saída
                        </label>
                      </div>
                      <div id="selec-cat">
                        <label class="col-md-1 control-label" for="categoriaCodigo">Categoria</label>
                        <div class="col-md-3">
                          <select name="categoriaCodigo" id="categoriaCodigo" class="form-control input-md">
                            <?php
                            while($dadosC = mysql_fetch_assoc($qrCatCod)){
                              echo '<option value="'.$dadosC['idCategoria'].'">'.$dadosC['cat_nome'].'</option>';
                            }
                            ?>
                          </select>
                      </div>
                    </div>

                  </fieldset>
                </div>
                <div class="box-footer clearfix">
                  <button type="submit" id="btn-salvar" name="btn-salvar" class="pull-right btn btn-primary"><i class="fa fa-save"></i> Salvar</button>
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