<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(2);
include("../bd/ManipulaDados.php");
include("../bd/extenso.php");

$idUser = $_SESSION['idUsuario'];
$idEntrada = @$_REQUEST["id"];

$conn = new ManipulaDados();

$nome = addslashes(@$_REQUEST["nome"]);
if(!empty($_REQUEST["idMembroSelecionado"])){
	$idMembroSelecionado = addslashes(@$_REQUEST["idMembroSelecionado"]);
}else{
	$idMembroSelecionado = 1;
}
$codigoOperacao = addslashes(@$_REQUEST["codigoOperacao"]);
$valor = addslashes(@$_REQUEST["valor"]);
// aceita "1.234,56" ou "100,50" (vírgula) além de "100.50"
if (strpos((string)$valor, ",") !== false) { $valor = str_replace(",", ".", str_replace(".", "", $valor)); }
$congregacao = addslashes(@$_REQUEST["congregacao"]);
$data = addslashes(@$_REQUEST["data"]);

$valorExtenso = extenso($valor);

$dataCorta = addslashes(@$_REQUEST["data"]);
$dataCorta = explode("/", $dataCorta);
$dataFinal = $dataCorta[2].'-'.$dataCorta[1].'-'.$dataCorta[0];
require_once __DIR__.'/../_alteracao.php'; alt_interceptar('e', (int)$idEntrada, array('data' => $dataFinal, 'valor' => $valor, 'nome' => stripslashes($nome), 'op' => stripslashes($codigoOperacao), 'cong' => stripslashes($congregacao), 'membro' => stripslashes((string)$idMembroSelecionado)), basename(__DIR__)); // ALT-1910
require_once __DIR__.'/../_trava_mes.php'; $idEntrada = (int)$idEntrada; trava_exigir_alteracao('entrada', $idEntrada, $dataFinal, $valor);

$conn->setTable("tb_entrada");
$conn->setFields("ent_idMembro = $idMembroSelecionado, ent_nomeContribuinte = '$nome', ent_idOperacao = '$codigoOperacao', ent_valor = $valor, ent_data = '$dataFinal', ent_idCongregacao = '$congregacao', ent_idUsuario = $idUser");
$conn->setFieldId("idEntrada");
$conn->setValueId($idEntrada);
$conn->update();

header("Location: GerarCupom?idOperacao=$idEntrada&tipo=1");

?>