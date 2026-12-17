<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
@include_once("../absolut.php");
session_start();
verifica();
testeNivel(3);
include_once("../bd/ManipulaDados.php");

$idMembro = $_REQUEST["idMembroSelecionado"];

$idCargoFC = $_REQUEST["idCargoFC"];

$cargoFuncional = $_REQUEST["cargoFuncional"];
$inicioCargoFuncional = $_REQUEST["inicioCargoFuncional"];
$fimCargoFuncional = $_REQUEST["fimCargoFuncional"];

$conn = new ManipulaDados();

foreach ($cargoFuncional as $key => $value) {
	if(!empty($cargoFuncional[$key])){
		$conn->setTable("tb_cargo");
		$conn->setFields("cargo_valor = '{$cargoFuncional[$key]}', cargo_entrada = '{$inicioCargoFuncional[$key]}', cargo_saida = '{$fimCargoFuncional[$key]}'");
		$conn->setFieldId("idCargo");
		$conn->setValueId($idCargoFC[$key]);
		$conn->update();
	}
}

$conn->setTable("tb_cargo");
$conn->setFields("*");
$qrCargoFC = $conn->getDados("WHERE cargo_idMembro = '$idMembro' AND cargo_tipo = 2");

while($dadosCargoFC = mysql_fetch_assoc($qrCargoFC)){
	$selectedCF = $dadosCargoFC['cargo_valor'];
	echo "<input type=\"hidden\" name=\"idCargoFC[]\" value=\"".$dadosCargoFC['idCargo']."\">
	<div class=\"form-group\">
	<label class=\"col-md-4 control-label\" for=\"cargoFuncional\">Cargo Funcional</label>
	<div class=\"col-md-5\">
	<select name=\"cargoFuncional[]\" id=\"cargoFuncional\" class=\"form-control input-md\">
	<option "; $selectedCF == 'ND' ? $fieldSel = 'selected=\"selected\"' : $fieldSel=''; echo $fieldSel." value=\"ND\">ND</option>
	<option "; $selectedCF == 'Tesoureiro' ? $fieldSel = 'selected=\"selected\"' : $fieldSel=''; echo $fieldSel." value=\"Tesoureiro\">Tesoureiro</option>
	<option "; $selectedCF == 'Secretário' ? $fieldSel = 'selected=\"selected\"' : $fieldSel=''; echo $fieldSel." value=\"Secretário\">Secretário</option>
	<option "; $selectedCF == 'Secretário de Missões' ? $fieldSel = 'selected=\"selected\"' : $fieldSel=''; echo $fieldSel." value=\"Secretário de Missões\">Secretário de Missões</option>
	<option "; $selectedCF == 'Conselheiro Fiscal' ? $fieldSel = 'selected=\"selected\"' : $fieldSel=''; echo $fieldSel." value=\"Conselheiro Fiscal\">Conselheiro Fiscal</option>
	<option "; $selectedCF == 'Líder de Mocidade' ? $fieldSel = 'selected=\"selected\"' : $fieldSel=''; echo $fieldSel." value=\"Líder de Mocidade\">Líder de Mocidade</option>
	<option "; $selectedCF == 'Departamento de Mocidade' ? $fieldSel = 'selected=\"selected\"' : $fieldSel=''; echo $fieldSel." value=\"Departamento de Mocidade\">Departamento de Mocidade</option>
	<option "; $selectedCF == 'Líder das Senhoras' ? $fieldSel = 'selected=\"selected\"' : $fieldSel=''; echo $fieldSel." value=\"Líder das Senhoras\">Líder das Senhoras</option>
	<option "; $selectedCF == 'Departamento das Senhoras' ? $fieldSel = 'selected=\"selected\"' : $fieldSel=''; echo $fieldSel." value=\"Departamento das Senhoras\">Departamento das Senhoras</option>
	<option "; $selectedCF == 'Superintendente da EBD' ? $fieldSel = 'selected=\"selected\"' : $fieldSel=''; echo $fieldSel." value=\"Superintendente da EBD\">Superintendente da EBD</option>
	<option "; $selectedCF == 'Departamento da EBD' ? $fieldSel = 'selected=\"selected\"' : $fieldSel=''; echo $fieldSel." value=\"Departamento da EBD\">Departamento da EBD</option>
	<option "; $selectedCF == 'Músico' ? $fieldSel = 'selected=\"selected\"' : $fieldSel=''; echo $fieldSel." value=\"Músico\">Músico</option>
	<option "; $selectedCF == 'Porteiro' ? $fieldSel = 'selected=\"selected\"' : $fieldSel=''; echo $fieldSel." value=\"Porteiro\">Porteiro</option>
	<option "; $selectedCF == 'Zelador' ? $fieldSel = 'selected=\"selected\"' : $fieldSel=''; echo $fieldSel." value=\"Zelador\">Zelador</option>
	</select>
	</div>
	</div>
	<div class=\"form-group\">
	<label class=\"col-md-2 control-label\" for=\"inicioCargoFuncional\">Início</label>
	<div class=\"col-md-3\">
	<input name=\"inicioCargoFuncional[]\" id=\"inicioCargoFuncional\" type=\"text\" placeholder=\"dd/mm/aaaa\" class=\"form-control input-md date\" value=\"".$dadosCargoFC['cargo_entrada']."\">
	</div>

	<label class=\"col-md-1 control-label\" for=\"fimCargoFuncional\">Fim</label>
	<div class=\"col-md-3\">
	<input name=\"fimCargoFuncional[]\" id=\"fimCargoFuncional\" type=\"text\" placeholder=\"dd/mm/aaaa\" class=\"form-control input-md date\" value=\"".$dadosCargoFC['cargo_saida']."\">
	</div>
	<div class=\"col-md-3\">
	<button type=\"submit\" class=\"btn btn-danger btn-small excluirCargoFC\" data-id_cargo_fc=\"".$dadosCargoFC['idCargo']."\" data-id_membro=\"".$idMembro."\">
	<span class=\"btn inline glyphicon glyphicon-trash\"></span>
	</button>
	</div>
	</div>
	<hr>";
}

echo "<div class=\"form-group\">
	<div class=\"col-md-12\">
	<button type=\"submit\" id=\"btn-salvar\" name=\"btn-salvar\" class=\"btn btn-primary pull-right\"> Enviar </button>
	</div>
	</div>
	<hr>";
?>