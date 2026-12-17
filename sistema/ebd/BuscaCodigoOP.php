<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
sleep(1);
include("../bd/ManipulaDados.php");
$conn = new ManipulaDados();

$pesquisa = $_GET['pesquisa'];
$tipoCodigo = $_GET['tipoCodigo'];

if($tipoCodigo=='1'){
$conn->setTable("tb_codigo_entrada");
$conn->setFields("*");
$qrEntrada = $conn->getDados("WHERE '$pesquisa' <> '' AND (codE_numero LIKE '%$pesquisa%' OR codE_descricao LIKE '%$pesquisa%')");

$quantidade = mysql_num_rows($qrEntrada);

if($quantidade == 0){
  echo "<div class=\"col-md-3\"></div>
  <div class=\"col-md-6\" id=\"inscError\">
    <div class=\"alert alert-danger cent\">
      <h4> Código não existe! </h4> 
    </div>
  </div>";
}else{
  echo "<div class=\"\">          
  <h4>Resultado da Pesquisa</h4>
  <table class=\"table table-condensed table-striped table-bordered\">
    <thead>
      <tr>
        <th>Código</th>
        <th>Descrição</th>
        <th class=\"cent\">Opções</th>
      </tr>
    </thead>
    <tbody>";
      while($dadosCodigo = mysql_fetch_assoc($qrEntrada)){
        echo "<tr>
        <td>".$dadosCodigo["codE_numero"]."</td>
        <td>".$dadosCodigo["codE_descricao"]."</td>
        <td class='cent'><a href=\"alterar-codigo-entrada?id=".$dadosCodigo['idCodigoEntrada']."\" class=\"btn btn-info btn-sm\"> Alterar</a></td>
      </tr>";
    }
    echo "</tbody>
  </table>
</div>
<hr style='width=100%; backgorund-color: #000; height: 3px;'>";
}

}elseif($tipoCodigo=='2'){
$conn->setTable("tb_codigo_saida INNER JOIN tb_categoria_codigo ON(tb_codigo_saida.codS_categoria = tb_categoria_codigo.idCategoria)");
$conn->setFields("*");
$qrSaida = $conn->getDados("WHERE codS_categoria = idCategoria AND '$pesquisa' <> '' AND (codS_numero LIKE '%$pesquisa%' OR codS_descricao LIKE '%$pesquisa%') GROUP BY idCodigoSaida ORDER BY codS_descricao ASC");

$quantidade = mysql_num_rows($qrSaida);

if($quantidade == 0){
  echo "<div class=\"col-md-3\"></div>
  <div class=\"col-md-6\" id=\"inscError\">
    <div class=\"alert alert-danger cent\">
      <h4> Código não existe! </h4> 
    </div>
  </div>";
}else{
  echo "<div class=\"\">          
  <h4>Resultado da Pesquisa</h4>
  <table class=\"table table-condensed table-striped table-bordered\">
    <thead>
      <tr>
        <th>Código</th>
        <th>Descrição</th>
        <th>Categoria</th>
        <th class=\"cent\">Opções</th>
      </tr>
    </thead>
    <tbody>";
      while($dadosCodigo = mysql_fetch_assoc($qrSaida)){
        echo "<tr>
        <td>".$dadosCodigo["codS_numero"]."</td>
        <td>".$dadosCodigo["codS_descricao"]."</td>
        <td>".$dadosCodigo["cat_nome"]."</td>
        <td class='cent'><a href=\"alterar-codigo-saida?id=".$dadosCodigo['idCodigoSaida']."\" class=\"btn btn-info btn-sm\"> Alterar</a></td>
      </tr>";
    }
    echo "</tbody>
  </table>
</div>
<hr style='width=100%; backgorund-color: #000; height: 3px;'>";
}
}
?>