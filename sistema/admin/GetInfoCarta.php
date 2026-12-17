<?php require_once __DIR__.'/../_guarda.php'; ?><?php

@include_once("../bd/ManipulaDados.php");
@include_once("../bd/utils.php");
$conn = new ManipulaDados();

$arrayCong = array();
$conn->setTable("tb_congregacao");
$conn->setFields("idCongregacao, cong_nome");
$qrCong = $conn->getDados("");
while ($row = mysql_fetch_assoc($qrCong)) {
  $arrayCong += [$row['idCongregacao'] => $row['cong_nome']];
}

$arrayUsu = array();
$conn->setTable("tb_usuario");
$conn->setFields("idUsuario, usu_nome");
$qrUsu = $conn->getDados("");
while ($row = mysql_fetch_assoc($qrUsu)) {
  $arrayUsu += [$row['idUsuario'] => $row['usu_nome']];
}

if (isset($_REQUEST['id'])) {

	$idCarta = intval($_REQUEST['id']);
	
	$conn->setTable("tb_carta INNER JOIN tb_membro ON(carta_idMembro = idMembro) INNER JOIN tb_complemento ON(idMembro = comp_idMembro)");
	$conn->setFields("mem_nome, carta_tipo, carta_destino, carta_create_time, comp_congregacao, carta_idUsuario, idCartaGerada");
	$qrInfo = $conn->getDados("WHERE idCartaGerada = $idCarta");
	$dadosConsulta = mysql_fetch_assoc($qrInfo);
	?>
	
	<form class="form form-horizontal">
		<div class="form-group">
			<label class="col-md-4 col-xs-4 col-sm-4 control-label">Nome</label>
			<div class="col-md-8 col-xs-8 col-sm-8">
				<p class="form-control-static"><?=$dadosConsulta['mem_nome']?></p>
			</div>
		</div>
    <div class="form-group">
      <label class="col-md-4 col-xs-4 col-sm-4 control-label">Congregação</label>
      <div class="col-md-6 col-xs-8 col-sm-8">
        <p class="form-control-static"><?=$arrayCong[$dadosConsulta['comp_congregacao']]?></p>
      </div>
    </div>
    <div class="form-group">
      <label class="col-md-4 col-xs-4 col-sm-4 control-label">Tipo</label>
      <div class="col-md-8 col-xs-8 col-sm-8">
        <p class="form-control-static"><?=$dadosConsulta['carta_tipo']?></p>
      </div>
    </div>
    <div class="form-group">
      <label class="col-md-4 col-xs-4 col-sm-4 control-label">Destino</label>
      <div class="col-md-8 col-xs-8 col-sm-8">
        <p class="form-control-static"><?=$dadosConsulta['carta_destino']?></p>
      </div>
    </div>
    <div class="form-group">
      <label class="col-md-4 col-xs-4 col-sm-4 control-label" for="nome">Data</label>
      <div class="col-md-8 col-xs-8 col-sm-8">
        <p class="form-control-static"><?=date("d/m/Y H:i:s", strtotime($dadosConsulta['carta_create_time']))?></p>
      </div>
    </div>
    <div class="form-group">
      <label class="col-md-4 col-xs-4 col-sm-4 control-label">Usuário</label>
      <div class="col-md-6 col-xs-8 col-sm-8">
        <p class="form-control-static"><?=$arrayUsu[$dadosConsulta['carta_idUsuario']]?></p>
      </div>
    </div>
	</form>

	<?php				
}
?>