<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
$idUser = $_SESSION['idUsuario'];
$conn = new ManipulaDados();

$cont = 1;

$conn = new ManipulaDados();
$conn->setTable("tb_congregacao LEFT JOIN tb_membro ON(idMembro = cong_idResponsavel)");
$conn->setFields("*");
$qrCong = $conn->getDados("ORDER BY cong_nome ASC");
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Lista de Congregações - @@IGREJA_NOME_CURTO@@</title>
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
    function excluir(id){
      if (confirm("Deseja realmente excluir?") == true){
        window.location.href = "ExcluirCongregacao?id="+id;
      }
    }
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
          <h3>Lista de Congregações <a class="btn btn-default pull-right" href="cadastrar-congregacao"><span class="fa fa-plus-circle" aria-hidden="true"></span> Nova</a></h3>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="row">
        <section class="col-md-12">
          <?php echo @base64_decode($_GET["msg"]);?>
          <div class="box box-primary">
            <div class="box-body table-responsive">
              <table class="table table-condensed table-striped table-bordered table-hover">
               <thead>
                <tr>
                  <th>#</th>
                  <th>Nome</th>
                  <th>Dirigente Responsável</th>
                  <th width="10%" class="cent" colspan="2">Opções</th>
                </tr>
              </thead>
              <tbody>
                <?php
                while($dadosCong = mysql_fetch_assoc($qrCong)){
                  echo "<tr>
                  <td style='vertical-align: middle;'>".$cont."</td>
                  <td style='vertical-align: middle;'>".$dadosCong['cong_nome']."</td>
                  <td style='vertical-align: middle;'>".$dadosCong['mem_nome']."</td>
                  <td class='cent' style='vertical-align: middle;'><a href=\"ver-congregacao?id=".$dadosCong['idCongregacao']."\" class=\"btn btn-gsdk btn-info-gsdk cent\"> Ver</a></td>
                  <td class='cent' style='vertical-align: middle;'><a href=\"alterar-congregacao?id=".$dadosCong['idCongregacao']."\" class=\"btn btn-gsdk btn-sucess-gsdk cent\"> Alterar</a></td>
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