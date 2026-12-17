<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include_once("../bd/ManipulaDados.php"); 
include_once("../bd/utils.php"); 
$conn = new ManipulaDados();

require("../commom/tfpdf.php");

date_default_timezone_set("America/Fortaleza");
$data = date("d-m-Y H-i-s");

$arrayStatus = array();
$conn->setTable("tb_status");
$conn->setFields("*");
$qrStatus = $conn->getDados("");
while ($row = mysql_fetch_assoc($qrStatus)) {
 $arrayStatus += [$row['idStatus'] => $row['status_valor']];
}

if(@$_REQUEST['status']!=NULL && @$_REQUEST['status']!='' && @$_REQUEST['status']!='0') {
  $status = addslashes(@$_REQUEST['status']);
}

if(@$_REQUEST['congregacao']!=NULL && $_REQUEST['congregacao']!=0) {
  $congregacao = addslashes(@$_REQUEST['congregacao']);

  $conn->setTable("tb_congregacao");
  $conn->setFields("*");
  $qrCong = $conn->getDados("WHERE idCongregacao = $congregacao");
  $dadosCong = mysql_fetch_assoc($qrCong);
}

$where = "";
$whereCong = "";

if(isset($status)&&$where){
  $where = $where." AND mem_status = '$status'";
}elseif (isset($status)){
  $where = "WHERE mem_status = '$status'";
}

if(!empty($congregacao) AND $congregacao != 0){
  $whereCong = "WHERE idCongregacao = '$congregacao'";
}

$conn->setTable("tb_congregacao");
$conn->setFields("*");
$qrCong = $conn->getDados("$whereCong ORDER BY cong_nome ASC");

class PDF extends tFPDF {
  function Footer(){
    $this->SetY(-6);
    $this->SetFont('ArialN', '', 7);
    $this->SetTextColor(0,0,0);
    $this->Cell(0,10,'Página '.$this->PageNo(),0,0,'R');
  }
}

$pdf = new PDF('P', 'cm', 'A4');
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetTitle('Relatório de Membros - Por Congregação' , true);

$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
$pdf->AddFont('Jokerman','','AGENCYB.TTF',true);
$pdf->AddFont('ArialN','','ARLRDBD.TTF',true);
$pdf->AddFont('Cambria','','Cambria.ttf',true);
$pdf->AddFont('Cambria','N','cambria_b.ttf',true);

$pdf->SetFillColor(0,0,0);

include("../commom/HeaderRelatorios.php");

$pdf->SetFont('Jokerman', '', 20);
$pdf->Cell(20, 1, 'RELATÓRIO DE MEMBROS - POR CONGREGAÇÃO', 0, 1, 'C');

$pdf->SetFont('DejaVu', '', 12);
if ($_REQUEST['congregacao']!=NULL && $_REQUEST['congregacao']!=0){
  $pdf->Cell(20, 1, 'Congregação: '. $dadosCong['cong_nome'], 0, 0, 'L');
}else{
  $pdf->Cell(20, 1, 'Congregação: Todas', 0, 0, 'L');
}
$pdf->Ln(0.5);
if(!empty($status) && isset($status)){
  $pdf->Cell(20, 1, 'Status: '. $arrayStatus[$status] , 0, 0, 'L');
  $pdf->Ln(0.5);
}

$pdf->Ln(1);

$cont = 1;

while($dadosCong = mysql_fetch_assoc($qrCong)){
  $idCongSel = $dadosCong['idCongregacao'];

  $conn->setTable("tb_membro INNER JOIN tb_complemento ON(idMembro = comp_idMembro)");
  $conn->setFields("idMembro, mem_nome, mem_status, mem_telefone, mem_cpf, mem_nascimento");
  $qrObreiros = $conn->getDados("$where AND comp_congregacao = $idCongSel GROUP BY idMembro ORDER BY mem_nome ASC");
  
  $totalObreiros = mysql_num_rows($qrObreiros);

  $pdf->SetTextColor(0,0,0);
  $pdf->SetFont('Cambria', 'N', 12);
  if(empty($congregacao) OR $congregacao == 0){
    $pdf->Cell(0.5,0.5,'',0,0,'C');
    $pdf->Cell(18, 1, mb_strtoupper($dadosCong['cong_nome'], 'UTF-8'), 0, 1, 'L');
  }

  if($totalObreiros > 0){
    $pdf->SetTextColor(255,255,255);
    $pdf->SetFont('ArialN', '', 10);
    //$pdf->Cell(0.5,0.6,'',0,0,'C');
    $pdf->Cell(0.7,0.6, '#', 1,0,'C', true);
    $pdf->Cell(1.5,0.6, 'Código', 1,0,'C', true);
    $pdf->Cell(8,0.6, 'Nome', 1,0,'C', true);
    $pdf->Cell(3,0.6, 'Data de Nasc.', 1,0,'C', true);
    $pdf->Cell(3,0.6, 'CPF', 1,0,'C', true);
    $pdf->Cell(3,0.6, 'Telefone', 1,1,'C', true);

    while($dadosMembro = mysql_fetch_assoc($qrObreiros)){
      if($dadosMembro['mem_cpf']!='0' AND $dadosMembro['mem_cpf']!=''){
        $cpfMembro = Mask("###.###.###-##", $dadosMembro['mem_cpf']);
      }else{
        $cpfMembro="Não Cadastrado";
      }
      $telMembro = $dadosMembro['mem_telefone'];
      if($telMembro!='0' AND $telMembro != ''){
        if(strlen($telMembro)==11){
          $telefoneMembro = Mask("(##) # ####-####", $telMembro);
        }elseif(strlen($telMembro)==10){
          $telefoneMembro = Mask("(##) ####-####", $telMembro);
        }elseif(strlen($telMembro)==9){
          $telefoneMembro = Mask("# ####-####", $telMembro);
        }elseif(strlen($telMembro)==8){
          $telefoneMembro = Mask("####-####", $telMembro);
        }elseif(strlen($telMembro)>11){
          $telefoneMembro = $telMembro;
        }else{
          $telefoneMembro ="Não Cadastrado";
        }
      }else{
        $telefoneMembro ="Não Cadastrado";
      }
      $pdf->SetFont('ArialN', '', 8);
      $pdf->SetTextColor(0,0,0);
      //$pdf->Cell(0.5,0.5,'',0,0,'C');
      $pdf->Cell(0.7,0.5,$cont,1,0,'C');
      $pdf->Cell(1.5,0.5,str_pad($dadosMembro['idMembro'],4,0,STR_PAD_LEFT),1,0,'C');
      $pdf->Cell(8,0.5,'    '.$dadosMembro['mem_nome'],1,0,'L');
      $pdf->Cell(3,0.5,date('d/m/Y', strtotime($dadosMembro['mem_nascimento'])),1,0,'C');
      $pdf->Cell(3,0.5,$cpfMembro,1,0,'C');
      $pdf->Cell(3,0.5,$telefoneMembro,1,1,'L');
      $cont++;
    }
    $pdf->Ln(0.5);
    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('ArialN', '', 8);
  }else{
    $pdf->SetTextColor(255,0,0);
    $pdf->SetFont('Cambria', 'N', 10);
    $pdf->Cell(0.5,0.5,'',0,0,'C');
    $pdf->Cell(18, 1, mb_strtoupper("Sem resultados", 'UTF-8'), 0, 1, 'L');
  }
  $pdf->SetTextColor(0,0,0);
}
$pdf->Output();
?>