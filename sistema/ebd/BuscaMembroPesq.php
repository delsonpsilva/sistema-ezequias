<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php require_once __DIR__.'/../_guarda.php'; ?><?php

include("../bd/ManipulaDados.php");

session_start();

function Mask($mask, $str){
  $str = str_replace(" ", "", $str);
  for($i=0; $i<strlen($str);$i++){
    $mask[strpos($mask, "#")] = $str[$i];
  }
  return $mask;
}


$pesquisa = addslashes($_GET['pesquisa']);

$conn = new ManipulaDados();

$conn->setTable("tb_membro INNER JOIN tb_complemento ON(idMembro = comp_idMembro)");
$conn->setFields("*");
$qrMembros = $conn->getDados("WHERE mem_nome LIKE '%$pesquisa%' OR mem_cpf LIKE '%$pesquisa%' OR idMembro LIKE '%$pesquisa%' ORDER BY mem_nome ASC");

$quantidade = mysql_num_rows($qrMembros);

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

if($quantidade == 0){
  echo "<div class=\"col-md-3\"></div>
  <div class=\"col-md-6\" id=\"inscError\">
    <div class=\"alert alert-danger cent\">
      <h4> Membro não localizado! </h4> 
    </div>
  </div>";
}else{
  echo "<div class=\"\">          
  <h4>Resultado da Pesquisa</h4>
  <table class=\"table table-condensed table-striped table-bordered\">
    <thead>
      <tr>
        <th>Código</th>
        <th>Nome</th>
        <th>CPF</th>
        <th>Telefone</th>
        <th>Congregação</th>
        <th class=\"cent\" colspan='3'>Opções</th>
      </tr>
    </thead>
    <tbody>";
      while($dadosMembro = mysql_fetch_assoc($qrMembros)){
        if($dadosMembro['mem_cpf']!='0' || $dadosMembro['mem_cpf']!= ''){
          $cpfMembro = Mask("###.###.###-##", $dadosMembro['mem_cpf']);
        }else{
          $cpfMembro="<b>Não Cadastrado</b>";
        }
        echo "<tr>
        <td>".$dadosMembro["idMembro"]."</td>
        <td>".$dadosMembro["mem_nome"]."</td>
        <td>".$cpfMembro."</td>
        <td>".$dadosMembro["mem_telefone"]."</td>
        <td class='cent' style='vertical-align: middle;'>".$arrayCong[$dadosMembro['comp_congregacao']]."</td>
        <td class='cent'><a href=\"ver-membro?codigo_membro=".$dadosMembro['idMembro']."\" class=\"btn btn-info btn-sm\"> Ver</a></td>
        <td class='cent' style='vertical-align: middle;' width='8%'><a href=\"FichaCadastral?codigo_membro=".$dadosMembro['idMembro']."\" class=\"btn btn-primary btn-sm cent\" target='_blank'> Ficha</a></td>
        <td class='cent' style='vertical-align: middle;' width='8%'><a href=\"alterar-membro?codigo_membro=".$dadosMembro['idMembro']."\" class=\"btn btn-default btn-sm cent\"> Alterar</a></td>
      </tr>";
    }
    echo "</tbody>
  </table>
</div>
<hr style='width=100%; backgorund-color: #000; height: 3px;'>";
}
?>