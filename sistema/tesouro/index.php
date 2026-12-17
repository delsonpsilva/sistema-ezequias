<?php require_once __DIR__.'/../_guarda.php'; ?><?php
require_once __DIR__ . '/../_tema/chave.php';
if (!tema_ativo()) { include __DIR__ . '/index_antigo.php'; return; }
// Painel do setor — tema novo @@SIGLA@@
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(4);
require_once __DIR__ . '/../_tema/paineis.php';
$idCong = isset($_SESSION['congregacao']) ? (int)$_SESSION['congregacao'] : 0;
$nomeUsuario = isset($_SESSION['nomeUsuario']) ? $_SESSION['nomeUsuario'] : '';
tema_inicio('Tesouraria da congregação');
include __DIR__ . '/Menu.php';
?>
    <div class="content-wrapper">
      <section class="content tp">
<?php
tema_painel_financeiro(array(
  'pasta' => __DIR__,
  'titulo' => tema_saudacao() . ', ' . tema_primeiro_nome($nomeUsuario),
  'texto' => 'Tesouraria da congregação ' . tema_nome_congregacao($idCong) . ': entradas, saídas e saldo do caixa.',
  'fE' => 'AND ent_idCongregacao = ?', 'pE' => array($idCong), 'fS' => 'AND sai_idCongregacao = ?', 'pS' => array($idCong),
  'porCaixa' => false, 'porCongregacao' => false, 'aniv' => false,
  'atalhos' => array(
  array('cadastrar-entrada', 'fa-arrow-circle-down', 'Nova entrada', 'Dízimos e ofertas', '#059669'),
  array('listar-entradas', 'fa-list-ul', 'Entradas', 'Consultar e alterar', '#10b981'),
  array('cadastrar-saida', 'fa-arrow-circle-up', 'Nova saída', 'Despesas e pagamentos', '#e11d48'),
  array('listar-saidas', 'fa-list', 'Saídas', 'Consultar e alterar', '#f43f5e'),
  array('fluxo-caixa', 'fa-exchange', 'Fluxo de caixa', 'Saldo por caixa', '#2563eb'),
  array('listar-membros', 'fa-users', 'Membros', 'Da congregação', '#0891b2'),
  array('relatorios-novos', 'fa-bar-chart', 'Relatórios', 'Receitas, despesas, dízimos', '#7c3aed'),
  array('calendario', 'fa-calendar', 'Calendário', 'Agenda anual', '#d97706'),
),
));
?>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
<?php tema_fim(); ?>
