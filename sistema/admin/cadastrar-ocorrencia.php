<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);

@include_once("../bd/ManipulaDados.php");

$conn = new ManipulaDados();

$conn->setTable("tb_status");
$conn->setFields("*");
$qrStatus = $conn->getDados("ORDER BY idStatus ASC");
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Cadastrar Ocorrência - @@IGREJA_NOME_CURTO@@</title>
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

  <script src="../js/ui/jquery-ui.min.js"></script>
  <link rel="stylesheet" href="../js/ui/jquery-ui.min.css">
  <script type="text/javascript" src="../js/bootstrap-datepicker.js"></script>

  <script type="text/javascript">
    $(function() {

    // Atribui evento e função para limpeza dos campos
    $('#nome').on('input', limpaCampos);

    // Dispara o Autocomplete a partir do segundo caracter
    $( "#nome" ).autocomplete({
      minLength: 2,
      source: function( request, response ) {
        $.ajax({
          url: "BuscaMembro.php",
          dataType: "json",
          data: {
            acao: 'autocomplete',
            parametro: $('#nome').val()
          },
          success: function(data) {
           response(data);
         }
       });
      },
      focus: function( event, ui ) {
        $("#nome").val( ui.item.mem_nome );
        carregarDados();
        return false;
      },
      select: function( event, ui ) {
        $("#nome").val( ui.item.mem_nome );
        return false;
      }
    })
    .autocomplete( "instance" )._renderItem = function( ul, item ) {
      return $( "<li>" )
      .append( "<a><b>Código: </b>" + item.idMembro + "<b> Membro: </b>" + item.mem_nome + "<b> Congregação:</b>"+item.cong_nome+"</a><br>" )
      .appendTo( ul );
    };

    // Função para carregar os dados da consulta nos respectivos campos
    function carregarDados(){
      var busca = $('#nome').val();
      if(busca != "" && busca.length >= 2){
        $.ajax({
          url: "BuscaMembro.php",
          dataType: "json", 
          data: {
            acao: 'consulta',
            parametro: $('#nome').val()
          },
          success: function( data ) {
           $('#idMembroSelecionado').val(data[0].idMembro);
           $('#status').val(data[0].mem_status).change();
         }
       });
      }
    }
    function limpaCampos(){
     var busca = $('#nome').val();
     if(busca == ""){
       $('#idMembroSelecionado').val('');
     }
   }
 });
</script>

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("MenuAlt.php"); ?>
    <div class="content-wrapper">
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-12">
            <h3>Cadastro de Ocorrência <a class="btn btn-default pull-right" href="listar-ocorrencias"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <form class="form form-horizontal" action="CadastrarOcorrencia" method="POST">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <legend>Dados do Membro</legend>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Membro</label>
                      <div class="col-md-7">
                        <input id="nome" name="nome" type="text" required placeholder="Digite o nome do membro" class="form-control input-md">
                      </div>
                      <div class="col-md-2">
                        <input id="idMembroSelecionado" name="idMembroSelecionado" type="text" readonly="readonly" placeholder="Código" class="form-control input-md" tabindex="-1">
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="titulo">Título</label>
                      <div class="col-md-5">
                        <input id="titulo" name="titulo" type="text" required placeholder="Título do fato ocorrido, por exemplo, Disciplina" class="form-control input-md">
                      </div>
                      <label class="col-md-2 control-label" for="dataOcorrencia">Data da Ocorrência</label>
                      <div class="col-md-2">
                        <div class="input-group date">
                          <input type="text" name="dataOcorrencia" id="dataOcorrencia" class="form-control input-md" autocomplete="off"> <span class="input-group-addon"><i class="glyphicon glyphicon-th"></i></span>
                        </div>
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="descricao">Descrição da Ocorrência</label>
                      <div class="col-md-9">
                        <textarea class="form-control" name="descricao" id="descricao" rows="10" required></textarea>
                      </div>
                    </div>

                    <div class="form-group" id="input-resumo">
                      <label class="col-md-2 control-label" for="status">Status</label>
                      <div class="col-md-3">
                        <select id="status" name="status" class="form-control input-md">
                          <option value=""></option>}
                          option
                          <?php
                          while($dadosStatus = mysql_fetch_assoc($qrStatus)){
                            ?>
                            <option value="<?=$dadosStatus['idStatus']?>"><?=$dadosStatus['status_valor']?></option>
                          <?php } ?>
                        </select>
                      </div>
                    </div>

                  </fieldset>
                </div>
                <div class="box-footer clearfix">
                  <button type="submit" id="btn-salvar" name="btn-salvar" class="pull-right btn btn-primary"><i class="fa fa-save"></i> Salvar</button>
                </div>
              </form>
            </div>

          </section>
        </div>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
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
  <!-- ./wrapper -->
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>
</body>
</html>