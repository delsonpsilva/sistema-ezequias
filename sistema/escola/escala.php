<?php
/**
 * ESCALA DE PROFESSORES (Pacote Portaria 2 · nov/2026)
 * O coordenador define quem dá aula em cada classe, em cada domingo do trimestre
 * (e nas datas especiais). No dia, a chamada e a portaria já mostram o nome.
 * Se o professor faltar, a secretaria troca o nome aqui ou na própria chamada.
 */
require_once __DIR__ . '/app/chamada_regras.php';
ebd_exigir_equipe();
$u = eu();
$hoje = ebd_hoje();

$classes = ebd_classes_visiveis();
$porId = [];
foreach ($classes as $c) $porId[(int)$c['id']] = $c;
[$anoA, $triA] = ebd_trimestre_atual();
$ano = (int)($_REQUEST['ano'] ?? $anoA); $tri = (int)($_REQUEST['tri'] ?? $triA);
if ($ano < 2020 || $ano > 2100 || $tri < 1 || $tri > 4) { $ano = $anoA; $tri = $triA; }
$classeSel = (int)($_REQUEST['classe'] ?? 0);
if (!isset($porId[$classeSel])) $classeSel = 0;

$ini = ebd_trimestre_inicio($ano, $tri);
$fim = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $ano, $tri * 3)));

/** Dias de aula da congregação no trimestre: domingos + datas especiais. */
function escala_datas(int $congId, string $ini, string $fim): array {
    $d = [];
    for ($t = strtotime($ini); $t <= strtotime($fim); $t += 86400) if ((int)date('w', $t) === 0) $d[date('Y-m-d', $t)] = 'domingo';
    try {
        foreach (db_all('SELECT data_aula FROM ebd_aulas_especiais WHERE data_aula BETWEEN ? AND ? AND congregacao_id IN (0,?)', [$ini, $fim, $congId]) as $e) $d[$e['data_aula']] = 'especial';
    } catch (Throwable $e) {}
    ksort($d);
    return $d;
}
$nomeLimpo = fn($s) => mb_strtoupper(mb_substr(trim(preg_replace('/\s+/', ' ', (string)$s)), 0, 100));

/* ---------- Salvar a escala de uma classe ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'salvar' && $classeSel) {
    ebd_csrf_validar();
    $cong = (int)($porId[$classeSel]['congregacao_id'] ?: 1);
    $datas = escala_datas($cong, $ini, $fim);
    $atual = array_column(db_all('SELECT data_aula, professor_nome FROM ebd_escala_professores WHERE classe_id=? AND data_aula BETWEEN ? AND ?', [$classeSel, $ini, $fim]), 'professor_nome', 'data_aula');
    $mudou = 0; $naChamada = 0;
    foreach ((array)($_POST['prof'] ?? []) as $data => $nome) {
        $data = (string)$data;
        if (!isset($datas[$data])) continue;
        $nome = $nomeLimpo($nome);
        if ($nome === trim((string)($atual[$data] ?? ''))) continue;
        if ($nome === '') db_q('DELETE FROM ebd_escala_professores WHERE classe_id=? AND data_aula=?', [$classeSel, $data])->close();
        else db_q('INSERT INTO ebd_escala_professores (classe_id, data_aula, professor_nome, definido_por) VALUES (?,?,?,?)
                   ON DUPLICATE KEY UPDATE professor_nome=VALUES(professor_nome), definido_por=VALUES(definido_por), atualizado_em=NOW()', [$classeSel, $data, $nome, $u['id']])->close();
        $mudou++;
        // aula que já aconteceu (ou é hoje): a troca vale também para a chamada daquele dia
        if ($data <= $hoje && $nome !== '') {
            $st = db_q('UPDATE resumo_classe SET professor_nome=? WHERE classe_id=? AND data_aula=?', [$nome, $classeSel, $data]);
            if ($st->affected_rows > 0) $naChamada++;
            $st->close();
        }
    }
    if ($mudou) ebd_log('ESCALA', 'SALVOU', $porId[$classeSel]['nome_classe'] . " · $tri/$ano · $mudou alteração(ões)", $cong);
    ebd_flash($mudou ? "Escala salva: $mudou alteração(ões)." . ($naChamada ? " O nome também foi trocado em $naChamada chamada(s) já lançada(s)." : '') : 'Nada foi alterado.');
    ebd_redirecionar("escala.php?classe=$classeSel&ano=$ano&tri=$tri");
}

/* ---------- Dados ---------- */
$ids = array_keys($porId);
$in = implode(',', $ids ?: [0]);
$escala = [];   // [classe][data] = nome
foreach (db_all("SELECT classe_id, data_aula, professor_nome FROM ebd_escala_professores WHERE classe_id IN ($in) AND data_aula BETWEEN ? AND ?", [$ini, $fim]) as $r)
    $escala[(int)$r['classe_id']][$r['data_aula']] = (string)$r['professor_nome'];
$profsCad = db_all("SELECT nome_professor, classe_id FROM professores WHERE status='ATIVO' AND classe_id IN ($in) ORDER BY nome_professor");
[$anoAnt, $triAnt] = ebd_trimestre_vizinho($ano, $tri, -1); [$anoProx, $triProx] = ebd_trimestre_vizinho($ano, $tri, 1);
$grupos = [];
foreach ($classes as $c) $grupos[$c['nome_congregacao'] ?? 'Classes'][] = $c;
$diaCurto = fn($d) => ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'][(int)date('w', strtotime($d))] . ' ' . date('d/m', strtotime($d));

ui_inicio('Escala de professores', ['body' => 'com-nav']);
ui_topo('Escala de professores', ebd_trimestre_rotulo($ano, $tri), 'inicio.php');
?>
<style>
.esc-linha{display:flex;align-items:center;gap:10px;padding:6px 0;border-bottom:1px solid var(--linha)}
.esc-linha:last-child{border-bottom:0}
.esc-data{flex:none;width:92px;font-weight:800;font-size:14px}
.esc-data small{display:block;font-weight:600;color:var(--texto-2);font-size:11.5px}
.esc-linha input{flex:1;min-width:0;min-height:42px;border:1.5px solid var(--linha);border-radius:10px;padding:6px 10px;font-size:15px;background:#fff}
.esc-linha.passou .esc-data{color:var(--texto-2)}
#escTodos{min-height:42px;border:1.5px solid var(--linha);border-radius:10px;padding:6px 10px;font-size:15px;background:#fff}
.esc-linha.hoje{background:var(--chama-clara);border-radius:10px;padding:6px 8px}
.esc-vazio{color:var(--vermelho);font-weight:700}
.esc-nav{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px}
@media print{.lateral,.nav-inferior,.topo,.nao-imprime,.faixa{display:none!important}.conteudo{padding:0!important;max-width:none!important}body{background:#fff!important;padding:0!important}}
</style>
<main class="conteudo largo">
  <?= ebd_flash_mostrar() ?>
  <div class="esc-nav nao-imprime">
    <a class="btn btn-claro btn-mini" href="escala.php?classe=<?= $classeSel ?>&ano=<?= $anoAnt ?>&tri=<?= $triAnt ?>">‹ <?= $triAnt ?>º tri</a>
    <strong><?= e(ebd_trimestre_rotulo($ano, $tri)) ?></strong>
    <a class="btn btn-claro btn-mini" href="escala.php?classe=<?= $classeSel ?>&ano=<?= $anoProx ?>&tri=<?= $triProx ?>"><?= $triProx ?>º tri ›</a>
  </div>

  <section class="cartao nao-imprime">
    <h2 class="cartao-titulo">Definir a escala de uma classe</h2>
    <form method="get" action="escala.php">
      <input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="tri" value="<?= $tri ?>">
      <label class="campo"><span>Classe</span>
        <select name="classe" onchange="this.form.submit()">
          <option value="">Escolha a classe…</option>
          <?php foreach ($grupos as $g => $cl): ?><optgroup label="<?= e($g) ?>">
            <?php foreach ($cl as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $classeSel ? 'selected' : '' ?>><?= e($c['nome_classe']) ?></option><?php endforeach; ?>
          </optgroup><?php endforeach; ?>
        </select></label>
    </form>

    <?php if ($classeSel):
        $cong = (int)($porId[$classeSel]['congregacao_id'] ?: 1);
        $datas = escala_datas($cong, $ini, $fim);
        $naChamada = array_column(db_all("SELECT data_aula, professor_nome FROM resumo_classe WHERE classe_id=? AND data_aula BETWEEN ? AND ? AND COALESCE(professor_nome,'')<>'' ORDER BY id", [$classeSel, $ini, $fim]), 'professor_nome', 'data_aula');
        $sugestoes = array_values(array_unique(array_merge(
            array_column(array_filter($profsCad, fn($p) => (int)$p['classe_id'] === $classeSel), 'nome_professor'),
            array_values($escala[$classeSel] ?? []), array_values($naChamada),
            array_column($profsCad, 'nome_professor')))); ?>
    <form method="post" action="escala.php" id="escForm">
      <?= ebd_csrf_campo() ?><input type="hidden" name="acao" value="salvar">
      <input type="hidden" name="classe" value="<?= $classeSel ?>"><input type="hidden" name="ano" value="<?= $ano ?>"><input type="hidden" name="tri" value="<?= $tri ?>">
      <datalist id="escProfs"><?php foreach ($sugestoes as $s): ?><option value="<?= e($s) ?>"><?php endforeach; ?></datalist>
      <div class="linha-form" style="margin:6px 0 10px">
        <input id="escTodos" list="escProfs" placeholder="Nome para preencher os dias vazios" autocomplete="off" style="flex:1;min-width:0">
        <button type="button" class="btn btn-claro" id="escPreencher">Preencher vazios</button>
      </div>
      <?php foreach ($datas as $d => $tipo):
          $v = $escala[$classeSel][$d] ?? ''; $ch = trim((string)($naChamada[$d] ?? '')); ?>
      <div class="esc-linha<?= $d < $hoje ? ' passou' : '' ?><?= $d === $hoje ? ' hoje' : '' ?>">
        <span class="esc-data"><?= e($diaCurto($d)) ?><small><?= $d === $hoje ? 'HOJE' : ($tipo === 'especial' ? 'data especial' : ($d < $hoje ? 'já passou' : '')) ?></small></span>
        <input name="prof[<?= e($d) ?>]" list="escProfs" value="<?= e($v) ?>" placeholder="<?= $ch !== '' && $v === '' ? e('na chamada: ' . $ch) : 'Professor(a)' ?>" autocomplete="off" maxlength="100">
      </div>
      <?php endforeach; ?>
      <button class="btn btn-primario btn-bloco" type="submit" style="margin-top:12px">Salvar a escala de <?= e($porId[$classeSel]['nome_classe']) ?></button>
      <p class="dica">Se o professor faltar, troque o nome no dia e salve: a chamada daquele domingo passa a mostrar quem deu a aula. O professor também pode corrigir o nome na própria chamada.</p>
    </form>
    <script>
    document.getElementById('escPreencher').addEventListener('click', function () {
      var n = document.getElementById('escTodos').value.trim(); if (!n) { document.getElementById('escTodos').focus(); return; }
      var hoje = <?= json_encode($hoje) ?>;
      document.querySelectorAll('#escForm input[name^="prof["]').forEach(function (i) {
        var d = i.name.slice(5, 15); if (!i.value.trim() && d >= hoje) i.value = n.toUpperCase();
      });
    });
    </script>
    <?php endif; ?>
  </section>

  <section class="cartao">
    <div class="cartao-cab"><h2 class="cartao-titulo">Escala do <?= e(ebd_trimestre_rotulo($ano, $tri)) ?></h2>
      <button type="button" class="btn btn-claro btn-mini nao-imprime" onclick="window.print()">🖨️ Imprimir</button></div>
    <?php foreach ($grupos as $g => $cl):
        $datasG = escala_datas((int)($cl[0]['congregacao_id'] ?: 1), $ini, $fim); ?>
    <h3 class="sub" style="margin:10px 0 4px"><?= e($g) ?></h3>
    <div class="tabela-rolagem"><table class="tabela">
      <thead><tr><th>Data</th><?php foreach ($cl as $c): ?><th><a href="escala.php?classe=<?= (int)$c['id'] ?>&ano=<?= $ano ?>&tri=<?= $tri ?>"><?= e($c['nome_classe']) ?></a></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach ($datasG as $d => $tipo): ?>
        <tr<?= $d === $hoje ? ' style="background:var(--chama-clara)"' : '' ?>><td><strong><?= e($diaCurto($d)) ?></strong></td>
          <?php foreach ($cl as $c): $v = $escala[(int)$c['id']][$d] ?? ''; ?>
            <td><?= $v !== '' ? e($v) : ($d >= $hoje ? '<span class="esc-vazio">—</span>' : '') ?></td>
          <?php endforeach; ?></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endforeach; ?>
    <?php if (!$classes): ?><p class="sub">Nenhuma classe cadastrada.</p><?php endif; ?>
  </section>
</main>
<?php ui_nav('escala'); ui_fim(); ?>
