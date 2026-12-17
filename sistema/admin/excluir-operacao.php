<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../bd/utils.php");
@include_once("../verificaSessao.php");
@include_once("../absolut.php");
session_start();
verifica();
testeNivel(1);
$conn = new ManipulaDados();

$arrayCong = array();
$conn->setTable("tb_congregacao");
$conn->setFields("*");
$qrCong = $conn->getDados("ORDER BY idCongregacao ASC");
while ($caixas = mysql_fetch_assoc($qrCong)) {
  $arrayCong += [$caixas['idCongregacao'] => $caixas['cong_nome']];
}

$arrayTipo = array('1' => 'Entrada', '2' => 'Saída');

$validRequest = false;

if(isset($_GET['idOperacao']) AND is_numeric(@$_GET['idOperacao']) AND isset($_GET['tipo']) AND is_numeric(@$_GET['tipo'])){
  $validRequest = true;
  $idOperacao = @$_REQUEST["idOperacao"];
  $tipo = @$_REQUEST["tipo"];

  if($tipo == 1){
    $conn->setTable("tb_entrada INER JOIN tb_codigo_entrada ON(ent_idOperacao = codE_numero)");
    $conn->setFields("*");
    $qrExc = $conn->getDados("WHERE idEntrada = $idOperacao");
    $dadosExc = mysql_fetch_assoc($qrExc);
    $nome = $dadosExc['ent_nomeContribuinte'];
    $codigoOp = $dadosExc['ent_idOperacao'];
    $operacao = $dadosExc['codE_descricao'];
    $valor = Numero2Decimais($dadosExc['ent_valor']);
    $data = FormatDate($dadosExc['ent_data']);
    $congregacao = $arrayCong[$dadosExc['ent_idCongregacao']];
  }elseif($tipo == 2){
    $conn->setTable("tb_saida INER JOIN tb_codigo_saida ON(sai_idOperacao = codS_numero)");
    $conn->setFields("*");
    $qrExc = $conn->getDados("WHERE idSaida = $idOperacao");
    $dadosExc = mysql_fetch_assoc($qrExc);
    $nome = $dadosExc['sai_nomeRecebedor'];
    $codigoOp = $dadosExc['sai_idOperacao'];
    $operacao = $dadosExc['codS_descricao'];
    $valor = Numero2Decimais($dadosExc['sai_valor']);
    $data = FormatDate($dadosExc['sai_data']);
    $congregacao = $arrayCong[$dadosExc['sai_idCongregacao']];
  }else{
    $validRequest = false;
  }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Excluir Operação - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../cssbootstrap-wysihtml5.css">

  <link rel="shortcut icon" href="../img/favicon.png">
  <script src="../js/jquery.min.js"></script>

</head>
<body class="hold-transition skin-red sidebar-mini">

  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
      <?php if(!$validRequest){?>
      <section class="content">
        <div class="container-fluid">
          <div class="row">
            <div class="col-12">
              <div class="card card-outline card-danger">
                <div class="card-body">
                  <div class="alert alert-danger">
                    <h5><i class="icon fa fa-ban"></i> Negado!</h5>
                    ESTA PÁGINA NÃO EXISTE!
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    <?php }else{?>
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-12">
            <?php if($tipo == 1){ ?>
              <h3>Excluir Operação <a class="btn btn-default pull-right" href="listar-entradas"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
            <?php }else{ ?>
              <h3>Excluir Operação <a class="btn btn-default pull-right" href="listar-saidas"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
            <?php } ?>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <form class="form form-horizontal" action="ExcluirOperacao" method="POST">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <input type="hidden" name="idOperacao" value="<?=$idOperacao?>" />
                    <input type="hidden" name="tipo" value="<?=$tipo?>" />

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Controle</label>
                      <div class="col-md-2">
                        <p class="form-control-static"><?=$idOperacao?></p>
                      </div>
                      <label class="col-md-2 control-label" for="nome">Tipo</label>
                      <div class="col-md-3">
                        <p class="form-control-static"><?=$arrayTipo[$tipo]?></p>
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Nome</label>
                      <div class="col-md-7">
                        <p class="form-control-static"><?=$nome?></p>
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="codigoOperacao">Código da Operação</label>
                      <div class="col-md-2">
                        <p class="form-control-static"><?=$codigoOp?></p>
                      </div>
                      <label class="col-md-2 control-label" for="codigoOperacao">Descrição</label>
                      <div class="col-md-3">
                        <p class="form-control-static"><?=$operacao?></p>
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="valor">Valor</label>
                      <div class="col-md-3">
                        <p class="form-control-static"><?=$valor?></p>
                      </div>

                      <label class="col-md-1 control-label" for="data">Data</label>
                      <div class="col-md-3">
                        <p class="form-control-static"><?=$data?></p>
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="congregacao">Congregação</label>
                      <div class="col-md-3">
                        <p class="form-control-static"><?=$congregacao?></p>
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="justificativa">Justificativa</label>
                      <div class="col-md-9">
                        <input id="justificativa" name="justificativa" type="text" required placeholder="Digite a justificativa para exclusão da operação" class="form-control input-md" autocomplete="off">
                      </div>
                    </div>
                  </fieldset>
                </div>
                <div class="box-footer clearfix">
                  <button type="submit" class="pull-right btn btn-danger"><i class="fa fa-trash"></i> Confirmar Exclusão</button>
                </div>
              </form>
            </div>

          </section>
        </div>
      </section>
    <?php } ?>
    </div>
    <?php @include_once("rodape.php"); ?>
  </div>
  <!-- ./wrapper -->
  <script src="js/bootstrap.min.js"></script>
  <script src="js/jquery.slimscroll.min.js"></script>
  <script src="js/fastclick.js"></script>
  <script src="js/adminlte.min.js"></script>
  <script src="js/demo.js"></script>
</body>
</html>