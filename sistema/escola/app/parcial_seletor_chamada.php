<?php
/** Seletor de classe + data da chamada (equipe). Espera $classes, $classeId, $data. */
$classeAtual = $classeId ?? 0;
$dataAtual   = $data ?? ebd_ultimo_domingo();
$domingos = [];
for ($i = 0; $i < 5; $i++) $domingos[] = date('Y-m-d', strtotime(ebd_ultimo_domingo() . " -{$i} weeks"));
$grupos = [];
foreach ($classes as $c) $grupos[$c['nome_congregacao'] ?? 'Classes'][] = $c;
?>
<form class="seletor-form" method="get" action="chamada.php">
  <label class="campo"><span>Classe</span>
    <select name="id" required>
      <option value="">Escolha a classe…</option>
      <?php foreach ($grupos as $g => $lista): ?>
        <optgroup label="<?= e($g) ?>">
        <?php foreach ($lista as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === (int)$classeAtual ? 'selected' : '' ?>><?= e($c['nome_classe']) ?></option>
        <?php endforeach; ?>
        </optgroup>
      <?php endforeach; ?>
    </select>
  </label>
  <label class="campo"><span>Data da aula</span>
    <input type="date" name="data" value="<?= e($dataAtual) ?>" max="<?= e(ebd_hoje()) ?>" required>
  </label>
  <div class="atalhos-datas" role="group" aria-label="Domingos recentes">
    <?php foreach ($domingos as $d): ?>
      <button type="button" class="chip<?= $d === $dataAtual ? ' on' : '' ?>" data-data="<?= e($d) ?>"><?= e(date('d/m', strtotime($d))) ?></button>
    <?php endforeach; ?>
  </div>
  <button class="btn btn-primario btn-bloco" type="submit">Abrir chamada</button>
</form>
<script>
document.querySelectorAll('.atalhos-datas .chip').forEach(function (b) {
  b.addEventListener('click', function () {
    var f = b.closest('form'); f.querySelector('input[name=data]').value = b.dataset.data;
    if (f.querySelector('select[name=id]').value) f.submit();
    else { f.querySelectorAll('.atalhos-datas .chip').forEach(function (x) { x.classList.toggle('on', x === b); }); }
  });
});
</script>
