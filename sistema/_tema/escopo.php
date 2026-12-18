<?php
/** Escopo por congregação.
 *  A secretaria de missões da sede enxerga o caixa de Missões inteiro;
 *  a de uma congregação enxerga só o movimento dela.
 *  Devolve um pedaço de WHERE pronto para somar à consulta — ou vazio,
 *  quando quem está logado é da sede ou é o pastor.
 */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (function_exists('ez_escopo_cong')) return;

/** a congregação que representa a sede: a primeira cadastrada */
function ez_escopo_sede() {
    static $id = null;
    if ($id !== null) return $id;
    $id = 0;
    try {
        if (function_exists('tema_valor')) $id = (int)tema_valor("SELECT MIN(idCongregacao) FROM tb_congregacao");
        if (!$id && defined('DBNAME')) {
            $c = @new mysqli(SERVER, USER, PASSWORD, DBNAME);
            if (!$c->connect_errno) {
                $r = $c->query("SELECT MIN(idCongregacao) FROM tb_congregacao");
                if ($r) { $x = $r->fetch_row(); $id = (int)($x[0] ?? 0); }
                $c->close();
            }
        }
    } catch (Throwable $e) {}
    return $id;
}

/** 0 quando quem está logado não deve ser limitado */
function ez_escopo_id() {
    if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
    $nivel = (int)($_SESSION['nivelUsuario'] ?? 0);
    $cong  = (int)($_SESSION['congregacao'] ?? 0);
    // 1 pastor, 2 tesouraria geral, 3 secretaria geral: são da sede e veem tudo,
    // seja qual for a congregação que o cadastro deles aponte
    if (in_array($nivel, array(1, 2, 3), true)) return 0;
    if (!$cong) return 0;                        // sem congregação no cadastro: não limita
    $sede = ez_escopo_sede();
    if ($sede && $cong === $sede) return 0;      // quem é da sede vê tudo
    return $cong;
}

/** " AND ent_idCongregacao = 3", ou '' quando não há limite */
function ez_escopo_cong($prefixo) {
    $c = ez_escopo_id();
    if (!$c) return '';
    $p = preg_replace('/[^a-z_]/', '', (string)$prefixo);
    return " AND {$p}_idCongregacao = " . (int)$c;
}
