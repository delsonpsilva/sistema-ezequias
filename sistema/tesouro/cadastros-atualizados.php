<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(4);

$idUser = $_SESSION['idUsuario'];
$conn = new ManipulaDados();

$idCong = $_SESSION["congregacao"];

$arrayStatus = array();
$conn->setTable("tb_status");
$conn->setFields("*");
$qrCaixas = $conn->getDados("ORDER BY idStatus ASC");
while ($caixas = mysql_fetch_assoc($qrCaixas)) {
  $arrayStatus += [$caixas['idStatus'] => $caixas['status_valor']];
}

function Mask($mask, $str){
  $str = str_replace(" ", "", $str);
  for($i=0; $i<strlen($str);$i++){
    $mask[strpos($mask, "#")] = $str[$i];
  }
  return $mask;
}

$cont = 1;
$pagina_atual = isset($_REQUEST['pagina']) ? $_REQUEST['pagina'] : 1;

$resultadosPorPagina = 30;
$proximaPagina = ($pagina_atual * $resultadosPorPagina) - $resultadosPorPagina;

$where = 'WHERE MONTH(mem_last_update) >= 1 AND mem_status = 1 AND comp_congregacao = '.$idCong;

$num_registros = 30;
$inicio = ($pagina_atual-1) * $num_registros;
$categoria = new ManipulaDados();
$categoria->setTable("tb_membro INNER JOIN tb_complemento ON(idMembro = comp_idMembro)");
$categoria->setFields("mem_nome, mem_foto, idMembro, mem_status");
$total = $categoria->getDados("$where ORDER BY mem_nome ASC");
if($pagina_atual <= 0){
  $pg_invalida = 1;
} else {
  $qrCategoria = $categoria->getDados("$where ORDER BY mem_nome ASC LIMIT $inicio,$num_registros");
}
$totalMembros = mysql_num_rows($total);
$x = $totalMembros%30;
$qtd_pg = (int)$totalMembros/30;
if($x > 0){
  $qtd_pg +=1;
}

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Lista de Cadastros Atualizados - @@IGREJA_NOME_CURTO@@</title>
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
          <h3>Lista de Cadastros Atualizados</h3>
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
        <div class="row">
          <section class="col-lg-12">
            <?php echo @base64_decode($_GET["msg"]);?>
            <div class="box box-info">
              <div class="box-body">
                <div class="row">
                  <?php
                  while($dadosMembro = mysql_fetch_assoc($qrCategoria)){
                    echo "<div class='col-md-4 cent' style='height: 300px'>
                    <img src='../".$dadosMembro['mem_foto']."' class='img-thumbnail' style='max-height: 200px'>
                    <p class='cent'> <a href='alterar-membro?codigo_membro=".$dadosMembro['idMembro']."' target='_blank'>".$dadosMembro['mem_nome']."</a></p>
                    <p class='cent'>".$arrayStatus[$dadosMembro['mem_status']]."</p>
                    </div>";
                  } ?>
                </div>
              </div>
              <?php if($totalMembros>$num_registros){
                $num_paginas = (int)($totalMembros / $num_registros);
                $num_paginas = ($totalMembros % $num_registros == 0) ? $num_paginas : $num_paginas + 1;
                $ant = ($pagina_atual==1) ? 'class="disabled"':'';
                $prox = ($pagina_atual==$num_paginas)? 'class="disabled"':'';
                ?>
                <div class="box-footer">
                  <ul class="pagination pagination-sm no-margin pull-right">
                    <li>
                      <a href="?cong=<?=$idCong?>&pagina=1" aria-label="Primeira Página">
                        <i class="fa fa-angle-double-left" aria-hidden="true"></i>
                      </a>
                    </li>
                    <li <?=$ant?> >
                      <a href="?cong=<?=$idCong?>&pagina=<?=$pagina_atual-1?>" aria-label="Anterior">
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
                        $i = $limiteDeLinks - 10;
                      }
                      if($i < 1){
                        $i = 1;
                        $limiteDeLinks = $num_paginas;
                      }
                      $act = ($i == $pagina_atual)? 'class="active"':'';
                      echo '<li '.$act.'><a href="?cong='.$idCong.'&pagina='.$i.'">'.$i.' </a></li>';
                    }

                    ?>
                    <li <?=$prox?> >
                      <a href="?cong=<?=$idCong?>&pagina=<?=$pagina_atual+1?>" aria-label="Próxima">
                        <i class="fa fa-angle-right" aria-hidden="true"></i>
                      </a>
                    </li>
                    <li>
                      <a href="?cong=<?=$idCong?>&pagina=<?=$num_paginas?>" aria-label="Última Página">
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
