<?php
/**
 * A chave publica desta central, para ser colocada dentro do sistema das igrejas.
 * Pode ficar aberta: sozinha ela so confere licenca, nunca fabrica.
 */
require_once __DIR__ . '/_nucleo.php';
lic_preparar();
header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
echo lic_chaves();
