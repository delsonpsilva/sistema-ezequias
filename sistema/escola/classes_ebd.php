<?php
/**
 * CLASSES E PROFESSORES - out/2026
 * Criar/renomear classes (com segurança: só apaga classe sem nenhum histórico)
 * e manter o cadastro de professores de cada classe.
 */
require_once __DIR__ . '/app/nucleo.php';
ebd_exigir_equipe();
$u = eu();
$podeEditar = in_array($u['nivel'], ['ADMIN', 'SEDE', 'SECRETARIO'], true);
$aba = in_array($_GET['aba'] ?? '', ['professores', 'congregacoes'], true) ? $_GET['aba'] : 'classes';
if ($aba === 'congregacoes' && $u['nivel'] !== 'ADMIN') $aba = 'classes';
$congs = eu_geral() ? db_all("SELECT id, nome_congregacao FROM congregacoes ORDER BY tipo='SEDE' DESC, nome_congregacao")
                    : db_all('SELECT id, nome_congregacao FROM congregacoes WHERE id=?', [$u['congregacao_id']]);
$congIds = array_map(fn($g) => (int)$g['id'], $congs);
[$anoA, $triA] = ebd_trimestre_atual();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ebd_csrf_validar();
    $acao = (string)($_POST['acao'] ?? '');
    try {
        if (!$podeEditar) throw new RuntimeException('Seu perfil não pode alterar cadastros.');
        if ($acao === 'salvar_classe') {
            $id = (int)($_POST['id'] ?? 0);
            $nome = mb_strtoupper(mb_substr(trim(preg_replace('/\s+/', ' ', (string)($_POST['nome_classe'] ?? ''))), 0, 50));
            $cong = (int)($_POST['congregacao_id'] ?? 0);
            if (mb_strlen($nome) < 2) throw new RuntimeException('Informe o nome da classe.');
            if (!in_array($cong, $congIds, true)) throw new RuntimeException('Congregação não permitida.');
            if (db_val('SELECT id FROM classes WHERE UPPER(nome_classe)=? AND congregacao_id=? AND id<>?', [$nome, $cong, $id])) throw new RuntimeException('Já existe uma classe com esse nome nesta congregação.');
            if ($id) {
                $c = db_one('SELECT * FROM classes WHERE id=?', [$id]);
                if (!$c || !in_array((int)$c['congregacao_id'], $congIds, true)) throw new RuntimeException('Classe não permitida.');
                db_q('UPDATE classes SET nome_classe=?, congregacao_id=? WHERE id=?', [$nome, $cong, $id])->close();
                ebd_log('CLASSES', 'EDITAR', "{$c['nome_classe']} -> $nome");
            } else {
                db_q('INSERT INTO classes (nome_classe, congregacao_id) VALUES (?,?)', [$nome, $cong])->close();
                ebd_log('CLASSES', 'CRIAR', $nome);
            }
            ebd_flash('Classe ' . $nome . ' salva.');
        } elseif ($acao === 'excluir_classe') {
            $id = (int)($_POST['id'] ?? 0);
            $c = db_one('SELECT * FROM classes WHERE id=?', [$id]);
            if (!$c || !in_array((int)$c['congregacao_id'], $congIds, true)) throw new RuntimeException('Classe não permitida.');
            $uso = (int)db_val('SELECT (SELECT COUNT(*) FROM registros_presenca WHERE classe_id=?) + (SELECT COUNT(*) FROM matriculas_trimestrais WHERE classe_id=?) + (SELECT COUNT(*) FROM resumo_classe WHERE classe_id=?)', [$id, $id, $id], 0);
            if ($uso) throw new RuntimeException('Esta classe tem histórico (chamadas ou matrículas) e não pode ser apagada. Ela fica guardada para os relatórios.');
            db_q('DELETE FROM classes WHERE id=?', [$id])->close();
            ebd_log('CLASSES', 'EXCLUIR', $c['nome_classe']);
            ebd_flash('Classe ' . $c['nome_classe'] . ' apagada.');
        } elseif ($acao === 'salvar_cong') {
            if ($u['nivel'] !== 'ADMIN') throw new RuntimeException('Só o administrador cadastra congregações.');
            $id = (int)($_POST['id'] ?? 0);
            $nome = mb_strtoupper(mb_substr(trim(preg_replace('/\s+/', ' ', (string)($_POST['nome_congregacao'] ?? ''))), 0, 100));
            if (mb_strlen($nome) < 2) throw new RuntimeException('Informe o nome da congregação.');
            $campos = [mb_substr(trim((string)($_POST['dirigente'] ?? '')), 0, 100), mb_substr(trim((string)($_POST['coordenador'] ?? '')), 0, 100), mb_substr(trim((string)($_POST['cidade'] ?? '')), 0, 100)];
            $tipoC = ($_POST['tipo'] ?? '') === 'SEDE' ? 'SEDE' : 'CONGREGACAO';
            if ($id) db_q('UPDATE congregacoes SET nome_congregacao=?, dirigente=?, coordenador=?, cidade=?, tipo=? WHERE id=?', array_merge([$nome], $campos, [$tipoC, $id]))->close();
            else db_q('INSERT INTO congregacoes (nome_congregacao, dirigente, coordenador, cidade, tipo) VALUES (?,?,?,?,?)', array_merge([$nome], $campos, [$tipoC]))->close();
            ebd_log('CONGREGACOES', $id ? 'EDITAR' : 'CRIAR', $nome);
            ebd_flash('Congregação ' . $nome . ' salva.');
        } elseif ($acao === 'salvar_professor') {
            $id = (int)($_POST['id'] ?? 0);
            $nome = mb_strtoupper(mb_substr(trim(preg_replace('/\s+/', ' ', (string)($_POST['nome_professor'] ?? ''))), 0, 100));
            $classe = (int)($_POST['classe_id'] ?? 0);
            $cl = db_one('SELECT congregacao_id FROM classes WHERE id=?', [$classe]);
            if (mb_strlen($nome) < 3) throw new RuntimeException('Informe o nome do professor.');
            if (!$cl || !in_array((int)$cl['congregacao_id'], $congIds, true)) throw new RuntimeException('Escolha a classe.');
            $zap = mb_substr(preg_replace('/[^0-9()+\- ]/', '', (string)($_POST['whatsapp'] ?? '')), 0, 30);
            $nasc = ebd_data_valida($_POST['data_nascimento'] ?? '') ? $_POST['data_nascimento'] : null;
            $st = ($_POST['status'] ?? 'ATIVO') === 'INATIVO' ? 'INATIVO' : 'ATIVO';
            if ($id) db_q('UPDATE professores SET nome_professor=?, classe_id=?, congregacao_id=?, whatsapp=?, data_nascimento=?, status=? WHERE id=?', [$nome, $classe, (int)$cl['congregacao_id'], $zap, $nasc, $st, $id])->close();
            else db_q('INSERT INTO professores (nome_professor, classe_id, congregacao_id, whatsapp, data_nascimento, status) VALUES (?,?,?,?,?,?)', [$nome, $classe, (int)$cl['congregacao_id'], $zap, $nasc, $st])->close();
            ebd_log('PROFESSORES', $id ? 'EDITAR' : 'CRIAR', $nome);
            ebd_flash('Professor(a) ' . $nome . ' salvo(a).');
        }
    } catch (Throwable $e) { ebd_flash($e->getMessage(), 'erro'); }
    ebd_redirecionar('classes_ebd.php?aba=' . $aba);
}

$inC = implode(',', $congIds ?: [0]);
$classes = db_all("SELECT c.id, c.nome_classe, c.congregacao_id, g.nome_congregacao,
    (SELECT COUNT(*) FROM matriculas_trimestrais m WHERE m.classe_id=c.id AND m.ano=? AND m.trimestre=?) AS mat,
    (SELECT MAX(data_aula) FROM resumo_classe r WHERE r.classe_id=c.id) AS ultima,
    (SELECT GROUP_CONCAT(p.nome_professor ORDER BY p.nome_professor SEPARATOR ', ') FROM professores p WHERE p.classe_id=c.id AND p.status='ATIVO') AS profs
    FROM classes c LEFT JOIN congregacoes g ON g.id=c.congregacao_id WHERE c.congregacao_id IN ($inC)
    ORDER BY g.id, c.nome_classe", [$anoA, $triA]);
$professores = db_all("SELECT p.*, c.nome_classe FROM professores p LEFT JOIN classes c ON c.id=p.classe_id
    WHERE p.congregacao_id IN ($inC) ORDER BY p.status, c.nome_classe, p.nome_professor");
$editC = isset($_GET['classe']) ? db_one('SELECT * FROM classes WHERE id=?', [(int)$_GET['classe']]) : null;
$editP = isset($_GET['prof']) ? db_one('SELECT * FROM professores WHERE id=?', [(int)$_GET['prof']]) : null;

ui_inicio('Classes e professores', ['body' => 'com-nav']);
ui_topo('Classes e professores', count($classes) . ' classe(s) · ' . count(array_filter($professores, fn($p) => $p['status'] === 'ATIVO')) . ' professor(es)', 'inicio.php');
?>
<main class="conteudo largo">
  <?= ebd_flash_mostrar() ?>
  <nav class="abas" role="tablist">
    <a href="classes_ebd.php" <?= $aba === 'classes' ? 'aria-selected="true"' : '' ?>>Classes</a>
    <a href="classes_ebd.php?aba=professores" <?= $aba === 'professores' ? 'aria-selected="true"' : '' ?>>Professores</a>
    <?php if ($u['nivel'] === 'ADMIN'): ?><a href="classes_ebd.php?aba=congregacoes" <?= $aba === 'congregacoes' ? 'aria-selected="true"' : '' ?>>Congregações</a><?php endif; ?>
  </nav>

  <div class="colunas-2">
  <?php if ($aba === 'classes'): ?>
    <section class="cartao">
      <div class="tabela-rolagem"><table class="tabela">
        <thead><tr><th>Classe</th><th>Matriculados (<?= $triA ?>º tri)</th><th>Professores</th><th>Última aula</th><th></th></tr></thead>
        <tbody><?php foreach ($classes as $c): ?>
          <tr><td><strong><?= e($c['nome_classe']) ?></strong><small><?= e($c['nome_congregacao']) ?></small></td>
            <td><a href="turmas.php?classe=<?= (int)$c['id'] ?>"><?= (int)$c['mat'] ?></a></td>
            <td><?= e($c['profs'] ?: '—') ?></td>
            <td><?= $c['ultima'] ? e(ebd_data_br($c['ultima'])) : '<span class="m-n">nunca</span>' ?></td>
            <td class="acoes-linha"><?php if ($podeEditar): ?><a class="btn btn-claro btn-mini" href="classes_ebd.php?classe=<?= (int)$c['id'] ?>">Editar</a><?php endif; ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
    </section>
    <?php if ($podeEditar): ?>
    <aside>
      <form method="post" class="cartao"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="salvar_classe">
        <?php if ($editC): ?><input type="hidden" name="id" value="<?= (int)$editC['id'] ?>"><?php endif; ?>
        <h2 class="cartao-titulo"><?= $editC ? 'Editar classe' : 'Nova classe' ?></h2>
        <label class="campo"><span>Nome da classe</span><input name="nome_classe" required maxlength="50" value="<?= e($editC['nome_classe'] ?? '') ?>" placeholder="Ex.: JOVENS"></label>
        <label class="campo"><span>Congregação</span><select name="congregacao_id">
          <?php foreach ($congs as $g): ?><option value="<?= (int)$g['id'] ?>" <?= (int)($editC['congregacao_id'] ?? 0) === (int)$g['id'] ? 'selected' : '' ?>><?= e($g['nome_congregacao']) ?></option><?php endforeach; ?></select></label>
        <button class="btn btn-primario btn-bloco">Salvar classe</button>
        <?php if ($editC): ?><a class="btn btn-texto btn-bloco" href="classes_ebd.php">Cancelar</a><?php endif; ?>
      </form>
      <?php if ($editC): ?>
      <form method="post" class="cartao" onsubmit="return confirm('Apagar a classe <?= e($editC['nome_classe']) ?>? Só é possível se ela nunca teve chamadas nem matrículas.')">
        <?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="excluir_classe"><input type="hidden" name="id" value="<?= (int)$editC['id'] ?>">
        <p class="sub">Classes com histórico não podem ser apagadas, para não perder os relatórios.</p>
        <button class="btn btn-perigo btn-bloco">Apagar classe</button></form>
      <?php endif; ?>
    </aside>
    <?php endif; ?>

  <?php elseif ($aba === 'congregacoes'):
      $congsTodas = db_all("SELECT g.*, (SELECT COUNT(*) FROM classes c WHERE c.congregacao_id=g.id) AS n_classes,
                             (SELECT COUNT(*) FROM alunos a WHERE a.congregacao_id=g.id AND a.status='ATIVO') AS n_alunos
                           FROM congregacoes g ORDER BY g.tipo='SEDE' DESC, g.nome_congregacao");
      $editG = isset($_GET['cong']) ? db_one('SELECT * FROM congregacoes WHERE id=?', [(int)$_GET['cong']]) : null; ?>
    <section class="cartao">
      <div class="tabela-rolagem"><table class="tabela">
        <thead><tr><th>Congregação</th><th>Dirigente</th><th>Coordenador(a)</th><th>Classes</th><th>Alunos</th><th></th></tr></thead>
        <tbody><?php foreach ($congsTodas as $g): ?>
          <tr><td><strong><?= e($g['nome_congregacao']) ?></strong><small><?= $g['tipo'] === 'SEDE' ? 'Sede' : 'Congregação' ?><?= $g['cidade'] ? ' · ' . e($g['cidade']) : '' ?></small></td>
            <td><?= e($g['dirigente'] ?: '—') ?></td><td><?= e($g['coordenador'] ?: '—') ?></td><td><?= (int)$g['n_classes'] ?></td><td><?= (int)$g['n_alunos'] ?></td>
            <td class="acoes-linha"><a class="btn btn-claro btn-mini" href="classes_ebd.php?aba=congregacoes&cong=<?= (int)$g['id'] ?>">Editar</a></td></tr>
        <?php endforeach; ?></tbody></table></div>
    </section>
    <form method="post" class="cartao"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="salvar_cong">
      <?php if ($editG): ?><input type="hidden" name="id" value="<?= (int)$editG['id'] ?>"><?php endif; ?>
      <h2 class="cartao-titulo"><?= $editG ? 'Editar congregação' : 'Nova congregação' ?></h2>
      <label class="campo"><span>Nome</span><input name="nome_congregacao" required value="<?= e($editG['nome_congregacao'] ?? '') ?>"></label>
      <div class="grade2">
        <label class="campo"><span>Dirigente</span><input name="dirigente" value="<?= e($editG['dirigente'] ?? '') ?>"></label>
        <label class="campo"><span>Coordenador(a) da EBD</span><input name="coordenador" value="<?= e($editG['coordenador'] ?? '') ?>"></label>
      </div>
      <div class="grade2">
        <label class="campo"><span>Cidade</span><input name="cidade" value="<?= e($editG['cidade'] ?? '') ?>"></label>
        <label class="campo"><span>Tipo</span><select name="tipo"><option value="CONGREGACAO">Congregação</option><option value="SEDE" <?= ($editG['tipo'] ?? '') === 'SEDE' ? 'selected' : '' ?>>Sede</option></select></label>
      </div>
      <button class="btn btn-primario btn-bloco">Salvar</button>
      <?php if ($editG): ?><a class="btn btn-texto btn-bloco" href="classes_ebd.php?aba=congregacoes">Cancelar</a><?php endif; ?>
    </form>
  <?php else: ?>
    <section class="cartao">
      <div class="tabela-rolagem"><table class="tabela">
        <thead><tr><th>Professor(a)</th><th>Classe</th><th>WhatsApp</th><th>Situação</th><th></th></tr></thead>
        <tbody><?php foreach ($professores as $p): ?>
          <tr class="<?= $p['status'] === 'ATIVO' ? '' : 'linha-apagada' ?>"><td><strong><?= e($p['nome_professor']) ?></strong></td><td><?= e($p['nome_classe'] ?? '—') ?></td>
            <td><?= e($p['whatsapp'] ?: '—') ?></td><td><span class="selo <?= $p['status'] === 'ATIVO' ? 'selo-ok' : 'selo-sem' ?>"><?= $p['status'] === 'ATIVO' ? 'Ativo' : 'Inativo' ?></span></td>
            <td class="acoes-linha"><?php if ($podeEditar): ?><a class="btn btn-claro btn-mini" href="classes_ebd.php?aba=professores&prof=<?= (int)$p['id'] ?>">Editar</a><?php endif; ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
    </section>
    <?php if ($podeEditar): ?>
    <form method="post" class="cartao"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="salvar_professor">
      <?php if ($editP): ?><input type="hidden" name="id" value="<?= (int)$editP['id'] ?>"><?php endif; ?>
      <h2 class="cartao-titulo"><?= $editP ? 'Editar professor(a)' : 'Novo professor(a)' ?></h2>
      <label class="campo"><span>Nome</span><input name="nome_professor" required value="<?= e($editP['nome_professor'] ?? '') ?>"></label>
      <label class="campo"><span>Classe</span><select name="classe_id" required><option value="">Escolha…</option>
        <?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($editP['classe_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nome_classe']) ?></option><?php endforeach; ?></select></label>
      <div class="grade2">
        <label class="campo"><span>WhatsApp</span><input type="tel" name="whatsapp" value="<?= e($editP['whatsapp'] ?? '') ?>"></label>
        <label class="campo"><span>Nascimento</span><input type="date" name="data_nascimento" value="<?= e($editP['data_nascimento'] ?? '') ?>"></label>
      </div>
      <label class="campo"><span>Situação</span><select name="status"><option value="ATIVO">Ativo</option><option value="INATIVO" <?= ($editP['status'] ?? '') === 'INATIVO' ? 'selected' : '' ?>>Inativo</option></select></label>
      <button class="btn btn-primario btn-bloco">Salvar</button>
      <?php if ($editP): ?><a class="btn btn-texto btn-bloco" href="classes_ebd.php?aba=professores">Cancelar</a><?php endif; ?>
      <p class="sub">O acesso ao sistema (usuário e senha) é criado em Usuários.</p>
    </form>
    <?php endif; ?>
  <?php endif; ?>
  </div>
</main>
<?php ui_nav('classes'); ui_fim(); ?>
