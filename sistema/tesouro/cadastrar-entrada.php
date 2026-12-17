<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
@include_once("../block_date.php");
session_start();
verifica();
testeNivel(4);
@include_once("../bd/ManipulaDados.php");

$idCong = $_SESSION["congregacao"];

$conn= new ManipulaDados();

date_default_timezone_set("America/Fortaleza");
if(BLOCK_DATE_IN == 1){
  $data = DATE_VALUE_IN;
}else{
  $data = date("d/m/Y");
}

$arrayCaixa = array();
$conn->setTable("tb_tipo_caixa");
$conn->setFields("*");
$qrCaixas = $conn->getDados("WHERE caixa_status = 1 ORDER BY idCaixa ASC");
while ($caixas = mysql_fetch_assoc($qrCaixas)) {
  $arrayCaixa += [$caixas['idCaixa'] => $caixas['caixa_nome']];
}

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Cadastrar Entrada - @@IGREJA_NOME_CURTO@@</title>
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
      .append( "<a><b>Código: </b>" + item.idMembro + "<b> Membro: </b>" + item.mem_nome + "<b> CPF:</b>"+item.mem_cpf+"</a><br>" )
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
  var tamPadrao = 1;
  $(function() {
    $('#codigoOperacao').on('input', limpaCampos);
    $("#codigoOperacao").autocomplete({
      minLength: tamPadrao,
      source: function( request, response ) {
        $.ajax({
          url: "BuscaCodigoE.php",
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
        $("#codigoOperacao").val( ui.item.codE_numero );
        carregarDados();
        return false;
      },
      select: function( event, ui ) {
        $("#codigoOperacao").val( ui.item.codE_numero );
        return false;
      }
    })
    .autocomplete( "instance" )._renderItem = function( ul, item ) {
      return $( "<li>" )
      .append( "<a><b>Código: </b>" + item.codE_numero + "<b> Descrição: </b>" + item.codE_descricao+"</a><br>" )
      .appendTo( ul );
    };
    function carregarDados(){
      var busca = $('#codigoOperacao').val();
      if(busca != "" && busca.length >= tamPadrao){
        $.ajax({
          url: "BuscaCodigoE.php",
          dataType: "json", 
          data: {
            acao: 'consulta',
            parametro: $('#codigoOperacao').val()
          },
          success: function( data ) {
           $('#descricaoCodigo').val(data[0].codE_descricao);
           $('#idCodigoSelecionado').val(data[0].codE_numero);
         }
       });
      }
    }
    function limpaCampos(){
     var busca = $('#codigoOperacao').val();
     if(busca == ""){
       $('#idCodigoSelecionado').val('');
       $('#descricaoCodigo').val('');
     }
   }
 });
</script>

<script type="text/javascript">
  $(document).ready(function() {
    $("#fieldCarne").hide();
    setTimeout(function() {
      $('#msg').slideUp(1500);}, 2500);
  });
  function mostraCampo(valor){
      if(valor != "2"){
        $('#fieldCarne').fadeOut(500);
      } else {
        $('#fieldCarne').fadeIn(500);
      }
    }
</script>

<script>
  $(document).ready(function() {
    $("#formEnt").submit(function () {
      $("#btnSend").prop("disabled", true);
      $('#nome').prop('readonly', true);
      $('#codigoOperacao').prop('readonly', true);
      $('#valor').prop('readonly', true);
      $('#data').prop('readonly', true);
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
            <h3 class="pull-left">Cadastro de Entrada</h3> 
            <div class="pull-right">
              <br>
              <a class="btn btn-default" href="listar-entradas"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a>
            </div>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <?php if (isset($_GET["cupom"]) && (int)$_GET["cupom"] > 0) { ?><div class="alert alert-info cent" id="cupomBox" style="background:#eff6ff !important;border-color:#bfdbfe;color:#1e3a8a !important"><a class="btn btn-warning" target="_blank" href="GerarCupom?idOperacao=<?php echo (int)$_GET["cupom"]; ?>&tipo=1"><i class="fa fa-print"></i> Imprimir o cupom do lançamento nº <?php echo (int)$_GET["cupom"]; ?></a></div><?php } ?>
            <?php if(isset($_GET["msg"])){ ?>
              <div class="alert alert-success cent" id="msg">
                <span><b><?php echo @base64_decode($_GET["msg"]);?></b></span>
              </div>
            <?php } ?>
            <div class="box box-info">
              <form class="form form-horizontal" action="CadastrarEntrada" method="POST" id="formEnt">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <legend>Dados do Membro</legend>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Nome</label>
                      <div class="col-md-7">
                        <input id="nome" name="nome" type="text" required placeholder="Digite o nome do membro" class="form-control input-md" autocomplete="off">
                      </div>
                      <div class="col-md-2">
                        <input id="idMembroSelecionado" name="idMembroSelecionado" type="text" readonly="readonly" placeholder="Código" class="form-control input-md" tabindex="-1">
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="codigoOperacao">Código da Operação</label>
                      <div class="col-md-2">
                        <input id="codigoOperacao" name="codigoOperacao" type="text" required placeholder="Nº do código" class="form-control input-md">
                      </div>
                      <div class="col-md-3">
                        <input id="descricaoCodigo" name="descricaoCodigo" type="text" readonly="readonly" placeholder="Descrição" class="form-control input-md" tabindex="-1">
                      </div>
                      <div class="col-md-2">
                        <input id="idCodigoSelecionado" name="idCodigoSelecionado" type="text" readonly="readonly" placeholder="Código" class="form-control input-md" tabindex="-1"> 
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="valor">Valor</label>
                      <div class="col-md-2">
                        <input type="text" name="valor" id="valor" required placeholder="Digite o Valor" class="form-control input-md" onkeypress="return keypressed( this , event );">
                      </div>

                      <label class="col-md-1 control-label" for="data">Data</label>
                      <div class="col-md-2">
                        <input type="text" name="data" id="data" value="<?=$data?>" required placeholder="dd/mm/aaaa" class="form-control input-md" >
<?php @include __DIR__."/../_trava_campo.php"; ?>
                      </div>

                      <label class="col-md-1 control-label" for="caixa">Caixa</label>
                      <div class="col-md-3">
                        <select name="caixa" id="caixa" class="form-control input-md" onchange="mostraCampo(this.value);">
                          <?php
                          foreach ($arrayCaixa as $key => $value){
                            echo '<option value="'.$key.'">'.$value.'</option>';
                          }
                          ?>
                        </select>
                      </div>
                    </div>

                    <div class="form-group" id="fieldCarne">
                      <label class="col-md-2 control-label" for="carne">Nº Carnê</label>
                      <div class="col-md-3">
                        <input type="text" name="carne" id="carne" placeholder="Número da folha do carnê" class="form-control input-md" onkeypress="return keypressed( this , event );">
                      </div>
                    </div>

                    <?php
                    $conn->setTable("tb_congregacao");
                    $conn->setFields("*");
                    $qrCong = $conn->getDados("WHERE idCongregacao = $idCong ORDER BY idCongregacao ASC");
                    $dadosC = mysql_fetch_assoc($qrCong);
                    ?>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="congregacao">Congregação</label>
                      <div class="col-md-3">
                        <select name="congregacao" id="congregacao" class="form-control input-md">
                          <option value="<?=$dadosC['idCongregacao']?>"><?=$dadosC['cong_nome']?></option>
                        </select>
                      </div>
                    </div>
                  </fieldset>
                </div>
                <div class="box-footer clearfix">
                  <div class="col-md-8"></div>
                  <div class="col-md-2">
                    <a href="cadastrar-entrada" class="pull-right btn btn-danger" tabindex="-1"><i class="fa fa-plus-circle"></i> Nova Entrada</a>
                  </div>
                  <div class="col-md-2">
                    <button id="btnSend" type="submit" class="pull-right btn btn-primary"><i class="fa fa-save"></i> Salvar</button>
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
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>

</body>
</html>