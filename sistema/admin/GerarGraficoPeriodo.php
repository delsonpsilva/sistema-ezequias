<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
@include_once("../absolut.php");
session_start();
verifica();
testeNivel(1);

$idCong = @$_REQUEST['congregacao'];
$tipo = @$_REQUEST['tipo'];

$conn = new ManipulaDados();

$arrayMeses = array('1' => 'Janeiro', '2' => 'Fevereiro' , '3' => 'Março' , '4' => 'Abril' , '5' => 'Maio', '6' =>'Junho' , '7' =>'Julho' , '8' =>'Agosto' , '9' =>'Setembro' , '10' =>'Outubro' , '11' =>'Novembro' , '12' =>'Dezembro');

$arrayCongregacoes = array();
$conn->setTable("tb_congregacao");
$conn->setFields("cong_nome, idCongregacao");
$qrCong = $conn->getDados("ORDER BY cong_nome ASC");
while ($row = mysql_fetch_assoc($qrCong)) {
  $arrayCongregacoes += [$row['idCongregacao'] => $row['cong_nome']];
}

if (@$_REQUEST['dataInicial']!=NULL) {
  $dataInicial = addslashes(@$_REQUEST['dataInicial']);
  $dataInicial = explode("/", $dataInicial);
  $dataI = $dataInicial[2].'-'.$dataInicial[1].'-'.$dataInicial[0];
}

if (@$_REQUEST['dataFinal']!=NULL) {
  $dataFinal = addslashes(@$_REQUEST['dataFinal']);
  $dataFinal = explode("/", $dataFinal);
  $dataF = $dataFinal[2].'-'.$dataFinal[1].'-'.$dataFinal[0];
}

if($idCong == 0){
  $whereE = "WHERE ent_idCaixa = 1";
  $whereS = "WHERE sai_idCaixa = 1 AND sai_idOperacao <> 290";
}else{
  $whereE = "WHERE ent_idCongregacao = $idCong AND ent_idCaixa = 1";
  $whereS = "WHERE sai_idCongregacao = $idCong AND sai_idCaixa = 1 AND sai_idOperacao <> 290";
}

if(!empty($dataI)){
  $whereE = $whereE." AND DATE(ent_data) >= '$dataI'";
  $whereS = $whereS." AND DATE(sai_data) >= '$dataI'";
}

if(!empty($dataF)){
  $whereE = $whereE." AND DATE(ent_data) <= '$dataF'";
  $whereS = $whereS." AND DATE(sai_data) <= '$dataF'";
}

if($idCong == 0){
  $tituloGrafico = "@@IGREJA_NOME_CURTO@@ - Período entre ".date("d/m/Y", strtotime($dataI))." e ".date("d/m/Y", strtotime($dataF));
}else{
  $tituloGrafico = $arrayCongregacoes[$idCong]." -  Período entre:  ".date("d/m/Y", strtotime($dataI))." e ".date("d/m/Y", strtotime($dataF));
}

$arrayEntradas = array();
$conn->setTable("tb_entrada");
$conn->setFields("MONTH(ent_data) as mes, YEAR(ent_data) as ano, sum(ent_valor) as total");
$qrEnt = $conn->getDados("$whereE GROUP BY YEAR(ent_data), MONTH(ent_data)");
while ($row = mysql_fetch_assoc($qrEnt)) {
  $arrayEntradas[] = array(
    'mes'=>$row['mes'],
    'ano'=>$row['ano'],
    'total'=>$row['total'],
  );
}

$arraySaidas = array();
$conn->setTable("tb_saida");
$conn->setFields("MONTH(sai_data) as mes, YEAR(sai_data) as ano, sum(sai_valor) as total");
$qrSai = $conn->getDados("$whereS GROUP BY YEAR(sai_data), MONTH(sai_data)");
while ($row = mysql_fetch_assoc($qrSai)) {
  $arraySaidas[] = array(
    'mes'=>$row['mes'],
    'ano'=>$row['ano'],
    'total'=>$row['total'],
  );
}

$maioresValores = array();
array_push($maioresValores, $arrayEntradas ? max(array_merge(array(0), array_column($arrayEntradas, 'total'))) : 0);
array_push($maioresValores, $arraySaidas ? max(array_merge(array(0), array_column($arraySaidas, 'total'))) : 0); 

$maiorValor = max(array_merge(array(0), array_filter($maioresValores, "is_numeric")));
if($maiorValor <= 2000){
  @$maximoGraf = $maiorValor + 1000;
}elseif($maiorValor > 2000 AND $maiorValor <= 5000){
  @$maximoGraf = $maiorValor + 2000;
}elseif($maiorValor > 5000 AND $maiorValor <= 10000){
  @$maximoGraf = $maiorValor + 3000;
}else{
  @$maximoGraf = $maiorValor + 5000;
}


if($tipo == 1){
  $tipoGrafico = "Linhas";
}elseif($tipo == 2){
  $tipoGrafico = "Barras" ;
}elseif($tipo == 3){
  $tipoGrafico = "Colunas";
}else{
  $tipoGrafico = "";
}

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Gráfico de <?=$tipoGrafico?> - <?=$tituloGrafico?> - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">

  <link rel="shortcut icon" href="../img/favicon.png">
  
  <script src="../js/jquery.min.js"></script>

  <script src="../js/chart/Chart.min.js"></script>
  <script src="../js/chart/utils.js"></script>
  <script src="../js/chart/chartjs-plugin-datalabels.js"></script>
  <script type="text/javascript">
    $(document).ready(function() {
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
        size: landscape;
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

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-12">
            <h3>Geração de Gráficos - <?=$tipoGrafico?></h3>
          </div>
        </div>
      </section>
      <section class="content">

        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <div class="box-body">
                <h4 class="cent">Total de Entradas e Saídas - <?=$tituloGrafico?></h4>
                <br>
                <canvas id="graf-cong"></canvas>
              </div>
              <script>
                <?php if($tipo==1){ ?>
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
                        echo number_format($key['total'], 2, '.','').",";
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
                      data: [<?php foreach ($arraySaidas as $key) {
                        echo number_format($key['total'], 2, '.','').",";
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
                    var ctx4 = document.getElementById('graf-cong').getContext('2d');
                    window.myLin = new Chart(ctx4, {
                      type: 'line',
                      data: lineChartData,
                      options: {
                        responsive: true,
                        legend: {display: false},
                        tooltips: {
                          mode: 'index',
                          intersect: true,
                        },
                        hover: {
                          mode: 'nearest',
                          intersect: false,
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
                          formatter: function(value) {
                            return value.toFixed(2);
                          },
                          color: '#000',  
                          font: {
                            weight: 'bold',
                          },
                        }
                      }
                    }
                  });
                  };
                <?php }else{ ?>
                  var barChartData = {
                    labels: [<?php foreach ($arrayEntradas as $key) {
                      echo "'".$arrayMeses[$key['mes']]."/".substr($key['ano'], -2)."',";
                    }
                    ?>
                    ],
                    datasets: [
                    {
                      label: 'Total de Entradas',
                      backgroundColor: "#32CD32",
                      borderColor: "#32CD32",
                      borderWidth: 3,
                      data: [<?php foreach ($arrayEntradas as $key) {
                        echo number_format($key['total'], 2, '.','').",";
                      }
                      ?>
                      ],
                    },
                    {
                      label: 'Total de Saídas',
                      backgroundColor: "#EE3B3B",
                      borderColor: "#EE3B3B",
                      borderWidth: 3,
                      data: [<?php foreach ($arraySaidas as $key) {
                        echo number_format($key['total'], 2, '.','').",";
                      }
                      ?>
                      ],
                    }
                    ],
                  };
                  <?php if($tipo == 2){ ?>
                    window.onload = function() {
                      var ctx = document.getElementById('graf-cong').getContext('2d');
                      window.myBar = new Chart(ctx, {
                        type: 'horizontalBar',
                        data: barChartData,
                        options: {
                          responsive: true,
                          legend: {display: false},
                          plugins: {
                           datalabels: {
                            formatter: function(value) {
                              return 'R$ ' + value.toFixed(2);
                            },
                            color: '#000',
                            font: {
                              weight: 'bold'
                            },
                            anchor: 'end',
                            align: 'end',
                            offset: 0,
                          }
                        },
                        scales: {
                          xAxes: [{
                            ticks: {
                              suggestedMax: <?=@$maximoGraf?>,
                              suggestedMin: <?=@$maximoGraf*0.45?>,
                              stepSize: 1000,
                            }
                          }]
                        },
                      }
                    });
                    };
                  <?php }else{ ?>
                    window.onload = function() {
                      var ctx = document.getElementById('graf-cong').getContext('2d');
                      window.myBar = new Chart(ctx, {
                        type: 'bar',
                        data: barChartData,
                        options: {
                          responsive: true,
                          legend: {display: false},
                          plugins: {
                           datalabels: {
                            formatter: function(value) {
                              return 'R$ ' + value.toFixed(2);
                            },
                            color: '#000',
                            font: {
                              weight: 'bold'
                            },
                            anchor: 'end',
                            align: 'end',
                            offset: 0,
                          }
                        },
                        scales: {
                          yAxes: [{
                            ticks: {
                              suggestedMax: <?=@$maximoGraf?>,
                              suggestedMin: <?=@$maximoGraf*0.45?>,
                              stepSize: 1000,
                            }
                          }]
                        },
                      }
                    });
                    };
                  <?php } ?>
                <?php } ?>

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

</body>
</html>