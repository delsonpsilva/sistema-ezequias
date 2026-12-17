<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (isset($TEMA_AREAS) && is_array($TEMA_AREAS) && empty($GLOBALS['__ct_menu_ok'])) {
  $GLOBALS['__ct_menu_ok'] = 1; $__it = array('contribuicoes-pessoa', 'fa-users', 'Contribuições por pessoa', '_blank');
  foreach (array('admin', 'tesouraria', 'tesouro', 'missoes', 'departamento', 'ebd') as $__a) { if (empty($TEMA_AREAS[$__a]['menu']) || !is_array($TEMA_AREAS[$__a]['menu'])) continue; $__ok = false;
    foreach ($TEMA_AREAS[$__a]['menu'] as $__g => $__its) { $__p = null; foreach ((array)$__its as $__i => $__x) if (in_array($__x[0] ?? '', array('listar-entradas', 'entradas', 'fluxo-caixa'), true)) { $__p = $__i; break; }
      if ($__p !== null) { array_splice($TEMA_AREAS[$__a]['menu'][$__g], $__p + 1, 0, array($__it)); $__ok = true; break; } }
    if (!$__ok) { $__g = array_key_first($TEMA_AREAS[$__a]['menu']); $TEMA_AREAS[$__a]['menu'][$__g][] = $__it; } }
}
