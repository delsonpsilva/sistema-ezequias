<?php
// Substituído pela trava de mês (_trava_mes.php). Os formulários sugerem a data de hoje.
@include_once(__DIR__ . "/bd/ManipulaDados.php");
@date_default_timezone_set('America/Fortaleza');
if (!defined('BLOCK_DATE_IN'))  define('BLOCK_DATE_IN', '0');
if (!defined('BLOCK_DATE_OUT')) define('BLOCK_DATE_OUT', '0');
if (!defined('DATE_VALUE_IN'))  define('DATE_VALUE_IN', date('d/m/Y'));
if (!defined('DATE_VALUE_OUT')) define('DATE_VALUE_OUT', date('d/m/Y'));
