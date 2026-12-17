<?php require_once __DIR__.'/../_guarda.php'; ?><?php
sleep(1);
include("../bd/ManipulaDados.php");

$idCong = $_GET['congregacao'];
$ano = $_GET['ano'];

$conn = new ManipulaDados();

$arrayMeses = array('1' => 'Janeiro', '2' => 'Fevereiro' , '3' => 'Março' , '4' => 'Abril' , '5' => 'Maio', '6' =>'Junho' , '7' =>'Julho' , '8' =>'Agosto' , '9' =>'Setembro' , '10' =>'Outubro' , '11' =>'Novembro' , '12' =>'Dezembro');

$arrayEntradas = array();
$conn->setTable("tb_entrada");
$conn->setFields("MONTH(ent_data) as mes, sum(ent_valor) as total");
$qrEnt = $conn->getDados("WHERE ent_idCongregacao = $idCong AND ent_idCaixa = 1 AND YEAR(ent_data) = '$ano' GROUP BY MONTH(ent_data)");
while ($row = mysql_fetch_assoc($qrEnt)) {
  $arrayEntradas[] = array(
    'mes'=>$row['mes'],
    'total'=>$row['total'],
  );
}

$conn->setTable("tb_saida");
$conn->setFields("MONTH(sai_data) as mes, sum(sai_valor) as total");
$qrSai = $conn->getDados("WHERE sai_idCongregacao = $idCong AND sai_idCaixa = 1 AND YEAR(sai_data) = '$ano' GROUP BY MONTH(sai_data)");

$quantidade = mysql_num_rows($qrEnt);

if($quantidade == 0){
  echo "<div class=\"col-md-3\"></div>
  <div class=\"col-md-6\" id=\"inscError\">
  <div class=\"alert alert-danger cent\">
  <h4> Nenhuma entrada encontrada! </h4> 
  </div>
  </div>";
}else{
  echo"
  <script src='../js/chart/Chart.min.js'></script>
  <script src='../js/chart/utils.js'></script>
  <script src='../js/chart/chartjs-plugin-datalabels.js'></script>
  <div id='container' style='width: 100%;'>
    <canvas id='cong-mes'></canvas>
  </div>
  <script>
    var lineChartDataPesq = {
      labels: [";
      foreach ($arrayEntradas as $key) {
        echo "'".$arrayMeses[$key['mes']]."',";
      }echo "],
      datasets: [
      {
        label: 'Total de Entradas',
        backgroundColor: 'white',
        borderColor: 'navy',
        borderWidth: 2,
        data: [";
        foreach ($arrayEntradas as $key) {
          echo number_format($key['total'], 0, ',','').',';
        }
        echo "],
        fill: false,
      },
      {
        label: 'Total de Saídas',
        backgroundColor: 'white',
        borderColor: 'red',
        borderWidth: 2,
        data: [";
        while ($totalSai = mysql_fetch_assoc($qrSai)) {
          echo number_format($totalSai['total'], 0, ',','').',';
        }
        echo"],
        fill: false,
      }
      ],
    };

    window.onload = function() {
      var ctx1 = document.getElementById('cong-mes').getContext('2d');
      window.myLine = new Chart(ctx1, {
        type: 'line',
        data: lineChartDataPesq,
        options: {
          responsive: true,
          legend: {display: false},
          title: {display: true,text: 'TOTAL DE ENTRADAS E SAÍDAS - @@IGREJA_NOME_CURTO@@'},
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
                suggestedMax: 50000,
              }
            }]
          },
          plugins: {
           datalabels: {
            color: '#000',
            formatter: (value, ctx1) => {
             let datasets = ctx1.chart.data.datasets;

             if (datasets.indexOf(ctx1.dataset) === datasets.length - 1) {
               let sum = datasets[0].data.reduce((a, b) => a + b, 0);
               let percentage = ((value / sum) * 100).toFixed(2) + '%';
               return value;
             } else {
               return value;
             }
           },
           font: {
            weight: 'bold'
          },
          anchor: 'end',
          align: 'end',
          offset: 10,
        }
      }
    }
  });
    };

  </script>
  <hr style='width=100%; backgorund-color: #000; height: 3px;'>";
  }
?>