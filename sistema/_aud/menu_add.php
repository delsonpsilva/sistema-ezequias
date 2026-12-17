<?php
// Acrescenta "Auditoria do membro" só no menu da Central (administrador geral).
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (isset($TEMA_AREAS['admin']['menu']) && is_array($TEMA_AREAS['admin']['menu']) && empty($GLOBALS['__au_menu_ok'])) {
  $GLOBALS['__au_menu_ok'] = 1;
  $__auG = isset($TEMA_AREAS['admin']['menu']['Secretaria']) ? 'Secretaria' : 'Auditoria';
  $TEMA_AREAS['admin']['menu'][$__auG][] = array('auditoria-membro', 'fa-search-plus', 'Auditoria do membro');
}
