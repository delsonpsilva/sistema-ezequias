<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);

$idUser = $_SESSION['idUsuario'];
$conn = new ManipulaDados();

function Mask($mask, $str){
  $str = str_replace(" ", "", $str);
  for($i=0; $i<strlen($str);$i++){
    $mask[strpos($mask, "#")] = $str[$i];
  }
  return $mask;
}

$cont = 1;
$pagina_atual = isset($_REQUEST['pagina']) ? $_REQUEST['pagina'] : 1;

$resultadosPorPagina = 50;
$proximaPagina = ($pagina_atual * $resultadosPorPagina) - $resultadosPorPagina;

$num_registros = 50;
$inicio = ($pagina_atual-1) * $num_registros;
$categoria = new ManipulaDados();
$categoria->setTable("tb_ocorrencia INNER JOIN tb_membro ON(idMembro = oc_idMembro)");
$categoria->setFields("*");
$total = $categoria->getDados("ORDER BY idOcorrencia DESC");
if($pagina_atual <= 0){
  $pg_invalida = 1;
} else {
  $qrOcorrencia = $categoria->getDados("ORDER BY idOcorrencia DESC LIMIT $inicio,$num_registros");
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
  <title>Lista de Ocorrências - @@IGREJA_NOME_CURTO@@</title>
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

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
     <section class="content-header" style="padding-top: 0;">
      <div class="row">
        <div class="col-lg-12">
          <h3>Lista de Ocorrências <a class="btn btn-default pull-right" href="cadastrar-ocorrencia"><span class="fa fa-plus-circle" aria-hidden="true"></span> Novo</a></h3>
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
                      <input type="text" name="pesquisa" id="pesquisa" required class="form-control input-md" id="inputSuccess" placeholder="Digite o Código, Nome ou CPF do membro que você procura">
                    </div>
                    <div class="col-md-2 col-xs-3 col-sm-3 cent">
                      <button class="btn btn-info btn-block" type="submit" id="buscaMembro"><span class="glyphicon glyphicon-search" aria-hidden="true"></span></button>
                    </div>
                  </div>
                </form>
                <script src="../js/buscaMembro.js"></script>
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
              <div id="msg" class="alert alert-<?=$tipoAlert?>"><b><?=str_replace(array("&lt;br&gt;","&lt;br /&gt;","&lt;b&gt;","&lt;/b&gt;"),array("<br>","<br>","<b>","</b>"),htmlspecialchars(base64_decode($_GET["msg"]),ENT_QUOTES,"UTF-8"))?></b></div>
            <?php } ?>
            <div class="box box-info">
              <div class="box-body table-responsive">
                <table class="table table-condensed table-striped table-bordered table-hover">
                 <thead>
                  <tr>
                    <th>#</th>
                    <th width="50%">Nome</th>
                    <th class="cent">Título</th>
                    <th class="cent">Data</th>
                    <th class="cent" colspan="2" width="15%">Opções</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                  while($result = mysql_fetch_assoc($qrOcorrencia)){
                    echo "<tr>
                    <td style='vertical-align: middle;'>".$cont."</td>
                    <td style='vertical-align: middle;'>".$result['mem_nome']."</td>
                    <td style='vertical-align: middle;'>".$result['oc_titulo']."</td>
                    <td style='vertical-align: middle;'>".date('d/m/Y', strtotime($result['oc_data']))."</td>
                    <td class='cent' style='vertical-align: middle;' width='8%'><a href=\"ver-ocorrencia?id=".$result['idOcorrencia']."\" class=\"btn btn-gsdk btn-primary-gsdk cent\"> Ver</a></td>
                    <td class='cent' style='vertical-align: middle;' width='8%'><a href=\"alterar-ocorrencia?id=".$result['idOcorrencia']."\" class=\"btn btn-gsdk btn-default-gsdk cent\"> Alterar</a></td>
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
