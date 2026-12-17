<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
$idUser = $_SESSION['idUsuario'];
$conn = new ManipulaDados();

$cont = 1;
$pagina_atual = isset($_REQUEST['pagina']) ? $_REQUEST['pagina'] : 1;

$resultadosPorPagina = 50;
$proximaPagina = ($pagina_atual * $resultadosPorPagina) - $resultadosPorPagina;

$num_registros = 50;
$inicio = ($pagina_atual-1) * $num_registros;
$conn->setTable("tb_recibo");
$conn->setFields("*");
$total = $conn->getDados("ORDER BY idRecibo DESC");
if($pagina_atual <= 0){
  $pg_invalida = 1;
} else {
  $qrRecibos = $conn->getDados("ORDER BY idRecibo DESC LIMIT $inicio,$num_registros");
}

$totalInscritos = mysql_num_rows($total);
$x = $totalInscritos%50;
$qtd_pg = (int)$totalInscritos/50;
if($x > 0){
  $qtd_pg +=1;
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
  <title>Lista de Recibos - @@IGREJA_NOME_CURTO@@</title>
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

  <style type="text/css" media="screen">
    .tooltip{white-space: nowrap;}
  </style>

  <script type="text/javascript">
    $(document).ready(function() {
      $('.pagination .disabled a, .pagination .active a').on('click', function(e) {
        e.preventDefault();
      });
      $("#btnFechar").hide();
      $("#btnFechar").click(function(){
        $("#resultado").hide();
        $("#btnFechar").hide();
      });
    });
  </script>

  <script type="text/javascript">
    $(document).ready(function() {
      setTimeout(function() {
        $('#msg').slideUp(1500);}, 3000);
    });
  </script>

  <script type="text/javascript">
    function excluir(id){
      if (confirm("Deseja realmente excluir?") == true){
        window.location.href = "ExcluirRecibo?idRecibo="+id;
      }
    }
  </script>

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
     <section class="content-header" style="padding-top: 0;">
      <div class="row">
        <div class="col-lg-12">
          <h3>Lista de Recibos <a class="btn btn-default pull-right" href="recibo-avulso"><span class="fa fa-plus-circle" aria-hidden="true"></span> Nova</a></h3>
        </div>
      </div>
    </section>

    <section class="content">
      <?php if(@$_REQUEST['pagina'] > $qtd_pg){?>
        <div class="row">
          <section class="col-lg-9">
            <div class="box box-danger">
              <div class="box-body">
                <div class="alert alert-danger cent">
                  <h2> Essa página não existe! </h2> 
                </div>
              </div>
            </div>
          </section>
        </div>
      <?php }elseif(@$pg_invalida == 1){?>
        <div class="row">
          <section class="col-lg-9">
            <div class="box box-danger">
              <div class="box-body">
                <br><br>
                <div class="alert alert-danger cent">
                  <h2> Página Inválida! </h2> 
                </div>
              </div>
            </div>
          </section>
        </div>
      <?php }else{ ?>
        <div class="row clearfix">
          <div class="col-lg-12">
            <div class="box box-alert">
              <div class="box-body">
                <form name="formPesquisa" class="form-horizontal">
                  <div class="form-group">
                    <label for="pesquisa" class="col-md-2 control-label">Pesquisar</label>
                    <div class="col-md-8 col-xs-9 col-sm-9">
                      <input type="text" name="pesquisa" id="pesquisa" required class="form-control input-md" id="inputSuccess" placeholder="Digite o nome do beneficiário">
                    </div>
                    <div class="col-md-2 col-xs-3 col-sm-3 cent">
                      <button class="btn btn-info btn-block" type="submit" id="buscaSaida"><span class="glyphicon glyphicon-search" aria-hidden="true"></span></button>
                    </div>
                  </div>
                </form>
                <script src="js/buscaRecibo.js"></script>
                <div class="row">
                  <div class="col-md-3 col-xs-2"></div>
                  <div class="col-md-6 col-xs-6">
                    <div id="iconeCarregando" class="cent"></div>
                  </div>
                  <div class="col-md-3 col-xs-3">
                    <button class="btn btn-danger pull-right" id="btnFechar" style="margin-bottom: 2rem;"> Fechar </button>
                  </div>
                </div>
                <div id="resultado">

                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          <section class="col-lg-12">
            <?php if(isset($_GET['msg'])){ ?>
              <div class="alert alert-<?=$tipoAlert?>" id="msg">
                <b><?=str_replace(array("&lt;br&gt;","&lt;br /&gt;","&lt;b&gt;","&lt;/b&gt;"),array("<br>","<br>","<b>","</b>"),htmlspecialchars(base64_decode($_GET["msg"]),ENT_QUOTES,"UTF-8"))?></b>
              </div>
            <?php } ?>
            <div class="box box-info">
              <div class="box-body table-responsive">
                <table class="table table-condensed table-striped table-bordered table-hover">
                 <thead>
                  <tr>
                    <th class="cent" width="10%">#</th>
                    <th width="45%">Nome</th>
                    <th width="20%" class="cent">Data</th>
                    <th width="20%" class="cent">Valor</th>
                    <th class="cent" colspan="3">Opções</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  while($dadosRecibo = mysql_fetch_assoc($qrRecibos)){
                    echo "<tr>
                    <td class='cent' style='vertical-align: middle;'>".$cont."</td>
                    <td style='vertical-align: middle;'>".$dadosRecibo['rec_nome']."</td>
                    <td class='cent' style='vertical-align: middle;'>".date("d/m/Y", strtotime($dadosRecibo['rec_create_time']))."</td>
                    <td class='cent' style='vertical-align: middle;'>".number_format($dadosRecibo['rec_valor'], 2, ',', '.')."</td>
                    <td class='cent' style='vertical-align: middle;'><button data-toggle=\"modal\" data-target=\"#view-modal\" data-id=".$dadosRecibo['idRecibo']."\" id=\"getInfo\" class=\"btn btn-gsdk btn-primary-gsdk btn-sm cent \" title='Ver Detalhes'> Detalhes </button></td>
                    <td class='cent' style='vertical-align: middle;'><a href='ReimprimirRecibo?id_recibo=".$dadosRecibo['idRecibo']."&tipo=1' target='_blank' class='btn btn-gsdk btn-warning-gsdk btn-sm cent'> Reimprimir Recibo</a></td>
                    <td style='vertical-align: middle;'width=\"3%\"><a href=\"#\" class=\"btn btn-gsdk btn-danger-gsdk btn-sm cent\" onclick=\"excluir(".$dadosRecibo['idRecibo'].")\"> Excluir</a></td>
                    </tr>";
                    $cont++;
                  } ?>
                </tbody>
              </table>
            </div>
            <?php if($totalInscritos>$num_registros){
              $num_paginas = (int)($totalInscritos / $num_registros);
              $num_paginas = ($totalInscritos % $num_registros == 0) ? $num_paginas : $num_paginas + 1;
              $ant = ($pagina_atual==1) ? 'class="disabled"':'';
              $prox = ($pagina_atual==$num_paginas)? 'class="disabled"':'';
              ?>
              <div class="box-footer">
                <ul class="pagination pagination-sm no-margin pull-right">
                  <li>
                    <a href="?pagina=1" aria-label="Primeira Página">
                      <i class="fa fa-angle-double-left" aria-hidden="true"></i>
                    </a>
                  </li>
                  <li <?=$ant?> >
                    <a href="?pagina=<?=$pagina_atual-1?>" aria-label="Anterior">
                      <i class="fa fa-angle-left" aria-hidden="true"></i>
                    </a>
                  </li>
                  <?php
                  for($i = $pagina_atual - 7, $limiteDeLinks = $i + 14; $i <= $limiteDeLinks; $i++){
                    if($i < 1){
                      $i = 1;
                      $limiteDeLinks = 15;
                    }
                    if($limiteDeLinks > $num_paginas){
                      $limiteDeLinks = $num_paginas;
                      $i = $limiteDeLinks - 6;
                    }
                    if($i < 1){
                      $i = 1;
                      $limiteDeLinks = $num_paginas;
                    }
                    $act = ($i == $pagina_atual)? 'class="active"':'';
                    echo '<li '.$act.'><a href="?pagina='.$i.'">'.$i.' </a></li>';
                  }

                  ?>
                  <li <?=$prox?> >
                    <a href="?pagina=<?=$pagina_atual+1?>" aria-label="Próxima">
                      <i class="fa fa-angle-right" aria-hidden="true"></i>
                    </a>
                  </li>
                  <li>
                    <a href="?pagina=<?=$num_paginas?>" aria-label="Última Página">
                      <i class="fa fa-angle-double-right" aria-hidden="true"></i>
                    </a>
                  </li>
                </ul>
              <?php } ?>              
            </div>
          </div>
        </section>
      <?php } ?>
    </section>
  </div>
  <?php @include_once("rodape.php"); ?>

</div>

<div id="view-modal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog" style="width: 60%;"> 
    <div class="modal-content"> 
      <div class="modal-header mr-auto ml-auto"> 
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true" style="position: absolute; right: 2rem;">×</button> 
        <h4 class="modal-title cent"><b>INFORMAÇÕES DO RECIBO</b></h4> 
      </div> 
      <div class="modal-body"> 
        <div id="modal-loader" style="display: none; text-align: center;">
          <img src="img/loading2.gif">
        </div>                    

        <div id="dynamic-content"></div>                  
      </div> 
      <div class="modal-footer"> 
        <button type="button" class="btn btn-danger" data-dismiss="modal">Fechar</button>  
      </div> 
    </div> 
  </div>
</div>

<script>
  $(document).ready(function(){
    $(document).on('click', '#getInfo', function(e){
      e.preventDefault();
      var uid = $(this).data('id');

      $('#dynamic-content').html('');
      $('#modal-loader').show();

      $.ajax({
        url: 'GetInfoRecibo',
        type: 'POST',
        data: 'id='+uid,
        dataType: 'html'
      })
      .done(function(data){
      //console.log(data);  
      $('#dynamic-content').html('');    
      $('#dynamic-content').html(data);
      $('#modal-loader').hide();
    })
      .fail(function(){
        $('#dynamic-content').html('<i class="glyphicon glyphicon-info-sign"></i> Algo de errrado... Por favor, tente novamente.');
        $('#modal-loader').hide();
      });

    });

  });

</script>

<script src="../js/jquery.slimscroll.min.js"></script>
<script src="../js/fastclick.js"></script>
<script src="../js/adminlte.min.js"></script>
<script src="../js/demo.js"></script>
</body>
</html>
