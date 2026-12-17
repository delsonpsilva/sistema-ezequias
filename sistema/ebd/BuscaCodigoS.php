<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php 
@include_once("../bd/PDOConn.php");

// Recebe os parâmetros enviados via GET
$acao = (isset($_GET['acao'])) ? $_GET['acao'] : '';
$parametro = (isset($_GET['parametro'])) ? $_GET['parametro'] : '';

// Configura uma conexão com o banco de dados
$opcoes = array(PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES UTF8');
$conexao = new PDO("mysql:host=".SERVER."; dbname=".DBNAME, USER, PASSWORD, $opcoes);

// Verifica se foi solicitado uma consulta para o autocomplete
if($acao == 'autocomplete'):
  $where = (!empty($parametro)) ? 'WHERE codS_numero LIKE ? OR codS_descricao LIKE ?' : '';
  $sql = "SELECT codS_numero, codS_descricao FROM tb_codigo_saida " . $where;

  $stm = $conexao->prepare($sql);
  $stm->bindValue(1, '%'.$parametro.'%');
  $stm->bindValue(2, '%'.$parametro.'%');
  $stm->execute();
  $dados = $stm->fetchAll(PDO::FETCH_OBJ);

  $json = json_encode($dados);
  echo $json;
endif;

// Verifica se foi solicitado uma consulta para preencher os campos do formulário
if($acao == 'consulta'):
  $sql = "SELECT codS_numero, codS_descricao, cat_nome FROM tb_codigo_saida INNER JOIN tb_categoria_codigo ON(codS_categoria = idCategoria)";
  $sql .= "WHERE codS_numero = ?";

  $stm = $conexao->prepare($sql);
  $stm->bindValue(1, $parametro);
  $stm->execute();
  $dados = $stm->fetchAll(PDO::FETCH_OBJ);

  $json = json_encode($dados);
  echo $json;
endif;