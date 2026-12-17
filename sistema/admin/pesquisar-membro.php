<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);

$idUser = $_SESSION['idUsuario'];
$pesquisa = $_GET['pesquisa'];
$conn = new ManipulaDados();

function Mask($mask, $str){
  $str = str_replace(" ", "", $str);
  for($i=0; $i<strlen($str);$i++){
    $mask[strpos($mask, "#")] = $str[$i];
  }
  return $mask;
}

$arrayCong = array();
$conn->setTable("tb_congregacao");
$conn->setFields("*");
$qrCong = $conn->getDados("");
while ($result = mysql_fetch_assoc($qrCong)) {
  $arrayCong += [$result['idCongregacao'] => $result['cong_nome']];
}

$conn->setTable("tb_membro LEFT JOIN tb_complemento ON(idMembro = comp_idMembro)");
$conn->setFields("*");
$qrMembros = $conn->getDados("WHERE mem_nome LIKE '%$pesquisa%' OR mem_cpf LIKE '%$pesquisa%' OR idMembro LIKE '%$pesquisa%' ORDER BY mem_nome ASC");

$cont = 1;
$totalResult = mysql_num_rows($qrMembros);

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Pesquisar Membros - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/jquery.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
     <section class="content-header" style="padding-top: 0;">
      <div class="row">
        <div class="col-lg-12">
          <h3>Pesquisar Membros <a class="btn btn-default pull-right" href="cadastrar-membro"><span class="fa fa-plus-circle" aria-hidden="true"></span> Novo</a></h3>
        </div>
      </div>
    </section>
    <section class="content">
      <div class="row clearfix">
        <div class="col-lg-12">
          <div class="box box-alert">
            <div class="box-body">
              <form class="form-horizontal">
                <div class="form-group">
                  <label for="pesquisa" class="col-md-2 col-xs-2 control-label">Pesquisar</label>
                  <div class="col-md-8 col-xs-7">
                    <input type="text" name="pesquisa" id="pesquisa" required class="form-control input-md" id="inputSuccess" placeholder="Digite o Código, Nome ou CPF do membro que você procura">
                  </div>
                  <div class="col-md-2 col-xs-3 cent">
                    <button class="col-md-6 col-xs-6 btn btn-info" type="submit" id="buscaMembro"><span class="glyphicon glyphicon-search" aria-hidden="true"></span></button>
                  </div>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-md-12" style="margin-top: -2rem;">
          <h5><b>Total de Resultados: </b> <?=$totalResult?></h5>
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
                  <th>Código</th>
                  <th>Nome</th>
                  <th class="cent">CPF</th>
                  <th class="cent">Telefone</th>
                  <th class="cent">Congregação</th>
                  <th class="cent" colspan="3" width="15%">Opções</th>
                </tr>
              </thead>
              <tbody>
                <?php
                while($dadosMembro = mysql_fetch_assoc($qrMembros)){
                  if($dadosMembro['mem_cpf']!='0'){
                    $cpfMembro = Mask("###.###.###-##", $dadosMembro['mem_cpf']);
                  }else{
                    $cpfMembro="Não Cadastrado";
                  }
                  $telMembro = $dadosMembro['mem_telefone'];
                  if($telMembro!='0' AND $telMembro != ''){
                    if(strlen($telMembro)==11){
                      $telefoneMembro = Mask("(##) # ####-####", $telMembro);
                    }elseif(strlen($telMembro)==10){
                      $telefoneMembro = Mask("(##) ####-####", $telMembro);
                    }elseif(strlen($telMembro)==9){
                      $telefoneMembro = Mask("# ####-####", $telMembro);
                    }elseif(strlen($telMembro)==8){
                      $telefoneMembro = Mask("####-####", $telMembro);
                    }elseif(strlen($telMembro)>11){
                      $telefoneMembro = $telMembro;
                    }else{
                      $telefoneMembro ="Não Cadastrado";
                    }
                  }else{
                    $telefoneMembro ="Não Cadastrado";
                  }
                  echo "<tr>
                  <td style='vertical-align: middle;'>".$cont."</td>
                  <td style='vertical-align: middle;'>".$dadosMembro['idMembro']."</td>
                  <td style='vertical-align: middle;'>".$dadosMembro['mem_nome']."</td>
                  <td class='cent' style='vertical-align: middle;'>".$cpfMembro."</td>
                  <td class='cent' style='vertical-align: middle;'>".$telefoneMembro."</td>
                  <td class='cent' style='vertical-align: middle;'>".$arrayCong[$dadosMembro['comp_congregacao']]."</td>
                  <td class='cent' style='vertical-align: middle;' width='8%'><a href=\"ver-membro?codigo_membro=".$dadosMembro['idMembro']."\" class=\"btn btn-gsdk btn-primary-gsdk cent\"> Ver</a></td>
                  <td class='cent' style='vertical-align: middle;' width='8%'><a href='FichaCadastral?codigo_membro=".$dadosMembro['idMembro']."' class='btn btn-gsdk btn-success-gsdk cent' target='_blank'> Ficha</a></td>
                  <td class='cent' style='vertical-align: middle;' width='8%'><a href=\"alterar-membro?codigo_membro=".$dadosMembro['idMembro']."\" class=\"btn btn-gsdk btn-default-gsdk cent\"> Alterar</a></td>
                  <td class='cent' style='vertical-align: middle;' width='8%'><a href=\"ExcluirMembro?id=".$dadosMembro['idMembro']."\" class=\"btn btn-gsdk btn-danger-gsdk cent\"> Excluir</a></td>
                  </tr>";
                  $cont++;
                } ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>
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