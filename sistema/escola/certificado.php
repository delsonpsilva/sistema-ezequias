<?php
/** Substituído por certificados.php (A4 deitado, 1 folha, 3 modelos) - out/2026.
 *  Mantém os links antigos do Quadro de mérito funcionando. */
$id = (int)($_GET['id'] ?? 0);
$tipo = strtoupper((string)($_GET['tipo'] ?? '')) === 'ANUAL' ? 'ano' : 'trimestre';
$ano = (int)($_GET['ano'] ?? date('Y'));
header('Location: certificados.php?' . http_build_query(['imprimir' => 1, 'ids' => $id, 'cat' => $tipo === 'ano' ? 'ouro' : 'trimestral', 'ano' => $ano, 'crit' => '100']));
exit;
