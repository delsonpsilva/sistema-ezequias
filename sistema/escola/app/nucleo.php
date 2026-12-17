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

global $conn;   // funciona mesmo quando o núcleo é carregado de dentro de uma função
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
                       ORDER BY (g.tipo = \'SEDE\') DESC, g.nome_congregacao, c.nome_classe');
    }
    return db_all('SELECT c.id, c.nome_classe, c.congregacao_id, g.nome_congregacao
                   FROM classes c LEFT JOIN congregacoes g ON g.id = c.congregacao_id
                   WHERE c.congregacao_id = ? ORDER BY c.nome_classe', [eu()['congregacao_id']]);
}

function ebd_link_inicio(): string {
    return eu_equipe() ? 'inicio.php' : 'minha_classe.php';
}

/** Painel antigo (continua disponível em "Mais"). */
function ebd_link_painel_antigo(): string {
    $u = eu();
    if ($u['nivel'] === 'ADMIN') return 'admin_master.php';
    return 'painel_congregacao.php?congregacao_id=' . max(1, $u['congregacao_id']);
}

/* ------------------------------------------------------------------ */
/* Trimestres                                                          */
/* ------------------------------------------------------------------ */
function ebd_trimestre_de(string $data): array {
    return [(int)date('Y', strtotime($data)), (int)ceil((int)date('n', strtotime($data)) / 3)];
}
function ebd_trimestre_atual(): array { return ebd_trimestre_de(ebd_hoje()); }
function ebd_trimestre_vizinho(int $ano, int $tri, int $passo): array {
    $n = $ano * 4 + ($tri - 1) + $passo;
    return [intdiv($n, 4), $n % 4 + 1];
}
function ebd_trimestre_rotulo(int $ano, int $tri): string { return $tri . 'º trimestre de ' . $ano; }
function ebd_trimestre_inicio(int $ano, int $tri): string { return sprintf('%04d-%02d-01', $ano, ($tri - 1) * 3 + 1); }

/* ------------------------------------------------------------------ */
/* Formulários: CSRF, mensagens e registro de ações                    */
/* ------------------------------------------------------------------ */
function ebd_csrf_campo(): string { return '<input type="hidden" name="csrf_token" value="' . e(ebd_csrf_token()) . '">'; }
function ebd_csrf_validar(): void { ebd_csrf_check($_POST['csrf_token'] ?? ''); }

function ebd_flash(string $msg, string $tipo = 'ok'): void { $_SESSION['ebd_flash'] = [$msg, $tipo]; }
function ebd_flash_mostrar(): string {
    if (empty($_SESSION['ebd_flash'])) return '';
    [$m, $t] = $_SESSION['ebd_flash']; unset($_SESSION['ebd_flash']);
    return '<div class="faixa ' . ($t === 'erro' ? 'faixa-erro' : 'faixa-ok') . '" role="status">' . e($m) . '</div>';
}
function ebd_redirecionar(string $url): void { header('Location: ' . $url); exit; }

/** Registra ação administrativa (tabela ebd_admin_logs, que já existe). */
function ebd_log(string $modulo, string $acao, string $detalhes = '', ?int $congId = null): void {
    try {
        db_q('INSERT INTO ebd_admin_logs (usuario_id, congregacao_id, modulo, acao, detalhes, ip) VALUES (?,?,?,?,?,?)',
            [eu()['id'], $congId ?? eu()['congregacao_id'], $modulo, $acao, mb_substr($detalhes, 0, 2000), (string)($_SERVER['REMOTE_ADDR'] ?? '')])->close();
    } catch (Throwable $e) { error_log('ebd_log: ' . $e->getMessage()); }
}

/* ------------------------------------------------------------------ */
/* Layout                                                              */
/* ------------------------------------------------------------------ */
function ebd_versao_assets(): string {
    // muda sozinho a cada atualização (evita o navegador usar o visual antigo guardado)
    return (string)@filemtime(dirname(__DIR__) . '/assets/ebd-ui.css') . (string)@filemtime(dirname(__DIR__) . '/assets/ebd-certificados.css');
}

function ui_inicio(string $titulo, array $op = []): void {
    $v = ebd_versao_assets();
    $classeBody = e(trim(($op['body'] ?? '') . (eu_professor() ? ' prof' : '')));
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

/** Barra do topo padrão. */
function ui_topo(string $titulo, string $sub = '', ?string $voltar = null, string $direita = ''): void {
    echo '<header class="topo">';
    if ($voltar !== null) echo '<a class="topo-voltar" href="' . e($voltar) . '" aria-label="Voltar">‹</a>';
    else echo '<img class="topo-logo" src="assets/ebd-simbolo.png" alt="">';
    $pag = basename($_SERVER['SCRIPT_NAME'] ?? '', '.php');
    $ancora = ['chamada' => 'chamada', 'minha_classe' => 'minha-classe', 'visitantes' => 'visitantes', 'turmas' => 'turmas', 'licoes' => 'licoes',
               'revistas' => 'revistas', 'financeiro' => 'financeiro', 'lancamentos' => 'lixeira', 'relatorios_ebd' => 'relatorios',
               'faltosos' => 'relatorios', 'certificados' => 'relatorios', 'inicio' => 'resumo'][$pag] ?? '';
    $ajuda = $pag === 'ajuda' ? '' : '<a class="topo-ajuda" href="ajuda.php' . ($ancora ? '#' . $ancora : '') . '" title="Ajuda" aria-label="Ajuda">?</a>';
    echo '<div class="topo-titulo"><small>' . e($sub ?: 'Escola Bíblica Dominical') . '</small><strong>' . e($titulo) . '</strong></div>'
       . $ajuda . $direita . '</header>';
}

/** Ícones de traço (SVG), usados no menu, atalhos e cartões. */
function ui_icone(string $nome, string $classe = 'ic'): string {
    static $p = [
        'inicio'     => '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'chamada'    => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 11l2 2 4-4M8 17h8"/>',
        'turmas'     => '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3 3-5 6-5s6 2 6 5"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14c3 0 5 2 5 5"/>',
        'alunos'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'mais'       => '<circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/>',
        'novo'       => '<circle cx="10" cy="8" r="4"/><path d="M3 21c0-4 3-6 7-6 1.5 0 2.8.3 4 .8M18 14v6M15 17h6"/>',
        'busca'      => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'relatorio'  => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'nominal'    => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'merito'     => '<circle cx="12" cy="9" r="6"/><path d="M8.5 14l-1.5 7 5-3 5 3-1.5-7"/>',
        'lancamentos'=> '<path d="M4 4h16v16H4z"/><path d="M4 9h16M9 9v11"/>',
        'financeiro' => '<rect x="2" y="6" width="20" height="13" rx="2"/><circle cx="12" cy="12.5" r="3"/><path d="M6 10v5M18 10v5"/>',
        'classes'    => '<path d="M3 7l9-4 9 4-9 4z"/><path d="M7 9v5c0 2 2.5 3 5 3s5-1 5-3V9"/>',
        'professor'  => '<circle cx="8" cy="7" r="3"/><path d="M2 20c0-3.5 2.7-6 6-6s6 2.5 6 6"/><rect x="14" y="4" width="8" height="6" rx="1"/>',
        'usuarios'   => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'backup'     => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
        'painel'     => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'sair'       => '<path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 16l-4-4 4-4M6 12h11"/>',
        'presentes'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/><path d="M16 4l1.5 1.5L20 3"/>',
        'visitantes' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-6 7-6s7 2.5 7 6M19 8v6M16 11h6"/>',
        'oferta'     => '<path d="M12 2v20M17 6.5C17 4.6 14.8 4 12 4s-5 .8-5 3c0 5 10 2.5 10 7.5 0 2-2.2 3.5-5 3.5s-5-1-5-3"/>',
        'check'      => '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
        'alerta'     => '<path d="M12 3l10 18H2z"/><path d="M12 10v4M12 17.5v.5"/>',
        'cadeado'    => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'aberto'     => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 7.5-2"/>',
        'calendario' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'seta'       => '<path d="M9 5l7 7-7 7"/>',
        'livro'      => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5M8 7h7M8 11h5"/>',
        'ajuda'      => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.6M12 17v.5"/>',
        'telao'      => '<rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
    ];
    return '<svg class="' . e($classe) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$nome] ?? '') . '</svg>';
}

/**
 * Navegação da equipe: barra lateral no computador + menu inferior no celular.
 * $inferior = false esconde o menu inferior (telas com barra de ação própria, ex.: chamada).
 */
function ui_nav(string $ativo, bool $inferior = true): void {
    if (!eu_equipe()) return;
    $u = eu();
    $principal = [
        'inicio'  => ['inicio.php', 'Início'],
        'chamada' => ['chamada.php', 'Chamada'],
        'turmas'  => ['turmas.php', 'Turmas'],
        'alunos'  => ['aluno.php', 'Alunos'],
    ];
    $secundario = [
        'portaria'    => ['portaria.php', 'Portaria (QR Code)', 'presentes'],
        'crachas'     => ['crachas.php', 'Crachás com QR Code', 'nominal'],
        'aulas_especiais' => ['aulas_especiais.php', 'Aula em data especial', 'calendario'],
        'escala'      => ['escala.php', 'Escala de professores', 'professor'],
        'relatorios'  => ['relatorios_ebd.php', 'Relatórios', 'relatorio'],
        'pontualidade' => ['pontualidade.php', 'Pontualidade', 'check'],
        'faltosos'    => ['faltosos.php', 'Faltosos', 'alerta'],
        'lancamentos' => ['lancamentos.php', 'Lançamentos', 'lancamentos'],
        'aniversariantes' => ['aniversariantes.php', 'Aniversariantes', 'calendario'],
        'visitantes'  => ['visitantes.php', 'Visitantes', 'visitantes'],
        'licoes'      => ['licoes.php', 'Lições', 'nominal'],
        'revistas'    => ['revistas.php', 'Revistas', 'livro'],
        'certificados'=> ['certificados.php', 'Certificados', 'merito'],
        'familias'    => ['familias.php', 'Famílias', 'turmas'],
        'classes'     => ['classes_ebd.php', 'Classes e professores', 'classes'],
        'ofertas'     => ['ofertas.php', 'Ofertas do dia', 'oferta'],   // Pacote Ofertas
        'financeiro'  => ['financeiro.php', 'Financeiro', 'financeiro'],
        'telao'       => ['telao.php', 'Telão (projetor)', 'telao'],
        'ajuda'       => ['ajuda.php', 'Ajuda', 'ajuda'],
    ];
    if ($u['nivel'] === 'ADMIN') { $secundario['usuarios'] = ['usuarios.php', 'Usuários', 'usuarios']; $secundario['saude'] = ['saude.php', 'Saúde do sistema', 'backup']; }
    $cong = db_val('SELECT nome_congregacao FROM congregacoes WHERE id=?', [$u['congregacao_id']], 'EBD');
    $iniciais = mb_strtoupper(implode('', array_map(fn($x) => mb_substr($x, 0, 1), array_slice(preg_split('/\s+/', trim($u['nome']) ?: 'U'), 0, 2))));

    echo '<aside class="lateral" aria-label="Menu">'
       . '<a class="lateral-marca" href="inicio.php"><img src="assets/ebd-simbolo.png" alt=""><span><b>EBD</b><small>@@SIGLA@@</small></span></a>'
       . '<nav class="lateral-nav"><span class="lateral-rotulo">Principal</span>';
    foreach ($principal as $k => [$href, $rot])
        echo '<a href="' . $href . '"' . ($k === $ativo ? ' aria-current="page"' : '') . '>' . ui_icone($k) . '<span>' . $rot . '</span></a>';
    echo '<span class="lateral-rotulo">Relatórios e gestão</span>';
    foreach ($secundario as $k => [$href, $rot, $ic])
        echo '<a href="' . $href . '"' . ($k === $ativo ? ' aria-current="page"' : '') . '>' . ui_icone($ic) . '<span>' . $rot . '</span></a>';
    echo '<a href="inicio.php#mais">' . ui_icone('mais') . '<span>Todos os módulos</span></a>';
    echo '</nav><div class="lateral-usuario"><span class="avatar">' . e($iniciais) . '</span>'
       . '<span class="lu-txt"><b>' . e($u['nome']) . '</b><small>' . e(ucfirst(mb_strtolower($u['nivel']))) . ' · ' . e($cong) . '</small></span>'
       . '<a href="logout.php" class="lu-sair" title="Sair">' . ui_icone('sair') . '</a></div></aside>';

    if ($inferior) {
        echo '<nav class="nav-inferior" aria-label="Menu principal">';
        foreach ($principal + ['mais' => ['inicio.php#mais', 'Mais']] as $k => [$href, $rot])
            echo '<a href="' . $href . '"' . ($k === $ativo ? ' aria-current="page"' : '') . '>' . ui_icone($k) . '<span>' . $rot . '</span></a>';
        echo '</nav>';
    }
}

/** Menu inferior do professor (celular e computador). */
function ui_nav_professor(string $ativo): void {
    $itens = [
        'classe'          => ['minha_classe.php', 'Minha classe', 'inicio'],
        'chamada'         => ['chamada.php', 'Chamada', 'chamada'],
        'aniversariantes' => ['aniversariantes.php', 'Aniversários', 'calendario'],
        'ajuda'           => ['ajuda.php', 'Ajuda', 'ajuda'],
        'sair'            => ['logout.php', 'Sair', 'sair'],
    ];
    echo '<nav class="nav-inferior nav-prof" aria-label="Menu">';
    foreach ($itens as $k => [$href, $rot, $ic])
        echo '<a href="' . $href . '"' . ($k === $ativo ? ' aria-current="page"' : '') . '>' . ui_icone($ic) . '<span>' . $rot . '</span></a>';
    echo '</nav>';
}

function ebd_proximo_domingo(): string {
    return date('Y-m-d', strtotime((int)date('w') === 0 ? '+7 days' : 'next sunday'));
}
require_once __DIR__ . '/trava_professor.php'; // trava do professor (01/11/2026)
