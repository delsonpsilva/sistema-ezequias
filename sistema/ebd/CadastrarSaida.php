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

$idCategoria = 1;

if(isset($_REQUEST["codigoOperacao"]) AND !empty($_REQUEST['codigoOperacao'])){
	$codOpS = addslashes(@$_REQUEST["codigoOperacao"]);
	
	$conn->setTable("tb_codigo_saida");
	$conn->setFields("*");
	$qrCodS = $conn->getDados("WHERE codS_numero = $codOpS");
	$dadosCodS = mysql_fetch_assoc($qrCodS);
	if(mysql_num_rows($qrCodS)>0){
		$idCategoria = $dadosCodS['codS_categoria'];
	}
}

$nome = addslashes(@$_REQUEST["nome"]);
if($_REQUEST["idMembroSelecionado"]==NULL || $_REQUEST["idMembroSelecionado"]==''){
	$idMembroSelecionado = 0001;
}else{
	$idMembroSelecionado = addslashes(@$_REQUEST["idMembroSelecionado"]);
}
$codigoOperacao = addslashes(@$_REQUEST["codigoOperacao"]);
$descricaoCOdigo = addslashes(@$_REQUEST["descricaoCOdigo"]);
$valor = addslashes(@$_REQUEST["valor"]);
// aceita "1.234,56" ou "100,50" (vírgula) além de "100.50"
if (strpos((string)$valor, ",") !== false) { $valor = str_replace(",", ".", str_replace(".", "", $valor)); }
$congregacao = addslashes(@$_REQUEST["congregacao"]);
$data = addslashes(@$_REQUEST["data"]);

$valorExtenso = extenso($valor);

$dataCorta = addslashes(@$_REQUEST["data"]);
$dataCorta = explode("/", $dataCorta);
$dataFinal = $dataCorta[2].'-'.$dataCorta[1].'-'.$dataCorta[0];
require_once __DIR__.'/../_trava_mes.php'; trava_exigir($dataFinal, 'saida', $valor);

$conn->setTable("tb_saida");
$conn->setFields("sai_idMembro, sai_nomeRecebedor, sai_idOperacao, sai_idCaixa, sai_valor, sai_data, sai_idCongregacao, sai_idCategoria, sai_idUsuario");
$conn->setDados("$idMembroSelecionado, '$nome','$codigoOperacao', $idCaixa, $valor, '$dataFinal', $congregacao, $idCategoria, $idUser");
$idSaida = $conn->insert();

$msg = base64_encode("Saída cadastrada com sucesso!");

header("Location: cadastrar-saida?msg=$msg&cupom=".(int)$idSaida);

?>