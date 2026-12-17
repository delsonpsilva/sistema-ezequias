<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php
  include("../bd/ManipulaDados.php");

  $cpf = $_GET['cpf'];

  function validaCPF($cpf = null) {
      if(empty($cpf)) {
          return false;
      }

      if (strlen($cpf) != 11) {
        return false;
      }
      
      else if ($cpf == '00000000000' || 
        $cpf == '11111111111' || 
        $cpf == '22222222222' || 
        $cpf == '33333333333' || 
        $cpf == '44444444444' || 
        $cpf == '55555555555' || 
        $cpf == '66666666666' || 
        $cpf == '77777777777' || 
        $cpf == '88888888888' || 
        $cpf == '99999999999') {
        return false;
    } else {   

    for ($t = 9; $t < 11; $t++) {

      for ($d = 0, $c = 0; $c < $t; $c++) {
        $d += $cpf[$c] * (($t + 1) - $c);
      }
      $d = ((10 * $d) % 11) % 10;
      if ($cpf[$c] != $d) {
        return false;
      }
    }

    return true;
    }
  }

  $listar = new ManipulaDados();

  $listar->setTable("tb_membro");
  $listar->setFields("*");
  $qr = $listar->getDados("WHERE mem_cpf = '$cpf'");

  $quantidade = mysql_num_rows($qr);

  if($quantidade > 0){
    echo "Existe";
  }else{
    $testeCPF = validaCPF($cpf);
    if($testeCPF){
      echo "Inexistente";
    } else {
      echo "Invalid";
    }
  }

?>