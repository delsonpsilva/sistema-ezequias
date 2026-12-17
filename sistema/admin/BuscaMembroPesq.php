<?php require_once __DIR__.'/../_guarda.php'; ?><?php
sleep(1);
include("../bd/ManipulaDados.php");

function Mask($mask, $str){
  $str = str_replace(" ", "", $str);
  for($i=0; $i<strlen($str);$i++){
    $mask[strpos($mask, "#")] = $str[$i];
  }
  return $mask;
}


$pesquisa = addslashes($_GET['pesquisa']);

$listar = new ManipulaDados();

$listar->setTable("tb_membro");
$listar->setFields("*");
$qr = $listar->getDados("WHERE '$pesquisa' <> '' AND (mem_nome LIKE '%$pesquisa%' OR mem_cpf LIKE '%$pesquisa%' OR idMembro LIKE '%$pesquisa%')");

$quantidade = mysql_num_rows($qr);

if($quantidade == 0){
  echo "<div class=\"col-md-3\"></div>
  <div class=\"col-md-6\" id=\"inscError\">
    <div class=\"alert alert-danger cent\">
      <h4> Membro não existe! </h4> 
    </div>
  </div>";
}else{
  echo "<div class=\"\">          
  <h4>Resultado da Pesquisa</h4>
  <div class='table-responsive'>
  <table class=\"table table-condensed table-striped table-bordered\">
    <thead>
      <tr>
        <th>Código</th>
        <th>Nome</th>
        <th>CPF</th>
        <th>Telefone</th>
        <th class=\"cent\" colspan='3'>Opções</th>
      </tr>
    </thead>
    <tbody>";
      while($dadosMembro = mysql_fetch_assoc($qr)){
        if($dadosMembro['mem_cpf']!='0'){
          $cpfMembro = Mask("###.###.###-##", $dadosMembro['mem_cpf']);
        }else{
          $cpfMembro="<b>Não Cadastrado</b>";
        }
        echo "<tr>
        <td>".$dadosMembro["idMembro"]."</td>
        <td>".$dadosMembro["mem_nome"]."</td>
        <td>".$cpfMembro."</td>
        <td>".$dadosMembro["mem_telefone"]."</td>
        <td class='cent'><a href=\"ver-membro?codigo_membro=".$dadosMembro['idMembro']."\" class=\"btn btn-info btn-sm\"> Ver</a></td>
        <td class='cent' style='vertical-align: middle;' width='8%'><a href=\"FichaCadastral?codigo_membro=".$dadosMembro['idMembro']."\" class=\"btn btn-primary btn-sm cent\" target='_blank'> Ficha</a></td>
        <td class='cent' style='vertical-align: middle;' width='8%'><a href=\"alterar-membro?codigo_membro=".$dadosMembro['idMembro']."\" class=\"btn btn-default btn-sm cent\"> Alterar</a></td>
        <td class='cent' style='vertical-align: middle;' width='8%'><a href=\"ExcluirMembro?id=".$dadosMembro['idMembro']."\" class=\"btn btn-danger btn-sm cent\"> Excluir</a></td>
      </tr>";
    }
    echo "</tbody>
  </table>
  </div>
</div>
<hr style='width=100%; backgorund-color: #000; height: 3px;'>";
}
?>