<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);

@include_once("../bd/ManipulaDados.php");
$id = @$_REQUEST["id"];

$conn = new ManipulaDados();

$conn->setTable("tb_evento");
$conn->setFields("*");
$qrEvento = $conn->getDados("WHERE idEvento = $id");
$dadosEvt = mysql_fetch_assoc($qrEvento);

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
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Cadastrar Evento - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/date/jquery.min.js"></script>
  <script src="../js/date/bootstrap.min.js"></script>
  <script src="../js/jquery.mask.min.js"></script>

  <script type="text/javascript">
    $(document).ready(function() {
      $('.date').mask('00/00/0000');
      setTimeout(function() {
        $('#msg').slideUp(1500);}, 2500);
    });
    function SomenteNumero(e){
      var tecla=(window.event)?event.keyCode:e.which;   
      if((tecla>47 && tecla<58)) return true;
      else{
        if (tecla==8 || tecla==0) return true;
        else  return false;
      }
    }
  </script>

</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("MenuAlt.php"); ?>
    <div class="content-wrapper">
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-12">
            <h3>Alteração de Evento <a class="btn btn-default pull-right" href="calendario"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-lg-12">
            <div class="box box-info">
              <?php if(isset($_GET["msg"])){ ?>
                <br>
                <div class="alert alert-warning" id="msg">
                  <span><b><?php echo @base64_decode($_GET["msg"]);?></b></span>
                </div>
              <?php } ?>
              <form class="form form-horizontal" action="AlterarEvento" method="POST">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <legend>Dados do Evento</legend>
                    <input type="hidden" name="id" value="<?=$_GET['id']?>" />
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Título</label>
                      <div class="col-md-8">
                        <input id="nome" name="nome" type="text" required placeholder="Título do evento" class="form-control input-md" value="<?=$dadosEvt['evt_titulo']?>">
                      </div>
                    </div>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="dataEvt">Data</label>
                      <div class="col-md-3">
                        <input name="dataEvt" id="dataEvt" type="text" placeholder="dd/mm/aaaa" class="form-control input-md date" value="<?=date('d/m/Y', strtotime($dadosEvt['evt_data']))?>">
                      </div>
                      <div class="col-md-1">
                        <div id="iconeCarregando" class="cent"></div>
                      </div>
                      <label class="col-md-1 control-label" for="hora">Hora</label>
                      <div class="col-md-3">
                        <input id="hora" name="hora" type="text" class="form-control input-md" maxlength="6" value="<?=$dadosEvt['evt_hora']?>">
                      </div>
                    </div>
                    <script src="../js/verificarEvento.js"></script>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="congregacao">Congregação</label>
                      <div class="col-md-3">
                        <select name="congregacao" id="congregacao" class="form-control input-md">
                          <option value="0">Todas</option>}
                          option
                          <?php
                          foreach ($arrayCongregacoes as $value){
                            echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                          }
                          ?>
                        </select>
                      </div>
                    </div>
                    
                    <div class="form-group">
                      <div class="col-md-10 col-md-offset-1">
                        <br>
                        <div id="resultado">

                        </div>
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
    document.getElementById("congregacao").value = "<?=$dadosEvt['evt_idCongregacao']?>";
  </script>
  
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>
</body>
</html>