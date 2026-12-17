<?php
// Aviso de pedidos de correção de lançamentos (19/10/2026)
if (!defined('ALT_AVISO_FEITO')) {
  define('ALT_AVISO_FEITO', 1);
  @include_once __DIR__ . '/_alteracao.php';
  if (function_exists('alt_pendentes')) {
    list($__alId, $__alNiv) = trava_sessao();
    if ($__alId > 0 && $__alNiv === 1) {
      $__alN = alt_pendentes();
      if ($__alN > 0) echo '<div style="margin:10px 0;padding:12px 14px;border-radius:10px;background:#fef3c7;color:#78350f;font-weight:600;font-family:system-ui,Arial,sans-serif">✏️ '
        . $__alN . ($__alN === 1 ? ' pedido' : ' pedidos') . ' de correção/exclusão de lançamento aguardando sua aprovação. '
        . '<a href="/admin/alteracoes.php" style="color:#1d4ed8;text-decoration:underline">Analisar agora</a></div>';
    } elseif ($__alId > 0) {
      $__alN = alt_meus_pendentes($__alId);
      echo '<div style="margin:6px 0;font-size:13px;font-family:system-ui,Arial,sans-serif;color:#475569">'
        . ($__alN > 0 ? '⏳ Você tem ' . $__alN . ($__alN === 1 ? ' pedido' : ' pedidos') . ' de correção aguardando o pastor. ' : '')
        . '<a href="/commom/alteracao.php">Meus pedidos de correção</a></div>';
    }
  }
}
