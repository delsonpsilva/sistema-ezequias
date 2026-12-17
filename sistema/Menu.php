<?php
session_start();
@include_once("bd/ManipulaDados.php");
@include_once("verificaSessao.php");
@include_once("absolut.php");
$idUser = $_SESSION['idUsuario'];
$conn = new ManipulaDados();
$conn->setTable("tb_usuario");
$conn->setFields("*");
$qrDados = $conn->getDados("WHERE idUsuario = $idUser");
$dados = mysql_fetch_assoc($qrDados);
$foto = $dados['usu_foto'];
?>
<header class="main-header">
  <a href="index" class="logo">
    <span class="logo-mini"><b>AD</b>SC</span>
    <span class="logo-lg"><b>AD</b>@@CIDADE@@</span>
  </a>
  <nav class="navbar navbar-static-top">
    <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
      <span class="sr-only">Toggle navigation</span>
    </a>
    <div class="navbar-custom-menu">
      <ul class="nav navbar-nav">
        <li class="dropdown user user-menu">
          <a href="#" class="dropdown-toggle" data-toggle="dropdown">
            <span class="hidden-xs"><?=$_SESSION['nomeUsuario'];?></span>
          </a>
          <ul class="dropdown-menu">
            <li class="user-header">
              <img src="<?=$foto?>" class="img-circle" alt="User Image">
              <p>
                <?=$_SESSION['nomeUsuario'];?>
              </p>
            </li>
            <li class="user-footer">
              <div class="pull-left">
                <a href="perfil" class="btn btn-default btn-flat">Perfil</a>
              </div>
              <div class="pull-right">
                <a href="Logout" class="btn btn-danger btn-flat">Sair</a>
              </div>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </nav>
</header>
<aside class="main-sidebar">
  <section class="sidebar">
    <ul class="sidebar-menu" data-widget="tree">
      <li class="header">NAVEGAÇÃO</li>
      <li class="treeview">
        <a href="#">
          <i class="fa fa-users"></i> <span>Membros</span>
          <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
        </a>
        <ul class="treeview-menu">
          <li><a href="listar-membros"><i class="fa fa-circle-o"></i> Listar Membros</a></li>
          <li><a href="cadastrar-membro"><i class="fa fa-circle-o"></i> Cadastrar Membros</a></li>
          <li><a href="carta"><i class="fa fa-circle-o"></i> Carta </a></li>
          <li><a href="carteirinha"><i class="fa fa-circle-o"></i> Carteirinha</a></li>
          <li><a href="credencial"><i class="fa fa-circle-o"></i> Credencial</a></li>
        </ul>
      </li>
      <li class="treeview">
        <a href="#">
          <i class="fa fa-money"></i> <span>Tesouro</span>
          <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
        </a>
        <ul class="treeview-menu">
          <li><a href="cadastrar-entrada"><i class="fa fa-circle-o"></i> Cadastrar Entrada</a></li>
          <li><a href="listar-entradas"><i class="fa fa-circle-o"></i> Listar Entradas</a></li>
          <li><a href="cadastrar-saida"><i class="fa fa-circle-o"></i> Cadastrar Saída</a></li>
          <li><a href="listar-saidas"><i class="fa fa-circle-o"></i> Listar Saídas</a></li>
          <li><a href="fluxo-caixa"><i class="fa fa-circle-o"></i> Fluxo de Caixa</a></li>
        </ul>
      </li>
      <li>
        <a href="relatorios">
          <i class="fa fa-files-o"></i> <span>Relatórios</span>
        </a>
      </li>
      <li class="treeview">
        <a href="#">
          <i class="fa fa-cogs"></i> <span>Administração</span>
          <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
        </a>
        <ul class="treeview-menu">
          <li><a href="listar-usuarios"><i class="fa fa-circle-o"></i> Usuários </a></li>
          <li><a href="listar-pastores"><i class="fa fa-circle-o"></i> Gerenciar Pastores</a></li>
          <li><a href="listar-congregacoes"><i class="fa fa-circle-o"></i> Gerenciar Congregações</a></li>
          <li><a href="gerenciar-codigos"><i class="fa fa-circle-o"></i> <small>Gerenciar Códigos de Operação</small></a></li>
          <li><a href="gerenciar-categorias"><i class="fa fa-circle-o"></i> Gerenciar Categoria</a></li>
          <li><a href="criar-capa"><i class="fa fa-circle-o"></i> Capa para Relatório</a></li>
        </ul>
      </li>
    </ul>
  </section>
</aside>