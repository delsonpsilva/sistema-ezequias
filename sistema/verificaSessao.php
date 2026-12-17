<?php

function criarSessao(){
	session_start();
}

/*Função que verifica se existe algum usuário logado*/
function usuarioLogado(){
	return isset($_SESSION["nomeUsuario"]);
}

/*Função que cria uma sessão do usuário que está logado*/
function logaUsuario($nome, $idUsuario, $nivel, $congregacao){
	$_SESSION["nomeUsuario"] = $nome;
	$_SESSION["idUsuario"] = $idUsuario;
	$_SESSION["nivelUsuario"] = $nivel;
	$_SESSION["congregacao"] = $congregacao;
}

/*Função que desloga o usuário*/
function logout(){
	session_destroy();
	header("location: login"); exit;
}

/*Função pra verificar se o usuário está logado, pra não permitir logar quando já estiver logado*/
function verifica(){
	if(!isset($_SESSION["nomeUsuario"])){
		header("location: login"); exit;
	}
}

function testePagina(){
	if(!usuarioEstaLogado()){
		$msg = base64_encode("<label class=\"erro\">&Eacute; necess&aacute;rio que voc&ecirc; realize o login do administrador!</label>");
		header("location: ../erro?msg=$msg"); exit;
	}
}

function testeNivel($nivel){
	if($_SESSION["nivelUsuario"]>$nivel){
		header("location: login"); exit;
	}
}

//devolve a primeira ocorrencia de uma tag dentro de uma string
function buscarElemento($string, $elemento, $fim){
	$inicio = strpos($string, $elemento);
	$string2 = substr($string, $inicio, strlen($string)-$inicio);
	$end = strpos($string2, $fim);
	return substr($string2, 0, $end+strlen($fim));
}

//retorna um array com todos os elementos html encontrados ou
//retorna a string com os elementos removidos
function buscarReplace($string, $elemento, $fim, $r = 0){//se $r= 1 retorna string
	$cont = substr_count($string, $elemento);
	if(!$cont) return $cont;
	$i = 0;
	$var = array();
	while($i < $cont){
		$str = buscarElemento($string, $elemento, $fim);
		$string = str_replace($str, "", $string);
		$var[] = $str;
		$i++;
	}
	$string = str_replace("<p></p>", "", $string);
	if($r == 1)//retorna o array c os elementos
		return($var);
	if($r == 2)//retorna o primeiro elemento
		return($var[0]);
	return($string);//retorna a string sem os elementos
}

function converteData($data, $formato){
	$data = date($formato, strtotime($data));
	return $data;
}

?>