<?php
/**
 * BACKUP AUTOMÁTICO DO BANCO (26/09/2026)
 * Roda SOMENTE pelo Cron do cPanel (não abre pelo navegador).
 * Grava backups/auto/ebd_AAAAMMDD_HHMM.sql.gz e mantém os 30 mais recentes.
 *
 * cPanel > Tarefas Cron > "Uma vez por dia", comando:
 *   php /caminho/do/site/escola/cron_backup.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require __DIR__ . '/db.php';
mysqli_set_charset($conn, 'utf8mb4');
date_default_timezone_set('America/Sao_Paulo');

$dir = __DIR__ . '/backups/auto';
if (!is_dir($dir)) mkdir($dir, 0755, true);
if (!file_exists(__DIR__ . '/backups/.htaccess')) file_put_contents(__DIR__ . '/backups/.htaccess', "Require all denied\n");

$arquivo = $dir . '/ebd_' . date('Ymd_Hi') . '.sql.gz';
$gz = gzopen($arquivo, 'w6');
if (!$gz) { fwrite(STDERR, "Não foi possível criar $arquivo\n"); exit(1); }

gzwrite($gz, "-- Backup automático Sistema EBD\n-- Gerado em " . date('Y-m-d H:i:s') . "\n"
    . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\nSTART TRANSACTION;\n\n");

$tabelas = [];
$r = mysqli_query($conn, 'SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
while ($row = mysqli_fetch_row($r)) $tabelas[] = $row[0];

$total = 0;
foreach ($tabelas as $t) {
    $q = '`' . str_replace('`', '``', $t) . '`';
    $c = mysqli_fetch_row(mysqli_query($conn, "SHOW CREATE TABLE $q"));
    gzwrite($gz, "DROP TABLE IF EXISTS $q;\n{$c[1]};\n");
    $res = mysqli_query($conn, "SELECT * FROM $q", MYSQLI_USE_RESULT);
    $lote = [];
    while ($l = mysqli_fetch_row($res)) {
        $vals = array_map(fn($v) => $v === null ? 'NULL' : "'" . mysqli_real_escape_string($conn, (string)$v) . "'", $l);
        $lote[] = '(' . implode(',', $vals) . ')';
        $total++;
        if (count($lote) >= 200) { gzwrite($gz, "INSERT INTO $q VALUES\n" . implode(",\n", $lote) . ";\n"); $lote = []; }
    }
    mysqli_free_result($res);
    if ($lote) gzwrite($gz, "INSERT INTO $q VALUES\n" . implode(",\n", $lote) . ";\n");
    gzwrite($gz, "\n");
}
gzwrite($gz, "COMMIT;\nSET FOREIGN_KEY_CHECKS=1;\n");
gzclose($gz);

// mantém só os 30 mais recentes
$lista = glob($dir . '/ebd_*.sql.gz') ?: [];
sort($lista);
while (count($lista) > 30) { @unlink(array_shift($lista)); }

echo 'OK ' . basename($arquivo) . ' - ' . count($tabelas) . " tabelas, $total linhas\n";
