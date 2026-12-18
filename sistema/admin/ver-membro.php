<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../verificaSessao.php");
session_start();
verifica();
testeNivel(1);
@include_once("../bd/ManipulaDados.php");
@include_once("../bd/utils.php");
$idUser = $_SESSION['idUsuario'];
@$idMembro = $_REQUEST['codigo_membro'];

$conn = new ManipulaDados();
$conn->setTable("tb_membro");
$conn->setFields("*");
$qrDadosUsuario = $conn->getDados("WHERE idMembro = $idMembro");
$dadosMembro = mysql_fetch_assoc($qrDadosUsuario);
$whats = $dadosMembro['mem_whats']==1?'<i class="fa fa-whatsapp"></i>':'';
$sexo = $dadosMembro['mem_sexo']==1?'Masculino' : 'Feminino';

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
  }elseif(strlen($telMembro)>11){
    $telefoneMembro = $telMembro;
  }else{
    $telefoneMembro ="Não Cadastrado";
  }
}else{
  $telefoneMembro ="Não Cadastrado";
}

$conn->setTable("tb_endereco");
$conn->setFields("*");
$qrEndereco = $conn->getDados("WHERE end_idMembro = $idMembro");
$endereco = mysql_fetch_assoc($qrEndereco);

$conn->setTable("tb_complemento");
$conn->setFields("*");
$qrComplemento = $conn->getDados("WHERE comp_idMembro = $idMembro");
$totalMembro = mysql_num_rows($qrComplemento);
$dadosComp = mysql_fetch_assoc($qrComplemento);
$filhos = $dadosComp['comp_filhos']=='Sim'?'Sim':'Não';
$batismo = ValidaDate($dadosComp['comp_dataBatismo'])?'Sim':'Não';
$batismoES = $dadosComp['comp_batismoES']==''?'Não':'Sim';
$congregacao = $dadosComp['comp_congregacao'];

if(ValidaDate($dadosComp['comp_dataBatismo'])){
  $dataBatismo = date('d/m/Y', strtotime($dadosComp['comp_dataBatismo']));
}else{
  $dataBatismo = '';
}

if(ValidaDate($dadosComp['comp_dataConversao'])){
  $dataConversao = date('d/m/Y', strtotime($dadosComp['comp_dataConversao']));
}else{
  $dataConversao = '';
}

if(ValidaDate($dadosMembro['mem_nascimento'])){
  $dataNascimento = date('d/m/Y', strtotime($dadosMembro['mem_nascimento']));
}else{
  $dataNascimento = '';
}

if(ValidaDate($dadosComp['comp_dataAdmissao'])){
  $dataAdmissao = date('d/m/Y', strtotime($dadosComp['comp_dataAdmissao']));
}else{
  $dataAdmissao = '';
}

$conn->setTable("tb_ocorrencia INNER JOIN tb_membro ON(idMembro = oc_idMembro)");
$conn->setFields("*");
$qrOcorr = $conn->getDados("WHERE oc_idMembro = $idMembro");
$totalOcorr = mysql_num_rows($qrOcorr);

$arrayStatus = array();
$conn->setTable("tb_status");
$conn->setFields("*");
$qrStatus = $conn->getDados("");
while ($row = mysql_fetch_assoc($qrStatus)) {
  $arrayStatus += [$row['idStatus'] => $row['status_valor']];
}

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Detalhes do Cadastro do Membro - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/date/jquery.min.js"></script>
  <script src="../js/date/bootstrap.min.js"></script>
  <script src="../js/jquery.mask.js" type="text/javascript"></script>
  <script src="../js/jquery.mask.min.js" type="text/javascript"></script>
  <script type="text/javascript" src="../js/bootstrap-filestyle.js"></script>
</head>
<body class="hold-transition skin-red sidebar-mini">
  <div class="wrapper">

    <?php @include_once("Menu.php"); ?>
    <div class="content-wrapper">
      <section class="content-header" style="padding-top: 0;">
        <div class="row">
          <div class="col-lg-12">
            <h3>Detalhes do Cadastro de Membro <a class="btn btn-default pull-right" href="listar-membros"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <?php if($totalMembro == 0){ ?>
        <section class="content">
          <div class="row">
            <section class="col-lg-12">
              <div class="alert alert-danger cent">
                <h2>Cadastro incompleto</h2>
                <p style="font-size:15px;margin:10px 0 0">Este membro está no sistema, mas os dados complementares
                (congregação, estado civil, batismo) não foram gravados — o cadastro parou no meio.</p>
                <p style="font-size:15px;margin:8px 0 0">Abra <b>Alterar</b> na lista de membros, preencha o que falta e salve.
                Se o erro voltar a aparecer, o motivo fica anotado em Administração &rarr; Falhas do sistema.</p>
                <!-- cadastro incompleto -->
              </div>
            </section>
          </div>
        </section>
      <?php }else{ ?>
        <section class="content">
          <div class="row">
            <section class="col-lg-12">
              <div class="box box-info">
                <form class="form form-horizontal">
                  <div class="box-body">
                    <fieldset>
                      <br>
                      <legend>Dados Pessoais</legend>
                      <div class="form-group">
                        <label class="col-md-2 control-label" for="nome">Nome</label>
                        <div class="col-md-6">
                          <p class="form-control-static"><?=$dadosMembro['mem_nome']?></p>
                        </div>
                        <label class="col-md-1 control-label" for="nome">Status</label>
                        <div class="col-md-2">
                          <p class="form-control-static"><?=$arrayStatus[$dadosMembro['mem_status']]?></p>
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="col-md-2 control-label" for="cpf">CPF</label>
                        <div class="col-md-4">
                          <p class="form-control-static"><?=$cpfMembro?></p>
                        </div>
                        <label class="col-md-1 control-label" for="rg">RG</label>
                        <div class="col-md-3">
                          <p class="form-control-static"><?=$dadosMembro['mem_rg']?></p>
                        </div>
                      </div>
                      <script src="../js/validarcpf.js"></script>
                      <div class="form-group">
                        <label class="col-md-2 control-label" for="email">E-Mail</label>
                        <div class="col-md-4">
                          <p class="form-control-static"><?=$dadosMembro['mem_email']?></p>
                        </div>
                        <label class="col-md-1 control-label" for="sexo">Sexo</label>
                        <div class="col-md-3"> 
                          <p class="form-control-static"><?=$sexo?></p>
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="col-md-2 control-label" for="telefone">Telefone</label>
                        <div class="col-md-3">
                          <p class="form-control-static"><?=$telefoneMembro?> <?=$whats?></p>
                        </div>
                        <label class="col-md-2 control-label" for="dataBatismo">Data de Nascimento</label>
                      <div class="col-md-2">
                        <p class="form-control-static"><?=$dataNascimento?></p>
                      </div>
                      </div>
                      <div class="form-group" id="input-resumo">
                        <label class="col-md-2 control-label" for="imagem">Foto</label>
                        <div class="col-md-6">
                          <img src="../<?=($dadosMembro['mem_foto'] ?: "img/user-default.png")?>" class="img-thumbnail" style="max-height: 200px;">
                        </div>
                      </div>

                    </fieldset>
                    <fieldset>
                      <legend>Endereço</legend>
                      <div class="form-group">
                        <label class="col-md-2 control-label" for="logradouro">Logradouro</label>
                        <div class="col-md-5">
                          <p class="form-control-static"><?=$endereco['end_logradouro']?></p>
                        </div>
                        <label class="col-md-1 control-label" for="numero">Número</label>
                        <div class="col-md-1">
                          <p class="form-control-static"><?=$endereco['end_numero']?></p>
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="col-md-2 control-label" for="bairro">Bairro</label>
                        <div class="col-md-2">
                          <p class="form-control-static"><?=$endereco['end_bairro']?></p>
                        </div>
                        <label class="col-md-1 control-label" for="cidade">Cidade</label>
                        <div class="col-md-2">
                          <p class="form-control-static"><?=$endereco['end_cidade']?></p>
                        </div>
                        <label class="col-md-1 control-label" for="estado">Estado</label>
                        <div class="col-md-2">
                          <p class="form-control-static"><?=$endereco['end_estado']?></p>
                        </div>
                      </div>
                    </fieldset>
                    <fieldset>
                      <legend>Complemento</legend>

                      <div class="form-group">
                        <label class="col-md-2 control-label" for="naturalidade">Naturalidade</label>
                        <div class="col-md-4">
                          <p class="form-control-static"><?=$dadosComp['comp_naturalidade']?></p>
                        </div>

                        <label class="col-md-2 control-label" for="estadoCivil">Estado Civil</label>
                        <div class="col-md-2">
                          <p class="form-control-static"><?=$dadosComp['comp_estadoCivil']?></p>
                        </div>
                      </div>

                      <?php if($dadosComp['comp_estadoCivil']=='Casado'){ ?>
                        <div class="form-group" id="selec-conj">
                          <label class="col-md-2 control-label" for="conjuge">Cônjuge</label>
                          <div class="col-md-4">
                            <p class="form-control-static"><?=$dadosComp['comp_conjuge']?></p>
                          </div>
                          <label class="col-md-2 control-label" for="conjuge">Cônjuge Evangélico</label>
                          <div class="col-md-2">
                            <p class="form-control-static"><?=$dadosComp['comp_evConjuge']?></p>
                          </div>
                        </div>
                      <?php } ?>

                      <div class="form-group">
                        <label class="col-md-2 control-label" for="escolaridade">Escolaridade</label>
                        <div class="col-md-3">
                          <p class="form-control-static"><?=$dadosComp['comp_escolaridade']?></p>
                        </div>

                        <label class="col-md-2 control-label" for="profissao">Profissão</label>
                        <div class="col-md-3">
                          <p class="form-control-static"><?=$dadosComp['comp_profissao']?></p>
                        </div>
                      </div>
                      <div class="form-group">
                        <label class="col-md-2 control-label" for="filhos">Filhos</label>
                        <div class="col-md-2"> 
                          <p class="form-control-static"><?=$filhos?></p>
                        </div>
                        <?php if($filhos == "Sim"){ ?>
                          <label class="col-md-1 control-label" for="numFilhos">Quantidade</label>
                          <div class="col-md-3">
                            <p class="form-control-static"><?=$dadosComp['comp_numFilhos']?></p>
                          </div>
                        <?php } ?>
                      </div>

                      <div class="form-group">
                        <label class="col-md-2 control-label" for="pai">Pai</label>
                        <div class="col-md-4">
                          <p class="form-control-static"><?=$dadosComp['comp_pai']?></p>
                        </div>
                      </div>

                      <div class="form-group">
                        <label class="col-md-2 control-label" for="mae">Mãe</label>
                        <div class="col-md-8">
                          <p class="form-control-static"><?=$dadosComp['comp_mae']?></p>
                        </div>
                      </div>

                      <div class="form-group">
                        <label class="col-md-2 control-label" for="dataConversao">Conversão</label>
                        <div class="col-md-2">
                          <p class="form-control-static"><?=$dataConversao?></p>
                        </div>

                        <label class="col-md-1 control-label" for="batismo">Batismo</label>
                        <div class="col-md-1"> 
                          <p class="form-control-static"><?=$batismo?></p>
                        </div>
                        <label class="col-md-3 control-label" for="batismo">Batismo com Espírito Santo</label>
                        <div class="col-md-1">
                          <p class="form-control-static"><?=$batismoES?></p>
                        </div>
                      </div>

                      <?php if($batismo=="Sim"){ ?>
                        <div class="form-group">
                          <label class="col-md-2 control-label" for="dataBatismo">Data de Batismo</label>
                          <div class="col-md-2">
                            <p class="form-control-static"><?=$dataBatismo?></p>
                          </div>

                          <label class="col-md-1 control-label" for="localBatismo">Local</label>
                          <div class="col-md-3">
                           <p class="form-control-static"><?=$dadosComp['comp_localBatismo']?></p>
                         </div>
                       </div>
                     <?php } ?>

                     <?php

                     if(isset($dadosComp['comp_congregacao'])){
                      $congCad = $dadosComp['comp_congregacao'];
                      $conn->setTable("tb_congregacao");
                      $conn->setFields("*");
                      $qrCong = $conn->getDados("WHERE idCongregacao = $congCad");
                      $cg = mysql_fetch_assoc($qrCong);
                      $nomeCong = $cg['cong_nome'];
                    }else{
                      $nomeCong = "Congregação não cadastrada!";
                    }
                    ?>
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="congregacao">Congregação</label>
                      <div class="col-md-3">
                        <p class="form-control-static"><?=$nomeCong?></p>
                      </div>
                      <label class="col-md-2 control-label" for="dataBatismo">Data de Admissão</label>
                      <div class="col-md-2">
                        <p class="form-control-static"><?=$dataAdmissao?></p>
                      </div>
                    </div>

                    <?php 
                    $conn->setTable("tb_cargo");
                    $conn->setFields("*");
                    $qrCargo = $conn->getDados("WHERE cargo_idMembro = $idMembro");
                    while($dadosCargo = mysql_fetch_assoc($qrCargo)){

                      ?>
                      <div class="form-group">
                        <?php if($dadosCargo['cargo_tipo'] == 1){?>
                          <label class="col-md-2 control-label" for="pastor">Cargo Eclesiástico</label>
                        <?php }else{ ?>
                          <label class="col-md-2 control-label" for="pastor">Cargo Funcional</label>
                        <?php } ?>   
                        <div class="col-md-3">
                          <p class="form-control-static"><?=$dadosCargo['cargo_valor']?></p>
                        </div>

                        <label class="col-md-1 control-label" for="congregacao">Início</label>
                        <div class="col-md-2">
                          <p class="form-control-static"><?=$dadosCargo['cargo_entrada']?></p>
                        </div>

                        <label class="col-md-1 control-label" for="congregacao">Fim</label>
                        <div class="col-md-2">
                          <?php if($dadosCargo['cargo_saida']==''){ ?>
                            <p class="form-control-static">Atual</p>
                          <?php }else{ ?>
                            <p class="form-control-static"><?=$dadosCargo['cargo_saida']?></p>
                          <?php } ?>
                        </div>
                      </div>
                    <?php } ?>

                  </fieldset>

                  <fieldset>
                    <legend>Ocorrências</legend>
                    <?php if($totalOcorr == 0){ ?>
                      <div class="callout callout-success">
                        <p>Nenhuma ocorrência registrada!</p>
                      </div>
                    <?php }else{ ?>
                      <div class="box box-warning">
                        <div class="box-body table-responsive">
                          <table class="table table-condensed table-striped table-bordered table-hover">
                           <thead>
                            <tr>
                              <th width="50%">Nome</th>
                              <th class="cent">Título</th>
                              <th class="cent">Data</th>
                              <th class="cent" colspan="2" width="15%">Opções</th>
                            </tr>
                          </thead>
                          <tbody>
                            <?php
                            while($result = mysql_fetch_assoc($qrOcorr)){
                              echo "<tr>
                              <td style='vertical-align: middle;'>".$result['mem_nome']."</td>
                              <td style='vertical-align: middle;' class='cent'>".$result['oc_titulo']."</td>
                              <td style='vertical-align: middle;' class='cent'>".date('d/m/Y', strtotime($result['oc_data']))."</td>
                              <td class='cent' style='vertical-align: middle;' width='8%'><a href=\"ver-ocorrencia?id=".$result['idOcorrencia']."\" class=\"btn btn-gsdk btn-primary-gsdk cent\"> Ver</a></td>
                              <td class='cent' style='vertical-align: middle;' width='8%'><a href=\"alterar-ocorrencia?id=".$result['idOcorrencia']."\" class=\"btn btn-gsdk btn-default-gsdk cent\"> Alterar</a></td>
                              </tr>";
                            } ?>
                          </tbody>
                        </table>
                      </div>
                    </div>
                  <?php } ?>
                </fieldset>
              </div>
              <div class="box-footer clearfix">
                <div class="col-md-10">
                  <a href="FichaCadastral?codigo_membro=<?=$idMembro?>" class="pull-right btn btn-info" target="_blank"><i class="fa fa-newspaper-o"></i> Ficha Cadastral</a>
                </div>
                <div class="col-md-2">
                  <a href="alterar-membro?codigo_membro=<?=$idMembro?>" class="pull-right btn btn-primary"><i class="fa fa-edit"></i> Alterar</a>
                </div>
              </div>
            </form>
          </div>

        </section>
      </div>
    </section>
  <?php } ?>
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