<?php require_once __DIR__ . '/../_guarda.php'; ?><?php
// Usuários e acessos — todos os logins do sistema num lugar só (só o administrador)
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(1);
require_once __DIR__ . '/../_tema/componentes.php';
require_once __DIR__ . '/../_tema/departamentos.php';
dep_instalar();

$SETORES = array(
  1 => array('Administração', 'Pastor / administrador — vê tudo', 'fa-institution', '#4f46e5'),
  2 => array('Tesouraria geral', 'Caixa da igreja', 'fa-money', '#059669'),
  4 => array('Tesouraria de congregação', 'Caixa da congregação', 'fa-money', '#0d9488'),
  3 => array('Secretaria geral', 'Membros, cartas e carteirinhas', 'fa-id-card-o', '#2563eb'),
  5 => array('Secretaria de congregação', 'Membros da congregação', 'fa-id-card-o', '#0891b2'),
  6 => array('Missões', 'Caixa e secretaria de missões', 'fa-globe', '#d97706'),
  7 => array('Líder de departamento', 'Só o próprio departamento', 'fa-users', '#db2777'),
);
$meuId = (int)($_SESSION['idUsuario'] ?? 0);
$congs = tema_linhas("SELECT idCongregacao, cong_nome FROM tb_congregacao ORDER BY cong_nome");
$deps = dep_lista();

function usu_volta($ancora = '') { dep_volta('usuarios' . ($ancora ? '#' . $ancora : '')); }
function usu_get($id) { $r = tema_linhas("SELECT * FROM tb_usuario WHERE idUsuario = ?", array((int)$id)); return $r ? $r[0] : null; }
function usu_admins_ativos($exceto) { return (int)tema_valor("SELECT COUNT(*) FROM tb_usuario WHERE usu_nivel = 1 AND usu_status = 1 AND idUsuario <> ?", array((int)$exceto)); }
function usu_email_existe($email, $exceto = 0) { return (int)tema_valor("SELECT COUNT(*) FROM tb_usuario WHERE usu_email = ? AND idUsuario <> ?", array($email, (int)$exceto)) > 0; }
function usu_ligar_dep($idU, $nivel, $idDep) {
  if ((int)$nivel === NIVEL_DEPARTAMENTO && (int)$idDep > 0) dep_exec("REPLACE INTO tb_departamento_usuario (du_idUsuario, du_idDepartamento) VALUES (?,?)", array((int)$idU, (int)$idDep));
  else dep_exec("DELETE FROM tb_departamento_usuario WHERE du_idUsuario = ?", array((int)$idU));
}
function usu_uso($idU) {
  $idU = (int)$idU; $t = 0;
  foreach (array("SELECT COUNT(*) FROM tb_entrada WHERE ent_idUsuario = ?", "SELECT COUNT(*) FROM tb_saida WHERE sai_idUsuario = ?",
                 "SELECT COUNT(*) FROM tb_ocorrencia WHERE oc_idUsuario = ?", "SELECT COUNT(*) FROM tb_alteracao WHERE alt_idUsuario = ?",
                 "SELECT COUNT(*) FROM tb_exclusao WHERE exc_idUsuario = ?") as $q) { $t += (int)tema_valor($q, array($idU)); }
  return $t;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!dep_token_ok()) { dep_aviso('A página expirou. Tente de novo.', 'erro'); usu_volta(); }
  $acao = $_POST['acao'] ?? '';
  $idU = (int)($_POST['idUsuario'] ?? 0);
  $nome = trim($_POST['nome'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $nivel = (int)($_POST['nivel'] ?? 0);
  $cong = (int)($_POST['congregacao'] ?? 1); if ($cong < 1) $cong = 1;
  $idDep = (int)($_POST['departamento'] ?? 0);
  $senha = (string)($_POST['senha'] ?? '');

  if ($acao === 'novo' || $acao === 'editar') {
    $u = $acao === 'editar' ? usu_get($idU) : null;
    if ($acao === 'editar' && !$u) { dep_aviso('Usuário não encontrado.', 'erro'); usu_volta(); }
    if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { dep_aviso('Preencha o nome e um e-mail válido.', 'erro'); usu_volta($idU ? 'u' . $idU : 'novo'); }
    if (!isset($SETORES[$nivel])) { dep_aviso('Escolha o setor do usuário.', 'erro'); usu_volta($idU ? 'u' . $idU : 'novo'); }
    if ($nivel === NIVEL_DEPARTAMENTO && $idDep < 1) { dep_aviso('Para líder de departamento, escolha o departamento.', 'erro'); usu_volta($idU ? 'u' . $idU : 'novo'); }
    if (usu_email_existe($email, $idU)) { dep_aviso("Já existe outro usuário com o e-mail $email.", 'erro'); usu_volta($idU ? 'u' . $idU : 'novo'); }
    if ($acao === 'novo') {
      if (strlen($senha) < 6) { dep_aviso('A senha precisa ter pelo menos 6 caracteres.', 'erro'); usu_volta('novo'); }
      list($s, $h) = dep_hash_senha($senha);
      $ok = dep_exec("INSERT INTO tb_usuario (usu_nome, usu_email, usu_senha, usu_hash, usu_congregacao, usu_status, usu_last_login, usu_nivel, usu_foto) VALUES (?,?,?,?,?,1,NOW(),?,'')",
        array(mb_substr($nome, 0, 50), $email, $s, $h, $cong, $nivel));
      if ($ok) { $novo = (int)tema_db()->lastInsertId(); usu_ligar_dep($novo, $nivel, $idDep); dep_aviso("Login criado para $nome ($email)."); usu_volta('u' . $novo); }
      dep_aviso('Não foi possível criar o login.', 'erro'); usu_volta('novo');
    } else {
      if ($idU === $meuId && $nivel !== 1) { dep_aviso('Você não pode tirar o seu próprio acesso de administrador.', 'erro'); usu_volta('u' . $idU); }
      if ((int)$u['usu_nivel'] === 1 && $nivel !== 1 && usu_admins_ativos($idU) === 0) { dep_aviso('O sistema precisa ficar com pelo menos um administrador ativo.', 'erro'); usu_volta('u' . $idU); }
      $ok = dep_exec("UPDATE tb_usuario SET usu_nome = ?, usu_email = ?, usu_nivel = ?, usu_congregacao = ? WHERE idUsuario = ?", array(mb_substr($nome, 0, 50), $email, $nivel, $cong, $idU));
      if ($ok) { usu_ligar_dep($idU, $nivel, $idDep); dep_aviso("Dados de $nome atualizados."); }
      else dep_aviso('Não foi possível salvar.', 'erro');
      usu_volta('u' . $idU);
    }
  } elseif ($acao === 'senha') {
    if (!usu_get($idU) || strlen($senha) < 6) { dep_aviso('A senha precisa ter pelo menos 6 caracteres.', 'erro'); usu_volta('u' . $idU); }
    list($s, $h) = dep_hash_senha($senha);
    dep_exec("UPDATE tb_usuario SET usu_senha = ?, usu_hash = ? WHERE idUsuario = ?", array($s, $h, $idU));
    dep_aviso('Senha redefinida.'); usu_volta('u' . $idU);
  } elseif ($acao === 'status') {
    $u = usu_get($idU);
    if (!$u) usu_volta();
    if ($idU === $meuId) { dep_aviso('Você não pode bloquear o seu próprio acesso.', 'erro'); usu_volta('u' . $idU); }
    if ((int)$u['usu_nivel'] === 1 && (int)$u['usu_status'] === 1 && usu_admins_ativos($idU) === 0) { dep_aviso('O sistema precisa ficar com pelo menos um administrador ativo.', 'erro'); usu_volta('u' . $idU); }
    dep_exec("UPDATE tb_usuario SET usu_status = IF(usu_status = 1, 0, 1) WHERE idUsuario = ?", array($idU));
    dep_aviso((int)$u['usu_status'] === 1 ? 'Acesso bloqueado.' : 'Acesso liberado.'); usu_volta('u' . $idU);
  } elseif ($acao === 'excluir') {
    $u = usu_get($idU);
    if (!$u) usu_volta();
    if ($idU === $meuId) { dep_aviso('Você não pode excluir o seu próprio login.', 'erro'); usu_volta('u' . $idU); }
    if ((int)$u['usu_nivel'] === 1 && usu_admins_ativos($idU) === 0) { dep_aviso('O sistema precisa ficar com pelo menos um administrador ativo.', 'erro'); usu_volta('u' . $idU); }
    $uso = usu_uso($idU);
    if ($uso > 0) { dep_aviso('Este login já fez ' . $uso . ' registro(s) no sistema. Para não perder o histórico, ele não pode ser excluído: use o cadeado para bloquear o acesso.', 'erro'); usu_volta('u' . $idU); }
    dep_exec("DELETE FROM tb_departamento_usuario WHERE du_idUsuario = ?", array($idU));
    dep_exec("DELETE FROM tb_usuario WHERE idUsuario = ?", array($idU));
    dep_aviso('Login de ' . $u['usu_nome'] . ' excluído. O e-mail ' . $u['usu_email'] . ' está livre para usar de novo.'); usu_volta();
  }
  usu_volta();
}

$usuarios = tema_linhas("SELECT u.idUsuario, u.usu_nome, u.usu_email, u.usu_nivel, u.usu_status, u.usu_congregacao, u.usu_last_login,
    du.du_idDepartamento, d.dep_nome, g.cong_nome
  FROM tb_usuario u
  LEFT JOIN tb_departamento_usuario du ON du.du_idUsuario = u.idUsuario
  LEFT JOIN tb_departamento d ON d.idDepartamento = du.du_idDepartamento
  LEFT JOIN tb_congregacao g ON g.idCongregacao = u.usu_congregacao
  ORDER BY u.usu_nome");
$grupos = array(); foreach ($SETORES as $k => $s) $grupos[$k] = array(); $outros = array();
foreach ($usuarios as $u) { $n = (int)$u['usu_nivel']; if (isset($grupos[$n])) $grupos[$n][] = $u; else $outros[] = $u; }

function usu_campos($u, $SETORES, $congs, $deps, $novo, $preDep = 0) {
  $niv = $u ? (int)$u['usu_nivel'] : ($preDep ? 7 : 2); $cg = $u ? (int)$u['usu_congregacao'] : 1; $dp = $u ? (int)$u['du_idDepartamento'] : (int)$preDep; ?>
  <div class="row">
    <div class="col-md-6 form-group"><label>Nome</label><input name="nome" class="form-control" required maxlength="50" value="<?= tema_h($u['usu_nome'] ?? '') ?>"></div>
    <div class="col-md-6 form-group"><label>E-mail (é o login)</label><input name="email" type="email" class="form-control" required maxlength="100" value="<?= tema_h($u['usu_email'] ?? '') ?>"></div>
    <div class="col-md-4 form-group"><label>Setor / acesso</label><select name="nivel" class="form-control" onchange="usuSetor(this)"><?php foreach ($SETORES as $k => $s) echo '<option value="' . $k . '"' . ($k === $niv ? ' selected' : '') . '>' . tema_h($s[0]) . '</option>'; ?></select></div>
    <div class="col-md-4 form-group"><label>Congregação</label><select name="congregacao" class="form-control"><?php foreach ($congs as $c) echo '<option value="' . (int)$c['idCongregacao'] . '"' . ((int)$c['idCongregacao'] === $cg ? ' selected' : '') . '>' . tema_h($c['cong_nome']) . '</option>'; ?></select></div>
    <div class="col-md-4 form-group campo-dep"><label>Departamento</label><select name="departamento" class="form-control"><option value="0">— escolha —</option><?php foreach ($deps as $d) echo '<option value="' . (int)$d['idDepartamento'] . '"' . ((int)$d['idDepartamento'] === $dp ? ' selected' : '') . '>' . tema_h($d['dep_nome']) . '</option>'; ?></select></div>
    <?php if ($novo) { ?><div class="col-md-4 form-group"><label>Senha (mínimo 6 caracteres)</label><input name="senha" type="password" class="form-control" required minlength="6" autocomplete="new-password"></div><?php } ?>
  </div>
<?php }

tema_inicio('Usuários e acessos');
include __DIR__ . '/Menu.php';
?>
<style>
  .usu-linha{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px dashed var(--borda,#e5e7eb);flex-wrap:wrap}
  .usu-av{width:42px;height:42px;border-radius:50%;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;flex:0 0 42px}
  .usu-info{flex:1 1 240px;min-width:0}
  .usu-info strong{color:var(--texto,#0f172a)}
  .usu-info small{display:block;color:var(--texto3,#64748b);word-break:break-word}
  .usu-tag{display:inline-block;font-size:11px;font-weight:700;padding:1px 8px;border-radius:10px;margin-left:4px;vertical-align:middle}
  .usu-acoes{display:flex;gap:6px;flex-wrap:wrap}
  .usu-acoes form{display:inline;margin:0}
  .usu-edit{padding:4px 0 14px}
</style>
    <div class="content-wrapper">
      <section class="content tp">
        <div class="tp-hero" style="--setor:#4f46e5;--setor2:#7c3aed">
          <div class="tp-data"><i class="fa fa-key"></i> Logins do sistema</div>
          <h1>Usuários e acessos</h1>
          <p>Todos os logins num lugar só: administração, tesouraria, secretaria, missões e líderes de departamento. Crie, edite, troque a senha, bloqueie ou exclua.</p>
          <div class="tp-hero-acoes">
            <a class="tp-hbtn claro" href="#novo" data-toggle="collapse"><i class="fa fa-user-plus"></i> Novo usuário</a>
            <a class="tp-hbtn" href="departamentos"><i class="fa fa-users"></i> Departamentos</a>
          </div>
        </div>
        <?php dep_mostra_aviso(); ?>

        <div id="novo" class="collapse">
          <?php tema_card_ini('Novo usuário', 'fa-user-plus'); ?>
          <form method="post" autocomplete="off"><?= dep_token_campo() ?><input type="hidden" name="acao" value="novo">
            <?php usu_campos(null, $SETORES, $congs, $deps, true, (int)($_GET['dep'] ?? 0)); ?>
            <button class="btn btn-primary"><i class="fa fa-check"></i> Criar login</button>
          </form>
          <?php tema_card_fim(); ?>
          <div style="height:22px"></div>
        </div>

        <?php
        $todos = $grupos; if ($outros) $todos['x'] = $outros;
        foreach ($todos as $nv => $lista) {
          if (!$lista) continue;
          $st = $nv === 'x' ? array('Outros', 'Logins com setor antigo — edite e escolha o setor certo', 'fa-question-circle', '#64748b') : $SETORES[$nv];
          tema_card_ini($st[0] . ' (' . count($lista) . ')', $st[2]);
          echo '<p style="margin:-6px 0 6px;color:var(--texto3,#64748b);font-size:13px">' . tema_h($st[1]) . '</p>';
          foreach ($lista as $u) {
            $id = (int)$u['idUsuario']; $ativo = (int)$u['usu_status'] === 1;
            $ult = $u['usu_last_login'] && substr($u['usu_last_login'], 0, 4) > '2000' ? date('d/m/Y H:i', strtotime($u['usu_last_login'])) : 'nunca';
            $sub = array(tema_h($u['usu_email']));
            if ((int)$u['usu_nivel'] === NIVEL_DEPARTAMENTO) $sub[] = $u['dep_nome'] ? 'Departamento: ' . tema_h($u['dep_nome']) : '';
            if ($u['cong_nome']) $sub[] = tema_h($u['cong_nome']);
            $sub[] = 'último acesso: ' . $ult;
            ?>
            <div class="usu-linha" id="u<?= $id ?>">
              <span class="usu-av" style="background:<?= $st[3] ?>"><?= tema_h(tema_iniciais($u['usu_nome'])) ?></span>
              <span class="usu-info">
                <strong><?= tema_h($u['usu_nome']) ?></strong>
                <?php if ($id === $meuId) echo '<span class="usu-tag" style="background:#eef2ff;color:#4f46e5">você</span>'; ?>
                <?php if (!$ativo) echo '<span class="usu-tag" style="background:#fef2f2;color:#dc2626">bloqueado</span>'; ?>
                <?php if ((int)$u['usu_nivel'] === NIVEL_DEPARTAMENTO && !$u['dep_nome']) echo '<span class="usu-tag" style="background:#fef2f2;color:#dc2626">sem departamento</span>'; ?>
                <small><?= implode(' · ', array_filter($sub)) ?></small>
              </span>
              <span class="usu-acoes">
                <a class="btn btn-default btn-xs" href="#ed<?= $id ?>" data-toggle="collapse" title="Editar"><i class="fa fa-pencil"></i> Editar</a>
                <form method="post" onsubmit="var s=prompt('Nova senha para <?= tema_h(addslashes($u['usu_nome'])) ?> (mínimo 6 caracteres):');if(!s)return false;this.senha.value=s;"><?= dep_token_campo() ?><input type="hidden" name="acao" value="senha"><input type="hidden" name="idUsuario" value="<?= $id ?>"><input type="hidden" name="senha"><button class="btn btn-default btn-xs" title="Redefinir senha"><i class="fa fa-key"></i></button></form>
                <?php if ($id !== $meuId) { ?>
                <form method="post"><?= dep_token_campo() ?><input type="hidden" name="acao" value="status"><input type="hidden" name="idUsuario" value="<?= $id ?>"><button class="btn btn-default btn-xs" title="<?= $ativo ? 'Bloquear acesso' : 'Liberar acesso' ?>"><i class="fa <?= $ativo ? 'fa-lock' : 'fa-unlock' ?>"></i></button></form>
                <form method="post" onsubmit="return confirm('Excluir o login de <?= tema_h(addslashes($u['usu_nome'])) ?>? Isso não pode ser desfeito.')"><?= dep_token_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="idUsuario" value="<?= $id ?>"><button class="btn btn-default btn-xs" title="Excluir" style="color:#dc2626"><i class="fa fa-trash"></i></button></form>
                <?php } ?>
              </span>
            </div>
            <div id="ed<?= $id ?>" class="collapse usu-edit">
              <form method="post" autocomplete="off"><?= dep_token_campo() ?><input type="hidden" name="acao" value="editar"><input type="hidden" name="idUsuario" value="<?= $id ?>">
                <?php usu_campos($u, $SETORES, $congs, $deps, false); ?>
                <button class="btn btn-primary btn-sm"><i class="fa fa-check"></i> Salvar</button>
              </form>
            </div>
          <?php }
          tema_card_fim();
          echo '<div style="height:18px"></div>';
        } ?>
      </section>
    </div>
<script>
  function usuSetor(sel) {
    var f = sel.form, d = f.querySelector('.campo-dep'), dd = f.querySelector('select[name=departamento]');
    if (d) d.style.display = sel.value === '7' ? '' : 'none';
    if (dd) dd.required = sel.value === '7';
  }
  Array.prototype.forEach.call(document.querySelectorAll('select[name=nivel]'), function (s) { usuSetor(s); });
  if (location.hash && location.hash.indexOf('#u') === 0) { var e = document.getElementById('ed' + location.hash.substr(2)); if (e) e.className += ' in'; }
  if (location.hash === '#novo') { var n = document.getElementById('novo'); if (n) n.className += ' in'; }
</script>
    <?php @include_once("rodape.php"); ?>
<?php tema_fim(); ?>
