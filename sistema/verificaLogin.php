<?php
@session_start();
include_once("verificaSessao.php");
include_once("bd/ManipulaDados.php");
@require_once("bd/BrowserDetection.php");
include_once("conf.php");

date_default_timezone_set('America/Fortaleza');
$dataAtual = date('Y-m-d H:i:s');

$conn = new ManipulaDados();

if(isset($_SESSION['nomeUsuario'])){
  if($_SESSION['nivelUsuario']==1){
    header("Location: admin/");
  }
  if($_SESSION['nivelUsuario']==2){
    header("Location: tesouraria/");
  }
  if($_SESSION['nivelUsuario']==3){
    header("Location: secretario/");
  }
  if($_SESSION['nivelUsuario']==4){
    header("Location: tesouro/");
  }
  if($_SESSION['nivelUsuario']==5){
    header("Location: secretaria/");
  }
  if($_SESSION['nivelUsuario']==6){
    header("Location: missoes/");
  }
  if($_SESSION['nivelUsuario']==7){
    header("Location: departamento/");
  }
}else{
  $senha = hash('SHA512', $_REQUEST["senha"].SECURITY_HASH);
  $user = mysql_real_escape_string(trim((string)@$_REQUEST["user"]));

  $conn->setTable("tb_usuario");
  $conn->setFields("*");
  $qrLogin = $conn->getDados("WHERE usu_email = '$user' AND usu_senha ='$senha' LIMIT 1");
  $cont = mysql_num_rows($qrLogin);

  if($cont){
    $dadosUsuario = mysql_fetch_assoc($qrLogin);

    if($dadosUsuario["usu_status"] == 0){
      $msg = base64_encode("Usuário desativado! <br> Contate a administração do Sistema.");
      header("Location: login?msg=$msg&type=1");
    }else{
      $hash = $dadosUsuario['usu_hash'];
      $idUsuario = $dadosUsuario["idUsuario"];
      $idCong = $dadosUsuario["usu_congregacao"];
      if(password_verify($senha, $hash)){
        logaUsuario($dadosUsuario["usu_nome"], $dadosUsuario["idUsuario"], $dadosUsuario["usu_nivel"], $dadosUsuario['usu_congregacao']);

        $conn->setTable("tb_usuario");
        $conn->setFields("usu_last_login = '$dataAtual'");
        $conn->setFieldId('idUsuario');
        $conn->setValueId($idUsuario);
        $conn->update();

        $ipReal = $_SERVER['REMOTE_ADDR'];
        $browser = new Wolfcast\BrowserDetection();
        $navegador = $browser->getName().' v. '.$browser->getVersion();
        $sistemaOp = $browser->getPlatform().' - '.$browser->getPlatformVersion();

        $conn->setTable("tb_info_login");
        $conn->setFields("info_idUsuario, info_idCongregacao, info_ip, info_browser, info_so");
        $conn->setDados("'$idUsuario', '$idCong', '$ipReal', '$navegador', '$sistemaOp'");
        $conn->insert();

        if($dadosUsuario["usu_nivel"]==1){
          header("Location: admin/");
        }
        if($dadosUsuario["usu_nivel"]==2){
          header("Location: tesouraria/");
        }
        if($dadosUsuario["usu_nivel"]==3){
          header("Location: secretario/");
        }
        if($dadosUsuario["usu_nivel"]==4){
          header("Location: tesouro/");
        }
        if($dadosUsuario["usu_nivel"]==5){
          header("Location: secretaria/");
        }
        if($dadosUsuario["usu_nivel"]==6){
          header("Location: missoes/");
        }
        if($dadosUsuario["usu_nivel"]==7){
          header("Location: departamento/");
        }
      }else{ // tema: senha errada
        $msg = base64_encode("Usuário ou senha incorretos!");
        header("Location: login?msg=$msg&type=2");
      }
    }
  }else{
    $msg = base64_encode("Usuário ou senha incorretos!");
    header("Location: login?msg=$msg&type=2");
  }
}

?>