<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/**
 * PACOTE 1 - BACKUP MANUAL SEGURO
 * Acesse logado como ADMIN: /admin_backup.php
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/seguranca.php';
ebd_require_nivel(['ADMIN']);

mysqli_set_charset($conn, 'utf8mb4');

$backupDir = __DIR__ . '/backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

function ebd_export_sql(mysqli $conn): string
{
    $out = "-- Backup Sistema EBD\n-- Gerado em: " . date('Y-m-d H:i:s') . "\nSET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\nSTART TRANSACTION;\nSET time_zone = \"+00:00\";\nSET NAMES utf8mb4;\n\n";

    $tables = [];
    $res = mysqli_query($conn, 'SHOW TABLES');
    while ($row = mysqli_fetch_array($res)) {
        $tables[] = $row[0];
    }

    foreach ($tables as $table) {
        $safeTable = str_replace('`', '``', $table);
        $out .= "\n-- --------------------------------------------------------\n-- Tabela `$safeTable`\n\nDROP TABLE IF EXISTS `$safeTable`;\n";

        $create = mysqli_query($conn, "SHOW CREATE TABLE `$safeTable`");
        $createRow = mysqli_fetch_assoc($create);
        $out .= $createRow['Create Table'] . ";\n\n";

        $data = mysqli_query($conn, "SELECT * FROM `$safeTable`");
        while ($r = mysqli_fetch_assoc($data)) {
            $cols = array_map(fn($c) => '`' . str_replace('`', '``', $c) . '`', array_keys($r));
            $vals = array_map(function ($v) use ($conn) {
                if ($v === null) return 'NULL';
                return "'" . mysqli_real_escape_string($conn, (string)$v) . "'";
            }, array_values($r));
            $out .= "INSERT INTO `$safeTable` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n";
        }
        $out .= "\n";
    }

    $out .= "COMMIT;\n";
    return $out;
}

$msg = '';
$fileCreated = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ebd_csrf_check($_POST['csrf_token'] ?? '');

    $stamp = date('Ymd_His');
    $sqlFile = $backupDir . "/backup_banco_{$stamp}.sql";
    file_put_contents($sqlFile, ebd_export_sql($conn));

    $zipFile = $backupDir . "/backup_completo_{$stamp}.zip";
    $zip = new ZipArchive();
    if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        $root = realpath(__DIR__);
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            $path = $file->getRealPath();
            $relative = substr($path, strlen($root) + 1);

            if (str_starts_with($relative, 'backups' . DIRECTORY_SEPARATOR)) {
                continue;
            }
            if (basename($path) === 'error_log') {
                continue;
            }

            if ($file->isDir()) {
                $zip->addEmptyDir($relative);
            } else {
                $zip->addFile($path, $relative);
            }
        }

        $zip->addFile($sqlFile, basename($sqlFile));
        $zip->close();
        $fileCreated = basename($zipFile);
        $msg = 'Backup completo criado com sucesso.';
        ebd_audit_log($conn, 'BACKUP_CRIADO', $fileCreated);
    } else {
        $msg = 'Não foi possível criar o arquivo ZIP. O backup SQL foi gerado.';
        $fileCreated = basename($sqlFile);
    }
}
?>
<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Backup Seguro - Sistema EBD</title>
<style>
body{font-family:Arial,sans-serif;background:#f1f5f9;margin:0;padding:30px;color:#0f172a}.box{max-width:760px;margin:auto;background:#fff;border-radius:18px;padding:28px;box-shadow:0 20px 50px rgba(15,23,42,.12)}h1{margin-top:0}.btn{background:#0f766e;color:#fff;border:0;border-radius:10px;padding:14px 18px;font-weight:700;cursor:pointer}.alert{background:#ecfdf5;border:1px solid #86efac;padding:14px;border-radius:12px;margin:15px 0}.warn{background:#fff7ed;border:1px solid #fdba74;padding:14px;border-radius:12px;margin:15px 0}code{background:#f8fafc;padding:3px 6px;border-radius:6px}</style>
</head>
<body>
<div class="box">
<h1>Backup Seguro - Sistema EBD</h1>
<p>Esta ferramenta cria uma cópia do banco de dados e dos arquivos do sistema. Use antes de qualquer atualização.</p>
<div class="warn"><strong>Importante:</strong> depois de baixar o backup, guarde em local seguro. A pasta <code>/backups</code> está bloqueada pelo .htaccess.</div>
<?php if ($msg): ?><div class="alert"><strong><?= htmlspecialchars($msg) ?></strong><br>Arquivo: <code><?= htmlspecialchars($fileCreated) ?></code></div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(ebd_csrf_token()) ?>">
<button class="btn" type="submit">Criar backup agora</button>
</form>
<p style="margin-top:22px"><a href="admin_geral.php">Voltar ao painel</a></p>
</div>
</body>
</html>
