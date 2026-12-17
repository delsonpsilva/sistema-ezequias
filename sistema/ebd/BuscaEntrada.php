<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
sleep(1);
include("../bd/ManipulaDados.php");
session_start();

$pesquisa = $_GET['pesquisa'];
$idCong = $_SESSION['congregacao'];
$cont = 1;

$conn = new ManipulaDados();

$conn->setTable("tb_entrada");
$conn->setFields("*");
$qrEntrada = $conn->getDados("WHERE '$pesquisa' <> '' AND ent_nomeContribuinte LIKE '%$pesquisa%' AND ent_idCongregacao = $idCong ORDER BY DATE(ent_data) DESC");

$quantidade = mysql_num_rows($qrEntrada);

if($quantidade == 0){
  echo "<div class=\"col-md-3\"></div>
  <div class=\"col-md-6\" id=\"inscError\">
    <div class=\"alert alert-danger cent\">
      <h4> Nenhuma entrada encontrada! </h4> 
    </div>
  </div>";
}else{
  echo "<div class=\"\">          
  <h4>Resultado da Pesquisa</h4>
  <table class=\"table table-condensed table-striped table-bordered\">
    <thead>
      <tr>
        <th>#</th>
        <th class='cent' width='10%'>Controle</th>
        <th width='40%'>Contribuinte</th>
        <th width='20%' class='cent'>Operação</th>
        <th class='cent'>Valor</th>
        <th class='cent'>Data</th><th class='cent'>Cupom</th>
      </tr>
    </thead>
    <tbody>";
      while($dadosEntrada = mysql_fetch_assoc($qrEntrada)){
        $idOperacao = $dadosEntrada['ent_idOperacao'];
        $conn->setTable("tb_codigo_entrada");
        $conn->setFields("codE_descricao");
        $qrCodE = $conn->getDados("WHERE codE_numero = $idOperacao");
        $dadosOP = mysql_fetch_assoc($qrCodE);
        echo "<tr>
        <td class='cent' style='vertical-align: middle;'>".$cont."</td>
        <td class='cent' style='vertical-align: middle;'>".str_pad($dadosEntrada['idEntrada'],4,"0",STR_PAD_LEFT)."</td>
        <td style='vertical-align: middle;'>".$dadosEntrada['ent_nomeContribuinte']."</td>
        <td style='vertical-align: middle;'>".$dadosOP['codE_descricao']."</td>
        <td class='cent' style='vertical-align: middle;'>".number_format($dadosEntrada['ent_valor'], 2, ',', '.')."</td>
        <td class='cent' style='vertical-align: middle;'>".date("d/m/Y", strtotime($dadosEntrada['ent_data']))."</td>
<td class='cent' style='vertical-align: middle;'><a class='btn btn-warning btn-xs' title='Imprimir cupom' target='_blank' href='GerarCupom?idOperacao=".(int)$dadosEntrada['idEntrada']."&tipo=1'><i class='fa fa-print'></i> Cupom</a></td>
      </tr>";
      $cont++;
    }
    echo "</tbody>
  </table>
</div>
<hr style='width=100%; backgorund-color: #000; height: 3px;'>";
}
?>