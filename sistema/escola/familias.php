<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/**
 * FAMÍLIAS (out/2026) - agrupa alunos da mesma família para o
 * certificado "Família Presente" e para acompanhamento.
 * Sugere famílias pelos sobrenomes, para agilizar o cadastro.
 */
require_once __DIR__ . '/app/frequencia.php';
ebd_exigir_equipe();
$u = eu();
$congPadrao = $u['congregacao_id'] ?: 1;
$escopoF = eu_geral() ? '' : ' AND f.congregacao_id=' . (int)$u['congregacao_id'];
$escopoA = eu_geral() ? '' : ' AND a.congregacao_id=' . (int)$u['congregacao_id'];

function familia_permitida(int $id): ?array {
    $f = db_one('SELECT * FROM ebd_familias WHERE id=?', [$id]);
    return $f && ebd_pode_congregacao((int)$f['congregacao_id']) ? $f : null;
}
function nome_familia_limpo(string $n): string {
    $n = mb_strtoupper(trim(preg_replace('/\s+/', ' ', $n)));
    return mb_substr(preg_replace('/^FAM[IÍ]LIA\s+/u', '', $n), 0, 80);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ebd_csrf_validar();
    $acao = (string)($_POST['acao'] ?? '');
    try {
        if ($acao === 'criar') {
            $nome = nome_familia_limpo((string)($_POST['nome_familia'] ?? ''));
            if (mb_strlen($nome) < 2) throw new RuntimeException('Informe o nome da família.');
            $membros = array_filter(array_map('intval', (array)($_POST['membros'] ?? [])));
            db_q('INSERT INTO ebd_familias (nome_familia, congregacao_id) VALUES (?,?)', [$nome, $congPadrao])->close();
            $fid = (int)$conn->insert_id;
            foreach ($membros as $aid) {
                $a = db_one('SELECT id, congregacao_id FROM alunos WHERE id=?', [$aid]);
                if ($a && ebd_pode_congregacao((int)($a['congregacao_id'] ?: 1)))
                    db_q('INSERT INTO ebd_familia_membros (familia_id, aluno_id) VALUES (?,?) ON DUPLICATE KEY UPDATE familia_id=VALUES(familia_id)', [$fid, $aid])->close();
            }
            ebd_log('FAMILIAS', 'CRIAR', "$nome (" . count($membros) . ' membros)');
            ebd_flash('Família ' . $nome . ' criada.');
            ebd_redirecionar('familias.php?id=' . $fid);
        }
        $f = familia_permitida((int)($_POST['familia_id'] ?? 0));
        if (!$f) throw new RuntimeException('Família não encontrada.');
        $fid = (int)$f['id'];
        if ($acao === 'adicionar') {
            $aid = (int)($_POST['aluno_id'] ?? 0);
            $a = db_one('SELECT id, nome_aluno, congregacao_id FROM alunos WHERE id=?', [$aid]);
            if (!$a || !ebd_pode_congregacao((int)($a['congregacao_id'] ?: 1))) throw new RuntimeException('Aluno não permitido.');
            db_q('INSERT INTO ebd_familia_membros (familia_id, aluno_id) VALUES (?,?) ON DUPLICATE KEY UPDATE familia_id=VALUES(familia_id)', [$fid, $aid])->close();
            ebd_flash($a['nome_aluno'] . ' adicionado(a) à família.');
        } elseif ($acao === 'remover') {
            db_q('DELETE FROM ebd_familia_membros WHERE familia_id=? AND aluno_id=?', [$fid, (int)($_POST['aluno_id'] ?? 0)])->close();
            ebd_flash('Membro removido da família.');
        } elseif ($acao === 'renomear') {
            $nome = nome_familia_limpo((string)($_POST['nome_familia'] ?? ''));
            if (mb_strlen($nome) < 2) throw new RuntimeException('Informe o nome.');
            db_q('UPDATE ebd_familias SET nome_familia=? WHERE id=?', [$nome, $fid])->close();
            ebd_flash('Nome atualizado.');
        } elseif ($acao === 'excluir') {
            db_q('DELETE FROM ebd_familia_membros WHERE familia_id=?', [$fid])->close();
            db_q('DELETE FROM ebd_familias WHERE id=?', [$fid])->close();
            ebd_log('FAMILIAS', 'EXCLUIR', $f['nome_familia']);
            ebd_flash('Família ' . $f['nome_familia'] . ' excluída (os alunos continuam cadastrados).');
            ebd_redirecionar('familias.php');
        }
    } catch (Throwable $e) { ebd_flash($e->getMessage(), 'erro'); }
    ebd_redirecionar('familias.php' . (!empty($fid) ? '?id=' . $fid : ''));
}

/* ------------------------------ Dados ------------------------------ */
[$anoA, $triA] = ebd_trimestre_atual();
$ids = array_map(fn($c) => (int)$c['id'], ebd_classes_visiveis());
$freq = freq_por_aluno($ids, ebd_trimestre_inicio($anoA, $triA), ebd_hoje());
$familias = [];
foreach (db_all("SELECT f.id, f.nome_familia, a.id AS aluno_id, a.nome_aluno, a.status FROM ebd_familias f
                 LEFT JOIN ebd_familia_membros m ON m.familia_id=f.id LEFT JOIN alunos a ON a.id=m.aluno_id
                 WHERE 1=1 $escopoF ORDER BY f.nome_familia, a.nome_aluno") as $r) {
    $familias[(int)$r['id']]['id'] = (int)$r['id'];
    $familias[(int)$r['id']]['nome'] = $r['nome_familia'];
    $familias[(int)$r['id']]['membros'] = $familias[(int)$r['id']]['membros'] ?? [];
    if ($r['aluno_id']) $familias[(int)$r['id']]['membros'][] = $r;
}
$idSel = (int)($_GET['id'] ?? 0);
$sel = $familias[$idSel] ?? null;

$semFamilia = db_all("SELECT a.id, a.nome_aluno FROM alunos a WHERE a.status='ATIVO' $escopoA
                      AND NOT EXISTS (SELECT 1 FROM ebd_familia_membros m WHERE m.aluno_id=a.id) ORDER BY a.nome_aluno");
// Sugestões pelo último sobrenome (2+ alunos sem família com o mesmo sobrenome)
$porSobrenome = [];
foreach ($semFamilia as $a) {
    $partes = preg_split('/\s+/', trim($a['nome_aluno']));
    if (count($partes) < 2) continue;
    $sob = end($partes);
    if (in_array(mb_strtoupper($sob), ['FILHO', 'FILHA', 'JUNIOR', 'JÚNIOR', 'NETO', 'NETA', 'SOBRINHO'], true)) {
        if (count($partes) < 3) continue;
        $sob = $partes[count($partes) - 2];
    }
    $porSobrenome[mb_strtoupper($sob)][] = $a;
}
$sugestoes = array_filter($porSobrenome, fn($l) => count($l) >= 2);
ksort($sugestoes);

function fr($freq, $aid) { $f = $freq[(int)$aid] ?? null; return $f && $f['pos'] ? $f['freq'] : null; }

ui_inicio('Famílias', ['body' => 'com-nav']);
ui_topo('Famílias', count($familias) . ' família(s) · ' . count($semFamilia) . ' aluno(s) sem família', 'inicio.php');
?>
<main class="conteudo largo">
  <?= ebd_flash_mostrar() ?>
  <div class="colunas-2">
    <div>
      <?php if ($sel): ?>
      <section class="cartao destaque">
        <div class="cartao-cab"><h2 class="cartao-titulo">Família <?= e($sel['nome']) ?></h2><a class="btn btn-texto btn-mini" href="familias.php">Fechar</a></div>
        <ul class="linhas-info">
          <?php foreach ($sel['membros'] as $m): $fq = fr($freq, $m['aluno_id']); ?>
            <li><span><a href="aluno.php?id=<?= (int)$m['aluno_id'] ?>"><?= e($m['nome_aluno']) ?></a> <small><?= $fq === null ? 'sem aulas no trimestre' : $fq . '% no ' . $triA . 'º tri' ?></small></span>
              <form method="post" onsubmit="return confirm('Tirar da família?')"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="remover"><input type="hidden" name="familia_id" value="<?= $sel['id'] ?>"><input type="hidden" name="aluno_id" value="<?= (int)$m['aluno_id'] ?>"><button class="link-mini">tirar</button></form></li>
          <?php endforeach; ?>
        </ul>
        <form method="post" class="linha-form" style="margin-top:10px"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="adicionar"><input type="hidden" name="familia_id" value="<?= $sel['id'] ?>">
          <select name="aluno_id" required><option value="">Adicionar aluno…</option>
            <?php foreach (db_all("SELECT a.id, a.nome_aluno FROM alunos a WHERE a.status='ATIVO' $escopoA ORDER BY a.nome_aluno") as $a): ?><option value="<?= (int)$a['id'] ?>"><?= e($a['nome_aluno']) ?></option><?php endforeach; ?></select>
          <button class="btn btn-primario btn-mini">Adicionar</button></form>
        <form method="post" class="linha-form" style="margin-top:10px"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="renomear"><input type="hidden" name="familia_id" value="<?= $sel['id'] ?>">
          <input name="nome_familia" value="<?= e($sel['nome']) ?>" class="busca" style="flex:1;margin:0"><button class="btn btn-claro btn-mini">Renomear</button></form>
        <form method="post" onsubmit="return confirm('Excluir a família? Os alunos continuam cadastrados.')" style="margin-top:10px"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="familia_id" value="<?= $sel['id'] ?>"><button class="btn btn-perigo btn-mini">Excluir família</button></form>
      </section>
      <?php endif; ?>

      <section class="cartao">
        <div class="cartao-cab"><h2 class="cartao-titulo">Famílias cadastradas</h2><a class="btn btn-claro btn-mini" href="certificados.php?cat=familia">Certificados</a></div>
        <?php if (!$familias): ?><p class="sub">Nenhuma ainda. Use as sugestões ao lado ou crie uma nova.</p><?php endif; ?>
        <div class="familias-grade">
        <?php foreach ($familias as $fa): $vals = array_filter(array_map(fn($m) => fr($freq, $m['aluno_id']), $fa['membros']), fn($v) => $v !== null);
              $todos100 = count($vals) >= 2 && min($vals) >= 100; ?>
          <a class="familia-card <?= $todos100 ? 'ok' : '' ?>" href="familias.php?id=<?= $fa['id'] ?>">
            <strong>Família <?= e($fa['nome']) ?></strong>
            <span class="selo <?= $todos100 ? 'selo-ok' : 'selo-sem' ?>"><?= count($fa['membros']) ?> membro(s)<?= $todos100 ? ' · todos 100%' : '' ?></span>
            <ul><?php foreach (array_slice($fa['membros'], 0, 6) as $m): $fq = fr($freq, $m['aluno_id']); ?><li><span><?= e($m['nome_aluno']) ?></span><b class="<?= $fq === null ? 'm-n' : ($fq >= 100 ? 'txt-verde' : 'txt-chama') ?>"><?= $fq === null ? '—' : $fq . '%' ?></b></li><?php endforeach; ?></ul>
          </a>
        <?php endforeach; ?>
        </div>
      </section>
    </div>

    <aside>
      <form method="post" class="cartao"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="criar">
        <h2 class="cartao-titulo">Nova família</h2>
        <label class="campo"><span>Nome da família</span><input name="nome_familia" required placeholder="Ex.: SILVA ALBUQUERQUE"></label>
        <label class="campo"><span>Membros (segure Ctrl para marcar vários)</span>
          <select name="membros[]" multiple size="8"><?php foreach ($semFamilia as $a): ?><option value="<?= (int)$a['id'] ?>"><?= e($a['nome_aluno']) ?></option><?php endforeach; ?></select></label>
        <button class="btn btn-primario btn-bloco">Criar família</button>
      </form>

      <section class="cartao">
        <h2 class="cartao-titulo">Sugestões pelo sobrenome</h2>
        <p class="sub">Alunos sem família que têm o mesmo sobrenome. Confira, desmarque quem não for da família e crie.</p>
        <?php if (!$sugestoes): ?><p class="sub">Nenhuma sugestão.</p><?php endif; ?>
        <?php foreach ($sugestoes as $sob => $lst): ?>
          <form method="post" class="sugestao"><?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="criar"><input type="hidden" name="nome_familia" value="<?= e($sob) ?>">
            <strong>Família <?= e(mb_convert_case(mb_strtolower($sob), MB_CASE_TITLE)) ?></strong>
            <?php foreach ($lst as $a): ?><label class="checks"><input type="checkbox" name="membros[]" value="<?= (int)$a['id'] ?>" checked> <?= e($a['nome_aluno']) ?></label><?php endforeach; ?>
            <button class="btn btn-claro btn-mini">Criar esta família</button>
          </form>
        <?php endforeach; ?>
      </section>
    </aside>
  </div>
</main>
<?php ui_nav('familias'); ui_fim(); ?>
