<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
@include_once("../bd/ManipulaDados.php");

$idUser = $_SESSION['idUsuario'];

$conn = new ManipulaDados();

//array select anos, a partir do ano de implantação
$arrayAno = array();
$i = 2024;
$anoAtual = date('Y');
while($i <= $anoAtual) {
  $arrayAno[] = $i;
  $i++;
}

//select categorias de saída
$arrayCategoriaSaida = array();
$conn->setTable("tb_categoria_codigo");
$conn->setFields("*");
$qrCategorias = $conn->getDados("ORDER BY cat_nome ASC");
while($row = mysql_fetch_assoc($qrCategorias)) {
  $arrayCategoriaSaida[] = array(
    'idCategoria' => $row['idCategoria'],
    'cat_nome'	=> $row['cat_nome'],
  );
}

//select categorias de entrada
$arrayCategoriaEntrada = array();
$conn->setTable("tb_codigo_entrada");
$conn->setFields("*");
$qrCodE = $conn->getDados("ORDER BY codE_descricao ASC");
while($row = mysql_fetch_assoc($qrCodE)) {
  $arrayCategoriaEntrada[] = array(
    'codE_numero' => $row['codE_numero'],
    'codE_descricao'	=> $row['codE_descricao'],
  );
}

//select congregações
$arrayCongregacoes = array();
$conn->setTable("tb_congregacao");
$conn->setFields("*");
$qrCong = $conn->getDados("ORDER BY cong_nome ASC");
while ($row = mysql_fetch_assoc($qrCong)) {
  $arrayCongregacoes[] = array(
    'idCongregacao'=>$row['idCongregacao'],
    'cong_nome'=>$row['cong_nome'],
  );
}
//select caixas
$arrayCaixa = array();
$conn->setTable("tb_tipo_caixa");
$conn->setFields("*");
$qrCaixas = $conn->getDados("WHERE caixa_status = 1 ORDER BY idCaixa ASC");
while ($caixas = mysql_fetch_assoc($qrCaixas)) {
  $arrayCaixa += [$caixas['idCaixa'] => $caixas['caixa_nome']];
}

$arrayStatusMembro = array();
$conn->setTable("tb_status");
$conn->setFields("*");
$qrStatus = $conn->getDados("ORDER BY idStatus ASC");
while ($row = mysql_fetch_assoc($qrStatus)) {
  $arrayStatusMembro += [$row['idStatus'] => $row['status_valor']];
}


?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Relatórios - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/bootstrap-datepicker.css" >

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/jquery.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script type="text/javascript" src="../js/bootstrap-datepicker.js"></script>
  <script type="text/javascript">
    $(document).ready(function() {
      $('.carregando').hide();
    });
    $(function(){
      $('#categoriaCod').change(function(){
        if($(this).val()) {
          $('#categoriaOp').hide();
          $('.carregando').show();
          $.getJSON('BuscarCategoriaRelatorio.php?search=',{idCategoria: $(this).val(), ajax: 'true'}, function(j){
            var options = '<option value=""></option>';	
            for (var i = 0; i < j.length; i++) {
              options += '<option value="' + j[i].codS_numero + '">' + j[i].codS_descricao + '</option>';
            }	
            $('#categoriaOp').html(options).show();
            $('.carregando').hide();
          });
        } else {
          $('#categoriaOp').html('<option value="">-- Escolha uma categoria --</option>');
        }
      });
    });
  </script>

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("MenuAlt.php"); ?>
    <div class="content-wrapper">
      <section class="content-header">
        <h1>Relatórios</h1>
      </section>

      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <div class="box-body">

                <div class="col-md-4 col-xs-6 cent">
                  <a href="#" data-toggle="modal" data-target="#modalDizimistas">
                    <span class="fa-stack fa-5x">
                      <i class="fa fa-circle fa-stack-2x color-serv"></i>
                      <i class="fa fa-usd  fa-stack-1x fa-inverse"></i>
                    </span>
                  </a>
                  <h4> Dizimistas </h4>
                </div>


                <div class="col-md-4 col-xs-6 cent">
                  <a href="#" data-toggle="modal" data-target="#modalReceitas">
                    <span class="fa-stack fa-5x">
                      <i class="fa fa-circle fa-stack-2x color-serv"></i>
                      <i class="fa fa-plus-circle  fa-stack-1x fa-inverse"></i>
                    </span>
                  </a>
                  <h4> Receitas </h4>
                </div>

                <div class="col-md-4 col-xs-6 cent">
                  <a href="#" data-toggle="modal" data-target="#modalDespesas">
                    <span class="fa-stack fa-5x">
                      <i class="fa fa-circle fa-stack-2x color-serv"></i>
                      <i class="fa fa-minus-circle  fa-stack-1x fa-inverse"></i>
                    </span>
                  </a>
                  <h4> Despesas </h4>
                </div>

                <div class="col-md-4 col-xs-6">
                  <div class="cent">
                    <a href="#" data-toggle="modal" data-target="#modalGeral">
                      <span class="fa-stack fa-5x">
                        <i class="fa fa-circle fa-stack-2x color-serv"></i>
                        <i class="fa fa-list fa-stack-1x fa-inverse"></i>
                      </span>
                    </a>
                    <h4> Geral </h4>
                  </div>
                </div>

                <div class="col-md-4 col-xs-6">
                  <div class="cent">
                    <a href="#" data-toggle="modal" data-target="#modalResumo">
                      <span class="fa-stack fa-5x">
                        <i class="fa fa-circle fa-stack-2x color-serv"></i>
                        <i class="fa fa-bars fa-stack-1x fa-inverse"></i>
                      </span>
                    </a>
                    <h4> Resumo </h4>
                  </div>
                </div>

                <div class="col-md-4 col-xs-6 cent">
                  <a href="#" data-toggle="modal" data-target="#modalContribuintes">
                    <span class="fa-stack fa-5x">
                      <i class="fa fa-circle fa-stack-2x color-serv"></i>
                      <i class="fa fa-money  fa-stack-1x fa-inverse"></i>
                    </span>
                  </a>
                  <h4> Contribuições </h4>
                </div>

                <div class="col-md-4 col-xs-6 cent">
                  <a href="#" data-toggle="modal" data-target="#modalCongregacoes">
                    <span class="fa-stack fa-5x">
                      <i class="fa fa-circle fa-stack-2x color-serv"></i>
                      <i class="fa fa-institution fa-stack-1x fa-inverse"></i>
                    </span>
                  </a>
                  <h4> Receitas por Congregação </h4>
                </div>

                <div class="col-md-4 col-xs-6">
                  <div class="cent">
                    <a href="#" data-toggle="modal" data-target="#modalMembros">
                      <span class="fa-stack fa-5x">
                        <i class="fa fa-circle fa-stack-2x color-serv"></i>
                        <i class="fa fa-users fa-stack-1x fa-inverse"></i>
                      </span>
                    </a>
                    <h4> Membros </h4>
                  </div>
                </div>

                <div class="col-md-4 col-xs-6">
                  <div class="cent">
                    <a href="#" data-toggle="modal" data-target="#modalAniversariantes">
                      <span class="fa-stack fa-5x">
                        <i class="fa fa-circle fa-stack-2x color-serv"></i>
                        <i class="fa fa-gift fa-stack-1x fa-inverse"></i>
                      </span>
                    </a>
                    <h4> Aniversariantes </h4>
                  </div>
                </div>

                <div class="col-md-4 col-xs-6">
                  <div class="cent">
                    <a href="#" data-toggle="modal" data-target="#modalMebrosCong">
                      <span class="fa-stack fa-5x">
                        <i class="fa fa-circle fa-stack-2x color-serv"></i>
                        <i class="fa fa-users fa-stack-1x fa-inverse"></i>
                      </span>
                    </a>
                    <h4> Membros por Congregação </h4>
                  </div>
                </div>

                <div class="col-md-4 col-xs-6">
                  <div class="cent">
                    <a href="#" data-toggle="modal" data-target="#modalObreiros">
                      <span class="fa-stack fa-5x">
                        <i class="fa fa-circle fa-stack-2x color-serv"></i>
                        <i class="fa fa-male fa-stack-1x fa-inverse"></i>
                      </span>
                    </a>
                    <h4> Obreiros </h4>
                  </div>
                </div>

              </div>
            </div>
          </section>
        </div>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>

    <div class="modal fade" id="modalDespesas" tabindex="-1">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title" id="myModalLabel">Relatório de Despesas</h4>
          </div>
          <div class="modal-body">
            <form class="form-horizontal" action="RelatorioDespesas" method="POST" target="_blank">
              <div class="form-group">
                <label class="col-md-3 control-label" for="mesReferencia">Mês Referência</label>
                <div class="col-md-4">
                  <select class="form-control" name="mesReferencia" required>
                    <option value="0"></option>
                    <option value="1">Janeiro</option>
                    <option value="2">Fevereiro</option>
                    <option value="3">Março</option>
                    <option value="4">Abril</option>
                    <option value="5">Maio</option>
                    <option value="6">Junho</option>
                    <option value="7">Julho</option>
                    <option value="8">Agosto</option>
                    <option value="9">Setembro</option>
                    <option value="10">Outubro</option>
                    <option value="11">Novembro</option>
                    <option value="12">Dezembro</option>
                  </select> 
                </div>
                <label class="col-md-1 control-label" for="ano">Ano</label>
                <div class="col-md-3">
                  <select class="form-control" name="ano">
                    <option value=""></option>
                    <?php
                    foreach ($arrayAno as $value){
                      echo '<option value="'.$value.'">'.$value.'</option>';
                    }
                    ?>
                  </select> 
                </div>
              </div>
              <div class="form-group">
                <label class="col-md-3 control-label" for="categoriaCod">Categoria</label>
                <div class="col-md-8">
                  <select class="form-control" name="categoriaCod" id="categoriaCod">
                    <option value=""></option>
                    <?php
                    foreach ($arrayCategoriaSaida as $value){
                      echo '<option value="'.$value['idCategoria'].'">'.$value['cat_nome'].'</option>';
                    }
                    ?>
                  </select> 
                </div>
              </div>
              <div class="form-group">
                <label class="col-md-3 control-label" for="categoriaOp">Operação</label>
                <div class="col-md-8">
                  <span class="carregando">Aguarde, carregando...</span>
                </div>
                <div class="col-md-8">
                  <select class="form-control" name="categoriaOp" id="categoriaOp">
                    <option value=""></option>
                  </select> 
                </div>
              </div>
              <div class="form-group">
                <label class="col-md-3 control-label" for="congregacao">Congregação</label>
                <div class="col-md-4">
                  <select name="congregacao" id="congregacao" class="form-control input-md">
                    <option value="0">Todas</option>
                    <?php
                    foreach ($arrayCongregacoes as $value){
                      echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                    }
                    ?>
                  </select>
                </div>
                <label class="col-md-1 control-label" for="caixa">Caixa</label>
                <div class="col-md-3">
                  <select name="caixa" id="caixa" class="form-control input-md">
                    <option value="0">Todos</option>
                    <?php
                    foreach ($arrayCaixa as $key => $value){
                      echo '<option value="'.$key.'">'.$value.'</option>';
                    }
                    ?>
                  </select>
                </div>
              </div>
              <div class="form-group">
                <label class="col-md-2 control-label" for="btn-salvar"></label>
                <div class="col-md-9">
                  <button type="submit" id="btn-salvar" name="btn-salvar" class="btn btn-primary pull-right"> Enviar </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="modal fade" id="modalReceitas" tabindex="-1">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title" id="myModalLabel">Relatório de Receitas</h4>
          </div>
          <div class="modal-body">
            <form class="form-horizontal" action="RelatorioReceitas" method="POST" target="_blank">
              <div class="form-group">
                <label class="col-md-3 control-label" for="mesReferencia">Mês Referência</label>
                <div class="col-md-4">
                  <select class="form-control" name="mesReferencia" required>
                    <option value="0"></option>
                    <option value="1">Janeiro</option>
                    <option value="2">Fevereiro</option>
                    <option value="3">Março</option>
                    <option value="4">Abril</option>
                    <option value="5">Maio</option>
                    <option value="6">Junho</option>
                    <option value="7">Julho</option>
                    <option value="8">Agosto</option>
                    <option value="9">Setembro</option>
                    <option value="10">Outubro</option>
                    <option value="11">Novembro</option>
                    <option value="12">Dezembro</option>
                  </select> 
                </div>
                <label class="col-md-1 control-label" for="ano">Ano</label>
                <div class="col-md-3">
                  <select class="form-control" name="ano">
                    <option value=""></option>
                    <?php
                    foreach ($arrayAno as $value){
                      echo '<option value="'.$value.'">'.$value.'</option>';
                    }
                    ?>
                  </select> 
                </div>
              </div>
              <div class="form-group">
                <label class="col-md-3 control-label" for="categoriaCod">Categoria</label>
                <div class="col-md-8">
                  <select class="form-control" name="categoriaCod" id="categoriaCod">
                    <option value=""></option>
                    <?php
                    foreach ($arrayCategoriaEntrada as $value){
                      echo '<option value="'.$value['codE_numero'].'">'.$value['codE_descricao'].'</option>';
                    }
                    ?>
                  </select> 
                </div>
              </div>
              <div class="form-group">
                <label class="col-md-3 control-label" for="congregacao">Congregação</label>
                <div class="col-md-4">
                  <select name="congregacao" id="congregacao" class="form-control input-md">
                    <option value="0">Todas</option>
                    <?php
                    foreach ($arrayCongregacoes as $value){
                      echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                    }
                    ?>
                  </select>
                </div>
                <label class="col-md-1 control-label" for="caixa">Caixa</label>
                <div class="col-md-3">
                  <select name="caixa" id="caixa" class="form-control input-md">
                    <option value="0">Todos</option>
                    <?php
                    foreach ($arrayCaixa as $key => $value){
                      echo '<option value="'.$key.'">'.$value.'</option>';
                    }
                    ?>
                  </select>
                </div>
              </div>
              <div class="form-group">
                <label class="col-md-2 control-label" for="btn-salvar"></label>
                <div class="col-md-9">
                  <button type="submit" id="btn-salvar" name="btn-salvar" class="btn btn-primary pull-right"> Enviar </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="modal fade" id="modalContribuintes" tabindex="-1">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title" id="myModalLabel">Relatório de Contribuições</h4>
          </div>
          <div class="modal-body">
            <form class="form-horizontal" action="RelatorioContribuintes" method="POST" target="_blank">
              <div class="form-group">
                <label class="col-md-3 control-label" for="mesReferencia">Mês Referência</label>
                <div class="col-md-4">
                  <select class="form-control" name="mesReferencia" required>
                    <option value="0"></option>
                    <option value="1">Janeiro</option>
                    <option value="2">Fevereiro</option>
                    <option value="3">Março</option>
                    <option value="4">Abril</option>
                    <option value="5">Maio</option>
                    <option value="6">Junho</option>
                    <option value="7">Julho</option>
                    <option value="8">Agosto</option>
                    <option value="9">Setembro</option>
                    <option value="10">Outubro</option>
                    <option value="11">Novembro</option>
                    <option value="12">Dezembro</option>
                  </select> 
                </div>
                <label class="col-md-1 control-label" for="ano">Ano</label>
                <div class="col-md-3">
                  <select class="form-control" name="ano">
                    <option value=""></option>
                    <?php
                    foreach ($arrayAno as $value){
                      echo '<option value="'.$value.'">'.$value.'</option>';
                    }
                    ?>
                  </select> 
                </div>
              </div>
              <div class="form-group">
                <label class="col-md-3 control-label" for="categoriaCod">Categoria</label>
                <div class="col-md-8">
                  <select class="form-control" name="categoriaCod" id="categoriaCod">
                    <option value=""></option>
                    <?php
                    foreach ($arrayCategoriaEntrada as $value){
                      echo '<option value="'.$value['codE_numero'].'">'.$value['codE_descricao'].'</option>';
                    }
                    ?>
                  </select> 
                </div>
              </div>
              <div class="form-group">
                <label class="col-md-3 control-label" for="congregacao">Congregação</label>
                <div class="col-md-4">
                  <select name="congregacao" id="congregacao" class="form-control input-md">
                    <option value="0">Todas</option>
                    <?php
                    foreach ($arrayCongregacoes as $value){
                      echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                    }
                    ?>
                  </select>
                </div>
                <label class="col-md-1 control-label" for="caixa">Caixa</label>
                <div class="col-md-3">
                  <select name="caixa" id="caixa" class="form-control input-md">
                    <option value="0">Todos</option>
                    <?php
                    foreach ($arrayCaixa as $key => $value){
                      echo '<option value="'.$key.'">'.$value.'</option>';
                    }
                    ?>
                  </select>
                </div>
              </div>
              <div class="form-group">
                <label class="col-md-2 control-label" for="btn-salvar"></label>
                <div class="col-md-9">
                  <button type="submit" id="btn-salvar" name="btn-salvar" class="btn btn-primary pull-right"> Enviar </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="modal fade" id="modalDizimistas" tabindex="-1">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title" id="myModalLabel">Relatório de Dizimistas</h4>
          </div>
          <div class="modal-body">
            <form class="form-horizontal" action="RelatorioDizimos" method="POST" target="_blank">
              <div class="form-group">
                <label class="col-md-2 control-label" for="data" style="white-space: nowrap;">Data Inicial</label>
                <div class="col-md-4">
                  <div class="input-group date">
                    <input type="text" name="dataIni" id="dataE" class="form-control input-md" autocomplete="off"> <span class="input-group-addon"><i class="glyphicon glyphicon-th"></i></span>
                  </div>
                </div>
                <label class="col-md-2 control-label" for="data">Data Final</label>
                <div class="col-md-4">
                  <div class="input-group date">
                    <input type="text" name="dataFim" id="dataE" class="form-control input-md" autocomplete="off"> <span class="input-group-addon"><i class="glyphicon glyphicon-th"></i></span>
                  </div>
                </div>
              </div>

              <div class="form-group">
                <label class="col-md-3 control-label" for="mesReferencia">Mês Referência</label>
                <div class="col-md-4">
                  <select class="form-control" name="mesReferencia" required>
                    <option value="0"></option>
                    <option value="1">Janeiro</option>
                    <option value="2">Fevereiro</option>
                    <option value="3">Março</option>
                    <option value="4">Abril</option>
                    <option value="5">Maio</option>
                    <option value="6">Junho</option>
                    <option value="7">Julho</option>
                    <option value="8">Agosto</option>
                    <option value="9">Setembro</option>
                    <option value="10">Outubro</option>
                    <option value="11">Novembro</option>
                    <option value="12">Dezembro</option>
                  </select> 
                </div>
                <label class="col-md-1 control-label" for="ano">Ano</label>
                <div class="col-md-4">
                  <select class="form-control" name="ano">
                    <option value=""></option>
                    <?php
                    foreach ($arrayAno as $value){
                      echo '<option value="'.$value.'">'.$value.'</option>';
                    }
                    ?>
                  </select> 
                </div>
              </div>

              <div class="form-group">
                <label class="col-md-3 control-label" for="congregacao">Congregação</label>
                <div class="col-md-4">
                  <select name="congregacao" id="congregacao" class="form-control input-md">
                    <option value="0">Todas</option>
                    <?php
                    foreach ($arrayCongregacoes as $value){
                      echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                    }
                    ?>
                  </select>
                </div>
              </div>

              <div class="form-group">
                <div class="col-md-12">
                  <button type="submit" id="btn-salvar" name="btn-salvar" class="btn btn-primary pull-right"> Enviar </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
    <div class="modal fade" id="modalGeral" tabindex="-1">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title" id="myModalLabel">Relatório Geral</h4>
          </div>
          <div class="modal-body">
            <form class="form-horizontal" action="RelatorioGeral" method="POST" target="_blank">
              <div class="form-group">
                <label class="col-md-2 control-label" for="data" style="white-space: nowrap;">Data Inicial</label>
                <div class="col-md-4">
                  <div class="input-group date">
                    <input type="text" name="dataIni" id="dataE" class="form-control input-md" autocomplete="off"> <span class="input-group-addon"><i class="glyphicon glyphicon-th"></i></span>
                  </div>
                </div>
                <label class="col-md-2 control-label" for="data">Data Final</label>
                <div class="col-md-4">
                  <div class="input-group date">
                    <input type="text" name="dataFim" id="dataE" class="form-control input-md" autocomplete="off"> <span class="input-group-addon"><i class="glyphicon glyphicon-th"></i></span>
                  </div>
                </div>
              </div>

              <div class="form-group">
                <label class="col-md-3 control-label" for="mesReferencia">Mês Referência</label>
                <div class="col-md-4">
                  <select class="form-control" name="mesReferencia" required>
                    <option value="0"></option>
                    <option value="1">Janeiro</option>
                    <option value="2">Fevereiro</option>
                    <option value="3">Março</option>
                    <option value="4">Abril</option>
                    <option value="5">Maio</option>
                    <option value="6">Junho</option>
                    <option value="7">Julho</option>
                    <option value="8">Agosto</option>
                    <option value="9">Setembro</option>
                    <option value="10">Outubro</option>
                    <option value="11">Novembro</option>
                    <option value="12">Dezembro</option>
                  </select> 
                </div>
                <label class="col-md-1 control-label" for="ano">Ano</label>
                <div class="col-md-4">
                  <select class="form-control" name="ano">
                    <option value=""></option>
                    <?php
                    foreach ($arrayAno as $value){
                      echo '<option value="'.$value.'">'.$value.'</option>';
                    }
                    ?>
                  </select> 
                </div>
              </div>

              <div class="form-group">
                <label class="col-md-3 control-label" for="congregacao">Congregação</label>
                <div class="col-md-4">
                  <select name="congregacao" id="congregacao" class="form-control input-md">
                    <option value="0">Todas</option>
                    <?php
                    foreach ($arrayCongregacoes as $value){
                      echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                    }
                    ?>
                  </select>
                </div>
                <label class="col-md-1 control-label" for="caixa">Caixa</label>
                <div class="col-md-4">
                  <select name="caixa" id="caixa" class="form-control input-md">
                    <option value="0">Todos</option>
                    <?php
                    foreach ($arrayCaixa as $key => $value){
                      echo '<option value="'.$key.'">'.$value.'</option>';
                    }
                    ?>
                  </select>
                </div>
              </div>

              <div class="form-group">
                <div class="col-md-12">
                  <button type="submit" id="btn-salvar" name="btn-salvar" class="btn btn-primary pull-right"> Enviar </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
    <div class="modal fade" id="modalResumo" tabindex="-1">
      <div class="modal-dialog" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title" id="myModalLabel">Relatório Resumo</h4>
          </div>
          <div class="modal-body">
            <form class="form-horizontal" action="RelatorioResumo" method="POST" target="_blank">
              <div class="form-group">
                <label class="col-md-2 control-label" for="data" style="white-space: nowrap;">Data Inicial</label>
                <div class="col-md-4">
                  <div class="input-group date">
                    <input type="text" name="dataIni" id="dataE" class="form-control input-md" autocomplete="off"> <span class="input-group-addon"><i class="glyphicon glyphicon-th"></i></span>
                  </div>
                </div>
                <label class="col-md-2 control-label" for="data">Data Final</label>
                <div class="col-md-4">
                  <div class="input-group date">
                    <input type="text" name="dataFim" id="dataE" class="form-control input-md" autocomplete="off"> <span class="input-group-addon"><i class="glyphicon glyphicon-th"></i></span>
                  </div>
                </div>
              </div>

              <div class="form-group">
                <label class="col-md-3 control-label" for="mesReferencia">Mês Referência</label>
                <div class="col-md-4">
                  <select class="form-control" name="mesReferencia">
                    <option value=""></option>
                    <option value="1">Janeiro</option>
                    <option value="2">Fevereiro</option>
                    <option value="3">Março</option>
                    <option value="4">Abril</option>
                    <option value="5">Maio</option>
                    <option value="6">Junho</option>
                    <option value="7">Julho</option>
                    <option value="8">Agosto</option>
                    <option value="9">Setembro</option>
                    <option value="10">Outubro</option>
                    <option value="11">Novembro</option>
                    <option value="12">Dezembro</option>
                  </select> 
                </div>
                <label class="col-md-1 control-label" for="ano">Ano</label>
                <div class="col-md-4">
                  <select class="form-control" name="ano">
                    <option value=""></option>
                    <?php
                    foreach ($arrayAno as $value){
                      echo '<option value="'.$value.'">'.$value.'</option>';
                    }
                    ?>
                  </select> 
                </div>
              </div>

              <div class="form-group">
                <label class="col-md-3 control-label" for="congregacao">Congregação</label>
                <div class="col-md-4">
                  <select name="congregacao" id="congregacao" class="form-control input-md">
                    <option value="0">Todas</option>
                    <?php
                    foreach ($arrayCongregacoes as $value){
                      echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                    }
                    ?>
                  </select>
                </div>
                <label class="col-md-1 control-label" for="caixa">Caixa</label>
                <div class="col-md-3">
                  <select name="caixa" id="caixa" class="form-control input-md">
                    <option value="0">Todos</option>
                    <?php
                    foreach ($arrayCaixa as $key => $value){
                      echo '<option value="'.$key.'">'.$value.'</option>';
                    }
                    ?>
                  </select>
                </div>
              </div>

              <div class="form-group">
                <div class="col-md-12">
                  <button type="submit" id="btn-salvar" name="btn-salvar" class="btn btn-primary pull-right"> Enviar </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="modalMembros" tabindex="-1" role="dialog" aria-labelledby="modalMembros">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="myModalLabel">Relatório de Membros</h4>
        </div>
        <div class="modal-body">
          <form class="form-horizontal" action="RelatorioMembros" method="POST" target="_blank">
            <div class="form-group">
              <label class="col-md-3 control-label" for="congregacao">Congregação</label>
              <div class="col-md-7">
                <select name="congregacao" id="congregacao" class="form-control input-md">
                  <option value="0">Todas</option>
                  <?php
                  foreach ($arrayCongregacoes as $value){
                    echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                  }
                  ?>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label class="col-md-3 control-label" for="sexo">Sexo</label>
              <div class="col-md-7"> 
                <label class="radio-inline" for="radios-0">
                  <input type="radio" name="sexo" id="radios-0" value="0" checked>
                  Todos
                </label> 
                <label class="radio-inline" for="radios-1">
                  <input type="radio" name="sexo" id="radios-1" value="1">
                  Masculino
                </label> 
                <label class="radio-inline" for="radios-2">
                  <input type="radio" name="sexo" id="radios-2" value="2">
                  Feminino
                </label>
              </div>
            </div>
            <div class="form-group">
              <label class="col-md-3 control-label" for="nome">Faixa Etária</label>
              <label class="col-md-1 control-label" for="menorIdade">Entre</label>
              <div class="col-md-2">
                <input id="menorIdade" name="menorIdade" type="text" class="form-control input-md">
              </div>
              <label class="col-md-1 control-label" for="maiorIdade">e</label>
              <div class="col-md-2">
                <input id="maiorIdade" name="maiorIdade" type="text" class="form-control input-md">
              </div>
              <label class="col-md-1 control-label">anos</label>
            </div>
            <div class="form-group">
              <label class="col-md-3 control-label" for="status">Status</label>
              <div class="col-md-7">
                <select id="status" name="status" class="form-control input-md">
                  <option value="0">Todos</option>
                  <?php
                  foreach ($arrayStatusMembro as $key => $value){
                    echo '<option value="'.$key.'">'.$value.'</option>';
                  }?>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label class="col-md-2 control-label" for="btn-salvar"></label>
              <div class="col-md-9">
                <button type="submit" id="btn-salvar" name="btn-salvar" class="btn btn-primary pull-right"> Enviar </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="modalAniversariantes" tabindex="-1" role="dialog" aria-labelledby="modalAniversariantes">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="myModalLabel">Aniversariantes</h4>
        </div>
        <div class="modal-body">
          <form class="form-horizontal" action="RelatorioAniversariantes" method="POST" target="_blank">
            <div class="form-group">
              <label class="col-md-3 control-label" for="congregacao">Congregação</label>
              <div class="col-md-7">
                <select name="congregacao" id="congregacao" class="form-control input-md">
                  <option value="0">Todas</option>
                  <?php
                  foreach ($arrayCongregacoes as $value){
                    echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                  }
                  ?>
                </select>
              </div>
            </div>

            <div class="form-group">
              <label class="col-md-3 control-label" for="periodo">Período</label>
              <div class="col-md-7">
                <select id="periodo" name="periodo" class="form-control input-md">
                  <option value="S">Semanal</option>
                  <option value="H">Hoje</option>
                  <option value="M">Mensal</option>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label class="col-md-2 control-label" for="btn-salvar"></label>
              <div class="col-md-9">
                <button type="submit" id="btn-salvar" name="btn-salvar" class="btn btn-primary pull-right"> Enviar </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="modalObreiros" tabindex="-1" role="dialog" aria-labelledby="modalAniversariantes">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="myModalLabel">Relatório de Obreiros</h4>
        </div>
        <div class="modal-body">
          <div class="nav-tabs-custom">
            <ul class="nav nav-tabs nav-justified">
              <li class="active"><a href="#tab_1" data-toggle="tab" aria-expanded="true">Por Congregação</a></li>
              <li class=""><a href="#tab_2" data-toggle="tab" aria-expanded="false">Por Cargo</a></li>
            </ul>
            <div class="tab-content">
              <div class="tab-pane active" id="tab_1">
                <form class="form-horizontal" action="RelatorioObreiros" method="POST" target="_blank">
                  <input type="hidden" name="type" value="1">
                  <div class="form-group">
                    <label class="col-md-3 control-label" for="congregacao">Congregação</label>
                    <div class="col-md-7">
                      <select name="congregacao" id="congregacao" class="form-control input-md">
                        <option value="0">Todas</option>
                        <?php
                        foreach ($arrayCongregacoes as $value){
                          echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                        }
                        ?>
                      </select>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-md-3 control-label" for="cargo">Cargo</label>
                    <div class="col-md-7">
                      <select id="cargo" name="cargo" class="form-control input-md">
                        <option value="0">Todos</option>
                        <option value="Auxiliar">Auxiliar</option>
                        <option value="Diácono">Diácono</option>
                        <option value="Presbítero">Presbítero</option>
                        <option value="Evangelista">Evangelista</option>
                        <option value="Pastor">Pastor</option>
                      </select>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-md-2 control-label" for="btn-salvar"></label>
                    <div class="col-md-9">
                      <button type="submit" id="btn-salvar" name="btn-salvar" class="btn btn-primary pull-right"> Enviar </button>
                    </div>
                  </div>
                </form>
              </div>
              <div class="tab-pane" id="tab_2">
                <form class="form-horizontal" action="RelatorioObreiros" method="POST" target="_blank">
                  <input type="hidden" name="type" value="2">

                  <div class="form-group">
                    <label class="col-md-3 control-label" for="cargo">Cargo</label>
                    <div class="col-md-7">
                      <select id="cargo" name="cargo" class="form-control input-md">
                        <option value="0">Todos</option>
                        <option value="Auxiliar">Auxiliar</option>
                        <option value="Diácono">Diácono</option>
                        <option value="Presbítero">Presbítero</option>
                        <option value="Evangelista">Evangelista</option>
                        <option value="Pastor">Pastor</option>
                      </select>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-md-2 control-label" for="btn-salvar"></label>
                    <div class="col-md-9">
                      <button type="submit" id="btn-salvar" name="btn-salvar" class="btn btn-primary pull-right"> Enviar </button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="modalCongregacoes" tabindex="-1">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="myModalLabel">Relatório de Receitas por Congregação</h4>
        </div>
        <div class="modal-body">
          <form class="form-horizontal" action="RelatorioReceitasCongregacoes" method="POST" target="_blank">
            <div class="form-group">
              <label class="col-md-3 control-label" for="mesReferencia">Mês Referência</label>
              <div class="col-md-4">
                <select class="form-control" name="mesReferencia" required>
                  <option value="0"></option>
                  <option value="1">Janeiro</option>
                  <option value="2">Fevereiro</option>
                  <option value="3">Março</option>
                  <option value="4">Abril</option>
                  <option value="5">Maio</option>
                  <option value="6">Junho</option>
                  <option value="7">Julho</option>
                  <option value="8">Agosto</option>
                  <option value="9">Setembro</option>
                  <option value="10">Outubro</option>
                  <option value="11">Novembro</option>
                  <option value="12">Dezembro</option>
                </select> 
              </div>
              <label class="col-md-1 control-label" for="ano">Ano</label>
              <div class="col-md-3">
                <select class="form-control" name="ano">
                  <option value=""></option>
                  <?php
                  foreach ($arrayAno as $value){
                    echo '<option value="'.$value.'">'.$value.'</option>';
                  }
                  ?>
                </select> 
              </div>
            </div>
            <div class="form-group">
              <label class="col-md-3 control-label" for="caixa">Caixa</label>
              <div class="col-md-4">
                <select name="caixa" id="caixa" class="form-control input-md">
                  <option value="0">Todos</option>
                  <?php
                  foreach ($arrayCaixa as $key => $value){
                    echo '<option value="'.$key.'">'.$value.'</option>';
                  }
                  ?>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label class="col-md-2 control-label" for="btn-salvar"></label>
              <div class="col-md-9">
                <button type="submit" id="btn-salvar" name="btn-salvar" class="btn btn-primary pull-right"> Enviar </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="modalMebrosCong" tabindex="-1" role="dialog" aria-labelledby="modalMebrosCong">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title" id="myModalLabel">Relatório de Membros por Congregação</h4>
        </div>
        <div class="modal-body">
          <form class="form-horizontal" action="RelatorioMembrosCongregacao" method="POST" target="_blank">
            <div class="form-group">
              <label class="col-md-3 control-label" for="congregacao">Congregação</label>
              <div class="col-md-7">
                <select name="congregacao" id="congregacao" class="form-control input-md">
                  <option value="0">Todas</option>
                  <?php
                  foreach ($arrayCongregacoes as $value){
                    echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                  }
                  ?>
                </select>
              </div>
            </div>

            <div class="form-group">
              <label class="col-md-3 control-label" for="status">Status</label>
              <div class="col-md-7">
                <select id="status" name="status" class="form-control input-md">
                  <option value="0">Todos</option>
                  <?php
                  foreach ($arrayStatusMembro as $key => $value){
                    echo '<option value="'.$key.'">'.$value.'</option>';
                  }?>
                </select>
              </div>
            </div>

            <div class="form-group">
              <label class="col-md-2 control-label" for="btn-salvar"></label>
              <div class="col-md-9">
                <button type="submit" id="btn-salvar" name="btn-salvar" class="btn btn-primary pull-right"> Enviar </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
  <script>
    $(document).ready(function () {
      $('.input-group, .date').datepicker({
        format: "dd/mm/yyyy",
        todayBtn: "linked",
        language: "pt-BR",
        orientation: "bottom",
        autoclose: true,
        todayHighlight: true
      });
    });
  </script>
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>
</body>
</html>