<?php
/**
 * Sistema Ezequias dentro do painel Vox.
 *
 * Uma tela só para entregar o sistema: ver a versão publicada, baixar o pacote,
 * instalar num dos sites do servidor e emitir os seriais da Escola Dominical e
 * dos Avisos pelo WhatsApp.
 *
 * O painel roda isolado num container e não alcança a pasta dos sites, então a
 * instalação é pedida pela mesma fila que já gera os APKs: aqui só se deixa o
 * pedido, e quem instala é o programa do host (ezequias-worker.sh).
 */

/* esta tela é só para quem já entrou no painel */
if (function_exists('exigirLogin')) { exigirLogin(); }
elseif (empty($_SESSION['usuario']) && empty($_SESSION['user']) && empty($_SESSION['logado'])
        && empty($_SESSION['conta_id']) && empty($_SESSION['admin'])) {
    header('Location: /login'); exit;
}

if (!defined('EZP_DADOS')) define('EZP_DADOS', '/data/ezequias');
if (!defined('EZP_FILA'))  define('EZP_FILA', '/fila');
if (!defined('EZP_REPO'))  define('EZP_REPO', 'delsonpsilva/sistema-ezequias');

@mkdir(EZP_DADOS, 0775, true);

/* ------------------------------------------------------------------ */
/* Pecinhas                                                            */
/* ------------------------------------------------------------------ */

function ezp_json_ler($arq, $padrao = array()) {
    if (!is_file($arq)) return $padrao;
    $d = json_decode((string)@file_get_contents($arq), true);
    return is_array($d) ? $d : $padrao;
}

function ezp_json_gravar($arq, array $d) {
    $tmp = $arq . '.tmp';
    @file_put_contents($tmp, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    @rename($tmp, $arq);
    @chmod($arq, 0664);
}

function ezp_central() { return ezp_json_ler(EZP_DADOS . '/central.json'); }

/** Fala com a central de licenças. */
function ezp_central_chamar($acao, array $dados = array()) {
    $c = ezp_central();
    $url = rtrim((string)($c['url'] ?? ''), '/');
    $chave = (string)($c['chave'] ?? '');
    if ($url === '' || $chave === '') return array(false, 'A central de licenças ainda não foi ligada nesta tela.');

    $corpo = json_encode(array('acao' => $acao) + $dados);
    $alvo = $url . '/admin-api.php';
    $resposta = false; $falha = '';

    if (function_exists('curl_init')) {
        $ch = curl_init($alvo);
        curl_setopt_array($ch, array(
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $corpo, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'X-Chave: ' . $chave),
            CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FOLLOWLOCATION => true,
        ));
        $resposta = curl_exec($ch);
        if ($resposta === false) $falha = curl_error($ch);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(array('http' => array(
            'method' => 'POST', 'header' => "Content-Type: application/json\r\nX-Chave: $chave\r\n",
            'content' => $corpo, 'timeout' => 25, 'ignore_errors' => true)));
        $resposta = @file_get_contents($alvo, false, $ctx);
        if ($resposta === false) $falha = 'sem resposta';
    }

    $d = $resposta ? json_decode($resposta, true) : null;
    if (!is_array($d)) return array(false, 'Não consegui falar com a central' . ($falha ? " ($falha)" : '') . '.');
    if (empty($d['ok'])) return array(false, (string)($d['erro'] ?? 'A central recusou o pedido.'));
    return array(true, $d);
}

/** O que está publicado no GitHub agora. */
function ezp_versao_publicada($forcar = false) {
    $cache = EZP_DADOS . '/versao-cache.json';
    $c = ezp_json_ler($cache);
    if (!$forcar && !empty($c['quando']) && (time() - (int)$c['quando']) < 900) return $c;

    $url = 'https://raw.githubusercontent.com/' . EZP_REPO . '/main/versao.json';
    $txt = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
                                     CURLOPT_HTTPHEADER => array('User-Agent: painel-vox')));
        $txt = curl_exec($ch); curl_close($ch);
    }
    if ($txt === false) $txt = @file_get_contents($url);
    $d = $txt ? json_decode($txt, true) : null;
    if (!is_array($d)) return $c;
    $d['quando'] = time();
    ezp_json_gravar($cache, $d);
    return $d;
}

function ezp_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* ------------------------------------------------------------------ */
/* Rotas                                                               */
/* ------------------------------------------------------------------ */

$ezpRota = isset($rota) ? (string)$rota : '/ezequias';
$ezpAviso = ''; $ezpTipo = 'bom';

/* andamento de uma instalação, para a tela se atualizar sozinha */
if ($ezpRota === '/ezequias/estado') {
    header('Content-Type: application/json; charset=utf-8');
    $id = preg_replace('/[^a-zA-Z0-9]/', '', (string)($_GET['id'] ?? ''));
    echo json_encode(ezp_json_ler(EZP_DADOS . "/$id.json", array('estado' => 'esperando', 'passos' => array())),
                     JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $acao = (string)($_POST['acao'] ?? '');

    if ($acao === 'central') {
        $url = trim((string)($_POST['central_url'] ?? ''));
        $chave = trim((string)($_POST['central_chave'] ?? ''));
        $atual = ezp_central();
        if ($url === '' && $chave === '') {
            @unlink(EZP_DADOS . '/central.json');
            $ezpAviso = 'Central desligada desta tela.';
        } elseif (!preg_match('#^https?://#i', $url)) {
            $ezpAviso = 'Informe o endereço completo da central, começando com https://'; $ezpTipo = 'ruim';
        } else {
            if ($chave === '') $chave = (string)($atual['chave'] ?? '');
            if ($chave === '') { $ezpAviso = 'Falta a chave da porta do painel, que sai na própria central.'; $ezpTipo = 'ruim'; }
            else { ezp_json_gravar(EZP_DADOS . '/central.json', array('url' => rtrim($url, '/'), 'chave' => $chave));
                   $ezpAviso = 'Central ligada a esta tela.'; }
        }
    }

    if ($acao === 'instalar') {
        $site = preg_replace('/[^a-zA-Z0-9._-]/', '', (string)($_POST['site'] ?? ''));
        $pasta = preg_replace('/[^a-zA-Z0-9._-]/', '', (string)($_POST['pasta'] ?? ''));
        $dominio = preg_replace('/[^a-zA-Z0-9.\-]/', '', (string)($_POST['dominio'] ?? ''));
        if ($site === '') { $ezpAviso = 'Escolha o site onde o sistema vai morar.'; $ezpTipo = 'ruim'; }
        else {
            $id = 'ez' . date('YmdHis') . substr(bin2hex(random_bytes(3)), 0, 4);
            ezp_json_gravar(EZP_DADOS . "/$id.json", array('estado' => 'esperando', 'site' => $site,
                'pasta' => $pasta, 'dominio' => $dominio, 'passos' => array(
                    array('t' => date('H:i:s'), 'texto' => 'Pedido na fila, esperando o servidor pegar.'))));
            ezp_json_gravar(EZP_FILA . "/ez-$id.json", array('id' => $id, 'site' => $site,
                'pasta' => $pasta, 'dominio' => $dominio,
                'forcar' => !empty($_POST['forcar']) ? 1 : 0, 'criado' => date('c')));
            header('Location: /ezequias?instalando=' . $id); exit;
        }
    }

    if ($acao === 'serial') {
        list($ok, $r) = ezp_central_chamar('criar', array(
            'igreja' => (string)($_POST['igreja'] ?? ''), 'contato' => (string)($_POST['contato'] ?? ''),
            'modulo' => (string)($_POST['modulo'] ?? 'escola'), 'meses' => (int)($_POST['meses'] ?? 12)));
        if ($ok) { $ezpAviso = $r['modulo_nome'] . ' — serial ' . $r['serial'] . ' (vale até '
                             . date('d/m/Y', strtotime($r['vence_em'])) . ').'; $_SESSION['ezp_novo'] = $r['serial']; }
        else { $ezpAviso = $r; $ezpTipo = 'ruim'; }
    }

    if (in_array($acao, array('renovar', 'cancelar', 'reativar', 'soltar'), true)) {
        list($ok, $r) = ezp_central_chamar($acao, array('serial' => (string)($_POST['serial'] ?? ''), 'meses' => 12));
        $ezpAviso = $ok ? 'Licença atualizada.' : $r;
        if (!$ok) $ezpTipo = 'ruim';
    }
}

/* ------------------------------------------------------------------ */
/* O que a tela mostra                                                 */
/* ------------------------------------------------------------------ */

$ezpVersao = ezp_versao_publicada(isset($_GET['conferir']));
$ezpSites = ezp_json_ler(EZP_DADOS . '/sites.json', array('sites' => array()));
$ezpInstalando = preg_replace('/[^a-zA-Z0-9]/', '', (string)($_GET['instalando'] ?? ''));
$ezpCentral = ezp_central();
$ezpLicencas = array(); $ezpErroCentral = '';
if (!empty($ezpCentral['url'])) {
    list($okL, $rL) = ezp_central_chamar('listar');
    if ($okL) $ezpLicencas = $rL['licencas']; else $ezpErroCentral = $rL;
}
$ezpNovo = $_SESSION['ezp_novo'] ?? ''; unset($_SESSION['ezp_novo']);
$ezpPacote = 'https://codeload.github.com/' . EZP_REPO . '/tar.gz/'
           . (!empty($ezpVersao['ref']) ? $ezpVersao['ref'] : 'refs/heads/main');

require __DIR__ . '/views/ezequias.php';
