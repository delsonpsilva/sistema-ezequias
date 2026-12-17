<?php
/**
 * NÚCLEO DO SISTEMA EBD - Etapa 2 (setembro/2026)
 * Um único ponto de entrada para as páginas novas:
 *   require_once __DIR__ . '/app/nucleo.php';
 * Traz: conexão, sessão segura, usuário atual, permissões por perfil
 * e congregação, CSRF, helpers de banco e o layout visual padrão.
 * Não altera nenhuma página antiga (elas continuam funcionando).
 */
date_default_timezone_set('America/Sao_Paulo');

require_once dirname(__DIR__) . '/db.php';
require_once dirname(__DIR__) . '/seguranca.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_set_charset($conn, 'utf8mb4');
ebd_secure_session_start();

const EBD_NIVEIS_EQUIPE = ['ADMIN', 'SEDE', 'SECRETARIO', 'COORDENADOR'];

/* ------------------------------------------------------------------ */
/* Helpers gerais                                                      */
/* ------------------------------------------------------------------ */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function ebd_data_valida(?string $d): bool {
    if (!$d || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return false;
    [$y, $m, $dd] = array_map('intval', explode('-', $d));
    return checkdate($m, $dd, $y);
}

function ebd_data_br(string $d): string { return date('d/m/Y', strtotime($d)); }

function ebd_dia_semana(string $d): string {
    return ['domingo','segunda','terça','quarta','quinta','sexta','sábado'][(int)date('w', strtotime($d))];
}

function ebd_hoje(): string { return date('Y-m-d'); }

/** Domingo mais recente (hoje, se hoje for domingo). */
function ebd_ultimo_domingo(): string {
    $w = (int)date('w');
    return date('Y-m-d', strtotime("-{$w} days"));
}

/* ------------------------------------------------------------------ */
/* Banco: consultas preparadas curtas                                  */
/* ------------------------------------------------------------------ */
function db_q(string $sql, array $params = []): mysqli_stmt {
    global $conn;
    $st = $conn->prepare($sql);
    if ($params) {
        $tipos = '';
        foreach ($params as $p) { $tipos .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's'); }
        $st->bind_param($tipos, ...$params);
    }
    $st->execute();
    return $st;
}
function db_all(string $sql, array $params = []): array {
    $st = db_q($sql, $params); $r = $st->get_result();
    $rows = $r ? $r->fetch_all(MYSQLI_ASSOC) : []; $st->close(); return $rows;
}
function db_one(string $sql, array $params = []): ?array {
    $rows = db_all($sql, $params); return $rows[0] ?? null;
}
function db_val(string $sql, array $params = [], $padrao = null) {
    $row = db_one($sql, $params); return $row ? (array_values($row)[0] ?? $padrao) : $padrao;
}

/* ------------------------------------------------------------------ */
/* Usuário e permissões (fonte única)                                  */
/* ------------------------------------------------------------------ */
function eu(): array {
    return [
        'id'             => (int)($_SESSION['usuario_id'] ?? 0),
        'nome'           => (string)($_SESSION['usuario_nome'] ?? ''),
        'nivel'          => strtoupper(trim((string)($_SESSION['nivel'] ?? ''))),
        'congregacao_id' => (int)($_SESSION['cong_id'] ?? ($_SESSION['congregacao_id'] ?? 1)),
        'classe_id'      => (int)($_SESSION['classe_id'] ?? 0),
    ];
}
function eu_equipe(): bool { return in_array(eu()['nivel'], EBD_NIVEIS_EQUIPE, true); }
function eu_geral(): bool  { return in_array(eu()['nivel'], ['ADMIN', 'SEDE'], true); }   // vê todas as congregações
function eu_professor(): bool { return eu()['nivel'] === 'PROFESSOR'; }

function ebd_exigir_login(): void { ebd_require_login(); }

function ebd_exigir_equipe(): void {
    ebd_require_login();
    if (!eu_equipe()) { http_response_code(403); ebd_tela_aviso('Acesso restrito', 'Esta área é da secretaria e coordenação.'); }
}

/** A equipe só mexe nas congregações que pode ver. */
function ebd_pode_congregacao(int $congId): bool {
    return eu_geral() || $congId === eu()['congregacao_id'];
}

/** Classes que o usuário atual pode ver (para seletores). */
function ebd_classes_visiveis(): array {
    if (eu_geral()) {
        return db_all('SELECT c.id, c.nome_classe, c.congregacao_id, g.nome_congregacao
                       FROM classes c LEFT JOIN congregacoes g ON g.id = c.congregacao_id
                       ORDER BY g.tipo = "SEDE" DESC, g.nome_congregacao, c.nome_classe');
    }
    return db_all('SELECT c.id, c.nome_classe, c.congregacao_id, g.nome_congregacao
                   FROM classes c LEFT JOIN congregacoes g ON g.id = c.congregacao_id
                   WHERE c.congregacao_id = ? ORDER BY c.nome_classe', [eu()['congregacao_id']]);
}

function ebd_link_inicio(): string {
    $u = eu();
    if ($u['nivel'] === 'ADMIN') return 'admin_master.php';
    if (in_array($u['nivel'], ['SEDE', 'SECRETARIO', 'COORDENADOR'], true)) return 'painel_congregacao.php?congregacao_id=' . max(1, $u['congregacao_id']);
    return 'router_sistema.php';
}

/* ------------------------------------------------------------------ */
/* Layout                                                              */
/* ------------------------------------------------------------------ */
function ebd_versao_assets(): string { return '20260926'; }

function ui_inicio(string $titulo, array $op = []): void {
    $v = ebd_versao_assets();
    $classeBody = e($op['body'] ?? '');
    echo '<!doctype html><html lang="pt-br"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">'
       . '<meta name="theme-color" content="#0b2536"><link rel="manifest" href="manifest.json">'
       . '<link rel="icon" href="assets/ebd-simbolo.png">'
       . '<title>' . e($titulo) . ' · EBD @@SIGLA@@</title>'
       . '<link rel="stylesheet" href="assets/ebd-ui.css?v=' . $v . '">'
       . '</head><body class="' . $classeBody . '">';
}

function ui_fim(array $scripts = []): void {
    $v = ebd_versao_assets();
    foreach ($scripts as $s) echo '<script src="' . e($s) . '?v=' . $v . '"></script>';
    echo '</body></html>';
}

/** Tela cheia de aviso (bloqueios, erros). Encerra a página. */
function ebd_tela_aviso(string $titulo, string $mensagem, string $icone = '🔒', ?string $rodape = null): void {
    ui_inicio($titulo, ['body' => 'tela-aviso']);
    echo '<main class="aviso"><img class="aviso-logo" src="assets/ebd-simbolo.png" alt="">'
       . '<div class="aviso-icone">' . $icone . '</div>'
       . '<h1>' . e($titulo) . '</h1><p>' . e($mensagem) . '</p>'
       . ($rodape ? '<div class="aviso-rodape">' . e($rodape) . '</div>' : '')
       . '<a class="btn btn-primario btn-bloco" href="' . e(ebd_link_inicio()) . '">Voltar ao início</a>'
       . '<a class="aviso-sair" href="logout.php">Sair</a></main>';
    ui_fim();
    exit;
}

function ebd_proximo_domingo(): string {
    return date('Y-m-d', strtotime((int)date('w') === 0 ? '+7 days' : 'next sunday'));
}
require_once __DIR__ . '/app/trava_professor.php'; // trava do professor (01/11/2026)
