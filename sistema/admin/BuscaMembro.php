<?php require_once __DIR__.'/../_guarda.php'; ?><?php 
@include_once("../bd/PDOConn.php");

// Recebe os parâmetros enviados via GET
$acao = (isset($_GET['acao'])) ? $_GET['acao'] : '';
$parametro = (isset($_GET['parametro'])) ? $_GET['parametro'] : '';

// Configura uma conexão com o banco de dados
$opcoes = array(PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES UTF8');
$conexao = new PDO("mysql:host=".SERVER."; dbname=".DBNAME, USER, PASSWORD, $opcoes);
//$conexao = new PDO("mysql:host=localhost; dbname=bodyde02_adpiaui", "bodyde02_main", "T#OUnyEi0Y6z@", $opcoes);
//$conexao = new PDO("mysql:host=localhost; dbname=normalize", "root","", $opcoes);

// Verifica se foi solicitado uma consulta para o autocomplete
if($acao == 'autocomplete'):
  $where = (!empty($parametro)) ? 'WHERE mem_nome LIKE ? OR mem_cpf LIKE ? OR idMembro LIKE ?' : '';
  $sql = "SELECT mem_nome,mem_cpf,cong_nome,idMembro, mem_status, comp_congregacao FROM tb_membro INNER JOIN tb_complemento ON (idMembro = comp_idMembro) INNER JOIN tb_congregacao ON(idCongregacao = comp_congregacao)" . $where;

  $stm = $conexao->prepare($sql);
  $stm->bindValue(1, '%'.$parametro.'%');
  $stm->bindValue(2, '%'.$parametro.'%');
  $stm->bindValue(3, '%'.$parametro.'%');
  $stm->execute();
  $dados = $stm->fetchAll(PDO::FETCH_OBJ);

  $json = json_encode($dados);
  echo $json;
endif;

// Verifica se foi solicitado uma consulta para preencher os campos do formulário
if($acao == 'consulta'):
  $sql = "SELECT idMembro, mem_status, mem_cpf FROM tb_membro ";
  $sql .= "WHERE mem_nome LIKE ? LIMIT 1";

  $stm = $conexao->prepare($sql);
  $stm->bindValue(1, $parametro.'%');
  $stm->execute();
  $dados = $stm->fetchAll(PDO::FETCH_OBJ);

  $json = json_encode($dados);
  echo $json;
endif;