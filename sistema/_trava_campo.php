<?php
require_once __DIR__ . '/_trava_mes.php';
list($__tcId, $__tcNiv) = trava_sessao();
$__tcOrig = '';
if (!empty($__tDataOrig) && preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $__tDataOrig, $__tcM)) { $__tcOrig = $__tcM[3] . '-' . $__tcM[2] . '-' . $__tcM[1]; }
echo '<small class="help-block" style="margin-top:4px;color:#555;display:block">';
if ($__tcNiv === 1) {
  echo 'Administrador: pode lançar e alterar em qualquer data.';
} else {
  if ($__tcOrig) {
    list($__tcOk) = trava_verificar($__tcOrig);
    if (!$__tcOk) { echo '<b style="color:#b71c1c">🔒 Este lançamento é de um mês fechado (' . trava_br($__tcOrig) . '). Para alterá-lo, peça liberação.</b><br>'; }
  }
  echo 'Mês aberto: de ' . trava_br(trava_inicio_mes()) . ' até hoje.';
  foreach (trava_liberacoes_ativas($__tcId) as $__tcL) {
    echo '<br><b style="color:#1a7f37">Liberado para você: ' . trava_br($__tcL['lib_data_ini']) . ' a ' . trava_br($__tcL['lib_data_fim']) . ' (até ' . trava_br_dt($__tcL['lib_valido_ate']) . ')</b>';
  }
  echo ' <a href="../commom/liberacao.php">Precisa mexer em mês fechado?</a>';
}
echo '</small>';
?>
<script>(function(){try{if(window.jQuery&&jQuery.fn.mask){jQuery('#data').mask('00/00/0000');}}catch(e){}})();</script>
<?php @include __DIR__ . '/_lc/auto_cong.php'; ?>
