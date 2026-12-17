<?php
@include_once("bd/ManipulaDados.php");
@include_once("verificaSessao.php");
@include_once("bd/utils.php");
@require_once("bd/BrowserDetection.php");
session_start();

$conn = new ManipulaDados();

$captcha = 0;
$secret = '@@RECAPTCHA_SECRET@@';
$verifyResponse = file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret='.$secret.'&response='.$_POST['g-recaptcha-response']);
$responseData = json_decode($verifyResponse);
if($responseData->success){
  $captcha = 1;
}

if($captcha == 0){
  $msg = base64_encode("reCAPTCHA inválido! Tente novamente." );
  header("Location: consultar-contribuicoes?msg=$msg");
}

$acessoPOST = 1;
$cpf_bloqueado = array('86121618353', '68932030391');

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
  $acessoPOST = 0;
}

@$cpf = $_POST['cpf'];
$cpf = preg_replace("/[^0-9]/", "", limpaCPF($cpf));
$matricula = (int)@$_POST["matricula"];

if(strlen($cpf) == 0 || $cpf == NULL || $cpf == '' || in_array($cpf, $cpf_bloqueado)){
  $msg = base64_encode("CPF Inválido" );
  header("Location: consultar-contribuicoes?msg=$msg");
}

if(strlen($matricula) == 0 || $matricula == NULL || $matricula == ''){
  $msg = base64_encode("Matrícula inválida!" );
  header("Location: consultar-contribuicoes?msg=$msg");
}

$cont=1;

$arrayCong = array();
$conn->setTable("tb_congregacao");
$conn->setFields("idCongregacao, cong_nome");
$qrCong = $conn->getDados("");
while ($row = mysql_fetch_assoc($qrCong)) {
  $arrayCong += [$row['idCongregacao'] => $row['cong_nome']];
}

$conn->setTable("tb_entrada INNER JOIN tb_membro ON(idMembro = ent_idMembro) INNER JOIN tb_complemento ON(idMembro = comp_idMembro)");
$conn->setFields("idMembro, ent_valor, ent_data, ent_idCaixa, ent_idUsuario, ent_nomeContribuinte, ent_idOperacao, comp_congregacao");
$qrContribuicoes = $conn->getDados("WHERE idMembro = $matricula AND mem_cpf = '$cpf' AND mem_cpf <> '' AND CHAR_LENGTH(mem_cpf) > 0 ORDER BY DATE(ent_data) DESC, ent_idOperacao ASC");
$totalCont = mysql_num_rows($qrContribuicoes);

if($totalCont > 0){
  $conn->setTable("tb_membro INNER JOIN tb_complemento ON(idMembro = comp_idMembro) INNER JOIN tb_congregacao ON(comp_congregacao = idCongregacao)");
  $conn->setFields("idMembro, mem_nome, mem_foto, cong_nome, mem_cpf, mem_rg, mem_status, mem_whats, mem_telefone, mem_nascimento, comp_congregacao");
  $qrMembro = $conn->getDados("WHERE idMembro = $matricula AND mem_cpf = '$cpf'");
  $dadosMembro = mysql_fetch_assoc($qrMembro);

  $whats = $dadosMembro['mem_whats']==1?'<i class="fa fa-whatsapp"></i>':'';

  if($dadosMembro['mem_cpf']!='0' AND $dadosMembro['mem_cpf'] != ''){
    $cpfMembro = Mask("###.###.###-##", $dadosMembro['mem_cpf']);
  }else{
    $cpfMembro="Não Cadastrado";
  }
  $telMembro = $dadosMembro['mem_telefone'];
  if($telMembro!='0' AND $telMembro != ''){
    if(strlen($telMembro)==11){
      $telefoneMembro = Mask("(##) # ####-####", $telMembro);
    }elseif(strlen($telMembro)==10){
      $telefoneMembro = Mask("(##) ####-####", $telMembro);
    }elseif(strlen($telMembro)==9){
      $telefoneMembro = Mask("# ####-####", $telMembro);
    }elseif(strlen($telMembro)==8){
      $telefoneMembro = Mask("####-####", $telMembro);
    }else{
      $telefoneMembro = $telMembro;
    }
  }else{
    $telefoneMembro ="Não Cadastrado";
  }

  $ipReal = $_SERVER['REMOTE_ADDR'];
  $browser = new Wolfcast\BrowserDetection();
  $navegador = $browser->getName().' v. '.$browser->getVersion();
  $sistemaOp = $browser->getPlatform().' - '.$browser->getPlatformVersion();

  $conn->setTable("tb_info_consulta");
  $conn->setFields("info_cpf, info_ip, info_browser, info_so");
  $conn->setDados("'$cpf', '$ipReal', '$navegador', '$sistemaOp'");
  $conn->insert();
}

$arrayUsuarios = array();
$conn->setTable("tb_usuario");
$conn->setFields("*");
$qrUsu = $conn->getDados("ORDER BY idUsuario ASC");
while ($dadosNome = mysql_fetch_assoc($qrUsu)) {
  $arrayUsuarios += [$dadosNome['idUsuario'] => $dadosNome['usu_nome']];
}

$arrayCaixa = array();
$conn->setTable("tb_tipo_caixa");
$conn->setFields("*");
$qrCaixas = $conn->getDados("WHERE caixa_status = 1 ORDER BY idCaixa ASC");
while ($caixas = mysql_fetch_assoc($qrCaixas)) {
  $arrayCaixa += [$caixas['idCaixa'] => $caixas['caixa_nome']];
}

$arrayStatus = array();
$conn->setTable("tb_status");
$conn->setFields("*");
$qrStatus = $conn->getDados("");
while ($row = mysql_fetch_assoc($qrStatus)) {
  $arrayStatus += [$row['idStatus'] => $row['status_valor']];
}

$arrayCodOp = array();
$conn->setTable("tb_codigo_entrada");
$conn->setFields("codE_numero, codE_descricao");
$qrCodE = $conn->getDados("");
while ($row = mysql_fetch_assoc($qrCodE)) {
  $arrayCodOp += [$row['codE_numero'] => $row['codE_descricao']];
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Contribuições - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/AdminLTE.min.css">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="fa/css/font-awesome.min.css">

  <link rel="shortcut icon" href="img/favicon.png">

  <script src="js/jquery.min.js"></script>
  <script src="js/jquery.mask.min.js"></script>
  <script src="js/utils.js"></script>
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>  
  <style type="text/css">
    .box-login{
      max-width: 50rem; position: absolute; top: 15%; left: 15%; right: 15%;
    }
  </style>

  <meta property="og:title" content="Consulta de contribuições - @@IGREJA_NOME_CURTO@@">
  <meta property="og:type" content="website">
  <meta property="og:url" content="https://gestao.ieadscpi.com.br/consultar-contribuicoes">
  <meta property="og:image" content="https://gestao.ieadscpi.com.br/img/logom.png">
  <meta property="og:site_name" content="@@IGREJA_NOME_CURTO@@">
  <meta property="og:description" content="Consulta de contribuções dos Membros da @@IGREJA_NOME_CURTO@@.">

  <?php @include_once("analytics.php"); ?>
</head>
<body class="hold-transition login-page">
  <div class="wrapper">
    <?php if($acessoPOST == 0){ ?>
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-12">
            <h3 class="font-ssp">Contribuições <a class="btn btn-default pull-right" href="consultar-contribuicoes"><span class="fa fa-plus-circle" aria-hidden="true"></span> Nova Consulta</a></h3>
          </div>
        </div>
      </section>
      <section class="content">
        <div class="row">
          <section class="col-md-12">
            <div class="box box-danger">
              <div class="box-body">
                <div class="alert alert-danger cent">
                  <h1>ACESSO NEGADO!</h1>
                </div>
              </div>
            </div>
          </section>
        </div>
      </section>
    <?php }else{ ?>
      <?php if($totalCont == 0){ ?>
        <div class="box-login cent">
          <div class="login-box-body">
            <div class="alert alert-warning cent">
              <h3><b>Nenhum cadastro encontrado para a Matrícula e/ou CPF informados.</b></h3>
            </div>
            <h5><b>Informe sua Matrícula e seu CPF para tentar novamente</b></h5><br>

            <form action="contribuicoes" method="POST">
              <div class="form-group has-feedback">
                <input type="text" name="matricula" id="matricula" class="form-control validNumber" placeholder="Digite o número da sua Matrícula" required>
                <span class="glyphicon glyphicon-user form-control-feedback"></span>
              </div>
              <div class="form-group has-feedback">
                <input type="text" name="cpf" id="cpf" class="form-control validNumber validCPF" placeholder="Digite seu CPF. Apenas números">
                <span class="glyphicon glyphicon-password form-control-feedback"></span>
              </div>
              <div class="form-group cent">
                <div class="col-md-12 c-captcha">
                  <div class="g-recaptcha" data-sitekey="@@RECAPTCHA_SITE@@" style="transform:scale(0.8);transform-origin:0 0">
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-xs-12">
                  <br>
                  <button type="submit" class="btn btn-primary btn-block btn-flat">Prosseguir</button>
                </div>
              </div>
            </form>
            <br>
            <br><br>
          </div>
        </div>
      <?php }else{ ?>
        <section class="content-header" style="padding-top: 0;">
          <div class="row">
            <div class="col-lg-12">
              <h3 class="font-ssp">Contribuições <a class="btn btn-default pull-right" href="consultar-contribuicoes"><span class="fa fa-plus-circle" aria-hidden="true"></span> Nova Consulta</a></h3>
            </div>
          </div>
        </section>
        <section class="content">
          <div class="row">
            <section class="col-md-12">
              <div class="box box-warning">
                <div class="box-body">
                  <div class="row">
                    <div class="col-md-12">
                      <h4><i class="icon fa fa-info-circle"></i>  Atenção </h4>
                      <p>Esta página contém todas as contribuições do Membro registradas no sistema de gestão da @@IGREJA_NOME_CURTO@@. Para que o nome do Membro apareça corretamente, é necessário que este esteja com o seu cadastro junto à Secretaria da Igreja totalmente regularizado, sendo o CPF a principal informação. <br>
                      Caso haja alguma divergência de informação, favor entrar em contato com o Tesoureiro (a) local. </p>
                      <h4><i class="icon fa fa-warning"></i>  Importante </h4>
                      <p>Para membros que não possuíam cadastro no sistema, <b>apenas aparecerão as contribuições posteriores à data de cadastro</b>.</p>
                    </div>
                  </div>
                </div>
              </div>
            </section>
            <section class="col-md-12">
              <div class="box box-primary">
                <div class="box-body">
                  <div class="row">
                    <form class="form form-horizontal">
                      <div class="col-md-2 cent">
                        <img src="<?=$dadosMembro['mem_foto']?>" class="img-thumbnail" style="max-height: 200px;">
                      </div>
                      <div class="col-md-10">
                        <div class="form-group">
                          <label class="col-md-1 control-label" for="nome">Nome</label>
                          <div class="col-md-6">
                            <p class="form-control-static"><?=$dadosMembro['mem_nome']?></p>
                          </div>
                          <label class="col-md-1 control-label" for="nome">Status</label>
                          <div class="col-md-2">
                            <p class="form-control-static"><?=$arrayStatus[$dadosMembro['mem_status']]?></p>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-1 control-label">CPF</label>
                          <div class="col-md-4">
                            <p class="form-control-static"><?=$cpfMembro?></p>
                          </div>
                          <label class="col-md-1 control-label">RG</label>
                          <div class="col-md-3">
                            <p class="form-control-static"><?=$dadosMembro['mem_rg']?></p>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-1 control-label" for="telefone">Telefone</label>
                          <div class="col-md-3">
                            <p class="form-control-static"><?=$telefoneMembro?> <?=$whats?></p>
                          </div>
                          <label class="col-md-2 control-label" for="nascimento">Data de Nascimento</label>
                          <div class="col-md-2">
                            <p class="form-control-static"><?=date('d/m/Y', strtotime($dadosMembro['mem_nascimento']))?></p>
                          </div>
                        </div>
                        <div class="form-group">
                          <label class="col-md-1 control-label" for="cong">Congregação</label>
                          <div class="col-md-3">
                            <p class="form-control-static"><?=$arrayCong[$dadosMembro['comp_congregacao']]?></p>
                          </div>
                        </div>
                      </div>
                    </form>
                  </div>
                  <br><br>
                  <div class="row">
                    <div class="col-md-12 table-responsive">
                      <table class="table table-condensed table-striped table-bordered table-hover">
                       <thead>
                        <tr>
                          <th class="cent">#</th>
                          <th>Nome</th>
                          <th class="cent">Data</th>
                          <th class="cent">Valor</th>
                          <th class="cent">Operação</th>
                          <th class="cent">Caixa</th>
                          <th>Tesoureiro</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php while($dadosCont = mysql_fetch_assoc($qrContribuicoes)){ ?>
                          <tr>
                            <td class="cent"><?=$cont?></td>
                            <td><?=$dadosCont['ent_nomeContribuinte']?></td>
                            <td class="cent"><?=date("d/m/Y", strtotime($dadosCont['ent_data']))?></td>
                            <td class="cent">R$ <?=number_format($dadosCont['ent_valor'],2,',','.')?></td>
                            <td class="cent"><?=$arrayCodOp[$dadosCont['ent_idOperacao']]?></td>
                            <td class="cent"><?=$arrayCaixa[$dadosCont['ent_idCaixa']]?></td>
                            <td><?=$arrayUsuarios[$dadosCont['ent_idUsuario']]?></td>
                          </tr>
                          <?php 
                          $cont++;
                        } 
                        ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </section>
        </div>
      </section>
    <?php } ?>
  <?php } ?>

</div>

</body>
</html>