<?php require_once __DIR__.'/../_guarda.php'; ?><?php
sleep(2);
include("../bd/ManipulaDados.php");

$pesquisa = $_GET['data'];
$cont = 1;

$dataInicial = $pesquisa;
$dataInicial = explode("/", $dataInicial);
$dataFinal = @$dataInicial[2].'-'.@$dataInicial[1].'-'.@$dataInicial[0];

$validarData = (count($dataInicial) == 3) && checkdate((int)$dataInicial[1], (int)$dataInicial[0], (int)$dataInicial[2]);

$conn = new ManipulaDados();

$conn->setTable("tb_evento");
$conn->setFields("*");
$qrEventos = $conn->getDados("WHERE '$pesquisa' <> '' AND DATE(evt_data) = '$dataFinal'");

$quantidade = mysql_num_rows($qrEventos);

$arrayCongregacao = array('0' => 'Todas');
$conn->setTable("tb_congregacao");
$conn->setFields("idCongregacao, cong_nome");
$qrCong = $conn->getDados("ORDER BY idCongregacao ASC");
while ($result = mysql_fetch_assoc($qrCong)) {
	$arrayCongregacao += [$result['idCongregacao'] => $result['cong_nome']];
}

if($validarData == false){
	echo "<div class=\"callout callout-danger\">
		<p>Data digitada é inválida!</p>
		</div>";
}else{
	if($quantidade == 0){
		echo "<div class=\"callout callout-success\">
		<p>Nenhum evento cadastrado nesta data!</p>
		</div>";
	}else{
		echo "<div class=\"callout callout-warning\">
		<p>Foram encontrados os seguintes eventos na data selecionada</p>
		</div>
		<div class='table-responsive'>
		<table class=\"table table-condensed table-striped table-bordered\">
		<thead>
		<tr>
		<th>#</th>
		<th width='60%'>Título</th>
		<th width='10%' class='cent'>Data</th>
		<th width='10%' class='cent'>Hora</th>
		<th width='20%' class='cent'>Congregação</th>
		</tr>
		</thead>
		<tbody>";
		while($resultEvt = mysql_fetch_assoc($qrEventos)){
			echo "<tr>
			<td class='cent' style='vertical-align: middle;'>".$cont."</td>
			<td style='vertical-align: middle;'>".$resultEvt['evt_titulo']."</td>
			<td style='vertical-align: middle;' class='cent'>".date('d/m/Y', strtotime($resultEvt['evt_data']))."</td>
			<td style='vertical-align: middle;' class='cent'>".$resultEvt['evt_hora']."</td>
			<td style='vertical-align: middle;' class='cent'>".$arrayCongregacao[$resultEvt['evt_idCongregacao']]."</td>
			</tr>";
			$cont++;
		}
		echo "</tbody>
		</table>
		</div>
		<hr style='width=100%; backgorund-color: #000; height: 3px;'>";
	}
}
?>