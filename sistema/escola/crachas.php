<?php
/**
 * CRACHÁS COM QR CODE (Pacote Portaria 1 · nov/2026)
 * Um crachá por aluno (86 x 54 mm, tamanho de cartão), 10 por folha A4.
 * O QR Code guarda só um código aleatório: sem nome, CPF ou qualquer dado pessoal.
 * Crachá perdido: "novo código" — o antigo para de funcionar na hora.
 */
require_once __DIR__ . '/app/portaria_lib.php';
ebd_exigir_equipe();
portaria_garantir_tokens();

$classes = ebd_classes_visiveis();
$idsVis = array_map(fn($c) => (int)$c['id'], $classes);
$nomesClasse = []; $congClasse = [];
foreach ($classes as $c) { $nomesClasse[(int)$c['id']] = $c['nome_classe']; $congClasse[(int)$c['id']] = (string)($c['nome_congregacao'] ?? ''); }

$classeSel = (int)($_GET['classe'] ?? 0);
if ($classeSel && !in_array($classeSel, $idsVis, true)) $classeSel = 0;
$alunoSel = (int)($_GET['aluno'] ?? 0);

$hoje = ebd_hoje();
$mapa = portaria_classes_dos_alunos($hoje);

/* ---------- Ação: novo código (crachá perdido) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'novo_codigo') {
    ebd_csrf_validar();
    $aid = (int)($_POST['aluno_id'] ?? 0);
    $a = db_one('SELECT id, nome_aluno, classe_id FROM alunos WHERE id=?', [$aid]);
    $cid = $a ? ($mapa[$aid]['classe_id'] ?? (int)$a['classe_id']) : 0;
    if ($a && in_array($cid, $idsVis, true)) {
        portaria_trocar_token($aid);
        ebd_log('CRACHA', 'NOVO_CODIGO', $a['nome_aluno']);
        ebd_flash('Novo código gerado para ' . $a['nome_aluno'] . '. Imprima o crachá novo: o antigo não funciona mais.');
        ebd_redirecionar('crachas.php?aluno=' . $aid);
    }
    ebd_flash('Aluno não encontrado nas suas classes.', 'erro');
    ebd_redirecionar('crachas.php');
}

/* ---------- Alunos a mostrar ---------- */
$lista = [];
if ($classeSel || $alunoSel || isset($_GET['todas'])) {
    foreach (db_all("SELECT id, nome_aluno, classe_id, qr_token FROM alunos WHERE status='ATIVO' ORDER BY nome_aluno") as $a) {
        $aid = (int)$a['id'];
        $cid = $mapa[$aid]['classe_id'] ?? (int)$a['classe_id'];
        if (!in_array($cid, $idsVis, true)) continue;
        if ($alunoSel && $aid !== $alunoSel) continue;
        if (!$alunoSel && $classeSel && $cid !== $classeSel) continue;
        $lista[] = ['id' => $aid, 'nome' => $a['nome_aluno'], 'classe' => $nomesClasse[$cid] ?? '', 'cong' => $congClasse[$cid] ?? '', 'token' => (string)$a['qr_token'], 'cid' => $cid];
    }
    usort($lista, fn($x, $y) => [$x['cong'], $x['classe'], $x['nome']] <=> [$y['cong'], $y['classe'], $y['nome']]);
}
$grupos = [];
foreach ($classes as $c) $grupos[$c['nome_congregacao'] ?? 'Classes'][] = $c;
$v = ebd_versao_assets() . (string)@filemtime(__DIR__ . '/assets/ebd-portaria.css');

ui_inicio('Crachás', ['body' => 'com-nav']);
echo '<link rel="stylesheet" href="assets/ebd-portaria.css?v=' . e($v) . '">';
ui_topo('Crachás com QR Code', 'Para a presença na portaria', 'inicio.php');
?>
<main class="conteudo largo">
  <?= ebd_flash_mostrar() ?>
  <section class="cartao nao-imprime">
    <h2 class="cartao-titulo">Escolha a classe</h2>
    <form class="cr-barra" method="get" action="crachas.php">
      <label class="campo"><span>Classe</span>
        <select name="classe" onchange="this.form.submit()">
          <option value="">Escolha…</option>
          <?php foreach ($grupos as $g => $cl): ?><optgroup label="<?= e($g) ?>">
            <?php foreach ($cl as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $classeSel ? 'selected' : '' ?>><?= e($c['nome_classe']) ?></option><?php endforeach; ?>
          </optgroup><?php endforeach; ?>
        </select>
      </label>
      <a class="btn btn-claro" href="crachas.php?todas=1">Todas as classes</a>
      <?php if ($lista): ?><button type="button" class="btn btn-primario" onclick="window.print()">🖨️ Imprimir <span id="crQtd"><?= count($lista) ?></span> crachá(s)</button><?php endif; ?>
    </form>
    <p class="dica">Imprima em folha A4 (papel mais grosso, 180 g, fica melhor), tamanho real (100%), e recorte. Cabem 10 por folha.
      Toque em <b>não imprimir</b> para tirar um crachá desta impressão. O código do crachá não tem nenhum dado pessoal.</p>
  </section>

  <?php if (!$lista && ($classeSel || $alunoSel || isset($_GET['todas']))): ?>
    <div class="vazio">Nenhum aluno ativo nesta classe. Confira as matrículas em <a href="turmas.php">Turmas</a>.</div>
  <?php endif; ?>

  <div class="cr-folha" id="crFolha">
    <?php foreach ($lista as $a): ?>
    <div class="cracha-item"><div class="cracha" data-qr="<?= e(PORTARIA_PREFIXO_QR . $a['token']) ?>">
      <div class="cracha-topo"><img src="assets/ebd-simbolo.png" alt=""><span><b>ESCOLA BÍBLICA DOMINICAL</b><small>@@SIGLA@@ · <?= e($a['cong']) ?></small></span></div>
      <div class="cracha-corpo">
        <div class="cracha-txt">
          <div class="cracha-nome"><?= e($a['nome']) ?></div>
          <div class="cracha-classe"><?= e($a['classe']) ?></div>
          <div class="cracha-cod"><?= e($a['token']) ?></div>
        </div>
        <div class="cracha-qr"></div>
      </div>
    </div>
      <div class="cracha-acoes">
        <button type="button" data-fora>não imprimir</button>
        <form method="post" action="crachas.php" onsubmit="return confirm('Gerar um código novo para <?= e(addslashes($a['nome'])) ?>?\nO crachá antigo deixa de funcionar.')" style="display:inline">
          <?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="novo_codigo"><input type="hidden" name="aluno_id" value="<?= (int)$a['id'] ?>">
          <button type="submit">novo código</button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</main>
<script src="assets/vendor/qrcode.min.js?v=<?= e($v) ?>"></script>
<script>
(function () {
  var cs = Array.prototype.slice.call(document.querySelectorAll('.cracha'));
  cs.forEach(function (c) {
    try {
      var q = qrcode(0, 'M'); q.addData(c.getAttribute('data-qr')); q.make();
      c.querySelector('.cracha-qr').innerHTML = q.createSvgTag({ cellSize: 4, margin: 4, scalable: true });
    } catch (e) { c.querySelector('.cracha-qr').textContent = 'erro no QR'; }
    var item = c.parentNode;
    item.querySelector('[data-fora]').addEventListener('click', function () {
      item.classList.toggle('fora');
      this.textContent = item.classList.contains('fora') ? 'imprimir' : 'não imprimir';
      var n = document.getElementById('crQtd'); if (n) n.textContent = document.querySelectorAll('.cracha-item:not(.fora)').length;
    });
  });
})();
</script>
<?php ui_nav('crachas'); ui_fim(); ?>
