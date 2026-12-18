<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(6);
$idUser = $_SESSION['idUsuario'];

include_once("conf.php");
$idCaixa = ID_CAIXA;
// missoes da congregacao enxerga so o movimento dela; a da sede ve o caixa inteiro
@include_once __DIR__ . '/../_tema/escopo.php';
$ezE = function_exists('ez_escopo_cong') ? ez_escopo_cong('ent') : '';
$ezS = function_exists('ez_escopo_cong') ? ez_escopo_cong('sai') : '';

date_default_timezone_set("America/Fortaleza");
$anoAtual = date("Y");
$mesAtual = date("m");
$conn = new ManipulaDados();

$conn->setTable("tb_entrada");
$conn->setFields("SUM(ent_valor) as cont");
$qrEntradasAno= $conn->getDados("WHERE YEAR(ent_data) = $anoAtual AND ent_idCaixa = $idCaixa $ezE");
$entradaAno = mysql_fetch_assoc($qrEntradasAno);
$qrEntradasMes= $conn->getDados("WHERE MONTH(ent_data) = $mesAtual AND YEAR(ent_data) = $anoAtual AND ent_idCaixa = $idCaixa $ezE");
$entradaMes = mysql_fetch_assoc($qrEntradasMes);
$totalEntradasAno = $entradaAno['cont'];
$totalEntradasMes = $entradaMes['cont'];

$conn->setTable("tb_saida");
$conn->setFields("SUM(sai_valor) as cont");
$qrSaidasAno = $conn->getDados("WHERE YEAR(sai_data) = $anoAtual AND sai_idCaixa = $idCaixa $ezS");
$conn->setFields("SUM(sai_valor) as cont");
$qrSaidasMes = $conn->getDados("WHERE MONTH(sai_data) = $mesAtual AND YEAR(sai_data) = $anoAtual AND sai_idCaixa = $idCaixa $ezS");
$saidasAno = mysql_fetch_assoc($qrSaidasAno);
$saidasMes = mysql_fetch_assoc($qrSaidasMes);
$totalSaidasAno = $saidasAno['cont'];
$totalSaidasMes = $saidasMes['cont'];

$saldoAno = $totalEntradasAno - $totalSaidasAno;
$saldoMes = $totalEntradasMes - $totalSaidasMes;

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Fluxo de Caixa - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/jquery.min.js"></script>

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>

    <div class="content-wrapper">
      <section class="content-header">
        <h1>Fluxo de Caixa</h1>
      </section>
      <section class="content">
        <div class="box box-info">
          <div class="box-body">
            <ul class="nav nav-tabs nav-justified" role="tablist">
              <li class="active"><a href="#mensal" aria-controls="mensal" role="tab" data-toggle="tab">Mensal</a></li>
              <li><a href="#anual" aria-controls="anual" role="tab" data-toggle="tab">Anual</a></li>
            </ul>
            <div class="tab-content">
              <div role="tabpanel" class="tab-pane active" id="mensal">
                <div class="row">
                  <br><br><br>
                  <div class="col-lg-4">
                    <div class="small-box bg-red">
                      <div class="inner">
                        <h3><?=@number_format($totalSaidasMes,2, ',','.')?></h3>
                        <p>Saídas</p>
                      </div>
                      <div class="icon">
                        <i class="fa fa-minus-circle"></i>
                      </div>
                      <a href="listar-saidas" class="small-box-footer">Mais Informações <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                  </div>
                  <div class="col-lg-4">
                    <div class="small-box bg-green">
                      <div class="inner">
                        <h3><?=@number_format($totalEntradasMes,2, ',','.')?></h3>
                        <p>Entradas</p>
                      </div>
                      <div class="icon">
                        <i class="fa fa-plus-circle"></i>
                      </div>
                      <a href="listar-entradas" class="small-box-footer">Mais Informações <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                  </div>
                  <div class="col-lg-4">
                    <div class="small-box bg-yellow">
                      <div class="inner">
                        <h3><?=@number_format($saldoMes,2, ',','.')?></h3>
                        <p>Saldo</p>
                      </div>
                      <div class="icon">
                        <i class="fa fa-usd"></i>
                      </div>
                      <div class="small-box-footer">&nbsp;</div>
                    </div>
                  </div>
                </div>
              </div>
              <div role="tabpanel" class="tab-pane" id="anual">
                <div class="row">
                  <br><br><br>
                  <div class="col-lg-4">
                    <div class="small-box bg-red">
                      <div class="inner">
                        <h3><?=@number_format($totalSaidasAno,2, ',','.')?></h3>
                        <p>Saídas</p>
                      </div>
                      <div class="icon">
                        <i class="fa fa-minus-circle"></i>
                      </div>
                      <a href="listar-saidas" class="small-box-footer">Mais Informações <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                  </div>
                  <div class="col-lg-4">
                    <div class="small-box bg-green">
                      <div class="inner">
                        <h3><?=@number_format($totalEntradasAno,2, ',','.')?></h3>
                        <p>Entradas</p>
                      </div>
                      <div class="icon">
                        <i class="fa fa-plus-circle"></i>
                      </div>
                      <a href="listar-entradas" class="small-box-footer">Mais Informações <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                  </div>
                  <div class="col-lg-4">
                    <div class="small-box bg-yellow">
                      <div class="inner">
                        <h3><?=@number_format($saldoAno,2, ',','.')?></h3>
                        <p>Saldo</p>
                      </div>
                      <div class="icon">
                        <i class="fa fa-usd"></i>
                      </div>
                      <div class="small-box-footer">&nbsp;</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
    <?php $anoAtual = date('Y'); ?>
    <?php @include_once("rodape.php"); ?>

  </div>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>
</body>
</html>