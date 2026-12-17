<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
$idUser = $_SESSION['idUsuario'];
$conn = new ManipulaDados();

date_default_timezone_set("America/Fortaleza");
$mesAtual = date("m");
$anoAtual = date("Y");

$arrayReferencia = array('1' => 'Pastor', '2' => 'Dirigente', '3' => 'Tesoureiro', '4' => 'Secretário', '5' => 'Zelador', '6' => 'Auxílio Viúva de Pastor', '7' => 'Auxílio Saúde');

$cont = 1;
$totalGeral = 0;

$conn = new ManipulaDados();
$conn->setTable("tb_folha_pagamento INNER JOIN tb_membro ON(idMembro = fp_idMembro)");
$conn->setFields("mem_nome, idPessoa, fp_idMembro, fp_funcao, fp_valor, fp_idCongregacao");
$qrFolha = $conn->getDados("ORDER BY mem_nome ASC");

$arrayCong = array();
$conn->setTable("tb_congregacao");
$conn->setFields("idCongregacao, cong_nome");
$qrCong = $conn->getDados("ORDER BY cong_nome ASC");
while($row = mysql_fetch_assoc($qrCong)) {
  $arrayCong += [$row['idCongregacao'] => $row['cong_nome']];
}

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
  <title>Folha de Pagamento - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../cssbootstrap-wysihtml5.css">
  <link rel="stylesheet" href="../css/style.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/jquery.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>

  <script type="text/javascript">
    function excluir(id){
      if (confirm("Deseja realmente excluir?") == true){
        window.location.href = "ExcluirPessoa?id="+id;
      }
    }
  </script>
  <script type="text/javascript">
    $(document).ready(function() {
      setTimeout(function() {
        $('#msg').slideUp(1500);}, 3000);
    });
  </script>

  <style type="text/css">
    .btn-icons{
      font-size:2rem; 
      padding: 0.5rem 1rem 0.5rem 1rem;
    }
    .icon-status-pg{
      color: green;
      font-size: 1.2rem;
    }
    .icon-status-pend{
      color: #FFA500;
      font-size: 1.5rem;
    }
    .icon-status-dia{
      color: #5858FA;
      font-size: 1.5rem;
    }
  </style>

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
     <section class="content-header" style="padding-top: 0;">
      <div class="row">
        <div class="col-lg-12">
          <h3>Folha de Pagamento <a class="btn btn-default pull-right" href="cadastrar-pagamento"><span class="fa fa-plus-circle" aria-hidden="true"></span> Novo</a></h3>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="row">
        <section class="col-md-12">
          <?php if(isset($_GET['msg'])){ ?>
            <div class="alert alert-<?=$tipoAlert?>" id="msg">
              <b><?=str_replace(array("&lt;br&gt;","&lt;br /&gt;","&lt;b&gt;","&lt;/b&gt;"),array("<br>","<br>","<b>","</b>"),htmlspecialchars(base64_decode($_GET["msg"]),ENT_QUOTES,"UTF-8"))?></b>
            </div>
          <?php } ?>
          <div class="box box-primary">
            <div class="box-body table-responsive">
              <table class="table table-condensed table-striped table-bordered table-hover">
               <thead>
                <tr>
                  <th>#</th>
                  <th>Nome</th>
                  <th>Função</th>
                  <th>Congregação</th>
                  <th>Valor</th>
                  <th class="cent">Status</th>
                  <th width="10%" class="cent" colspan="3">Opções</th>
                </tr>
              </thead>
              <tbody>
                <?php
                while($dadosFolha = mysql_fetch_assoc($qrFolha)){
                  $idRec = $dadosFolha['fp_idMembro'];
                  $conn->setTable("tb_saida");
                  $conn->setFields("sai_idOperacao, sai_idMembro");
                  $qrSaida = $conn->getDados("WHERE MONTH(sai_data) = '$mesAtual' AND YEAR(sai_data) = '$anoAtual' AND sai_idMembro = $idRec AND sai_idOperacao IN(211, 212, 213, 214, 215, 224, 281, 311)");
                  $totalSaida = mysql_num_rows($qrSaida);

                  if($totalSaida == 0){
                    $statusPag = "<span class='fa fa-exclamation-triangle icon-status-pend cent' title='Pendente'></span>";
                  }else{
                    $statusPag = "<span class='fa fa-check icon-status-pg cent' title='Pago!'></span>"; 
                  }
                  echo "<tr>
                  <td style='vertical-align: middle;'>".$cont."</td>
                  <td style='vertical-align: middle;'>".$dadosFolha['mem_nome']."</td>
                  <td style='vertical-align: middle;'>".$arrayReferencia[$dadosFolha['fp_funcao']]."</td>
                  <td style='vertical-align: middle;'>".$arrayCong[$dadosFolha['fp_idCongregacao']]."</td>
                  <td style='vertical-align: middle;'>".number_format($dadosFolha['fp_valor'],2,',','.')."</td>
                  <td style='vertical-align: middle;' class='cent'>".$statusPag."</td>
                  <td class='cent' style='vertical-align: middle;'><a href=\"GerarRecibo?id=".$dadosFolha['idPessoa']."\" class=\"btn btn-gsdk btn-primary-gsdk cent\" target='_blank'> Recibo</a></td>
                  <td class='cent' style='vertical-align: middle;'><a href=\"alterar-pagamento?id=".$dadosFolha['idPessoa']."\" class=\"btn btn-gsdk btn-sucess-gsdk cent\"> Alterar</a></td>
                  <td style='vertical-align: middle;'width=\"3%\"><a href=\"#\" class=\"btn btn-gsdk btn-danger-gsdk cent\" onclick=\"excluir(".$dadosFolha['idPessoa'].")\"> Excluir</a></td>
                  </tr>";
                  $cont++;
                  $totalGeral += $dadosFolha['fp_valor'];
                } ?>
              </tbody>
            </table>
            <h4 class="pull-right"><b>TOTAL:</b> <?php echo number_format($totalGeral, 2, ',','.'); ?></h4>
          </div>
        </div>
      </section>

    </div>
  </div>
  <?php @include_once("rodape.php"); ?>


  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>
</body>
</html>