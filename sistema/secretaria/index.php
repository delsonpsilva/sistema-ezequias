<?php require_once __DIR__.'/../_guarda.php'; ?><?php
require_once __DIR__ . '/../_tema/chave.php';
if (!tema_ativo()) { include __DIR__ . '/index_antigo.php'; return; }
// Painel do setor — tema novo @@SIGLA@@
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(5);
require_once __DIR__ . '/../_tema/paineis.php';
$idCong = isset($_SESSION['congregacao']) ? (int)$_SESSION['congregacao'] : 0;
$nomeUsuario = isset($_SESSION['nomeUsuario']) ? $_SESSION['nomeUsuario'] : '';
tema_inicio('Secretaria');
include __DIR__ . '/Menu.php';
?>
    <div class="content-wrapper">
      <section class="content tp">
<?php
tema_painel_secretaria(array(
  'pasta' => __DIR__,
  'titulo' => tema_saudacao() . ', ' . tema_primeiro_nome($nomeUsuario),
  'texto' => 'Secretaria da congregação ' . tema_nome_congregacao($idCong) . ': membros, cartas e calendário.',
  'idCong' => $idCong, 'porCongregacao' => false,
  'atalhos' => array(
    array('cadastrar-membro', 'fa-user-plus', 'Cadastrar membro', 'Novo cadastro', '#0891b2'),
    array('listar-membros', 'fa-users', 'Membros', 'Consultar e alterar', '#2563eb'),
    array('cadastros-atualizados', 'fa-check-square-o', 'Cadastros atualizados', 'Quem já atualizou', '#059669'),
    array('carta', 'fa-envelope-o', 'Cartas', 'Recomendação e mudança', '#7c3aed'),
    array('carteirinhas', 'fa-id-card-o', 'Carteirinhas', 'Modelos novos com QR Code', '#0d9488'),
    array('apresentacao-infantil', 'fa-child', 'Apresentação infantil', 'Certificado', '#db2777'),
    array('aniversariantes', 'fa-birthday-cake', 'Aniversariantes', 'Do mês e da semana', '#d97706'),
    array('calendario', 'fa-calendar', 'Calendário', 'Agenda anual', '#ea580c'),
    array('relatorios-novos', 'fa-bar-chart', 'Relatórios', 'Listas e fichas', '#e11d48'),
  ),
));
?>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
<?php tema_fim(); ?>
