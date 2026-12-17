<?php
/**
 * CÁLCULOS DE FREQUÊNCIA - fonte única para relatórios, faltosos e início.
 *
 * Definições (as mesmas em todas as telas):
 *  - AULA: um dia em que a classe tem resumo OU marcações de presença,
 *          exceto quando foi marcado "NÃO HOUVE AULA".
 *  - AULAS POSSÍVEIS de um aluno: aulas da classe em que ele estava
 *          matriculado no trimestre daquela data.
 *  - FREQUÊNCIA: presenças / aulas possíveis (máx. 100%).
 */
require_once __DIR__ . '/nucleo.php';

/** Aulas realizadas: [classe_id => [data => true]] */
function freq_aulas(array $classeIds, string $de, string $ate): array {
    if (!$classeIds) return [];
    $in = implode(',', array_map('intval', $classeIds));
    $rows = db_all("SELECT classe_id, data_aula FROM resumo_classe WHERE classe_id IN ($in) AND data_aula BETWEEN ? AND ?
                    UNION SELECT classe_id, data_aula FROM registros_presenca WHERE classe_id IN ($in) AND data_aula BETWEEN ? AND ?",
        [$de, $ate, $de, $ate]);
    $sem = [];
    foreach (db_all("SELECT classe_id, data_aula FROM ebd_chamada_finalizadas WHERE classe_id IN ($in) AND data_aula BETWEEN ? AND ? AND observacao='NÃO HOUVE AULA'", [$de, $ate]) as $r)
        $sem[$r['classe_id'] . '|' . $r['data_aula']] = true;
    $aulas = [];
    foreach ($rows as $r) {
        if (isset($sem[$r['classe_id'] . '|' . $r['data_aula']])) continue;
        $aulas[(int)$r['classe_id']][$r['data_aula']] = true;
    }
    foreach ($aulas as &$d) ksort($d);
    return $aulas;
}

/** Matrículas por trimestre: ["ano-tri"][classe_id][aluno_id] = true */
function freq_matriculas(array $classeIds, string $de, string $ate): array {
    if (!$classeIds) return [];
    $in = implode(',', array_map('intval', $classeIds));
    [$a1, $t1] = ebd_trimestre_de($de); [$a2, $t2] = ebd_trimestre_de($ate);
    $m = [];
    foreach (db_all("SELECT aluno_id, classe_id, ano, trimestre FROM matriculas_trimestrais
                     WHERE classe_id IN ($in) AND (ano*10+trimestre) BETWEEN ? AND ?", [$a1 * 10 + $t1, $a2 * 10 + $t2]) as $r)
        $m[$r['ano'] . '-' . $r['trimestre']][(int)$r['classe_id']][(int)$r['aluno_id']] = true;
    return $m;
}

/** Registros de presença: [classe_id][aluno_id][data] = row */
function freq_registros(array $classeIds, string $de, string $ate): array {
    if (!$classeIds) return [];
    $in = implode(',', array_map('intval', $classeIds));
    $r = [];
    foreach (db_all("SELECT aluno_id, classe_id, data_aula, presente, tem_biblia, tem_revista, chegou_cedo
                     FROM registros_presenca WHERE classe_id IN ($in) AND data_aula BETWEEN ? AND ? AND aluno_id > 0", [$de, $ate]) as $x)   // ignora marcações sem aluno
        $r[(int)$x['classe_id']][(int)$x['aluno_id']][$x['data_aula']] = $x;
    return $r;
}

function freq_chave_tri(string $data): string { [$a, $t] = ebd_trimestre_de($data); return "$a-$t"; }

/**
 * Faltosos: alunos ATIVOS matriculados no trimestre atual com N+ faltas seguidas
 * nas últimas aulas da própria classe.
 * @return array lista ordenada (mais faltas primeiro)
 */
function freq_faltosos(array $classes, int $minimo = 3): array {
    $ids = array_map(fn($c) => (int)$c['id'], $classes);
    if (!$ids) return [];
    $nomes = array_column($classes, 'nome_classe', 'id');
    [$ano, $tri] = ebd_trimestre_atual();
    $ate = ebd_hoje();
    $de  = date('Y-m-d', strtotime('-26 weeks'));
    $aulas = freq_aulas($ids, $de, $ate);
    $regs  = freq_registros($ids, $de, $ate);
    $in = implode(',', $ids);
    $mats = db_all("SELECT m.aluno_id, m.classe_id, a.nome_aluno, a.whatsapp, a.telefone
                    FROM matriculas_trimestrais m JOIN alunos a ON a.id=m.aluno_id AND a.status='ATIVO'
                    WHERE m.ano=? AND m.trimestre=? AND m.classe_id IN ($in)", [$ano, $tri]);
    if (!$mats) return [];
    $contatos = [];
    $idsAl = implode(',', array_map(fn($m) => (int)$m['aluno_id'], $mats));
    foreach (db_all("SELECT aluno_id, MAX(data_contato) ult FROM ebd_followup_pastoral WHERE aluno_id IN ($idsAl) GROUP BY aluno_id") as $c)
        $contatos[(int)$c['aluno_id']] = $c['ult'];

    $lista = [];
    foreach ($mats as $m) {
        $cid = (int)$m['classe_id']; $aid = (int)$m['aluno_id'];
        $datas = array_reverse(array_keys($aulas[$cid] ?? []));   // mais recente primeiro
        $seguidas = 0; $ultima = null;
        foreach ($datas as $d) {
            if (!empty($regs[$cid][$aid][$d]['presente'])) { $ultima = $d; break; }
            $seguidas++;
        }
        if ($ultima === null) {   // procura a última presença em qualquer época
            $ultima = db_val('SELECT MAX(data_aula) FROM registros_presenca WHERE aluno_id=? AND presente=1', [$aid]);
        }
        if ($seguidas < $minimo) continue;
        $nivel = $seguidas >= 8 ? ['evasao', 'Afastado'] : ($seguidas >= 5 ? ['risco', 'Risco'] : ['atencao', 'Atenção']);
        $lista[] = $m + ['classe' => $nomes[$cid] ?? '', 'seguidas' => $seguidas, 'ultima' => $ultima,
                         'nivel' => $nivel, 'contato' => $contatos[$aid] ?? null];
    }
    usort($lista, fn($a, $b) => $b['seguidas'] <=> $a['seguidas'] ?: strcmp($a['nome_aluno'], $b['nome_aluno']));
    return $lista;
}

/** Link de WhatsApp (Brasil) ou null. */
function ebd_link_whatsapp(?string $numero, string $mensagem = ''): ?string {
    $n = preg_replace('/\D/', '', (string)$numero);
    if (strlen($n) < 10) return null;
    if (strlen($n) <= 11) $n = '55' . $n;
    return 'https://wa.me/' . $n . ($mensagem !== '' ? '?text=' . rawurlencode($mensagem) : '');
}

/**
 * Frequência de cada aluno no período, somando todas as classes em que esteve
 * (quem mudou de classe no ano não perde a contagem).
 * @return array [aluno_id => ['pos'=>, 'pres'=>, 'freq'=>, 'classe_id'=> (a mais recente)]]
 */
function freq_por_aluno(array $classeIds, string $de, string $ate): array {
    $aulas = freq_aulas($classeIds, $de, $ate);
    $mats  = freq_matriculas($classeIds, $de, $ate);
    $regs  = freq_registros($classeIds, $de, $ate);
    $r = [];
    foreach ($classeIds as $cid) {
        foreach (array_keys($aulas[$cid] ?? []) as $d) {
            foreach ($mats[freq_chave_tri($d)][$cid] ?? [] as $aid => $_) {
                $r[$aid]['pos'] = ($r[$aid]['pos'] ?? 0) + 1;
                if (($r[$aid]['ult'] ?? '') < $d) { $r[$aid]['ult'] = $d; $r[$aid]['classe_id'] = $cid; }
            }
            foreach ($regs[$cid] ?? [] as $aid => $pd) {
                if (!empty($pd[$d]['presente']) && isset($mats[freq_chave_tri($d)][$cid][$aid])) $r[$aid]['pres'] = ($r[$aid]['pres'] ?? 0) + 1;
            }
        }
    }
    foreach ($r as $aid => &$x) {
        $x['pres'] = $x['pres'] ?? 0; $x['pos'] = $x['pos'] ?? 0;
        $x['freq'] = $x['pos'] ? min(100, (int)floor($x['pres'] / $x['pos'] * 100)) : 0;
    }
    return $r;
}
