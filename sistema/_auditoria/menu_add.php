<?php
// Item "Auditoria financeira" na Central (só administrador geral). Mostra quantos meses fechados foram mexidos depois.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (isset($TEMA_AREAS['admin']['menu']) && is_array($TEMA_AREAS['admin']['menu']) && $TEMA_AREAS['admin']['menu'] && empty($GLOBALS['__af_menu_ok'])) {
  $GLOBALS['__af_menu_ok'] = 1;
  $__afG = null; foreach ($TEMA_AREAS['admin']['menu'] as $__k => $__v) { if (preg_match('/caixa|tesour|financ/i', (string)$__k)) { $__afG = $__k; break; } }
  if ($__afG === null) { $__ks = array_keys($TEMA_AREAS['admin']['menu']); $__afG = $__ks[0]; }
  // aviso para o presidente: quantos alertas novos (conta a cada 10 minutos)
  $__afN = 0;
  try {
    if ((int)($_SESSION['nivelUsuario'] ?? 0) === 1 && is_file(__DIR__ . '/base.php')) {
      $__c = $_SESSION['__af_novos'] ?? null;
      if (is_array($__c) && time() - $__c[1] < 600) $__afN = (int)$__c[0];
      else { require_once __DIR__ . '/base.php'; if (function_exists('af_alertas_novos')) { $__afN = af_alertas_novos(); if (session_status() === PHP_SESSION_ACTIVE) $_SESSION['__af_novos'] = array($__afN, time()); } }
    }
  } catch (Throwable $e) { }
  $TEMA_AREAS['admin']['menu'][$__afG][] = array('auditoria-financeira', 'fa-shield', 'Auditoria financeira' . ($__afN ? ' (' . $__afN . ' alerta' . ($__afN > 1 ? 's' : '') . ')' : ''));
  if (is_file(__DIR__ . '/conselho.php')) $TEMA_AREAS['admin']['menu'][$__afG][] = array('pacote-conselho', 'fa-book', 'Relatório do Conselho', '_blank');
  if (is_file(__DIR__ . '/codigos.php')) $TEMA_AREAS['admin']['menu'][$__afG][] = array('codigos-por-caixa', 'fa-tags', 'Códigos por caixa');
}
// Item "Comprovantes das saídas" para quem lança saídas
if (isset($TEMA_AREAS) && is_array($TEMA_AREAS) && empty($GLOBALS['__cp_menu_ok']) && is_file(__DIR__ . '/comprovantes.php')) {
  $GLOBALS['__cp_menu_ok'] = 1;
  foreach (array('tesouraria', 'tesouro', 'missoes', 'departamento', 'admin') as $__cpA) {
    if (!isset($TEMA_AREAS[$__cpA]['menu']) || !is_array($TEMA_AREAS[$__cpA]['menu']) || !$TEMA_AREAS[$__cpA]['menu']) continue;
    $__cpG = null; foreach ($TEMA_AREAS[$__cpA]['menu'] as $__k => $__v) { if (preg_match('/caixa|tesour|financ|sa[ií]da/i', (string)$__k)) { $__cpG = $__k; break; } }
    if ($__cpG === null) { $__ks = array_keys($TEMA_AREAS[$__cpA]['menu']); $__cpG = $__ks[0]; }
    $TEMA_AREAS[$__cpA]['menu'][$__cpG][] = array('comprovantes-saidas', 'fa-paperclip', 'Comprovantes das saídas');
  }
}
