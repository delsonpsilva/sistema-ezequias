<?php
/**
 * Entrada da Escola Dominical para quem ja esta logado no sistema da igreja.
 *
 * O sistema e a Escola dividem a mesma sessao do navegador, entao quem abriu o
 * sistema com nivel de administracao ou secretaria entra aqui com um clique,
 * sem digitar senha de novo. Professores e coordenadores que nao tem conta no
 * sistema continuam entrando pelo login proprio da Escola (login.php).
 */
require_once __DIR__ . '/seguranca.php';
ebd_secure_session_start();

/* ja esta dentro da Escola */
if (!empty($_SESSION['usuario_id'])) {
    header('Location: router_sistema.php');
    exit;
}

require_once __DIR__ . '/db.php';

$idSistema = (int)($_SESSION['idUsuario'] ?? 0);
$nivelSistema = (int)($_SESSION['nivelUsuario'] ?? 0);

/* nivel do sistema -> perfil na Escola. 1 admin, 3 secretario geral, 5 secretaria */
$mapa = array(1 => 'ADMIN', 3 => 'SECRETARIO', 5 => 'SECRETARIO');

if ($idSistema <= 0 || !isset($mapa[$nivelSistema])) {
    header('Location: login.php');
    exit;
}

$perfil = $mapa[$nivelSistema];
$apelido = 'sistema-' . $idSistema;
$nome = trim((string)($_SESSION['nomeUsuario'] ?? 'Administracao'));
if ($nome === '') $nome = 'Administracao';

/* acha ou cria a conta espelho desse usuario do sistema */
$st = $conn->prepare('SELECT id, nome, nivel, congregacao_id, classe_id, ativo FROM usuarios WHERE usuario = ? LIMIT 1');
$st->bind_param('s', $apelido);
$st->execute();
$u = $st->get_result()->fetch_assoc();
$st->close();

if (!$u) {
    /* senha impossivel: esta conta so entra pelo sistema, nunca pelo login da Escola */
    $impossivel = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
    $st = $conn->prepare('INSERT INTO usuarios (nome, usuario, senha, nivel, congregacao_id, classe_id, ativo, ultimo_login) VALUES (?,?,?,?,1,0,1,NOW())');
    $st->bind_param('ssss', $nome, $apelido, $impossivel, $perfil);
    $st->execute();
    $novoId = (int)$conn->insert_id;
    $st->close();
    $u = array('id' => $novoId, 'nome' => $nome, 'nivel' => $perfil, 'congregacao_id' => 1, 'classe_id' => 0, 'ativo' => 1);
} else {
    if ((int)$u['ativo'] !== 1) {
        header('Location: login.php?bloqueado=1');
        exit;
    }
    /* o nivel no sistema manda: se mudou la, muda aqui */
    if ($u['nivel'] !== $perfil || $u['nome'] !== $nome) {
        $st = $conn->prepare('UPDATE usuarios SET nivel = ?, nome = ?, ultimo_login = NOW() WHERE id = ?');
        $st->bind_param('ssi', $perfil, $nome, $u['id']);
        $st->execute();
        $st->close();
        $u['nivel'] = $perfil;
        $u['nome'] = $nome;
    } else {
        $conn->query('UPDATE usuarios SET ultimo_login = NOW() WHERE id = ' . (int)$u['id']);
    }
}

$_SESSION['usuario_id'] = (int)$u['id'];
$_SESSION['usuario_nome'] = $u['nome'];
$_SESSION['nivel'] = $u['nivel'];
$_SESSION['cong_id'] = (int)($u['congregacao_id'] ?: 1);
$_SESSION['congregacao_id'] = $_SESSION['cong_id'];
$_SESSION['classe_id'] = (int)$u['classe_id'];
$_SESSION['veio_do_sistema'] = 1;
$_SESSION['__created_at'] = time();

header('Location: router_sistema.php');
exit;
