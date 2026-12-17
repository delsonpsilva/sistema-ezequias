<?php
// Coloca "Corrigir um lançamento" no topo do menu de quem lança (tesouraria, missões) e "Pedidos de correção (N)" para o presidente.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (isset($TEMA_AREAS) && is_array($TEMA_AREAS) && empty($GLOBALS['__cr_menu_ok'])) {
  $GLOBALS['__cr_menu_ok'] = 1;
  $__crPend = 0; $__crMeus = 0;
  try {
    @include_once __DIR__ . '/../_alteracao.php';
    $__crNiv = isset($_SESSION['nivelUsuario']) ? (int)$_SESSION['nivelUsuario'] : 0;
    if ($__crNiv === 1 && function_exists('alt_pendentes')) $__crPend = (int)alt_pendentes();
    if (function_exists('alt_meus_pendentes') && !empty($_SESSION['idUsuario'])) $__crMeus = (int)alt_meus_pendentes((int)$_SESSION['idUsuario']);
  } catch (Throwable $e) { }
  foreach (array('tesouraria', 'tesouro', 'missoes', 'admin') as $__crA) {
    if (!isset($TEMA_AREAS[$__crA]['menu']) || !is_array($TEMA_AREAS[$__crA]['menu'])) continue;
    $__crG = null;
    foreach ($TEMA_AREAS[$__crA]['menu'] as $__k => $__v) { if (preg_match('/caixa|tesour|financ|entrada/i', (string)$__k)) { $__crG = $__k; break; } }
    if ($__crG === null) { $__ks = array_keys($TEMA_AREAS[$__crA]['menu']); $__crG = $__ks[0]; }
    $__itens = array(array('corrigir-lancamento', 'fa-wrench', 'Corrigir um lançamento' . ($__crMeus ? ' (' . $__crMeus . ')' : '')));
    if ($__crA === 'admin') array_unshift($__itens, array('alteracoes', 'fa-check-square-o', 'Pedidos de correção' . ($__crPend ? ' (' . $__crPend . ')' : '')));
    $TEMA_AREAS[$__crA]['menu'][$__crG] = array_merge($__itens, $TEMA_AREAS[$__crA]['menu'][$__crG]);
  }
}
