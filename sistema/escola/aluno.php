<?php
/**
 * ALUNOS - lista, cadastro e edição (out/2026)
 *   aluno.php            -> lista com busca
 *   aluno.php?novo=1     -> cadastro (já matricula no trimestre escolhido)
 *   aluno.php?id=123     -> ficha do aluno (editar, frequência, turmas)
 */
require_once __DIR__ . '/app/nucleo.php';
require_once __DIR__ . '/app/integracao_igreja.php'; ig_gancho_aluno(); // integração com o cadastro da igreja
ebd_exigir_equipe();
$u = eu();
$classes = ebd_classes_visiveis();
$idsPermitidos = array_map(fn($c) => (int)$c['id'], $classes);
$classePorId = []; foreach ($classes as $c) $classePorId[(int)$c['id']] = $c;
[$anoA, $triA] = ebd_trimestre_atual();

function campo_txt(string $k, int $max = 180): string { return mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max); }
function iniciais(string $n): string { return mb_strtoupper(implode('', array_map(fn($x) => mb_substr($x, 0, 1), array_slice(preg_split('/\s+/', trim($n)), 0, 2)))); }
function so_digitos_tel(string $t): string { return mb_substr(preg_replace('/[^0-9()+\- ]/', '', $t), 0, 30); }

$id   = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$novo = !$id && (!empty($_GET['novo']) || ($_POST['acao'] ?? '') === 'criar');
$aluno = null;
if ($id) {
    $aluno = db_one('SELECT * FROM alunos WHERE id=?', [$id]);
    if (!$aluno || !ebd_pode_congregacao((int)($aluno['congregacao_id'] ?: 1))) {
        ebd_flash('Aluno não encontrado.', 'erro'); ebd_redirecionar('aluno.php');
    }
}

/* ------------------------------ Salvar ------------------------------ */
$erros = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ebd_csrf_validar();
    $acao = (string)($_POST['acao'] ?? '');
    $dados = [
        'nome_aluno'             => mb_strtoupper(preg_replace('/\s+/', ' ', campo_txt('nome_aluno', 100))),
        'sexo'                   => in_array($_POST['sexo'] ?? '', ['M', 'F'], true) ? $_POST['sexo'] : 'NAO_INFORMADO',
        'data_nascimento'        => ebd_data_valida($_POST['data_nascimento'] ?? '') ? $_POST['data_nascimento'] : null,
        'whatsapp'               => so_digitos_tel(campo_txt('whatsapp', 30)),
        'telefone'               => so_digitos_tel(campo_txt('telefone', 30)),
        'endereco'               => campo_txt('endereco', 180),
        'bairro'                 => campo_txt('bairro', 100),
        'cidade'                 => campo_txt('cidade', 100),
        'membro'                 => empty($_POST['membro']) ? 0 : 1,
        'batizado'               => empty($_POST['batizado']) ? 0 : 1,
        'novo_convertido'        => empty($_POST['novo_convertido']) ? 0 : 1,
        'observacoes_secretaria' => campo_txt('observacoes_secretaria', 2000),
    ];
    if (mb_strlen($dados['nome_aluno']) < 3) $erros[] = 'Informe o nome completo.';
    if ($dados['data_nascimento'] && $dados['data_nascimento'] > ebd_hoje()) $erros[] = 'Data de nascimento no futuro.';

    if ($acao === 'criar') {
        $classeId = (int)($_POST['classe_id'] ?? 0);
        [$anoM, $triM] = array_map('intval', explode('-', (string)($_POST['trimestre'] ?? "$anoA-$triA")) + [1 => $triA]);
        [$anoPx, $triPx] = ebd_trimestre_vizinho($anoA, $triA, 1);
        if (!in_array("$anoM-$triM", ["$anoA-$triA", "$anoPx-$triPx"], true)) { $anoM = $anoA; $triM = $triA; }
        if (!in_array($classeId, $idsPermitidos, true)) $erros[] = 'Escolha a classe.';
        if (!$erros && empty($_POST['confirmar_duplicado'])) {
            $dup = db_one('SELECT id, nome_aluno, status FROM alunos WHERE UPPER(TRIM(nome_aluno))=? LIMIT 1', [$dados['nome_aluno']]);
            if ($dup) $erros[] = 'DUPLICADO:' . $dup['id'];
        }
        if (!$erros) {
            $congId = (int)($classePorId[$classeId]['congregacao_id'] ?: 1);
            $conn->begin_transaction();
            try {
                db_q("INSERT INTO alunos (nome_aluno, classe_id, congregacao_id, status, sexo, data_nascimento, whatsapp, telefone, endereco, bairro, cidade,
                        membro, batizado, novo_convertido, observacoes_secretaria) VALUES (?,?,?,'ATIVO',?,?,?,?,?,?,?,?,?,?,?)",
                    [$dados['nome_aluno'], $classeId, $congId, $dados['sexo'], $dados['data_nascimento'], $dados['whatsapp'], $dados['telefone'],
                     $dados['endereco'], $dados['bairro'], $dados['cidade'], $dados['membro'], $dados['batizado'], $dados['novo_convertido'],
                     $dados['observacoes_secretaria']])->close();
                $novoId = (int)$conn->insert_id;
                db_q('UPDATE alunos SET codigo_ebd=? WHERE id=?', [sprintf('EBD-%d-%05d', (int)date('Y'), $novoId), $novoId])->close();
                db_q("INSERT INTO matriculas_trimestrais (aluno_id, classe_id, ano, trimestre, status) VALUES (?,?,?,?,'MATRICULADO')
                      ON DUPLICATE KEY UPDATE status='MATRICULADO'", [$novoId, $classeId, $anoM, $triM])->close();
                $conn->commit();
                ebd_log('ALUNOS', 'CADASTRO', $dados['nome_aluno'] . " em {$classePorId[$classeId]['nome_classe']} ({$triM}º/{$anoM})", $congId);
                ebd_flash($dados['nome_aluno'] . ' cadastrado(a) e matriculado(a) em ' . $classePorId[$classeId]['nome_classe'] . '.');
                ebd_redirecionar(!empty($_POST['outro']) ? 'aluno.php?novo=1&classe=' . $classeId . '&ano=' . $anoM . '&tri=' . $triM : 'aluno.php?id=' . $novoId);
            } catch (Throwable $e) { $conn->rollback(); $erros[] = 'Erro ao salvar: ' . $e->getMessage(); }
        }
    }

    if ($acao === 'salvar' && $aluno) {
        $status = ($_POST['status'] ?? 'ATIVO') === 'INATIVO' ? 'INATIVO' : 'ATIVO';
        if (!$erros) {
            db_q('UPDATE alunos SET nome_aluno=?, sexo=?, data_nascimento=?, whatsapp=?, telefone=?, endereco=?, bairro=?, cidade=?,
                    membro=?, batizado=?, novo_convertido=?, observacoes_secretaria=?, status=? WHERE id=?',
                [$dados['nome_aluno'], $dados['sexo'], $dados['data_nascimento'], $dados['whatsapp'], $dados['telefone'], $dados['endereco'],
                 $dados['bairro'], $dados['cidade'], $dados['membro'], $dados['batizado'], $dados['novo_convertido'],
                 $dados['observacoes_secretaria'], $status, $id])->close();
            ebd_log('ALUNOS', 'EDICAO', $dados['nome_aluno'] . ($status !== $aluno['status'] ? " (status: $status)" : ''), (int)$aluno['congregacao_id']);
            ebd_flash('Cadastro atualizado.');
            ebd_redirecionar('aluno.php?id=' . $id);
        }
    }
}

/* ------------------------------ Ficha / formulário ------------------------------ */
if ($novo || $aluno) {
    $v = $aluno ?: [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') $v = array_merge($v, $_POST);
    $duplicado = null;
    foreach ($erros as $i => $er) if (str_starts_with($er, 'DUPLICADO:')) { $duplicado = db_one('SELECT id, nome_aluno, status FROM alunos WHERE id=?', [(int)substr($er, 10)]); unset($erros[$i]); }
    $classeSel = (int)($v['classe_id'] ?? $_GET['classe'] ?? 0);
    $triSel = (string)($_POST['trimestre'] ?? (isset($_GET['ano'], $_GET['tri']) ? (int)$_GET['ano'] . '-' . (int)$_GET['tri'] : "$anoA-$triA"));
    [$anoP, $triP] = ebd_trimestre_vizinho($anoA, $triA, 1);

    if ($aluno) {
        $freq = db_one("SELECT COUNT(*) aulas, COALESCE(SUM(presente=1),0) pres, MAX(CASE WHEN presente=1 THEN data_aula END) ultima
                        FROM registros_presenca WHERE aluno_id=? AND YEAR(data_aula)=?", [$id, $anoA]);
        $turmas = db_all('SELECT m.ano, m.trimestre, c.nome_classe FROM matriculas_trimestrais m LEFT JOIN classes c ON c.id=m.classe_id
                          WHERE m.aluno_id=? ORDER BY m.ano DESC, m.trimestre DESC LIMIT 8', [$id]);
    }

    ui_inicio($aluno ? $aluno['nome_aluno'] : 'Novo aluno', ['body' => 'com-nav']);
    ui_topo($aluno ? $aluno['nome_aluno'] : 'Novo aluno', $aluno ? ($aluno['codigo_ebd'] ?: 'Ficha do aluno') : 'Cadastro e matrícula', $aluno ? 'aluno.php' : 'inicio.php');
    ?>
    <main class="conteudo">
      <?= ebd_flash_mostrar() ?>
      <?php foreach ($erros as $er): ?><div class="faixa faixa-erro"><?= e($er) ?></div><?php endforeach; ?>
      <?php if ($duplicado): ?>
        <div class="faixa faixa-alerta">Já existe <strong><?= e($duplicado['nome_aluno']) ?></strong> cadastrado<?= $duplicado['status'] !== 'ATIVO' ? ' (inativo)' : '' ?>.
          <a href="aluno.php?id=<?= (int)$duplicado['id'] ?>">Abrir a ficha existente</a> ou confirme abaixo que é outra pessoa.</div>
      <?php endif; ?>

      <div class="colunas-2 ficha">
      <form method="post" class="cartao" autocomplete="off">
        <?= ebd_csrf_campo() ?>
        <input type="hidden" name="acao" value="<?= $aluno ? 'salvar' : 'criar' ?>">
        <?php if ($aluno): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
        <?php if ($duplicado): ?><input type="hidden" name="confirmar_duplicado" value="1"><?php endif; ?>

        <label class="campo"><span>Nome completo *</span>
          <input name="nome_aluno" required minlength="3" maxlength="100" value="<?= e($v['nome_aluno'] ?? '') ?>" autocapitalize="characters"></label>

        <?php if (!$aluno): ?>
        <div class="grade2">
          <label class="campo"><span>Classe *</span>
            <select name="classe_id" required><option value="">Escolha…</option>
              <?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $classeSel ? 'selected' : '' ?>><?= e($c['nome_classe']) ?></option><?php endforeach; ?>
            </select></label>
          <label class="campo"><span>Matricular no</span>
            <select name="trimestre">
              <option value="<?= "$anoA-$triA" ?>" <?= $triSel === "$anoA-$triA" ? 'selected' : '' ?>><?= $triA ?>º tri/<?= $anoA ?> (atual)</option>
              <option value="<?= "$anoP-$triP" ?>" <?= $triSel === "$anoP-$triP" ? 'selected' : '' ?>><?= $triP ?>º tri/<?= $anoP ?> (próximo)</option>
            </select></label>
        </div>
        <?php endif; ?>

        <div class="grade2">
          <label class="campo"><span>Nascimento</span><input type="date" name="data_nascimento" max="<?= ebd_hoje() ?>" value="<?= e($v['data_nascimento'] ?? '') ?>"></label>
          <label class="campo"><span>Sexo</span>
            <select name="sexo"><option value="">—</option>
              <option value="F" <?= ($v['sexo'] ?? '') === 'F' ? 'selected' : '' ?>>Feminino</option>
              <option value="M" <?= ($v['sexo'] ?? '') === 'M' ? 'selected' : '' ?>>Masculino</option></select></label>
        </div>
        <div class="grade2">
          <label class="campo"><span>WhatsApp</span><input type="tel" inputmode="tel" name="whatsapp" placeholder="(89) 9 9999-9999" value="<?= e($v['whatsapp'] ?? '') ?>"></label>
          <label class="campo"><span>Outro telefone</span><input type="tel" inputmode="tel" name="telefone" value="<?= e($v['telefone'] ?? '') ?>"></label>
        </div>
        <details class="mais-campos" <?= ($v['endereco'] ?? '') || ($v['observacoes_secretaria'] ?? '') ? 'open' : '' ?>>
          <summary>Endereço, vida cristã e observações</summary>
          <label class="campo"><span>Endereço</span><input name="endereco" value="<?= e($v['endereco'] ?? '') ?>"></label>
          <div class="grade2">
            <label class="campo"><span>Bairro</span><input name="bairro" value="<?= e($v['bairro'] ?? '') ?>"></label>
            <label class="campo"><span>Cidade</span><input name="cidade" value="<?= e($v['cidade'] ?? '@@CIDADE_MAI@@') ?>"></label>
          </div>
          <div class="checks">
            <label><input type="checkbox" name="membro" value="1" <?= !empty($v['membro']) ? 'checked' : '' ?>> Membro</label>
            <label><input type="checkbox" name="batizado" value="1" <?= !empty($v['batizado']) ? 'checked' : '' ?>> Batizado(a)</label>
            <label><input type="checkbox" name="novo_convertido" value="1" <?= !empty($v['novo_convertido']) ? 'checked' : '' ?>> Novo convertido</label>
          </div>
          <label class="campo"><span>Observações da secretaria</span><textarea name="observacoes_secretaria" rows="3"><?= e($v['observacoes_secretaria'] ?? '') ?></textarea></label>
        </details>

        <?php if ($aluno): ?>
        <label class="campo"><span>Situação</span>
          <select name="status"><option value="ATIVO">Ativo</option><option value="INATIVO" <?= ($v['status'] ?? '') === 'INATIVO' ? 'selected' : '' ?>>Inativo (não aparece em novas turmas)</option></select></label>
        <button class="btn btn-primario btn-bloco">Salvar alterações</button>
        <?php else: ?>
        <button class="btn btn-primario btn-bloco">Cadastrar e matricular</button>
        <button class="btn btn-claro btn-bloco" name="outro" value="1" style="margin-top:8px">Cadastrar e adicionar outro</button>
        <?php endif; ?>
      </form>

      <aside class="ficha-lado">
      <?php if ($aluno):
          $turmaAtual = null;
          foreach ($turmas as $t) if ((int)$t['ano'] === $anoA && (int)$t['trimestre'] === $triA) $turmaAtual = $t['nome_classe'];
          $zap = preg_replace('/\D/', '', (string)$aluno['whatsapp']);
          if ($zap && strlen($zap) <= 11) $zap = '55' . $zap; ?>
        <section class="cartao perfil">
          <span class="avatar avatar-g"><?= e(iniciais($aluno['nome_aluno'])) ?></span>
          <div><strong><?= e($aluno['nome_aluno']) ?></strong>
            <small><?= $turmaAtual ? e($turmaAtual) . ' · ' . $triA . 'º tri' : 'Sem turma no trimestre' ?></small>
            <span class="selo <?= $aluno['status'] === 'ATIVO' ? 'selo-ok' : 'selo-sem' ?>"><?= $aluno['status'] === 'ATIVO' ? 'Ativo' : 'Inativo' ?></span></div>
          <?php if ($zap): ?><a class="btn btn-zap btn-bloco" href="https://wa.me/<?= e($zap) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
        </section>
        <section class="numeros cartao">
          <div><b><?= (int)$freq['pres'] ?></b><span>presenças em <?= $anoA ?></span></div>
          <div><b><?= $freq['aulas'] ? round($freq['pres'] / $freq['aulas'] * 100) : 0 ?>%</b><span>frequência</span></div>
          <div><b><?= $freq['ultima'] ? e(date('d/m', strtotime($freq['ultima']))) : '—' ?></b><span>última presença</span></div>
        </section>
        <?php $fam = db_one('SELECT f.id, f.nome_familia FROM ebd_familia_membros m JOIN ebd_familias f ON f.id=m.familia_id WHERE m.aluno_id=?', [$id]); ?>
        <section class="cartao">
          <h2 class="cartao-titulo">Família</h2>
          <?php if ($fam): ?><a class="btn btn-claro btn-bloco" href="familias.php?id=<?= (int)$fam['id'] ?>">Família <?= e($fam['nome_familia']) ?></a>
          <?php else: ?><p class="sub">Não está em nenhuma família.</p><a class="btn btn-texto btn-bloco" href="familias.php">Cadastrar em Famílias</a><?php endif; ?>
        </section>
        <section class="cartao">
          <h2 class="cartao-titulo">Turmas</h2>
          <?php if (!$turmas): ?><p class="sub">Sem matrículas.</p><?php endif; ?>
          <ul class="linhas-info">
            <?php foreach ($turmas as $t): ?><li><span><?= (int)$t['trimestre'] ?>º tri/<?= (int)$t['ano'] ?></span><b><?= e($t['nome_classe'] ?? '?') ?></b></li><?php endforeach; ?>
          </ul>
          <a class="btn btn-claro btn-bloco" href="turmas.php">Mudar de classe em Turmas</a>
        </section>
      <?php else: ?>
        <section class="cartao dica-cartao">
          <h2 class="cartao-titulo">Como funciona</h2>
          <ul class="linhas-info">
            <li><span>O aluno já entra matriculado na classe escolhida.</span></li>
            <li><span>Perto da virada, escolha o <b>próximo trimestre</b>.</span></li>
            <li><span>Se o nome já existir, o sistema avisa antes de duplicar.</span></li>
            <li><span>Só o nome e a classe são obrigatórios.</span></li>
          </ul>
        </section>
      <?php endif; ?>
      </aside>
      </div>
    </main>
    <?php
    ui_nav('alunos'); ui_fim(); exit;
}

/* ------------------------------ Lista ------------------------------ */
$q = trim((string)($_GET['q'] ?? ''));
$st = ($_GET['st'] ?? 'ATIVO') === 'INATIVO' ? 'INATIVO' : 'ATIVO';
$params = [$anoA, $triA, $st];
$filtro = '';
if (!eu_geral()) { $filtro .= ' AND a.congregacao_id=?'; $params[] = $u['congregacao_id']; }
if ($q !== '') { $filtro .= ' AND a.nome_aluno LIKE ?'; $params[] = '%' . $q . '%'; }
$lista = db_all("SELECT a.id, a.nome_aluno, a.whatsapp, a.data_nascimento, MAX(c.nome_classe) AS turma
    FROM alunos a
    LEFT JOIN matriculas_trimestrais m ON m.aluno_id=a.id AND m.ano=? AND m.trimestre=?
    LEFT JOIN classes c ON c.id=m.classe_id
    WHERE a.status=? $filtro GROUP BY a.id, a.nome_aluno, a.whatsapp, a.data_nascimento ORDER BY a.nome_aluno LIMIT 400", $params);

ui_inicio('Alunos', ['body' => 'com-nav']);
ui_topo('Alunos', count($lista) . ' ' . ($st === 'ATIVO' ? 'ativo(s)' : 'inativo(s)') . ' · turma do ' . $triA . 'º tri', 'inicio.php',
    '<a class="topo-acao" href="aluno.php?novo=1">+ Novo</a>');
?>
<main class="conteudo">
  <?= ebd_flash_mostrar() ?>
  <form class="lista-cab" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar pelo nome…" autocomplete="off">
    <select name="st" onchange="this.form.submit()" aria-label="Situação" class="sel-mini">
      <option value="ATIVO">Ativos</option><option value="INATIVO" <?= $st === 'INATIVO' ? 'selected' : '' ?>>Inativos</option></select>
  </form>
  <ul class="lista-pessoas cartao grade-cartoes">
    <?php if (!$lista): ?><li class="sub">Nenhum aluno encontrado.</li><?php endif; ?>
    <?php foreach ($lista as $a): ?>
      <li><a class="lp-link" href="aluno.php?id=<?= (int)$a['id'] ?>">
        <span class="avatar"><?= e(iniciais($a['nome_aluno'])) ?></span>
        <span class="lp-nome"><?= e($a['nome_aluno']) ?><small><?= $a['turma'] ? e($a['turma']) : 'sem turma no trimestre' ?></small></span>
        <span class="lp-seta">›</span></a></li>
    <?php endforeach; ?>
  </ul>
</main>
<?php ui_nav('alunos'); ui_fim(); ?>
