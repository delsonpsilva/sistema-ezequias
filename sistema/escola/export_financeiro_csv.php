<?php
/** Substituído pelo botão "Excel (CSV)" do financeiro.php - out/2026. */
$mes = (!empty($_GET['mes']) && preg_match('/^\d{4}-\d{2}$/', $_GET['mes'])) ? $_GET['mes'] : date('Y-m');
header('Location: financeiro.php?csv=1&mes=' . $mes);
exit;
