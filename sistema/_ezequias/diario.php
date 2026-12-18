<?php
/** Diário de falhas do banco.
 *  Quando um comando SQL falha, o sistema morre com "Erro ao processar".
 *  Aqui fica o registro do que aconteceu, para o pastor ver e para quem der
 *  suporte saber onde olhar — sem guardar os dados que iam no comando.
 */
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (function_exists('ez_anotar_falha')) return;

function ez_diario_arquivo() {
    $raiz = defined('EZ_RAIZ') ? EZ_RAIZ : dirname(__DIR__);
    $pasta = $raiz . '/_ezequias/historico';
    if (!is_dir($pasta)) @mkdir($pasta, 0755, true);
    // se a pasta não pôde ser criada, o diário não some: fica ao lado,
    // em _ezequias, que o sistema já grava nas atualizações
    if (!is_dir($pasta) || !is_writable($pasta)) $pasta = $raiz . '/_ezequias';
    return $pasta . '/falhas.log';
}

/** diz se o diário consegue mesmo gravar, para a tela avisar quando não consegue */
function ez_diario_grava() {
    $f = ez_diario_arquivo();
    if (is_file($f)) return is_writable($f);
    return is_writable(dirname($f));
}

/** guarda o essencial e nada do que o usuário digitou */
function ez_anotar_falha($sql, $erro) {
    try {
        $sql = (string)$sql;
        // só o verbo e a tabela: VALUES e SET ficam de fora de propósito
        $comando = '?'; $tabela = '?';
        if (preg_match('/^\s*(INSERT INTO|UPDATE|DELETE FROM|SELECT)\s+`?([a-zA-Z0-9_]+)`?/i', $sql, $m)) {
            $comando = mb_strtoupper(trim($m[1]), 'UTF-8');
            $tabela  = $m[2];
        }
        $tela = basename($_SERVER['SCRIPT_NAME'] ?? 'cli');
        $pasta = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $quem = isset($_SESSION['idUsuario']) ? ('usuário ' . (int)$_SESSION['idUsuario']) : 'sem sessão';
        // a mensagem do MySQL pode citar valor: corta no limite e tira aspas de conteúdo
        $erro = preg_replace("/'[^']{0,200}'/", "'...'", (string)$erro);
        $linha = sprintf("%s\t%s\t%s %s\t%s\t%s\t%s\n",
            date('Y-m-d H:i:s'), $pasta . '/' . $tela, $comando, $tabela, $quem,
            mb_substr(trim($erro), 0, 300), 'v' . (defined('EZ_VERSAO') ? EZ_VERSAO : '?'));
        $f = ez_diario_arquivo();
        @file_put_contents($f, $linha, FILE_APPEND | LOCK_EX);
        // não deixa crescer sem fim: guarda as últimas 500 linhas
        if (@filesize($f) > 200000) {
            $l = @file($f, FILE_IGNORE_NEW_LINES);
            if ($l) @file_put_contents($f, implode("\n", array_slice($l, -500)) . "\n", LOCK_EX);
        }
    } catch (Throwable $e) { /* o diário nunca pode atrapalhar o sistema */ }
}

/** as últimas falhas, da mais nova para a mais velha */
function ez_falhas($quantas = 60) {
    $f = ez_diario_arquivo();
    if (!is_file($f)) return array();
    $l = @file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$l) return array();
    $l = array_slice($l, -$quantas);
    $r = array();
    foreach (array_reverse($l) as $linha) {
        $p = explode("\t", $linha);
        if (count($p) < 6) continue;
        $r[] = array('quando' => $p[0], 'tela' => $p[1], 'comando' => $p[2],
                     'quem' => $p[3], 'erro' => $p[4], 'versao' => $p[5] ?? '');
    }
    return $r;
}

/** quantas falhas desde uma data (para o aviso no painel) */
function ez_falhas_recentes($horas = 48) {
    $limite = date('Y-m-d H:i:s', time() - $horas * 3600);
    $n = 0;
    foreach (ez_falhas(200) as $f) if ($f['quando'] >= $limite) $n++;
    return $n;
}

function ez_falhas_limpar() {
    $f = ez_diario_arquivo();
    return is_file($f) ? @unlink($f) : true;
}
