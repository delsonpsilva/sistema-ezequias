<?php require_once __DIR__.'/../_guarda.php'; ?><?php
header("Content-type: text/html; charset=utf-8");
session_start();

require("../commom/tfpdf.php");
require('../bd/ManipulaDados.php');
require('../bd/utils.php');

$inicio = 0;
$fim = 4;

date_default_timezone_set("America/Fortaleza");
$dataAtual = date("Y-m-d H:i:s");
$emissao = date("d/m/Y");
$validade = date('d/m/Y', strtotime('+3 year', strtotime($dataAtual)));
$membros = $_POST['idMembro'];

$idMembros = '';
foreach ($membros as $key) {
	$idMembros = $idMembros.','.$key;	
}
$idMembros = substr($idMembros, 1);
$idMembros = implode(',', array_filter(array_map('intval', explode(',', $idMembros))));
if ($idMembros === '') { echo '<p style="font-family:sans-serif;padding:20px">Nenhum membro selecionado. Volte, adicione os membros na lista e clique em Gerar.</p>'; exit; }

//var_dump($idMembros);

//avulsas
$consultaWhere = "mem_status = 1 AND idMembro IN(".$idMembros.")";

//echo $consultaWhere;

$conn = new ManipulaDados();

$conn->setTable("tb_membro INNER JOIN tb_complemento ON(idMembro = comp_idMembro) INNER JOIN tb_congregacao ON(comp_congregacao = idCongregacao)");
$conn->setFields("mem_cpf, mem_foto, mem_nome, cong_nome, comp_estadoCivil, idMembro, mem_nascimento, comp_pai, comp_mae, comp_naturalidade, comp_dataBatismo, mem_rg, mem_emissorRg, mem_sexo, mem_hash");
$qrTotalMembros = $conn->getDados("WHERE $consultaWhere GROUP BY idMembro ORDER BY mem_nome DESC");
$totalMembros = mysql_num_rows($qrTotalMembros);

class PDF extends tFPDF {
	function Footer(){
		$this->SetY(-6);
	}
}
$fpdf = new PDF('P', 'cm', 'A4');
$fpdf->SetAutoPageBreak(false);

$fpdf->AddFont('Cambria','','Cambria.ttf',true);
$fpdf->AddFont('Cambria','N','cambria_b.ttf',true);
$fpdf->AddFont('Calibri','','calibri.ttf',true);
$fpdf->AddFont('Calibri','N','calibrib.ttf',true);
$fpdf->AddFont('Calibri','N','calibrib.ttf',true);
$fpdf->AddFont('Corporate','','corporateb.ttf',true);

$fpdf->SetTitle('Geração de Carteirinha - Lote', true);

$contPaginas = 1;
$totalPaginas = ceil($totalMembros/4);

while($contPaginas <= $totalPaginas){
	$fpdf->AddPage();
	$fpdf->Image('../img/commom/bg-multi.png', 0, 0, $fpdf->GetPageWidth());
	$y = 2.4995;
	$x = $fpdf->GetX();
	$conn->setTable("tb_membro INNER JOIN tb_complemento ON(idMembro = comp_idMembro) INNER JOIN tb_congregacao ON(comp_congregacao = idCongregacao)");
	$conn->setFields("mem_cpf, mem_foto, mem_nome, cong_nome, comp_estadoCivil, idMembro, mem_nascimento, comp_pai, comp_mae, comp_naturalidade, comp_dataBatismo, mem_rg, mem_emissorRg, mem_sexo, mem_hash");
	$qrMembro = $conn->getDados("WHERE $consultaWhere  GROUP BY idMembro ORDER BY mem_nome DESC LIMIT $inicio,$fim");

	for ($i=1; $i <= 4 ; $i++) { 
		while($resultado = mysql_fetch_assoc($qrMembro)){
			$idMembroAtual = $resultado['idMembro'];
			$conn->setTable("tb_cargo");
			$conn->setFields("*");
			$qrCargoE = $conn->getDados("WHERE cargo_idMembro = $idMembroAtual AND cargo_tipo = 1 ORDER BY idCargo DESC LIMIT 1 ");
			$dadosCargo = mysql_fetch_assoc($qrCargoE);

			if(file_exists('../'.$resultado['mem_foto']) AND $resultado['mem_foto'] != ''){
				$fpdf->Cell(1, 0.5,$fpdf->Image('../'.$resultado['mem_foto'], $x-0.515, $y,2.225, 2.65), 0, 0, 'L');
			}

			$countNome = mb_strlen($resultado['mem_nome'], "UTF-8");
			$fpdf->Ln(1.85);

			$fpdf->SetFont('Corporate','',8);
			if($countNome < 29){
				$fpdf->SetFont('Corporate','',9.5);
			}else{
				$fpdf->SetFont('Corporate','',9);
			}
			$fpdf->Cell(1.8, 0.5, '', 0, 0, 'C');
			$fpdf->MultiCell(6.75, 0.425,substr(mb_strtoupper($resultado['mem_nome'], 'UTF-8'),0,38), 0, 'C');

			$fpdf->SetFont('Corporate','',9.5);
			$fpdf->Ln(0.4);
			$fpdf->Cell(1.8, 0.5, '', 0, 0, 'C');
			if(ValidaDate($resultado['mem_nascimento'])){
				$fpdf->Cell(3.15, 0.5,FormatDate($resultado['mem_nascimento']), 0, 0, 'C');
			}else{
				$fpdf->Cell(3.15, 0.45,"-", 0, 0, 'C');
			}
			$fpdf->Cell(0.5, 0.5, '', 0, 0, 'C');
			if(ValidaDate($resultado['comp_dataBatismo'])){
				$fpdf->Cell(3.15, 0.5,FormatDate($resultado['comp_dataBatismo']), 0, 0, 'C');
			}else{
				$fpdf->Cell(3.15, 0.5," - ", 0, 0, 'C');
			}

			$fpdf->Ln(0.9);
			$fpdf->Cell(1.8, 0.5, '', 0, 0, 'L');
			$fpdf->Cell(3.15, 0.5,mb_strtoupper($dadosCargo['cargo_valor'], 'UTF-8'), 0, 0, 'C');


			$fpdf->Ln(3.955);

			$y = $y + 7.5325;

			$titulo = "Emissão de Cartão de Membro";
			$descricao = "N/D";
			$idMembroAtual = $resultado['idMembro'];
		}
	}
	$inicio = $inicio + 4;
	$fim = $fim + 4;
	$contPaginas++;

}

$fpdf->Output();
?>