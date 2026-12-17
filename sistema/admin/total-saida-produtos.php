<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
date_default_timezone_set("America/Fortaleza");
$anoAtual = date("Y");
$mesAtual = date("m");

$conn = new ManipulaDados();

$conn->setTable("tb_produto INNER JOIN tb_item_saida ON(sai_idProduto = idProduto) INNER join tb_saida_produto on (idSaidaProduto = sai_idSaidaProduto)");
$conn->setFields("prod_nome, sum(sai_quantidade) as total");
$qrSaidaM= $conn->getDados("WHERE MONTH(sai_data) = $mesAtual AND YEAR(sai_data) = $anoAtual GROUP BY idProduto ORDER BY prod_nome ASC");
$qrSaidaA= $conn->getDados("WHERE YEAR(sai_data) = $anoAtual GROUP BY idProduto ORDER BY prod_nome ASC");

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Total de Saídas de Produtos - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/style.css">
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
        <h1>Total de Saídas de Produtos</h1>
      </section>
      <section class="content">
        <div class="box box-info">
          <div class="box-body">
            <ul class="nav nav-tabs nav-justified" role="tablist">
              <li class="active"><a href="#mensal" aria-controls="mensal" role="tab" data-toggle="tab">Mensal</a></li>
              <li><a href="#anual" aria-controls="anual" role="tab" data-toggle="tab">Anual</a></li>
            </ul>
            <div class="tab-content">
              <div role="tabpanel" class="tab-pane active" id="mensal">
                <br><br><br>               
                <div class="row">
                  <div class="col-md-2"></div>
                  <div class="col-md-8 cent table-responsive">
                    <table class="table table-bordered table-condensed table-responsive table-header-rotated">
                      <thead>
                        <tr style="background-color: rgba(0,0,0,.7); color: #fff" class="cent">
                          <th class="cent" width="70%">Produto</th>
                          <th class="cent">Total</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php 
                        while($dadosSaidaM = mysql_fetch_assoc($qrSaidaM)){
                          ?>
                          <tr>
                            <td><?=$dadosSaidaM['prod_nome']?></td>
                            <td><?=STR_PAD($dadosSaidaM['total'], 2,0,STR_PAD_LEFT)?></td>
                          </tr>
                        <?php } ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
              <div role="tabpanel" class="tab-pane" id="anual">
                <br><br><br>  
                <div class="row">
                  <div class="col-md-2"></div>
                  <div class="col-md-8 cent table-responsive">
                    <table class="table table-bordered table-condensed table-responsive">
                      <thead>
                        <tr style="background-color: rgba(0,0,0,.7); color: #fff" class="cent">
                          <th class="cent" width="70%">Produto</th>
                          <th class="cent">Total</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php 
                        while($dadosSaidaA = mysql_fetch_assoc($qrSaidaA)){
                          ?>
                          <tr>
                            <td><?=$dadosSaidaA['prod_nome']?></td>
                            <td><?=STR_PAD($dadosSaidaA['total'], 2,0,STR_PAD_LEFT)?></td>
                          </tr>
                        <?php } ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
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