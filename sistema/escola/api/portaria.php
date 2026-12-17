<?php
/**
 * PORTARIA DA EBD - salvamento (Pacote Portaria 1 · nov/2026)
 * acao = estado | marcar | desfazer | visitante
 * Só a equipe (ADMIN, SEDE, SECRETARIO, COORDENADOR). Mesmas travas da chamada.
 */
require_once dirname(__DIR__) . '/app/portaria_lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function p_out(bool $ok, string $msg, array $extra = []): void {
    echo json_encode(array_merge(['ok' => $ok, 'msg' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}
function p_post(string $k, $d = null) { return $_POST[$k] ?? $d; }

try {
    if (empty($_SESSION['usuario_id'])) p_out(false, 'Sessão expirada. Entre novamente no sistema.', ['sessao' => false]);
    if (!eu_equipe()) { http_response_code(403); p_out(false, 'A portaria é da secretaria e coordenação.', ['bloqueado' => true]); }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') p_out(false, 'Método inválido.');
    if (!hash_equals((string)ebd_csrf_token(), (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? p_post('csrf_token', '')))) {
        p_out(false, 'Página antiga. Atualize a tela da portaria.', ['recarregar' => true]);
    }

    $acao = (string)p_post('acao', '');
    $data = (string)p_post('data_aula', ebd_hoje());

    if ($acao === 'estado') {
        p_out(true, 'ok', portaria_estado(ebd_hoje()));
    }

    if ($acao === 'marcar' || $acao === 'desfazer') {
        $alunoId = (int)p_post('aluno_id', 0);
        $regra = portaria_regras($alunoId, $data);
        if (!$regra['ok']) p_out(false, $regra['erro'], ['bloqueado' => true]);
        $cid = (int)$regra['classe']['id']; $cong = (int)$regra['classe']['congregacao_id'];
        $atual = db_one('SELECT presente, tem_biblia, tem_revista, COALESCE(tem_harpa,0) tem_harpa, chegou_cedo, hora_chegada
                         FROM registros_presenca WHERE aluno_id=? AND classe_id=? AND data_aula=?', [$alunoId, $cid, $data]);

        if ($acao === 'desfazer') {
            if ($atual) {
                db_q('UPDATE registros_presenca SET presente=0, tem_biblia=0, tem_revista=0, tem_harpa=0, chegou_cedo=0, hora_chegada=NULL
                      WHERE aluno_id=? AND classe_id=? AND data_aula=?', [$alunoId, $cid, $data])->close();
                portaria_atualizar_resumo($cid, $data, $cong);
                portaria_log($cid, $data, $alunoId, 'portaria_desfazer');
            }
            p_out(true, 'Presença desfeita.', ['aluno' => ['id' => $alunoId, 'p' => 0, 'b' => 0, 'r' => 0, 'h' => 0, 'cedo' => 0, 'hc' => '']]);
        }

        $modo = p_post('modo', 'chegada') === 'extras' ? 'extras' : 'chegada';
        $b = (int)p_post('b', 0) ? 1 : 0; $h = (int)p_post('h', 0) ? 1 : 0; $rv = (int)p_post('r', 0) ? 1 : 0;
        $jaPresente = $atual && (int)$atual['presente'] === 1;

        // Hora de chegada: a primeira leitura vale. Sem internet, o celular manda a hora em que leu.
        $hora = $jaPresente && !empty($atual['hora_chegada']) ? (string)$atual['hora_chegada'] : null;
        if ($hora === null) {
            $cli = (string)p_post('hora', '');
            $agora = date('H:i:s');
            if (preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $cli)) {
                $cli = strlen($cli) === 5 ? $cli . ':00' : $cli;
                $hora = ($data === ebd_hoje() && $cli > $agora) ? $agora : $cli;   // nunca no futuro
            } else {
                $hora = $data === ebd_hoje() ? $agora : null;
            }
            // presença já marcada pelo professor, sem hora: a portaria não inventa "chegou cedo"
            if ($jaPresente && $modo === 'extras') $hora = null;
        }
        $cedo = $hora !== null ? portaria_cedo($hora, $regra['aula']['hora']) : (int)($atual['chegou_cedo'] ?? 0);

        if ($jaPresente && $modo === 'chegada') {
            // leitura repetida: não duplica nem apaga nada; só acrescenta o que veio marcado
            $b = $b || (int)$atual['tem_biblia'] ? 1 : 0; $h = $h || (int)$atual['tem_harpa'] ? 1 : 0; $rv = $rv || (int)$atual['tem_revista'] ? 1 : 0;
        }

        db_q('INSERT INTO registros_presenca (aluno_id,classe_id,congregacao_id,data_aula,presente,tem_biblia,tem_revista,tem_harpa,valor_oferta,chegou_cedo,hora_chegada,visitantes)
              VALUES (?,?,?,?,1,?,?,?,0,?,?,0)
              ON DUPLICATE KEY UPDATE presente=1, tem_biblia=VALUES(tem_biblia), tem_revista=VALUES(tem_revista), tem_harpa=VALUES(tem_harpa),
                                      chegou_cedo=VALUES(chegou_cedo), hora_chegada=VALUES(hora_chegada), congregacao_id=VALUES(congregacao_id)',
            [$alunoId, $cid, $cong, $data, $b, $rv, $h, $cedo, $hora])->close();
        $presentes = portaria_atualizar_resumo($cid, $data, $cong);
        portaria_log($cid, $data, $alunoId, $jaPresente ? 'portaria_extras' : 'portaria_chegada', json_encode(['hora' => $hora, 'b' => $b, 'h' => $h, 'r' => $rv], JSON_UNESCAPED_UNICODE));

        p_out(true, $jaPresente ? 'Atualizado.' : 'Presença registrada.', [
            'ja' => $jaPresente && $modo === 'chegada', 'presentes' => $presentes,
            'finalizada' => (bool)chamada_finalizada($cid, $data),
            'aluno' => ['id' => $alunoId, 'p' => 1, 'b' => $b, 'r' => $rv, 'h' => $h, 'cedo' => $cedo, 'hc' => $hora ? substr($hora, 0, 5) : ''],
        ]);
    }

    if ($acao === 'visitante') {
        $cid = (int)p_post('classe_id', 0);
        $classe = db_one('SELECT id, nome_classe, congregacao_id FROM classes WHERE id=?', [$cid]);
        if (!$classe) p_out(false, 'Escolha a classe do visitante.');
        $cong = (int)($classe['congregacao_id'] ?: 1);
        $hoje = ebd_hoje();
        if (!ebd_pode_congregacao($cong)) p_out(false, 'Classe de outra congregação.', ['bloqueado' => true]);
        if (!ebd_dia_de_aula($cong, $hoje)) p_out(false, 'Não há aula hoje para esta classe.', ['bloqueado' => true]);
        if (strtoupper(chamada_trava_status($cong, $hoje)) === 'FECHADA') p_out(false, 'A secretaria já encerrou os lançamentos desta aula.', ['bloqueado' => true]);
        $nome = mb_strtoupper(mb_substr(trim(preg_replace('/\s+/', ' ', (string)p_post('nome', ''))), 0, 100));
        if (mb_strlen($nome) < 2) p_out(false, 'Informe o nome do visitante.');
        $mb = portaria_membro_da_igreja((int)p_post('id_membro', 0), $nome);   // procura primeiro no cadastro da igreja
        if ($mb['erro'] !== '') p_out(false, $mb['erro']);
        $nome = $mb['nome']; $idMembro = $mb['id'] ?: null;
        if ($idMembro && db_val('SELECT id FROM ebd_visitantes WHERE data_aula=? AND id_membro=? LIMIT 1', [$hoje, $idMembro])) p_out(false, $nome . ' já foi registrado(a) hoje.');
        $tel = mb_substr(preg_replace('/[^0-9()+\- ]/', '', (string)p_post('telefone', '')), 0, 30);
        $conv = mb_substr(trim((string)p_post('convidado_por', '')), 0, 100);
        db_q('INSERT INTO ebd_visitantes (classe_id, congregacao_id, data_aula, nome, telefone, convidado_por, usuario_id, id_membro) VALUES (?,?,?,?,?,?,?,?)',
            [$cid, $cong, $hoje, $nome, $tel, $conv, eu()['id'], $idMembro])->close();
        $vid = (int)$conn->insert_id;
        // o total de visitantes nunca fica menor que a quantidade de visitantes com nome
        $nomeados = (int)db_val('SELECT COUNT(*) FROM ebd_visitantes WHERE classe_id=? AND data_aula=?', [$cid, $hoje], 0);
        portaria_atualizar_resumo($cid, $hoje, $cong);
        db_q('UPDATE resumo_classe SET visitantes=GREATEST(visitantes, ?) WHERE classe_id=? AND data_aula=?', [$nomeados, $cid, $hoje])->close();
        portaria_log($cid, $hoje, 0, 'portaria_visitante', $nome);
        p_out(true, ($idMembro ? 'Membro da igreja registrado em ' : 'Visitante registrado em ') . $classe['nome_classe'] . '.', ['nome' => $nome,
            'visitante' => ['id' => $vid, 'n' => $nome, 'c' => $cid, 'hc' => date('H:i'), 'm' => $idMembro ? 1 : 0]]);
    }

    p_out(false, 'Ação não reconhecida.');
} catch (Throwable $e) {
    error_log('api/portaria: ' . $e->getMessage());
    p_out(false, 'Erro no servidor ao salvar. Tente de novo em instantes.');
}
