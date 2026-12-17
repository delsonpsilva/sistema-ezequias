<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);

$idUser = $_SESSION['idUsuario'];
$idOperacao = @$_REQUEST["idOperacao"];
$tipo = @$_REQUEST["tipo"];

include("../bd/ManipulaDados.php");

$conn = new ManipulaDados();

if(isset($idOperacao) AND is_numeric(@$idOperacao) AND isset($tipo) AND is_numeric(@$tipo)){

	$justificativa = $_REQUEST['justificativa'];

	if($tipo==1){
		$conn->setTable("tb_entrada");
		$conn->setFields("*");
		$qrExc = $conn->getDados("WHERE idEntrada = $idOperacao");
		$dadosExc = mysql_fetch_assoc($qrExc);

		$nome = $dadosExc['ent_nomeContribuinte'];
		$codigoOp = $dadosExc['ent_idOperacao'];
		$valor = $dadosExc['ent_valor'];
		$data = $dadosExc['ent_data'];
		$congregacao = $dadosExc['ent_idCongregacao'];

		$conn->setTable("tb_exclusao");
		$conn->setFields("exc_tipo, exc_idUsuario, exc_controle, exc_justificativa, exc_nome, exc_valor, exc_operacao, exc_data, exc_idCongregacao");
		$conn->setDados("$tipo, $idUser, $idOperacao, '$justificativa', '$nome', '$valor', '$codigoOp', '$data', '$congregacao'");
		$conn->insert();

		$conn->setTable("tb_entrada");
		$conn->setFieldId("idEntrada");
		$conn->setValueId("$idOperacao");
		$conn->delete();
	}elseif($tipo==2){
		$conn->setTable("tb_saida");
		$conn->setFields("*");
		$qrExc = $conn->getDados("WHERE idSaida = $idOperacao");
		$dadosExc = mysql_fetch_assoc($qrExc);

		$nome = $dadosExc['sai_nomeRecebedor'];
		$codigoOp = $dadosExc['sai_idOperacao'];
		$valor = $dadosExc['sai_valor'];
		$data = $dadosExc['sai_data'];
		$congregacao = $dadosExc['sai_idCongregacao'];

		$conn->setTable("tb_exclusao");
		$conn->setFields("exc_tipo, exc_idUsuario, exc_controle, exc_justificativa, exc_nome, exc_valor, exc_operacao, exc_data, exc_idCongregacao");
		$conn->setDados("$tipo, $idUser, $idOperacao, '$justificativa', '$nome', '$valor', '$codigoOp', '$data', '$congregacao'");
		$conn->insert();

		$conn->setTable("tb_saida");
		$conn->setFieldId("idSaida");
		$conn->setValueId("$idOperacao");
		$conn->delete();
	}else{
		$msg = base64_encode("Tipo de operação inválido");
		header("Location: listar-saidas?msg=$msg&type=2");
	}

	$msg = base64_encode("Operação excluída com sucesso");

	if($tipo==1){
		header("Location: listar-entradas?msg=$msg&type=1");
	}else{
		header("Location: listar-saidas?msg=$msg&type=1");
	}
}else{
	$msg = base64_encode("Dados inválidos. Refaça a operação");
	header("Location: listar-entradas?msg=$msg&type=2");
}

?>