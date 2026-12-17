<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include("../bd/ManipulaDados.php");
include("../bd/extenso.php");
require("../commom/tfpdf.php");

$idUser = $_SESSION['idUsuario'];
$idSaida = @$_REQUEST["id"];
$justificativa = addslashes($_REQUEST['justificativa']);

$conn = new ManipulaDados();

$conn->setTable("tb_saida");
$conn->setFields("*");
$qrExc = $conn->getDados("WHERE idSaida = $idSaida");
$dadosExc = mysql_fetch_assoc($qrExc);

$nome = $dadosExc['sai_nomeRecebedor'];
$codigoOp = $dadosExc['sai_idOperacao'];
$valor = $dadosExc['sai_valor'];
$data = $dadosExc['sai_data'];
$congregacao = $dadosExc['sai_idCongregacao'];

$conn->setTable("tb_alteracao");
$conn->setFields("alt_tipo, alt_idUsuario, alt_controle, alt_justificativa, alt_nome, alt_valor, alt_operacao, alt_data, alt_idCongregacao");
$conn->setDados("2, $idUser, $idSaida, '$justificativa', '$nome', '$valor', '$codigoOp', '$data', '$congregacao'");
$conn->insert();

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
$congregacao = addslashes(@$_REQUEST["congregacao"]);
$data = addslashes(@$_REQUEST["data"]);

$valorExtenso = extenso($valor);

$dataCorta = addslashes(@$_REQUEST["data"]);
$dataCorta = explode("/", $dataCorta);
$dataFinal = $dataCorta[2].'-'.$dataCorta[1].'-'.$dataCorta[0];
require_once __DIR__.'/../_alteracao.php'; alt_interceptar('s', (int)$idSaida, array('data' => $dataFinal, 'valor' => $valor, 'nome' => stripslashes($nome), 'op' => stripslashes($codigoOperacao), 'cong' => stripslashes($congregacao), 'membro' => stripslashes((string)$idMembroSelecionado)), basename(__DIR__)); // ALT-1910
require_once __DIR__.'/../_trava_mes.php'; $idSaida = (int)$idSaida; trava_exigir_alteracao('saida', $idSaida, $dataFinal, $valor);

$conn->setTable("tb_saida");
$conn->setFields("sai_idMembro = $idMembroSelecionado, sai_nomeRecebedor = '$nome', sai_idOperacao = '$codigoOperacao', sai_valor = $valor, sai_data = '$dataFinal', sai_idCongregacao = $congregacao, sai_idCategoria = $idCategoria, sai_idUsuario = $idUser");
$conn->setFieldId("idSaida");
$conn->setValueId($idSaida);
$conn->update();

header("Location: GerarCupom?idOperacao=$idSaida&tipo=2");

?>