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

$conn->setTable("tb_saida_produto INNER JOIN tb_congregacao ON(idCongregacao = sai_idCongregacao)");
$conn->setFields("cong_nome, sai_idCongregacao");
$qrCongM= $conn->getDados("WHERE MONTH(sai_data) = '$mesAtual' AND YEAR(sai_data) = '$anoAtual' GROUP BY sai_idCongregacao ORDER BY cong_nome ASC");
$qrCongA= $conn->getDados("WHERE YEAR(sai_data) = '$anoAtual' GROUP BY sai_idCongregacao ORDER BY cong_nome ASC");

$conn->setTable("tb_produto");
$conn->setFields("*");
$qrProdutosMes = $conn->getDados("ORDER BY prod_nome ASC");
$qrProdutosAno = $conn->getDados("ORDER BY prod_nome ASC");

$arrayProdutos = array();
$conn->setTable("tb_produto");
$conn->setFields("*");
$qrArrayProdutos = $conn->getDados("ORDER BY prod_nome ASC");
while ($prod = mysql_fetch_assoc($qrArrayProdutos)) {
  $arrayProdutos[] = array(
    'idProduto'=>$prod['idProduto'],
    'prod_nome'=>$prod['prod_nome'],
  );
}

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Fluxo de Produtos - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/jquery.min.js"></script>

  <style type="text/css">
    .rotate_text{
      -moz-transform:rotate(-90deg); 
      -moz-transform-origin: top left;
      -webkit-transform: rotate(-90deg);
      -webkit-transform-origin: top left;
      position:relative;
      top:1rem;
    }
    .table_rotate_header table{
      table-layout: fixed;
    }
    .table_rotate_header th, td{
      width: 23px;
    }
    .rotated_cell{
      height:300px;
      vertical-align:bottom;
      white-space: nowrap;
    }
  </style>

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>

    <div class="content-wrapper">
      <section class="content-header">
        <h1>Fluxo de Produtos</h1>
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
                  <div class="col-md-12 cent table-responsive table_rotate_header">
                    <table class="table table-bordered table-condensed table-responsive table-header-rotated">
                      <thead>
                        <tr style="background-color: rgba(0,0,0,.7); color: #fff" class="cent">
                          <th class="cent" style="width:10%; vertical-align: middle;">CONGREGAÇÃO</th>
                          <?php while($produtos = mysql_fetch_assoc($qrProdutosMes)){ 
                           /* $expNome =  explode(' ', $produtos['prod_nome']);
                            $nomeProduto = $expNome[0]." ".@$expNome[1]." ".@$expNome[2]." ".@$expNome[3];*/
                            ?>
                            <th class="rotated_cell"><div class='rotate_text' style="letter-spacing: 0.05rem;"><?=$produtos['prod_nome']?></div></th>
                          <?php } ?>
                        </tr>
                      </thead>
                      <tbody>
                        <?php 
                        while($dadosCongM = mysql_fetch_assoc($qrCongM)){
                          $idCongAtual = $dadosCongM['sai_idCongregacao'];
                          $conn->setTable("tb_item_saida INNER JOIN tb_saida_produto ON(idSaidaProduto = sai_idSaidaProduto)");
                          $conn->setFields("sai_idProduto, SUM(sai_quantidade) as total");
                          $qrProdMes = $conn->getDados("WHERE sai_idCongregacao = $idCongAtual AND MONTH(sai_data) = $mesAtual AND YEAR(sai_data) = $anoAtual GROUP BY sai_idProduto");

                          $arrayTotalProdutos = array();
                          while ($row = mysql_fetch_assoc($qrProdMes)) {
                            $arrayTotalProdutos += [$row['sai_idProduto'] => $row['total']];
                          }
                          ?>
                          <tr>
                            <td><?=$dadosCongM['cong_nome']?></td>
                            <?php foreach ($arrayProdutos as $value){?>
                              <?php if(isset($arrayTotalProdutos[$value['idProduto']] )){?>
                                <td><span data-toggle='tooltip' data-placement='top' title='<?=$value["prod_nome"]?>'><?=str_pad($arrayTotalProdutos[$value['idProduto']], 2,0,STR_PAD_LEFT)?></span></td>
                              <?php }else{ ?>
                                <td><span data-toggle='tooltip' data-placement='top' title='<?=$value["prod_nome"]?>'>-</span></td>
                              <?php } ?>
                            <?php } ?>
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
                  <div class="col-md-12 cent table-responsive table_rotate_header">
                    <table class="table table-bordered table-condensed table-responsive table-header-rotated">
                      <thead>
                        <tr style="background-color: rgba(0,0,0,.7); color: #fff" class="cent">
                          <th class="cent" style="width:10%; vertical-align:middle;">CONGREGAÇÃO</th>
                          <?php while($produtos = mysql_fetch_assoc($qrProdutosAno)){ ?>
                            <th class="rotated_cell"><div class='rotate_text' style="letter-spacing: 0.05rem;"><?=$produtos['prod_nome']?></div></th>
                          <?php } ?>
                        </tr>
                      </thead>
                      <tbody>
                        <?php 
                        while($dadosCongA = mysql_fetch_assoc($qrCongA)){
                          $idCongAtual = $dadosCongA['sai_idCongregacao'];
                          $conn->setTable("tb_item_saida INNER JOIN tb_saida_produto ON(idSaidaProduto = sai_idSaidaProduto)");
                          $conn->setFields("sai_idProduto, SUM(sai_quantidade) as total");
                          $qrProdAno = $conn->getDados("WHERE sai_idCongregacao = $idCongAtual AND YEAR(sai_data) = $anoAtual GROUP BY sai_idProduto");

                          $arrayTotalProdutosAno = array();
                          while ($row = mysql_fetch_assoc($qrProdAno)) {
                            $arrayTotalProdutosAno += [$row['sai_idProduto'] => $row['total']];
                          }
                          ?>
                          <tr>
                            <td><?=$dadosCongA['cong_nome']?></td>
                            <?php foreach ($arrayProdutos as $value){?>
                              <?php if(isset($arrayTotalProdutosAno[$value['idProduto']] )){?>
                                <td><span data-toggle='tooltip' data-placement='top' title='<?=$value["prod_nome"]?>'><?=str_pad($arrayTotalProdutosAno[$value['idProduto']], 2,0,STR_PAD_LEFT)?></span></td>
                              <?php }else{ ?>
                                <td><span data-toggle='tooltip' data-placement='top' title='<?=$value["prod_nome"]?>'>-</span></td>
                              <?php } ?>
                            <?php } ?>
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