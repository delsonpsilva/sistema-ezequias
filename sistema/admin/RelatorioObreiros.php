<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
include_once("../bd/ManipulaDados.php"); 
include_once("../bd/utils.php"); 

$conn = new ManipulaDados();

$arrayCong = array();
$conn->setTable("tb_congregacao");
$conn->setFields("idCongregacao, cong_nome");
$qrCong = $conn->getDados("");
while ($row = mysql_fetch_assoc($qrCong)) {
  $arrayCong += [$row['idCongregacao'] => $row['cong_nome']];
}

require("../commom/tfpdf.php");

date_default_timezone_set("America/Fortaleza");
$data = date("d-m-Y H-i-s");

$tipoRelatorio = $_REQUEST['type'];

if ($_REQUEST['cargo']!='0') {
  $cargo = addslashes(@$_REQUEST['cargo']);
}

if (@$_REQUEST['congregacao']!=NULL && $_REQUEST['congregacao']!=0) {
  $congregacao = addslashes(@$_REQUEST['congregacao']);

  $conn->setTable("tb_congregacao");
  $conn->setFields("*");
  $qrCong = $conn->getDados("WHERE idCongregacao = $congregacao");
  $dadosCong = mysql_fetch_assoc($qrCong);
}

$where = "WHERE mem_status = '1' AND cargo_valor NOT IN ('Membro', 'Congregado') AND cargo_tipo = 1";
$whereCong = "";

if(!empty($congregacao) AND $congregacao != 0){
  $whereCong = "WHERE idCongregacao = '$congregacao'";
}

if(!empty($cargo) AND $cargo != ''){
  $where = "WHERE cargo_valor LIKE '%$cargo%' AND mem_status = '1' AND cargo_valor NOT IN ('Membro', 'Congregado') AND cargo_tipo = 1";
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
$pdf->SetTitle('Relatório de Obreiros' , true);

$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
$pdf->AddFont('Jokerman','','AGENCYB.TTF',true);
$pdf->AddFont('ArialN','','ARLRDBD.TTF',true);
$pdf->AddFont('Cambria','','Cambria.ttf',true);
$pdf->AddFont('Cambria','N','cambria_b.ttf',true);

$pdf->SetFillColor(0,0,0);

include("../commom/HeaderRelatorios.php");

$pdf->SetFont('Jokerman', '', 20);
if($tipoRelatorio == 1){
  $pdf->Cell(20, 1, 'RELATÓRIO DE OBREIROS - POR CONGREGAÇÃO', 0, 1, 'C');
}elseif($tipoRelatorio == 2){
  $pdf->Cell(20, 1, 'RELATÓRIO DE OBREIROS - POR CARGO', 0, 1, 'C');
}

if($tipoRelatorio == 1){
  $pdf->SetFont('DejaVu', '', 12);
  if (@$_REQUEST['congregacao']!=NULL && @$_REQUEST['congregacao']!=0){
    $pdf->Cell(20, 1, 'Congregação: '. $dadosCong['cong_nome'], 0, 0, 'L');
  }else{
    $pdf->Cell(20, 1, 'Congregação: Todas', 0, 0, 'L');
  }
  $pdf->Ln(0.5);
  if(!empty($cargo) && isset($cargo)){
    $pdf->Cell(20, 1, 'Cargo: '. $cargo , 0, 0, 'L');
    $pdf->Ln(0.5);
  }
}

$pdf->Ln(1);

$cont = 1;

if($tipoRelatorio == 1){
  while($dadosCong = mysql_fetch_assoc($qrCong)){
    $idCongSel = $dadosCong['idCongregacao'];

    $conn->setTable("tb_membro INNER JOIN tb_complemento ON(idMembro = comp_idMembro) INNER JOIN tb_cargo ON(cargo_idMembro = idMembro)");
    $conn->setFields("idMembro, mem_nome, mem_status, mem_telefone, comp_estadoCivil, cargo_valor");
    $qrObreiros = $conn->getDados("$where AND comp_congregacao = $idCongSel GROUP BY cargo_idMembro ORDER BY mem_nome ASC");
  //$qrObreiros = $conn->getDados("WHERE comp_congregacao = $idCongSel AND mem_status = '1' AND cargo_valor <> 'Membro' AND cargo_valor <> 'Congregado' AND cargo_tipo = 1 order by FIELD(cargo_valor, 'Pastor', 'Evangelista', 'Presbítero', 'Diácono', 'Auxiliar', 'Cooperador') ASC, mem_nome ASC");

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
      $pdf->Cell(0.5,0.5,'',0,0,'C');
      $pdf->Cell(0.7,0.6, '#', 1,0,'C', true);
      $pdf->Cell(1.5,0.6, 'Código', 1,0,'C', true);
      $pdf->Cell(7.2,0.6, 'Nome', 1,0,'C', true);
      $pdf->Cell(3,0.6, 'Telefone', 1,0,'C', true);
      $pdf->Cell(3,0.6, 'Estado Civil', 1,0,'C', true);
      $pdf->Cell(3,0.6, 'Cargo', 1,1,'C', true);

      while($dadosMembro = mysql_fetch_assoc($qrObreiros)){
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
        $pdf->Cell(0.5,0.5,'',0,0,'C');
        $pdf->Cell(0.7,0.5,$cont,1,0,'C');
        $pdf->Cell(1.5,0.5,str_pad($dadosMembro['idMembro'],4,0,STR_PAD_LEFT),1,0,'C');
        $pdf->Cell(7.2,0.5,'    '.mb_strtoupper($dadosMembro['mem_nome'], 'UTF-8'),1,0,'L');
        $pdf->Cell(3,0.5,$telefoneMembro,1,0,'C');
        $pdf->Cell(3,0.5,$dadosMembro['comp_estadoCivil'],1,0,'C');
        $pdf->Cell(3,0.5,$dadosMembro['cargo_valor'],1,1,'C');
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
}elseif ($tipoRelatorio == 2) {
  if(empty($cargo) OR $cargo == '0'){
    $arrayCargos = array('1'=>'Pastor', '2'=>'Evangelista', '3'=>'Presbítero', '4'=>'Diácono', '5'=>'Auxiliar');
  }else{
    $arrayCargos = array('1' => $cargo);
  }
  foreach($arrayCargos as $key => $value){
    $tipoCargo = $value;

    $conn->setTable("tb_membro INNER JOIN tb_complemento ON(idMembro = comp_idMembro) INNER JOIN tb_cargo ON(cargo_idMembro = idMembro)");
    $conn->setFields("idMembro, mem_nome, mem_status, mem_telefone, comp_estadoCivil, cargo_valor, comp_congregacao");
    $qrObreiros = $conn->getDados("$where AND cargo_valor = '$tipoCargo' GROUP BY cargo_idMembro ORDER BY mem_nome ASC");
  //$qrObreiros = $conn->getDados("WHERE comp_congregacao = $idCongSel AND mem_status = '1' AND cargo_valor <> 'Membro' AND cargo_valor <> 'Congregado' AND cargo_tipo = 1 order by FIELD(cargo_valor, 'Pastor', 'Evangelista', 'Presbítero', 'Diácono', 'Auxiliar', 'Cooperador') ASC, mem_nome ASC");

    $totalObreiros = mysql_num_rows($qrObreiros);


    $pdf->SetTextColor(0,0,0);
    $pdf->SetFont('Cambria', 'N', 12);
    $pdf->Cell(0.5,0.5,'',0,0,'C');
    $pdf->Cell(18, 1, mb_strtoupper($tipoCargo, 'UTF-8'), 0, 1, 'L');

    if($totalObreiros > 0){
      $pdf->SetTextColor(255,255,255);
      $pdf->SetFont('ArialN', '', 10);
      $pdf->Cell(0.5,0.5,'',0,0,'C');
      $pdf->Cell(0.7,0.6, '#', 1,0,'C', true);
      $pdf->Cell(1.5,0.6, 'Código', 1,0,'C', true);
      $pdf->Cell(7.2,0.6, 'Nome', 1,0,'C', true);
      $pdf->Cell(2.7,0.6, 'Telefone', 1,0,'C', true);
      $pdf->Cell(3.3,0.6, 'Congregação', 1,0,'C', true);
      $pdf->Cell(3,0.6, 'Cargo', 1,1,'C', true);

      while($dadosMembro = mysql_fetch_assoc($qrObreiros)){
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
        $pdf->Cell(0.5,0.5,'',0,0,'C');
        $pdf->Cell(0.7,0.5,$cont,1,0,'C');
        $pdf->Cell(1.5,0.5,str_pad($dadosMembro['idMembro'],4,0,STR_PAD_LEFT),1,0,'C');
        $pdf->Cell(7.2,0.5,'    '.mb_strtoupper($dadosMembro['mem_nome'], 'UTF-8'),1,0,'L');
        $pdf->Cell(2.7,0.5,$telefoneMembro,1,0,'C');
        $pdf->Cell(3.3,0.5,$arrayCong[$dadosMembro['comp_congregacao']],1,0,'C');
        $pdf->Cell(3,0.5,$dadosMembro['cargo_valor'],1,1,'C');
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
}else{
  echo "Não foi possível emitir o relatório. <br> Por favor, verifique os filtros e tente novamente.";
}
?>