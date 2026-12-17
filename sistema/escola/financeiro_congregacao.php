<?php
/** Substituído por financeiro.php (visual novo, com lixeira) - out/2026. Os dados continuam os mesmos. */
$q = [];
if (!empty($_GET['mes']) && preg_match('/^\d{4}-\d{2}$/', $_GET['mes'])) $q['mes'] = $_GET['mes'];
if (!empty($_GET['congregacao_id'])) $q['cong'] = (int)$_GET['congregacao_id'];
header('Location: financeiro.php' . ($q ? '?' . http_build_query($q) : ''));
exit;
