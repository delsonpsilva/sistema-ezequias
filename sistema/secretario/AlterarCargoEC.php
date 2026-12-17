<?php require_once __DIR__.'/../_guarda.php'; ?><?php
sleep(1);
@include_once("../verificaSessao.php");
@include_once("../absolut.php");
session_start();
verifica();
testeNivel(3);
include_once("../bd/ManipulaDados.php");

$idMembro = $_REQUEST["idMembroSelecionado"];

$idCargoEC = $_REQUEST["idCargoEC"];

$cargoEclesiastico = $_REQUEST["cargoEclesiastico"];
$inicioCargoEclesiastico = $_REQUEST["inicioCargoEclesiastico"];
$fimCargoEclesiastico = $_REQUEST["fimCargoEclesiastico"];

$conn = new ManipulaDados();

foreach ($cargoEclesiastico as $key => $value) {
	if(!empty($cargoEclesiastico[$key])){
		$conn->setTable("tb_cargo");
		$conn->setFields("cargo_valor = '{$cargoEclesiastico[$key]}', cargo_entrada = '{$inicioCargoEclesiastico[$key]}', cargo_saida = '{$fimCargoEclesiastico[$key]}'");
		$conn->setFieldId("idCargo");
		$conn->setValueId($idCargoEC[$key]);
		$conn->update();
	}
}

$conn->setTable("tb_cargo");
$conn->setFields("*");
$qrCargoEC = $conn->getDados("WHERE cargo_idMembro = '$idMembro' AND cargo_tipo = 1");

while($dadosCargoEC = mysql_fetch_assoc($qrCargoEC)){
	$selectedCE = $dadosCargoEC['cargo_valor'];
	echo "<input type=\"hidden\" name=\"idCargoEC[]\" value=\"".$dadosCargoEC['idCargo']."\">
	<div class=\"form-group\" id=\"form_group_cargo_ec\">
	<label class=\"col-md-4 control-label\" for=\"cargoEclesiastico\">Cargo Eclesiástico</label>
	<div class=\"col-md-5\">
	<select name=\"cargoEclesiastico[]\" id=\"cargoEclesiastico\" class=\"form-control input-md\">
	<option "; $selectedCE == 'Membro'? $fieldSel = 'selected="selected"' : $fieldSel = ''; echo $fieldSel." value=\"Membro\">Membro</option>
	<option "; $selectedCE == 'Congregado'? $fieldSel = 'selected="selected"' : $fieldSel = ''; echo $fieldSel." value=\"Congregado\">Congregado</option>
	<option "; $selectedCE == 'Auxiliar'? $fieldSel = 'selected="selected"' : $fieldSel = ''; echo $fieldSel." value=\"Auxiliar\">Auxiliar</option>
	<option "; $selectedCE == 'Diácono'? $fieldSel = 'selected="selected"' : $fieldSel = ''; echo $fieldSel." value=\"Diácono\">Diácono</option>
	<option "; $selectedCE == 'Presbítero'? $fieldSel = 'selected="selected"' : $fieldSel = ''; echo $fieldSel." value=\"Presbítero\">Presbítero</option>
	<option ".$selectedCE == 'Missionário'? 'selected="selected"' : ''." value=\"Missionário\">Missionário</option>
	<option "; $selectedCE == 'Evangelista'? $fieldSel = 'selected="selected"' : $fieldSel = ''; echo $fieldSel." value=\"Evangelista\">Evangelista</option>
	<option "; $selectedCE == 'Pastor'? $fieldSel = 'selected="selected"' : $fieldSel = ''; echo $fieldSel." value=\"Pastor\">Pastor</option>
	</select>
	</div>
	</div>
	<div class=\"form-group\">
	<label class=\"col-md-2 control-label\" for=\"inicioCargoEclesiastico\">Início</label>
	<div class=\"col-md-3\">
	<input name=\"inicioCargoEclesiastico[]\" id=\"inicioCargoEclesiastico\" type=\"text\" placeholder=\"dd/mm/aaaa\" class=\"form-control input-md date\" value=\"".$dadosCargoEC['cargo_entrada']."\">
	</div>

	<label class=\"col-md-1 control-label\" for=\"fimCargoEclesiastico\">Fim</label>
	<div class=\"col-md-3\">
	<input name=\"fimCargoEclesiastico[]\" id=\"fimCargoEclesiastico\" type=\"text\" placeholder=\"dd/mm/aaaa\" class=\"form-control input-md date\" value=\"".$dadosCargoEC['cargo_saida']."\">
	</div>
	<div class=\"col-md-3\">
	<button type=\"submit\" class=\"btn btn-danger btn-small excluirCargoEC\" data-id_cargo_ec=\"".$dadosCargoEC['idCargo']."\" data-id_membro=\"".$idMembro."\">
	<span class=\"btn inline glyphicon glyphicon-trash\"></span>
	</button>
	</div>
	</div>";
}

echo "<div class=\"form-group\">
	<div class=\"col-md-12\">
	<button type=\"submit\" id=\"btn-salvar\" name=\"btn-salvar\" class=\"btn btn-primary pull-right\"> Enviar </button>
	</div>
	</div>
	<hr>";
?>