<?php require_once __DIR__.'/../_guarda.php'; ?><?php
header( 'Cache-Control: no-cache' );

include("../bd/ManipulaDados.php");

$idCategoria = $_REQUEST['idCategoria'];
$codigosOp = array();

$conn = new ManipulaDados();

$conn->setTable("tb_categoria_codigo INNER JOIN tb_codigo_saida ON(tb_categoria_codigo.idCategoria=tb_codigo_saida.codS_categoria AND cat_nome LIKE '%$idCategoria%')");
$conn->setFields("*");
$qrCodOp = $conn->getDados("ORDER BY codS_descricao ASC");

while($row = mysql_fetch_assoc($qrCodOp)) {
	$codigosOp[] = array(
		'codS_numero' => $row['codS_numero'],
		'codS_descricao'	=> $row['codS_descricao'],
	);
}

echo(json_encode($codigosOp));
?>