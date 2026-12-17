<?php require_once __DIR__.'/../_guarda.php'; ?><?php
header("Content-type: text/html; charset=utf-8");
session_start();

require("../commom/tfpdf.php");
require('../bd/ManipulaDados.php');
require('../bd/utils.php');

$inicio = 0;
$fim = 4;

//date_timezone_set("America/Fortaleza");
$dataAtual = "05/12/2021";
$dataOcorrencia = date("Y-m-d");
$validade = "31/12/2022";
$idUser = $_SESSION['idUsuario'];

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
$qrTotalMembros = $conn->getDados("WHERE $consultaWhere GROUP BY idMembro ORDER BY cong_nome ASC, mem_nome ASC");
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
	$fpdf->Image('../img/commom/bg-multi-obreiro.png', 0, 0, $fpdf->GetPageWidth());
	$y = 1.4315;
	$x = $fpdf->GetX();
	$conn->setTable("tb_membro INNER JOIN tb_complemento ON(idMembro = comp_idMembro) INNER JOIN tb_congregacao ON(comp_congregacao = idCongregacao)");
	$conn->setFields("mem_cpf, mem_foto, mem_nome, cong_nome, comp_estadoCivil, idMembro, mem_nascimento, comp_pai, comp_mae, comp_naturalidade, comp_dataBatismo, mem_rg, mem_emissorRg, mem_sexo, mem_hash");
	$qrMembro = $conn->getDados("WHERE $consultaWhere  GROUP BY idMembro ORDER BY cong_nome ASC, mem_nome ASC LIMIT $inicio,$fim");

	for ($i=1; $i <= 4 ; $i++) { 
		while($resultado = mysql_fetch_assoc($qrMembro)){
			$idMembroAtual = $resultado['idMembro'];
			$conn->setTable("tb_cargo");
			$conn->setFields("*");
			$qrCargoE = $conn->getDados("WHERE cargo_idMembro = $idMembroAtual AND cargo_tipo = 1 ORDER BY idCargo DESC LIMIT 1 ");
			$dadosCargo = mysql_fetch_assoc($qrCargoE);

			if(isset($resultado['mem_cpf']) AND $resultado['mem_cpf']!=''){
				$cpfMembro = Mask("###.###.###-##", $resultado['mem_cpf']);
			}else{
				$cpfMembro = '';
			}
			if(file_exists('../'.$resultado['mem_foto']) AND $resultado['mem_foto'] != ''){
				$fpdf->Cell(1, 0.5,$fpdf->Image('../'.$resultado['mem_foto'], $x-0.05, $y, 2.675, 3.33), 0, 0, 'L');
			}

			require_once(__DIR__.'/../commom/qrcode.php'); qr_desenhar($fpdf, qr_url_validacao($resultado['mem_hash']), $x+9.28, $y-0.445  , 2.4);

			$countNome = mb_strlen($resultado['mem_nome'],"UTF-8");
			if($countNome <= 27){
				$fpdf->Ln(1.5);
			}else{
				$fpdf->Ln(1.305);
			}
			$fpdf->SetFont('Corporate','',9.5);
			$fpdf->Cell(2.75, 0.5, '', 0, 0, 'C');
			$fpdf->MultiCell(5.55, 0.45,mb_strtoupper($resultado['mem_nome'], 'UTF-8'), 0, 'C');

			$fpdf->SetFont('Corporate','',8);
			if($countNome <= 27){
				$fpdf->Ln(0.455);
			}else{
				$fpdf->Ln(0.2);
			}
			$fpdf->Cell(2.75, 0.5, '', 0, 0, 'L');
			$fpdf->Cell(2.725, 0.5,mb_strtoupper(@$dadosCargo['cargo_valor'], 'UTF-8'), 0, 0, 'L');
			$fpdf->Cell(2.675, 0.5,mb_strtoupper($resultado['comp_estadoCivil'], 'UTF-8'), 0, 0, 'R');

			$fpdf->Ln(0.655);
			$fpdf->Cell(2.75, 0.5, '', 0, 0, 'C');
			$fpdf->Cell(2.725, 0.45,mb_strtoupper(ltrim($resultado['cong_nome']), 'UTF-8'), 0, 0, 'L');
			if(ValidaDate($resultado['comp_dataBatismo'])){
				$fpdf->Cell(2.675, 0.45,FormatDate($resultado['comp_dataBatismo']), 0, 0, 'R');
			}else{
				$fpdf->Cell(2.675, 0.45,"-", 0, 0, 'R');
			}

			$fpdf->Ln(-2);

			$fpdf->SetFont('Corporate','',7.5);
			$fpdf->Cell(11.915, 0.5, '', 0, 0, 'C');
			$fpdf->Cell(5.65, 0.5,mb_strtoupper($resultado['comp_pai'], 'UTF-8'), 0, 0, 'L');

			$fpdf->Ln(0.55);
			$fpdf->Cell(11.915, 0.7, '', 0, 0, 'C');
			$fpdf->Cell(5.65, 0.5,mb_strtoupper($resultado['comp_mae'], 'UTF-8'), 0, 0, 'L');

			$fpdf->SetFont('Corporate','',7);
			$fpdf->Ln(0.55);
			$fpdf->Cell(11.915, 0.7, '', 0, 0, 'C');
			$fpdf->Cell(2.725, 0.5,mb_strtoupper($resultado['comp_naturalidade'], 'UTF-8'), 0, 0, 'L');
			if(ValidaDate($resultado['comp_dataBatismo'])){
				$fpdf->Cell(2.7, 0.5,FormatDate($resultado['mem_nascimento']), 0, 0, 'R');
			}else{
				$fpdf->Cell(2.7, 0.5," - ", 0, 0, 'R');
			}

			$fpdf->Ln(0.55);
			$fpdf->Cell(11.915, 0.7, '', 0, 0, 'C');
			$fpdf->Cell(2.725, 0.5,$cpfMembro, 0, 0, 'L');
			$fpdf->Cell(2.7, 0.5,str_pad($resultado['idMembro'], 4, 0, STR_PAD_LEFT), 0, 0, 'R');


			$fpdf->Ln(4.835);

			$y = $y + 7.5255;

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