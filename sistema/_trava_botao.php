<?php
// Rodapé da trava de mês (recriado em 13/10/2026). O link "Precisa mexer em mês fechado?"
// já aparece junto do campo Data; aqui só avisamos o administrador sobre pedidos pendentes.
require_once __DIR__ . '/_trava_mes.php';
list($__tbId, $__tbNiv) = trava_sessao();
if ($__tbNiv === 1) {
  $__tbN = (int)trava_valor("SELECT COUNT(*) FROM tb_liberacao_mes WHERE lib_status = 'pendente'");
  if ($__tbN > 0) echo '<div class="no-print" style="text-align:center;padding:8px;font-size:13px"><a href="../admin/liberacoes">🔓 ' . $__tbN . ' pedido(s) de liberação de mês aguardando você</a></div>';
}
@include __DIR__ . '/_alteracao_aviso.php'; /* ALT-1910 */
