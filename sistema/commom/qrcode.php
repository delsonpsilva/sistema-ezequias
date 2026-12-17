<?php
// QR Code gerado no próprio servidor (o serviço do Google foi desativado).
// qr_desenhar() desenha o QR direto no PDF, sem precisar de imagem (não depende da extensão GD).
if (!defined('QR_CACHEABLE')) define('QR_CACHEABLE', false);
if (!defined('QR_LOG_DIR')) define('QR_LOG_DIR', false);
require_once __DIR__ . '/phpqrcode.php';

if (!function_exists('qr_desenhar')) {
  function qr_url_validacao($hash) { return '@@URL_SISTEMA@@/validacao-membro?key=' . $hash; }
  function qr_desenhar($pdf, $texto, $x, $y, $tam) {
    $m = QRcode::text($texto, false, QR_ECLEVEL_M, 1, 0);
    $n = count($m); if (!$n) return;
    $mod = $tam / $n;
    $pdf->SetFillColor(255, 255, 255); $pdf->Rect($x - $mod, $y - $mod, $tam + 2 * $mod, $tam + 2 * $mod, 'F');
    $pdf->SetFillColor(0, 0, 0);
    for ($l = 0; $l < $n; $l++) {
      $linha = $m[$l]; $len = strlen($linha); $c = 0;
      while ($c < $len) {
        if ($linha[$c] === '1') { $i = $c; while ($c < $len && $linha[$c] === '1') $c++; $pdf->Rect($x + $i * $mod, $y + $l * $mod, ($c - $i) * $mod, $mod, 'F'); }
        else $c++;
      }
    }
  }
  // compatibilidade com a atualização 2
  function qr_png($texto) {
    $arq = rtrim(sys_get_temp_dir(), '/') . '/qr_' . md5($texto) . '.png';
    if (!is_file($arq)) { $nv = error_reporting(E_ERROR); QRcode::png($texto, $arq, QR_ECLEVEL_M, 6, 1); error_reporting($nv); }
    return $arq;
  }
  function qr_validacao_png($hash) { return qr_png(qr_url_validacao($hash)); }
}
