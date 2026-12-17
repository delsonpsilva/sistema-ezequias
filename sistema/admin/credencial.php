<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Credencial de Obreiro - @@IGREJA_NOME_CURTO@@</title>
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
        .append( "<a><b>Código: </b>" + item.idMembro + "<b> Membro: </b>" + item.mem_nome + "<b> Cong.:</b>"+item.cong_nome+"</a><br>" )
        .appendTo( ul );
      };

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

  <script type="text/javascript">
    $(function() {
      $('#nomeMult').on('input', limpaCampos);
      $("#nomeMult").autocomplete({
        minLength: 2,
        source: function( request, response ) {
          $.ajax({
            url: "BuscaMembro.php",
            dataType: "json",
            data: {
              acao: 'autocomplete',
              parametro: $('#nomeMult').val()
            },
            success: function(data) {
              response(data);
            }
          });
        },
        focus: function( event, ui ) {
          $("#nomeMult").val( ui.item.mem_nome );
          carregarDados();
          return false;
        },
        select: function( event, ui ) {
          $("#nomeMult").val( ui.item.mem_nome );
          $("#congNome").val( ui.item.cong_nome );
          return false;
        }
      })
      .autocomplete( "instance" )._renderItem = function( ul, item ) {
        return $( "<li>" )
        .append( "<a><b>Código: </b>" + item.idMembro + "<b> Membro: </b>" + item.mem_nome + "<b> Cong.:</b>"+item.cong_nome+"</a><br>" )
        .appendTo( ul );
      };

      function carregarDados(){
        var busca = $('#nomeMult').val();
        if(busca != "" && busca.length >= 2){
          $.ajax({
            url: "BuscaMembro.php",
            dataType: "json", 
            data: {
              acao: 'consulta',
              parametro: $('#nomeMult').val()
            },
            success: function( data ) {
              $('#idMembroMult').val(data[0].idMembro);
              $('#congNome').val(data[0].cong_nome);
            }
          });
        }
      }
      function limpaCampos(){
        var busca = $('#nomeMult').val();
        if(busca == ""){
          $('#idMembroMult').val('');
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
            <h3>Emissão de Cartão de Obreiro</h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">

            <div class="nav-tabs-custom">
              <ul class="nav nav-tabs nav-justified">
                <li class="active"><a href="#tab_1" data-toggle="tab" aria-expanded="true">Individual</a></li>
                <li class=""><a href="#tab_2" data-toggle="tab" aria-expanded="false">Múltiplas</a></li>
                <li><a href="#tab_3" data-toggle="tab">Congregação</a></li>
              </ul>
              <div class="tab-content">
                <div class="tab-pane active" id="tab_1">
                  <form class="form form-horizontal" action="GeraCartaoObreiro" method="POST" target="_blank">
                    <div class="box-body">
                      <fieldset>
                        <br>
                        <legend>Dados do Obreiro</legend>
                        <div class="form-group">
                          <label class="col-md-2 control-label" for="nome">Nome</label>
                          <div class="col-md-7">
                            <input id="nome" name="nome" type="text" required placeholder="Digite o nome do membro" class="form-control input-md">
                          </div>
                          <div class="col-md-2">
                            <input id="idMembroSelecionado" name="idMembroSelecionado" type="text" readonly="readonly" placeholder="Código" class="form-control input-md">
                          </div>
                        </div>
                      </fieldset>
                    </div>
                    <div class="box-footer clearfix">
                      <div class="form-group">
                        <div class="col-md-11">
                          <button type="submit" class="pull-right btn btn-primary"><i class="fa fa-save"></i> Gerar</button>
                        </div>
                      </div>
                    </div>
                  </form>
                </div>

                <div class="tab-pane" id="tab_2">
                  <div class="box-body">
                    <form class="form form-horizontal" id="formAddProd">
                      <fieldset>
                        <legend>Membros</legend>
                        <div class="form-group">
                          <label class="col-md-2 control-label" for="nomeMult">Nome</label>
                          <div class="col-md-6">
                            <input id="nomeMult" name="nomeMult" type="text" required placeholder="Digite o nome do membro" class="form-control input-md">
                          </div>
                          <div class="col-md-2">
                            <input id="idMembroMult" name="idMembroMult" type="text" readonly="readonly" placeholder="Código" class="form-control input-md">
                          </div>
                          <div class="col-md-1" style="margin-bottom: 1rem;">
                            <button type="submit" name="btn-add" id="btnAdd" class="btn btn-success pull-right"> Adicionar </button>
                          </div>
                          <input type="hidden" id="congNome" value="">
                        </div>
                        <br>
                      </fieldset>
                    </form>
                  </div>

                  <div class="row">
                    <div class="col-md-10 col-md-offset-1">
                      <form class="form form-horizontal" action="GerarCartaoObreiroMult" method="POST" target="_blank" id="formSai">
                        <div class="table-responsive">

                          <table id="table-membros" class="table table-condensed table-striped table-bordered">
                           <thead>
                            <tr  style="background-color: rgba(0,0,0,.7); color: #fff">
                              <th class="cent" width="60%">Membro</th>
                              <th class="cent" width="30%">Congregação</th>
                              <th class="cent" width="5%">Opções</th>
                            </tr>
                          </thead>
                          <tbody>

                          </tbody>
                        </table>

                      </div>
                      <div class="form-group">
                        <div class="col-md-10"></div>
                        <div class="col-md-2">
                          <input type="submit" id="btn-cadastrar" name="btn-cadastrar" class="btn btn-primary btn-lg pull-right" value="Gerar">
                        </div>
                      </div>
                    </form>
                  </div>
                </div>

              </div>

              <div class="tab-pane" id="tab_3">
                Em desenvolvimento.
              </div>

            </div>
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

<script type="text/javascript">
  $("#formAddProd").submit(function(e){
    e.preventDefault();
    var idMembro = $('#idMembroMult').val();
    var nomeMembro = $('#nomeMult').val();
    var congregacao = $('#congNome').val();
    var newRow = "<tr>"+
    "<input type='hidden' name='idMembro[]' value='"+idMembro+"'>"+
    "<td>"+nomeMembro+"</td>"+
    "<td>"+congregacao+"</td>"+
    "<td><button class='btn btn-danger btn-sm cent btnDelete'>Excluir</button></td>"+
    "</tr>";

    $("#table-membros tbody").append(newRow);
    $('#nomeMult').val('');
    $('#idMembroMult').val('');
    $('#nomeMult').focus();
  });
  $("#table-membros").on('click', '.btnDelete', function () {
    $(this).closest('tr').remove();
  });
</script>
</body>
</html>