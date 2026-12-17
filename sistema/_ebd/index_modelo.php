<?php require_once __DIR__.'/../_guarda.php'; ?><?php require_once __DIR__ . '/../_ebd/guarda.php'; ?><?php
// Painel do caixa da EBD — mesmo modelo do painel de Missões
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
require_once __DIR__ . '/../_tema/paineis.php';
$idCong = isset($_SESSION['congregacao']) ? (int)$_SESSION['congregacao'] : 0;
$nomeUsuario = isset($_SESSION['nomeUsuario']) ? $_SESSION['nomeUsuario'] : '';
$CX_EBD = ebd_caixa();
tema_inicio('EBD');
include __DIR__ . '/Menu.php';
?>
    <div class="content-wrapper">
      <section class="content tp">
<?php
tema_painel_financeiro(array(
  'pasta' => __DIR__,
  'titulo' => tema_saudacao() . ', ' . tema_primeiro_nome($nomeUsuario),
  'texto' => 'Tesouraria da Escola Bíblica Dominical: ofertas das classes, despesas, saldo do caixa da EBD e o fundo patrimonial.',
  'fE' => 'AND ent_idCaixa = ?', 'pE' => array($CX_EBD), 'fS' => 'AND sai_idCaixa = ?', 'pS' => array($CX_EBD),
  'porCaixa' => false, 'porCongregacao' => true, 'aniv' => false,
  'atalhos' => array(
  array('cadastrar-entrada', 'fa-arrow-circle-down', 'Nova entrada', 'Ofertas e entradas', '#059669'),
  array('listar-entradas', 'fa-list-ul', 'Entradas', 'Consultar e alterar', '#10b981'),
  array('cadastrar-saida', 'fa-arrow-circle-up', 'Nova saída', 'Despesas e pagamentos', '#e11d48'),
  array('listar-saidas', 'fa-list', 'Saídas', 'Consultar e alterar', '#f43f5e'),
  array('fluxo-caixa', 'fa-exchange', 'Fluxo de caixa', 'Saldo do caixa', '#2563eb'),
  array('fundo-patrimonial', 'fa-bank', 'Fundo patrimonial', 'Sobra e reserva da EBD', '#0f766e'),
  array('prestacao-ebd', 'fa-book', 'Prestação de contas', 'Para o Conselho Fiscal', '#1d4ed8'),
  array('relatorio-fundos', 'fa-file-text-o', 'Relatório do fundo', 'Ano inteiro, mês a mês', '#0891b2'),
  array('relatorios', 'fa-file-pdf-o', 'Relatórios em PDF', 'Receitas, despesas, resumo', '#7c3aed'),
  array('comprovantes-saidas', 'fa-paperclip', 'Comprovantes', 'Notas das saídas', '#64748b'),
  array('corrigir-lancamento', 'fa-pencil-square-o', 'Corrigir lançamento', 'Pedir correção ao pastor', '#d97706'),
  array('../departamento/membros', 'fa-users', 'Membros da EBD', 'Do departamento', '#db2777'),
),
));
?>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
<?php tema_fim(); ?>
