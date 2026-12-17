<?php require_once __DIR__.'/../_guarda.php'; ?><?php
$tm_inicio = microtime( true );   
include_once("../bd/ManipulaDados.php"); 
$conn = new ManipulaDados();

$arrayOperadores = array();
$conn->setTable("tb_usuario");
$conn->setFields("*");
$qrUsuario = $conn->getDados("ORDER BY idUsuario ASC");
while ($dadosUsuario = mysql_fetch_assoc($qrUsuario)) {
  $arrayOperadores += [$dadosUsuario['idUsuario'] => $dadosUsuario['usu_nome']];
}

$conn->setTable("tb_entrada");
$conn->setFields("UPPER(ent_nomeContribuinte) AS name, ent_idCongregacao, COUNT(DISTINCT(ent_idMembro)) AS qtd");
$qrDados = $conn->getDados("GROUP BY name, ent_idCongregacao HAVING qtd>1 ORDER BY qtd DESC, name");
$cont = 1;
$contAlterados = 0;

while($rowData = mysql_fetch_assoc($qrDados)){
	
  $nome = $rowData['name'];
  $idCong = $rowData['ent_idCongregacao'];

  $conn->setTable("tb_membro_aux");
  $conn->setFields("*");
  $qrMem = $conn->getDados("WHERE mem_nome LIKE '%$nome%'");
  $dadosMem = mysql_fetch_assoc($qrMem);
  $idMem = $dadosMem['idMembro'];
  echo "ID: ".$idMem."<br>";
  if(empty($dadosMem['idMembro']) AND !isset($dadosMem['idMembro'])){
    $idMem = 1;
  }

  $conn->setTable("tb_membro");
  $conn->setFields("mem_nome");
  $qrMembroAlterar = $conn->getDados("WHERE idMembro = $idMem");
  $dadosMembroAlterar = mysql_fetch_assoc($qrMembroAlterar);
  $novoNomeMem = $dadosMembroAlterar['mem_nome'];

  $conn->setTable("tb_entrada");
  $conn->setFields("*");
  $qrEnt = $conn->getDados("WHERE ent_nomeContribuinte LIKE '%$nome%' AND ent_idCongregacao = $idCong AND ent_idMembro <> $idMem");

  $contLocal = 1;
  echo "<b>DUPLICIDADE [".$cont."]</b><br>";
  while($dadosEnt = mysql_fetch_assoc($qrEnt)){
    echo "<pre>";
    echo "ENTRADA [".$contLocal."]<br>";
    echo "ID_Entrada: ".$dadosEnt['idEntrada']."| Nome: ".$dadosEnt['ent_nomeContribuinte']."| ID Membro: ".$dadosEnt['ent_idMembro']."| ID Cong: ".$dadosEnt['ent_idCongregacao']."| Usuário: ".$arrayOperadores[$dadosEnt['ent_idUsuario']]."<br>";
    echo "</pre>";

    /*$conn->setTable("tb_entrada");
    $conn->setFields("ent_nomeContribuinte = '$novoNomeMem', ent_idMembro = $idMem");
    $conn->setFieldId('idEntrada');
    $conn->setValueId($dadosEnt['idEntrada']);
    $conn->update();*/
    
    $contLocal++;
    $contAlterados++;
  }

  $cont++;

  /*$idOperacao = $rowData['sai_idOperacao'];

	$conn->setTable("tb_codigo_saida");
	$conn->setFields("*");
	$qrCodS = $conn->getDados("WHERE codS_numero = $idOperacao");
	$dadosCodS = mysql_fetch_assoc($qrCodS);
	if(mysql_num_rows($qrCodS)>0){
		$idCategoria = $dadosCodS['codS_categoria'];
	}else{
		$idCategoria = 1;
	}
	
	$conn->setTable("tb_saida");
	$conn->setFields("sai_idCategoria = $idCategoria");
	$conn->setFieldId('idSaida');
	$conn->setValueId($rowData['idSaida']);
	$conn->update();
	
	$cont = $cont+1;*/
}

$tm_fim = microtime( true );

$tempo_execucao = $tm_fim - $tm_inicio;
echo '<b>Tempo de Execucao:</b> '.$tempo_execucao.' Segs';

echo "<br><br>Registros Alterados: ".$contAlterados;


//echo "Registros Alterados: ".$cont;

?>