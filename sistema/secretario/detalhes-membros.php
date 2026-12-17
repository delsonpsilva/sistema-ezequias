<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../bd/utils.php");
@include_once("../verificaSessao.php");
@include_once("../absolut.php");
session_start();
verifica();
testeNivel(3);

$ano = date("Y");
$mesAtual = date("m");

$conn = new ManipulaDados();

$arrayCongregacoes = array();
$conn->setTable("tb_congregacao");
$conn->setFields("*");
$qrCong = $conn->getDados("ORDER BY cong_nome ASC");
while ($row = mysql_fetch_assoc($qrCong)) {
  $arrayCongregacoes += [$row['idCongregacao'] => $row['cong_nome']];
}

$arrayStatus = array();
$conn->setTable("tb_status");
$conn->setFields("*");
$qrStatus = $conn->getDados("ORDER BY idStatus ASC");
while ($row = mysql_fetch_assoc($qrStatus)) {
  $arrayStatus += [$row['idStatus'] => $row['status_valor']];
}

$totalStatus = 0;
$arrayTotalStatus = array();
$conn->setTable("tb_membro INER JOIN tb_status ON(mem_status = idStatus)");
$conn->setFields("idStatus, COUNT(mem_status) as total");
$qrTotalStatus = $conn->getDados("GROUP BY idStatus ORDER BY idStatus ASC");
while ($row = mysql_fetch_assoc($qrTotalStatus)) {
  $arrayTotalStatus[] = array(
    'idStatus'=>$row['idStatus'],
    'total'=>$row['total'],
  );
  $totalStatus = $totalStatus + $row['total'];
}

$arraySexo = array();
$conn->setTable("tb_membro");
$conn->setFields("COUNT(mem_sexo) as total, mem_sexo, mem_status");
$qrSexo = $conn->getDados("WHERE mem_status = 1 GROUP BY mem_sexo ORDER BY mem_sexo ASC");
while ($row = mysql_fetch_assoc($qrSexo)) {
  $arraySexo += [$row['mem_sexo'] => $row['total']];
}

$arrayTotalEstadoCivil = array();
$conn->setTable("tb_membro INER JOIN tb_complemento ON(idMembro = comp_idMembro)");
$conn->setFields("COUNT(comp_estadoCivil) as total, comp_estadoCivil");
$qrEstCiv = $conn->getDados("WHERE mem_status = 1 GROUP BY comp_estadoCivil ORDER BY total DESC");
while ($row = mysql_fetch_assoc($qrEstCiv)) {
  $arrayTotalEstadoCivil[] = array(
    'estado_civil'=>$row['comp_estadoCivil'],
    'total'=>$row['total'],
  );
}

$totalMem = 0;
$arrayEscolaridade = array();
$conn->setTable("tb_membro INER JOIN tb_complemento ON(idMembro = comp_idMembro)");
$conn->setFields("COUNT(comp_escolaridade) as total, comp_escolaridade");
$qrEscolaridade = $conn->getDados("WHERE mem_status = 1 GROUP BY comp_escolaridade ORDER BY total DESC");
while ($row = mysql_fetch_assoc($qrEscolaridade)) {
  $arrayEscolaridade[] = array(
    'escolaridade'=>$row['comp_escolaridade'],
    'total'=>$row['total'],
  );
  $totalMem = $totalMem + $row['total'];
}

$arrayLabelSexo = array("1" => "Masculino", "2" => "Feminino");

@$maximoGraf = max(array_merge(array(0), array_column($arrayTotalStatus, 'total')))+100;

$maximoStatus = (floor($totalStatus/10)*10) + 300;

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Detalhes de Membros Cadastrados - @@IGREJA_NOME_CURTO@@</title>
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
            <h3>Detalhes de Membros Cadastrados <a class="btn btn-primary pull-right" data-toggle="modal" data-target="#modalPersonalizado"><span class="fa fa-line-chart" aria-hidden="true"></span> Gráfico Congregação</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <div class="box-body">
                <div class="col-md-6">
                  <h4 class="cent">Total de Membros - Por Status</h4>
                  <br>
                  <canvas id="barras-status"></canvas>
                </div>
                <div class="col-md-6">

                  <h4 class="cent">Total de Membros Ativos - Por Sexo</h4>
                  <br>
                  <canvas id="pizza-sexo"></canvas>
                </div>
                <div class="col-md-12">
                  <br><br>
                  <h4 class="cent">Total de Membros - Por Estado Civil</h4>
                  <br>
                  <canvas id="barras-estciv"></canvas>
                </div>
                <div class="col-md-12">
                  <br><br>
                  <h4 class="cent">Total de Membros - Por Escolaridade</h4>
                  <br>
                  <canvas id="colunas-escolaridade"></canvas>
                </div>
              </div>
              <script>
                var barStatusMembro = {
                  labels: ['Total', <?php foreach ($arrayTotalStatus as $key) {
                    echo "'".$arrayStatus[$key['idStatus']]."',";
                  }
                  ?>
                  ],
                  datasets: [
                  {
                    label: 'Total nesta categoria',
                    backgroundColor: [<?php echo "'#34495e'" ?>, <?php foreach ($arrayTotalStatus as $key) {
                      echo "'#10ac84', ";
                    }
                    ?> 
                    ],
                    borderColor: [<?php echo "'#34495e'" ?>, <?php foreach ($arrayTotalStatus as $key) {
                      echo "'#10ac84', ";
                    }
                    ?> 
                    ],
                    borderWidth: 3,
                    data: [<?php echo $totalStatus ?>, <?php foreach ($arrayTotalStatus as $key) {
                      echo $key['total'].",";
                    }
                    ?>
                    ],
                  },
                  ],
                };

                var doughnutDataMes = {
                  datasets: [
                  {
                    backgroundColor: ["#0984e3", "#e84393"],
                    borderWidth: 2,
                    data: [<?php foreach ($arraySexo as $key) {
                      echo $key.",";
                    }
                    ?>
                    ]
                  }
                  ],
                  labels: [<?php foreach ($arrayLabelSexo as $key) {
                    echo "'".$key."',";
                  }
                  ?>]
                };

                var barEstCiv = {
                  labels: [<?php foreach ($arrayTotalEstadoCivil as $key) {
                    echo "'".$key['estado_civil']."',";
                  }
                  ?>
                  ],
                  datasets: [
                  {

                    backgroundColor: "#8395a7",
                    borderColor: "#8395a7",
                    borderWidth: 3,
                    data: [<?php foreach ($arrayTotalEstadoCivil as $key) {
                      echo $key['total'].",";
                    }
                    ?>
                    ],
                  },
                  ],
                };

                var barEscolaridade = {
                  labels: [<?php foreach ($arrayEscolaridade as $key) {
                    echo "'".$key['escolaridade']."',";
                  }
                  ?>
                  ],
                  datasets: [
                  {
                    backgroundColor: "#ee5253",
                    borderColor: "#ee5253",
                    borderWidth: 3,
                    data: [<?php foreach ($arrayEscolaridade as $key) {
                      echo $key['total'].",";
                    }
                    ?>
                    ],
                  },
                  ],
                };

                window.onload = function() {
                  var ctx = document.getElementById('barras-status').getContext('2d');
                  window.myBar = new Chart(ctx, {
                    type: 'horizontalBar',
                    data: barStatusMembro,
                    options: {
                      responsive: true,
                      legend: {display: false},
                      plugins: {
                        datalabels: {
                          color: '#000',
                          font: {
                            weight: 'bold'
                          },
                          anchor: 'end',
                          align: 'end',
                          offset: 20,
                        }
                      },
                      scales: {
                        xAxes: [{
                          ticks: {
                            suggestedMax: <?=$maximoStatus?>,
                            stepSize: 500,
                          }
                        }]
                      },
                    }
                  });
                  var ctx3 = document.getElementById('barras-estciv').getContext('2d');
                  window.myBar = new Chart(ctx3, {
                    type: 'bar',
                    data: barEstCiv,
                    options: {
                      responsive: true,
                      legend: {display: false},
                      plugins: {
                        datalabels: {
                          color: '#000',
                          font: {
                            weight: 'bold'
                          },
                          anchor: 'end',
                          align: 'end',
                          offset: 20,
                        }
                      },
                      scales: {
                        yAxes: [{
                          ticks: {
                            suggestedMax: 2000,
                          }
                        }]
                      },
                    }
                  });
                };
                var ctx = document.getElementById('colunas-escolaridade').getContext('2d');
                window.myBar = new Chart(ctx, {
                  type: 'horizontalBar',
                  data: barEscolaridade,
                  options: {
                    responsive: true,
                    legend: {display: false},
                    plugins: {
                      datalabels: {
                        color: '#000',
                        font: {
                          weight: 'bold'
                        },
                        anchor: 'end',
                        align: 'end',
                        offset: 20,
                      }
                    },
                    scales: {
                      yAxes: [{
                        ticks: {
                          suggestedMax: <?=@$maximoGraf?>,
                        }
                      }]
                    },
                  }
                });
                var ctx2 = document.getElementById('pizza-sexo').getContext('2d');
                window.myDoughnut = new Chart(ctx2, {
                  type: 'doughnut',
                  data: doughnutDataMes,
                  options: {
                    rotation: 1 * Math.PI,
                    circumference: 1 * Math.PI,
                    cutoutPercentage: 35,
                    responsive: true,
                    legend: {display: true, position: "bottom"},
                    plugins: {
                      datalabels: {
                        formatter: (value, ctx2) => {
                          let datasets = ctx2.chart.data.datasets;
                          if (datasets.indexOf(ctx2.dataset) === datasets.length - 1) {
                            let sum = datasets[0].data.reduce((a, b) => a + b, 0);
                            let percentage = Math.round((value / sum) * 100) + '%';
                            return value + " - " + percentage;
                          } else {
                            return percentage;
                          }
                        },
                        color: '#fff',
                        font: {weight: 'bold', size: 14}
                      }
                    }
                  }
                });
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

  <div class="modal fade" id="modalPersonalizado" tabindex="-1">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="myModalLabel">Geração de Gráfico personalizado</h4>
        </div>
        <div class="modal-body">
          <form name="formPesquisa" action="grafico-membros" method="POST" target="_blank" class="form-horizontal">
            <div class="form-group">
              <label class="col-md-2 control-label" for="congregacao">Congregação</label>
              <div class="col-md-9">
                <select name="congregacao" id="congregacao" class="form-control input-md">
                  <!-- <option value="0">Todas</option> -->
                  <?php
                  foreach ($arrayCongregacoes as $key => $value){
                    echo '<option value="'.$key.'">'.$value.'</option>';
                  }
                  ?>
                </select>
              </div>
            </div>
            <!-- <div class="form-group">
              <label class="col-md-2 control-label" for="status">Status</label>
              <div class="col-md-5">
                <select name="status" id="status" class="form-control input-md">
                  <option value="0">Todos</option>
                  <?php
                  foreach ($arrayStatus as $key => $value){
                    echo '<option value="'.$key.'">'.$value.'</option>';
                  }
                  ?>
                </select>
              </div>
              <label class="col-md-1 control-label" for="sexo">Sexo</label>
              <div class="col-md-3">
                <select name="sexo" id="sexo" class="form-control input-md">
                  <option value="0">Todos</option>
                  <option value="1">Masculino</option>
                  <option value="2">Feminino</option>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label class="col-md-2 control-label" for="escolaridade">Escolaridade</label>
              <div class="col-md-9">
                <select name="escolaridade" id="escolaridade" class="form-control input-md">
                  <option value="0">Todas</option>
                  <option value="ND">ND</option>
                  <option value="Não Alfabetizado">Não Alfabetizado</option>
                  <option value="Ens. Fundamental Incompleto">Ens. Fundamental Incompleto</option>
                  <option value="Ens. Fundamental Completo">Ens. Fundamental Completo</option>
                  <option value="Ensino Médio Incompleto">Ensino Médio Incompleto</option>
                  <option value="Ensino Médio Completo">Ensino Médio Completo</option>
                  <option value="Ensino Superior Incompleto">Ensino Superior Incompleto</option>
                  <option value="Ensino Superior Completo">Ensino Superior Completo</option>
                  <option value="Especialista">Especialista</option>
                  <option value="Mestre">Mestre</option>
                  <option value="Doutor">Doutor</option>
                  <option value="Pós Doutor">Pós Doutor</option>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label class="col-md-2 control-label" for="tipo">Tipo</label>
              <div class="col-md-9">
                <select class="form-control" name="tipo" id="tipo">
                  <option value="2">Barras</option>
                  <option value="3">Colunas</option>
                  option
                </select> 
              </div>
            </div> -->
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