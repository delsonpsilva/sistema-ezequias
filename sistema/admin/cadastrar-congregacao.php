<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
@include_once("../bd/ManipulaDados.php");

$conn = new ManipulaDados();
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Cadastrar de Congregação - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/jquery.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>

  <script src="../js/ui/jquery-ui.min.js"></script>
  <link rel="stylesheet" href="../js/ui/jquery-ui.min.css">

  <script type="text/javascript">
    $(function() {
      $('#responsavel').on('input', limpaCampos);

      $( "#responsavel" ).autocomplete({
        minLength: 2,
        source: function( request, response ) {
          $.ajax({
            url: "BuscaMembro.php",
            dataType: "json",
            data: {
              acao: 'autocomplete',
              parametro: $('#responsavel').val()
            },
            success: function(data) {
             response(data);
           }
         });
        },
        focus: function( event, ui ) {
          $("#responsavel").val( ui.item.mem_nome );
          carregarDados();
          return false;
        },
        select: function( event, ui ) {
          $("#responsavel").val( ui.item.mem_nome );
          return false;
        }
      })
      .autocomplete( "instance" )._renderItem = function( ul, item ) {
        return $( "<li>" )
        .append( "<a><b>Código: </b>" + item.idMembro + "<b> Pastor: </b>" + item.mem_nome + "<b> CPF:</b>"+item.mem_cpf+"</a><br>" )
        .appendTo( ul );
      };

    // Função para carregar os dados da consulta nos respectivos campos
    function carregarDados(){
      var busca = $('#responsavel').val();
      if(busca != "" && busca.length >= 2){
        $.ajax({
          url: "BuscaMembro.php",
          dataType: "json", 
          data: {
            acao: 'consulta',
            parametro: $('#responsavel').val()
          },
          success: function( data ) {
           $('#idMembroSelecionado').val(data[0].idMembro);
         }
       });
      }
    }
    function limpaCampos(){
     var busca = $('#responsavel').val();
     if(busca == ""){
       $('#idMembroSelecionado').val('');
     }
   }
 });
</script>

<script type="text/javascript">
 $(document).ready(function(){
   $("#btn-imagem").click(function(event) {
    $($(this)).before("<div class='col-md-12'><div class='form-group'><label class='col-md-2 control-label' for='imagem'>Imagem</label><div class='col-md-7'><input id='imagem' name='imagem[]' type='file' class='form-control input-md' placeholder='Escolher Imagem'></div></div></div>");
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
            <h3>Cadastro de Congregação <a class="btn btn-default pull-right" href="listar-congregacoes"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <?php echo @base64_decode($_GET["msg"]);?>
            <div class="box box-info">
              <form class="form form-horizontal" action="CadastrarCongregacao" method="POST" enctype="multipart/form-data">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <legend>Dados da Congregação</legend>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Nome da Congregação</label>
                      <div class="col-md-2">
                        <input id="nome" name="nome" type="text" required placeholder="Nome da Congregação" class="form-control input-md">
                      </div>
                      <label class="col-md-1 control-label" for="endereco">Endereço</label>
                      <div class="col-md-6">
                        <input id="endereco" name="endereco" type="text" required placeholder="Digite o  endereço completo" class="form-control input-md">
                      </div>                      
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="responsavel">Pastor Responsável</label>
                      <div class="col-md-7">
                        <input id="responsavel" name="responsavel" type="text" placeholder="Digite o nome do responsável (opcional)" class="form-control input-md">
                      </div>
                      <div class="col-md-2">
                        <input id="idMembroSelecionado" name="idMembroSelecionado" type="text" readonly="readonly" placeholder="Código" class="form-control input-md">
                      </div>
                    </div>

                    <div class="row clearfix">
                      <div class="col-md-12">
                        <div class="form-group">
                          <label class="col-md-2 control-label" for="imagem">Imagem</label>
                          <div class="col-md-7">
                            <input id="imagem" name="imagem[]" type="file" class="form-control input-md filestyle" data-buttonText="Escolher Imagem" data-size="md"/>
                          </div>    
                        </div>
                      </div>
                      <button type="button" id="btn-imagem" style="position: absolute; bottom: 5%; left: 30%;" class="btn btn-success col-md-offset-2" title="Clique para adicionar uma nova imagem"><span class="glyphicon glyphicon-plus"></span> Imagem</button>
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
  <!-- ./wrapper -->
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>
</body>
</html>