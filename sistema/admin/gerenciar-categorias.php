<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
@include_once("../bd/ManipulaDados.php");

$conn = new ManipulaDados();

$cont=1;

$conn = new ManipulaDados();
$conn->setTable("tb_categoria_codigo");
$conn->setFields("*");
$qrPastor = $conn->getDados("ORDER BY cat_nome ASC");
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Gerenciar Categoria - @@IGREJA_NOME_CURTO@@</title>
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
    $(document).ready(function() {
      setTimeout(function() {
        $('#msg').slideUp(1500);}, 3000);
    });
  </script>
</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-12">
            <h3>Cadastro de Categoria</h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <?php echo @base64_decode($_GET["msg"]);?>
            <div class="box box-info">
              <form class="form form-horizontal" action="CadastrarCategoria" method="POST" enctype="multipart/form-data">
                <div class="box-body">
                  <fieldset>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Nome</label>
                      <div class="col-md-6">
                        <input id="nome" name="nome" type="text" required placeholder="Digite o nome completo do Categoria" class="form-control input-md">
                      </div>  
                      <div class="col-md-2">
                        <button type="submit" id="btn-salvar" name="btn-salvar" class="pull-right btn btn-primary"><i class="fa fa-save"></i> Salvar</button>
                      </div>
                    </div>
                  </fieldset>
                </div>
              </form>
            </div>
          </section>
        </div>
        <div class="row">
          <section class="col-lg-12">
            <legend>Lista de Categorias</legend>
            <div class="box box-primary">
              <table class="table table-condensed table-striped table-bordered">
               <thead>
                <tr>
                  <th width="5%" class="cent">#</th>
                  <th>Nome</th>
                  <th colspan="2" width="10%" class="cent">Opções</th>
                </tr>
              </thead>
              <tbody>
                <?php
                while($dadosCodigoE = mysql_fetch_assoc($qrPastor)){
                  echo "<tr>
                  <td style='vertical-align: middle;' class='cent'>".$cont."</td>
                  <td style='vertical-align: middle;'>".$dadosCodigoE['cat_nome']."</td>
                  <td class='cent' style='vertical-align: middle;'><a href=\"alterar-categoria?id=".$dadosCodigoE['idCategoria']."\" class=\"btn btn-gsdk btn-sucess-gsdk cent\"> Alterar</a></td>
                  </tr>";
                  $cont++;
                } ?>
              </tbody>
            </table>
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