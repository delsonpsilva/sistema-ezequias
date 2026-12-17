<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
@include_once("../absolut.php");
session_start();
verifica();
testeNivel(1);

$id = @$_REQUEST["id"];
$conn = new ManipulaDados();

$nomeResp = '';
$enderecoCong = '';

$conn->setTable("tb_congregacao");
$conn->setFields("*");
$qrCong = $conn->getDados("WHERE idCongregacao = $id");
$dadosCongregacao = mysql_fetch_assoc($qrCong);

$idResp = $dadosCongregacao['cong_idResponsavel'];

if(!empty($idResp) AND $idResp <> '' AND is_numeric($idResp)){
  $conn->setTable("tb_membro");
  $conn->setFields("mem_nome, idMembro");
  $qrResp = $conn->getDados("WHERE idMembro = $idResp");
  $dadosResp = mysql_fetch_assoc($qrResp);

  $nomeResp = $dadosResp['mem_nome'];
}else{
  $idResp = NULL;
}

$conn->setTable("tb_img_congregacao");
$conn->setFields("*");
$qrImagens = $conn->getDados("WHERE img_idCongregacao = $id");

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Alterar Congregacao - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">
  <link href="../assets/css/litebox.css" rel="stylesheet" type="text/css" media="all" />

  <link rel="shortcut icon" href="../img/favicon.png">
  
  <script src="../js/date/jquery.min.js"></script>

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
  function excluir(idImg, idCong){
    if (confirm("Deseja realmente excluir?") == true){
      window.location.href = "ExcluirImgCong?idImg="+idImg+"&idCong="+idCong;
    }
  }
</script>

<script type="text/javascript">
 $(document).ready(function(){
   $("#btn-imagem").click(function(event) {
    $($(this)).before("<div class='col-md-12'><div class='form-group'><label class='col-md-2 control-label' for='imagem'>Imagem</label><div class='col-md-7'><input id='imagem' name='imagem[]' type='file' class='form-control input-md' placeholder='Escolher Imagem'></div></div></div>");
  });
 });
</script>

<script type="text/javascript">
  $(document).ready(function() {
    setTimeout(function() {
      $('#msg').slideUp(1500);}, 3000);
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
            <h3>Alterar Congregação <a class="btn btn-default pull-right" href="listar-congregacoes"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <?php if(isset($_GET["msg"])){ ?>
                <div class="cent msg">
                  <br>
                  <span style="background-color: rgba(255,0,0, 0.8);"><?php echo @base64_decode($_GET["msg"]);?></span>
                  <br>
                </div>
              <?php } ?>
              <form class="form form-horizontal" action="AlterarCongregacao" method="POST" enctype="multipart/form-data">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <input type="hidden" name="id" value="<?=$_GET['id']?>" />

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Nome da Congregação</label>
                      <div class="col-md-2">
                        <input id="nome" name="nome" type="text" value="<?=$dadosCongregacao['cong_nome']?>" required placeholder="Nome da Congregação" class="form-control input-md">
                      </div>                    

                      <label class="col-md-1 control-label" for="endereco">Endereço</label>
                      <div class="col-md-6">
                        <input id="endereco" name="endereco" type="text" value="<?=$enderecoCong?>" placeholder="Endereço completo da Congregação" class="form-control input-md">
                      </div>  
                    </div>

                    <div class="form-group">
                      <label class="col-md-2 control-label" for="responsavel">Responsável</label>
                      <div class="col-md-7">
                        <input id="responsavel" name="responsavel" type="text" placeholder="Digite o nome do responsável" class="form-control input-md" value="<?=$nomeResp?>">
                      </div>
                      <div class="col-md-2">
                        <input id="idMembroSelecionado" name="idMembroSelecionado" type="text" readonly="readonly" placeholder="Código" class="form-control input-md" value="<?=$idResp?>">
                      </div>
                    </div>

                    <div class="form-group">
                      <?php
                      while($dadosImagem = mysql_fetch_assoc($qrImagens)){?>
                        <div class="col-md-4 cent" style="margin-bottom: 15px">
                          <a href="../<?=$dadosImagem['img_link']?>" target="_self" class="litebox" data-litebox-group="group-1">
                            <img src="../<?=($dadosImagem['img_link'] ?: "img/user-default.png")?>" class="img-thumbnail" height="200px" width="300px" />
                          </a>
                          <br><br>
                          <a href="#" class="btn btn-danger" onclick="excluir(<?=$dadosImagem['idImagem']?>, <?=$id?>)">Excluir</a>
                        </div>
                      <?php } ?>
                    </div>

                    <div class="row">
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
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>

  <script src="../assets/js/images-loaded.min.js" type="text/javascript"></script>
  <script src="../assets/js/litebox.min.js" type="text/javascript"></script>

  <script type="text/javascript">
    $('.litebox').liteBox();
  </script>
</body>
</html>