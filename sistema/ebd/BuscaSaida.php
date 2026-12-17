<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
sleep(1);
include("../bd/ManipulaDados.php");
session_start();

$pesquisa = $_GET['pesquisa'];
$idCong = $_SESSION['congregacao'];
$cont = 1;

$conn = new ManipulaDados();

$conn->setTable("tb_saida");
$conn->setFields("*");
$qrSaida = $conn->getDados("WHERE '$pesquisa' <> '' AND sai_nomeRecebedor LIKE '%$pesquisa%' AND sai_idCongregacao = $idCong ORDER BY DATE(sai_data) DESC");

$quantidade = mysql_num_rows($qrSaida);

if($quantidade == 0){
  echo "<div class=\"col-md-3\"></div>
  <div class=\"col-md-6\" id=\"inscError\">
    <div class=\"alert alert-danger cent\">
      <h4> Nenhuma saída encontrada! </h4> 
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
        <th width='30%'>Contribuinte</th>
        <th width='15%'>Operação</th>
        <th width='10%'>Categoria</th>
        <th class='cent'>Valor</th>
        <th class='cent'>Data</th><th class='cent'>Cupom</th>
      </tr>
    </thead>
    <tbody>";
      while($dadosSaida = mysql_fetch_assoc($qrSaida)){
        $idOperacao = $dadosSaida['sai_idOperacao'];
        $conn->setTable("tb_codigo_saida INNER JOIN tb_categoria_codigo ON(tb_codigo_saida.codS_categoria = tb_categoria_codigo.idCategoria)");
        $conn->setFields("codS_numero, codS_descricao, cat_nome");
        $qrCodS = $conn->getDados("WHERE codS_numero = $idOperacao");
        $dadosOP = mysql_fetch_assoc($qrCodS);
        echo "<tr>
        <td class='cent' style='vertical-align: middle;'>".$cont."</td>
        <td class='cent' style='vertical-align: middle;'>".str_pad($dadosSaida['idSaida'],4,"0",STR_PAD_LEFT)."</td>
        <td style='vertical-align: middle;'>".$dadosSaida['sai_nomeRecebedor']."</td>
        <td style='vertical-align: middle;'>".$dadosOP['codS_descricao']."</td>
        <td style='vertical-align: middle;'>".$dadosOP['cat_nome']."</td>
        <td class='cent' style='vertical-align: middle;'>".number_format($dadosSaida['sai_valor'], 2, ',', '.')."</td>
        <td class='cent' style='vertical-align: middle;'>".date("d/m/Y", strtotime($dadosSaida['sai_data']))."</td>
<td class='cent' style='vertical-align: middle;'><a class='btn btn-warning btn-xs' title='Imprimir cupom' target='_blank' href='GerarCupom?idOperacao=".(int)$dadosSaida['idSaida']."&tipo=2'><i class='fa fa-print'></i> Cupom</a></td>
      </tr>";
      $cont++;
    }
    echo "</tbody>
  </table>
</div>
<hr style='width=100%; backgorund-color: #000; height: 3px;'>";
}
?>