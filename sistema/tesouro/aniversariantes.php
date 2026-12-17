<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(4);
$idUser = $_SESSION['idUsuario'];
$idCong = $_SESSION["congregacao"];
$diaAtual = date("d");
$mesAtual = date("m");
$anoAtual = date("Y");

$conn = new ManipulaDados();

$conn->setTable("tb_membro INNER JOIN tb_complemento ON(comp_idMembro = idMembro) INNER JOIN tb_congregacao ON(comp_congregacao = idCongregacao)");
$conn->setFields("idMembro, mem_nome, mem_nascimento, cong_nome, TIMESTAMPDIFF(YEAR, mem_nascimento, NOW()) AS mem_idade");
$qrAnivHj = $conn->getDados("WHERE mem_status = 1 AND comp_congregacao = $idCong AND DAY(mem_nascimento) = $diaAtual AND MONTH(mem_nascimento) = $mesAtual ORDER BY DAY(mem_nascimento) ASC, mem_nome ASC");
$qrAnivSemana = $conn->getDados("WHERE mem_status = 1 AND comp_congregacao = $idCong AND DATE(mem_nascimento + INTERVAL (YEAR(NOW()) - YEAR(mem_nascimento)) YEAR) BETWEEN DATE(NOW() - INTERVAL WEEKDAY(NOW()) DAY) AND DATE(NOW() + INTERVAL 6 - WEEKDAY(NOW()) DAY) ORDER BY DAY(mem_nascimento) ASC, mem_nome ASC");
$qrAnivMes = $conn->getDados("WHERE mem_status = 1 AND comp_congregacao = $idCong AND MONTH(mem_nascimento) = $mesAtual ORDER BY DAY(mem_nascimento) ASC, mem_nome ASC");

$contH = 1;
$contM = 1;

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Aniversariantes - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/jquery.min.js"></script>

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>

    <div class="content-wrapper">
      <section class="content-header">
        <h1>Aniversariantes</h1>
      </section>
      <section class="content">
        <div class="box box-info">
          <div class="box-body">
            <ul class="nav nav-tabs nav-justified" role="tablist">
              <li class="active"><a href="#dia" aria-controls="dia" role="tab" data-toggle="tab">Hoje</a></li>
              <li><a href="#semanal" aria-controls="semanal" role="tab" data-toggle="tab">Semana</a></li>
              <li><a href="#anual" aria-controls="anual" role="tab" data-toggle="tab">Mês</a></li>
            </ul>
            <div class="tab-content">
              <div role="tabpanel" class="tab-pane active" id="dia">
                <div class="row">
                  <br><br><br>
                  <div class="col-md-12 cent">
                    <table class="table table-bordered table-condensed table-responsive">
                      <thead>
                        <tr style="background-color: rgba(0,0,0,.7); color: #fff" class="cent">
                          <th class="cent">#</th>
                          <th class="cent">Código</th>
                          <th class="cent" width="50%">Nome</th>
                          <th class="cent">Data de Nascimento</th>
                          <th class="cent">Idade</th>
                          <th class="cent">Congregação</th>
                          <th class="cent">Opções</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php while($dadosAnivHj = mysql_fetch_assoc($qrAnivHj)){ ?>
                          <tr>
                            <td><?=$contH?></td>
                            <td><?=$dadosAnivHj['idMembro']?></td>
                            <td><?=$dadosAnivHj['mem_nome']?></td>
                            <td><?=date("d/m/Y", strtotime($dadosAnivHj['mem_nascimento']))?></td>
                            <td><?=$dadosAnivHj['mem_idade']?></td>
                            <td><?=$dadosAnivHj['cong_nome']?></td>
                            <td class='cent'><a href="ver-membro?codigo_membro=<?=$dadosAnivHj['idMembro']?>" class="btn btn-gsdk btn-primary-gsdk cent btn-sm cent"> Ver</a></td>
                          </tr>
                        <?php $contH++; } ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
              <div role="tabpanel" class="tab-pane" id="semanal">
                <div class="row">
                  <br><br><br>
                  <div class="col-md-12 cent">
                    <table class="table table-bordered table-condensed table-responsive">
                      <thead>
                        <tr style="background-color: rgba(0,0,0,.7); color: #fff" class="cent">
                          <th class="cent">#</th>
                          <th class="cent">Código</th>
                          <th class="cent" width="50%">Nome</th>
                          <th class="cent">Data de Nascimento</th>
                          <th class="cent">Idade</th>
                          <th class="cent">Congregação</th>
                          <th class="cent">Opções</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php while($dadosAnivSemana = mysql_fetch_assoc($qrAnivSemana)){ ?>
                          <tr>
                            <td><?=$contM?></td>
                            <td><?=$dadosAnivSemana['idMembro']?></td>
                            <td><?=$dadosAnivSemana['mem_nome']?></td>
                            <td><?=date("d/m/Y", strtotime($dadosAnivSemana['mem_nascimento']))?></td>
                            <td><?=$dadosAnivSemana['mem_idade']?></td>
                            <td><?=$dadosAnivSemana['cong_nome']?></td>
                            <td class='cent'><a href="ver-membro?codigo_membro=<?=$dadosAnivSemana['idMembro']?>" class="btn btn-gsdk btn-primary-gsdk cent btn-sm cent"> Ver</a></td>
                          </tr>
                        <?php $contM++; } ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
              <div role="tabpanel" class="tab-pane" id="anual">
                <div class="row">
                  <br><br><br>
                  <div class="col-md-12 cent">
                    <table class="table table-bordered table-condensed table-responsive">
                      <thead>
                        <tr style="background-color: rgba(0,0,0,.7); color: #fff" class="cent">
                          <th class="cent">#</th>
                          <th class="cent">Código</th>
                          <th class="cent" width="50%">Nome</th>
                          <th class="cent">Data de Nascimento</th>
                          <th class="cent">Idade</th>
                          <th class="cent">Congregação</th>
                          <th class="cent">Opções</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php while($dadosAnivMes = mysql_fetch_assoc($qrAnivMes)){ ?>
                          <tr>
                            <td><?=$contM?></td>
                            <td><?=$dadosAnivMes['idMembro']?></td>
                            <td><?=$dadosAnivMes['mem_nome']?></td>
                            <td><?=date("d/m/Y", strtotime($dadosAnivMes['mem_nascimento']))?></td>
                            <td><?=$dadosAnivMes['mem_idade']?></td>
                            <td><?=$dadosAnivMes['cong_nome']?></td>
                            <td class='cent'><a href="ver-membro?codigo_membro=<?=$dadosAnivMes['idMembro']?>" class="btn btn-gsdk btn-primary-gsdk cent btn-sm cent"> Ver</a></td>
                          </tr>
                        <?php $contM++; } ?>
                      </tbody>
                    </table>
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