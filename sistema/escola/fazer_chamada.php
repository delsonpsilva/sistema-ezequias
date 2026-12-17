<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/**
 * Ponte para chamada.php
 * CORREÇÃO 25/09/2026: agora repassa classe (id), data e auditoria.
 * Antes a ponte descartava esses dados e o "Lançar Chamada do Zero"
 * da Gestão de Lançamentos sempre abria a data de hoje (ou dava
 * "Classe não informada").
 */
require_once __DIR__ . '/seguranca.php';
ebd_require_login();
$qs = (string)($_SERVER['QUERY_STRING'] ?? '');
header('Location: chamada.php' . ($qs !== '' ? '?' . $qs : ''));
exit;
