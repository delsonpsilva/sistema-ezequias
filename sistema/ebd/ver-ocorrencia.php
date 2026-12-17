<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
@include_once("../absolut.php");
session_start();
verifica();
/* nivel: guarda da EBD */;

$id = @$_REQUEST["id"];
$conn = new ManipulaDados();

$conn->setTable("tb_ocorrencia");
$conn->setFields("*");
$qrOcorr = $conn->getDados("WHERE idOcorrencia = $id");
$dadosOcorr = mysql_fetch_assoc($qrOcorr);

$idUsuario = $dadosOcorr['oc_idUsuario'];
$idMembro = $dadosOcorr['oc_idMembro'];

$conn->setTable("tb_usuario");
$conn->setFields("usu_nome");
$qrUsuario = $conn->getDados("WHERE idUsuario = $idUsuario");
$dadosUsuario = mysql_fetch_assoc($qrUsuario);

$conn->setTable("tb_membro");
$conn->setFields("mem_nome");
$qrMembro = $conn->getDados("WHERE idMembro = $idMembro");
$dadosMembro = mysql_fetch_assoc($qrMembro);

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Ver Ocorrência - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">
  <link href="../assets/css/litebox.css" rel="stylesheet" type="text/css" media="all" />

  <link rel="shortcut icon" href="../img/favicon.png">
  
  <script src="../js/date/jquery.min.js"></script>
</head>
<body class="hold-transition skin-red sidebar-mini">

  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-12">
            <h3>Dados da Ocorrência <a class="btn btn-default pull-right" href="listar-ocorrencias"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <form class="form form-horizontal" action="">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <input type="hidden" name="id" value="<?=$_GET['id']?>" />

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Título da Ocorrência</label>
                      <div class="col-md-6">
                        <p class="form-control-static"><?=$dadosOcorr['oc_titulo']?></p>
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Nome do Membro</label>
                      <div class="col-md-6">
                        <p class="form-control-static"><?=$dadosMembro['mem_nome']?></p>
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Descrição</label>
                      <div class="col-md-8">
                        <p class="form-control-static" align="justify"><?=$dadosOcorr['oc_descricao']?></p>
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="cargoE">Data de Cadastro</label>
                      <div class="col-md-2">
                        <p class="form-control-static"><?=date('d/m/Y', strtotime($dadosOcorr['oc_data']))?></p>
                      </div>

                      <label class="col-md-1 control-label" for="responsavel">Usuário</label>
                      <div class="col-md-4">
                        <p class="form-control-static"><?=$dadosUsuario['usu_nome']?></p>
                      </div>
                    </div>

                  </fieldset>
                </div>
                <div class="box-footer clearfix">
                  <a href="alterar-ocorrencia?id=<?=$id?>" class="pull-right btn btn-primary"><i class="fa fa-edit"></i> Alterar</a>
                </div>
              </form>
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