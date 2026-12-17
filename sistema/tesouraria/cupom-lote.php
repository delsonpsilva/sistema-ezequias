<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
@include_once("../absolut.php");
session_start();
verifica();
testeNivel(2);

$ano = date("Y");

$conn = new ManipulaDados();

$arrayMeses = array('1' => 'Janeiro', '2' => 'Fevereiro' , '3' => 'Março' , '4' => 'Abril' , '5' => 'Maio', '6' =>'Junho' , '7' =>'Julho' , '8' =>'Agosto' , '9' =>'Setembro' , '10' =>'Outubro' , '11' =>'Novembro' , '12' =>'Dezembro');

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
  <title>Impressão de Cupons em Lote - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">

  <link rel="shortcut icon" href="../img/favicon.png">
  
  <script src="../js/jquery.min.js"></script>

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

</head>
<body class="hold-transition skin-red sidebar-mini">

  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-12">
            <h3>Impressão de Cupons em Lote</h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row clearfix">
          <div class="col-lg-12">
            <div class="box box-info">
              <div class="box-body">
                <form name="formPesquisa" action="GerarCupomLote" method="POST" target="_blank" class="form-horizontal">
                  <div class="form-group">
                    <label class="col-md-2 control-label" for="congregacao">Congregação</label>
                    <div class="col-md-3">
                      <select name="congregacao" id="congregacao" class="form-control input-md">
                        <?php
                        foreach ($arrayCongregacoes as $value){
                          echo '<option value="'.$value['idCongregacao'].'">'.$value['cong_nome'].'</option>';
                        }
                        ?>
                      </select>
                    </div>
                    <label class="col-md-2 control-label" for="caixa">Caixa</label>
                    <div class="col-md-3">
                      <select name="caixa" id="caixa" class="form-control input-md">
                        <option value="0">Todos</option>
                        <?php
                        foreach ($arrayCaixa as $key => $value){
                          echo '<option value="'.$key.'">'.$value.'</option>';
                        }
                        ?>
                      </select>
                    </div>
                  </div>
                  <div class="form-group">
                    <label class="col-md-2 control-label" for="numeroInicial">Nº Controle Iicial</label>
                    <div class="col-md-3">
                      <input type="text" name="numeroInicial" id="numeroInicial" required placeholder="Digite o Valor" class="form-control input-md" onkeypress='return SomenteNumero(event)'>
                    </div>

                    <label class="col-md-2 control-label" for="numeroFinal">Nº Controle Final</label>
                    <div class="col-md-3">
                      <input type="text" name="numeroFinal" id="numeroFinal" required placeholder="Digite o Valor" class="form-control input-md" onkeypress='return SomenteNumero(event)'>
                    </div>
                  </div>
                  <div class="form-group">
                    <div class="col-md-8"></div>
                    <div class="col-md-2 col-xs-3 col-sm-3">
                      <button class="btn btn-info btn-lg btn-block" type="submit"><i class="fa fa-print" style="font-size: 3rem;"></i></button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
  </div>

  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
  <script src="../js/demo.js"></script>

</body>
</html>