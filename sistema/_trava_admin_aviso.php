<?php
require_once __DIR__ . '/_trava_mes.php';
list($__taId, $__taNiv) = trava_sessao();
if ($__taNiv === 1 && basename($_SERVER['SCRIPT_FILENAME']) !== 'liberacoes.php') {
  $__taR = trava_linhas("SELECT COUNT(*) AS n FROM tb_liberacao_mes WHERE lib_status = 'pendente'");
  $__taN = $__taR ? (int)$__taR[0]['n'] : 0;
  if ($__taN > 0) {
    echo '<a href="liberacoes.php" style="position:fixed;right:14px;bottom:14px;z-index:9999;background:#b45309;color:#fff;padding:12px 16px;border-radius:12px;box-shadow:0 4px 14px rgba(0,0,0,.3);font:600 14px/1.3 Arial,sans-serif;text-decoration:none">🔔 '
      . $__taN . ' pedido' . ($__taN > 1 ? 's' : '') . ' de liberação de mês<br><small style="font-weight:400">Clique para ver e autorizar</small></a>';
  }
}
@include __DIR__ . '/_alteracao_aviso.php'; /* ALT-1910 */
