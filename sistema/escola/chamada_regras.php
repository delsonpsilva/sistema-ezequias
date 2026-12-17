<?php
/**
 * REGRAS DA CHAMADA - usadas pela tela (chamada.php) E pelo salvamento
 * (api/chamada_autosave.php). Assim as duas nunca discordam.
 *
 * PROFESSOR : só a própria classe, só aos domingos, só o domingo atual
 *             (aceita sincronizar até 2 dias depois, para quem ficou sem
 *             internet), e nunca se a chamada estiver travada/finalizada.
 * EQUIPE    : (ADMIN, SEDE, SECRETARIO, COORDENADOR) qualquer data até hoje
 *             — é o lançamento retroativo — dentro das congregações que pode ver.
 *             Chamada finalizada abre só para leitura, a não ser em modo correção.
 */
require_once __DIR__ . '/nucleo.php';

function chamada_trava_status(int $congId, string $data): string {
    return (string)db_val('SELECT status FROM ebd_travas_congregacao WHERE congregacao_id=? AND data_aula=? ORDER BY id DESC LIMIT 1',
        [$congId, $data], 'ABERTA');
}

function chamada_chave_geral_aberta(): bool {
    $v = db_val("SELECT valor FROM sistema_config WHERE parametro='chamada_aberta' LIMIT 1", [], 'SIM');
    return strtoupper((string)$v) === 'SIM';
}

function chamada_finalizada(int $classeId, string $data): ?array {
    return db_one('SELECT f.*, u.nome AS usuario_nome FROM ebd_chamada_finalizadas f
                   LEFT JOIN usuarios u ON u.id = f.usuario_id
                   WHERE f.classe_id=? AND f.data_aula=? LIMIT 1', [$classeId, $data]);
}

/**
 * @return array{ok:bool, titulo:string, erro:string, classe:?array, finalizada:?array, editavel:bool}
 */
function chamada_regras(int $classeId, string $data, bool $correcao = false): array {
    $r = ['ok' => false, 'titulo' => 'Chamada indisponível', 'erro' => '', 'classe' => null, 'finalizada' => null, 'editavel' => false];
    $u = eu();

    if (!ebd_data_valida($data)) { $r['erro'] = 'Data inválida.'; return $r; }
    $classe = db_one('SELECT c.id, c.nome_classe, c.congregacao_id, g.nome_congregacao
                      FROM classes c LEFT JOIN congregacoes g ON g.id=c.congregacao_id WHERE c.id=?', [$classeId]);
    if (!$classe) { $r['erro'] = 'Classe não encontrada.'; return $r; }
    $classe['congregacao_id'] = (int)($classe['congregacao_id'] ?: 1);
    $r['classe'] = $classe;
    $r['finalizada'] = chamada_finalizada($classeId, $data);

    if ($u['nivel'] === 'PROFESSOR') {
        if ($u['classe_id'] > 0 && $u['classe_id'] !== $classeId) {
            $r['titulo'] = 'Classe não autorizada'; $r['erro'] = 'Você só pode fazer a chamada da sua classe.'; return $r;
        }
        if ($u['classe_id'] === 0 && (($u['nivel'] ?? '') === 'PROFESSOR' || $classe['congregacao_id'] !== $u['congregacao_id'])) {
            $r['titulo'] = 'Classe não autorizada'; $r['erro'] = 'Esta classe é de outra congregação.'; return $r;
        }
        $dias = (strtotime(ebd_hoje()) - strtotime($data)) / 86400;
        if ((int)date('w', strtotime($data)) !== 0) {
            $r['titulo'] = 'Chamada fechada'; $r['erro'] = 'A chamada da Escola Bíblica Dominical é feita aos domingos.'; return $r;
        }
        if ($dias < 0 || $dias > 2) {
            $r['titulo'] = 'Chamada fechada'; $r['erro'] = 'O professor lança apenas a chamada do domingo atual. Para datas anteriores, fale com a secretaria.'; return $r;
        }
        if (!chamada_chave_geral_aberta() || strtoupper(chamada_trava_status($classe['congregacao_id'], $data)) === 'FECHADA') {
            $r['titulo'] = 'Chamada encerrada'; $r['erro'] = 'A secretaria já encerrou os lançamentos deste domingo.'; return $r;
        }
        if ($r['finalizada']) {
            $r['titulo'] = 'Chamada já realizada'; $r['erro'] = 'A chamada desta classe já foi finalizada. Até o próximo domingo!'; return $r;
        }
        $r['ok'] = true; $r['editavel'] = true; return $r;
    }

    if (in_array($u['nivel'], EBD_NIVEIS_EQUIPE, true)) {
        if (!ebd_pode_congregacao($classe['congregacao_id'])) {
            $r['titulo'] = 'Acesso negado'; $r['erro'] = 'Esta classe é de outra congregação.'; return $r;
        }
        if ($data > ebd_hoje()) {
            $r['titulo'] = 'Data futura'; $r['erro'] = 'Não é possível lançar chamada de uma data que ainda não chegou.'; return $r;
        }
        $r['ok'] = true;
        $r['editavel'] = !$r['finalizada'] || $correcao;
        return $r;
    }

    $r['titulo'] = 'Acesso negado'; $r['erro'] = 'Seu perfil não tem acesso à chamada.';
    return $r;
}
