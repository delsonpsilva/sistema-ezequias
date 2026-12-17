<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(2);
include("../bd/ManipulaDados.php");
include("../bd/extenso.php");

$idUser = $_SESSION['idUsuario'];
$idSaida = @$_REQUEST["id"];

$conn = new ManipulaDados();

$nome = addslashes(@$_REQUEST["nome"]);
if(!empty($_REQUEST["idMembroSelecionado"])){
	$idMembroSelecionado = addslashes(@$_REQUEST["idMembroSelecionado"]);
}else{
	$idMembroSelecionado = 1;
}
$codigoOperacao = addslashes(@$_REQUEST["codigoOperacao"]);
$descricaoCOdigo = addslashes(@$_REQUEST["descricaoCOdigo"]);
$valor = addslashes(@$_REQUEST["valor"]);
// aceita "1.234,56" ou "100,50" (vírgula) além de "100.50"
if (strpos((string)$valor, ",") !== false) { $valor = str_replace(",", ".", str_replace(".", "", $valor)); }
$categoria = addslashes(@$_REQUEST["categoriaSaida"]);
$idCategoria = addslashes(@$_REQUEST["categoriaSaida"]);
$congregacao = addslashes(@$_REQUEST["congregacao"]);
$data = addslashes(@$_REQUEST["data"]);

$valorExtenso = extenso($valor);

$dataCorta = addslashes(@$_REQUEST["data"]);
$dataCorta = explode("/", $dataCorta);
$dataFinal = $dataCorta[2].'-'.$dataCorta[1].'-'.$dataCorta[0];
require_once __DIR__.'/../_alteracao.php'; alt_interceptar('s', (int)$idSaida, array('data' => $dataFinal, 'valor' => $valor, 'nome' => stripslashes($nome), 'op' => stripslashes($codigoOperacao), 'cong' => stripslashes($congregacao), 'membro' => stripslashes((string)$idMembroSelecionado)), basename(__DIR__)); // ALT-1910
require_once __DIR__.'/../_trava_mes.php'; $idSaida = (int)$idSaida; trava_exigir_alteracao('saida', $idSaida, $dataFinal, $valor);

$conn->setTable("tb_categoria_codigo");
$conn->setFields("idCategoria");
$qrCodC = $conn->getDados("WHERE cat_nome LIKE '%$categoria%'");
$dadosCatC = mysql_fetch_assoc($qrCodC);
$idCat = $dadosCatC['idCategoria'];

$conn->setTable("tb_saida");
$conn->setFields("sai_idMembro = $idMembroSelecionado, sai_nomeRecebedor = '$nome', sai_idOperacao = '$codigoOperacao', sai_valor = $valor, sai_data = '$dataFinal', sai_idCongregacao = $congregacao, sai_categoria = '$categoria', sai_idCategoria = $idCat, sai_idUsuario = $idUser");
$conn->setFieldId("idSaida");
$conn->setValueId($idSaida);
$conn->update();

header("Location: GerarCupom?idOperacao=$idSaida&tipo=2");

?>