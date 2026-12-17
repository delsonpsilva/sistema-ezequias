<?php
/** Quadro de mérito -> substituído por certificados.php (out/2026):
 *  mesma lista de alunos 100%, 3 modelos de certificado, A4 deitado em 1 folha. */
$periodo = (string)($_GET['periodo'] ?? '');
$ano = (int)($_GET['ano'] ?? date('Y'));
$q = $periodo === 'ANUAL' ? ['cat' => 'ouro', 'ano' => $ano] : ['cat' => 'trimestral', 'ano' => $ano, 'tri' => max(1, min(4, (int)$periodo ?: (int)ceil(date('n') / 3)))];
header('Location: certificados.php?' . http_build_query($q + ['crit' => '100']));
exit;
