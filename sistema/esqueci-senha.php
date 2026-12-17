<?php
@include_once("bd/ManipulaDados.php");
@include_once("verificaSessao.php");
session_start();

@$tipo = $_GET['type'];

if(@$tipo == 1){
  $tipoAlert = 'success';
}else{
  $tipoAlert = 'warning';
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Recuperação de Senha - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/AdminLTE.min.css">
  <link rel="stylesheet" href="css/style.css">

  <link rel="shortcut icon" href="img/favicon.png">

  <script src="js/jquery.min.js"></script>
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

  <?php @include_once("analytics.php"); ?>
</head>
<body class="hold-transition login-page">
  <div class="box-login cent">
    <div class="login-logo">
      <a href="index"><b>AD</b>@@CIDADE@@</a>
      <h4>Recuperação de Senha</h4>
    </div>

    <div class="login-box-body">
      <?php if(isset($_GET['msg'])){ ?>
        <div id="msg" class="alert alert-<?=$tipoAlert?>"><b><?=str_replace(array("&lt;br&gt;","&lt;br /&gt;","&lt;b&gt;","&lt;/b&gt;"),array("<br>","<br>","<b>","</b>"),htmlspecialchars(base64_decode($_GET["msg"]),ENT_QUOTES,"UTF-8"))?></b></div>
      <?php } ?>
      <h3><b>Informe seu e-mail para prosseguir</b></h3><br>

      <form action="EsqueceuSenha" method="post">
        <div class="form-group has-feedback">
          <input type="text" name="emailRedefinicao" id="emailRedefinicao" class="form-control" placeholder="E-Mail">
          <span class="glyphicon glyphicon-envelope form-control-feedback"></span>
        </div>
        <div class="row">
          <div class="col-xs-12">
            <button type="submit" class="btn btn-primary btn-block btn-flat">Enviar</button>
          </div>
        </div>
      </form>
      <br>
      <br><br>
    </div>
  </div>
</body>
</html>
