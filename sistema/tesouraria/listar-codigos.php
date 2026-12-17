<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(2);
$idUser = $_SESSION['idUsuario'];
$conn = new ManipulaDados();

$cont = 1;

$conn = new ManipulaDados();
$conn->setTable("tb_codigo_saida INNER JOIN tb_categoria_codigo ON(tb_codigo_saida.codS_categoria = tb_categoria_codigo.idCategoria)");
$conn->setFields("*");
$qrCodSaidas = $conn->getDados("WHERE codS_categoria = idCategoria GROUP BY idCodigoSaida ORDER BY codS_descricao ASC");

$conn = new ManipulaDados();
$conn->setTable("tb_codigo_entrada");
$conn->setFields("*");
$qrCodEntradas = $conn->getDados("ORDER BY codE_numero ASC");
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Lista de Códigos de Operação - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../cssbootstrap-wysihtml5.css">
  <link rel="stylesheet" href="../css/style.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/jquery.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>

  <script type="text/javascript">
    $(document).ready(function() {
      $('.pagination .disabled a, .pagination .active a').on('click', function(e) {
        e.preventDefault();
      });
      $("#btnFechar").hide();
      $("#btnFechar").click(function(){
        $("#resultado").fadeTo(700, 0.01).slideUp(300);
        $("#btnFechar").fadeTo(700, 0.01).slideUp(300);
      });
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
          <h3>Lista de Códigos de Operação</h3>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="row clearfix">
        <div class="col-lg-12">
          <div class="box box-alert">
            <div class="box-body">
              <form name="formPesquisa" class="form-horizontal">
                <div class="form-group">
                  <label for="pesquisa" class="col-md-2 col-xs-1 control-label">Pesquisar</label>
                  <div class="col-md-5 col-xs-7">
                    <input type="text" name="pesquisa" id="pesquisa" required class="form-control input-md" id="inputSuccess" placeholder="Digite o número ou descrição do código que você procura">
                  </div>
                  <label class="col-md-1 control-label" for="tipoCodigo">Tipo</label>
                  <div class="col-md-2">
                    <label class="radio-inline" for="radios-2">
                      <input type="radio" required name="tipoCodigo" id="radios-2" value="1">
                      Entrada
                    </label> 
                    <label class="radio-inline" for="radios-3">
                      <input type="radio" required name="tipoCodigo" id="radios-3" value="2">
                      Saída
                    </label>
                  </div>
                  <div class="col-md-2 col-xs-3 cent">
                    <button class="col-md-6 col-xs-6 btn btn-info" type="submit" id="buscaCodigoOP"><span class="glyphicon glyphicon-search" aria-hidden="true"></span></button>
                  </div>
                </div>
              </form>
              <script src="../js/buscaCodigoOP.js"></script>
              <div class="row">
                <div class="col-md-3 col-xs-2"></div>
                <div class="col-md-6 col-xs-6">
                  <div id="iconeCarregando" class="cent"></div>
                </div>
                <div class="col-md-3 col-xs-3">
                  <button class="btn btn-danger pull-right" id="btnFechar" style="margin-bottom: 2rem;"> Fechar </button>
                </div>
              </div>
              <div id="resultado">

              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <section class="col-md-6">
          <div class="box box-danger">
            <div class="box-body">
            <legend>Códigos de Saída</legend>
              <table class="table table-condensed table-striped table-bordered">
               <thead>
                <tr>
                  <th>#</th>
                  <th>Código</th>
                  <th>Descrição</th>
                  <th>Categoria</th>
                </tr>
              </thead>
              <tbody>
                <?php
                while($dadosCodigoS = mysql_fetch_assoc($qrCodSaidas)){
                  echo "<tr>
                  <td style='vertical-align: middle;'>".$cont."</td>
                  <td style='vertical-align: middle;'>".$dadosCodigoS['codS_numero']."</td>
                  <td style='vertical-align: middle;'>".$dadosCodigoS['codS_descricao']."</td>
                  <td style='vertical-align: middle;'>".$dadosCodigoS['cat_nome']."</td>
                </tr>";
                $cont++;
              } ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>
    <section class="col-md-6">
      <div class="box box-success">
        <div class="box-body">
        <legend>Códigos de Entrada</legend>
          <table class="table table-condensed table-striped table-bordered">
           <thead>
            <tr>
              <th>#</th>
              <th>Código</th>
              <th>Descrição</th>
            </tr>
          </thead>
          <tbody>
            <?php
            while($dadosCodigoE = mysql_fetch_assoc($qrCodEntradas)){
              echo "<tr>
              <td style='vertical-align: middle;'>".$cont."</td>
              <td style='vertical-align: middle;'>".$dadosCodigoE['codE_numero']."</td>
              <td style='vertical-align: middle;'>".$dadosCodigoE['codE_descricao']."</td>
            </tr>";
            $cont++;
          } ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

</div>
</div>
<?php @include_once("rodape.php"); ?>


<script src="../js/jquery.slimscroll.min.js"></script>
<script src="../js/fastclick.js"></script>
<script src="../js/adminlte.min.js"></script>
<script src="../js/demo.js"></script>
</body>
</html>