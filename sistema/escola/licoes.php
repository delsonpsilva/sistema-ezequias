<?php require_once __DIR__ . '/app/trava_professor_legado.php'; /* trava do professor */

/**
 * LIÇÕES DO TRIMESTRE (Pacote B · out/2026)
 * Cadastro das lições da revista por domingo. A lição aparece na chamada,
 * na tela do professor, no resumo do WhatsApp e no telão.
 * "Todas as classes" vale para todas; uma classe pode ter lições próprias.
 */
require_once __DIR__ . '/app/extras.php';
ebd_exigir_equipe();
$u = eu();
$classes = ebd_classes_visiveis();
$ids = array_map(fn($c) => (int)$c['id'], $classes);
$nomeClasse = array_column($classes, 'nome_classe', 'id');

[$anoA, $triA] = ebd_trimestre_atual();
$ano = (int)($_GET['ano'] ?? $anoA); $tri = (int)($_GET['tri'] ?? $triA);
if ($tri < 1 || $tri > 4 || $ano < 2020 || $ano > 2100) { $ano = $anoA; $tri = $triA; }
$alvo = (int)($_GET['classe'] ?? 0);
if ($alvo && !in_array($alvo, $ids, true)) $alvo = 0;
$domingos = domingos_do_trimestre($ano, $tri);
$qs = fn(array $x = []) => 'licoes.php?' . http_build_query(array_merge(['ano' => $ano, 'tri' => $tri, 'classe' => $alvo], $x));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ebd_csrf_validar();
    $limpa = fn($v, $n) => mb_substr(trim(preg_replace('/\s+/', ' ', (string)$v)), 0, $n);
    try {
        $conn->begin_transaction();
        $tema = $limpa($_POST['tema'] ?? '', 200); $com = $limpa($_POST['comentarista'] ?? '', 120);
        db_q('INSERT INTO ebd_licoes_tema (ano, trimestre, classe_id, tema, comentarista) VALUES (?,?,?,?,?)
              ON DUPLICATE KEY UPDATE tema=VALUES(tema), comentarista=VALUES(comentarista)', [$ano, $tri, $alvo, $tema, $com])->close();
        $gravadas = 0;
        foreach ($domingos as $d) {
            $l = $_POST['l'][$d] ?? [];
            $tit = $limpa($l['titulo'] ?? '', 200);
            if ($tit === '') { db_q('DELETE FROM ebd_licoes WHERE classe_id=? AND data_aula=?', [$alvo, $d])->close(); continue; }
            $num = (int)($l['numero'] ?? 0) ?: null;
            db_q('INSERT INTO ebd_licoes (classe_id, data_aula, numero, titulo, texto_aureo, verdade_pratica, leitura, usuario_id) VALUES (?,?,?,?,?,?,?,?)
                  ON DUPLICATE KEY UPDATE numero=VALUES(numero), titulo=VALUES(titulo), texto_aureo=VALUES(texto_aureo),
                  verdade_pratica=VALUES(verdade_pratica), leitura=VALUES(leitura), usuario_id=VALUES(usuario_id)',
                [$alvo, $d, $num, $tit, $limpa($l['texto_aureo'] ?? '', 500), $limpa($l['verdade_pratica'] ?? '', 500), $limpa($l['leitura'] ?? '', 200), $u['id']])->close();
            $gravadas++;
        }
        $conn->commit();
        ebd_log('LICOES', 'SALVAR', "$tri/$ano " . ($alvo ? $nomeClasse[$alvo] : 'todas') . " ($gravadas lições)");
        ebd_flash("Lições salvas: $gravadas domingo(s) com lição.");
    } catch (Throwable $e) { try { $conn->rollback(); } catch (Throwable $x) {} ebd_flash('Não foi possível salvar: ' . $e->getMessage(), 'erro'); }
    ebd_redirecionar($qs());
}

$lic = [];
foreach (db_all('SELECT * FROM ebd_licoes WHERE classe_id=? AND data_aula BETWEEN ? AND ?', [$alvo, $domingos[0] ?? '2000-01-01', end($domingos) ?: '2000-01-01']) as $r) $lic[$r['data_aula']] = $r;
$tema = db_one('SELECT * FROM ebd_licoes_tema WHERE ano=? AND trimestre=? AND classe_id=?', [$ano, $tri, $alvo]) ?? [];
$proprias = array_column(db_all('SELECT classe_id, COUNT(*) n FROM ebd_licoes WHERE classe_id>0 AND data_aula BETWEEN ? AND ? GROUP BY classe_id', [$domingos[0] ?? '2000-01-01', end($domingos) ?: '2000-01-01']), 'n', 'classe_id');
[$anoP, $triP] = ebd_trimestre_vizinho($ano, $tri, -1); [$anoN, $triN] = ebd_trimestre_vizinho($ano, $tri, 1);
$prox = ebd_hoje();
$proxDom = null; foreach ($domingos as $d) if ($d >= $prox) { $proxDom = $d; break; }

ui_inicio('Lições', ['body' => 'com-nav']);
ui_topo('Lições do trimestre', count($lic) . ' de ' . count($domingos) . ' domingos com lição', 'inicio.php');
?>
<main class="conteudo largo">
  <?= ebd_flash_mostrar() ?>
  <nav class="trocar-tri">
    <a class="btn btn-claro btn-mini" href="<?= e('licoes.php?' . http_build_query(['ano' => $anoP, 'tri' => $triP, 'classe' => $alvo])) ?>">‹ <?= $triP ?>º tri</a>
    <strong><?= e(ebd_trimestre_rotulo($ano, $tri)) ?></strong>
    <a class="btn btn-claro btn-mini" href="<?= e('licoes.php?' . http_build_query(['ano' => $anoN, 'tri' => $triN, 'classe' => $alvo])) ?>"><?= $triN ?>º tri ›</a>
  </nav>
  <div class="filtro-tipos">
    <a class="chip<?= $alvo === 0 ? ' on' : '' ?>" href="<?= e($qs(['classe' => 0])) ?>">Todas as classes</a>
    <?php foreach ($classes as $c): ?><a class="chip<?= $alvo === (int)$c['id'] ? ' on' : '' ?>" href="<?= e($qs(['classe' => (int)$c['id']])) ?>"><?= e($c['nome_classe']) ?><?= !empty($proprias[$c['id']]) ? ' ✓' : '' ?></a><?php endforeach; ?>
  </div>
  <p class="sub" style="margin:-4px 4px 14px"><?= $alvo
      ? 'Lições só da classe <b>' . e($nomeClasse[$alvo]) . '</b>. Onde ficar em branco, vale a lição de “Todas as classes”.'
      : 'Estas lições valem para todas as classes. Se uma classe usa outra revista (Juniores, Adolescentes…), escolha a classe acima e cadastre as lições dela.' ?></p>

  <form method="post" class="licoes-form"><?= ebd_csrf_campo() ?>
    <section class="cartao">
      <h2 class="cartao-titulo">Revista do trimestre</h2>
      <div class="grade-2">
        <label class="campo"><span>Tema da revista</span><input name="tema" value="<?= e($tema['tema'] ?? '') ?>" placeholder="Ex.: O caráter do cristão"></label>
        <label class="campo"><span>Comentarista</span><input name="comentarista" value="<?= e($tema['comentarista'] ?? '') ?>" placeholder="Opcional"></label>
      </div>
      <details class="colar-licoes"><summary class="btn btn-claro btn-mini">Colar a lista de títulos de uma vez</summary>
        <p class="sub">Cole um título por linha (pode copiar do índice da revista). O sistema preenche os domingos em ordem, a partir do primeiro.</p>
        <textarea id="colarTitulos" rows="6" placeholder="Lição 1 - A fé que agrada a Deus&#10;Lição 2 - ..."></textarea>
        <button type="button" class="btn btn-primario btn-mini" id="aplicarTitulos">Preencher os domingos</button>
      </details>
    </section>

    <?php foreach ($domingos as $i => $d): $l = $lic[$d] ?? []; $ehProx = $d === $proxDom; ?>
    <details class="cartao licao-item<?= $l ? ' tem' : '' ?><?= $ehProx ? ' prox' : '' ?>" <?= ($ehProx || (!$l && !$lic)) && $i < 2 ? 'open' : '' ?> data-dom="<?= $i ?>">
      <summary><span class="li-data"><b><?= e(date('d', strtotime($d))) ?></b><small><?= e(['', 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'][(int)date('n', strtotime($d))]) ?></small></span>
        <span class="li-tit"><?= $l ? e(licao_rotulo($l)) : '<em>sem lição cadastrada</em>' ?><?= $ehProx ? ' <span class="selo selo-and">próximo domingo</span>' : '' ?></span></summary>
      <div class="li-campos">
        <label class="campo li-num"><span>Nº</span><input name="l[<?= $d ?>][numero]" inputmode="numeric" value="<?= e($l['numero'] ?? '') ?>" placeholder="<?= $i + 1 ?>"></label>
        <label class="campo li-titulo"><span>Título da lição</span><input name="l[<?= $d ?>][titulo]" value="<?= e($l['titulo'] ?? '') ?>" placeholder="Deixe em branco se não houver aula"></label>
        <label class="campo"><span>Texto áureo</span><textarea name="l[<?= $d ?>][texto_aureo]" rows="2"><?= e($l['texto_aureo'] ?? '') ?></textarea></label>
        <label class="campo"><span>Verdade prática</span><textarea name="l[<?= $d ?>][verdade_pratica]" rows="2"><?= e($l['verdade_pratica'] ?? '') ?></textarea></label>
        <label class="campo"><span>Leitura bíblica em classe</span><input name="l[<?= $d ?>][leitura]" value="<?= e($l['leitura'] ?? '') ?>" placeholder="Ex.: Hebreus 11.1-6"></label>
      </div>
    </details>
    <?php endforeach; ?>
    <div class="barra-salvar"><button class="btn btn-primario btn-bloco">Salvar as lições do trimestre</button></div>
  </form>
</main>
<script>
(function () {
  var b = document.getElementById('aplicarTitulos'); if (!b) return;
  b.addEventListener('click', function () {
    var linhas = document.getElementById('colarTitulos').value.split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean);
    var itens = document.querySelectorAll('.licao-item');
    linhas.forEach(function (t, i) {
      if (!itens[i]) return;
      var m = t.match(/^(?:li[cç][aã]o\s*)?(\d{1,2})\s*[-–—:.)]*\s*(.+)$/i);
      itens[i].querySelector('input[name$="[titulo]"]').value = m ? m[2] : t;
      itens[i].querySelector('input[name$="[numero]"]').value = m ? m[1] : (i + 1);
      itens[i].open = true;
    });
    alert(Math.min(linhas.length, itens.length) + ' título(s) preenchido(s). Confira e toque em “Salvar”.');
  });
})();
</script>
<?php ui_nav('licoes'); ui_fim(); ?>
