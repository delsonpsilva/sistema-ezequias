<?php require_once __DIR__.'/../_guarda.php'; ?><?php 
session_start(); if (isset($_SESSION["nivelUsuario"])) { header("Location: /verificaLogin"); exit; } 

@$tipo = $_GET['type'];

if(@$tipo == 1){
  $tipoAlert = 'warning';
}else{
  $tipoAlert = 'danger';
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Login - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/style.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/jquery.min.js"></script>
  <script>
    $(document).ready(function() {
      $("#user").focus();
    });
  </script>

  <style type="text/css">
    .box-login{
      max-width: 40rem; position: absolute; top: 15%; left: 15%; right: 15%;
    }
  </style>
</head>
<body class="hold-transition login-page">
  <div class="box-login cent">
    <div class="login-logo">
      <a href="index"><b>AD</b>@@CIDADE@@</a>
    </div>

    <div class="login-box-body">
      <?php if(isset($_GET['msg'])){ ?>
        <div id="msg" class="alert alert-<?=$tipoAlert?>"><b><?=str_replace(array("&lt;br&gt;","&lt;br /&gt;","&lt;b&gt;","&lt;/b&gt;"),array("<br>","<br>","<b>","</b>"),htmlspecialchars(base64_decode($_GET["msg"]),ENT_QUOTES,"UTF-8"))?></b></div>
      <?php } ?>
      <p class="login-box-msg">Entre com seus dados para iniciar</p><br>

      <form action="../verificaLogin" method="POST">
        <div class="form-group has-feedback">
          <input type="text" name="user" required id="user" class="form-control" placeholder="E-Mail">
          <span class="glyphicon glyphicon-envelope form-control-feedback"></span>
        </div>
        <div class="form-group has-feedback">
          <input type="password" name="senha" required class="form-control" placeholder="Senha">
          <span class="glyphicon glyphicon-lock form-control-feedback"></span>
          <a href="../esqueci-senha" class="pull-right">Esqueceu sua senha?</a> 
        </div>
        <br>
        <div class="row">
          <div class="col-xs-12">
            <button type="submit" class="btn btn-primary btn-block btn-flat">Entrar</button>
          </div>
        </div>
      </form>
      <br>
    </div>
  </div>
</body>
</html>
