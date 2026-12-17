<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(2);
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Carta - @@IGREJA_NOME_CURTO@@</title>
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
            <h3>Gerar Carta <a class="btn btn-default pull-right" href="listar-clientes"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <form class="form form-horizontal" action="GerarCarta" method="POST" target="_blank">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <legend>Dados do Membro</legend>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Nome</label>
                      <div class="col-md-7">
                        <input id="nome" name="nome" type="text" required placeholder="Digite o nome do membro" class="form-control input-md">
                      </div>
                      <div class="col-md-2">
                        <input id="idMembroSelecionado" name="idMembroSelecionado" type="text" readonly="readonly" placeholder="Código" class="form-control input-md" tabindex="-1">
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="tipoCarta">Tipo</label>
                      <div class="col-md-6"> 
                        <label class="radio-inline" for="radios-1">
                          <input type="radio" required name="tipoCarta" id="radios-1" value="2" checked="checked">
                          Recomendação
                        </label>
                        <label class="radio-inline" for="radios-0">
                          <input type="radio" required name="tipoCarta" id="radios-0" value="1">
                          Mudança
                        </label> 
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="cidadeDestino">Cidade de Destino</label>
                      <div class="col-md-5">
                        <input id="cidadeDestino" name="cidadeDestino" type="text" required placeholder="Digite o nome da cidade" class="form-control input-md">
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="observacoes">Observações</label>
                      <div class="col-md-5">
                        <input id="observacoes" name="observacoes" type="text" placeholder="Digite alguma observação sobre o membro, caso haja" class="form-control input-md">
                      </div>
                    </div>

                  </fieldset>
                </div>
                <div class="box-footer clearfix">
                  <button type="submit" class="pull-right btn btn-primary"><i class="fa fa-save"></i> Salvar</button>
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