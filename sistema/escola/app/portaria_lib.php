<?php
/**
 * PORTARIA DA EBD (Pacote Portaria 1 · nov/2026)
 * Presença na entrada lendo o crachá com QR Code.
 * Funções usadas pela tela (portaria.php), pelo salvamento (api/portaria.php)
 * e pelos crachás (crachas.php). As regras de dia de aula e trava são as
 * mesmas da chamada (app/chamada_regras.php).
 */
require_once __DIR__ . '/chamada_regras.php';

const PORTARIA_PREFIXO_QR = 'EBD1:';

/* ------------------------------------------------------------------ */
/* Código do crachá                                                    */
/* ------------------------------------------------------------------ */
/** Código aleatório de 10 caracteres (sem 0/O, 1/I, para não confundir). Não contém dado pessoal. */
function portaria_novo_token(): string {
    $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $t = '';
    for ($i = 0; $i < 10; $i++) $t .= $abc[random_int(0, 31)];
    return $t;
}

/** Dá um código novo ao aluno (crachá perdido: o antigo para de funcionar). */
function portaria_trocar_token(int $alunoId): string {
    for ($i = 0; $i < 6; $i++) {
        $t = portaria_novo_token();
        try {
            db_q('UPDATE alunos SET qr_token=? WHERE id=?', [$t, $alunoId])->close();
            return $t;
        } catch (Throwable $e) { /* código repetido (raríssimo): tenta outro */ }
    }
    throw new RuntimeException('Não foi possível gerar o código do crachá.');
}

/** Garante que todo aluno tenha código (alunos novos recebem o seu aqui). */
function portaria_garantir_tokens(): int {
    $n = 0;
    foreach (db_all("SELECT id FROM alunos WHERE qr_token IS NULL OR qr_token=''") as $a) { portaria_trocar_token((int)$a['id']); $n++; }
    return $n;
}

/* ------------------------------------------------------------------ */
/* Alunos do dia                                                       */
/* ------------------------------------------------------------------ */
/**
 * Classe de cada aluno ativo na data: a matrícula mais recente até o trimestre
 * da data (dando preferência a MATRICULADO); sem matrícula, a classe da ficha.
 * @return array [aluno_id => ['classe_id'=>int, 'fora'=>bool]]
 */
function portaria_classes_dos_alunos(string $data, int $soAluno = 0): array {
    [$ano, $tri] = ebd_trimestre_de($data);
    $filtro = $soAluno ? ' AND m.aluno_id=' . $soAluno : '';
    $r = [];
    foreach (db_all("SELECT m.aluno_id, m.classe_id, m.ano, m.trimestre FROM matriculas_trimestrais m
                     WHERE (m.ano*10+m.trimestre) <= ? AND m.aluno_id IS NOT NULL AND m.classe_id IS NOT NULL $filtro
                     ORDER BY m.ano DESC, m.trimestre DESC, (m.status='MATRICULADO' OR m.status IS NULL) DESC, m.id DESC", [$ano * 10 + $tri]) as $m) {
        $aid = (int)$m['aluno_id'];
        if (isset($r[$aid])) continue;
        $r[$aid] = ['classe_id' => (int)$m['classe_id'], 'fora' => !((int)$m['ano'] === $ano && (int)$m['trimestre'] === $tri)];
    }
    return $r;
}

/** Professor(a) do dia: o que já foi informado na chamada; se ninguém informou, o da escala. */
function portaria_professor_do_dia(int $classeId, string $data): string {
    $r = trim((string)db_val("SELECT professor_nome FROM resumo_classe WHERE classe_id=? AND data_aula=? AND COALESCE(professor_nome,'')<>'' ORDER BY id DESC LIMIT 1", [$classeId, $data], ''));
    return $r !== '' ? $r : escala_professor($classeId, $data);
}

/**
 * Confere no cadastro da igreja o membro escolhido na portaria (Portaria 3).
 * @return array{id:int, nome:string, erro:string}  id=0 quando não é membro (ou a igreja não respondeu)
 */
function portaria_membro_da_igreja(int $idMembro, string $nomeDigitado): array {
    $r = ['id' => 0, 'nome' => $nomeDigitado, 'erro' => ''];
    if ($idMembro <= 0) return $r;
    try {
        require_once __DIR__ . '/integracao_igreja.php';
        $mem = ig_membros();
        if (!isset($mem[$idMembro])) return $r;
        $r['id'] = $idMembro;
        $r['nome'] = mb_strtoupper(mb_substr(trim((string)$mem[$idMembro]['nome']), 0, 100));
        $al = db_one("SELECT a.id, c.nome_classe FROM alunos a LEFT JOIN classes c ON c.id=a.classe_id WHERE a.id_membro=? AND a.status='ATIVO' LIMIT 1", [$idMembro]);
        if ($al) $r['erro'] = $r['nome'] . ' já é aluno(a) da EBD' . ($al['nome_classe'] ? ' (' . $al['nome_classe'] . ')' : '') . '. Dê a presença pelo nome na lista de alunos.';
    } catch (Throwable $e) { /* igreja fora do ar: segue só com o nome digitado */ }
    return $r;
}

/** Visitantes com nome registrados no dia, nas classes dadas. */
function portaria_visitantes(string $data, array $classeIds): array {
    if (!$classeIds) return [];
    $in = implode(',', array_map('intval', $classeIds));
    $r = [];
    foreach (db_all("SELECT * FROM ebd_visitantes WHERE data_aula=? AND classe_id IN ($in) ORDER BY id", [$data]) as $v)
        $r[] = ['id' => (int)$v['id'], 'n' => (string)$v['nome'], 'c' => (int)$v['classe_id'], 'hc' => substr((string)$v['criado_em'], 11, 5), 'm' => empty($v['id_membro']) ? 0 : 1];
    return $r;
}

/** Classes que têm aula na data, entre as que o usuário pode ver: [id => linha + 'aula' + 'trava' + 'finalizada'] */
function portaria_classes_do_dia(string $data): array {
    $r = [];
    $aulas = [];
    foreach (ebd_classes_visiveis() as $c) {
        $cong = (int)($c['congregacao_id'] ?: 1);
        if (!array_key_exists($cong, $aulas)) $aulas[$cong] = ebd_dia_de_aula($cong, $data);
        if (!$aulas[$cong]) continue;
        $r[(int)$c['id']] = [
            'id' => (int)$c['id'], 'nome' => (string)$c['nome_classe'], 'cong_id' => $cong, 'cong' => (string)($c['nome_congregacao'] ?? ''),
            'hora' => $aulas[$cong]['hora'], 'tipo' => $aulas[$cong]['tipo'],
            'trava' => strtoupper(chamada_trava_status($cong, $data)) === 'FECHADA',
            'finalizada' => (bool)chamada_finalizada((int)$c['id'], $data),
            'prof' => portaria_professor_do_dia((int)$c['id'], $data),
        ];
    }
    return $r;
}

/**
 * Tudo o que a tela da portaria precisa: classes do dia e alunos com a situação.
 * @return array{data:string, agora:string, classes:array, alunos:array}
 */
function portaria_estado(string $data): array {
    portaria_garantir_tokens();
    $classes = portaria_classes_do_dia($data);
    $alunos = [];
    if ($classes) {
        $mapa = portaria_classes_dos_alunos($data);
        $pres = [];
        foreach (db_all('SELECT aluno_id, classe_id, presente, tem_biblia, tem_revista, COALESCE(tem_harpa,0) tem_harpa, chegou_cedo, hora_chegada
                         FROM registros_presenca WHERE data_aula=? AND aluno_id > 0', [$data]) as $p) $pres[$p['aluno_id'] . '|' . $p['classe_id']] = $p;
        foreach (db_all("SELECT id, nome_aluno, classe_id, qr_token, codigo_ebd FROM alunos WHERE status='ATIVO' ORDER BY nome_aluno") as $a) {
            $aid = (int)$a['id'];
            $cid = $mapa[$aid]['classe_id'] ?? (int)$a['classe_id'];
            if (!$cid || !isset($classes[$cid])) continue;
            $p = $pres[$aid . '|' . $cid] ?? null;
            $alunos[] = [
                'id' => $aid, 'n' => (string)$a['nome_aluno'], 'c' => $cid, 't' => (string)$a['qr_token'], 'k' => (string)$a['codigo_ebd'],
                'fora' => isset($mapa[$aid]) ? (int)$mapa[$aid]['fora'] : 1,
                'p' => (int)($p['presente'] ?? 0), 'b' => (int)($p['tem_biblia'] ?? 0), 'r' => (int)($p['tem_revista'] ?? 0),
                'h' => (int)($p['tem_harpa'] ?? 0), 'cedo' => (int)($p['chegou_cedo'] ?? 0),
                'hc' => !empty($p['hora_chegada']) ? substr((string)$p['hora_chegada'], 0, 5) : '',
            ];
        }
    }
    return ['data' => $data, 'agora' => date('H:i:s'), 'classes' => array_values($classes), 'alunos' => $alunos,
            'visitantes' => portaria_visitantes($data, array_keys($classes))];
}

/* ------------------------------------------------------------------ */
/* Gravação                                                            */
/* ------------------------------------------------------------------ */
/** Recalcula os presentes no resumo da classe (cria o resumo se ainda não existir). */
function portaria_atualizar_resumo(int $classeId, string $data, int $congId): int {
    $presentes = (int)db_val('SELECT COUNT(*) FROM registros_presenca WHERE classe_id=? AND data_aula=? AND presente=1', [$classeId, $data], 0);
    $id = (int)db_val('SELECT id FROM resumo_classe WHERE classe_id=? AND data_aula=? ORDER BY id DESC LIMIT 1', [$classeId, $data], 0);
    $prof = escala_professor($classeId, $data);   // sem professor informado, vale o da escala
    if ($id) db_q("UPDATE resumo_classe SET presentes=?, professor_nome=IF(COALESCE(professor_nome,'')='', ?, professor_nome) WHERE id=?", [$presentes, $prof, $id])->close();
    else db_q('INSERT INTO resumo_classe (classe_id,data_aula,professor_nome,presentes,oferta_total,visitantes,congregacao_id) VALUES (?,?,?,?,0,0,?)',
            [$classeId, $data, $prof, $presentes, $congId])->close();
    return $presentes;
}

function portaria_log(int $classeId, string $data, int $alunoId, string $acao, string $payload = ''): void {
    try {
        db_q('INSERT INTO ebd_chamada_logs (usuario_id,classe_id,data_aula,aluno_id,acao,payload,ip,user_agent,created_at) VALUES (?,?,?,?,?,?,?,?,NOW())',
            [eu()['id'], $classeId, $data, $alunoId, $acao, mb_substr($payload, 0, 2000), (string)($_SERVER['REMOTE_ADDR'] ?? ''), substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250)])->close();
    } catch (Throwable $e) { error_log('portaria_log: ' . $e->getMessage()); }
}

/**
 * Confere se a portaria pode gravar para este aluno nesta data.
 * @return array{ok:bool, erro:string, classe:?array, aula:?array}
 */
function portaria_regras(int $alunoId, string $data): array {
    $r = ['ok' => false, 'erro' => '', 'classe' => null, 'aula' => null];
    if (!eu_equipe()) { $r['erro'] = 'A portaria é da secretaria e coordenação.'; return $r; }
    if (!ebd_data_valida($data)) { $r['erro'] = 'Data inválida.'; return $r; }
    $dias = (strtotime(ebd_hoje()) - strtotime($data)) / 86400;
    if ($dias < 0 || $dias > 2) { $r['erro'] = 'A portaria só registra a aula do dia.'; return $r; }
    $a = db_one("SELECT id, classe_id, status FROM alunos WHERE id=?", [$alunoId]);
    if (!$a) { $r['erro'] = 'Aluno não encontrado.'; return $r; }
    if ($a['status'] !== 'ATIVO') { $r['erro'] = 'Aluno inativo. Fale com a secretaria.'; return $r; }
    $mapa = portaria_classes_dos_alunos($data, $alunoId);
    $cid = $mapa[$alunoId]['classe_id'] ?? (int)$a['classe_id'];
    $classe = $cid ? db_one('SELECT c.id, c.nome_classe, c.congregacao_id FROM classes c WHERE c.id=?', [$cid]) : null;
    if (!$classe) { $r['erro'] = 'Aluno sem turma. Matricule em Turmas.'; return $r; }
    $classe['congregacao_id'] = (int)($classe['congregacao_id'] ?: 1);
    if (!ebd_pode_congregacao($classe['congregacao_id'])) { $r['erro'] = 'Aluno de outra congregação.'; return $r; }
    $aula = ebd_dia_de_aula($classe['congregacao_id'], $data);
    if (!$aula) { $r['erro'] = 'Não há aula nesta data. Abra uma aula em data especial.'; return $r; }
    if (strtoupper(chamada_trava_status($classe['congregacao_id'], $data)) === 'FECHADA') { $r['erro'] = 'A secretaria já encerrou os lançamentos desta aula.'; return $r; }
    $r['ok'] = true; $r['classe'] = $classe; $r['aula'] = $aula;
    return $r;
}

/** Chegou antes (ou na hora) do início da aula? $hora e $inicio em HH:MM[:SS]. */
function portaria_cedo(?string $hora, string $inicio): int {
    return ($hora !== null && $hora !== '' && substr($hora, 0, 5) <= substr($inicio, 0, 5)) ? 1 : 0;
}
