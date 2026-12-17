<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
@include_once("../absolut.php");
session_start();
verifica();
testeNivel(1);

$id = @$_REQUEST["id"];
$conn = new ManipulaDados();

$conn->setTable("tb_categoria_codigo");
$conn->setFields("*");
$qrCat = $conn->getDados("WHERE idCategoria = $id");
$dadosCategoria = mysql_fetch_assoc($qrCat);

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Alterar Categoria - @@IGREJA_NOME_CURTO@@</title>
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
          <div class="col-lg-7">
          <h3>Alterar Categoria <a class="btn btn-default pull-right" href="gerenciar-categorias"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-7">
            <div class="box box-info">
              <form class="form form-horizontal" action="AlterarCategoria" method="POST" enctype="multipart/form-data">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <input type="hidden" name="id" value="<?=$_GET['id']?>" />

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Nome</label>
                      <div class="col-md-9">
                        <input id="nome" name="nome" type="text" value="<?=$dadosCategoria['cat_nome']?>" required placeholder="Digite o nome do Pastor" class="form-control input-md">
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
  <script src="js/bootstrap.min.js"></script>
  <script src="js/jquery.slimscroll.min.js"></script>
  <script src="js/fastclick.js"></script>
  <script src="js/adminlte.min.js"></script>
  <script src="js/demo.js"></script>
</body>
</html>