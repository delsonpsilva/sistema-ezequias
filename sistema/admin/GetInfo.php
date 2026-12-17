<?php require_once __DIR__.'/../_guarda.php'; ?><?php

@include_once("../bd/ManipulaDados.php");
$conn = new ManipulaDados();

if (isset($_REQUEST['id'])) {

	$idSaidaProduto = intval($_REQUEST['id']);
	
	$conn->setTable("tb_saida_produto INNER JOIN tb_congregacao ON(sai_idCongregacao = idCongregacao)");
	$conn->setFields("*");
	$qrSaida = $conn->getDados("WHERE idSaidaProduto = $idSaidaProduto");
	$dadosSaida = mysql_fetch_assoc($qrSaida);

	$conn->setTable("tb_item_saida INNER JOIN tb_produto ON(idProduto = sai_idProduto)");
	$conn->setFields("prod_nome, sai_quantidade");
	$qrProdutos = $conn->getDados("WHERE sai_idSaidaProduto = $idSaidaProduto ORDER BY prod_nome ASC");
	?>
	
	<form class="form form-horizontal">
		<div class="form-group">
			<label class="col-md-2 col-xs-3 col-sm-3 control-label" for="nome">Congregação</label>
			<div class="col-md-6 col-xs-8 col-sm-8">
				<p class="form-control-static"><?=$dadosSaida['cong_nome']?></p>
			</div>
		</div>
		<div class="form-group">
			<label class="col-md-2 col-xs-3 col-sm-3 control-label" for="nome">Responsável</label>
			<div class="col-md-6 col-xs-9 col-sm-9">
				<p class="form-control-static"><?=$dadosSaida['sai_responsavel']?></p>
			</div>
			<label class="col-md-2 col-xs-3 col-sm-3 control-label" for="nome">Data</label>
			<div class="col-md-2 col-xs-5 col-sm-5">
				<p class="form-control-static"><?=date('d/m/Y', strtotime($dadosSaida['sai_data']))?></p>
			</div>
		</div>
	</form>

	<div class="table-responsive">
		<table class="table table-striped table-bordered">
			<thead>
				<tr>
					<th width="85%">Produto</th>
					<th width="15%" class="cent">Quantidade</th>
				</tr>
			</thead>
			<tbody>
				<?php while($dadosItens = mysql_fetch_assoc($qrProdutos)){ ?>
					<tr>
						<td><?=$dadosItens['prod_nome']?></td>
						<td class="cent"><?=$dadosItens['sai_quantidade']?></td>
					</tr>
				<?php } ?>
			</tbody>
		</table>
	</div>

	<?php				
}
?>