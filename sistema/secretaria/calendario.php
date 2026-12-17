<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(5);
$idUser = $_SESSION['idUsuario'];
$idCong = $_SESSION["congregacao"];

$anoAtual = date("Y");
$mesAtual = date("m");
$conn = new ManipulaDados();

$conn->setTable("tb_evento");
$conn->setFields("*");
$qrEvtMes = $conn->getDados("WHERE MONTH(evt_data) = '$mesAtual' AND YEAR(evt_data) = '$anoAtual' ORDER BY DATE(evt_data)");
$conn->setFields("MONTH(evt_data) as mesEvt");
$qrEvtGeral = $conn->getDados("GROUP BY MONTH(evt_data) ORDER BY mesEvt ASC");

$arrayCongregacao = array('0' => 'Todas');
$conn->setTable("tb_congregacao");
$conn->setFields("idCongregacao, cong_nome");
$qrCong = $conn->getDados("ORDER BY idCongregacao ASC");
while ($result = mysql_fetch_assoc($qrCong)) {
  $arrayCongregacao += [$result['idCongregacao'] => $result['cong_nome']];
}

$arrayMeses = array('1' => 'Janeiro', '2' => 'Fevereiro' , '3' => 'Março' , '4' => 'Abril' , '5' => 'Maio', '6' =>'Junho' , '7' =>'Julho' , '8' =>'Agosto' , '9' =>'Setembro' , '10' =>'Outubro' , '11' =>'Novembro' , '12' =>'Dezembro');

$contMes = 1;

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Calendário - @@IGREJA_NOME_CURTO@@</title>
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
        <h1>Calendário Anual <a class="btn btn-default pull-right" href="cadastrar-evento"><span class="fa fa-plus-circle" aria-hidden="true"></span> Novo Evento</a></h1>
      </section>
      <section class="content">
        <div class="box box-info">
          <div class="box-body">
            <ul class="nav nav-tabs nav-justified" role="tablist">
              <li class="active"><a href="#mensal" aria-controls="mensal" role="tab" data-toggle="tab">Mês Atual</a></li>
              <li><a href="#anual" aria-controls="anual" role="tab" data-toggle="tab">Anual</a></li>
            </ul>
            <div class="tab-content">
              <div role="tabpanel" class="tab-pane active" id="mensal">
                <div class="row">
                  <br><br>
                  <div class="col-md-12 table-responsive">
                    <table class="table table-condensed table-hover table-striped table-bordered">
                      <thead>
                        <tr style="background-color: rgba(0,0,0,.7); color: #fff" >
                          <th>#</th>
                          <th width='60%'>Título</th>
                          <th width='10%' class='cent'>Data</th>
                          <th width='10%' class='cent'>Hora</th>
                          <th width='20%' class='cent'>Congregação</th>
                          <th>Opções</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php while($resultMes = mysql_fetch_assoc($qrEvtMes)){ ?>
                          <tr>
                            <td><?=$contMes?></td>
                            <td><?=htmlentities(strip_tags($resultMes['evt_titulo']))?></td>
                            <td class="cent"><?=date('d/m/Y', strtotime($resultMes['evt_data']))?></td>
                            <td class="cent"><?=$resultMes['evt_hora']?></td>
                            <td class="cent"><?=$arrayCongregacao[$resultMes['evt_idCongregacao']]?></td>
                            <?php if($resultMes['evt_idCongregacao']==$idCong){ ?>
                              <td class='cent' style='vertical-align: middle;' width='8%'>
                                <a href="alterar-evento?id=<?=$resultMes['idEvento']?>" class="btn btn-primary btn-sm cent"> Alterar</a>
                              </td>
                            <?php }else{ ?>
                              <td></td>
                            <?php } ?>
                          </tr>
                          <?php 
                          $contMes++;
                        }
                        ?>  
                      </tbody>
                    </table>                  
                  </div>
                </div>
              </div>
              <div role="tabpanel" class="tab-pane" id="anual">
                <div class="row">
                  <div class="col-md-12">
                    <br><br>
                    <?php while($dadosMeses = mysql_fetch_assoc($qrEvtGeral)){ 
                      $mesSelecionado = $dadosMeses['mesEvt'];
                      $conn->setTable("tb_evento");
                      $conn->setFields("*");
                      $qrEvtMesGeral = $conn->getDados("WHERE MONTH(evt_data) = '$mesSelecionado' AND YEAR(evt_data) = '$anoAtual' ORDER BY DATE(evt_data)");
                      ?>
                      <legend><?=$arrayMeses[$mesSelecionado]?></legend>
                      <div class="table-responsive">
                        <table class="table table-condensed table-hover table-striped table-bordered">
                          <thead>
                            <tr style="background-color: rgba(0,0,0,.7); color: #fff" >
                              <th>#</th>
                              <th width='60%'>Título</th>
                              <th width='10%' class='cent'>Data</th>
                              <th width='10%' class='cent'>Hora</th>
                              <th width='20%' class='cent'>Congregação</th>
                              <th class="cent">Opções</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php while($resultEvtGeral = mysql_fetch_assoc($qrEvtMesGeral)){ ?>
                              <tr>
                                <td><?=$contMes?></td>
                                <td><?=htmlentities(strip_tags($resultEvtGeral['evt_titulo']))?></td>
                                <td class="cent"><?=date('d/m/Y', strtotime($resultEvtGeral['evt_data']))?></td>
                                <td class="cent"><?=$resultEvtGeral['evt_hora']?></td>
                                <td class="cent"><?=$arrayCongregacao[$resultEvtGeral['evt_idCongregacao']]?></td>
                                <?php if($resultEvtGeral['evt_idCongregacao']==$idCong){ ?>
                                  <td class='cent' style='vertical-align: middle;' width='8%'>
                                    <a href="alterar-evento?id=<?=$resultEvtGeral['idEvento']?>" class="btn btn-primary btn-sm cent"> Alterar</a>
                                  </td>
                                <?php }else{ ?>
                                  <td></td>
                                <?php } ?>
                              </tr>
                              <?php 
                              $contMes++;
                            }
                            ?>  
                          </tbody>
                        </table> 
                      </div>
                    <?php } ?>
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