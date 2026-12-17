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

	$idConsulta = intval($_REQUEST['id']);
	
	$conn->setTable("tb_info_consulta INNER JOIN tb_membro ON(info_cpf = mem_cpf) INNER JOIN tb_complemento ON(idMembro = comp_idMembro)");
	$conn->setFields("mem_nome, info_cpf, info_browser, info_so, info_create_time, info_ip, comp_congregacao, idConsulta");
	$qrInfo = $conn->getDados("WHERE idConsulta = $idConsulta");
	$dadosConsulta = mysql_fetch_assoc($qrInfo);

  /*$infoIP = geoip_record_by_name($dadosConsulta['info_ip']);
  $cidade = $infoIP['city']." / ".$infoIP['region'];*/

	?>
	
	<form class="form form-horizontal">
		<div class="form-group">
			<label class="col-md-2 col-xs-3 col-sm-3 control-label">Nome</label>
			<div class="col-md-10 col-xs-9 col-sm-9">
				<p class="form-control-static"><?=$dadosConsulta['mem_nome']?></p>
			</div>
		</div>
    <div class="form-group">
      <label class="col-md-2 col-xs-3 col-sm-3 control-label">Congregação</label>
      <div class="col-md-6 col-xs-8 col-sm-8">
        <p class="form-control-static"><?=$arrayCong[$dadosConsulta['comp_congregacao']]?></p>
      </div>
    </div>
		<div class="form-group">
			<label class="col-md-2 col-xs-3 col-sm-3 control-label">CPF</label>
			<div class="col-md-4 col-xs-4 col-sm-4">
				<p class="form-control-static"><?=Mask("###.###.###-##", $dadosConsulta['info_cpf'])?></p>
			</div>
			<label class="col-md-2 col-xs-3 col-sm-3 control-label" for="nome">Data</label>
			<div class="col-md-4 col-xs-4 col-sm-4">
				<p class="form-control-static"><?=date('d/m/Y H:i:s', strtotime($dadosConsulta['info_create_time']))?></p>
			</div>
		</div>
    <div class="form-group">
      <label class="col-md-2 col-xs-3 col-sm-3 control-label">IP</label>
      <div class="col-md-6 col-xs-9 col-sm-9">
        <p class="form-control-static"><?=$dadosConsulta['info_ip']?></p>
      </div>
      <!-- <label class="col-md-2 col-xs-3 col-sm-3 control-label" for="nome">Cidade</label>
      <div class="col-md-2 col-xs-5 col-sm-5">
        <p class="form-control-static"><?=$cidade?></p>
      </div> -->
    </div>
    <div class="form-group">
      <label class="col-md-4 col-xs-4 col-sm-4 control-label">Browser</label>
      <div class="col-md-7 col-xs-7 col-sm-7">
        <p class="form-control-static"><?=$dadosConsulta['info_browser']?></p>
      </div>
    </div>
    <div class="form-group">
      <label class="col-md-4 col-xs-4 col-sm-4 control-label" for="nome">Sistema Operacional</label>
      <div class="col-md-7 col-xs-7 col-sm-7">
        <p class="form-control-static"><?=$dadosConsulta['info_so']?></p>
      </div>
    </div>
	</form>

	<?php				
}
?>