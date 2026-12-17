<?php
session_start();
session_destroy();
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Consultar Contribuições - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/AdminLTE.min.css">
  <link rel="stylesheet" href="css/style.css">

  <link rel="shortcut icon" href="img/favicon.png">

  <script src="js/jquery.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <script src="js/utils.js?v=2"></script>
  <script src="js/jquery.mask.min.js"></script>
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>  

  <style type="text/css">
    .box-login{
      max-width: 98%; position: absolute; top: 5%; left: 5%; right: 5%;
    }
    @media(min-width: 780px){
      .box-login{
        max-width: 40rem; position: absolute; top: 5%; left: 5%; right: 5%;
      }
    }
    .g-recaptcha div { margin-left: auto; margin-right: auto;}
  </style>

  <meta property="og:title" content="Consulta de contribuições - @@IGREJA_NOME_CURTO@@">
  <meta property="og:type" content="website">
  <meta property="og:url" content="https://gestao.ieadscpi.com.br/consultar-contribuicoes">
  <meta property="og:image" content="https://gestao.ieadscpi.com.br/img/logom.png">
  <meta property="og:site_name" content="@@IGREJA_NOME_CURTO@@">
  <meta property="og:description" content="Consulta de contribuções dos Membros da @@IGREJA_NOME_CURTO@@.">

  <?php @include_once("analytics.php"); ?>
</head>
<body class="hold-transition login-page">
  <div class="box-login cent">
    <div class="login-logo">
      <a href="index"><b>AD</b>@@CIDADE@@</a>
      <h4>Consulta de Contribuições</h4>
    </div>

    <div class="login-box-body">
      <?php if(isset($_GET['msg'])){ ?>
        <div id="msg" class="alert alert-warning"><b><?=str_replace(array("&lt;br&gt;","&lt;br /&gt;","&lt;b&gt;","&lt;/b&gt;"),array("<br>","<br>","<b>","</b>"),htmlspecialchars(base64_decode($_GET["msg"]),ENT_QUOTES,"UTF-8"))?></b></div>
      <?php } ?>
      <h5><b>Informe sua Matrícula e seu CPF prosseguir</b></h5><br>

      <form action="contribuicoes" method="POST">
        <div class="form-group has-feedback">
          <input type="text" inputmode="numeric" name="matricula" id="matricula" class="form-control validNumber" placeholder="Digite o número da sua Matrícula" required autocomplete="off">
          <span class="glyphicon glyphicon-user form-control-feedback"></span>
          <a href="#" data-toggle="modal" data-target="#modalMatricula" class="pull-right" style="margin: 0.5rem;">Onde encontrar a matrícula?</a> 
        </div>
        <div class="form-group has-feedback">
          <input type="text" inputmode="numeric" name="cpf" id="cpf" class="form-control validNumber validCPF" placeholder="Digite seu CPF. Apenas números" required autocomplete="off">
          <span class="glyphicon glyphicon-option-horizontal form-control-feedback" style="margin-top: 1.5rem"></span>
        </div>
        <div class="form-group">
          <br>
          <div class="c-captcha">
            <div class="g-recaptcha" data-sitekey="@@RECAPTCHA_SITE@@" style="transform:scale(0.95);transform-origin:0 0; max-height: 95%;">
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-xs-12">
            <br>
            <button type="submit" class="btn btn-primary btn-block btn-flat">Prosseguir</button>
          </div>
        </div>
      </form>
      <br>
      <br><br>
    </div>
  </div>
  <div class="modal fade" id="modalMatricula" tabindex="-1">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="myModalLabel">Onde encontro minha matrícula?</h4>
        </div>
        <div class="modal-body">
          <div class="row">
            <div class="col-md-12 cent">
              <p>A matrícula do Membro pode ser encontrada na Carteirinha!</p>
              <img src="img/matricula.png" alt="Matrícula" class="img-responsive img-thumbnail">
            </div>
          </div>  
        </div>
        <div class="modal-footer"> 
          <button type="button" class="btn btn-danger" data-dismiss="modal">Fechar</button>  
        </div> 
      </div>
    </div>
  </div>
</body>
</html>
