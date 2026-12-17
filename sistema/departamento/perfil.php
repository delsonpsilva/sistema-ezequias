<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Minha senha (líder do departamento)
require __DIR__ . '/../_tema/dep_inicio.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!dep_token_ok()) { dep_aviso('A página expirou. Tente de novo.', 'erro'); dep_volta('perfil'); }
  $atual = (string)($_POST['atual'] ?? ''); $nova = (string)($_POST['nova'] ?? ''); $conf = (string)($_POST['conf'] ?? '');
  list($sAtual) = dep_hash_senha($atual);
  $ok = tema_valor("SELECT COUNT(*) FROM tb_usuario WHERE idUsuario = ? AND usu_senha = ?", array($idUser, $sAtual));
  if (!$ok) dep_aviso('A senha atual não confere.', 'erro');
  elseif (strlen($nova) < 6) dep_aviso('A nova senha precisa ter pelo menos 6 caracteres.', 'erro');
  elseif ($nova !== $conf) dep_aviso('A confirmação não é igual à nova senha.', 'erro');
  else { list($s, $h) = dep_hash_senha($nova); dep_exec("UPDATE tb_usuario SET usu_senha = ?, usu_hash = ? WHERE idUsuario = ?", array($s, $h, $idUser)); dep_aviso('Senha alterada. Use a nova senha no próximo acesso.'); }
  dep_volta('perfil');
}
$u = tema_linhas("SELECT usu_nome, usu_email, usu_last_login FROM tb_usuario WHERE idUsuario = ?", array($idUser));
$u = $u ? $u[0] : array('usu_nome' => '', 'usu_email' => '', 'usu_last_login' => '');
tema_inicio('Meu perfil');
include __DIR__ . '/Menu.php';
?>
    <div class="content-wrapper">
      <section class="content-header"><h1>Meu perfil</h1></section>
      <section class="content tp">
        <?php dep_mostra_aviso(); ?>
        <div class="tp-grid tp-g2">
          <?php tema_card_ini('Seus dados', 'fa-user-circle-o'); ?>
            <p><strong>Nome:</strong> <?= tema_h($u['usu_nome']) ?></p>
            <p><strong>Login (e-mail):</strong> <?= tema_h($u['usu_email']) ?></p>
            <p><strong>Departamento:</strong> <?= tema_h($DEP['dep_nome']) ?></p>
            <p style="color:var(--texto3);margin:0">Para mudar o nome ou o e-mail, fale com a administração da igreja.</p>
          <?php tema_card_fim(); ?>
          <?php tema_card_ini('Trocar minha senha', 'fa-key'); ?>
            <?php if ($ehPastor) { echo '<p>Você está vendo este departamento como pastor. A sua senha é trocada no seu próprio perfil.</p>'; } else { ?>
            <form method="post"><?= dep_token_campo() ?>
              <div class="form-group"><label>Senha atual</label><input type="password" name="atual" class="form-control" required autocomplete="current-password"></div>
              <div class="form-group"><label>Nova senha</label><input type="password" name="nova" class="form-control" required minlength="6" autocomplete="new-password"></div>
              <div class="form-group"><label>Repita a nova senha</label><input type="password" name="conf" class="form-control" required minlength="6" autocomplete="new-password"></div>
              <button class="btn btn-primary"><i class="fa fa-check"></i> Salvar nova senha</button>
            </form>
            <?php } ?>
          <?php tema_card_fim(); ?>
        </div>
      </section>
    </div>
    <?php include __DIR__ . '/rodape.php'; ?>
<?php tema_fim(); ?>
