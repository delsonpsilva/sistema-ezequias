<?php require_once __DIR__.'/../_guarda.php'; ?><?php

@include_once("../bd/ManipulaDados.php");
$conn = new ManipulaDados();

$arrayCong = array();
$conn->setTable("tb_congregacao");
$conn->setFields("idCongregacao, cong_nome");
$qrCong = $conn->getDados("ORDER BY cong_nome ASC");
while ($row = mysql_fetch_assoc($qrCong)) {
	$arrayCong += [$row['idCongregacao'] => $row['cong_nome']];
}

$arrayUser = array();
$conn->setTable("tb_usuario");
$conn->setFields("idUsuario, usu_nome");
$qrUsu = $conn->getDados("ORDER BY idUsuario ASC");
while ($row = mysql_fetch_assoc($qrUsu)) {
  $arrayUser += [$row['idUsuario'] => $row['usu_nome']];
}

if (isset($_REQUEST['id'])) {

	$idRecibo = intval($_REQUEST['id']);
	
	$conn->setTable("tb_recibo");
	$conn->setFields("*");
	$qrRecibo = $conn->getDados("WHERE idRecibo = $idRecibo");
	$dadosRecibo = mysql_fetch_assoc($qrRecibo);
	?>
	
	<form class="form form-horizontal">
		<div class="form-group">
			<label class="col-md-2 col-xs-3 col-sm-3 control-label">Recebedor</label>
			<div class="col-md-6 col-xs-8 col-sm-8">
				<p class="form-control-static"><?=$dadosRecibo['rec_nome']?></p>
			</div>
		</div>
		<div class="form-group">
			<label class="col-md-2 col-xs-3 col-sm-3 control-label">Descrição</label>
			<div class="col-md-10 col-xs-9 col-sm-9">
				<p class="form-control-static"><?=$dadosRecibo['rec_referencia']?></p>
			</div>
		</div>
		<div class="form-group">
			<label class="col-md-2 col-xs-3 col-sm-3 control-label">CPF</label>
			<div class="col-md-10 col-xs-9 col-sm-9">
				<p class="form-control-static"><?=$dadosRecibo['rec_cpf_cnpj']?></p>
			</div>
		</div>
		<div class="form-group">
			<label class="col-md-2 col-xs-3 col-sm-3 control-label">Congregação</label>
			<div class="col-md-5 col-xs-8 col-sm-8">
				<p class="form-control-static"><?=$arrayCong[$dadosRecibo['rec_idCongregacao']]?></p>
			</div>
			<label class="col-md-2 col-xs-3 col-sm-3 control-label">Data</label>
			<div class="col-md-3 col-xs-5 col-sm-5">
				<p class="form-control-static"><?=date('d/m/Y H:i:s', strtotime($dadosRecibo['rec_create_time']))?></p>
			</div>
		</div>

		<div class="form-group">
			<label class="col-md-2 col-xs-3 col-sm-3 control-label">Valor</label>
			<div class="col-md-3 col-xs-9 col-sm-9">
				<p class="form-control-static">R$ <?=number_format($dadosRecibo['rec_valor'], 2, ',', '.')?></p>
			</div>
      <label class="col-md-2 col-xs-3 col-sm-3 control-label">Usuário</label>
      <div class="col-md-5 col-xs-5 col-sm-5">
        <p class="form-control-static"><?=$arrayUser[$dadosRecibo['rec_idUsuario']]?></p>
      </div>		
    </div>    
  </form>

  <?php				
}
?>