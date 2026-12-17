<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (isset($TEMA_AREAS) && is_array($TEMA_AREAS) && empty($GLOBALS['__fp_menu2_ok'])) {
  $GLOBALS['__fp_menu2_ok'] = 1;
  foreach ($TEMA_AREAS as $__a => $__d) { if (!isset($__d['menu']) || !is_array($__d['menu'])) continue;
    foreach ($__d['menu'] as $__g => $__its) { $__pos = null; foreach ((array)$__its as $__i => $__it) if (($__it[0] ?? '') === 'fundo-patrimonial') $__pos = $__i;
      if ($__pos !== null) array_splice($TEMA_AREAS[$__a]['menu'][$__g], $__pos + 1, 0, array(array('relatorio-fundos', 'fa-file-text-o', 'Relatório dos fundos', '_blank'))); } }
}
