<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
@include_once("../bd/ManipulaDados.php");

$id = (int)@$_REQUEST["idOperacao"];
$select = '';

$conn= new ManipulaDados();

date_default_timezone_set("America/Fortaleza");
$data = date("d/m/Y");

$conn->setTable("tb_saida");
$conn->setFields("*");
$qrSaida = $conn->getDados("WHERE idSaida = $id");
$dadosSaida = mysql_fetch_assoc($qrSaida);

$idMembro = $dadosSaida['sai_idMembro'];
$nome = $dadosSaida['sai_nomeRecebedor'];
$idOperacao = $dadosSaida['sai_idOperacao'];
$valor = $dadosSaida['sai_valor'];
$categoria = $dadosSaida['sai_idCategoria'];
$dataSaida = date("d/m/Y", strtotime($dadosSaida['sai_data']));
$operacao = $dadosSaida['sai_idOperacao'];

$conn->setTable("tb_codigo_saida");
$conn->setFields("codS_descricao");
$qrCodE = $conn->getDados("WHERE codS_numero = $operacao");
$dadosCodE = mysql_fetch_assoc($qrCodE);
$opSelecionada = $dadosCodE['codS_descricao'];

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Alterar Saída - @@IGREJA_NOME_CURTO@@</title>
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
    function keypressed( obj , e ) {
     var tecla = ( window.event ) ? e.keyCode : e.which;
     var texto = document.getElementById("valor").value
     var indexvir = texto.indexOf(",")
     var indexpon = texto.indexOf(".")

     if ( tecla == 8 || tecla == 0 )
      return true;
    if ( tecla != 46 && tecla < 48 || tecla > 57 )
      return false;
    if (tecla == 44) { if (indexvir !== -1 || indexpon !== -1) {return false} }
      if (tecla == 46) { if (indexvir !== -1 || indexpon !== -1) {return false} }
    }
  </script>
  <script type="text/javascript">
    $(function() {
      $('#nome').on('input', limpaCampos);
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
    $('#codigoOperacao').on('input', limpaCampos);
    $("#codigoOperacao").autocomplete({
      minLength: 2,
      source: function( request, response ) {
        $.ajax({
          url: "BuscaCodigoS.php",
          dataType: "json",
          data: {
            acao: 'autocomplete',
            parametro: $('#codigoOperacao').val()
          },
          success: function(data) {
           response(data);
         }
       });
      },
      focus: function( event, ui ) {
        $("#codigoOperacao").val( ui.item.codS_numero );
        carregarDados();
        return false;
      },
      select: function( event, ui ) {
        $("#codigoOperacao").val( ui.item.codS_numero );
        return false;
      }
    })
    .autocomplete( "instance" )._renderItem = function( ul, item ) {
      return $( "<li>" )
      .append( "<a><b>Código: </b>" + item.codS_numero + "<b> Descrição: </b>" + item.codS_descricao+"</a><br>" )
      .appendTo( ul );
    };
    function carregarDados(){
      var busca = $('#codigoOperacao').val();
      if(busca != "" && busca.length >= 2){
        $.ajax({
          url: "BuscaCodigoS.php",
          dataType: "json", 
          data: {
            acao: 'consulta',
            parametro: $('#codigoOperacao').val()
          },
          success: function( data ) {
           $('#descricaoCodigo').val(data[0].codS_descricao);
           $('#categoriaSaida').val(data[0].cat_nome);
           $('#idCodigoSelecionado').val(data[0].codS_numero);
         }
       });
      }
    }
    function limpaCampos(){
     var busca = $('#codigoOperacao').val();
     if(busca == ""){
       $('#idCodigoSelecionado').val('');
       $('#descricaoCodigo').val('');
       $('#categoriaSaida').val('');
     }
   }
 });
</script>

<script>
  $(document).ready(function() {
    $('#btn-salvar').click(function(){
      $('#nome').prop('readonly', true);
      $('#codigoOperacao').prop('readonly', true);
      $('#valor').prop('readonly', true);
      $('#data').prop('readonly', true);
      $('#categoriaSaida').prop('readonly', true);
      //$('#btn-salvar').prop('readonly', true);
    });
    $("#formSai").submit(function () {
        $("#btn-salvar").prop("disabled", true);
        return true;
    });
  });
</script>

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper no-print">
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-12">
            <h3>Alterar Saída <a class="btn btn-default pull-right" href="listar-saidas"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <form class="form form-horizontal" action="AlterarSaida" method="POST" target="_blank" id="formSai">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <input type="hidden" name="id" value="<?=(int)$id?>" />
                    
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Nome</label>
                      <div class="col-md-7">
                        <input id="nome" name="nome" value="<?=$nome?>" type="text" required placeholder="Digite o nome do membro" class="form-control input-md">
                      </div>
                      <div class="col-md-2">
                        <input id="idMembroSelecionado" name="idMembroSelecionado" value="<?=$idMembro?>" type="text" readonly="readonly" placeholder="Código" class="form-control input-md" tabindex="-1">
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="codigoOperacao">Código da Operação</label>
                      <div class="col-md-2">
                        <input id="codigoOperacao" name="codigoOperacao" type="text" value="<?=$idOperacao?>" required placeholder="Nº do código" class="form-control input-md">
                      </div>
                      <div class="col-md-3">
                        <input id="descricaoCodigo" name="descricaoCodigo" value="<?=$opSelecionada?>" type="text" readonly="readonly" placeholder="Descrição" class="form-control input-md" tabindex="-1">
                      </div>
                      <div class="col-md-2">
                        <input id="categoriaSaida" name="categoriaSaida" value="<?=$categoria?>" type="text" readonly="readonly" placeholder="Categoria" class="form-control input-md" tabindex="-1">
                      </div>
                      <div class="col-md-2">
                        <input id="idCodigoSelecionado" name="idCodigoSelecionado" value="<?=$idOperacao?>" type="text" readonly="readonly" placeholder="ID" class="form-control input-md" tabindex="-1">
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="valor">Valor</label>
                      <div class="col-md-3">
                        <input type="text" name="valor" id="valor" required value="<?=$valor?>" placeholder="Digite o Valor" class="form-control input-md" onkeypress="return keypressed( this , event );">
                      </div>

                      <label class="col-md-1 control-label" for="data">Data</label>
                      <div class="col-md-3">
                        <input type="text" name="data" id="data" value="<?=$dataSaida?>" required placeholder="dd/mm/aaaa" class="form-control input-md">
<?php $__tDataOrig = isset($dataEntrada) ? $dataEntrada : (isset($dataSaida) ? $dataSaida : ""); @include __DIR__."/../_trava_campo.php"; ?>
                      </div>
                    </div>
                    <?php
                    $conn->setTable("tb_congregacao");
                    $conn->setFields("*");
                    $qrCong = $conn->getDados("ORDER BY cong_nome ASC");
                    ?>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="congregacao">Congregação</label>
                      <div class="col-md-3">
                        <select name="congregacao" id="congregacao" class="form-control input-md">
                          <?php
                          while($dadosC = mysql_fetch_assoc($qrCong)){
                            $select = $dadosC['idCongregacao']==$dadosSaida['sai_idCongregacao']?'selected':'';
                            echo '<option value="'.$dadosC['idCongregacao'].'"'.$select.'>'.$dadosC['cong_nome'].'</option>';
                          }
                          ?>
                        </select>
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="justificativa">Justificativa</label>
                      <div class="col-md-9">
                        <input id="justificativa" name="justificativa" type="text" required placeholder="Digite a justificativa para exclusão da operação" class="form-control input-md" autocomplete="off">
                      </div>
                    </div>
                  </fieldset>
                </div>
                <div class="box-footer clearfix">
                  <button id="btn-salvar" type="submit" class="pull-right btn btn-primary"><i class="fa fa-save"></i> Salvar</button>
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