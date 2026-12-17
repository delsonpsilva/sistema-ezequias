<?php
/**
 * EXTRAS DO DIA A DIA (Pacote A · out/2026)
 * Aniversariantes, visitantes e o resumo do domingo para WhatsApp.
 */
require_once __DIR__ . '/frequencia.php';

/** Próximo aniversário (a partir de $ref) de uma data de nascimento. */
function aniv_proximo(string $nasc, string $ref): string {
    [$y, $m, $d] = array_map('intval', explode('-', $nasc));
    $anoRef = (int)substr($ref, 0, 4);
    foreach ([$anoRef, $anoRef + 1] as $a) {
        $dd = ($m === 2 && $d === 29 && !checkdate(2, 29, $a)) ? 28 : $d;
        $dt = sprintf('%04d-%02d-%02d', $a, $m, $dd);
        if ($dt >= $ref) return $dt;
    }
    return $ref;
}

/**
 * Aniversariantes entre $de e $ate (alunos ativos e professores ativos).
 * Filtra pelas classes visíveis; $classeId limita a uma classe.
 */
function aniversariantes(string $de, string $ate, int $classeId = 0): array {
    $classes = ebd_classes_visiveis();
    $ids = array_map(fn($c) => (int)$c['id'], $classes);
    if ($classeId) $ids = array_values(array_intersect($ids, [$classeId]));
    if (!$ids) return [];
    $in = implode(',', $ids);
    $nomes = array_column($classes, 'nome_classe', 'id');
    [$ano, $tri] = ebd_trimestre_de($de);
    $lista = [];
    $alunos = db_all("SELECT a.id, a.nome_aluno AS nome, a.data_nascimento, a.whatsapp, a.telefone,
                             COALESCE(m.classe_id, a.classe_id) AS classe_id
                      FROM alunos a
                      LEFT JOIN matriculas_trimestrais m ON m.aluno_id=a.id AND m.ano=? AND m.trimestre=?
                      WHERE a.status='ATIVO' AND a.data_nascimento IS NOT NULL AND a.data_nascimento > '1900-01-01'
                        AND COALESCE(m.classe_id, a.classe_id) IN ($in)", [$ano, $tri]);
    foreach ($alunos as $a) $lista[] = $a + ['tipo' => 'aluno'];
    foreach (db_all("SELECT id, nome_professor AS nome, data_nascimento, whatsapp, telefone, classe_id FROM professores
                     WHERE status='ATIVO' AND data_nascimento IS NOT NULL AND classe_id IN ($in)") as $p) $lista[] = $p + ['tipo' => 'professor'];
    $out = [];
    $vistos = [];
    foreach ($lista as $p) {
        $prox = aniv_proximo($p['data_nascimento'], $de);
        if ($prox > $ate) continue;
        $chave = mb_strtoupper(trim($p['nome'])) . $p['data_nascimento'];
        if (isset($vistos[$chave])) continue;   // professor que também é aluno
        $vistos[$chave] = true;
        $p['dia'] = $prox;
        $p['idade'] = (int)substr($prox, 0, 4) - (int)substr($p['data_nascimento'], 0, 4);
        $p['classe'] = $nomes[(int)$p['classe_id']] ?? '';
        $out[] = $p;
    }
    usort($out, fn($a, $b) => strcmp($a['dia'], $b['dia']) ?: strcmp($a['nome'], $b['nome']));
    return $out;
}

function aniv_mensagem(string $nome): string {
    $primeiro = mb_convert_case(mb_strtolower(explode(' ', trim($nome))[0]), MB_CASE_TITLE);
    return "Paz do Senhor, $primeiro! 🎉 A Escola Bíblica Dominical da @@SIGLA@@ deseja a você um feliz aniversário! "
         . "Que o Senhor te abençoe e te guarde, e que este novo ano de vida seja cheio da graça de Deus. (Números 6:24) 🙏";
}

/** Texto do resumo do domingo, pronto para colar no WhatsApp. */
function resumo_domingo_texto(string $domingo, array $classes): string {
    $ids = array_map(fn($c) => (int)$c['id'], $classes);
    if (!$ids) return '';
    [$ano, $tri] = ebd_trimestre_de($domingo);
    $linhas = []; $tp = 0; $tm = 0; $tv = 0; $to = 0.0; $destaque = null;
    foreach ($classes as $c) {
        $cid = (int)$c['id'];
        $mat = (int)db_val('SELECT COUNT(*) FROM matriculas_trimestrais WHERE classe_id=? AND ano=? AND trimestre=?', [$cid, $ano, $tri], 0);
        $p = (int)db_val('SELECT COUNT(*) FROM registros_presenca WHERE classe_id=? AND data_aula=? AND presente=1', [$cid, $domingo], 0);
        $r = db_one('SELECT visitantes, oferta_total FROM resumo_classe WHERE classe_id=? AND data_aula=? ORDER BY id DESC LIMIT 1', [$cid, $domingo]);
        if (!$p && !$r) { $linhas[] = "• {$c['nome_classe']}: sem chamada"; continue; }
        $pct = $mat ? min(100, round($p / $mat * 100)) : 0;
        $linhas[] = "• {$c['nome_classe']}: $p de $mat ($pct%)";
        $tp += $p; $tm += $mat; $tv += (int)($r['visitantes'] ?? 0); $to += (float)($r['oferta_total'] ?? 0);
        if ($mat >= 3 && (!$destaque || $pct > $destaque[1])) $destaque = [$c['nome_classe'], $pct];
    }
    $pctG = $tm ? round($tp / $tm * 100) : 0;
    $lic = licao_do_dia(0, $domingo);
    $txt = "📖 *EBD @@SIGLA@@ — " . ebd_data_br($domingo) . "*\n"
         . ($lic ? "📚 " . licao_rotulo($lic) . "\n" : '') . "\n"
         . "👥 Presentes: *$tp* de $tm matriculados ($pctG%)\n"
         . "🙋 Visitantes: *$tv*\n"
         . "💰 Ofertas: *R$ " . number_format($to, 2, ',', '.') . "*\n\n"
         . implode("\n", $linhas);
    $comChamada = count(array_filter($linhas, fn($l) => !str_ends_with($l, 'sem chamada')));
    if ($destaque && $comChamada >= 2) $txt .= "\n\n🏆 Classe destaque: *{$destaque[0]}* ({$destaque[1]}%)";
    $sem = date('Y-m-d', strtotime("$domingo +6 days"));
    $an = aniversariantes(date('Y-m-d', strtotime("$domingo +1 day")), $sem);
    if ($an) $txt .= "\n\n🎂 Aniversariantes da semana: " . implode(', ', array_map(fn($a) => mb_convert_case(mb_strtolower(explode(' ', $a['nome'])[0]), MB_CASE_TITLE) . ' (' . date('d/m', strtotime($a['dia'])) . ')', $an));
    $txt .= "\n\n_“Examinais as Escrituras…” João 5:39_";
    return $txt;
}

/* ------------------------------ Visitantes ------------------------------ */
function visitantes_do_dia(int $classeId, string $data): array {
    return db_all('SELECT id, nome, telefone, convidado_por, aluno_id FROM ebd_visitantes WHERE classe_id=? AND data_aula=? ORDER BY id', [$classeId, $data]);
}
function visitante_mensagem(string $nome): string {
    $primeiro = mb_convert_case(mb_strtolower(explode(' ', trim($nome))[0]), MB_CASE_TITLE);
    return "Paz do Senhor, $primeiro! Foi uma alegria ter você conosco na Escola Bíblica Dominical da @@SIGLA@@. "
         . "Você é muito bem-vindo(a)! Esperamos você no próximo domingo. Deus te abençoe! 🙏";
}

/* ------------------------------ Lições (Pacote B) ------------------------------ */
/** Lição do domingo: a da própria classe, senão a geral (classe_id=0). */
function licao_do_dia(int $classeId, string $data): ?array {
    try {
        return db_one('SELECT * FROM ebd_licoes WHERE data_aula=? AND classe_id IN (0,?) ORDER BY classe_id DESC LIMIT 1', [$data, $classeId]);
    } catch (Throwable $e) { return null; }
}
function licao_tema(int $ano, int $tri, int $classeId = 0): ?array {
    try {
        return db_one('SELECT * FROM ebd_licoes_tema WHERE ano=? AND trimestre=? AND classe_id IN (0,?) ORDER BY classe_id DESC LIMIT 1', [$ano, $tri, $classeId]);
    } catch (Throwable $e) { return null; }
}
function licao_rotulo(?array $l): string {
    if (!$l) return '';
    return ($l['numero'] ? 'Lição ' . (int)$l['numero'] . ' · ' : '') . $l['titulo'];
}
/** Todos os domingos de um trimestre. */
function domingos_do_trimestre(int $ano, int $tri): array {
    $d = strtotime(ebd_trimestre_inicio($ano, $tri));
    $fim = strtotime(date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $ano, $tri * 3))));
    if ((int)date('w', $d) !== 0) $d = strtotime('next sunday', $d);
    $out = [];
    for (; $d <= $fim; $d = strtotime('+7 days', $d)) $out[] = date('Y-m-d', $d);
    return $out;
}

/* ------------------------------ Ranking das classes (Pacote C) ------------------------------ */
/** Números de cada classe num domingo (para telão e destaque). */
function ranking_domingo(string $data, array $classes): array {
    [$ano, $tri] = ebd_trimestre_de($data);
    $out = [];
    foreach ($classes as $c) {
        $cid = (int)$c['id'];
        $mat = (int)db_val('SELECT COUNT(*) FROM matriculas_trimestrais WHERE classe_id=? AND ano=? AND trimestre=?', [$cid, $ano, $tri], 0);
        $r = db_one('SELECT SUM(presente=1) p, SUM(presente=1 AND tem_biblia=1) b, SUM(presente=1 AND tem_revista=1) rv, COUNT(*) n
                     FROM registros_presenca WHERE classe_id=? AND data_aula=? AND aluno_id > 0', [$cid, $data]);   // só aluno de verdade (igual aos Relatórios)
        $res = db_one('SELECT visitantes, oferta_total FROM resumo_classe WHERE classe_id=? AND data_aula=? ORDER BY id DESC LIMIT 1', [$cid, $data]);
        $p = (int)($r['p'] ?? 0);
        $out[] = ['id' => $cid, 'nome' => $c['nome_classe'], 'mat' => $mat, 'pres' => $p,
                  'pct' => $mat ? min(100, (int)round($p / $mat * 100)) : 0,
                  'biblias' => (int)($r['b'] ?? 0), 'revistas' => (int)($r['rv'] ?? 0),
                  'visit' => (int)($res['visitantes'] ?? 0), 'oferta' => (float)($res['oferta_total'] ?? 0),
                  'tem' => ((int)($r['n'] ?? 0) > 0 || $res !== null)];
    }
    usort($out, fn($a, $b) => [$b['tem'], $b['pct'], $b['biblias']] <=> [$a['tem'], $a['pct'], $a['biblias']]);
    return $out;
}
/** Frequência de cada classe no trimestre (presenças ÷ matriculados × aulas dadas). */
function ranking_trimestre(array $classes, int $ano, int $tri, ?string $ate = null): array {
    $de = ebd_trimestre_inicio($ano, $tri);
    $ate = $ate ?: date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $ano, $tri * 3)));
    $out = [];
    foreach ($classes as $c) {
        $cid = (int)$c['id'];
        $mat = (int)db_val('SELECT COUNT(*) FROM matriculas_trimestrais WHERE classe_id=? AND ano=? AND trimestre=?', [$cid, $ano, $tri], 0);
        $aulas = (int)db_val('SELECT COUNT(DISTINCT data_aula) FROM registros_presenca WHERE classe_id=? AND data_aula BETWEEN ? AND ? AND presente=1', [$cid, $de, $ate], 0);
        $pres = (int)db_val('SELECT COUNT(*) FROM registros_presenca WHERE classe_id=? AND data_aula BETWEEN ? AND ? AND presente=1', [$cid, $de, $ate], 0);
        $out[] = ['id' => $cid, 'nome' => $c['nome_classe'], 'mat' => $mat, 'aulas' => $aulas, 'pres' => $pres,
                  'pct' => ($mat && $aulas) ? min(100, (int)round($pres / ($mat * $aulas) * 100)) : 0];
    }
    usort($out, fn($a, $b) => $b['pct'] <=> $a['pct']);
    return $out;
}
