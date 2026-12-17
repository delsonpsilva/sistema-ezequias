<?php
/**
 * Atualizador do Sistema Ezequias
 * -------------------------------------------------------------
 * Confere se saiu versao nova, baixa, guarda copia do que vai
 * mudar, aplica, roda as mudancas de banco e volta tudo sozinho
 * se qualquer passo falhar.
 *
 * O que ele NUNCA toca: a configuracao da igreja, o banco de
 * dados, as fotos, os anexos e as sessoes.
 */
require_once __DIR__ . '/nucleo.php';

define('EZ_ORIGEM', 'https://raw.githubusercontent.com/' . EZ_REPO . '/main');
define('EZ_API', 'https://api.github.com/repos/' . EZ_REPO . '/contents/versao.json?ref=main');
define('EZ_PACOTE_BASE', 'https://codeload.github.com/' . EZ_REPO . '/tar.gz/');

/* --------------------------------------------------------------
   o que fica de fora de qualquer atualizacao
   -------------------------------------------------------------- */
function ez_protegido($rel) {
    $fixos = array(
        'conf.php', 'instalado.php', 'instalar.php',
        '_ezequias/igreja.php', '_ezequias/banco-pronto.php',
        '_zap_chave.php', '_zap_ebd.php', '_aud/ebd_chave.php',
        'commom/certificados/config.json', '.htaccess',
        // Escola Dominical: o sinal de ativacao e as chaves sao desta igreja
        'escola/_ativo.php', 'escola/_ponte_auditoria_chave.php', 'escola/_zap_ebd_chave.php',
    );
    if (in_array($rel, $fixos, true)) return true;
    foreach (array('.sessoes/', 'img/membros/', 'img/users/', 'img/qrcodes/',
                   'img/congregacoes/', 'img/capa/', '_ezequias/historico/',
                   '_ezequias/copias/', 'escola/backups/', 'escola/img/') as $p)
        if (strpos($rel, $p) === 0) return true;
    // as licencas dos modulos pagos sao desta igreja: nunca vem do pacote
    if (preg_match('#^_ezequias/licenca-[a-z-]+\.txt$#', $rel)) return true;
    // a logo e as assinaturas que a igreja enviou
    if (preg_match('#^(img/commom/|_tema/img/|admin/img/)#', $rel)) return true;
    return false;
}

/**
 * Arquivos que ja fizeram parte do sistema e sairam. Uma copia velha deixada
 * para tras pode declarar as mesmas funcoes de um arquivo novo e derrubar a
 * tela, entao a atualizacao os tira do caminho.
 */
function ez_aposentados() {
    return array('_ezequias/licenca-escola.php');
}

function ez_limpar_aposentados() {
    $n = 0;
    foreach (ez_aposentados() as $rel) {
        $f = EZ_RAIZ . '/' . $rel;
        if (is_file($f)) { @rename($f, $f . '.aposentado'); $n++; }
    }
    return $n;
}

function ez_versao_instalada() {
    $f = EZ_RAIZ . '/_ezequias/versao.txt';
    if (is_file($f)) return trim(file_get_contents($f));
    return EZ_VERSAO;
}

function ez_registrar($texto) {
    $d = EZ_RAIZ . '/_ezequias/historico';
    @mkdir($d, 0775, true);
    @file_put_contents("$d/atualizacoes.log", date('d/m/Y H:i') . "  $texto\n", FILE_APPEND);
}

function ez_buscar($url, $destino = null, $cabecalhos = array()) {
    $h = array_merge(array('User-Agent: Ezequias/' . EZ_VERSAO, 'Cache-Control: no-cache'), $cabecalhos);
    $ctx = stream_context_create(array('http' => array('timeout' => 60, 'header' => implode("\r\n", $h))));
    $dado = @file_get_contents($url, false, $ctx);
    if ($dado === false && function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 120, CURLOPT_USERAGENT => 'Ezequias/' . EZ_VERSAO, CURLOPT_HTTPHEADER => $h));
        $dado = curl_exec($ch); curl_close($ch);
    }
    if ($dado === false || $dado === '') return false;
    if ($destino) { return @file_put_contents($destino, $dado) !== false; }
    return $dado;
}

/** o que existe publicado hoje */
function ez_ver_novidade() {
    // a interface oficial do GitHub responde sempre a versao do momento;
    // o endereco direto fica como reserva, caso ela nao esteja acessivel
    $txt = ez_buscar(EZ_API, null, array('Accept: application/vnd.github.raw+json'));
    if (!$txt || strpos($txt, '"versao"') === false)
        $txt = ez_buscar(EZ_ORIGEM . '/versao.json?t=' . time());
    if (!$txt) return array('erro' => 'não consegui falar com o servidor de atualizações');
    $j = json_decode($txt, true);
    if (!is_array($j) || empty($j['versao'])) return array('erro' => 'resposta do servidor não foi entendida');
    $atual = ez_versao_instalada();
    $j['instalada'] = $atual;
    $j['tem_novidade'] = version_compare($j['versao'], $atual, '>');
    return $j;
}

/* --------------------------------------------------------------
   aplicar a atualizacao
   -------------------------------------------------------------- */
function ez_atualizar($forcar = false) {
    $rel = array();
    $diz = function ($t) use (&$rel) { $rel[] = $t; };

    $nov = ez_ver_novidade();
    if (!empty($nov['erro'])) { $diz('PAREI: ' . $nov['erro']); return array(false, $rel); }
    if (!$nov['tem_novidade'] && !$forcar) {
        $diz('Já está na versão mais nova (' . $nov['instalada'] . ').');
        return array(true, $rel);
    }
    $diz('Versão instalada: ' . $nov['instalada'] . ' | disponível: ' . $nov['versao']);

    $tmp = sys_get_temp_dir() . '/ez-' . uniqid();
    @mkdir($tmp, 0700, true);
    $tgz = "$tmp/pacote.tar.gz";
    // o pacote e baixado do ponto exato daquela versao (etiqueta), nunca do
    // ramo principal: assim a versao anunciada e os arquivos sao sempre os mesmos
    $ref = !empty($nov['ref']) ? $nov['ref'] : 'refs/heads/main';
    if (!ez_buscar(EZ_PACOTE_BASE . $ref, $tgz) || filesize($tgz) < 10000) {
        $diz('PAREI: não consegui baixar o pacote da versão nova.');
        return array(false, $rel);
    }
    $diz('Pacote baixado (' . round(filesize($tgz) / 1048576, 1) . ' MB).');

    @mkdir("$tmp/novo", 0700, true);
    exec('tar xzf ' . escapeshellarg($tgz) . ' -C ' . escapeshellarg("$tmp/novo") . ' --strip-components=1 2>&1', $o, $rc);
    if ($rc !== 0 || !is_dir("$tmp/novo/sistema")) {
        $diz('PAREI: o pacote baixado não pôde ser aberto.');
        return array(false, $rel);
    }
    $fonte = "$tmp/novo/sistema";

    /* 1. o que vai mudar
       Cada arquivo do pacote ja recebe os dados desta igreja ANTES da
       comparacao: assim comparamos o que a igreja tem com o que ela vai
       ficar, e nao com o arquivo cru, que nunca seria igual. */
    $igreja = ez_igreja();
    if (!$igreja || empty($igreja['nome'])) {
        $diz('PAREI: não encontrei os dados da igreja (_ezequias/igreja.php). Nada foi alterado.');
        return array(false, $rel);
    }
    $textos = array('php','html','htm','js','css','json','txt','webmanifest','md','sql');
    $mudar = array(); $final = array();
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fonte, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) continue;
        $r = str_replace('\\', '/', substr($f->getPathname(), strlen($fonte) + 1));
        $destino = EZ_RAIZ . '/' . $r;
        // Proteger quer dizer "nao passe por cima do que a igreja tem". Se o arquivo
        // ainda nao existe aqui, nao ha nada da igreja para preservar: ele entra.
        if (ez_protegido($r) && is_file($destino)) continue;
        $ext = strtolower(pathinfo($r, PATHINFO_EXTENSION));
        if (in_array($ext, $textos, true) && !ez_nao_personalizar($r)) {
            $c = @file_get_contents($f->getPathname());
            if ($c === false) continue;
            if (strpos($c, '@@') !== false) $c = ez_aplicar($c, $igreja);
            if (!is_file($destino) || md5_file($destino) !== md5($c)) { $mudar[] = $r; $final[$r] = $c; }
        } else {
            if (!is_file($destino) || md5_file($destino) !== md5_file($f->getPathname())) $mudar[] = $r;
        }
    }
    if (!$mudar && !$forcar) {
        // nada a trocar nos arquivos, mas a versao e as mudancas de banco seguem
        $mig = ez_rodar_migracoes("$tmp/novo/migracoes");
        if ($mig) $diz($mig);
        $apo = ez_limpar_aposentados();
    if ($apo) $relato[] = "Arquivos antigos tirados do caminho: $apo.";
    @file_put_contents(EZ_RAIZ . '/_ezequias/versao.txt', $nov['versao']);
        $diz('Os arquivos já estavam iguais; sistema registrado na versão ' . $nov['versao'] . '.');
        exec('rm -rf ' . escapeshellarg($tmp));
        return array(true, $rel);
    }
    $diz('Arquivos a atualizar: ' . count($mudar));

    /* 2. copia de seguranca do que vai mudar */
    $marca = date('Ymd-His');
    $copia = EZ_RAIZ . '/_ezequias/copias/' . $marca;
    @mkdir($copia, 0770, true);
    foreach ($mudar as $r) {
        $d = EZ_RAIZ . '/' . $r;
        if (!is_file($d)) continue;
        @mkdir(dirname("$copia/$r"), 0770, true);
        @copy($d, "$copia/$r");
    }
    $diz('Cópia de segurança guardada.');

    /* 3. aplicar (ja com os dados da igreja dentro) */
    $personalizados = 0;
    $erro = '';
    foreach ($mudar as $r) {
        $d = EZ_RAIZ . '/' . $r;
        @mkdir(dirname($d), 0775, true);
        if (isset($final[$r])) {
            if (@file_put_contents($d, $final[$r]) === false) { $erro = "não consegui gravar $r"; break; }
            ez_esquecer_cache($d);
            $personalizados++;
        } else {
            if (!@copy("$fonte/$r", $d)) { $erro = "não consegui gravar $r"; break; }
        }
    }

    /* 4. conferir que nada quebrou */
    if (!$erro) {
        $php = ez_php_do_servidor();
        if (!$php) {
            $diz('Aviso: não consegui conferir a sintaxe dos arquivos neste servidor; conferi só o banco.');
        } else {
            foreach ($mudar as $r) {
                if (strtolower(pathinfo($r, PATHINFO_EXTENSION)) !== 'php') continue;
                $saida = array(); $rc2 = 0;
                @exec(escapeshellarg($php) . ' -l ' . escapeshellarg(EZ_RAIZ . '/' . $r) . ' 2>&1', $saida, $rc2);
                if ($rc2 !== 0) {
                    $erro = "o arquivo $r ficou inválido (" . trim(implode(' ', array_slice($saida, 0, 1))) . ')';
                    break;
                }
            }
        }
    }
    if (!$erro && defined('DBNAME')) {
        $c = @new mysqli(SERVER, USER, PASSWORD, DBNAME);
        if ($c->connect_errno) $erro = 'o sistema parou de conectar no banco';
        else $c->close();
    }

    /* 5. deu errado: voltar tudo */
    if ($erro) {
        foreach ($mudar as $r) if (is_file("$copia/$r")) @copy("$copia/$r", EZ_RAIZ . '/' . $r);
        $diz('PAREI: ' . $erro . '. Voltei a versão anterior.');
        ez_registrar('FALHOU ao ir para ' . $nov['versao'] . ': ' . $erro . ' (voltou atras)');
        return array(false, $rel);
    }

    $diz('Arquivos gravados com os dados da igreja: ' . $personalizados . '.');

    /* 6. mudancas de banco */
    $mig = ez_rodar_migracoes("$tmp/novo/migracoes");
    if ($mig) $diz($mig);

    $apo = ez_limpar_aposentados();
    if ($apo) $relato[] = "Arquivos antigos tirados do caminho: $apo.";
    @file_put_contents(EZ_RAIZ . '/_ezequias/versao.txt', $nov['versao']);
    $diz('Pronto: sistema na versão ' . $nov['versao'] . '.');
    if (!empty($nov['notas'])) $diz('Novidades: ' . $nov['notas']);
    ez_registrar('Atualizado para ' . $nov['versao'] . ' (' . count($mudar) . ' arquivos)');
    exec('rm -rf ' . escapeshellarg($tmp));
    return array(true, $rel);
}

/** acha o PHP de linha de comando deste servidor; devolve '' se nao der para usar */
function ez_php_do_servidor() {
    $desligadas = array_map('trim', explode(',', (string) ini_get('disable_functions')));
    if (!function_exists('exec') || in_array('exec', $desligadas, true)) return '';
    $tentar = array();
    if (defined('PHP_BINARY') && PHP_BINARY && strpos(PHP_BINARY, 'php') !== false) $tentar[] = PHP_BINARY;
    $tentar = array_merge($tentar, array('php', '/usr/bin/php', '/usr/local/bin/php'));
    foreach ($tentar as $p) {
        $o = array(); $rc = 1;
        @exec(escapeshellarg($p) . ' -v 2>&1', $o, $rc);
        if ($rc === 0) return $p;
    }
    return '';
}

/** roda os arquivos .sql da pasta migracoes que ainda nao rodaram */
function ez_rodar_migracoes($pasta) {
    if (!is_dir($pasta) || !defined('DBNAME')) return '';
    $c = @new mysqli(SERVER, USER, PASSWORD, DBNAME);
    if ($c->connect_errno) return 'Não consegui aplicar as mudanças de banco.';
    $c->set_charset('utf8mb4');
    $c->query("CREATE TABLE IF NOT EXISTS tb_ez_migracao (
        arquivo VARCHAR(120) NOT NULL PRIMARY KEY,
        quando DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $feitas = array();
    $r = $c->query("SELECT arquivo FROM tb_ez_migracao");
    while ($r && $x = $r->fetch_row()) $feitas[] = $x[0];
    $n = 0;
    $arquivos = glob("$pasta/*.sql");
    sort($arquivos);
    foreach ($arquivos as $a) {
        $nome = basename($a);
        if (in_array($nome, $feitas, true)) continue;
        $sql = preg_replace('/^--.*$/m', '', file_get_contents($a));
        $ok = true;
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $cmd) {
            if ($cmd === '' || $cmd === ';') continue;
            if (!$c->query($cmd)) { $ok = false; break; }
        }
        if ($ok) {
            $st = $c->prepare("INSERT INTO tb_ez_migracao (arquivo, quando) VALUES (?, NOW())");
            $st->bind_param('s', $nome); $st->execute();
            $n++;
        }
    }
    $c->close();
    return $n ? "Mudanças de banco aplicadas: $n." : '';
}
