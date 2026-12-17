<?php require_once __DIR__.'/../_guarda.php'; ?><?php 
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include("../bd/ManipulaDados.php");

$conn = new ManipulaDados();

date_default_timezone_set("America/Fortaleza");
$dataAtual = date("Y-m-d H:i:s");

$idUser = $_SESSION['idUsuario'];
$idSaidaProduto = addslashes(@$_REQUEST["idSaida"]);
$idCong = addslashes(@$_REQUEST["idCong"]);
$responsavelCong = addslashes(@$_REQUEST["responsavelCong"]);
$idProd = $_REQUEST["idProd"];
$quantidade = $_REQUEST["quantidade"];

if(!empty($idProd) || !empty($quantidade)){

  $conn->setTable("tb_item_saida");
  $conn->setFieldId("sai_idSaidaProduto");
  $conn->setValueId("$idSaidaProduto");
  $conn->delete();

  $dataFinal = addslashes(@$_REQUEST['dataCadSaida']);
  $dataFinal = explode("/", $dataFinal);
  $dataSaida = $dataFinal[2].'-'.$dataFinal[1].'-'.$dataFinal[0];

  $conn->setTable("tb_saida_produto");
  $conn->setFields("sai_idCongregacao = $idCong, sai_responsavel = '$responsavelCong', sai_data = '$dataSaida', sai_idUsuario = $idUser");
  $conn->setFieldId('idSaidaProduto');
  $conn->setValueId($idSaidaProduto);
  $conn->update();

  $idProd = $_REQUEST["idProd"];
  $quantidade = $_REQUEST["quantidade"];

  foreach ($idProd as $key => $value) {
    if(!empty($idProd[$key])){
      $conn->setTable("tb_item_saida");
      $conn->setFields("sai_idProduto, sai_quantidade, sai_idSaidaProduto");
      $conn->setDados("'$idProd[$key]', '$quantidade[$key]', $idSaidaProduto");
      $conn->insert();
    }
  }

  header("Location: SaidaProdutos?id=$idSaidaProduto");
}else{
  header("Location: SaidaProdutos?id=$idSaidaProduto");
}
?>