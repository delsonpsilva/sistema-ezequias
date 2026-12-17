<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
@include_once("../bd/ManipulaDados.php");

$idUsuario = $_SESSION['idUsuario'];

$conn = new ManipulaDados();

$conn->setTable("tb_usuario");
$conn->setFields("*");
$qrUsuario= $conn->getDados("WHERE idUsuario = $idUsuario");
$usuario = mysql_fetch_assoc($qrUsuario);

$nivelUsuario = $usuario['usu_nivel'];
$senhaAtual = $usuario['usu_senha'];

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
  <title>Perfil - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">

  <link rel="shortcut icon" href="../img/favicon.png">
  <script src="../js/jquery.min.js"></script>
  <script src="../js/perfil.js"></script>

  <script type="text/javascript">
    $(document).ready(function() {
      setTimeout(function() {
        $('#msg').slideUp(1500);}, 3000);
    });
  </script>

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">
    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
      <section class="content-header">
        <h1>Perfil</h1>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <div class="box-body">
                <?php if(isset($_GET['msg'])){ ?>
                  <div class="alert alert-<?=$tipoAlert?>" id="msg">
                    <b><?=str_replace(array("&lt;br&gt;","&lt;br /&gt;","&lt;b&gt;","&lt;/b&gt;"),array("<br>","<br>","<b>","</b>"),htmlspecialchars(base64_decode($_GET["msg"]),ENT_QUOTES,"UTF-8"))?></b>
                  </div>
                <?php } ?>
                <div class="row">
                  <div class="col-md-3">
                    <legend>Foto</legend>
                    <form class="form-horizontal" action="AlterarPerfilFoto" method="post"  enctype="multipart/form-data">
                      <fieldset>

                        <input type="hidden" name="id" value="<?=$idUsuario?>" />

                        <div class="form-group">
                          <div class="col-md-12 img-perfil" style="margin-bottom: 1em;">
                            <img src="<?=$usuario['usu_foto']?>" class="img-responsive cent-n img-thumbnail">
                          </div>
                          <div class="col-md-12" id="foto-perfil">
                            <input id="" name="imagem[]" type="file" class="form-control input-md filestyle" data-buttonText="Escolher Imagem" data-size="md">
                          </div>
                        </div>
                        <div class="form-group">
                          <div class="col-md-12" id="btn-editar">
                            <input type="button" id="editarFoto" class="btn btn-primary pull-right" value="Editar">
                          </div>
                          <div class="col-md-6" id="btn-cancel-salvar-foto">
                            <input type="button" class="btn btn-danger pull-left" value="Cancelar">
                          </div>
                          <div class="col-md-6" id="btn-salvar-foto">
                            <input type="submit" class="btn btn-primary pull-right" value="Salvar">
                          </div>
                        </div>
                      </fieldset>
                    </form>
                  </div>

                  <div class="col-md-9">
                    <legend>Dados Pessoais</legend>
                    <form class="form-horizontal" action="AlterarPerfilDados" method="post">
                      <fieldset>
                        <input type="hidden" name="id" value="<?=$idUsuario?>" />

                        <div class="form-group">
                          <label class="col-md-2 control-label" for="nome">Nome</label>
                          <div class="col-md-4" id="labelNome">
                            <p class="form-control-static"><?=$usuario['usu_nome']?></p>
                          </div>
                          <div class="col-md-8">
                            <input id="nome" name="nome" type="text" value="<?=$usuario['usu_nome']?>" required placeholder="Digite o nome" class="form-control input-md">
                          </div>
                        </div>


                        <div class="form-group">
                          <label class="col-md-2 control-label" for="email">E-Mail</label>
                          <div class="col-md-4" id="labelEmail">
                            <p class="form-control-static"><?=$usuario['usu_email']?></p>
                          </div>
                          <div class="col-md-6">
                            <input type="text" name="email" id="email" value="<?=$usuario['usu_email']?>" required placeholder="Digite o email" class="form-control input-md">
                          </div>
                        </div>

                        <div class="form-group">
                          <div class="col-md-10" id="btn-editar">
                            <input type="button" id="editarDados" class="btn btn-primary pull-right" value="Editar">
                          </div>
                          <div class="col-md-8" id="btn-cancel-salvar-dados">
                            <input type="button" class="btn btn-danger pull-right" value="Cancelar">
                          </div>
                          <div class="col-md-2" id="btn-salvar-dados">
                            <input type="submit" class="btn btn-primary pull-right" value="Salvar">
                          </div>
                        </div>
                      </fieldset>
                    </form>

                    <form class="form-horizontal" action="AlterarPerfilSenha" method="post" name="form" onsubmit="return validaForm();">
                      <fieldset>
                        <legend>Senha</legend>

                        <input type="hidden" name="id" value="<?=$idUsuario?>" />

                        <div class="form-group">
                          <label class="col-md-2 control-label" for="senhaAtual">Senha Atual</label>
                          <div class="col-md-4" id="labelSenhaAtual">
                            <p class="form-control-static">*******</p>
                          </div>
                          <div class="col-md-4">
                            <input type="button" id="editarSenha" class="btn btn-primary pull-right" value="Editar">
                          </div>
                          <div class="col-md-8" id="senhaAtual">
                            <input id="senhaA" name="senhaAtual" required type="password" placeholder="Digite a senha atual" class="form-control input-md">
                          </div>
                        </div>

                        <div class="form-group">
                          <label class="col-md-2 control-label" for="senha1" id="labelSenha1">Nova Senha</label>
                          <div class="col-md-8">
                            <input id="senha1" name="senha1" required type="password" placeholder="Digite a nova senha" class="form-control input-md">
                          </div>
                        </div>

                        <div class="form-group">
                          <label class="col-md-2 control-label no-q" for="senha2" id="labelSenha2">Confirmar Senha</label>
                          <div class="col-md-8">
                            <input id="senha2" name="senha2" required type="password" placeholder="Confirme a nova senha" class="form-control input-md">
                          </div>
                        </div>

                        <div class="form-group">
                          <div class="col-md-8" id="btn-cancel-salvar-senha">
                            <input type="submit" class="btn btn-danger pull-right" value="Cancelar">
                          </div>
                          <div class="col-md-2" id="btn-salvar-senha">
                            <input type="submit" class="btn btn-primary pull-right" value="Salvar">
                          </div>
                        </div>
                      </fieldset>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          </section>
        </div>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
  </div>
  <!-- ./wrapper -->
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>
</body>
</html>