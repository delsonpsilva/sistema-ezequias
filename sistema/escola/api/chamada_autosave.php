<?php
/**
 * SALVAMENTO AUTOMÁTICO DA CHAMADA - versão Etapa 2 (setembro/2026)
 * Mesmo formato de antes (acao = aluno | global | draft | finalizar),
 * agora com as MESMAS regras da tela (app/chamada_regras.php):
 *  - professor só grava a própria classe, no domingo;
 *  - equipe grava qualquer data até hoje, na(s) sua(s) congregação(ões);
 *  - nunca duplica aluno no mesmo domingo;
 *  - o resumo da classe (presentes) é recalculado sempre.
 */
require_once dirname(__DIR__) . '/app/chamada_regras.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(bool $ok, string $msg, array $extra = []): void {
    echo json_encode(array_merge(['ok' => $ok, 'msg' => $msg, 'time' => date('H:i:s')], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}
function post(string $k, $d = null) { return $_POST[$k] ?? $d; }
function valor_br($v): float { return round((float)str_replace(',', '.', (string)$v), 2); }

function log_chamada(int $uid, int $classeId, string $data, int $alunoId, string $acao, string $payload = ''): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? ''; $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);
    try {
        db_q('INSERT INTO ebd_chamada_logs (usuario_id,classe_id,data_aula,aluno_id,acao,payload,ip,user_agent,created_at) VALUES (?,?,?,?,?,?,?,?,NOW())',
            [$uid, $classeId, $data, $alunoId, $acao, $payload, $ip, $ua])->close();
    } catch (Throwable $e) { error_log('log_chamada: ' . $e->getMessage()); }
}

/** Recalcula o resumo da classe no dia (cria se não existir). */
function atualizar_resumo(int $classeId, string $data, int $congId, ?array $campos = null): int {
    // Pacote Ofertas: depois que a secretaria lança a oferta da classe, a tela do professor não troca mais o valor
    if ($campos !== null && !eu_equipe()) {
        try {
            if (db_val('SELECT id FROM ebd_ofertas_lancadas WHERE classe_id=? AND data_aula=? LIMIT 1', [$classeId, $data]))
                $campos['oferta'] = (float)db_val('SELECT COALESCE(SUM(oferta_total),0) FROM resumo_classe WHERE classe_id=? AND data_aula=?', [$classeId, $data], 0);
        } catch (Throwable $e) {}
    }
    $presentes = (int)db_val('SELECT COUNT(*) FROM registros_presenca WHERE classe_id=? AND data_aula=? AND presente=1', [$classeId, $data], 0);
    $id = (int)db_val('SELECT id FROM resumo_classe WHERE classe_id=? AND data_aula=? ORDER BY id DESC LIMIT 1', [$classeId, $data], 0);
    if ($id) {
        if ($campos) {
            db_q('UPDATE resumo_classe SET professor_nome=?, presentes=?, oferta_total=?, visitantes=?, congregacao_id=? WHERE id=?',
                [$campos['prof'], $presentes, $campos['oferta'], $campos['visit'], $congId, $id])->close();
        } else {
            db_q('UPDATE resumo_classe SET presentes=?, congregacao_id=? WHERE id=?', [$presentes, $congId, $id])->close();
        }
    } else {
        $c = $campos ?? ['prof' => '', 'oferta' => 0.0, 'visit' => 0];
        db_q('INSERT INTO resumo_classe (classe_id,data_aula,professor_nome,presentes,oferta_total,visitantes,congregacao_id) VALUES (?,?,?,?,?,?,?)',
            [$classeId, $data, $c['prof'], $presentes, $c['oferta'], $c['visit'], $congId])->close();
    }
    return $presentes;
}

try {
    if (empty($_SESSION['usuario_id'])) out(false, 'Sessão expirada. Entre novamente no sistema.', ['sessao' => false]);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'Método inválido.');

    $u        = eu();
    $acao     = (string)post('acao', '');
    $classeId = (int)post('classe_id', 0);
    $data     = (string)post('data_aula', '');

    $regra = chamada_regras($classeId, $data, true);
    if (!$regra['ok'] || !$regra['editavel']) out(false, $regra['erro'] ?: 'Alteração bloqueada.', ['bloqueado' => true]);
    $congId = (int)$regra['classe']['congregacao_id'];

    // Portaria (nov/2026): a tela da chamada consulta o que a portaria já marcou
    if ($acao === 'estado') {
        $linhas = db_all('SELECT aluno_id, presente, tem_biblia, tem_revista, COALESCE(tem_harpa,0) tem_harpa, chegou_cedo, hora_chegada
                          FROM registros_presenca WHERE classe_id=? AND data_aula=? AND aluno_id > 0', [$classeId, $data]);
        foreach ($linhas as &$l) {
            foreach (['aluno_id', 'presente', 'tem_biblia', 'tem_revista', 'tem_harpa', 'chegou_cedo'] as $k) $l[$k] = (int)$l[$k];
            $l['hora_chegada'] = $l['hora_chegada'] ? substr((string)$l['hora_chegada'], 0, 5) : '';
        }
        unset($l);
        out(true, 'ok', ['linhas' => $linhas]);
    }

    if ($acao === 'aluno') {
        $alunoId  = (int)post('aluno_id', 0);
        if (!$alunoId || !db_val('SELECT id FROM alunos WHERE id=?', [$alunoId])) out(false, 'Aluno inválido.');
        $presente = (int)post('presente', 0) ? 1 : 0;
        $biblia   = $presente && (int)post('tem_biblia', 0) ? 1 : 0;
        $revista  = $presente && (int)post('tem_revista', 0) ? 1 : 0;
        $cedo     = $presente && (int)post('chegou_cedo', 0) ? 1 : 0;
        $valor    = valor_br(post('valor_oferta', '0'));

        db_q('INSERT INTO registros_presenca (aluno_id,classe_id,congregacao_id,data_aula,presente,tem_biblia,tem_revista,valor_oferta,chegou_cedo,visitantes)
              VALUES (?,?,?,?,?,?,?,?,?,0)
              ON DUPLICATE KEY UPDATE presente=VALUES(presente), tem_biblia=VALUES(tem_biblia), tem_revista=VALUES(tem_revista),
                                      valor_oferta=VALUES(valor_oferta), chegou_cedo=VALUES(chegou_cedo), congregacao_id=VALUES(congregacao_id)',
            [$alunoId, $classeId, $congId, $data, $presente, $biblia, $revista, $valor, $cedo])->close();
        // Harpa: só mexe quando a tela nova envia o campo (celular com a tela antiga guardada não apaga nada)
        if (isset($_POST['tem_harpa'])) {
            db_q('UPDATE registros_presenca SET tem_harpa=? WHERE aluno_id=? AND classe_id=? AND data_aula=?',
                [$presente && (int)post('tem_harpa', 0) ? 1 : 0, $alunoId, $classeId, $data])->close();
        }
        // Desmarcou a presença: a hora de chegada da portaria deixa de valer
        if (!$presente) db_q('UPDATE registros_presenca SET hora_chegada=NULL, tem_harpa=0 WHERE aluno_id=? AND classe_id=? AND data_aula=?', [$alunoId, $classeId, $data])->close();
        $presentes = atualizar_resumo($classeId, $data, $congId);
        log_chamada($u['id'], $classeId, $data, $alunoId, 'autosave_aluno', json_encode($_POST, JSON_UNESCAPED_UNICODE));
        out(true, 'Aluno salvo.', ['presentes' => $presentes]);
    }

    if ($acao === 'global') {
        $campos = [
            'prof'   => mb_substr(trim((string)post('professor_nome', '')), 0, 100),
            'visit'  => max(0, (int)post('visitantes', 0)),
            'oferta' => max(0, valor_br(post('oferta_total', '0'))),
        ];
        $presentes = atualizar_resumo($classeId, $data, $congId, $campos);
        log_chamada($u['id'], $classeId, $data, 0, 'autosave_global', json_encode($_POST, JSON_UNESCAPED_UNICODE));
        out(true, 'Resumo salvo.', ['presentes' => $presentes]);
    }

    if ($acao === 'draft') {
        $payload = (string)post('payload', '{}');
        if (strlen($payload) > 200000) out(false, 'Rascunho grande demais.');
        db_q('INSERT INTO ebd_chamada_drafts (usuario_id,classe_id,data_aula,payload_json,created_at,updated_at) VALUES (?,?,?,?,NOW(),NOW())
              ON DUPLICATE KEY UPDATE payload_json=VALUES(payload_json), updated_at=NOW()', [$u['id'], $classeId, $data, $payload])->close();
        out(true, 'Rascunho salvo.');
    }

    if ($acao === 'visitante_add') {
        $nome = mb_strtoupper(mb_substr(trim(preg_replace('/\s+/', ' ', (string)post('nome', ''))), 0, 100));
        if (mb_strlen($nome) < 2) out(false, 'Informe o nome do visitante.');
        $tel = mb_substr(preg_replace('/[^0-9()+\- ]/', '', (string)post('telefone', '')), 0, 30);
        $conv = mb_substr(trim((string)post('convidado_por', '')), 0, 100);
        db_q('INSERT INTO ebd_visitantes (classe_id, congregacao_id, data_aula, nome, telefone, convidado_por, usuario_id) VALUES (?,?,?,?,?,?,?)',
            [$classeId, $congId, $data, $nome, $tel, $conv, $u['id']])->close();
        $vid = (int)$conn->insert_id;
        // o total de visitantes nunca fica menor que a quantidade de visitantes com nome
        $nomeados = (int)db_val('SELECT COUNT(*) FROM ebd_visitantes WHERE classe_id=? AND data_aula=?', [$classeId, $data], 0);
        atualizar_resumo($classeId, $data, $congId);
        db_q('UPDATE resumo_classe SET visitantes=GREATEST(visitantes, ?) WHERE classe_id=? AND data_aula=?', [$nomeados, $classeId, $data])->close();
        $visit = (int)db_val('SELECT visitantes FROM resumo_classe WHERE classe_id=? AND data_aula=? ORDER BY id DESC LIMIT 1', [$classeId, $data], 0);
        log_chamada($u['id'], $classeId, $data, 0, 'visitante_add', $nome);
        out(true, 'Visitante registrado.', ['id' => $vid, 'nome' => $nome, 'visitantes' => $visit]);
    }

    if ($acao === 'visitante_del') {
        $vid = (int)post('id', 0);
        db_q('DELETE FROM ebd_visitantes WHERE id=? AND classe_id=? AND data_aula=? AND aluno_id IS NULL', [$vid, $classeId, $data])->close();
        log_chamada($u['id'], $classeId, $data, 0, 'visitante_del', (string)$vid);
        out(true, 'Visitante removido.');
    }

    if ($acao === 'finalizar') {
        $obs = mb_substr(trim((string)post('observacao', '')), 0, 500);
        $presentes = atualizar_resumo($classeId, $data, $congId);
        db_q('INSERT INTO ebd_chamada_finalizadas (classe_id,data_aula,usuario_id,observacao,created_at) VALUES (?,?,?,?,NOW())
              ON DUPLICATE KEY UPDATE usuario_id=VALUES(usuario_id), observacao=VALUES(observacao), updated_at=NOW()',
            [$classeId, $data, $u['id'], $obs])->close();
        log_chamada($u['id'], $classeId, $data, 0, 'finalizar_chamada', $obs);
        out(true, 'Chamada finalizada com sucesso.', ['presentes' => $presentes]);
    }

    out(false, 'Ação não reconhecida.');
} catch (Throwable $e) {
    error_log('chamada_autosave: ' . $e->getMessage());
    out(false, 'Erro no servidor ao salvar. Tente de novo em instantes.');
}
