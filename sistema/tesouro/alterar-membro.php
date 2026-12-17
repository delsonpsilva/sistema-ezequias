<?php require_once __DIR__.'/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../bd/utils.php");
@include_once("../verificaSessao.php");
@include_once("../absolut.php");
session_start();
verifica();
testeNivel(4);

$idMembro = @$_REQUEST["codigo_membro"];
$idCong = $_SESSION["congregacao"];
$conn = new ManipulaDados();

$conn->setTable("tb_membro");
$conn->setFields("*");
$qrDadosPessoais = $conn->getDados("WHERE idMembro = $idMembro");
$dadosMembro = mysql_fetch_assoc($qrDadosPessoais);

$conn->setTable("tb_endereco");
$conn->setFields("*");
$qrEndereco = $conn->getDados("WHERE end_idMembro = $idMembro");
$dadosEnd = mysql_fetch_assoc($qrEndereco);

$conn->setTable("tb_complemento");
$conn->setFields("*");
$qrComplemento = $conn->getDados("WHERE comp_idMembro = $idMembro AND comp_congregacao = $idCong");
$totalMembro = mysql_num_rows($qrComplemento);
$dadosComp = mysql_fetch_assoc($qrComplemento);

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

$conn->setTable("tb_congregacao");
$conn->setFields("*");
$qrCong = $conn->getDados("ORDER BY cong_nome ASC");

$conn->setTable("tb_status");
$conn->setFields("*");
$qrStatus = $conn->getDados("ORDER BY idStatus ASC");

?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Alterar Membro - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/bootstrap-datepicker.css" >

  <link rel="shortcut icon" href="../img/favicon.png">

  <script src="../js/jquery.min2.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/bootstrap-filestyle.js" type="text/javascript"></script>
  <script src="../js/bootstrap-datepicker.js" type="text/javascript"></script>
  <script src="../js/jquery.mask.js" type="text/javascript"></script>
  <script src="../js/jquery.mask.min.js" type="text/javascript"></script>

  <script type="text/javascript">
   $(document).ready(function(){
     $("#btn-eclesiastico").click(function(event) {
      $($(this)).before("<div class='form-group'><label class='col-md-2 control-label' for='cargoEclesiastico'>Cargo Eclesiástico</label><div class='col-md-3'><select name='cargoEclesiastico[]' id='cargoEclesiastico' class='form-control input-md'><option value='Membro'>Membro</option><option value='Congregado'>Congregado</option><option value='Auxiliar'>Auxiliar</option><option value='Diácono'>Diácono</option><option value='Presbítero'>Presbítero</option><option value='Missionário'>Missionário</option><option value='Evangelista'>Evangelista</option><option value='Pastor'>Pastor</option></select></div><div id='dadosEV'><label class='col-md-1 control-label' for='inicioCargoEclesiastico'>Início</label><div class='col-md-2'><input name='inicioCargoEclesiastico[]' id='inicioCargoEclesiastico' type='text' placeholder='dd/mm/aaaa' class='form-control input-md date'></div><label class='col-md-1 control-label' for='fimCargoEclesiastico'>Fim</label><div class='col-md-2'><input name='fimCargoEclesiastico[]' id='fimCargoEclesiastico' type='text' placeholder='dd/mm/aaaa' class='form-control input-md date'></div></div></div>");
    });
   });
 </script>

 <script type="text/javascript">
   $(document).ready(function(){
     $("#btn-funcional").click(function(event) {
      $($(this)).before("<div class='form-group'><label class='col-md-2 control-label' for='cargoFuncional'>Cargo Funcional</label><div class='col-md-3'><select name='cargoFuncional[]' id='cargoFuncional' class='form-control input-md'><option value='ND'>ND</option><option value='Tesoureiro'>Tesoureiro</option><option value='Secretário'>Secretário</option><option value='Secretário de Missões'>Secretário de Missões</option><option value='Conselheiro Fiscal'>Conselheiro Fiscal</option><option value='Líder de Mocidade'>Líder de Mocidade</option><option value='Departamento de Mocidade'>Departamento de Mocidade</option><option value='Líder das Senhoras'>Líder das Senhoras</option><option value='Departamento das Senhoras'>Departamento das Senhoras</option><option value='Superintendente da EBD'>Superintendente da EBD</option><option value='Departamento da EBD'>Departamento da EBD</option><option value='Músico'>Músico</option><option value='Porteiro'>Porteiro</option><option value='Zelador'>Zelador</option></select></div><div id='dadosFC'><label class='col-md-1 control-label' for='inicioCargoFuncional'>Início</label><div class='col-md-2'><input name='inicioCargoFuncional[]' id='inicioCargoFuncional' type='text' placeholder='dd/mm/aaaa' class='form-control input-md date'></div><label class='col-md-1 control-label' for='fimCargoFuncional'>Fim</label><div class='col-md-2'><input name='fimCargoFuncional[]' id='fimCargoFuncional' type='text' placeholder='dd/mm/aaaa' class='form-control input-md date'></div></div></div>");
    });
   });
 </script>

 <script type="text/javascript">
  $(document).ready(function() {
    $('.validDate').mask('00/00/0000');
    $("#selec-conj").hide();
    $('#qt-filhos').hide();
    $('.dadosEV').hide();
    $('#dadosFC').hide();
    $('#dadosBatismo').hide();
  });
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
  function blockBtn(){
    $("#btn-salvar").prop('disabled', true);
  }
  function muda(el, id) {
    document.getElementById(id).disabled = !el.checked;
  }

  function mostraCampo(valor){
    if(valor == "Casado"){
      $('#selec-conj').fadeIn(500);
    } else {
      $('#selec-conj').fadeOut(500);
    }
  }

  function mostraCampoQ(valor){
    if(valor == "Sim"){
      $('#qt-filhos').fadeIn(500);
    } else {
      $('#qt-filhos').fadeOut(500);
    }
  }

  function mostraCampoE(valor){
    if(valor != "Membro" && valor != "Congregado"){
      $('.dadosEV').fadeIn(500);
    } else {
      $('.dadosEV').fadeOut(500);
    }
  }

  function mostraCampoF(valor){
    if(valor != "ND"){
      $('#dadosFC').fadeIn(500);
    } else {
      $('#dadosFC').fadeOut(500);
    }
  }

  function mostraCampoB(valor){
    if(valor == "Sim"){
      $('#dadosBatismo').fadeIn(500);
    } else {
      $('#dadosBatismo').fadeOut(500);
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
            <h3>Alterar membro <a class="btn btn-default pull-right" href="listar-membros"><span class="glyphicon glyphicon-arrow-left" aria-hidden="true"></span> Voltar</a></h3>
          </div>
        </div>
      </section>
      <?php if($totalMembro == 0){ ?>
        <section class="content">
          <div class="row">
            <section class="col-lg-12">
              <div class="alert alert-danger cent">
                <h2>Acesso negado!</h2>
              </div>
            </section>
          </div>
        </section>
      <?php }else{ ?>
        <section class="content">
          <div class="row">
            <section class="col-lg-12">
              <div class="box box-info">
              <form class="form form-horizontal" action="AlterarMembro" method="POST" enctype="multipart/form-data">
                <div class="box-body">
                  <fieldset>
                    <br>
                    <legend>Dados Pessoais</legend>
                    <input type="hidden" name="idMembro" value="<?=$idMembro?>">
                    <div class="form-group">
                      <label class="col-md-2 control-label" for="nome">Nome</label>
                      <div class="col-md-8">
                        <input id="nome" name="nome" type="text"  placeholder="Digite o nome do membro" class="form-control input-md" value="<?=$dadosMembro['mem_nome']?>">
                      </div>
                    </div>
                    <div class="form-group">
                     <label class="col-md-2 control-label" for="rg">RG</label>
                     <div class="col-md-2">
                      <input id="rg" name="rg" type="text"  placeholder="Digite o RG" class="form-control input-md" value="<?=$dadosMembro['mem_rg']?>">
                    </div>
                    <label class="col-md-1 control-label" for="emissor">Emissor</label>
                    <div class="col-md-2">
                      <input id="emissor" name="emissor" type="text" placeholder="Órgão emissor" class="form-control input-md" value="<?=$dadosMembro['mem_emissorRg']?>">
                    </div>
                    <label class="col-md-1 control-label" for="cpf">CPF</label>
                    <div class="col-md-2">
                      <input type="text" name="cpf" id="cpf" maxlength="11" minlength="11" onkeypress='return SomenteNumero(event)'  placeholder="Digite o CPF" class="form-control input-md" value="<?=$dadosMembro['mem_cpf']?>">
                      <div id="iconeCarregando" class="pull-left"></div>
                    </div>
                  </div>
                  <div class="form-group">
                    <label class="col-md-2 control-label" for="email">E-Mail</label>
                    <div class="col-md-6">
                      <input id="email" name="email" type="text"  placeholder="Digite o e-mail do membro" class="form-control input-md" value="<?=$dadosMembro['mem_email']?>">
                    </div>
                    <label class="col-md-1 control-label" for="sexo">Sexo</label>
                    <div class="col-md-3"> 
                      <?php if($dadosMembro['mem_sexo']==1){ ?>
                        <label class="radio-inline" for="radios-0">
                          <input type="radio"  name="sexo" id="radios-0" value="1" checked>
                          M
                        </label>
                      <?php }else{ ?>
                        <label class="radio-inline" for="radios-0">
                          <input type="radio"  name="sexo" id="radios-0" value="1">
                          M
                        </label>
                      <?php } ?>
                      <?php if($dadosMembro['mem_sexo']==2){ ?>
                        <label class="radio-inline" for="radios-1">
                          <input type="radio"  name="sexo" id="radios-1" value="2" checked>
                          F
                        </label>
                      <?php }else{ ?>
                        <label class="radio-inline" for="radios-1">
                          <input type="radio"  name="sexo" id="radios-1" value="2">
                          F
                        </label>
                      <?php } ?>
                    </div>
                  </div>
                  <div class="form-group">
                    <label class="col-md-2 control-label" for="telefone">Telefone</label>
                    <div class="col-md-3">
                      <input name="telefone" id="telefone" type="text"  placeholder="Digite o telefone do membro" class="form-control input-md phone" maxlength="15" value="<?=$dadosMembro['mem_telefone']?>">
                    </div>
                    <?php if($dadosMembro['mem_whats']==1){ ?>
                      <div class="col-md-1"><label class="checkbox-inline" for="checkboxes-0">
                        <input type="checkbox" name="whats" id="checkboxes-0" value="1" checked>WhatsApp?</label>
                      </div>
                    <?php }else{ ?>
                      <div class="col-md-1"><label class="checkbox-inline" for="checkboxes-0">
                        <input type="checkbox" name="whats" id="checkboxes-0" value="1">WhatsApp?</label>
                      </div>
                    <?php } ?>
                    <label class="col-md-2 control-label" for="nascimento">Data de Nascimento</label>
                    <div class="col-md-2">
                      <div class="input-group-edt date">
                        <input type="text" name="nascimento" id="nascimento" class="form-control input-md validDate" autocomplete="off" onkeypress='return SomenteNumero(event)' value="<?=$dataNascimento?>"> <span class="input-group-addon"><i class="glyphicon glyphicon-th"></i></span>
                      </div>
                    </div>
                  </div>
                  <div class="form-group" id="input-resumo">
                    <label class="col-md-2 control-label" for="imagem">Foto</label>
                    <div class="col-md-4">
                      <input id="imagem" name="imagem[]" type="file" class="form-control input-md filestyle" data-buttonText="Escolher Arquivo" data-size="md">
                    </div>
                    <label class="col-md-1 control-label" for="status">Status</label>
                    <div class="col-md-3">
                      <select id="status" name="status" class="form-control input-md">
                        <?php
                        while($dadosStatus = mysql_fetch_assoc($qrStatus)){
                          ?>
                          <option value="<?=$dadosStatus['idStatus']?>"><?=$dadosStatus['status_valor']?></option>
                        <?php } ?>
                      </select>
                    </div>
                  </div>
                  <div class="form-group">
                    <div class="col-md-12" style="margin-top: 4rem; margin-bottom: 3rem;">
                      <label class="col-md-2 control-label" for="imagem">Imagem Atual</label>
                      <div class="col-md-2">
                        <img src="../<?=($dadosMembro['mem_foto'] ?: "img/user-default.png")?>" class="img-responsive">
                      </div>
                    </div>
                    <input type="hidden" name="fotoAtual" value="<?=$dadosMembro['mem_foto']?>">
                  </div>

                </fieldset>
                <fieldset>
                  <legend>Endereço</legend>
                  <div class="form-group">
                    <label class="col-md-2 control-label" for="logradouro">Logradouro</label>
                    <div class="col-md-6">
                      <input name="logradouro" id="logradouro" type="text" placeholder="Rua / Avenida / Travessa / etc" class="form-control input-md" value="<?=$dadosEnd['end_logradouro']?>">
                    </div>
                    <label class="col-md-1 control-label" for="numero">Número</label>
                    <div class="col-md-1">
                      <input name="numero" id="numero" type="text" placeholder="nº" class="form-control input-md" onkeypress='return SomenteNumero(event)' value="<?=$dadosEnd['end_numero']?>">
                    </div>
                  </div>
                  <div class="form-group">
                    <label class="col-md-2 control-label" for="bairro">Bairro</label>
                    <div class="col-md-2">
                      <input name="bairro" id="bairro" type="text" placeholder="Nome do bairro" class="form-control input-md" value="<?=$dadosEnd['end_bairro']?>">
                    </div>
                    <label class="col-md-1 control-label" for="cidade">Cidade</label>
                    <div class="col-md-2">
                      <input name="cidade" id="cidade" type="text" placeholder="Nome da cidade" class="form-control input-md" value="<?=$dadosEnd['end_cidade']?>">
                    </div>
                    <label class="col-md-1 control-label" for="estado">Estado</label>
                    <div class="col-md-2">
                      <select name="estado" id="estado" class="form-control input-md">
                        <option value="AC">Acre</option>
                        <option value="AL">Alagoas</option>
                        <option value="AM">Amazonas</option>
                        <option value="AP">Amapá</option>
                        <option value="BA">Bahia</option>
                        <option value="CE">Ceará</option>
                        <option value="DF">Distrito Federal</option>
                        <option value="ES">Espírito Santo</option>
                        <option value="GO">Goiás</option>
                        <option value="MA">Maranhão</option>
                        <option value="MG">Minas Gerais</option>
                        <option value="MS">Mato Grosso do Sul</option>
                        <option value="MT">Mato Grosso</option>
                        <option value="PA">Pará</option>
                        <option value="PB">Paraíba</option>
                        <option value="PE">Pernambuco</option>
                        <option value="PI">Piauí</option>
                        <option value="PR">Paraná</option>
                        <option value="RJ">Rio de Janeiro</option>
                        <option value="RN">Rio Grande do Norte</option>
                        <option value="RO">Rondônia</option>
                        <option value="RR">Roraima</option>
                        <option value="RS">Rio Grande do Sul</option>
                        <option value="SC">Santa Catarina</option>
                        <option value="SE">Sergipe</option>
                        <option value="SP">São Paulo</option>
                        <option value="TO">Tocantins</option>
                      </select>
                    </div>
                  </div>
                </fieldset>
                <fieldset>
                  <legend>Complemento</legend>

                  <div class="form-group">
                    <label class="col-md-2 control-label" for="naturalidade">Naturalidade</label>
                    <div class="col-md-4">
                      <input id="naturalidade" name="naturalidade" type="text"  placeholder="Cidade de nascimento" class="form-control input-md" value="<?=$dadosComp['comp_naturalidade']?>">
                    </div>

                    <label class="col-md-2 control-label" for="estadoCivil">Estado Civil</label>
                    <div class="col-md-2">
                      <?php $selectedEstCivil = $dadosComp['comp_estadoCivil']; ?>
                      <select name="estadoCivil" id="estadoCivil" class="form-control input-md" onchange="mostraCampo(this.value);">
                        <option <?=($selectedEstCivil == 'Solteiro')? 'selected="selected"' : '' ?> value="Solteiro">Solteiro</option>
                        <option <?=($selectedEstCivil == 'Casado')? 'selected="selected"' : '' ?> value="Casado">Casado</option>
                        <option <?=($selectedEstCivil == 'Divorciado')? 'selected="selected"' : '' ?> value="Divorciado">Divorciado</option>
                        <option <?=($selectedEstCivil == 'Viúvo')? 'selected="selected"' : '' ?> value="Viúvo">Viúvo</option>
                      </select>
                    </div>
                  </div>
                  <?php if($dadosComp['comp_estadoCivil']=="Casado"){ ?>
                    <script type="text/javascript">
                      $(document).ready(function() {
                        $("#selec-conj").show();
                      });
                    </script>
                    <div class="form-group" id="selec-conj">
                      <label class="col-md-2 control-label" for="conjuge">Cônjuge</label>
                      <div class="col-md-6">
                        <input id="conjuge" name="conjuge" type="text" placeholder="Digite o nome do cônjuge" class="form-control input-md" value="<?=$dadosComp['comp_conjuge']?>">
                      </div>
                      <?php if($dadosComp['comp_evConjuge']=="1"){ ?>
                        <div class="col-md-1">
                          <label class="checkbox-inline" for="checkboxes-1">
                            <input type="checkbox" name="conjugeEv" id="checkboxes-1" value="1" checked>Evangélico?
                          </label>
                        </div>
                      <?php }else{ ?>
                        <div class="col-md-1">
                          <label class="checkbox-inline" for="checkboxes-1">
                            <input type="checkbox" name="conjugeEv" id="checkboxes-1" value="1" checked>Evangélico?
                          </label>
                        </div>
                      <?php } ?>
                    </div>
                  <?php }else{ ?>
                    <div class="form-group" id="selec-conj">
                      <label class="col-md-2 control-label" for="conjuge">Cônjuge</label>
                      <div class="col-md-6">
                        <input id="conjuge" name="conjuge" type="text" placeholder="Digite o nome do cônjuge" class="form-control input-md">
                      </div>
                      <div class="col-md-1">
                        <label class="checkbox-inline" for="checkboxes-1">
                          <input type="checkbox" name="conjugeEv" id="checkboxes-1" value="1" checked>Evangélico?
                        </label>
                      </div>
                    </div>
                  <?php } ?>

                  <div class="form-group">
                    <label class="col-md-2 control-label" for="escolaridade">Escolaridade</label>
                    <div class="col-md-3">
                      <select name="escolaridade" id="escolaridade" class="form-control input-md">
                        <option value="ND"></option>
                        <option value="Ens. Fundamental Incompleto">Ens. Fundamental Incompleto</option>
                        <option value="Ens. Fundamental Completo">Ens. Fundamental Completo</option>
                        <option value="Ensino Médio Incompleto">Ensino Médio Incompleto</option>
                        <option value="Ensino Médio Completo">Ensino Médio Completo</option>
                        <option value="Ensino Superior Incompleto">Ensino Superior Incompleto</option>
                        <option value="Ensino Superior Completo">Ensino Superior Completo</option>
                        <option value="Especialista">Especialista</option>
                        <option value="Mestre">Mestre</option>
                        <option value="Doutor">Doutor</option>
                        <option value="Pós Doutor">Pós Doutor</option>
                      </select>
                    </div>

                    <label class="col-md-2 control-label" for="profissao">Profissão</label>
                    <div class="col-md-3">
                      <input id="profissao" name="profissao" type="text"  placeholder="Digite o nome da Profissão" class="form-control input-md" value="<?=$dadosComp['comp_profissao']?>">
                    </div>
                  </div>
                  <div class="form-group">
                    <label class="col-md-2 control-label" for="filhos">Filhos</label>
                    <div class="col-md-2"> 
                      <?php if($dadosComp['comp_filhos']=="Sim"){ ?>
                        <script type="text/javascript">
                          $(document).ready(function() {
                            $("#qt-filhos").show();
                          });
                        </script>
                        <label class="radio-inline" for="radios-2">
                          <input type="radio"  name="filhos" id="radios-2" value="Sim" onchange="mostraCampoQ(this.value);" checked>
                          Sim
                        </label> 
                      <?php }else{ ?>
                        <label class="radio-inline" for="radios-2">
                          <input type="radio"  name="filhos" id="radios-2" value="Sim" onchange="mostraCampoQ(this.value);">
                          Sim
                        </label> 
                      <?php } ?>
                      <?php if($dadosComp['comp_filhos']=="Não"){ ?>
                        <label class="radio-inline" for="radios-3">
                          <input type="radio"  name="filhos" id="radios-3" value="Não" onchange="mostraCampoQ(this.value);" checked>
                          Não
                        </label>
                      <?php }else{ ?>
                        <label class="radio-inline" for="radios-3">
                          <input type="radio"  name="filhos" id="radios-3" value="Não" onchange="mostraCampoQ(this.value);">
                          Não
                        </label>
                      <?php } ?>
                    </div>
                    <div id="qt-filhos">
                      <label class="col-md-1 control-label" for="numFilhos">Quantidade</label>
                      <div class="col-md-3">
                        <input id="numFilhos" name="numFilhos" type="text" placeholder="Quantidade de Filhos" class="form-control input-md" onkeypress='return SomenteNumero(event)' value="<?=$dadosComp['comp_numFilhos']?>">
                      </div>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-md-2 control-label" for="pai">Pai</label>
                    <div class="col-md-8">
                      <input id="pai" name="pai" type="text"  placeholder="Digite o nome do pai" class="form-control input-md" value="<?=$dadosComp['comp_pai']?>">
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-md-2 control-label" for="mae">Mãe</label>
                    <div class="col-md-8">
                      <input id="mae" name="mae" type="text"  placeholder="Digite o nome da mãe" class="form-control input-md" value="<?=$dadosComp['comp_mae']?>">
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-md-2 control-label" for="dataConversao">Conversão</label>
                    <div class="col-md-2">
                      <input name="dataConversao" id="dataConversao" type="text" placeholder="dd/mm/aaaa" class="form-control input-md validDate" onkeypress='return SomenteNumero(event)' value="<?=$dataConversao?>"">
                    </div>

                    <label class="col-md-1 control-label" for="batismo">Batismo</label>
                    <div class="col-md-2"> 
                      <?php if(!empty($dadosComp['comp_dataBatismo'])){ ?>
                        <script type="text/javascript">
                          $(document).ready(function() {
                            $("#dadosBatismo").show();
                          });
                        </script>
                        <label class="radio-inline" for="radios-2">
                          <input type="radio"  name="batismo" id="radios-4" value="Sim" onchange="mostraCampoB(this.value);" checked>
                          Sim
                        </label> 
                      <?php }else{ ?>
                        <label class="radio-inline" for="radios-2">
                          <input type="radio"  name="batismo" id="radios-4" value="Sim" onchange="mostraCampoB(this.value);">
                          Sim
                        </label> 
                      <?php } ?>
                      <?php if(empty($dadosComp['comp_dataBatismo'])){ ?>
                        <label class="radio-inline" for="radios-3">
                          <input type="radio"  name="batismo" id="radios-5" value="Não" onchange="mostraCampoB(this.value);" checked>
                          Não
                        </label>
                      <?php }else{ ?>
                        <label class="radio-inline" for="radios-3">
                          <input type="radio"  name="batismo" id="radios-5" value="Não" onchange="mostraCampoB(this.value);">
                          Não
                        </label>
                      <?php } ?>
                    </div>
                    <div class="col-md-3">
                      <label class="checkbox-inline" for="checkboxes-2">
                        <?php if($dadosComp['comp_batismoES']=="Sim"){ ?>
                          <input type="checkbox" name="batismoES" id="checkboxes-2" value="1" checked>Batismo com Espírito Santo?
                        <?php }else{ ?>
                          <input type="checkbox" name="batismoES" id="checkboxes-2" value="1">Batismo com Espírito Santo?
                        <?php } ?>
                      </label>
                    </div>
                  </div>

                  <div class="form-group" id="dadosBatismo">
                    <label class="col-md-2 control-label" for="dataBatismo">Data de Batismo</label>
                    <div class="col-md-3">
                      <input name="dataBatismo" id="dataBatismo" type="text" placeholder="dd/mm/aaaa" class="form-control input-md validDate" onkeypress='return SomenteNumero(event)' value="<?=$dataBatismo?>"">
                    </div>

                    <label class="col-md-1 control-label" for="localBatismo">Local</label>
                    <div class="col-md-3">
                      <input id="localBatismo" name="localBatismo" type="text" placeholder="Local de batismo" class="form-control input-md" value="<?=$dadosComp['comp_localBatismo']?>">
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-md-2 control-label" for="congregacao">Congregação</label>
                    <div class="col-md-3">
                      <select name="congregacao" id="congregacao" class="form-control input-md">
                        <?php
                        while($dadosC = mysql_fetch_assoc($qrCong)){
                          $select = $dadosComp['comp_congregacao']==$dadosC['idCongregacao']?'selected':'';
                          echo '<option value="'.$dadosC['idCongregacao'].'"'.$select.'>'.$dadosC['cong_nome'].'</option>';
                        }
                        ?>
                      </select>
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="col-md-2 control-label" for="cargoEclesiastico">Cargo Eclesiástico</label>
                    <div class="col-md-2">
                      <a href="#" data-toggle="modal" data-target="#modalCE" class="btn btn-success btn-lg">Alterar</a>
                    </div>
                  </div>
                  <button type="button" id="btn-eclesiastico" style="margin-bottom: 2rem;" class="btn btn-success col-md-offset-2" title="Clique para adicionar um novo cargo"><span class="fa fa-plus-circle"></span> Cargo Eclesiástico</button>

                  <div class="form-group">
                    <label class="col-md-2 control-label" for="cargoFuncional">Cargo Funcional</label>
                    <div class="col-md-2">
                      <a href="#" data-toggle="modal" data-target="#modalFC" class="btn btn-success btn-lg">Alterar</a>
                    </div>
                  </div>
                  <button type="button" id="btn-funcional" style="margin-bottom: 2rem;" class="btn btn-success col-md-offset-2" title="Clique para adicionar um novo cargo"><span class="fa fa-plus-circle"></span> Cargo Funcional</button>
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
    <?php } ?>
  </div>
  <?php @include_once("rodape.php"); ?>
</div>
<!-- ./wrapper -->
<script src="../js/jquery.slimscroll.min.js"></script>
<script src="../js/fastclick.js"></script>
<script src="../js/adminlte.min.js"></script>
<script src="../js/demo.js"></script>

<script>
  document.getElementById("status").value = "<?=$dadosMembro['mem_status']?>";
  document.getElementById("estado").value = "<?=$dadosEnd['end_estado']?>";
  document.getElementById("escolaridade").value = "<?=$dadosComp['comp_escolaridade'];?>";
</script>  

<div class="modal fade" id="modalCE" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="myModalLabel">Alterar Cargo Eclesiástico</h4>
      </div>
      <?php 
      $conn->setTable("tb_cargo");
      $conn->setFields("*");
      $qrCargoEC = $conn->getDados("WHERE cargo_idMembro = $idMembro AND cargo_tipo = 1");
      ?>
      <div class="modal-body">
        <form class="form-horizontal" action="AlterarCargoEC.php" id="formCargoEC">
          <input type="hidden" name="idMembroSelecionado" value="<?=$idMembro?>">
          <?php while($dadosCargoEC = mysql_fetch_assoc($qrCargoEC)){ ?>
            <div id="group_cargo_ec">
              <input type="hidden" name="idCargoEC[]" value="<?=$dadosCargoEC['idCargo']?>">
              <div class="form-group">
                <label class="col-md-4 control-label" for="cargoEclesiastico">Cargo Eclesiástico</label>
                <div class="col-md-5">
                  <select name="cargoEclesiastico[]" id="cargoEclesiastico" class="form-control input-md" onchange="mostraCampoE(this.value);">
                    <?php $selectedCE = $dadosCargoEC['cargo_valor']; ?>
                    <option <?=($selectedCE == 'Membro')? $fieldSelEC = 'selected="selected"' : $fieldSelEC = '' ?> <?=$fieldSelEC?> value="Membro">Membro</option>
                    <option <?=($selectedCE == 'Congregado')? $fieldSelEC = 'selected="selected"' : $fieldSelEC = '' ?> <?=$fieldSelEC?> value="Congregado">Congregado</option>
                    <option <?=($selectedCE == 'Cooperador')? $fieldSelEC = 'selected="selected"' : $fieldSelEC = '' ?> <?=$fieldSelEC?> value="Cooperador">Cooperador</option>
                    <option <?=($selectedCE == 'Auxiliar')? $fieldSelEC = 'selected="selected"' : $fieldSelEC = '' ?> <?=$fieldSelEC?> value="Auxiliar">Auxiliar</option>
                    <option <?=($selectedCE == 'Diácono')? $fieldSelEC = 'selected="selected"' : $fieldSelEC = '' ?> <?=$fieldSelEC?> value="Diácono">Diácono</option>
                    <option <?=($selectedCE == 'Presbítero')? $fieldSelEC = 'selected="selected"' : $fieldSelEC = '' ?> <?=$fieldSelEC?> value="Presbítero">Presbítero</option>
                    <option <?=($selectedCE == 'Missionário')? $fieldSelEC = 'selected="selected"' : $fieldSelEC = '' ?> <?=$fieldSelEC?> value="Missionário">Missionário</option>
                    <option <?=($selectedCE == 'Evangelista')? $fieldSelEC = 'selected="selected"' : $fieldSelEC = '' ?> <?=$fieldSelEC?> value="Evangelista">Evangelista</option>
                    <option <?=($selectedCE == 'Pastor')? $fieldSelEC = 'selected="selected"' : $fieldSelEC = '' ?> <?=$fieldSelEC?> value="Pastor">Pastor</option>
                  </select>
                </div>
              </div>
              <div class="form-group">
                <label class="col-md-2 control-label" for="inicioCargoEclesiastico">Início</label>
                <div class="col-md-3">
                  <input name="inicioCargoEclesiastico[]" id="inicioCargoEclesiastico" type="text" placeholder="dd/mm/aaaa" class="form-control input-md date" value="<?=$dadosCargoEC['cargo_entrada']?>">
                </div>

                <label class="col-md-1 control-label" for="fimCargoEclesiastico">Fim</label>
                <div class="col-md-3">
                  <input name="fimCargoEclesiastico[]" id="fimCargoEclesiastico" type="text" placeholder="dd/mm/aaaa" class="form-control input-md date" value="<?=$dadosCargoEC['cargo_saida']?>">
                </div>
                <div class="col-md-3">
                  <button type="submit" class="btn btn-danger btn-small excluirCargoEC" data-id_cargo_ec="<?=$dadosCargoEC['idCargo']?>" data-id_membro="<?=$idMembro?>">
                    <span class="btn inline glyphicon glyphicon-trash"></span>
                  </button>
                </div>
              </div>
              <hr>
            <?php } ?>
            <div class="form-group">
              <div class="col-md-12">
                <button type="submit" id="btn-salvar" name="btn-salvar" class="btn btn-primary pull-right"> Enviar </button>
              </div>
            </div>
          </div>
        </form>
        
        <div id="loadingEC" style="display: none;">
          <div class="cent">
            <img src='img/loading-min.gif'>
            <br>
          </div>
        </div>
        <div id="form-cargoEc-ok" style="display: none;">
          <div class="alert alert-success">
            <strong>Dados Alterados com Sucesso!</strong><br>
          </div>
        </div>
        <div id="form-cargEc-fail" style="display: none;">
          <div class="alert alert-danger">
            <strong>Formulário Não Enviado!</strong><br>
            Ocorreu um erro inesperado ao enviar o seu formulário. Por favor, tente novamente.
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script type="text/javascript">
  $(".excluirCargoEC").click(function(e){
    e.preventDefault();
    var idCargoEC = $(this).data('id_cargo_ec');
    var idMembro = $(this).data('id_membro');
    //console.log(idCargoEC);
    $.ajax({
      url: 'ExcluirCargoEC?idCargoEC='+idCargoEC+"&idMembro="+idMembro,
      data: idCargoEC,
      beforeSend: function(){
        $("#loadingEC").show();
        $("#group_cargo_ec").hide();
      },
      complete: function(){
        $("#loadingEC").hide();
      },
      success: function(data){
        $("#form-cargoEc-ok").show();
        $("#group_cargo_ec").empty();
        $('#group_cargo_ec').html(data);
        $("#group_cargo_ec").show();
      },
      error: function(){
        $("#form-cargoEc-fail").show();
      }
    });
  });
  $("#formCargoEC").submit(function(e) {
    e.preventDefault();
    var form = $(this);
    var url = form.attr('action');
    $.ajax({
      type: "POST",
      url: url,
      data: form.serialize(),
      beforeSend: function(){
        $("#loadingEC").show();
        $("#group_cargo_ec").hide();
      },
      complete: function(){
        $("#loadingEC").hide();
      },
      success: function(data){
        $("#form-cargoEc-ok").show();
        $("#group_cargo_ec").empty();
        $('#group_cargo_ec').html(data);
        $("#group_cargo_ec").show();
      },
      error: function(){
        $("#form-cargoEc-fail").show();
      }
    });
  });
</script>

<div class="modal fade" id="modalFC" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="myModalLabel">Alterar Cargo Funcional</h4>
      </div>
      <?php 
      $conn->setTable("tb_cargo");
      $conn->setFields("*");
      $qrCargoFC = $conn->getDados("WHERE cargo_idMembro = $idMembro AND cargo_tipo = 2");
      ?>
      <div class="modal-body">
        <form class="form-horizontal" action="AlterarCargoFC.php" id="formCargoFC">
          <input type="hidden" name="idMembroSelecionado" value="<?=$idMembro?>">
          <div id="group_cargo_fc">
            <?php while($dadosCargoFC = mysql_fetch_assoc($qrCargoFC)){ ?>
              <input type="hidden" name="idCargoFC[]" value="<?=$dadosCargoFC['idCargo']?>">
              <div class="form-group">
                <label class="col-md-4 control-label" for="cargoFuncional">Cargo Funcional</label>
                <div class="col-md-5">
                  <select name="cargoFuncional[]" id="cargoFuncional" class="form-control input-md">
                    <?php $selectedFC = $dadosCargoFC['cargo_valor']; ?>
                    <option <?=($selectedFC == 'ND')? $fieldSel = 'selected="selected"' : $fieldSel = '' ?> <?=$fieldSel?> <?=$fieldSel?> value="ND">ND</option>
                    <option <?=($selectedFC == 'Tesoureiro')? 'selected="selected"' : '' ?> <?=$fieldSel?> value="Tesoureiro">Tesoureiro</option>
                    <option <?=($selectedFC == 'Secretário')? 'selected="selected"' : '' ?> <?=$fieldSel?> value="Secretário">Secretário</option>
                    <option <?=($selectedFC == 'Secretário de Missões')? 'selected="selected"' : '' ?> <?=$fieldSel?> value="Secretário de Missões">Secretário de Missões</option>
                    <option <?=($selectedFC == 'Conselheiro Fiscal')? 'selected="selected"' : '' ?> <?=$fieldSel?> value="Conselheiro Fiscal">Conselheiro Fiscal</option>
                    <option <?=($selectedFC == 'Líder de Mocidade')? 'selected="selected"' : '' ?> <?=$fieldSel?> value="Líder de Mocidade">Líder de Mocidade</option>
                    <option <?=($selectedFC == 'Departamento de Mocidade')? 'selected="selected"' : '' ?> <?=$fieldSel?> value="Departamento de Mocidade">Departamento de Mocidade</option>
                    <option <?=($selectedFC == 'Líder das Senhoras')? 'selected="selected"' : '' ?> <?=$fieldSel?> value="Líder das Senhoras">Líder das Senhoras</option>
                    <option <?=($selectedFC == 'Departamento das Senhoras')? 'selected="selected"' : '' ?> <?=$fieldSel?> value="Departamento das Senhoras">Departamento das Senhoras</option>
                    <option <?=($selectedFC == 'Superintendente da EBD')? 'selected="selected"' : '' ?> <?=$fieldSel?> value="Superintendente da EBD">Superintendente da EBD</option>
                    <option <?=($selectedFC == 'Departamento da EBD')? 'selected="selected"' : '' ?> <?=$fieldSel?> value="Departamento da EBD">Departamento da EBD</option>
                    <option <?=($selectedFC == 'Músico')? 'selected="selected"' : '' ?> <?=$fieldSel?> value="Músico">Músico</option>
                    <option <?=($selectedFC == 'Porteiro')? 'selected="selected"' : '' ?> <?=$fieldSel?> value="Porteiro">Porteiro</option>
                    <option <?=($selectedFC == 'Zelador')? 'selected="selected"' : '' ?> <?=$fieldSel?> value="Zelador">Zelador</option>
                  </select>
                </div>
              </div>
              <div class="form-group">
                <label class="col-md-2 control-label" for="inicioCargoFuncional">Início</label>
                <div class="col-md-3">
                  <input name="inicioCargoFuncional[]" id="inicioCargoFuncional" type="text" placeholder="dd/mm/aaaa" class="form-control input-md date" value="<?=$dadosCargoFC['cargo_entrada']?>">
                </div>

                <label class="col-md-1 control-label" for="fimCargoFuncional">Fim</label>
                <div class="col-md-3">
                  <input name="fimCargoFuncional[]" id="fimCargoFuncional" type="text" placeholder="dd/mm/aaaa" class="form-control input-md date" value="<?=$dadosCargoFC['cargo_saida']?>">
                </div>
                <div class="col-md-3">
                  <button type="submit" class="btn btn-danger btn-small excluirCargoFC" data-id_cargo_fc="<?=$dadosCargoFC['idCargo']?>" data-id_membro="<?=$idMembro?>">
                    <span class="btn inline glyphicon glyphicon-trash"></span>
                  </button>
                </div>
              </div>
              <hr>
            <?php } ?>
            <div class="form-group">
              <div class="col-md-12">
                <button type="submit" id="btn-salvar" name="btn-salvar" class="btn btn-primary pull-right"> Enviar </button>
              </div>
            </div>
          </div>
        </form>

        <div id="loadingFC" style="display: none;">
          <div class="cent">
            <img src='img/loading-min.gif'>
            <br>
          </div>
        </div>
        <div id="form-cargoFc-ok" style="display: none;">
          <div class="alert alert-success">
            <strong>Dados Alterados com Sucesso!</strong> <br>
          </div>
        </div>
        <div id="form-cargoFc-fail" style="display: none;">
          <div class="alert alert-danger">
            <strong>Formulário Não Enviado!</strong> <br>
            Ocorreu um erro inesperado ao enviar o seu formulário. Por favor, tente novamente.
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script type="text/javascript">
  $(".excluirCargoFC").click(function(e){
    e.preventDefault();
    var idCargoFC = $(this).data('id_cargo_fc');
    var idMembro = $(this).data('id_membro');
    $.ajax({
      url: 'ExcluirCargoFC?idCargoFC='+idCargoFC+"&idMembro="+idMembro,
      data: idCargoFC,
      beforeSend: function(){
        $("#loadingFC").show();
        $("#group_cargo_fc").hide();
      },
      complete: function(){
        $("#loadingFC").hide();
      },
      success: function(data){
        $("#form-cargoFc-ok").show();
        $("#group_cargo_fc").empty();
        $('#group_cargo_fc').html(data);
        $("#group_cargo_fc").show();
      },
      error: function(){
        $("#form-cargoFc-fail").show();
      }
    });
  });
  $("#formCargoFC").submit(function(e) {
    e.preventDefault();
    var form = $(this);
    var url = form.attr('action');
    $.ajax({
      type: "POST",
      url: url,
      data: form.serialize(),
      beforeSend: function(){
        $("#loadingFC").show();
        $("#group_cargo_fc").hide();
      },
      complete: function(){
        $("#loadingFC").hide();
      },
      success: function(data){
        $("#form-cargoEc-ok").show();
        $("#group_cargo_fc").empty();
        $('#group_cargo_fc').html(data);
        $("#group_cargo_fc").show();
      },
      error: function(){
        $("#form-cargoFc-fail").show();
      }
    });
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

</body>
</html>