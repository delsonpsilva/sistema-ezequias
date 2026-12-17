<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// PDF / planilha do demonstrativo financeiro — somente o administrador geral
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(1);
if ((int)($_SESSION['nivelUsuario'] ?? 0) !== 1) { header('Location: ../verificaLogin'); exit; }
session_write_close();
require_once __DIR__ . '/../_tema/demonstrativo.php';
@set_time_limit(120);
$ano = max(2000, min(2100, (int)($_GET['ano'] ?? date('Y'))));
$mes = max(0, min(12, (int)($_GET['mes'] ?? 0)));
$nome = 'Demonstrativo-financeiro-' . ($mes ? sprintf('%02d-', $mes) : '') . $ano;
if (!empty($_GET['csv'])) {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="' . $nome . '.csv"');
  echo dem_csv(dem_calcular($ano, $mes));
  exit;
}
$pdf = dem_pdf($ano, $mes, !empty($_GET['det']));
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $nome . '.pdf"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
