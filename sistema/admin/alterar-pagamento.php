<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
@include_once("../block_date.php");
session_start();
verifica();
testeNivel(1);
@include_once("../bd/ManipulaDados.php");

$conn= new ManipulaDados();

$conn->setTable("tb_congregacao");
$conn->setFields("*");
$qrCong = $conn->getDados("ORDER BY cong_nome ASC");

$idPessoa = $_GET['id'];

$conn->setTable("tb_folha_pagamento INNER JOIN tb_membro ON(idMembro = fp_idMembro)");
$conn->setFields("*");
$qrPagamento = $conn->getDados("WHERE idPessoa = $idPessoa");
$dadosPagamento = mysql_fetch_assoc($qrPagamento);
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Alterar Pessoa na Folha de Pagamento - @@IGREJA_NOME_CURTO@@</title>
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
  function SomenteNumero(e){
    var tecla=(window.event)?event.keyCode:e.which;   
    if((tecla>47 && tecla<58)) return true;
    else{
      if (tecla==8 || tecla==0) return true;
      else  return false;
    }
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
      .append( "<a><b>Código: </b>" + item.idMembro + "<b> Membro: </b>" + item.mem_nome + "<b> Congregação: </b>" + item.cong_nome + "</a><br>" )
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

<script>
  $(document).ready(function() {
    $("#nome").focus();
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
            <h3>Alterar Pessoa na Folha de Pagamento <a class="btn btn-default pull-right" href="folha-pagamento" ><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <form class="form form-horizontal" action="AlterarPagamento" method="POST" name="mainForm">
                <div class="box-body">
                  <fieldset>
                    <input type="hidden" name="id" value="<?=$_GET['id']?>" />
                    <br>
                    <legend>Dados do Membro</legend>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Nome</label>
                      <div class="col-md-7">
                        <input id="nome" name="nome" type="text" required placeholder="Digite o nome do membro" class="form-control input-md" autocomplete="off" value="<?=$dadosPagamento['mem_nome']?>">
                      </div>
                      <div class="col-md-2">
                        <input id="idMembroSelecionado" name="idMembroSelecionado" type="text" readonly="readonly" placeholder="Código" class="form-control input-md" tabindex="-1" value="<?=$dadosPagamento['fp_idMembro']?>">
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="funcao">Função</label>
                      <div class="col-md-3">
                        <select name="funcao" id="funcao" class="form-control input-md">
                          <option value="1">Pastor</option>
                          <option value="2">Dirigente</option>
                          <option value="3">Tesoureiro</option>
                          <option value="4">Secretário</option>
                          <option value="5">Zelador</option>
                          <option value="6">Auxílio Viúva de Pastor</option>
                          <option value="7">Auxílio Saúde</option>
                        </select>
                      </div>
                      <label class="col-md-1 control-label" for="valor">Valor</label>
                      <div class="col-md-3">
                        <input type="text" name="valor" id="valor" required placeholder="Digite o Valor" class="form-control input-md" onkeypress="return keypressed( this , event );" value="<?=$dadosPagamento['fp_valor']?>">
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="congregacao">Congregação</label>
                      <div class="col-md-3">
                        <select name="congregacao" id="congregacao" class="form-control input-md">
                          <?php
                          while($dadosC = mysql_fetch_assoc($qrCong)){
                            echo '<option value="'.$dadosC['idCongregacao'].'">'.$dadosC['cong_nome'].'</option>';
                          }
                          ?>
                        </select>
                      </div>
                      <label class="col-md-1 control-label" for="status">Status</label>
                      <div class="col-md-4"> 
                        <label class="radio-inline" for="radios-0">
                          <input type="radio" name="status" id="radios-0" value="1" checked>
                          Ativo
                        </label> 
                        <label class="radio-inline" for="radios-1">
                          <input type="radio" name="status" id="radios-1" value="0">
                          Inativo
                        </label> 
                      </div>
                    </div>
                  </fieldset>
                </div>
                <div class="box-footer clearfix">
                  <div class="col-md-9"></div>
                  <div class="col-md-2">
                    <button id="btnSend" type="submit" class="pull-right btn btn-primary" id="btnSend"><i class="fa fa-save"></i> Salvar</button>
                  </div>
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
    document.getElementById("congregacao").value = "<?=$dadosPagamento['fp_idCongregacao']?>";
    document.getElementById("funcao").value = "<?=$dadosPagamento['fp_funcao']?>";
    document.mainForm.status.value = "<?=$dadosPagamento['fp_status']?>";
  </script>
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>

</body>
</html>