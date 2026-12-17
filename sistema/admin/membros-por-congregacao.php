<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
$idUser = $_SESSION['idUsuario'];
$conn = new ManipulaDados();

$conn->setTable("tb_complemento INNER JOIN tb_congregacao ON(comp_congregacao = idCongregacao)");
$conn->setFields("COUNT(comp_congregacao) as total, cong_nome, idCongregacao");
$qrCont= $conn->getDados("GROUP BY comp_congregacao ORDER BY total DESC");

$cont=1;

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Quantidade de Membros cadastrados por Congregação - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/jquery.min.js"></script>

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>

    <div class="content-wrapper">
      <section class="content-header">
        <h1>Quantidade de Membros cadastrados por Congregação</h1>
      </section>

      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <div class="box-body">
                <div class="col-md-2"></div>
                <div class="col-md-8">
                <table class="table table-condensed table-striped table-bordered">
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>Congregação</th>
                      <th>Total de Membros</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php while($dadosCong = mysql_fetch_assoc($qrCont)){ ?>
                      <tr>
                        <td><?=$cont?></td>
                        <td><?=$dadosCong['cong_nome']?></td>
                        <td><?=$dadosCong['total']?></td>
                      </tr>
                      <?php $cont++; } ?>
                    </tbody>
                  </table>
                </div>
                </div>
              </div>
            </section>
          </div>
        </section>
      </div>
      <?php $anoAtual = date('Y'); ?>
      <?php @include_once("rodape.php"); ?>

    </div>
    <script src="../js/bootstrap.min.js"></script>
    <script src="../js/jquery.slimscroll.min.js"></script>
    <script src="../js/fastclick.js"></script>
    <script src="../js/adminlte.min.js"></script>
    <script src="../js/demo.js"></script>
  </body>
  </html>