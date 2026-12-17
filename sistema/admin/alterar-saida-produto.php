<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
@include_once("../bd/ManipulaDados.php");

$conn = new ManipulaDados();

$idSaidaProduto = intval($_REQUEST['id']);

date_default_timezone_set('America/Fortaleza');
$dataAtual = date('Y-m-d H:i:s');

$conn->setTable("tb_saida_produto");
$conn->setFields("*");
$qrSaidaProduto = $conn->getDados("WHERE idSaidaProduto = $idSaidaProduto");
$dadosSaidaProduto = mysql_fetch_assoc($qrSaidaProduto);

$dataExpiracao = date("Y-m-d H:i:s", strtotime("+2 hour", strtotime($dadosSaidaProduto["sai_create_time"])));

if(strtotime($dataExpiracao) > strtotime($dataAtual)){
  $statusRecuperacao = 1;
}else{
  $statusRecuperacao = 0;
}

$conn->setTable("tb_item_saida INNER JOIN tb_produto ON(idProduto = sai_idProduto)");
$conn->setFields("idProduto, prod_nome, sai_quantidade");
$qrProdutos = $conn->getDados("WHERE sai_idSaidaProduto = $idSaidaProduto ORDER BY prod_nome ASC");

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

$arrayProdutos = array();
$conn->setTable("tb_produto");
$conn->setFields("*");
$qrProd = $conn->getDados("ORDER BY prod_nome ASC");
while ($rowProd = mysql_fetch_assoc($qrProd)) {
  $arrayProdutos[] = array(
    'idProduto'=>$rowProd['idProduto'],
    'prod_nome'=>$rowProd['prod_nome'],
  );
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Alterar Saída de Produtos - @@IGREJA_NOME_CURTO@@</title>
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

  <script src="../js/ui/jquery-ui.min.js"></script>
  <link rel="stylesheet" href="../js/ui/jquery-ui.min.css">

  <script type="text/javascript">
    function SomenteNumero(e){
      var tecla=(window.event)?event.keyCode:e.which;   
      if((tecla>47 && tecla<58)) return true;
      else{
        if (tecla==8 || tecla==0 || tecla==13) return true;
        else  return false;
      }
    }
  </script>

  <script>
    $(document).ready(function() {
      $("#btn-cadastrar").prop("disabled", true);
      $("#formSai").submit(function () {
        $("#btn-cadastrar").prop("disabled", true);
        $('#congregacao').prop('disabled', true);
        $('#responsavel').prop('readonly', true);
        $('#dataSaida').prop('readonly', true);
        $('#produto').prop('disabled', true);
        $('#quantidade').prop('readonly', true);
        $('#btnAdd').prop('disabled', true);
        return true;
      });
    });
  </script>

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
          return false;
        },
        select: function( event, ui ) {
          $("#responsavel").val( ui.item.mem_nome );
          return false;
        }
      })
      .autocomplete( "instance" )._renderItem = function( ul, item ) {
        return $( "<li>" )
        .append( "<a><b>Código: </b>" + item.idMembro + "<b> Membro: </b>" + item.mem_nome + "<b> Congregação: </b>" + item.cong_nome + "</a><br>" )
        .appendTo( ul );
      };
      function limpaCampos(){
        var busca = $('#responsavel').val();
        if(busca == ""){
         $('#idMembroSelecionado').val('');
       }
     }
   });
    function updateCong() {
      var congregacao = $('#congregacao').val();
      var idCong = $('#idCong');
      idCong.val(congregacao);
    }
    function updateResp() {
      var responsavel = $('#responsavel').val();
      var responsavelCong = $('#responsavelCong');
      responsavelCong.val(responsavel);
    }
    function updateData() {
      var dataSaida = $('#dataSaida').val();
      var cadData = $('#dataCadSaida');
      cadData.val(dataSaida);
    }
 </script>

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>
    
    <div class="content-wrapper">
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-12">
            <h3>Alteração de Saída de Produtos <a class="btn btn-default pull-right" href="listar-saidas-produtos"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <?php if($statusRecuperacao == 0){ ?>
          <div class="row">
          <section class="col-lg-12">
            <div class="box box-danger">
              <div class="box-body">
                <br><br>
                <div class="alert alert-danger cent">
                  <h2> Tempo para alteração expirado! </h2> 
                </div>
              </div>
            </div>
          </section>
        </div>
        <?php }else{ ?>
        <div class="row">
          <section class="col-lg-12">
            <?php echo @base64_decode($_GET["msg"]);?>
            <div class="box box-info">
              <div class="box-body">
                <form class="form form-horizontal" id="formAddProd">
                  <fieldset>
                    <legend>Produtos</legend>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="congregacao">Congregação</label>
                      <div class="col-md-3">
                        <select name="congregacao" id="congregacao" class="form-control input-md" onChange="return updateCong();">
                          <?php
                          foreach ($arrayCongregacoes as $value){
                            echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                          }
                          ?>
                        </select>
                      </div>
                      <label class="col-md-1 control-label" for="responsavel">Responsável</label>
                      <div class="col-md-3">
                        <input id="responsavel" name="responsavel" type="text" class="form-control input-md" value="<?=$dadosSaidaProduto['sai_responsavel']?>" onChange="return updateResp();">
                      </div>
                      <label class="col-md-1 control-label" for="dataSaida">Data</label>
                      <div class="col-md-2">
                        <div class="input-group-edt date">
                          <input type="text" name="dataSaida" id="dataSaida" class="form-control input-md" autocomplete="off" value="<?=date('d/m/Y', strtotime($dadosSaidaProduto['sai_data']))?>" onChange="return updateData();"> <span class="input-group-addon"><i class="glyphicon glyphicon-th"></i></span>
                        </div>
                      </div>
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="produto">Produto</label>
                      <div class="col-md-5" style="margin-bottom: 1rem;">
                        <select name="produto" id="produto" class="form-control input-md">
                          <?php
                          foreach ($arrayProdutos as $value){
                            echo '<option value="'.$value['idProduto'].'">'.$value['prod_nome'].'</option>';
                          }
                          ?>
                        </select>
                      </div>
                      <label class="col-md-1 control-label" for="quantidade">Quantidade</label>
                      <div class="col-md-1" style="margin-bottom: 1rem;">
                        <input id="quantidade" name="quantidade" type="text" class="form-control input-md" onkeypress='return SomenteNumero(event)' value="0">
                      </div>
                      <div class="col-md-2" style="margin-bottom: 1rem;">
                        <button type="submit" name="btn-add" id="btnAdd" class="btn btn-success pull-right"> Adicionar </button>
                      </div>
                    </div>
                    <br>
                  </fieldset>
                </form>
              </div>

              <div class="row">
                <div class="col-md-8 col-md-offset-2">
                  <form class="form form-horizontal" action="AlterarSaidaProduto" method="POST" target="_blank" id="formSai">
                    <input type="hidden" id="idSaida" name="idSaida" value="<?=$idSaidaProduto?>">
                    <input type="hidden" id="idCong" name="idCong" value="<?=$dadosSaidaProduto['sai_idCongregacao']?>">
                    <input type="hidden" id="responsavelCong" name="responsavelCong" value="<?=$dadosSaidaProduto['sai_responsavel']?>">
                    <input type="hidden" id="dataCadSaida" name="dataCadSaida" value="<?=date('d/m/Y', strtotime($dadosSaidaProduto['sai_data']))?>">
                    <div class="table-responsive">

                      <table id="table-produtos" class="table table-condensed table-striped table-bordered">
                       <thead>
                        <tr  style="background-color: rgba(0,0,0,.7); color: #fff">
                          <th width="60%">Produto</th>
                          <th class="cent" width="20%">Quantidade</th>
                          <th class="cent" width="5%">Opções</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php while($dadosItens = mysql_fetch_assoc($qrProdutos)){ ?>
                          <tr>
                            <input type="hidden" name="idProd[]" value="<?=$dadosItens['idProduto']?>">
                            <input type="hidden" name="quantidade[]" value="<?=$dadosItens['sai_quantidade']?>">
                            <td><?=$dadosItens['prod_nome']?></td>
                            <td class="cent"><?=$dadosItens['sai_quantidade']?></td>
                            <td><button class="btn btn-danger btn-sm cent btnDelete">Excluir</button></td>
                          </tr>
                        <?php } ?>
                      </tbody>
                    </table>
                  </div>
                  <div class="form-group">
                    <div class="col-md-7"></div>
                    <div class="col-md-3">
                      <a href="produtos" class="btn btn-success btn-block btn-lg" tabindex="-1"><i class="fa fa-plus-circle"></i> Nova Saída</a>
                    </div>
                    <div class="col-md-2">
                      <input type="submit" id="btn-alterar" name="btn-alterar" class="btn btn-primary btn-lg pull-right" value="Alterar">
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>

        </section>
      </div>
    <?php } ?>
    </section>
  </div>
  <?php @include_once("rodape.php"); ?>
</div>
<script src="../js/jquery.slimscroll.min.js"></script>
<script src="../js/fastclick.js"></script>
<script src="../js/adminlte.min.js"></script>
<script src="../js/demo.js"></script>

<script type="text/javascript">
  $("#formAddProd").submit(function(e){
    e.preventDefault();
    var idCongregacao = $('#congregacao').val();
    var nomeResponsavel = $('#responsavel').val();
    var dataSaida = $('#dataSaida').val();
    $('#idCong').val(idCongregacao);
    $('#responsavelCong').val(nomeResponsavel);
    $('#dataCadSaida').val(dataSaida);
    $("#btn-cadastrar").prop("disabled", false);

    var idProduto = $('#produto').val();
    var quantidade = $('#quantidade').val();
    var nomeProduto = $('#produto option:selected').text();
    var newRow = "<tr>"+
    "<input type='hidden' name='idProd[]' value='"+idProduto+"'>"+
    "<input type='hidden' name='quantidade[]' value='"+quantidade+"'>"+
    "<td>"+nomeProduto+"</td>"+
    "<td>"+quantidade+"</td>"+
    "<td><button class='btn btn-danger btn-sm cent btnDelete'>Excluir</button></td>"+
    "</tr>";

    $("#table-produtos tbody").append(newRow);
    $('#quantidade').val('0');
    $('#produto').focus();
  });
  $("#table-produtos").on('click', '.btnDelete', function () {
    $(this).closest('tr').remove();
  });
</script>
<script>
  $(document).ready(function () {
    $('.input-group-edt, .date').datepicker({
      format: "dd/mm/yyyy",
      todayBtn: "linked",
      language: "pt-BR",
      orientation: "bottom",
      autoclose: true,
      todayHighlight: true
    });
  });
</script>
<script>
  document.getElementById("congregacao").value = "<?=$dadosSaidaProduto['sai_idCongregacao']?>";
</script>
</body>
</html>