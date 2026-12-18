<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
include_once("conf.php");
session_start();
verifica();
testeNivel(6);
$idUser = $_SESSION['idUsuario'];
$idCaixa = ID_CAIXA;
// missoes da congregacao enxerga so o movimento dela; a da sede ve o caixa inteiro
@include_once __DIR__ . '/../_tema/escopo.php';
$ezE = function_exists('ez_escopo_cong') ? ez_escopo_cong('ent') : '';
$ezS = function_exists('ez_escopo_cong') ? ez_escopo_cong('sai') : '';
$conn = new ManipulaDados();

$cont = 1;
$pagina_atual = isset($_REQUEST['pagina']) ? $_REQUEST['pagina'] : 1;

$resultadosPorPagina = 50;
$proximaPagina = ($pagina_atual * $resultadosPorPagina) - $resultadosPorPagina;

$num_registros = 50;
$inicio = ($pagina_atual-1) * $num_registros;
$conn->setTable("tb_entrada INNER JOIN tb_tipo_caixa ON(idCaixa = ent_idCaixa)");
$conn->setFields("*");
$total = $conn->getDados("WHERE ent_idCaixa = $idCaixa $ezE ORDER BY idEntrada DESC");
if($pagina_atual <= 0){
  $pg_invalida = 1;
} else {
  $qrEntrada = $conn->getDados("WHERE ent_idCaixa = $idCaixa $ezE ORDER BY idEntrada DESC LIMIT $inicio,$num_registros");
}
$totalInscritos = mysql_num_rows($total);
$x = $totalInscritos%50;
$qtd_pg = (int)$totalInscritos/50;
if($x > 0){
  $qtd_pg +=1;
}

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Lista de Entradas - @@IGREJA_NOME_CURTO@@</title>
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

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
     <section class="content-header" style="padding-top: 0;">
      <div class="row">
        <div class="col-lg-12">
          <h3>Lista de Entradas <a class="btn btn-default pull-right" href="cadastrar-entrada"><span class="fa fa-plus-circle" aria-hidden="true"></span> Nova</a></h3>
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
                    <input type="text" name="pesquisa" id="pesquisa" required class="form-control input-md" id="inputSuccess" placeholder="Digite o nome do contribuinte">
                  </div>
                  <div class="col-md-2 col-xs-3 col-sm-3 cent">
                    <button class="btn btn-info btn-block" type="submit" id="buscaEntrada"><span class="glyphicon glyphicon-search" aria-hidden="true"></span></button>
                  </div>
                </div>
              </form>
              <script src="../js/buscaEntrada.js"></script>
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
          <?php echo @base64_decode($_GET["msg"]);?>
          <div class="box box-info">
            <div class="box-body table-responsive">
              <table class="table table-condensed table-striped table-bordered">
               <thead>
                <tr>
                  <th>#</th>
                  <th class="cent" width="10%">Controle</th>
                  <th width="40%">Contribuinte</th>
                  <th width="20%" class="cent">Operação</th>
                  <th width="15%" class="cent">Caixa</th>
                  <th class="cent">Valor</th>
                  <th class="cent">Data</th>
                  <th class="cent">Cupom / Corrigir</th>
                </tr>
              </thead>
              <tbody>
                <?php
                while($dadosEntrada = mysql_fetch_assoc($qrEntrada)){
                  $idOperacao = $dadosEntrada['ent_idOperacao'];
                  $conn->setTable("tb_codigo_entrada");
                  $conn->setFields("codE_descricao");
                  $qrCodE = $conn->getDados("WHERE codE_numero = $idOperacao");
                  $dadosOP = mysql_fetch_assoc($qrCodE);
                  echo "<tr>
                  <td class='cent' style='vertical-align: middle;'>".$cont."</td>
                  <td class='cent' style='vertical-align: middle;'>".str_pad($dadosEntrada['idEntrada'],4,"0",STR_PAD_LEFT)."</td>
                  <td style='vertical-align: middle;'>".$dadosEntrada['ent_nomeContribuinte']."</td>
                  <td style='vertical-align: middle;'>".$dadosOP['codE_descricao']."</td>
                  <td style='vertical-align: middle;' class='cent'>".$dadosEntrada['caixa_nome']."</td>
                  <td class='cent' style='vertical-align: middle;'>".number_format($dadosEntrada['ent_valor'], 2, ',', '.')."</td>
                  <td class='cent' style='vertical-align: middle;'>".date("d/m/Y", strtotime($dadosEntrada['ent_data']))."</td>
                  <td class='cent' style='vertical-align: middle;'><a class='btn btn-warning btn-xs' title='Imprimir cupom' target='_blank' href='GerarCupom?idOperacao=".(int)$dadosEntrada['idEntrada']."&tipo=1'><i class='fa fa-print'></i></a> <a class='btn btn-default btn-xs' title='Corrigir ou excluir (com aprovação do pastor)' href='/commom/alteracao.php?t=e&id=".(int)$dadosEntrada['idEntrada']."&volta=missoes-e'><i class='fa fa-pencil'></i></a></td><!--ALT-1910-->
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

<script src="../js/jquery.slimscroll.min.js"></script>
<script src="../js/fastclick.js"></script>
<script src="../js/adminlte.min.js"></script>
<script src="../js/demo.js"></script>
</body>
</html>
