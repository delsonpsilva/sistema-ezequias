<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
@include_once("../absolut.php");
session_start();
verifica();
testeNivel(1);

$ano = date("Y");
$mesAtual = date("m");

$conn = new ManipulaDados();

$arrayMeses = array('1' => 'Janeiro', '2' => 'Fevereiro' , '3' => 'Março' , '4' => 'Abril' , '5' => 'Maio', '6' =>'Junho' , '7' =>'Julho' , '8' =>'Agosto' , '9' =>'Setembro' , '10' =>'Outubro' , '11' =>'Novembro' , '12' =>'Dezembro');

$arrayCongregacoes = array();
$conn->setTable("tb_congregacao");
$conn->setFields("*");
$qrCong = $conn->getDados("ORDER BY cong_nome ASC");
while ($row = mysql_fetch_assoc($qrCong)) {
  $arrayCongregacoes[] = array(
    'idCongregacao'=>$row['idCongregacao'],
    'cong_nome'=>$row['cong_nome'],
  );
}

//select caixas
$arrayCaixa = array();
$conn->setTable("tb_tipo_caixa");
$conn->setFields("*");
$qrCaixas = $conn->getDados("WHERE caixa_status = 1 ORDER BY idCaixa ASC");
while ($caixas = mysql_fetch_assoc($qrCaixas)) {
  $arrayCaixa += [$caixas['idCaixa'] => $caixas['caixa_nome']];
}

$arrayAno = array();
$i = 2019;
$anoAtual = date('Y');
while($i <= $anoAtual) {
  $arrayAno[] = $i;
  $i++;
}
arsort($arrayAno);

$arrayEntradas = array();
$conn->setTable("tb_entrada");
$conn->setFields("MONTH(ent_data) as mes, YEAR(ent_data) as ano, SUM(ent_valor) as total");
$qrEnt = $conn->getDados("WHERE ent_idCaixa = 1 AND ent_data >= CURDATE() - INTERVAL 12 MONTH GROUP BY MONTH(ent_data) ORDER BY YEAR(ent_data) ASC, MONTH(ent_data) ASC");
while ($row = mysql_fetch_assoc($qrEnt)) {
  $arrayEntradas[] = array(
    'mes'=>$row['mes'],
    'ano'=>$row['ano'],
    'total'=>$row['total'],
  );
}

@$maximoGraf = max(array_merge(array(0), array_column($arrayEntradas, 'total')))+10000;

$conn->setTable("tb_saida");
$conn->setFields("MONTH(sai_data) as mes, sum(sai_valor) as total");
$qrSai = $conn->getDados("WHERE sai_idCaixa = 1  AND sai_idOperacao <> 290 AND sai_data >= CURDATE() - INTERVAL 12 MONTH GROUP BY MONTH(sai_data) ORDER BY YEAR(sai_data) ASC, MONTH(sai_data) ASC");

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Gráficos - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/bootstrap-datepicker.css" >

  <link rel="shortcut icon" href="../img/favicon.png">
  
  <script src="../js/jquery.min.js"></script>

  <script src="../js/chart/Chart.min.js"></script>
  <script src="../js/chart/utils.js"></script>
  <script src="../js/chart/chartjs-plugin-datalabels.js"></script>
  <script type="text/javascript" src="../js/bootstrap-datepicker.js"></script>
  <script src="../js/jquery.mask.js" type="text/javascript"></script>
  <script src="../js/jquery.mask.min.js" type="text/javascript"></script>
  <script type="text/javascript">
    $(document).ready(function() {
      $('.validDate').mask('00/00/0000');
      $("#btnFechar").hide();
      $("#btnFechar").click(function(){
        $("#resultado").hide();
        $("#btnFechar").hide();
      });
    });
  </script>

  <style type="text/css">
    @media print{
      @page { 
        margin: 0; 
      }
      * {
        background:transparent !important;
        color:#000 !important;
        text-shadow:none !important;
        filter:none !important;
        -ms-filter:none !important;
      }

      body {
        margin:0;
        padding:0;
        line-height: 1.4em;
      }
      .no-print{
        display: none;
      }
      nav, footer, header{
        display: none;
      }
    }
  </style>
</head>
<body class="hold-transition skin-red sidebar-mini">

  <div class="wrapper">

    <?php @include_once("MenuAlt.php"); ?>
    <div class="content-wrapper">
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-12">
            <h3>Gráficos <a class="btn btn-primary pull-right" data-toggle="modal" data-target="#modalPeriodo"><span class="fa fa-calendar" aria-hidden="true"></span> Período</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row clearfix no-print">
          <div class="col-lg-12">
            <div class="box box-alert">
              <div class="box-body">
                <form name="formPesquisa" action="GerarGrafico" method="POST" target="_blank" class="form-horizontal">
                  <div class="form-group">
                    <label class="col-md-2 control-label" for="congregacao">Congregação</label>
                    <div class="col-md-3">
                      <select name="congregacao" id="congregacao" class="form-control input-md">
                        <option value="0">Todas</option>
                        <?php
                        foreach ($arrayCongregacoes as $value){
                          echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                        }
                        ?>
                      </select>
                    </div>
                    <label class="col-md-1 control-label" for="ano">Ano</label>
                    <div class="col-md-2">
                      <select class="form-control" name="ano" id="ano">
                        <?php
                        foreach ($arrayAno as $value){
                          echo '<option value="'.$value.'">'.$value.'</option>';
                        }
                        ?>
                      </select> 
                    </div>
                    <label class="col-md-1 control-label" for="tipo">Tipo</label>
                    <div class="col-md-2">
                      <select class="form-control" name="tipo" id="tipo">
                        <option value="1">Linha</option>
                        <option value="2">Barras</option>
                        <option value="3">Colunas</option>
                        option
                      </select> 
                    </div>
                    <div class="col-md-1 col-xs-3 col-sm-3 cent">
                      <button class="btn btn-info btn-block" type="submit"><i class="fa fa-line-chart"></i></button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <div class="box-body">
                <h4 class="cent">Total de Entradas e Saídas - @@IGREJA_NOME_CURTO@@</h4>
                <br>
                <canvas id="linha-dias"></canvas>
              </div>
              <script>
                var lineChartData = {
                  labels: [<?php foreach ($arrayEntradas as $key) {
                    echo "'".$arrayMeses[$key['mes']]."/".substr($key['ano'], -2)."',";
                  }
                  ?>
                  ],
                  datasets: [
                  {
                    label: 'Total de Entradas',
                    backgroundColor: 'white',
                    borderColor: 'navy',
                    borderWidth: 2,
                    data: [<?php foreach ($arrayEntradas as $key) {
                      echo number_format($key['total'], 0, ',','').",";
                    }
                    ?>
                    ],
                    fill: false,
                    datalabels: {
                      color: 'green',
                      anchor: 'end',
                      align: 'end',
                      padding: {
                        bottom: 20,
                      }
                    }
                  },
                  {
                    label: 'Total de Saídas',
                    backgroundColor: 'white',
                    borderColor: 'red',
                    borderWidth: 2,
                    data: [
                    <?php 
                    while ($totalSai = mysql_fetch_assoc($qrSai)) {
                      echo number_format($totalSai['total'], 0, ',','').",";
                    }
                    ?>
                    ],
                    fill: false,
                    datalabels: {
                      color: 'red',
                      anchor: 'start',
                      align: 'start',
                      offset: 2,
                    }
                  }
                  ],
                };

                window.onload = function() {
                  var ctx4 = document.getElementById('linha-dias').getContext('2d');
                  window.myLin = new Chart(ctx4, {
                    type: 'line',
                    data: lineChartData,
                    options: {
                      responsive: true,
                      legend: {display: false},
                      //title: {display: true,text: 'TOTAL DE ENTRADAS E SAÍDAS - @@IGREJA_NOME_CURTO@@'},
                      tooltips: {
                        mode: 'index',
                        intersect: false,
                      },
                      hover: {
                        mode: 'nearest',
                        intersect: true
                      },
                      scales: {
                        xAxes: [{
                          display: true,
                          scaleLabel: {
                            display: true,
                            labelString: 'Mês'
                          }
                        }],
                        yAxes: [{
                          display: true,
                          scaleLabel: {
                            display: true,
                            labelString: 'Total em R$'
                          },
                          ticks: {
                            suggestedMin: 0,
                            suggestedMax: <?=@$maximoGraf?>,
                          }
                        }]
                      },
                      plugins: {
                       datalabels: {
                        color: '#000',
                        font: {
                          weight: 'bold'
                        },
                      }
                    }
                  }
                });
                };

              </script>
            </div>
          </section>
        </div>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
  </div>

  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>

  <div class="modal fade" id="modalPeriodo" tabindex="-1">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="myModalLabel">Geração de Gráfico por Período</h4>
        </div>
        <div class="modal-body">
          <form name="formPesquisa" action="GerarGraficoPeriodo" method="POST" target="_blank" class="form-horizontal">
            <div class="form-group">
              <label class="col-md-2 control-label" for="congregacao">Congregação</label>
              <div class="col-md-8">
                <select name="congregacao" id="congregacao" class="form-control input-md">
                  <option value="0">Todas</option>
                  <?php
                  foreach ($arrayCongregacoes as $value){
                    echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                  }
                  ?>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label class="col-md-2 control-label" for="dataInicial" style="white-space: nowrap;">Data Inicial</label>
              <div class="col-md-6">
                <div class="input-group date">
                  <input type="text" name="dataInicial" id="dataInicial" class="form-control input-md validDate" autocomplete="off"> <span class="input-group-addon"><i class="glyphicon glyphicon-th"></i></span>
                </div>
              </div>
            </div>
            <div class="form-group">
              <label class="col-md-2 control-label" for="dataFinal" style="white-space: nowrap;">Data Final</label>
              <div class="col-md-6">
                <div class="input-group date">
                  <input type="text" name="dataFinal" id="dataFinal" class="form-control input-md validDate" autocomplete="off"> <span class="input-group-addon"><i class="glyphicon glyphicon-th"></i></span>
                </div>
              </div>
            </div>
            <div class="form-group">
              <label class="col-md-2 control-label" for="tipo">Tipo</label>
              <div class="col-md-8">
                <select class="form-control" name="tipo" id="tipo">
                  <option value="1">Linha</option>
                  <option value="2">Barras</option>
                  <option value="3">Colunas</option>
                  option
                </select> 
              </div>
            </div>
            <div class="form-group">
              <div class="col-md-8"></div>
              <div class="col-md-4">
                <button class="btn btn-info btn-block" type="submit"><i class="fa fa-line-chart"></i>Gerar Gráfico</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <script>
    $(document).ready(function () {
      $('.input-group, .date').datepicker({
        format: "dd/mm/yyyy",
        todayBtn: "linked",
        language: "pt-BR",
        orientation: "bottom",
        autoclose: true,
        todayHighlight: true
      });
    });
  </script>

</body>
</html>