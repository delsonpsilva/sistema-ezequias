<?php require_once __DIR__.'/../_guarda.php'; ?><?php
sleep(1);
include("../bd/ManipulaDados.php");

$pesquisa = $_GET['pesquisa'];
$cont = 1;

$conn = new ManipulaDados();

$conn->setTable("tb_saida INNER JOIN tb_codigo_saida ON(codS_numero = sai_idOperacao)");
$conn->setFields("*");
$qrSaida = $conn->getDados("WHERE '$pesquisa' <> '' AND (sai_nomeRecebedor LIKE '%$pesquisa%' OR idSaida LIKE '$pesquisa' OR sai_valor LIKE '%$pesquisa%' OR codS_descricao LIKE '%$pesquisa%') GROUP BY idSaida ORDER BY DATE(sai_data) DESC");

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
  <div class='table-responsive'>
  <table class=\"table table-condensed table-striped table-bordered\">
    <thead>
      <tr>
        <th>#</th>
        <th class='cent' width='10%'>Controle</th>
        <th width='30%'>Contribuinte</th>
        <th width='15%'>Operação</th>
        <th width='10%'>Categoria</th>
        <th class='cent'>Valor</th>
        <th class='cent'>Data</th>
        <th class='cent'>Opções</th>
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
        <td class='cent' style='vertical-align: middle;'><a href=\"GerarCupom?idOperacao=".$dadosSaida['idSaida']."&tipo=2". "\"class=\"btn btn-gsdk btn-warning-gsdk cent\" target='_blank'> Gerar Cupom</a></td>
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