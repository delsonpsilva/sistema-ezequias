<?php
/**
 * PACOTE 1 - BLINDAGEM E BACKUP
 * Arquivo central de segurança para o Sistema EBD.
 * Como usar nas páginas internas:
 * require_once __DIR__ . '/seguranca.php';
 * ebd_require_login();
 * ebd_require_nivel(['ADMIN','SEDE']); // quando precisar restringir
 */

if (!function_exists('ebd_secure_session_start')) {
    function ebd_secure_session_start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();

        if (empty($_SESSION['__created_at'])) {
            $_SESSION['__created_at'] = time();
        }

        if (time() - (int)$_SESSION['__created_at'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['__created_at'] = time();
        }
    }
}

if (!function_exists('ebd_require_login')) {
    function ebd_require_login(): void
    {
        ebd_secure_session_start();
        if (empty($_SESSION['usuario_id'])) {
            header('Location: login.php');
            exit;
        }
    }
}

if (!function_exists('ebd_require_nivel')) {
    function ebd_require_nivel(array $niveisPermitidos): void
    {
        ebd_require_login();
        $nivelAtual = strtoupper(trim((string)($_SESSION['nivel'] ?? '')));
        $permitidos = array_map(static fn($n) => strtoupper(trim((string)$n)), $niveisPermitidos);

        if (!in_array($nivelAtual, $permitidos, true)) {
            http_response_code(403);
            exit('Acesso negado.');
        }
    }
}

if (!function_exists('ebd_csrf_token')) {
    function ebd_csrf_token(): string
    {
        ebd_secure_session_start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('ebd_csrf_check')) {
    function ebd_csrf_check(?string $token): void
    {
        ebd_secure_session_start();
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)$token)) {
            http_response_code(419);
            exit('Sessão expirada ou solicitação inválida. Atualize a página e tente novamente.');
        }
    }
}

if (!function_exists('ebd_audit_log')) {
    function ebd_audit_log(mysqli $conn, string $acao, string $detalhes = ''): void
    {
        try {
            $usuarioId = (int)($_SESSION['usuario_id'] ?? 0);
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $pagina = basename($_SERVER['SCRIPT_NAME'] ?? '');

            $sql = "CREATE TABLE IF NOT EXISTS logs_sistema (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                usuario_id INT NULL,
                acao VARCHAR(100) NOT NULL,
                detalhes TEXT NULL,
                ip VARCHAR(45) NULL,
                pagina VARCHAR(150) NULL,
                criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            mysqli_query($conn, $sql);

            $stmt = mysqli_prepare($conn, "INSERT INTO logs_sistema (usuario_id, acao, detalhes, ip, pagina) VALUES (?, ?, ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'issss', $usuarioId, $acao, $detalhes, $ip, $pagina);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        } catch (Throwable $e) {
            error_log('Falha ao gravar log: ' . $e->getMessage());
        }
    }
}

if (!function_exists('ebd_redirect_by_nivel')) {
    function ebd_redirect_by_nivel(array $user, int $classeEscolhida = 0): void
    {
        $nivel = strtoupper(trim((string)($user['nivel'] ?? '')));
        $classeProfessor = (int)($user['classe_id'] ?? 0);

        if ($nivel === 'ADMIN') {
            header('Location: admin_campo.php');
        } elseif ($nivel === 'SEDE') {
            header('Location: admin_geral.php');
        } elseif ($nivel === 'PROFESSOR' && $classeProfessor > 0) {
            header('Location: fazer_chamada.php?id=' . $classeProfessor);
        } elseif ($classeEscolhida > 0) {
            header('Location: fazer_chamada.php?id=' . $classeEscolhida);
        } else {
            header('Location: index.php');
        }
        exit;
    }
}
