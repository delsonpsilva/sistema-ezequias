<?php
/**
 * Liga e desliga o modulo Escola Dominical para esta igreja.
 *
 * Ligar cria as tabelas da Escola no mesmo banco do sistema, poe as classes e
 * as configuracoes iniciais, troca os marcadores pelo nome desta igreja e deixa
 * o atalho visivel. Desligar apenas esconde a Escola: nenhum dado e apagado,
 * para que a igreja possa voltar atras sem perder chamada, alunos nem ofertas.
 */
require_once __DIR__ . '/nucleo.php';
require_once __DIR__ . '/escola.php';
require_once __DIR__ . '/licenca.php';

if (!function_exists('ez_escola_sql')) {
    function ez_escola_sql(mysqli $c, $arquivo, &$conta, array $g = null) {
        if (!is_file($arquivo)) return 'arquivo nao encontrado: ' . basename($arquivo);
        $sql = file_get_contents($arquivo);
        // os dados que vao para dentro do banco tambem levam o nome desta igreja
        if ($g !== null) $sql = ez_aplicar($sql, $g);
        $sql = preg_replace('/^--.*$/m', '', $sql);
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $cmd) {
            if ($cmd === '' || $cmd === ';') continue;
            if (!$c->query($cmd)) return $c->error . ' | em: ' . mb_substr($cmd, 0, 90);
            $conta++;
        }
        return '';
    }
}

if (!function_exists('ez_escola_tabelas')) {
    /** Quantas tabelas da Escola ja existem neste banco. */
    function ez_escola_tabelas(mysqli $c) {
        $r = $c->query("SELECT COUNT(*) n FROM information_schema.tables
                         WHERE table_schema = DATABASE()
                           AND table_name IN ('alunos','classes','congregacoes','professores','usuarios',
                                              'registros_presenca','matriculas_trimestrais','resumo_classe')");
        $x = $r ? $r->fetch_assoc() : null;
        return $x ? (int)$x['n'] : 0;
    }
}

if (!function_exists('ez_escola_ligar')) {
    /**
     * @return array(bool $ok, array $relato)
     */
    function ez_escola_ligar(mysqli $c, array $g = null) {
        // sem licenca valendo, a Escola nao abre
        if (!ez_lic_liberada('escola')) {
            $e = ez_lic_estado('escola');
            return array(false, array($e['recado'], 'Digite o serial de liberação em Administração > Liberar a Escola Dominical.'));
        }
        $r = array();
        $raiz = EZ_RAIZ;
        if ($g === null) $g = ez_igreja();

        $n = 0;
        $erro = ez_escola_sql($c, $raiz . '/banco/estrutura-ebd.sql', $n);
        if ($erro !== '') return array(false, array('Nao consegui criar as tabelas da Escola: ' . $erro));
        $r[] = 'Tabelas da Escola prontas (' . $n . ' comandos).';

        /* dados iniciais, ja com o nome desta igreja */
        $arqPadrao = $raiz . '/banco/padrao-ebd.sql';
        if (is_file($arqPadrao)) {
            $n2 = 0;
            $erro2 = ez_escola_sql($c, $arqPadrao, $n2, $g);
            if ($erro2 !== '') return array(false, array('As tabelas foram criadas, mas os dados iniciais falharam: ' . $erro2));
            $r[] = 'Classes e configuracoes iniciais no lugar.';
        }

        /* identidade desta igreja nos arquivos da Escola */
        $trocas = ez_aplicar_na_pasta(EZ_ESCOLA_DIR, $g);
        $r[] = 'Nome da igreja aplicado nas telas da Escola (' . (int)$trocas . ' trocas).';

        /* o sinal que libera a pasta */
        $marca = "<?php\n// A Escola Dominical esta ativada para esta igreja.\n"
               . "// Ligada em " . date('d/m/Y H:i') . ". Apagar este arquivo desliga a Escola,\n"
               . "// sem apagar nenhum dado. Pela tela de Administracao e mais seguro.\nreturn true;\n";
        ez_esquecer_cache(EZ_ESCOLA_DIR . '/_ativo.php');
        if (@file_put_contents(EZ_ESCOLA_DIR . '/_ativo.php', $marca) === false) {
            return array(false, array('Nao consegui gravar ' . EZ_ESCOLA_DIR . '/_ativo.php. Confira a permissao da pasta escola/.'));
        }
        ez_esquecer_cache(EZ_ESCOLA_DIR . '/_ativo.php');
        $r[] = 'Escola Dominical liberada em /escola.';

        ez_escola_marcar($c, 1);
        return array(true, $r);
    }
}

if (!function_exists('ez_escola_desligar')) {
    function ez_escola_desligar(mysqli $c) {
        @unlink(EZ_ESCOLA_DIR . '/_ativo.php');
        ez_esquecer_cache(EZ_ESCOLA_DIR . '/_ativo.php');
        ez_escola_marcar($c, 0);
        return array(!is_file(EZ_ESCOLA_DIR . '/_ativo.php'),
                     array('Escola Dominical desligada. Os dados continuam guardados: ligando de novo, tudo volta como estava.'));
    }
}

if (!function_exists('ez_escola_marcar')) {
    function ez_escola_marcar(mysqli $c, $ativo) {
        @$c->query("CREATE TABLE IF NOT EXISTS tb_ez_modulo (
                      mod_chave VARCHAR(40) NOT NULL PRIMARY KEY,
                      mod_nome VARCHAR(80) NOT NULL,
                      mod_ativo TINYINT(1) NOT NULL DEFAULT 0,
                      mod_quando DATETIME NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $a = (int)$ativo ? 1 : 0;
        @$c->query("INSERT INTO tb_ez_modulo (mod_chave, mod_nome, mod_ativo, mod_quando)
                    VALUES ('ebd', 'Escola Dominical', $a, NOW())
                    ON DUPLICATE KEY UPDATE mod_ativo = $a, mod_quando = NOW()");
    }
}
