<?php require_once __DIR__.'/../_guarda.php'; ?><?php
header("Content-type: text/html; charset=utf-8");

require("../commom/tfpdf.php");
require('../bd/ManipulaDados.php');

$idMembro = $_REQUEST['idMembroSelecionado'];
$cargoEclesiastico = $_REQUEST['cargoEclesiastico'];

$conn = new ManipulaDados();

$conn->setTable("tb_membro INNER JOIN tb_complemento ON(idMembro = comp_idMembro)");
$conn->setFields("*");
$qrMembro = $conn->getDados("WHERE idMembro = $idMembro");

$resultado = mysql_fetch_assoc($qrMembro);
$idCong = $resultado['comp_congregacao'];

$conn->setTable("tb_congregacao");
$conn->setFields("cong_nome");
$qrCong = $conn->getDados("WHERE idCongregacao = $idCong");
$dadosCong = mysql_fetch_assoc($qrCong);
$nomeCong = $dadosCong['cong_nome'];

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

$fpdf->SetTitle('Geração de Carteirinha', true);

$contPaginas = 1;
//$totalPaginas = ceil($totalMembros/4);

$fpdf->AddPage();
$fpdf->Image('img/bg-obreiro.png', 0, 0, $fpdf->w);
$y = 2.65;
$x = $fpdf->GetX();



$fpdf->Cell(1, 0.5,$fpdf->Image('../'.$resultado['mem_foto'], $x-0.3075, $y, 2.25, 3.05), 0, 0, 'L');
$fpdf->Ln(1.65);
$fpdf->SetFont('Calibri','',9);
$fpdf->Cell(2.25, 0.5, '', 0, 0, 'C');
$fpdf->Cell(5.75, 0.5,mb_strtoupper($resultado['mem_nome'], 'UTF-8'), 0, 0, 'C');

$fpdf->Ln(0.6);
$fpdf->Cell(2.25, 0.5, '', 0, 0, 'C');
$fpdf->Cell(5.75, 0.5,mb_strtoupper($nomeCong, 'UTF-8'), 0, 0, 'C');

$fpdf->Ln(0.65);
$fpdf->Cell(2.25, 0.5, '', 0, 0, 'C');
$fpdf->Cell(5.75, 0.5,mb_strtoupper($cargoEclesiastico, 'UTF-8'), 0, 0, 'C');

$fpdf->Ln(0.7);
$fpdf->Cell(2.25, 0.5, '', 0, 0, 'C');
$fpdf->Cell(2.875, 0.5, $resultado['idMembro'], 0, 0, 'C');
$fpdf->Cell(2.875, 0.5,date('d/m/Y', strtotime($resultado['mem_nascimento'])), 0, 0, 'C');

$fpdf->Ln(0.65);
$fpdf->Cell(2.25, 0.6, '', 0, 0, 'C');
$fpdf->Cell(2.875, 0.5,'30/06/2019', 0, 0, 'C');
$fpdf->Cell(2.875, 0.5,'30/12/2020', 0, 0, 'C');
$fpdf->Ln(0.75);

$fpdf->Ln(-4.825);

$fpdf->Cell(9.9, 0.5, '', 0, 0, 'C');
$fpdf->Cell(6.6, 0.5,mb_strtoupper($resultado['comp_pai'], 'UTF-8'), 0, 0, 'C');

$fpdf->Ln(0.725);
$fpdf->Cell(9.9, 0.7, '', 0, 0, 'C');
$fpdf->Cell(6.6, 0.5,mb_strtoupper($resultado['comp_mae'], 'UTF-8'), 0, 0, 'C');

$fpdf->Ln(0.75);
$fpdf->Cell(9.9, 0.7, '', 0, 0, 'C');
$fpdf->Cell(4.2, 0.5,mb_strtoupper($resultado['comp_naturalidade'], 'UTF-8'), 0, 0, 'C');
$fpdf->Cell(0.1, 0.7, '', 0, 0, 'C');
$fpdf->Cell(2.3, 0.5,$resultado['mem_sexo'], 0, 0, 'C');

$fpdf->Ln(0.7);
$fpdf->Cell(9.9, 0.7, '', 0, 0, 'C');
$fpdf->Cell(4.2, 0.5,$resultado['mem_rg'], 0, 0, 'C');
$fpdf->Cell(0.1, 0.7, '', 0, 0, 'C');
$fpdf->Cell(2.3, 0.5,$resultado['mem_cpf'], 0, 0, 'C');

$fpdf->Ln(5.196875);

$y = $y + 7.5325;

$fpdf->Output();
?>