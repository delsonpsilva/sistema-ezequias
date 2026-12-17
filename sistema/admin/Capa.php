<?php require_once __DIR__.'/../_guarda.php'; ?><?php

include("../bd/Upload.class.php");
require("../commom/tfpdf.php");

function unlinkRecursive($dir){ 
    if(!$dh = @opendir($dir)){ 
        return; 
    } 
    while (false !== ($obj = readdir($dh))){ 
        if($obj == '.' || $obj == '..'){ 
            continue; 
        } 
        if (!@unlink($dir . '/' . $obj)){ 
            unlinkRecursive($dir.'/'.$obj, true); 
        } 
    } 
    closedir($dh);  
    return; 
}

unlinkRecursive('../img/capa');

$titulo = addslashes(@$_REQUEST["titulo"]);
$referencia = addslashes(@$_REQUEST["referencia"]);
$foto = $_FILES['imagem'];

if(!empty($foto['name'][0])){
	$upload = new Upload($foto, "../img/capa/");
	$foto = $upload->salvar();
}

class PDF extends tFPDF {
	function Footer(){
		$this->SetY(-6);
	}
}

$pdf = new PDF('P', 'cm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetTitle('Capa' , true);

$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
$pdf->AddFont('Jokerman','','AGENCYB.TTF',true);
$pdf->AddFont('ArialN','','ARLRDBD.TTF',true);

@include_once("../commom/HeaderRelatorios.php");

if (isset($foto[0])) {
	$pdf->Image($foto[0], 5.7,15,10,6);
}
$pdf->SetFont('DejaVu', '', 28);
$pdf->Ln(3);
if (isset($titulo)) {
	$pdf->Cell(20, 0.7,$titulo, 0,1,'C');
}
$pdf->Ln();
if (isset($referencia)) {
	$pdf->Cell(20, 0.7,$referencia, 0,1,'C');
}
$pdf->Ln(14);
$pdf->SetFont('DejaVu', '', 22);
$pdf->Cell(20, 0.7,'@@CIDADE_UF@@', 0,1,'C');

$pdf->Output();

?>