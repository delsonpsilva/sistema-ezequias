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

$resultadosPorPagina = 30;
@$proximaPagina = ($pagina_atual * $resultadosPorPagina) - $resultadosPorPagina;

$num_registros = 30;
@$inicio = ($pagina_atual-1) * $num_registros;
$conn->setTable("tb_saida_produto INNER JOIN tb_congregacao ON(sai_idCongregacao = idCongregacao)");
$conn->setFields("*");
$total = $conn->getDados("ORDER BY idSaidaProduto DESC");
if($pagina_atual <= 0){
  $pg_invalida = 1;
} else {
  $qrSaidaProdutos = $conn->getDados("ORDER BY idSaidaProduto DESC LIMIT $inicio,$num_registros");
}
$totalInscritos = mysql_num_rows($total);
$x = $totalInscritos%30;
$qtd_pg = (int)$totalInscritos/30;
if($x > 0){
  $qtd_pg +=1;
}

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Lista de Saída de Produtos - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/jquery.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>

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
    function excluir(id){
      if (confirm("Deseja realmente excluir?") == true){
        window.location.href = "ExcluirSaidaProduto?id="+id;
      }
    }
  </script>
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
     <section class="content-header" style="padding-top: 0;">
      <div class="row">
        <div class="col-lg-12">
          <h3>Lista de Saída de Produtos <a class="btn btn-default pull-right" href="produtos"><span class="fa fa-plus-circle" aria-hidden="true"></span> Nova</a></h3>
        </div>
      </div>
    </section>

    <section class="content">
      <?php if(@$_REQUEST['pagina'] > $qtd_pg){?>
        <div class="row">
          <section class="col-lg-12">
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
          <section class="col-lg-12">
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
                  <div class="col-md-8 col-xs-9 col-sm-9 cent">
                    <input type="text" name="pesquisa" id="pesquisa" required class="form-control input-md" id="inputSuccess" placeholder="Digite o nome da congregação ou responsável pela retirada">
                  </div>
                  <div class="col-md-2 col-xs-3 col-sm-3 cent">
                    <button class="btn btn-info btn-block" type="submit" id="buscaSaida"><span class="glyphicon glyphicon-search" aria-hidden="true"></span></button>
                  </div>
                </div>
              </form>
              <script src="js/buscaSaidaProduto.js"></script>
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
          <section class="col-md-12">
            <?php echo @base64_decode($_GET["msg"]);?>
            <div class="box box-primary">
              <div class="box-body table-responsive">
                <table class="table table-condensed table-striped table-bordered">
                 <thead>
                  <tr>
                    <th>#</th>
                    <th>Congregação</th>
                    <th>Responsável</th>
                    <th class="cent">Data</th>
                    <th colspan="4" width="10%" class="cent">Opções</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  while($dadosSaida = mysql_fetch_assoc($qrSaidaProdutos)){
                    echo "<tr>
                    <td style='vertical-align: middle;'>".$cont."</td>
                    <td style='vertical-align: middle;'>".$dadosSaida['cong_nome']."</td>
                    <td style='vertical-align: middle;'>".$dadosSaida['sai_responsavel']."</td>
                    <td style='vertical-align: middle;' class='cent'>".date('d/m/Y', strtotime($dadosSaida['sai_data']))."</td>
                    <td class='cent' style='vertical-align: middle;'><button data-toggle=\"modal\" data-target=\"#view-modal\" data-id=".$dadosSaida['idSaidaProduto']."\" id=\"getInfo\" class=\"btn btn-gsdk btn-primary-gsdk cent\"> Ver</button></td>
                    <td class='cent' style='vertical-align: middle;'><a href='SaidaProdutos?id=".$dadosSaida['idSaidaProduto']."' target='_blank' class=\"btn btn-gsdk btn-warning-gsdk cent\"> Recibo</a></td>
                    <td class='cent' style='vertical-align: middle;'><a href=\"alterar-saida-produto?id=".$dadosSaida['idSaidaProduto']."\" class=\"btn btn-gsdk btn-sucess-gsdk cent\"> Alterar</a></td>
                    <td style='vertical-align: middle;'width=\"3%\"><a href=\"#\" class=\"btn btn-gsdk btn-danger-gsdk cent\" onclick=\"excluir(".$dadosSaida['idSaidaProduto'].")\"> Excluir</a></td>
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
                  for($i = $pagina_atual - 4, $limiteDeLinks = $i + 7; $i <= $limiteDeLinks; $i++){
                    if($i < 1){
                      $i = 1;
                      $limiteDeLinks = 8;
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
      </div>
    <?php } ?>
  </section>

</div>
<?php @include_once("rodape.php"); ?>
</div>


<script src="../js/jquery.slimscroll.min.js"></script>
<script src="../js/fastclick.js"></script>
<script src="../js/adminlte.min.js"></script>
<script src="../js/demo.js"></script>

<div id="view-modal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog"> 
    <div class="modal-content"> 
      <div class="modal-header mr-auto ml-auto"> 
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true" style="position: absolute; right: 2rem;">×</button> 
        <h4 class="modal-title">Informações da Saída</h4> 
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
        url: 'GetInfo.php',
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
</body>
</html>