<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
/* nivel: guarda da EBD */;
include_once("../bd/ManipulaDados.php"); 
include_once("../bd/utils.php");

require("../commom/tfpdf.php");

$idCong = $_SESSION["congregacao"];

date_default_timezone_set("America/Fortaleza");

$conn = new ManipulaDados();
@$idMembro = $_REQUEST['codigo_membro'];

$conn = new ManipulaDados();
$conn->setTable("tb_membro INNER JOIN tb_complemento ON (idMembro = comp_idMembro)");
$conn->setFields("comp_congregacao");
$qrValidaUser = $conn->getDados("WHERE idMembro = $idMembro AND comp_congregacao = $idCong");

$validacao = mysql_num_rows($qrValidaUser);

if($validacao == 0){
	echo "Acesso Negado!";
}else{

	$arrayStatus = array();
	$conn->setTable("tb_status");
	$conn->setFields("*");
	$qrStatus = $conn->getDados("");
	while ($row = mysql_fetch_assoc($qrStatus)) {
		$arrayStatus += [$row['idStatus'] => $row['status_valor']];
	}

	$conn = new ManipulaDados();
	$conn->setTable("tb_membro");
	$conn->setFields("*, TIMESTAMPDIFF(YEAR, mem_nascimento, NOW()) AS mem_idade");
	$qrDadosUsuario = $conn->getDados("WHERE idMembro = $idMembro");
	$dadosMembro = mysql_fetch_assoc($qrDadosUsuario);
	$whats = $dadosMembro['mem_whats']==1?'<i class="fa fa-whatsapp"></i>':'';
	$sexo = $dadosMembro['mem_sexo']==1?'Masculino' : 'Feminino';

	if($dadosMembro['mem_cpf']!='0' AND $dadosMembro['mem_cpf'] != ''){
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

	$conn->setTable("tb_endereco");
	$conn->setFields("*");
	$qrEndereco = $conn->getDados("WHERE end_idMembro = $idMembro");
	$endereco = mysql_fetch_assoc($qrEndereco);

	$conn->setTable("tb_complemento LEFT JOIN tb_congregacao ON(idCongregacao = comp_congregacao)");
	$conn->setFields("*");
	$qrComplemento = $conn->getDados("WHERE comp_idMembro = $idMembro");
	$totalMembro = mysql_num_rows($qrComplemento);
	$complemento = mysql_fetch_assoc($qrComplemento);
	$filhos = $complemento['comp_filhos']=='Sim'?'Sim':'Não';
	$batismo = ValidaDate($complemento['comp_dataBatismo'])?'Sim':'Não';
	$batismoES = $complemento['comp_batismoES']==''?'Não':'Sim';
	$congregacao = $complemento['comp_congregacao'];

	$conn->setTable("tb_ocorrencia INNER JOIN tb_membro ON(idMembro = oc_idMembro)");
	$conn->setFields("*");
	$qrOcorr = $conn->getDados("WHERE oc_idMembro = $idMembro");
	$totalOcorr = mysql_num_rows($qrOcorr);

	$conn->setTable("tb_cargo");
	$conn->setFields("*");
	$qrCargoE = $conn->getDados("WHERE cargo_idMembro = $idMembro AND cargo_tipo = 1 ORDER BY idCargo DESC LIMIT 1 ");
	$qrCargoF = $conn->getDados("WHERE cargo_idMembro = $idMembro AND cargo_tipo = 2 ORDER BY idCargo DESC LIMIT 1 ");
	$cargoE = mysql_fetch_assoc($qrCargoE);
	$cargoF = mysql_fetch_assoc($qrCargoF);

	class PDF extends tFPDF {
		function Footer(){
			$dataAtual = date("d/m/Y H:i:s");
			$this->SetY(-6);
			$this->Cell(0,10,'Emitida em: '.$dataAtual,0,0,'R');
		}
	}

	$pdf = new PDF('P', 'cm', 'A4');
	$pdf->AliasNbPages();
	$pdf->AddPage();
	$pdf->SetTitle('Ficha Cadastral - '.$dadosMembro['mem_nome'] , true);

	$pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);
	$pdf->AddFont('Jokerman','','AGENCYB.TTF',true);
	$pdf->AddFont('ArialN','','ARLRDBD.TTF',true);
	$pdf->AddFont('Cambria','','Cambria.ttf',true);
	$pdf->AddFont('Cambria','N','cambria_b.ttf',true);

//$pdf->Image('img/bg-tc.png', 0, 0, $pdf->w, $pdf->h);

	@include_once("../commom/HeaderRelatorios.php");
	$pdf->SetFont('Jokerman', '', 20);
	$pdf->Cell(20, 1, 'FICHA CADASTRAL', 0, 1, 'C');
	$pdf->SetFont('DejaVu', '', 12);

	if($dadosMembro['mem_foto'] != NULL || $dadosMembro['mem_foto'] != ''){
		if(file_exists('../'.$dadosMembro['mem_foto'])){
			$pdf->Image('../'.$dadosMembro['mem_foto'], 17, 6.75, 3, 4);
		}
	}

	$pdf->Ln(0.3);

	$pdf->SetFont('Cambria', 'N', 14);
	$pdf->Cell(2,1, '',0,0,'C');
	$pdf->Cell(16,1, 'DADOS PESSOAIS ',0,1,'C');

	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(1,1, '',0,0,'C');
	$pdf->Cell(2,1, 'Nome: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(10,1, $dadosMembro['mem_nome'],0,1,'L');

	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(1,1, '',0,0,'C');
	$pdf->Cell(2,1, 'Telefone: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(4,1, $telMembro,0,0,'L');
	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(2,1, 'E-Mail: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(4,1, $dadosMembro['mem_email'],0,1,'L');

	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(1,1, '',0,0,'C');
	$pdf->Cell(2,1, 'CPF: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(4,1, $cpfMembro,0,0,'L');
	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(2,1, 'RG: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(4,1, $dadosMembro['mem_rg'].' '.$dadosMembro['mem_emissorRg'],0,1,'L');

	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(1,1, '',0,0,'C');
	$pdf->Cell(2,1, 'Data de Nasc.: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(4,1, date('d/m/Y', strtotime($dadosMembro['mem_nascimento'])),0,0,'L');
	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(2,1, 'Sexo: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(4,1, $sexo,0,1,'L');

	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(1,1, '',0,0,'C');
	$pdf->Cell(2,1, 'Naturalidade: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 12);
	$pdf->Cell(7.1,1, $complemento['comp_naturalidade'],0,0,'L');
	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(2,1, 'Estado Civil: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(5,1, $complemento['comp_estadoCivil'],0,1,'L');

	if($complemento['comp_estadoCivil']=='Casado' || $complemento['comp_estadoCivil'] == 'Casada'){
		$pdf->Cell(1,1, '',0,0,'C');
		$pdf->SetFont('Cambria', 'N', 13);
		$pdf->Cell(2,1, 'Conjûge: ',0,0,'R');
		$pdf->SetFont('Cambria', '', 13);
		if($filhos == 'Não'){
			$pdf->Cell(7.1,1, $complemento['comp_conjuge'],0,1,'L');
		}else{
			$pdf->Cell(11.1,1, $complemento['comp_conjuge'],0,0,'L');
			$pdf->SetFont('Cambria', 'N', 13);
			$pdf->Cell(2,1, 'Filhos: ',0,0,'R');
			$pdf->SetFont('Cambria', '', 13);
			$pdf->Cell(5,1, $complemento['comp_numFilhos'],0,1,'L');
		}
	}

	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(1,1, '',0,0,'C');
	$pdf->Cell(2,1, 'Pai: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(10,1, $complemento['comp_pai'],0,1,'L');

	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(1,1, '',0,0,'C');
	$pdf->Cell(2,1, 'Mãe: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(10,1, $complemento['comp_mae'],0,1,'L');

	$pdf->SetFont('Cambria', 'N', 14);
	$pdf->Cell(2,1, '',0,0,'C');
	$pdf->Cell(16,1, 'ENDEREÇO',0,1,'C');

	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(1,1, '',0,0,'C');
	$pdf->Cell(3.1,1, 'Logradouro: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(11,1, $endereco['end_logradouro'],0,0,'L');
	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(2,1, 'Número: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(5,1, $endereco['end_numero'],0,1,'L');

	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(1,1, '',0,0,'C');
	$pdf->Cell(2,1, 'Bairro: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(5,1, $endereco['end_bairro'],0,0,'L');
	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(2,1, 'Cidade: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(5,1, $endereco['end_cidade'],0,0,'L');
	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(2,1, 'Estado: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(2,1, $endereco['end_estado'],0,1,'L');

	$pdf->Ln(0.4);

	$pdf->SetFont('Cambria', 'N', 14);
	$pdf->Cell(2,1, '',0,0,'C');
	$pdf->Cell(16,1, 'DADOS CONGREGACIONAIS ',0,1,'C');

	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(1,1, '',0,0,'C');
	$pdf->Cell(3.1,1, 'Congregação: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(6,1, $complemento['cong_nome'],0,0,'L');
	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(2,1, 'Status: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(5,1, $arrayStatus[$dadosMembro['mem_status']],0,1,'L');


	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(1,1, '',0,0,'C');
	$pdf->Cell(3.1,1, 'Cargo Eclesiástico: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(5,1, $cargoE['cargo_valor'],0,0,'L');
	$pdf->SetFont('Cambria', 'N', 13);
	$pdf->Cell(3,1, 'Cargo Funcional: ',0,0,'R');
	$pdf->SetFont('Cambria', '', 13);
	$pdf->Cell(5,1, $cargoF['cargo_valor'],0,1,'L');

	if($batismo == 'Sim'){
		$pdf->SetFont('Cambria', 'N', 13);
		$pdf->Cell(1,1, '',0,0,'C');
		$pdf->Cell(3.1,1, 'Data de Batismo: ',0,0,'R');
		$pdf->SetFont('Cambria', '', 13);
		$pdf->Cell(5,1, date('d/m/Y', strtotime($complemento['comp_dataBatismo'])),0,0,'L');
		$pdf->SetFont('Cambria', 'N', 13);
		$pdf->Cell(3,1, 'Local: ',0,0,'R');
		$pdf->SetFont('Cambria', '', 13);
		$pdf->Cell(5,1, $complemento['comp_localBatismo'],0,1,'L');
	}

	$pdf->Ln(2);
	$pdf->Image('../img/commom/sig-pr-presidente.png', 7.15, 23.95, 7.94, 2.33);
  $pdf->Ln(0.5);
  $pdf->Cell(20,0.5, '___________________________________________________',0,1,'C');
  $pdf->Cell(20,0.5, 'Pr. [NOME DO PASTOR PRESIDENTE]',0,1,'C');
  $pdf->Cell(20,0.5, 'Pastor Presidente',0,1,'C');

  $pdf->SetFont('Cambria', '', 9);

  $pdf->Output();
}

?>