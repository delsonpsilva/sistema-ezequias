<?php
// Acrescenta "Lançamentos das congregações" no menu da Central (admin), Tesouraria e Missões.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (isset($TEMA_AREAS) && is_array($TEMA_AREAS) && empty($GLOBALS['__lc_menu_ok'])) {
  $GLOBALS['__lc_menu_ok'] = 1;
  $__lcRot = 'Lançamentos das congregações';
  try {
    $__lcNiv = isset($_SESSION['nivelUsuario']) ? (int)$_SESSION['nivelUsuario'] : 0;
    if (in_array($__lcNiv, array(1, 2, 6), true)) {
      require_once __DIR__ . '/base.php';
      $__lcQ = lc_pendentes_qtd($__lcNiv);
      if ($__lcQ > 0) $__lcRot .= ' (' . $__lcQ . ')';
    }
  } catch (Throwable $e) { }
  foreach (array('admin', 'tesouraria', 'missoes') as $__lcA) {
    if (!isset($TEMA_AREAS[$__lcA]['menu']) || !is_array($TEMA_AREAS[$__lcA]['menu'])) continue;
    $__lcG = null;
    foreach ($TEMA_AREAS[$__lcA]['menu'] as $__k => $__v) {
      if (preg_match('/tesour|financ|caixa|entrada|miss/i', (string)$__k)) { $__lcG = $__k; break; }
    }
    if ($__lcG === null) $__lcG = 'Congregações';
    $TEMA_AREAS[$__lcA]['menu'][$__lcG][] = array('lancamentos-congregacoes', 'fa-inbox', $__lcRot);
  }
}
