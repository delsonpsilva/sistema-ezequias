<?php
/**
 * Leitura do banco de origem para o pacote do Ezequias.
 * Acha a conexao por analise de texto, sem executar o sistema.
 */

function ez_conectar($root) {
    $files = array();
    foreach (glob("$root/*.php") as $f) $files[] = $f;
    foreach (array('bd','_lc','commom','_tema','_fundos','_auditoria','admin') as $d)
        foreach (glob("$root/$d/*.php") as $f) $files[] = $f;
    $vals = array();
    foreach ($files as $f) {
        $s = @file_get_contents($f); if (!$s) continue;
        if (preg_match_all('/define\s*\(\s*[\'"]([A-Za-z0-9_]+)[\'"]\s*,\s*[\'"]([^\'"]*)[\'"]/', $s, $m, PREG_SET_ORDER))
            foreach ($m as $x) $vals[$x[1]][] = $x[2];
        if (preg_match_all('/\$([A-Za-z0-9_]+)\s*=\s*[\'"]([^\'"]*)[\'"]\s*;/', $s, $m, PREG_SET_ORDER))
            foreach ($m as $x) $vals[$x[1]][] = $x[2];
        if (preg_match_all('/(?:mysqli_connect|mysql_connect|new\s+mysqli)\s*\(\s*[\'"]([^\'"]*)[\'"]\s*,\s*[\'"]([^\'"]*)[\'"]\s*,\s*[\'"]([^\'"]*)[\'"]\s*(?:,\s*[\'"]([^\'"]*)[\'"])?/', $s, $m, PREG_SET_ORDER))
            foreach ($m as $x) { $vals['__h'][] = $x[1]; $vals['__u'][] = $x[2]; $vals['__p'][] = $x[3]; if (isset($x[4])) $vals['__d'][] = $x[4]; }
    }
    $pega = function($re) use ($vals) {
        $o = array();
        foreach ($vals as $k => $v) if (preg_match($re, $k)) foreach ($v as $z) $o[] = $z;
        return array_values(array_unique($o));
    };
    $hosts = array_merge($pega('/^__h$|host|serv/i'), array('localhost','127.0.0.1','mysql','db'));
    $users = $pega('/^__u$|user|usu|login/i');
    $pass  = array_merge($pega('/^__p$|pass|senha|pwd/i'), array(''));
    $dbs   = $pega('/^__d$|(^|_)(db|banco|base|data|name|dba)/i');
    $n = 0;
    foreach (array_slice($hosts,0,8) as $h) foreach (array_slice($users,0,14) as $u)
    foreach (array_slice($pass,0,14) as $p) foreach (array_slice($dbs,0,14) as $d) {
        if ($n++ > 600) return null;
        try { $m = @new mysqli($h, $u, $p, $d); } catch (Throwable $e) { continue; }
        if ($m && !$m->connect_errno) { $m->set_charset('utf8mb4'); return $m; }
    }
    return null;
}

/** tabelas que nao fazem parte do produto (backups de manutencao) */
function ez_tabela_fora($t) {
    return (strpos($t, 'bk_') === 0) || $t === 'tb_unificacao_backup';
}

/** tabelas de estrutura: nascem com o conteudo padrao, igual em qualquer igreja */
function ez_tabela_padrao($t) {
    return in_array($t, array(
        'tb_nivel', 'tb_status', 'tb_tipo_caixa', 'tb_categoria_codigo',
        'tb_codigo_entrada', 'tb_codigo_saida', 'tb_tema_config',
        'tb_demonstrativo_mapa', 'tb_codigo_caixa', 'tb_af_config',
    ), true);
}

/** gera estrutura.sql (todas as tabelas, vazias) e padrao.sql (conteudo das de estrutura) */
function ez_gerar_sql($link, $destino) {
    $tabelas = array();
    $r = $link->query('SHOW TABLES');
    while ($r && $x = $r->fetch_row()) $tabelas[] = $x[0];

    $estrutura = "-- Sistema Ezequias - estrutura do banco\n-- gerado em " . date('d/m/Y H:i') . "\n\n";
    $padrao    = "-- Sistema Ezequias - conteudo padrao (igual em qualquer igreja)\n\n";
    $resumo = array('estrutura' => 0, 'padrao' => 0, 'fora' => 0, 'linhas_padrao' => 0);

    foreach ($tabelas as $t) {
        if (ez_tabela_fora($t)) { $resumo['fora']++; continue; }
        $c = $link->query("SHOW CREATE TABLE `$t`");
        if (!$c) continue;
        $sql = $c->fetch_row()[1];
        $sql = preg_replace('/AUTO_INCREMENT=\d+\s*/i', '', $sql);
        $sql = str_replace('CREATE TABLE', 'CREATE TABLE IF NOT EXISTS', $sql);
        $estrutura .= $sql . ";\n\n";
        $resumo['estrutura']++;

        if (!ez_tabela_padrao($t)) continue;
        $d = $link->query("SELECT * FROM `$t`");
        $linhas = array();
        while ($d && $row = $d->fetch_assoc()) {
            $vals = array();
            foreach ($row as $v) $vals[] = ($v === null) ? 'NULL' : "'" . $link->real_escape_string($v) . "'";
            $linhas[] = '(' . implode(',', $vals) . ')';
        }
        if ($linhas) {
            $cols = array();
            $ci = $link->query("SHOW COLUMNS FROM `$t`");
            while ($ci && $cc = $ci->fetch_row()) $cols[] = '`' . $cc[0] . '`';
            $padrao .= "INSERT INTO `$t` (" . implode(',', $cols) . ") VALUES\n"
                     . implode(",\n", $linhas) . ";\n\n";
            $resumo['padrao']++;
            $resumo['linhas_padrao'] += count($linhas);
        }
    }
    @mkdir($destino, 0755, true);
    file_put_contents("$destino/estrutura.sql", $estrutura);
    file_put_contents("$destino/padrao.sql", $padrao);
    return $resumo;
}
