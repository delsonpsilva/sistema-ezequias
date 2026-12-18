<?php require_once __DIR__.'/../_guarda.php'; ?><?php
// Departamentos — cadastro dos departamentos e dos logins dos líderes (só o pastor/administrador)
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(1);
require_once __DIR__ . '/../_tema/componentes.php';
require_once __DIR__ . '/../_tema/departamentos.php';
dep_instalar();

$cores = dep_cores(); $icones = dep_icones();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!dep_token_ok()) { dep_aviso('A página expirou. Tente de novo.', 'erro'); dep_volta('departamentos'); }
  $acao = $_POST['acao'] ?? '';
  $id = (int)($_POST['id'] ?? 0);
  $nome = trim($_POST['nome'] ?? '');
  $desc = trim($_POST['descricao'] ?? '');
  $cor = isset($cores[$_POST['cor'] ?? '']) ? $_POST['cor'] : '#db2777';
  $ico = isset($icones[$_POST['icone'] ?? '']) ? $_POST['icone'] : 'fa-users';

  $cong = (int)($_POST['congregacao'] ?? 0);
  if ($cong && !isset(dep_congregacoes()[$cong])) $cong = 0;

  if ($acao === 'novo' || $acao === 'editar') {
    if ($nome === '') { dep_aviso('Informe o nome do departamento.', 'erro'); dep_volta('departamentos'); }
    if ($acao === 'novo') {
      dep_exec("INSERT INTO tb_departamento (dep_nome, dep_descricao, dep_cor, dep_icone, dep_idCongregacao) VALUES (?,?,?,?,?)", array($nome, $desc, $cor, $ico, $cong));
      dep_aviso("Departamento \"$nome\" criado" . ($cong ? ' na congregação ' . dep_cong_nome($cong) : '') . ". Agora crie o login do líder.");
    } else {
      dep_exec("UPDATE tb_departamento SET dep_nome=?, dep_descricao=?, dep_cor=?, dep_icone=?, dep_idCongregacao=? WHERE idDepartamento=?", array($nome, $desc, $cor, $ico, $cong, $id));
      dep_aviso('Departamento atualizado.');
    }
  } elseif ($acao === 'status') {
    dep_exec("UPDATE tb_departamento SET dep_status = 1 - dep_status WHERE idDepartamento = ?", array($id));
    dep_aviso('Situação do departamento alterada.');
  } elseif ($acao === 'lider') {
    $email = trim($_POST['email'] ?? ''); $senha = (string)($_POST['senha'] ?? '');
    if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($senha) < 6) {
      dep_aviso('Preencha nome, um e-mail válido e uma senha com pelo menos 6 caracteres.', 'erro'); dep_volta('departamentos#dep' . $id);
    }
    if (tema_valor("SELECT COUNT(*) FROM tb_usuario WHERE usu_email = ?", array($email))) {
      dep_aviso("Já existe um usuário com o e-mail $email.", 'erro'); dep_volta('departamentos#dep' . $id);
    }
    list($s, $h) = dep_hash_senha($senha);
    $ok = dep_exec("INSERT INTO tb_usuario (usu_nome, usu_email, usu_senha, usu_hash, usu_congregacao, usu_status, usu_last_login, usu_nivel, usu_foto)
      VALUES (?,?,?,?,1,1,NOW(),?, '')", array(mb_substr($nome, 0, 50), $email, $s, $h, NIVEL_DEPARTAMENTO));
    if ($ok) {
      $idU = (int)tema_db()->lastInsertId();
      dep_exec("REPLACE INTO tb_departamento_usuario (du_idUsuario, du_idDepartamento) VALUES (?,?)", array($idU, $id));
      dep_aviso("Login criado para $nome. Ele entra com o e-mail $email e a senha que você definiu.");
    } else dep_aviso('Não foi possível criar o login.', 'erro');
  } elseif ($acao === 'senha') {
    $idU = (int)($_POST['idUsuario'] ?? 0); $senha = (string)($_POST['senha'] ?? '');
    $eh = tema_valor("SELECT COUNT(*) FROM tb_departamento_usuario WHERE du_idUsuario = ?", array($idU));
    if (!$eh || strlen($senha) < 6) { dep_aviso('A senha precisa ter pelo menos 6 caracteres.', 'erro'); }
    else { list($s, $h) = dep_hash_senha($senha); dep_exec("UPDATE tb_usuario SET usu_senha=?, usu_hash=? WHERE idUsuario=?", array($s, $h, $idU)); dep_aviso('Senha redefinida.'); }
  } elseif ($acao === 'caixa') {
    $op = $_POST['caixa'] ?? '';
    $d = dep_get($id);
    if ($d && $op === 'nenhum') {
      dep_exec("UPDATE tb_departamento SET dep_idCaixa = NULL WHERE idDepartamento = ?", array($id));
      dep_aviso('O departamento ficou sem caixa próprio. Os lançamentos antigos continuam guardados.');
  } elseif ($d && $op === 'novo' && !empty($d['dep_idCaixa'])) {
    dep_aviso('Este departamento já tem um caixa próprio (' . dep_nome_caixa($d['dep_idCaixa']) . '). Não é preciso criar outro.', 'erro');
  } elseif ($d && $op === 'novo') {
      dep_exec("INSERT INTO tb_tipo_caixa (caixa_nome, caixa_status) VALUES (?, 1)", array(mb_substr('Dep. ' . $d['dep_nome'], 0, 50)));
      $novo = (int)tema_db()->lastInsertId();
      dep_exec("UPDATE tb_departamento SET dep_idCaixa = ? WHERE idDepartamento = ?", array($novo, $id));
      dep_aviso('Caixa próprio criado para ' . $d['dep_nome'] . '. Só o líder do departamento (e você) têm acesso a ele.');
    } elseif ($d && ctype_digit($op)) {
      $livre = false; foreach (dep_caixas_livres($id) as $c) if ((int)$c['idCaixa'] === (int)$op) $livre = true;
      if ($livre) { dep_exec("UPDATE tb_departamento SET dep_idCaixa = ? WHERE idDepartamento = ?", array((int)$op, $id)); dep_aviso('Caixa ligado ao departamento. A partir de agora ele sai das telas do tesoureiro da igreja.'); }
      else dep_aviso('Esse caixa já pertence a outro setor.', 'erro');
    }
  } elseif ($acao === 'login_status') {
    $idU = (int)($_POST['idUsuario'] ?? 0);
    if (tema_valor("SELECT COUNT(*) FROM tb_departamento_usuario WHERE du_idUsuario = ?", array($idU))) {
      dep_exec("UPDATE tb_usuario SET usu_status = IF(usu_status = 1, 0, 1) WHERE idUsuario = ?", array($idU));
      dep_aviso('Acesso do líder alterado.');
    }
  }
  dep_volta('departamentos' . ($id ? '#dep' . $id : ''));
}

$deps = dep_lista();
$nomeUsuario = $_SESSION['nomeUsuario'] ?? '';
tema_inicio('Departamentos');
include __DIR__ . '/Menu.php';

function dep_form_campos($d = null) {
  global $cores, $icones; ?>
  <div class="row">
    <div class="col-md-6 form-group"><label>Nome do departamento</label><input name="nome" class="form-control" required maxlength="120" placeholder="Ex.: Mocidade, Círculo de Oração" value="<?= tema_h($d['dep_nome'] ?? '') ?>"></div>
    <div class="col-md-6 form-group"><label>Descrição (opcional)</label><input name="descricao" class="form-control" maxlength="300" placeholder="Ex.: Jovens de 18 a 30 anos" value="<?= tema_h($d['dep_descricao'] ?? '') ?>"></div>
    <div class="col-md-6 form-group"><label>Cor</label><select name="cor" class="form-control"><?php foreach ($cores as $k => $v) echo '<option value="' . $k . '"' . (($d['dep_cor'] ?? '') === $k ? ' selected' : '') . '>' . $v . '</option>'; ?></select></div>
    <div class="col-md-6 form-group"><label>Ícone</label><select name="icone" class="form-control"><?php foreach ($icones as $k => $v) echo '<option value="' . $k . '"' . (($d['dep_icone'] ?? '') === $k ? ' selected' : '') . '>' . $v . '</option>'; ?></select></div>
    <div class="col-md-6 form-group"><label>De qual congregação é este departamento</label>
      <select name="congregacao" class="form-control">
        <option value="0"<?= (int)($d['dep_idCongregacao'] ?? 0) === 0 ? ' selected' : '' ?>>Geral — da sede</option>
        <?php foreach (dep_congregacoes() as $ci => $cn) echo '<option value="' . (int)$ci . '"' . ((int)($d['dep_idCongregacao'] ?? 0) === (int)$ci ? ' selected' : '') . '>' . tema_h($cn) . '</option>'; ?>
      </select>
      <small class="text-muted">Deixe em "Geral" para o departamento da sede. Escolhendo uma congregação, os membros, a agenda e o caixa passam a ser só dela.</small>
    </div>
  </div>
<?php }
?>
    <div class="content-wrapper">
      <section class="content tp">
        <div class="tp-hero" style="--setor:#db2777;--setor2:#f43f5e">
          <div class="tp-data"><i class="fa fa-users"></i> Departamentos da igreja</div>
          <h1>Departamentos</h1>
          <p>Crie os departamentos e o login de cada líder. O líder entra no sistema e vê somente o seu departamento: membros, agenda e relatórios.</p>
          <div class="tp-hero-acoes"><a class="tp-hbtn claro" href="#novo" data-toggle="collapse"><i class="fa fa-plus"></i> Novo departamento</a></div>
        </div>
        <?php dep_mostra_aviso(); ?>

        <div id="novo" class="collapse<?= $deps ? '' : ' in' ?>">
          <?php tema_card_ini('Novo departamento', 'fa-plus-circle'); ?>
          <form method="post"><?= dep_token_campo() ?><input type="hidden" name="acao" value="novo">
            <?php dep_form_campos(); ?>
            <button class="btn btn-primary"><i class="fa fa-check"></i> Criar departamento</button>
          </form>
          <?php tema_card_fim(); ?>
          <div style="height:22px"></div>
        </div>

        <?php if (!$deps) { tema_card_ini('Nenhum departamento ainda', 'fa-info-circle'); tema_vazio('Crie o primeiro departamento no formulário acima.', 'fa-users'); tema_card_fim(); } ?>

        <div class="tp-setores">
        <?php foreach ($deps as $d) { $lid = dep_lideres($d['idDepartamento']); $ativo = (int)$d['dep_status'] === 1; ?>
          <div class="tp-setor<?= $ativo ? '' : ' breve' ?>" id="dep<?= $d['idDepartamento'] ?>" style="--tom:<?= tema_h($d['dep_cor']) ?>;--tom2:<?= tema_h($d['dep_cor']) ?>cc">
            <a class="tp-setor-top" href="../departamento/index?dep=<?= $d['idDepartamento'] ?>">
              <?php if (!$ativo) echo '<span class="tp-tag">Desativado</span>'; ?>
              <span class="tp-ic"><i class="fa <?= tema_h($d['dep_icone']) ?>"></i></span>
              <span><strong><?= tema_h($d['dep_nome']) ?></strong><small><?= tema_h($d['dep_descricao'] ?: 'Departamento') ?></small></span>
            </a>
            <div class="tp-setor-num">
              <div><b><?= tema_numero($d['qtd']) ?></b><span>membros</span></div>
              <div><b><?= count($lid) ?></b><span><?= count($lid) == 1 ? 'líder com login' : 'líderes com login' ?></span></div>
            </div>
            <div class="tp-setor-num" style="grid-template-columns:1fr">
              <div><b style="font-size:14px"><i class="fa fa-money"></i> <?= !empty($d['dep_idCaixa']) ? tema_h(dep_nome_caixa($d['dep_idCaixa'])) : 'Sem caixa próprio' ?></b><span>caixa do departamento</span></div>
            </div>
            <div class="tp-setor-txt">
              <?php if (!$lid) echo '<em>Nenhum líder com login ainda.</em>'; ?>
              <?php foreach ($lid as $l) { ?>
                <div style="display:flex;align-items:center;gap:8px;justify-content:space-between;padding:6px 0;border-bottom:1px dashed var(--borda)">
                  <span style="min-width:0"><strong style="color:var(--texto)"><?= tema_h($l['usu_nome']) ?></strong><br><small><?= tema_h($l['usu_email']) ?><?= (int)$l['usu_status'] === 1 ? '' : ' · <b style="color:#dc2626">acesso bloqueado</b>' ?></small></span>
                  <span style="white-space:nowrap">
                    <a class="btn btn-default btn-xs" href="usuarios#u<?= $l['idUsuario'] ?>" title="Editar, trocar senha ou bloquear em Usuários e acessos"><i class="fa fa-cog"></i> Gerenciar</a>
                  </span>
                </div>
              <?php } ?>
            </div>
            <div class="tp-setor-links" style="padding-top:0">
              <a href="../departamento/index?dep=<?= $d['idDepartamento'] ?>"><i class="fa fa-th-large"></i> Abrir painel</a>
              <a href="usuarios?dep=<?= $d['idDepartamento'] ?>#novo"><i class="fa fa-user-plus"></i> Criar login</a>
              <a href="#editar<?= $d['idDepartamento'] ?>" data-toggle="collapse"><i class="fa fa-pencil"></i> Editar</a>
              <a href="#caixa<?= $d['idDepartamento'] ?>" data-toggle="collapse"><i class="fa fa-money"></i> Caixa</a>
              <form method="post" style="display:inline" onsubmit="return confirm('<?= $ativo ? 'Desativar' : 'Reativar' ?> este departamento?')"><?= dep_token_campo() ?><input type="hidden" name="acao" value="status"><input type="hidden" name="id" value="<?= $d['idDepartamento'] ?>"><button class="btn btn-link" style="padding:7px 11px;font-size:12.5px;font-weight:700;color:var(--texto2)"><i class="fa <?= $ativo ? 'fa-ban' : 'fa-refresh' ?>"></i> <?= $ativo ? 'Desativar' : 'Reativar' ?></button></form>
            </div>
            <div id="caixa<?= $d['idDepartamento'] ?>" class="collapse" style="padding:0 18px 18px">
              <form method="post"><?= dep_token_campo() ?><input type="hidden" name="acao" value="caixa"><input type="hidden" name="id" value="<?= $d['idDepartamento'] ?>">
                <div class="form-group"><label>Caixa do departamento</label>
                  <select name="caixa" class="form-control">
                    <option value="nenhum"<?= empty($d['dep_idCaixa']) ? ' selected' : '' ?>>Sem caixa próprio</option>
                    <?php if (empty($d['dep_idCaixa'])) { ?><option value="novo">Criar um caixa novo só para este departamento</option><?php } ?>
                    <?php foreach (dep_caixas_livres($d['idDepartamento']) as $c) echo '<option value="' . (int)$c['idCaixa'] . '"' . ((int)$d['dep_idCaixa'] === (int)$c['idCaixa'] ? ' selected' : '') . '>Usar o caixa existente: ' . tema_h($c['caixa_nome']) . '</option>'; ?>
                  </select>
                  <small style="color:var(--texto3)">Use "caixa existente" para o EBD, por exemplo, e o histórico dele vem junto. O caixa do departamento sai das telas do tesoureiro da igreja.</small>
                </div>
                <button class="btn btn-primary btn-sm"><i class="fa fa-check"></i> Salvar</button>
              </form>
            </div>
            <div id="editar<?= $d['idDepartamento'] ?>" class="collapse" style="padding:0 18px 18px">
              <form method="post"><?= dep_token_campo() ?><input type="hidden" name="acao" value="editar"><input type="hidden" name="id" value="<?= $d['idDepartamento'] ?>">
                <?php dep_form_campos($d); ?>
                <button class="btn btn-primary btn-sm"><i class="fa fa-check"></i> Salvar</button>
              </form>
            </div>
          </div>
        <?php } ?>
        </div>
      </section>
    </div>
    <?php @include_once("rodape.php"); ?>
<?php tema_fim(); ?>
