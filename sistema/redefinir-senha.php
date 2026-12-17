<?php
@include_once("bd/ManipulaDados.php");
@include_once("verificaSessao.php");
session_start();

$keyHash = preg_replace("/[^a-zA-Z0-9]/", "", (string)@$_GET["key"]);

date_default_timezone_set('America/Fortaleza');
$dataAtual = date('Y-m-d H:i:s');

$status = false;

$buscaRecupera = new ManipulaDados();
$buscaRecupera->setTable("tb_redefinicao_senha");
$buscaRecupera->setFields("*");
$qrRecupera = $buscaRecupera->getDados("WHERE red_hash = '$keyHash'");
$contLink = mysql_num_rows($qrRecupera);
if($contLink){
  $recupera = mysql_fetch_assoc($qrRecupera);
  $verificaDataExpiracao = $recupera['red_expiracao'];
  if(strtotime($verificaDataExpiracao) > strtotime($dataAtual)){
    $status = true;
  }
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
      $("#emailRedefinicao").focus();
    });
  </script>

  <?php @include_once("analytics.php"); ?>
</head>
<body class="hold-transition login-page">
  <div class="cent" style="width: 500px; position: absolute; top: 15%; left: 25%; right: 25%;">
    <div class="login-logo">
      <a href="index"><b>AD</b> @@CIDADE@@</a>
      <h4>Recuperação de Senha</h4>
    </div>

    <div class="login-box-body">
      <?php if($contLink && $status == true){ ?>

        <?php if(isset($_GET['msg'])){ ?>
          <div id="msg" class="alert alert-warning"><b><?=str_replace(array("&lt;br&gt;","&lt;br /&gt;","&lt;b&gt;","&lt;/b&gt;"),array("<br>","<br>","<b>","</b>"),htmlspecialchars(base64_decode($_GET["msg"]),ENT_QUOTES,"UTF-8"))?></b></div>
        <?php } ?>
        <h3><b>Redefinir senha</b></h3><br>

        <form action="RedefinirSenha" method="post">
          <input type="hidden" value="<?=$keyHash?>" name="hashAtual">
          <div class="form-group has-feedback">
            <input type="password" name="senha" id="senha" class="form-control" placeholder="Nova Senha">
            <span class="glyphicon glyphicon-lock form-control-feedback"></span>
          </div>

          <div class="form-group has-feedback">
            <input type="password" name="confSenha" id="confSenha" class="form-control" placeholder="Confirmar Nova Senha">
            <span class="glyphicon glyphicon-lock form-control-feedback"></span>
          </div>
          <script src="js/validaSenha.js"></script>
          <div class="row">
            <div class="col-xs-12">
              <button type="submit" class="btn btn-primary btn-block btn-flat">Salvar</button>
            </div>
          </div>
        </form>
        <br>
        <span class="pull-right">Ainda não é cadastrado? <a href="cadastro">Registre-se aqui!</a> </span>
        <br><br>
      <?php } elseif ($contLink AND $status == false) {?>
        <div class="alert alert-danger cent">
          <br><h4> Link de Recuperação Expirado! </h4>
        </div>
        <div class="col-md-12 cent">
          <a class="btn btn-primary" href="esqueci-senha">Pedir novo link de recuperação</a>
        </div>
        <br><br>
      <?php }else{ ?>
        <br><br>
        <div class="alert alert-danger cent">
          <h2> Link de Recuperação Inválido! </h2> 
        </div>
        <div class="col-md-12 cent">
          <a class="btn btn-primary" href="esqueci-senha">Solicitar recuperação de senha</a>
        </div>
        <br><br>
      <?php } ?>
    </div>
  </div>
</body>
</html>
