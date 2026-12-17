<?php
/**
 * USUÁRIOS E ACESSOS (só ADMIN) - out/2026
 * Senhas sempre gravadas protegidas (hash). Substitui gestao_usuarios.php.
 */
require_once __DIR__ . '/app/nucleo.php';
ebd_require_nivel(['ADMIN']);
$u = eu();
$niveis = ['ADMIN' => 'Administrador geral', 'SEDE' => 'Secretaria da sede (vê tudo)', 'SECRETARIO' => 'Secretário(a) da congregação',
           'COORDENADOR' => 'Coordenador(a)', 'PROFESSOR' => 'Professor(a) — só a chamada da classe'];
$congs = db_all('SELECT id, nome_congregacao FROM congregacoes ORDER BY tipo = \'SEDE\' DESC, nome_congregacao');
$classes = db_all('SELECT c.id, c.nome_classe, g.nome_congregacao FROM classes c LEFT JOIN congregacoes g ON g.id=c.congregacao_id ORDER BY g.id, c.nome_classe');
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$novo = !empty($_GET['novo']);
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ebd_csrf_validar();
    $nome = mb_substr(trim(preg_replace('/\s+/', ' ', (string)($_POST['nome'] ?? ''))), 0, 100);
    $login = mb_strtolower(trim((string)($_POST['usuario'] ?? '')));
    $nivel = array_key_exists($_POST['nivel'] ?? '', $niveis) ? $_POST['nivel'] : 'PROFESSOR';
    $cong = (int)($_POST['congregacao_id'] ?? 1);
    $classe = $nivel === 'PROFESSOR' ? (int)($_POST['classe_id'] ?? 0) : 0;
    $ativo = empty($_POST['ativo']) ? 0 : 1;
    $senha = (string)($_POST['senha'] ?? '');

    if (mb_strlen($nome) < 2) $erros[] = 'Informe o nome.';
    if (!preg_match('/^[a-z0-9._-]{3,50}$/', $login)) $erros[] = 'Usuário deve ter de 3 a 50 letras minúsculas, números, ponto, traço ou sublinhado (sem espaços).';
    if ($nivel === 'PROFESSOR' && !$classe) $erros[] = 'Escolha a classe do professor.';
    if (!$id && strlen($senha) < 6) $erros[] = 'A senha precisa ter pelo menos 6 caracteres.';
    if ($id && $senha !== '' && strlen($senha) < 6) $erros[] = 'A nova senha precisa ter pelo menos 6 caracteres.';
    if (db_val('SELECT id FROM usuarios WHERE LOWER(TRIM(usuario))=? AND id<>?', [$login, $id])) $erros[] = 'Já existe outro acesso com esse usuário.';
    if ($id === $u['id'] && ($nivel !== 'ADMIN' || !$ativo)) $erros[] = 'Você não pode tirar o seu próprio acesso de administrador.';

    if (!$erros) {
        if ($id) {
            db_q('UPDATE usuarios SET nome=?, usuario=?, nivel=?, congregacao_id=?, classe_id=?, ativo=? WHERE id=?', [$nome, $login, $nivel, $cong, $classe, $ativo, $id])->close();
            if ($senha !== '') db_q('UPDATE usuarios SET senha=?, senha_atualizada_em=NOW() WHERE id=?', [password_hash($senha, PASSWORD_DEFAULT), $id])->close();
            ebd_log('USUARIOS', 'EDITAR', "$login ($nivel)" . ($senha !== '' ? ' + nova senha' : ''));
            ebd_flash('Acesso de ' . $nome . ' atualizado' . ($senha !== '' ? ' com a nova senha.' : '.'));
        } else {
            db_q('INSERT INTO usuarios (nome, usuario, senha, nivel, congregacao_id, classe_id, ativo, senha_atualizada_em) VALUES (?,?,?,?,?,?,?,NOW())',
                [$nome, $login, password_hash($senha, PASSWORD_DEFAULT), $nivel, $cong, $classe, $ativo])->close();
            ebd_log('USUARIOS', 'CRIAR', "$login ($nivel)");
            ebd_flash('Acesso criado para ' . $nome . '. Usuário: ' . $login);
        }
        ebd_redirecionar('usuarios.php');
    }
    $novo = !$id;
}

$lista = db_all("SELECT us.*, g.nome_congregacao, c.nome_classe,
                   (us.senha NOT LIKE '\$2y\$%' AND us.senha NOT LIKE '\$argon%') AS senha_aberta
                 FROM usuarios us LEFT JOIN congregacoes g ON g.id=us.congregacao_id LEFT JOIN classes c ON c.id=us.classe_id
                 ORDER BY us.ativo DESC, FIELD(us.nivel,'ADMIN','SEDE','SECRETARIO','COORDENADOR','PROFESSOR'), us.nome");
$abertas = array_sum(array_column($lista, 'senha_aberta'));
$edit = $id ? db_one('SELECT * FROM usuarios WHERE id=?', [$id]) : null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') $edit = array_merge($edit ?? [], $_POST, ['usuario' => $login ?? '']);

ui_inicio('Usuários', ['body' => 'com-nav']);
ui_topo('Usuários e acessos', count($lista) . ' acesso(s)', 'inicio.php', ($edit || $novo) ? '' : '<a class="topo-acao" href="usuarios.php?novo=1">+ Novo acesso</a>');
?>
<main class="conteudo largo">
  <?= ebd_flash_mostrar() ?>
  <?php foreach ($erros as $er): ?><div class="faixa faixa-erro"><?= e($er) ?></div><?php endforeach; ?>

  <?php if ($edit || $novo): ?>
  <div class="colunas-2 ficha">
    <form method="post" class="cartao" autocomplete="off">
      <?= ebd_csrf_campo() ?><?php if ($id): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
      <h2 class="cartao-titulo"><?= $id ? 'Editar acesso' : 'Novo acesso' ?></h2>
      <div class="grade2">
        <label class="campo"><span>Nome *</span><input name="nome" required value="<?= e($edit['nome'] ?? '') ?>"></label>
        <label class="campo"><span>Usuário (para entrar) *</span><input name="usuario" required pattern="[a-z0-9._\-]{3,50}" autocapitalize="none" value="<?= e(trim($edit['usuario'] ?? '')) ?>"></label>
      </div>
      <label class="campo"><span>Perfil *</span><select name="nivel" id="nivel">
        <?php foreach ($niveis as $k => $r): ?><option value="<?= $k ?>" <?= ($edit['nivel'] ?? 'PROFESSOR') === $k ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select></label>
      <div class="grade2">
        <label class="campo"><span>Congregação</span><select name="congregacao_id">
          <?php foreach ($congs as $g): ?><option value="<?= (int)$g['id'] ?>" <?= (int)($edit['congregacao_id'] ?? 1) === (int)$g['id'] ? 'selected' : '' ?>><?= e($g['nome_congregacao']) ?></option><?php endforeach; ?></select></label>
        <label class="campo" id="campoClasse"><span>Classe (professor)</span><select name="classe_id"><option value="0">—</option>
          <?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($edit['classe_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nome_classe']) ?> · <?= e($c['nome_congregacao']) ?></option><?php endforeach; ?></select></label>
      </div>
      <label class="campo"><span><?= $id ? 'Nova senha (deixe em branco para manter)' : 'Senha *' ?></span>
        <div class="linha-form"><input name="senha" id="senha" type="text" minlength="6" autocomplete="new-password" style="flex:1" <?= $id ? '' : 'required' ?>>
          <button type="button" class="btn btn-claro btn-mini" id="gerar">Gerar</button></div></label>
      <div class="checks"><label><input type="checkbox" name="ativo" value="1" <?= ($edit['ativo'] ?? 1) ? 'checked' : '' ?>> Acesso ativo</label></div>
      <button class="btn btn-primario btn-bloco">Salvar</button>
      <a class="btn btn-texto btn-bloco" href="usuarios.php">Cancelar</a>
    </form>
    <aside class="ficha-lado"><section class="cartao dica-cartao"><h2 class="cartao-titulo">Dicas</h2><ul class="linhas-info">
      <li><span>Use <b>Gerar</b> para criar uma senha forte e passe para a pessoa.</span></li>
      <li><span>Professor só vê a chamada da própria classe, aos domingos.</span></li>
      <li><span>Secretário vê só a própria congregação; Sede e Admin veem tudo.</span></li>
      <li><span>Desative (em vez de apagar) quem saiu da função.</span></li></ul></section></aside>
  </div>
  <script>
  (function () {
    var n = document.getElementById('nivel'), c = document.getElementById('campoClasse');
    function ver() { c.style.opacity = n.value === 'PROFESSOR' ? 1 : .4; }
    n.addEventListener('change', ver); ver();
    document.getElementById('gerar').addEventListener('click', function () {
      var a = 'abcdefghjkmnpqrstuvwxyz23456789', s = '', r = new Uint32Array(8); crypto.getRandomValues(r);
      for (var i = 0; i < 8; i++) s += a[r[i] % a.length]; document.getElementById('senha').value = s;
    });
  })();
  </script>
  <?php else: ?>

  <?php if ($abertas): ?><div class="faixa faixa-alerta"><strong><?= $abertas ?> acesso(s)</strong> ainda com senha antiga sem proteção (ficam protegidas no próximo login da pessoa, ou defina uma nova senha aqui).</div><?php endif; ?>
  <section class="cartao">
    <div class="tabela-rolagem"><table class="tabela">
      <thead><tr><th>Nome</th><th>Usuário</th><th>Perfil</th><th>Congregação / classe</th><th>Último acesso</th><th>Situação</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($lista as $x): ?>
        <tr class="<?= $x['ativo'] ? '' : 'linha-apagada' ?>"><td><strong><?= e($x['nome']) ?></strong></td><td><code><?= e(trim($x['usuario'])) ?></code></td>
          <td><?= e(ucfirst(mb_strtolower($x['nivel']))) ?></td>
          <td><?= e($x['nome_congregacao'] ?? '—') ?><?= $x['nome_classe'] ? '<small>' . e($x['nome_classe']) . '</small>' : '' ?></td>
          <td><?= $x['ultimo_login'] ? e(date('d/m/Y H:i', strtotime($x['ultimo_login']))) : '<span class="m-n">nunca</span>' ?></td>
          <td><span class="selo <?= $x['ativo'] ? 'selo-ok' : 'selo-sem' ?>"><?= $x['ativo'] ? 'Ativo' : 'Desativado' ?></span>
            <?= $x['senha_aberta'] ? '<span class="selo selo-pend">senha sem proteção</span>' : '' ?></td>
          <td><a class="btn btn-claro btn-mini" href="usuarios.php?id=<?= (int)$x['id'] ?>">Editar</a></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
  </section>
  <?php $tent = db_all("SELECT usuario, ip, criado_em FROM ebd_login_tentativas WHERE sucesso=0 AND criado_em > NOW() - INTERVAL 7 DAY ORDER BY id DESC LIMIT 15"); ?>
  <section class="cartao"><h2 class="cartao-titulo">Tentativas de login erradas (7 dias)</h2>
    <?php if (!$tent): ?><p class="sub">Nenhuma.</p><?php endif; ?>
    <ul class="linhas-info"><?php foreach ($tent as $t): ?><li><span><code><?= e($t['usuario']) ?></code> <small>· <?= e($t['ip']) ?></small></span><b><?= e(date('d/m H:i', strtotime($t['criado_em']))) ?></b></li><?php endforeach; ?></ul>
  </section>
  <?php endif; ?>
</main>
<?php ui_nav('usuarios'); ui_fim(); ?>
