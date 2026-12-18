<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
/* nivel: guarda da EBD */;
include("../bd/ManipulaDados.php");
include("../bd/extenso.php");
include_once("conf.php");
$idCaixa = ID_CAIXA;

$idUser = $_SESSION['idUsuario'];

$conn = new ManipulaDados();

$nome = addslashes(@$_REQUEST["nome"]);
if($_REQUEST["idMembroSelecionado"]==NULL || $_REQUEST["idMembroSelecionado"]==''){
	$idMembroSelecionado = 0001;
}else{
	$idMembroSelecionado = addslashes(@$_REQUEST["idMembroSelecionado"]);
}
$codigoOperacao = addslashes(@$_REQUEST["codigoOperacao"]);
$descricaoCodigo = addslashes(@$_REQUEST["descricaoCOdigo"]);
$valor = addslashes(@$_REQUEST["valor"]);
// aceita "1.234,56" ou "100,50" (vírgula) além de "100.50"
if (strpos((string)$valor, ",") !== false) { $valor = str_replace(",", ".", str_replace(".", "", $valor)); }
$congregacao = addslashes(@$_REQUEST["congregacao"]);
$data = addslashes(@$_REQUEST["data"]);

$valorExtenso = extenso($valor);

$dataCorta = addslashes(@$_REQUEST["data"]);
$dataCorta = explode("/", $dataCorta);
$dataFinal = $dataCorta[2].'-'.$dataCorta[1].'-'.$dataCorta[0];
require_once __DIR__.'/../_trava_mes.php'; trava_exigir($dataFinal, 'entrada', $valor);

$conn->setTable("tb_entrada");
$conn->setFields("ent_idMembro, ent_nomeContribuinte, ent_idOperacao, ent_idCaixa, ent_valor, ent_data, ent_idCongregacao, ent_idUsuario");
$conn->setDados("$idMembroSelecionado, '$nome','$codigoOperacao', $idCaixa, $valor, '$dataFinal', $congregacao, $idUser");
$idEntrada = $conn->insert();

if(($_REQUEST["carne"]!=NULL || $_REQUEST["carne"]!='') && $idCaixa == '4'){
	$carne = addslashes(@$_REQUEST["carne"]);
}

// o carne so entra quando a folha foi informada: antes, a variavel sempre
// existia (mesmo vazia) e o insert saia quebrado em toda entrada sem carne
if (trim((string)$carne) !== '' && is_numeric(trim((string)$carne))) {
	$conn->setTable("tb_carne");
	$conn->setFields("carne_numero, carne_idEntrada");
	$conn->setDados("$carne, $idEntrada");
	$conn->insert();
}

$msg = base64_encode("Entrada cadastrada com sucesso!");

header("Location: cadastrar-entrada?msg=$msg&cupom=".(int)$idEntrada);

?>