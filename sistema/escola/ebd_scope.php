<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/**
 * Pacote 8B - Escopo por congregacao e permissoes.
 * Inclua depois de seguranca.php nas paginas internas.
 */
if (!function_exists('ebd_current_user_id')) {
    function ebd_current_user_id(): int { return (int)($_SESSION['usuario_id'] ?? 0); }
}
if (!function_exists('ebd_current_nivel')) {
    function ebd_current_nivel(): string { return strtoupper(trim((string)($_SESSION['nivel'] ?? ''))); }
}
if (!function_exists('ebd_current_congregacao')) {
    function ebd_current_congregacao(): int { return (int)($_SESSION['cong_id'] ?? $_SESSION['congregacao_id'] ?? 1); }
}
if (!function_exists('ebd_is_master')) {
    function ebd_is_master(): bool { return in_array(ebd_current_nivel(), ['ADMIN','SEDE'], true); }
}
if (!function_exists('ebd_apply_congregacao_filter')) {
    function ebd_apply_congregacao_filter(string $alias = ''): string {
        if (ebd_is_master()) return '1=1';
        $prefix = $alias !== '' ? $alias . '.' : '';
        return $prefix . 'congregacao_id = ' . ebd_current_congregacao();
    }
}
if (!function_exists('ebd_guard_congregacao')) {
    function ebd_guard_congregacao(int $congregacaoId): void {
        if (!ebd_is_master() && $congregacaoId !== ebd_current_congregacao()) {
            http_response_code(403);
            exit('Acesso negado para esta congregação.');
        }
    }
}
if (!function_exists('ebd_log_admin')) {
    function ebd_log_admin(mysqli $conn, string $modulo, string $acao, string $detalhes = '', ?int $congregacaoId = null): void {
        $usuarioId = ebd_current_user_id();
        $congId = $congregacaoId ?? ebd_current_congregacao();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $hasModulo = false;
        $cols = mysqli_query($conn, "SHOW COLUMNS FROM ebd_admin_logs LIKE 'modulo'");
        if ($cols && mysqli_num_rows($cols) > 0) $hasModulo = true;
        if ($hasModulo) {
            $stmt = mysqli_prepare($conn, "INSERT INTO ebd_admin_logs (usuario_id, congregacao_id, modulo, acao, detalhes, ip) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt) { mysqli_stmt_bind_param($stmt, 'iissss', $usuarioId, $congId, $modulo, $acao, $detalhes, $ip); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt); }
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO ebd_admin_logs (usuario_id, congregacao_id, acao, detalhes, ip) VALUES (?, ?, ?, ?, ?)");
            if ($stmt) { $acao2 = $modulo . ':' . $acao; mysqli_stmt_bind_param($stmt, 'iisss', $usuarioId, $congId, $acao2, $detalhes, $ip); mysqli_stmt_execute($stmt); mysqli_stmt_close($stmt); }
        }
    }
}
?>
