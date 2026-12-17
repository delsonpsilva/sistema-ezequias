<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
sleep(1);
include("../bd/ManipulaDados.php");

$pesquisa = $_GET['pesquisa'];
$cont = 1;

$listar = new ManipulaDados();

$listar->setTable("tb_categoria");
$listar->setFields("*");
$qrCategorias = $listar->getDados("WHERE '$pesquisa' <> '' AND cat_nome LIKE '%$pesquisa%' ORDER BY cat_nome ASC");

$quantidade = mysql_num_rows($qrCategorias);

if($quantidade == 0){
	echo "<div class=\"col-md-3\"></div>
	<div class=\"col-md-6\" id=\"inscError\">
		<div class=\"alert alert-danger cent\">
			<h4> Categoria não existe! </h4> 
		</div>
	</div>";
}else{
	echo "<div class=\"col-lg-12\">					
	<legend>Resultado da Pesquisa</legend>
	<table class=\"table table-condensed\">
		<thead>
			<tr>
				<th>#</th>
				<th width='50%'>Nome</th>
				<th class='cent'>Tipo</th>
				<th colspan=\"2\">
					<center>Opções</center>
				</th>
			</tr>
		</thead>
		<tbody>";
			while($dadosCategoria = mysql_fetch_assoc($qrCategorias)){
				echo "<tr>
				<td>".$cont."</td>
				<td>".$dadosCategoria['cat_nome']."</td>";
				if($dadosCategoria['cat_status'] == 1){
					echo"
					<td class='cent'>Destaque</td>";
				} elseif($dadosCategoria['cat_status'] == 2) {
					echo"
					<td class='cent'>Empresa</td>";
				} else{
					echo"<td class='cent'>Profissional</td>";
				}
				echo"
				<td class='cent'><a href=\"alterar-categoria?id=".$dadosCategoria['idCategoria']."\" class=\"btn btn-gsdk btn-primary cent\"> Alterar</a></td>
				<td class='cent'><a href=\"#\" class=\"btn btn-gsdk btn-danger cent\" onclick=\"excluir(".$dadosCategoria['idCategoria'].")\"> Excluir</a></td>
			</tr>";
			$cont++;
			}
		echo "</tbody>
	</table>
</div>
<hr style='width=100%; backgorund-color: #000; height: 3px;'>";
}
?>