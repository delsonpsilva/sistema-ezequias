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

if (isset($_REQUEST['id'])) {

	$idLogin = intval($_REQUEST['id']);
	
	$conn->setTable("tb_info_login INNER JOIN tb_usuario ON(info_idUsuario = idUsuario)");
	$conn->setFields("usu_nome, info_ip, info_browser, info_so, info_create_time, idLogin, usu_congregacao, idLogin");
	$qrInfo = $conn->getDados("WHERE idLogin = $idLogin");
	$dadosConsulta = mysql_fetch_assoc($qrInfo);

  /*$infoIP = geoip_record_by_name($dadosConsulta['info_ip']);
  $cidade = $infoIP['city']." / ".$infoIP['region'];*/

	?>
	
	<form class="form form-horizontal">
		<div class="form-group">
			<label class="col-md-4 col-xs-4 col-sm-4 control-label">Nome</label>
			<div class="col-md-8 col-xs-8 col-sm-8">
				<p class="form-control-static"><?=$dadosConsulta['usu_nome']?></p>
			</div>
		</div>
    <div class="form-group">
      <label class="col-md-4 col-xs-4 col-sm-4 control-label">Congregação</label>
      <div class="col-md-6 col-xs-8 col-sm-8">
        <p class="form-control-static"><?=$arrayCong[$dadosConsulta['usu_congregacao']]?></p>
      </div>
    </div>
    <div class="form-group">
      <label class="col-md-4 col-xs-4 col-sm-4 control-label">IP</label>
      <div class="col-md-8 col-xs-8 col-sm-8">
        <p class="form-control-static"><?=$dadosConsulta['info_ip']?></p>
      </div>
    </div>
    <div class="form-group">
      <label class="col-md-4 col-xs-4 col-sm-4 control-label">Browser</label>
      <div class="col-md-8 col-xs-8 col-sm-8">
        <p class="form-control-static"><?=$dadosConsulta['info_browser']?></p>
      </div>
    </div>
    <div class="form-group">
      <label class="col-md-4 col-xs-4 col-sm-4 control-label" for="nome">Sistema Operacional</label>
      <div class="col-md-8 col-xs-8 col-sm-8">
        <p class="form-control-static"><?=$dadosConsulta['info_so']?></p>
      </div>
    </div>
	</form>

	<?php				
}
?>