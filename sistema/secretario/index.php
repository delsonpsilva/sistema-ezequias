<?php require_once __DIR__.'/../_guarda.php'; ?><?php
require_once __DIR__ . '/../_tema/chave.php';
if (!tema_ativo()) { include __DIR__ . '/index_antigo.php'; return; }
// Painel do setor — tema novo @@SIGLA@@
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(3);
require_once __DIR__ . '/../_tema/paineis.php';
$idCong = isset($_SESSION['congregacao']) ? (int)$_SESSION['congregacao'] : 0;
$nomeUsuario = isset($_SESSION['nomeUsuario']) ? $_SESSION['nomeUsuario'] : '';
tema_inicio('Secretaria Geral');
include __DIR__ . '/Menu.php';
?>
    <div class="content-wrapper">
      <section class="content tp">
<?php
tema_painel_secretaria(array(
  'pasta' => __DIR__,
  'titulo' => tema_saudacao() . ', ' . tema_primeiro_nome($nomeUsuario),
  'texto' => 'Secretaria geral: membros de todas as congregações, documentos e calendário.',
  'idCong' => null, 'porCongregacao' => true,
  'atalhos' => array(
    array('cadastrar-membro', 'fa-user-plus', 'Cadastrar membro', 'Novo cadastro', '#2563eb'),
    array('listar-membros', 'fa-users', 'Membros', 'Consultar e alterar', '#0ea5e9'),
    array('carta', 'fa-envelope-o', 'Cartas', 'Recomendação e mudança', '#7c3aed'),
    array('carteirinhas', 'fa-id-card-o', 'Carteirinhas', 'Cartão de membro', '#0d9488'),
    array('batismo', 'fa-tint', 'Batismo', 'Candidatos e certificados', '#0891b2'),
    array('apresentacao-infantil', 'fa-child', 'Apresentação infantil', 'Certificado', '#db2777'),
    array('aniversariantes', 'fa-birthday-cake', 'Aniversariantes', 'Do mês e da semana', '#d97706'),
    array('relatorios-novos?tipo=estatisticas', 'fa-sitemap', 'Por congregação', 'Membros de cada congregação', '#059669'),
    array('listar-congregacoes', 'fa-home', 'Congregações', 'Cadastro e dirigentes', '#64748b'),
    array('relatorios-novos', 'fa-bar-chart', 'Relatórios', 'Listas e fichas', '#e11d48'),
  ),
));
?>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
<?php tema_fim(); ?>
