<?php
/**
 * TELA DE ENTRADA (login) - out/2026
 * Usada por login.php e index.php. Mantém tudo que o login antigo fazia
 * (senha antiga convertida para hash, sessão, último acesso, registro)
 * e acrescenta LIMITE DE TENTATIVAS contra quem tenta adivinhar senhas:
 *   - 5 erros no mesmo usuário em 15 minutos  -> usuário bloqueado 15 min
 *   - 12 erros no mesmo aparelho/rede em 15 min -> bloqueio 15 min
 */
require_once __DIR__ . '/nucleo.php';
if (file_exists(dirname(__DIR__) . '/config.php')) require_once dirname(__DIR__) . '/config.php';

if (!empty($_SESSION['usuario_id'])) ebd_redirecionar('router_sistema.php');

const LOGIN_JANELA_MIN = 15;
const LOGIN_MAX_USUARIO = 5;
const LOGIN_MAX_IP = 12;

function login_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }

function login_bloqueado(string $usuario): int {
    try {
        $porUser = (int)db_val('SELECT COUNT(*) FROM ebd_login_tentativas WHERE usuario=? AND sucesso=0 AND criado_em > NOW() - INTERVAL ' . LOGIN_JANELA_MIN . ' MINUTE', [$usuario], 0);
        $porIp   = (int)db_val('SELECT COUNT(*) FROM ebd_login_tentativas WHERE ip=? AND sucesso=0 AND criado_em > NOW() - INTERVAL ' . LOGIN_JANELA_MIN . ' MINUTE', [login_ip()], 0);
        if ($porUser >= LOGIN_MAX_USUARIO || $porIp >= LOGIN_MAX_IP) {
            // conta o tempo no próprio banco (evita diferença de fuso entre PHP e MySQL)
            $seg = (int)db_val('SELECT TIMESTAMPDIFF(SECOND, NOW(), MAX(criado_em) + INTERVAL ' . LOGIN_JANELA_MIN . ' MINUTE)
                                FROM ebd_login_tentativas WHERE (usuario=? OR ip=?) AND sucesso=0', [$usuario, login_ip()], 60);
            return max(1, min(LOGIN_JANELA_MIN, (int)ceil($seg / 60)));
        }
    } catch (Throwable $e) { error_log('login_bloqueado: ' . $e->getMessage()); }
    return 0;
}
function login_registrar(string $usuario, bool $ok): void {
    try {
        db_q('INSERT INTO ebd_login_tentativas (ip, usuario, sucesso) VALUES (?,?,?)', [login_ip(), mb_substr($usuario, 0, 60), $ok ? 1 : 0])->close();
        if ($ok) db_q('DELETE FROM ebd_login_tentativas WHERE usuario=? AND sucesso=0', [$usuario])->close();
        if (mt_rand(1, 50) === 1) db_q('DELETE FROM ebd_login_tentativas WHERE criado_em < NOW() - INTERVAL 30 DAY')->close();
    } catch (Throwable $e) { error_log('login_registrar: ' . $e->getMessage()); }
}

$erro = '';
$usuarioPost = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuarioPost = mb_strtolower(trim((string)($_POST['usuario'] ?? '')));
    $senhaPost = (string)($_POST['senha'] ?? '');
    if ($usuarioPost === '' || $senhaPost === '') {
        $erro = 'Informe usuário e senha.';
    } elseif ($min = login_bloqueado($usuarioPost)) {
        $erro = "Muitas tentativas erradas. Aguarde $min minuto(s) e tente de novo.";
    } else {
        $user = db_one('SELECT * FROM usuarios WHERE LOWER(TRIM(usuario)) = ? AND ativo = 1 LIMIT 1', [$usuarioPost]);
        $ok = false;
        if ($user) {
            $hash = (string)$user['senha'];
            if (str_starts_with($hash, '$2y$') || str_starts_with($hash, '$argon2')) {
                $ok = password_verify($senhaPost, $hash);
                if ($ok && password_needs_rehash($hash, PASSWORD_DEFAULT))
                    db_q('UPDATE usuarios SET senha=? WHERE id=?', [password_hash($senhaPost, PASSWORD_DEFAULT), (int)$user['id']])->close();
            } else {
                $ok = hash_equals($hash, $senhaPost);   // senha antiga em texto: converte já
                if ($ok) db_q('UPDATE usuarios SET senha=?, senha_atualizada_em=NOW() WHERE id=?', [password_hash($senhaPost, PASSWORD_DEFAULT), (int)$user['id']])->close();
            }
        } else {
            password_verify($senhaPost, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG'); // mesmo tempo de resposta
        }
        login_registrar($usuarioPost, $ok);
        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['usuario_id']   = (int)$user['id'];
            $_SESSION['usuario_nome'] = (string)$user['nome'];
            $_SESSION['nivel']        = strtoupper(trim((string)$user['nivel']));
            $_SESSION['cong_id']      = (int)($user['congregacao_id'] ?? 1);
            $_SESSION['classe_id']    = (int)($user['classe_id'] ?? 0);
            $_SESSION['__created_at'] = time();
            db_q('UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?', [(int)$user['id']])->close();
            if (function_exists('ebd_audit_log')) ebd_audit_log($conn, 'LOGIN_OK', 'Usuário entrou no sistema.');
            ebd_redirecionar('router_sistema.php');
        }
        $erro = 'Usuário ou senha incorretos.';
        if ($user && function_exists('ebd_audit_log')) ebd_audit_log($conn, 'LOGIN_FALHA', 'Senha incorreta para usuário: ' . $usuarioPost);
    }
}

ui_inicio('Entrar', ['body' => 'tela-login']);
if (function_exists('injetarPWA')) injetarPWA();
?>
<main class="login">
  <section class="login-marca">
    <img src="assets/ebd-simbolo.png" alt="">
    <h1>Escola Bíblica Dominical</h1>
    <p>@@SIGLA@@ · @@IGREJA_NOME@@</p>
    <blockquote>“Examinais as Escrituras… são elas que de mim testificam.”<cite>João 5:39</cite></blockquote>
  </section>
  <section class="login-caixa">
    <img class="login-logo" src="assets/ebd-simbolo.png" alt="">
    <h2>Entrar no sistema</h2>
    <p class="sub">Use o usuário e a senha que a secretaria passou para você.</p>
    <?php if ($erro): ?><div class="faixa faixa-erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
    <form method="post" autocomplete="on">
      <label class="campo"><span>Usuário</span>
        <input name="usuario" required autocapitalize="none" autocomplete="username" value="<?= e($usuarioPost) ?>" autofocus></label>
      <label class="campo"><span>Senha</span>
        <div class="senha-caixa"><input name="senha" id="senha" type="password" required autocomplete="current-password">
          <button type="button" class="ver-senha" aria-label="Mostrar senha" onclick="var s=document.getElementById('senha');s.type=s.type==='password'?'text':'password'">👁</button></div></label>
      <button class="btn btn-primario btn-bloco">Entrar</button>
    </form>
    <p class="login-rodape">Esqueceu a senha? Fale com a secretaria da EBD.</p>
  </section>
</main>
<?php ui_fim(); ?>
