<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
@include_once("../absolut.php");
session_start();
verifica();
testeNivel(1);

$id = @$_REQUEST["id"];
$conn = new ManipulaDados();

$nomeResp = '';
$cargoEclesiastico = '';
$idadeDirig = '';

$conn->setTable("tb_congregacao");
$conn->setFields("*");
$qrCong = $conn->getDados("WHERE idCongregacao = $id");
$dadosCongregacao = mysql_fetch_assoc($qrCong);

$idResp = $dadosCongregacao['cong_idResponsavel'];

if(!empty($idResp) AND $idResp <> '' AND is_numeric($idResp)){
  $conn->setTable("tb_membro");
  $conn->setFields("mem_nome, idMembro, TIMESTAMPDIFF(YEAR, mem_nascimento, NOW()) AS mem_idade");
  $qrResp = $conn->getDados("WHERE idMembro = $idResp");
  $dadosResp = mysql_fetch_assoc($qrResp);

  $nomeResp = $dadosResp['mem_nome'];
  $idadeDirig = $dadosResp['mem_idade'];

  $conn->setTable("tb_cargo");
  $conn->setFields("cargo_valor");
  $qrCargoE = $conn->getDados("WHERE cargo_idMembro = $idResp AND cargo_tipo = 1 ORDER BY idCargo DESC LIMIT 1");

  $cargoE = mysql_fetch_assoc($qrCargoE);
  $cargoEclesiastico = $cargoE['cargo_valor'];
}

$conn->setTable("tb_img_congregacao");
$conn->setFields("*");
$qrImagens = $conn->getDados("WHERE img_idCongregacao = $id");

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Ver Congregacao - @@IGREJA_NOME_CURTO@@</title>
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
            <h3>Dados da Congregação <a class="btn btn-default pull-right" href="listar-congregacoes"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <form class="form form-horizontal" action="" method="POST">
                <div class="box-body">
                  <fieldset>
                    <br>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Nome da Congregação</label>
                      <div class="col-md-6">
                        <p class="form-control-static"><?=$dadosCongregacao['cong_nome']?></p>
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="endereco">Endereço</label>
                      <div class="col-md-6">
                        <p class="form-control-static"><?=$dadosCongregacao['cong_endereco']?></p>
                      </div>  
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="responsavel">Responsável</label>
                      <div class="col-md-5">
                        <p class="form-control-static"><?=$nomeResp?></p>
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="cargoE">Cargo Eclesiástico</label>
                      <div class="col-md-4">
                        <p class="form-control-static"><?=$cargoEclesiastico?></p>
                      </div>

                      <label class="col-md-1 control-label" for="responsavel">Idade</label>
                      <div class="col-md-1">
                        <p class="form-control-static"><?=$idadeDirig?></p>
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label">Imagens</label>
                    </div>

                    <div class="form-group">
                      <?php
                      while($dadosImagem = mysql_fetch_assoc($qrImagens)){?>
                        <div class="col-md-4 cent" style="margin-bottom: 15px">
                          <a href="../<?=$dadosImagem['img_link']?>" target="_self" class="litebox" data-litebox-group="group-1">
                            <img src="../<?=($dadosImagem['img_link'] ?: "img/user-default.png")?>" class="img-thumbnail" height="200px" width="300px" />
                          </a>
                        </div>
                      <?php } ?>
                    </div>
                  </fieldset>
                </div>
                <div class="box-footer clearfix">
                  <a href="alterar-congregacao?id=<?=$id?>" class="pull-right btn btn-primary"><i class="fa fa-edit"></i> Alterar</a>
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

  <script src="../assets/js/images-loaded.min.js" type="text/javascript"></script>
  <script src="../assets/js/litebox.min.js" type="text/javascript"></script>

  <script type="text/javascript">
    $('.litebox').liteBox();
  </script>
</body>
</html>