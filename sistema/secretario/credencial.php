<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(3);
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Credencial - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/date/jquery.min.js"></script>
  <script src="../js/date/bootstrap.min.js"></script>

  <script src="../js/ui/jquery-ui.min.js"></script>
  <link rel="stylesheet" href="../js/ui/jquery-ui.min.css">

  <script type="text/javascript">
    $(function() {
    $('#nome').on('input', limpaCampos);
    $("#nome").autocomplete({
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
      .append( "<a><b>Código: </b>" + item.idMembro + "<b> Membro: </b>" + item.mem_nome + "<b> CPF:</b>"+item.mem_cpf+"</a><br>" )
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

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-12">
            <h3>Gerar Credencial</h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <form class="form form-horizontal" action="GeraCartaoObreiro" method="POST" target="_blank">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <legend>Dados</legend>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Nome</label>
                      <div class="col-md-7">
                        <input id="nome" name="nome" type="text" required placeholder="Digite o nome do membro" class="form-control input-md">
                      </div>
                      <div class="col-md-2">
                        <input id="idMembroSelecionado" name="idMembroSelecionado" type="text" readonly="readonly" placeholder="Código" class="form-control input-md">
                      </div>
                    </div>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="cargoEclesiastico">Cargo Eclesiástico</label>
                      <div class="col-md-2">
                        <select name="cargoEclesiastico" id="cargoEclesiastico" class="form-control input-md">
                          <option value="Congregado">Congregado</option>
                          <option value="Auxiliar">Auxiliar</option>
                          <option value="Diácono">Diácono</option>
                          <option value="Presbítero">Presbítero</option>
                          <option value="Missionário">Missionário</option>
                          <option value="Evangelista">Evangelista</option>
                          <option value="Pastor">Pastor</option>
                        </select>
                      </div>
                    </div>
                  </fieldset>
                </div>
                <div class="box-footer clearfix">
                  <button type="submit" class="pull-right btn btn-primary"><i class="fa fa-save"></i> Gerar</button>
                </div>
              </form>
            </div>

          </section>
        </div>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
  </div>
  <!-- ./wrapper -->
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>
</body>
</html>