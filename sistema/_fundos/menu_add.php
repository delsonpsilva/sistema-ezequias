<?php
// Item "Fundo patrimonial" no menu de quem cuida de caixa (tesouraria, tesouro, missões, departamentos) e na Central.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (isset($TEMA_AREAS) && is_array($TEMA_AREAS) && empty($GLOBALS['__fp_menu_ok'])) {
  $GLOBALS['__fp_menu_ok'] = 1;
  foreach (array('tesouraria', 'tesouro', 'missoes', 'departamento', 'admin') as $__fpA) {
    if (!isset($TEMA_AREAS[$__fpA]['menu']) || !is_array($TEMA_AREAS[$__fpA]['menu']) || !$TEMA_AREAS[$__fpA]['menu']) continue;
    $__fpG = null;
    foreach ($TEMA_AREAS[$__fpA]['menu'] as $__k => $__v) { if (preg_match('/caixa|tesour|financ|entrada/i', (string)$__k)) { $__fpG = $__k; break; } }
    if ($__fpG === null) { $__ks = array_keys($TEMA_AREAS[$__fpA]['menu']); $__fpG = $__ks[0]; }
    $__ja = false; foreach ($TEMA_AREAS[$__fpA]['menu'][$__fpG] as $__it) if (($__it[0] ?? '') === 'fundo-patrimonial') $__ja = true;
    if (!$__ja) $TEMA_AREAS[$__fpA]['menu'][$__fpG][] = array('fundo-patrimonial', 'fa-bank', 'Fundo patrimonial');
  }
}
