<?php require_once __DIR__.'/../_guarda.php'; ?><?php
include("../bd/ManipulaDados.php");

$pesquisa = $_GET['pesquisa'];
$cont = 1;

$conn = new ManipulaDados();

$conn->setTable("tb_saida_produto INNER JOIN tb_congregacao ON(sai_idCongregacao = idCongregacao)");
$conn->setFields("*");
$qrSaidaProdutos = $conn->getDados("WHERE '$pesquisa' <> '' AND (sai_responsavel LIKE '%$pesquisa%' OR cong_nome LIKE '%$pesquisa%') ORDER BY idSaidaProduto DESC");

$quantidade = mysql_num_rows($qrSaidaProdutos);

if($quantidade == 0){
  echo "<div class=\"col-md-3\"></div>
  <div class=\"col-md-6\" id=\"inscError\">
  <div class=\"alert alert-danger cent\">
  <h4> Nenhuma saída de produtos encontrada! </h4> 
  </div>
  </div>";
}else{
  echo "<div class=\"\">          
  <h4>Resultado da Pesquisa</h4>
  <div class='table-responsive'>
  <table class=\"table table-condensed table-striped table-bordered\">
  <thead>
  <tr>
  <th>#</th>
  <th>Congregação</th>
  <th>Responsável</th>
  <th class='cent'>Data</th>
  <th colspan='3' width='10%' class='cent'>Opções</th>
  </tr>
  </thead>
  <tbody>";
  while($dadosSaida = mysql_fetch_assoc($qrSaidaProdutos)){
    echo "<tr>
    <td style='vertical-align: middle;'>".$cont."</td>
    <td style='vertical-align: middle;'>".$dadosSaida['cong_nome']."</td>
    <td style='vertical-align: middle;'>".$dadosSaida['sai_responsavel']."</td>
    <td style='vertical-align: middle;' class='cent'>".date('d/m/Y', strtotime($dadosSaida['sai_data']))."</td>
    <td class='cent' style='vertical-align: middle;'><button data-toggle=\"modal\" data-target=\"#view-modal\" data-id=".$dadosSaida['idSaidaProduto']."\" id=\"getInfo\" class=\"btn btn-gsdk btn-primary-gsdk cent\"> Ver</button></td>
    <td class='cent' style='vertical-align: middle;'><a href='SaidaProdutos?id=".$dadosSaida['idSaidaProduto']."' target='_blank' class=\"btn btn-gsdk btn-warning-gsdk cent\"> Recibo</a></td>
    <td style='vertical-align: middle;'width=\"3%\"><a href=\"#\" class=\"btn btn-gsdk btn-danger-gsdk cent\" onclick=\"excluir(".$dadosSaida['idSaidaProduto'].")\"> Excluir</a></td>
    </tr>";
    $cont++;
  }
  echo "</tbody>
  </table>
  </div>
  </div>
  <hr style='width=100%; backgorund-color: #000; height: 3px;'>";
}
?>