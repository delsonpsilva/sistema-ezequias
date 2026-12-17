<?php require_once __DIR__.'/../_guarda.php'; ?><?php
include("../bd/ManipulaDados.php");

$pesquisa = $_GET['pesquisa'];
$cont = 1;

$conn = new ManipulaDados();

$conn->setTable("tb_recibo");
$conn->setFields("*");
$qrRecibos = $conn->getDados("WHERE '$pesquisa' <> '' AND (rec_referencia LIKE '%$pesquisa%' OR rec_nome LIKE '%$pesquisa%' OR rec_valor LIKE '%$pesquisa%' OR rec_cpf_cnpj LIKE '%$pesquisa%') ORDER BY idRecibo DESC");

$quantidade = mysql_num_rows($qrRecibos);

if($quantidade == 0){
  echo "<div class=\"col-md-3\"></div>
  <div class=\"col-md-6\" id=\"inscError\">
  <div class=\"alert alert-danger cent\">
  <h4> Nenhum resultado encontrado! </h4> 
  </div>
  </div>";
}else{
  echo "<div class=\"\">          
  <h4>Resultado da Pesquisa</h4>
  <div class='table-responsive'>
  <table class=\"table table-condensed table-striped table-bordered\">
  <thead>
  <tr>
  <th class='cent' width='10%'>#</th>
  <th width='45%'>Nome</th>
  <th width='20%' class='cent'>Data</th>
  <th width='20%' class='cent'>Valor</th>
  <th class='cent' colspan='3'>Opções</th>
  </tr>
  </thead>
  <tbody>";
  while($dadosRecibo = mysql_fetch_assoc($qrRecibos)){
    echo "<tr>
    <td class='cent' style='vertical-align: middle;'>".$cont."</td>
    <td style='vertical-align: middle;'>".$dadosRecibo['rec_nome']."</td>
    <td class='cent' style='vertical-align: middle;'>".date("d/m/Y", strtotime($dadosRecibo['rec_create_time']))."</td>
    <td class='cent' style='vertical-align: middle;'>".number_format($dadosRecibo['rec_valor'], 2, ',', '.')."</td>
    <td class='cent' style='vertical-align: middle;'><button data-toggle=\"modal\" data-target=\"#view-modal\" data-id=".$dadosRecibo['idRecibo']."\" id=\"getInfo\" class=\"btn btn-gsdk btn-primary-gsdk btn-sm cent \" title='Ver Detalhes'> Detalhes </button></td>
    <td class='cent' style='vertical-align: middle;'><a href='ReimprimirRecibo?id_recibo=".$dadosRecibo['idRecibo']."&tipo=1' target='_blank' class='btn btn-gsdk btn-warning-gsdk btn-sm cent'> Reimprimir Recibo</a></td>
    <td style='vertical-align: middle;'width=\"3%\"><a href=\"#\" class=\"btn btn-gsdk btn-danger-gsdk btn-sm cent\" onclick=\"excluir(".$dadosRecibo['idRecibo'].")\"> Excluir</a></td>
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