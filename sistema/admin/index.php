<?php require_once __DIR__.'/../_guarda.php'; ?><?php
require_once __DIR__ . '/../_tema/chave.php';
if (!tema_ativo()) { include __DIR__ . '/index_antigo.php'; return; }
// Painel do setor — tema novo @@SIGLA@@
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(1);
require_once __DIR__ . '/../_tema/paineis.php';
$idCong = isset($_SESSION['congregacao']) ? (int)$_SESSION['congregacao'] : 0;
$nomeUsuario = isset($_SESSION['nomeUsuario']) ? $_SESSION['nomeUsuario'] : '';
tema_inicio('Central do Pastor');
include __DIR__ . '/Menu.php';
?>
    <div class="content-wrapper">
      <section class="content tp">
<?php
tema_painel_central($nomeUsuario);
// VOX ZAP: cartao dos avisos pelo WhatsApp, no fim da Central
if (is_file(__DIR__ . '/whatsapp.php')) { @include_once __DIR__ . '/../_zap/lib.php';
  if (function_exists('zap_valor')) {
    $__zf = (int)zap_valor("SELECT COUNT(*) FROM tb_zap_fila WHERE status = 'pendente'"); $__zu = zap_valor("SELECT MAX(enviado) FROM tb_zap_fila WHERE status = 'enviado'");
    tema_card_ini('Avisos pelo WhatsApp', 'fa-whatsapp', 'whatsapp', 'Abrir');
    echo '<p style="margin:0">Cultos, aniversariantes, relatório da EBD e reuniões, em grupo ou individual. ' . ($__zu ? 'Último envio: <b>' . date('d/m H:i', strtotime($__zu)) . '</b>. ' : 'Nenhum aviso enviado ainda. ') . ($__zf ? '<b>' . $__zf . '</b> na fila.' : '') . '</p><p style="margin:10px 0 0"><a class="btn btn-success" href="whatsapp"><i class="fa fa-whatsapp"></i> Abrir os avisos</a></p>';
    tema_card_fim();
  }
}
?>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
<?php tema_fim(); ?>
