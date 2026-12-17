<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (isset($TEMA_AREAS) && is_array($TEMA_AREAS) && empty($GLOBALS['__pm_menu_ok'])) {
  $GLOBALS['__pm_menu_ok'] = 1; $__item = array('prestacao-missoes', 'fa-globe', 'Prestação de contas de Missões', '_blank');
  foreach (array('missoes', 'admin', 'tesouraria') as $__a) { if (!isset($TEMA_AREAS[$__a]['menu']) || !is_array($TEMA_AREAS[$__a]['menu'])) continue;
    $__feito = false;
    foreach ($TEMA_AREAS[$__a]['menu'] as $__g => $__its) { $__pos = null; foreach ((array)$__its as $__i => $__it) if (in_array($__it[0] ?? '', array('relatorio-fundos', 'fundo-patrimonial'), true)) $__pos = $__i;
      if ($__pos !== null) { array_splice($TEMA_AREAS[$__a]['menu'][$__g], $__pos + 1, 0, array($__item)); $__feito = true; break; } }
    if (!$__feito) { $__g = array_key_first($TEMA_AREAS[$__a]['menu']); if ($__g !== null) $TEMA_AREAS[$__a]['menu'][$__g][] = $__item; } }
}
