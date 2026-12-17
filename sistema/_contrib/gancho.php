<?php
// Coloca o alerta de contribuição na tela "Nova entrada" de qualquer caixa (incluído pelo _guarda_extra.php).
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (defined('CT_GANCHO_OK') || PHP_SAPI === 'cli') return; define('CT_GANCHO_OK', 1);
$__ctArq = strtolower(basename((string)($_SERVER['SCRIPT_FILENAME'] ?? ''))); $__ctPasta = basename(dirname((string)($_SERVER['SCRIPT_FILENAME'] ?? '')));
if (!in_array($__ctPasta, array('admin', 'tesouraria', 'tesouro', 'missoes', 'departamento', 'ebd'), true)) return;
if (!preg_match('/(cadastr|nova|lanc).*entrada|entrada.*(cadastr|nova)/i', $__ctArq) || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
ob_start(function ($html) {
  try {
    if (stripos($html, '</body>') === false || strpos($html, 'ctAlertaJs') !== false || strpos($html, 'id="nome"') === false && strpos($html, "id='nome'") === false && strpos($html, 'id=nome') === false) return $html;
    $v = @filemtime(__DIR__ . '/alerta.js');
    $js = '<script id="ctAlertaJs">' . @file_get_contents(__DIR__ . '/alerta.js') . '</script>';
    $p = strripos($html, '</body>'); return substr($html, 0, $p) . $js . substr($html, $p);
  } catch (Throwable $e) { return $html; }
});
