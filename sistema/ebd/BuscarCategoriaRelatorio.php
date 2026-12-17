<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
include("../bd/ManipulaDados.php");

$idCategoria = $_REQUEST['idCategoria'];
$codigosOp = array();

$conn = new ManipulaDados();

$conn->setTable("tb_categoria_codigo INNER JOIN tb_codigo_saida ON(idCategoria = codS_categoria)");
$conn->setFields("*");
$qrCodOp = $conn->getDados("WHERE codS_categoria = $idCategoria ORDER BY codS_descricao ASC");

while($row = mysql_fetch_assoc($qrCodOp)) {
	$codigosOp[] = array(
		'codS_numero' => $row['codS_numero'],
		'codS_descricao'	=> $row['codS_descricao'],
	);
}

echo(json_encode($codigosOp));
?>