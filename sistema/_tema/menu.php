<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Tema novo — topo e menu lateral de todos os setores.
// É incluído pelo Menu.php de cada pasta, no mesmo lugar do menu antigo,
// e mantém as mesmas variáveis que o menu antigo criava ($conn, $dados, $foto, $idUser).
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
@include_once __DIR__ . '/../bd/ManipulaDados.php';
@include_once __DIR__ . '/../verificaSessao.php';
require_once __DIR__ . '/areas.php';
require_once __DIR__ . '/dados.php';

$idUser = isset($_SESSION['idUsuario']) ? (int)$_SESSION['idUsuario'] : 0;
$conn = new ManipulaDados();
$conn->setTable("tb_usuario");
$conn->setFields("*");
$qrDados = $conn->getDados("WHERE idUsuario = $idUser");
$dados = $qrDados ? mysql_fetch_assoc($qrDados) : array();
$foto = isset($dados['usu_foto']) ? $dados['usu_foto'] : '';

$__area = isset($TEMA_AREA) ? $TEMA_AREA : basename(dirname($_SERVER['SCRIPT_FILENAME']));
if (!isset($TEMA_AREAS[$__area])) $__area = 'admin';
$__cfg = $TEMA_AREAS[$__area];
// VOX ZAP: atalho da tela de avisos, no mesmo grupo do Telao (so no menu do administrador)
if ($__area === 'admin' && isset($__cfg['menu']) && is_array($__cfg['menu'])) { $__zp = false; foreach ($__cfg['menu'] as $__g => $__its) { foreach ((array)$__its as $__x) { if (isset($__x[0]) && $__x[0] === 'telao-config') { $__cfg['menu'][$__g][] = array('whatsapp', 'fa-whatsapp', 'Avisos pelo WhatsApp'); $__zp = true; break 2; } } } if (!$__zp) $__cfg['menu']['Comunicação'] = array(array('whatsapp', 'fa-whatsapp', 'Avisos pelo WhatsApp')); }
// Na área do departamento, nome/cor/ícone vêm do próprio departamento
if ($__area === 'departamento' && !empty($DEP)) {
  $__cfg['nome'] = $DEP['dep_nome'];
  $__cfg['sub'] = $DEP['dep_descricao'] ?: 'Departamento';
  $__cfg['cor'] = $DEP['dep_cor']; $__cfg['cor2'] = $DEP['dep_cor'];
  $__cfg['icone'] = $DEP['dep_icone'];
}
$__dirArea = dirname(__DIR__) . '/' . $__area;
$__pagina = preg_replace('/\.php$/', '', basename($_SERVER['SCRIPT_NAME']));
$__nome = isset($_SESSION['nomeUsuario']) ? $_SESSION['nomeUsuario'] : '';
$__nivel = isset($_SESSION['nivelUsuario']) ? (int)$_SESSION['nivelUsuario'] : 0;
$__temFoto = $foto && stripos($foto, 'default') === false;
$__fotoUrl = $__temFoto ? (preg_match('#^(https?:)?/#', $foto) ? $foto : '../' . ltrim($foto, './')) : '';
$__v = @filemtime(__DIR__ . '/tema.css');
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="../_tema/tema.css?v=<?= $__v ?>">
<link rel="manifest" href="/manifest.webmanifest">
<script src="/_tema/app.js?v=<?= $__v ?>" defer></script>
<style>:root{--setor:<?= $__cfg['cor'] ?>;--setor2:<?= $__cfg['cor2'] ?>;}</style>
<script>document.body.classList.add('tema-novo','area-<?= $__area ?>');</script>

<header class="main-header">
  <a href="index" class="logo">
    <span class="logo-mini"><img src="<?= TEMA_LOGO ?>" alt="" onerror="this.style.display='none'"></span>
    <span class="logo-lg"><img src="<?= TEMA_LOGO ?>" alt="" onerror="this.style.display='none'"><b>@@SIGLA@@</b></span>
  </a>
  <nav class="navbar navbar-static-top">
    <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button"><span class="sr-only">Abrir menu</span></a>
    <span class="tema-setor-chip"><i class="fa <?= $__cfg['icone'] ?>"></i> <?= tema_h($__cfg['nome']) ?></span>
    <div class="navbar-custom-menu">
      <ul class="nav navbar-nav">
        <li class="app-instalar" style="display:none"><a href="#" title="Instalar o sistema neste computador ou celular"><i class="fa fa-download"></i> <span class="hidden-xs">Instalar</span></a></li>
        <?php if ($__nivel === 1 && $__area !== 'admin') { ?>
        <li class="tema-voltar"><a href="../admin/index" title="Voltar à Central"><i class="fa fa-th-large"></i> <span class="hidden-xs">Central</span></a></li>
        <?php } ?>
        <li class="dropdown user user-menu">
          <a href="#" class="dropdown-toggle" data-toggle="dropdown">
            <span class="tema-avatar"><?php if ($__temFoto) { ?><img src="<?= tema_h($__fotoUrl) ?>" alt=""><?php } else { echo tema_h(tema_iniciais($__nome)); } ?></span>
            <span class="hidden-xs tema-user-nome"><?= tema_h(tema_primeiro_nome($__nome)) ?></span>
            <i class="fa fa-angle-down hidden-xs"></i>
          </a>
          <ul class="dropdown-menu">
            <li class="tema-user-box">
              <span class="tema-avatar grande"><?php if ($__temFoto) { ?><img src="<?= tema_h($__fotoUrl) ?>" alt=""><?php } else { echo tema_h(tema_iniciais($__nome)); } ?></span>
              <strong><?= tema_h($__nome) ?></strong>
              <small><?= tema_h($__cfg['nome']) ?></small>
            </li>
            <li><a href="perfil"><i class="fa fa-user-circle-o"></i> Meu perfil</a></li>
            <li class="divider"></li>
            <li><a href="../Logout" class="tema-sair"><i class="fa fa-sign-out"></i> Sair do sistema</a></li>
          </ul>
        </li>
      </ul>
    </div>
  </nav>
</header>

<aside class="main-sidebar">
  <section class="sidebar">
    <div class="tema-side-setor">
      <span class="ico"><i class="fa <?= $__cfg['icone'] ?>"></i></span>
      <span class="txt"><strong><?= tema_h($__cfg['nome']) ?></strong><small><?= tema_h($__cfg['sub']) ?></small></span>
    </div>
    <?php if (file_exists($__dirArea . '/pesquisar-membro.php')) { ?>
    <form action="pesquisar-membro" method="GET" class="sidebar-form tema-busca">
      <i class="fa fa-search"></i>
      <input type="text" name="pesquisa" required placeholder="Buscar membro, CPF ou matrícula" autocomplete="off">
    </form>
    <?php } ?>
    <ul class="sidebar-menu" data-widget="tree">
      <li class="<?= $__pagina === 'index' ? 'active' : '' ?>"><a href="index"><i class="fa fa-th-large"></i> <span>Painel</span></a></li>
      <?php foreach ($__cfg['menu'] as $__grupo => $__itens) {
        $__vis = array();
        foreach ($__itens as $__it) {
          $__arq = $__it[0];
          $__existe = file_exists($__dirArea . '/' . $__arq . '.php') || file_exists($__dirArea . '/' . $__arq);
          if ($__existe) $__vis[] = $__it;
        }
        if (!$__vis) continue; ?>
        <li class="header"><?= tema_h($__grupo) ?></li>
        <?php foreach ($__vis as $__it) {
          $__ativo = ($__pagina === preg_replace('/\.php$/', '', $__it[0])); ?>
          <li class="<?= $__ativo ? 'active' : '' ?>"><a href="<?= tema_h($__it[0]) ?>"<?= isset($__it[3]) ? ' target="' . $__it[3] . '"' : '' ?>><i class="fa <?= $__it[1] ?>"></i> <span><?= tema_h($__it[2]) ?></span></a></li>
        <?php } ?>
      <?php } ?>
      <li class="header">Conta</li>
      <li class="<?= $__pagina === 'perfil' ? 'active' : '' ?>"><a href="perfil"><i class="fa fa-user-circle-o"></i> <span>Meu perfil</span></a></li>
      <li><a href="../Logout"><i class="fa fa-sign-out"></i> <span>Sair</span></a></li>
    </ul>
  </section>
</aside>
<?php @include_once __DIR__ . '/demonstrativo_auto.php'; ?>
