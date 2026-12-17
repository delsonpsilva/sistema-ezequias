<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Códigos de operação e categorias — num lugar só (substitui as telas antigas de códigos e categorias).
// Excluir: só o que não tem lançamento. Unificar: passa os lançamentos para outro código e apaga o repetido.
// Toda unificação/exclusão fica registrada e pode ser desfeita.
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
if ((int)($_SESSION['nivelUsuario'] ?? 0) !== 1) { header('Location: index'); exit; }
require_once __DIR__ . '/componentes.php';
$db = tema_db();
if (empty($_SESSION['cod_token'])) $_SESSION['cod_token'] = bin2hex(random_bytes(16));
$TOK = $_SESSION['cod_token'];
// Códigos que o próprio sistema usa por número (folha, saldo anterior, fundo patrimonial etc.): não podem sumir
$PROT = array('E' => array(1, 24, 26, 90, 91, 99, 100000), 'S' => array(211, 212, 213, 214, 215, 224, 281, 290, 299, 311, 2299, 200165));
$T = array(
  'E' => array('tab' => 'tb_codigo_entrada', 'id' => 'idCodigoEntrada', 'num' => 'codE_numero', 'desc' => 'codE_descricao', 'lanc' => 'tb_entrada', 'lid' => 'idEntrada', 'lop' => 'ent_idOperacao', 'ldata' => 'ent_data', 'nome' => 'entrada'),
  'S' => array('tab' => 'tb_codigo_saida', 'id' => 'idCodigoSaida', 'num' => 'codS_numero', 'desc' => 'codS_descricao', 'lanc' => 'tb_saida', 'lid' => 'idSaida', 'lop' => 'sai_idOperacao', 'ldata' => 'sai_data', 'nome' => 'saída'),
);
try { $db->exec("CREATE TABLE IF NOT EXISTS tb_codigo_historico (id INT AUTO_INCREMENT PRIMARY KEY, quando DATETIME NOT NULL, usuario VARCHAR(120) NOT NULL DEFAULT '', acao VARCHAR(20) NOT NULL, tipo CHAR(1) NOT NULL, resumo VARCHAR(400) NOT NULL DEFAULT '', linha_apagada MEDIUMTEXT NULL, ids_movidos MEDIUMTEXT NULL, origem INT NULL, destino INT NULL, desfeito TINYINT NOT NULL DEFAULT 0) DEFAULT CHARSET=utf8mb4"); } catch (Throwable $e) {}
$aviso = ''; $erro = '';
$aba = in_array($_GET['aba'] ?? '', array('S', 'E', 'C', 'H'), true) ? $_GET['aba'] : 'S';
$usuario = (string)($_SESSION['nomeUsuario'] ?? '');
$hist = function ($acao, $tipo, $resumo, $linha = null, $ids = null, $o = null, $d = null) use ($db, $usuario) {
  $db->prepare("INSERT INTO tb_codigo_historico (quando, usuario, acao, tipo, resumo, linha_apagada, ids_movidos, origem, destino) VALUES (NOW(),?,?,?,?,?,?,?,?)")
     ->execute(array($usuario, $acao, $tipo, mb_substr($resumo, 0, 400, 'UTF-8'), $linha ? json_encode($linha, JSON_UNESCAPED_UNICODE) : null, $ids !== null ? implode(',', $ids) : null, $o, $d));
};
$usos = function ($t, $num) use ($db, $T) { $x = $T[$t]; $st = $db->prepare("SELECT COUNT(*) FROM {$x['lanc']} WHERE {$x['lop']} = ?"); $st->execute(array((int)$num)); return (int)$st->fetchColumn(); };

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
  if (!hash_equals($TOK, (string)($_POST['tk'] ?? ''))) { $erro = 'A página expirou. Abra de novo e repita.'; }
  else try {
    $acao = $_POST['acao'] ?? ''; $t = ($_POST['t'] ?? '') === 'E' ? 'E' : 'S'; $x = $T[$t];
    if ($acao === 'novo') {
      $num = (int)($_POST['num'] ?? 0); $desc = trim(mb_substr((string)($_POST['desc'] ?? ''), 0, 150, 'UTF-8'));
      if ($num <= 0 || $desc === '') throw new Exception('Informe o número e a descrição.');
      $st = $db->prepare("SELECT COUNT(*) FROM {$x['tab']} WHERE {$x['num']} = ?"); $st->execute(array($num));
      if ($st->fetchColumn()) throw new Exception("Já existe um código de {$x['nome']} com o número $num.");
      if ($t === 'E') $db->prepare("INSERT INTO tb_codigo_entrada (codE_numero, codE_descricao) VALUES (?,?)")->execute(array($num, $desc));
      else $db->prepare("INSERT INTO tb_codigo_saida (codS_numero, codS_descricao, codS_categoria) VALUES (?,?,?)")->execute(array($num, $desc, (int)($_POST['cat'] ?? 0)));
      $hist('novo', $t, "Novo código de {$x['nome']} $num - $desc");
      $aviso = "Código $num cadastrado."; $aba = $t;
    }
    if ($acao === 'alterar') {
      $id = (int)$_POST['id']; $desc = trim(mb_substr((string)($_POST['desc'] ?? ''), 0, 150, 'UTF-8'));
      if ($desc === '') throw new Exception('A descrição não pode ficar vazia.');
      if ($t === 'E') $db->prepare("UPDATE tb_codigo_entrada SET codE_descricao = ? WHERE idCodigoEntrada = ?")->execute(array($desc, $id));
      else $db->prepare("UPDATE tb_codigo_saida SET codS_descricao = ?, codS_categoria = ? WHERE idCodigoSaida = ?")->execute(array($desc, (int)($_POST['cat'] ?? 0), $id));
      $hist('alterar', $t, "Alterado código de {$x['nome']} (registro $id): $desc");
      $aviso = 'Código alterado.'; $aba = $t;
    }
    if ($acao === 'excluir' || $acao === 'unificar') {
      $id = (int)$_POST['id'];
      $st = $db->prepare("SELECT * FROM {$x['tab']} WHERE {$x['id']} = ?"); $st->execute(array($id)); $row = $st->fetch();
      if (!$row) throw new Exception('Código não encontrado (talvez já tenha sido excluído).');
      $num = (int)$row[$x['num']];
      $st = $db->prepare("SELECT COUNT(*) FROM {$x['tab']} WHERE {$x['num']} = ? AND {$x['id']} <> ?"); $st->execute(array($num, $id)); $gemeo = (int)$st->fetchColumn() > 0;
      $n = $usos($t, $num);
      if (!$gemeo && in_array($num, $PROT[$t], true)) throw new Exception("O código $num é usado pelo próprio sistema e não pode ser excluído (pode só mudar o nome).");
      $db->beginTransaction();
      $ids = array(); $dest = null;
      if ($acao === 'unificar' && !$gemeo && $n > 0) {
        $dest = (int)($_POST['destino'] ?? 0);
        $st = $db->prepare("SELECT COUNT(*) FROM {$x['tab']} WHERE {$x['num']} = ?"); $st->execute(array($dest));
        if (!$dest || $dest === $num || !$st->fetchColumn()) throw new Exception('Escolha para qual código os lançamentos vão.');
        $st = $db->prepare("SELECT {$x['lid']} FROM {$x['lanc']} WHERE {$x['lop']} = ?"); $st->execute(array($num)); $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        $db->prepare("UPDATE {$x['lanc']} SET {$x['lop']} = ? WHERE {$x['lop']} = ?")->execute(array($dest, $num));
      } elseif (!$gemeo && $n > 0) {
        throw new Exception("O código $num tem $n lançamento(s). Use \"Unificar\" para passar os lançamentos para outro código.");
      }
      $db->prepare("DELETE FROM {$x['tab']} WHERE {$x['id']} = ?")->execute(array($id));
      try { $db->prepare("DELETE FROM tb_demonstrativo_mapa WHERE tipo = ? AND codigo = ?")->execute(array($t, $num)); } catch (Throwable $e) {}
      $resumo = $dest ? "Unificado: código $num - {$row[$x['desc']]} → $dest (" . count($ids) . " lançamento(s) movido(s))" : "Excluído: código $num - {$row[$x['desc']]}" . ($gemeo ? ' (número repetido)' : ' (sem lançamentos)');
      $hist($dest ? 'unificar' : 'excluir', $t, $resumo, $row, $ids, $num, $dest);
      $db->commit();
      $aviso = $resumo . '. Se precisar, dá para desfazer na aba "Histórico".'; $aba = $t;
    }
    if ($acao === 'cat_novo' || $acao === 'cat_alterar') {
      $nome = trim(mb_substr((string)($_POST['nome'] ?? ''), 0, 80, 'UTF-8')); if ($nome === '') throw new Exception('Informe o nome da categoria.');
      if ($acao === 'cat_novo') $db->prepare("INSERT INTO tb_categoria_codigo (cat_nome) VALUES (?)")->execute(array($nome));
      else $db->prepare("UPDATE tb_categoria_codigo SET cat_nome = ? WHERE idCategoria = ?")->execute(array($nome, (int)$_POST['id']));
      $hist($acao === 'cat_novo' ? 'novo' : 'alterar', 'C', ($acao === 'cat_novo' ? 'Nova categoria: ' : 'Categoria alterada: ') . $nome);
      $aviso = 'Categoria salva.'; $aba = 'C';
    }
    if ($acao === 'cat_excluir') {
      $id = (int)$_POST['id']; $dest = (int)($_POST['destino'] ?? 0);
      $st = $db->prepare("SELECT * FROM tb_categoria_codigo WHERE idCategoria = ?"); $st->execute(array($id)); $row = $st->fetch();
      if (!$row) throw new Exception('Categoria não encontrada.');
      $st = $db->prepare("SELECT idCodigoSaida FROM tb_codigo_saida WHERE codS_categoria = ?"); $st->execute(array($id)); $idsC = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
      $st = $db->prepare("SELECT idSaida FROM tb_saida WHERE sai_idCategoria = ?"); $st->execute(array($id)); $idsS = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
      if (($idsC || $idsS) && (!$dest || $dest === $id)) throw new Exception('Essa categoria está em uso. Escolha para qual categoria passar os códigos e lançamentos.');
      $db->beginTransaction();
      if ($idsC) $db->prepare("UPDATE tb_codigo_saida SET codS_categoria = ? WHERE codS_categoria = ?")->execute(array($dest, $id));
      if ($idsS) $db->prepare("UPDATE tb_saida SET sai_idCategoria = ? WHERE sai_idCategoria = ?")->execute(array($dest, $id));
      $db->prepare("DELETE FROM tb_categoria_codigo WHERE idCategoria = ?")->execute(array($id));
      $hist($idsC || $idsS ? 'unificar' : 'excluir', 'C', ($idsC || $idsS ? 'Categoria unificada: ' : 'Categoria excluída: ') . $row['cat_nome'], $row, array_merge(array_map(function ($v) { return 'c' . $v; }, $idsC), array_map(function ($v) { return 's' . $v; }, $idsS)), $id, $dest ?: null);
      $db->commit();
      $aviso = 'Categoria "' . $row['cat_nome'] . '" ' . ($idsC || $idsS ? 'unificada' : 'excluída') . '.'; $aba = 'C';
    }
    if ($acao === 'desfazer') {
      $st = $db->prepare("SELECT * FROM tb_codigo_historico WHERE id = ? AND desfeito = 0 AND acao IN ('excluir','unificar')"); $st->execute(array((int)$_POST['id'])); $h = $st->fetch();
      if (!$h) throw new Exception('Esse registro não pode ser desfeito.');
      $linha = json_decode((string)$h['linha_apagada'], true) ?: array();
      $db->beginTransaction();
      if ($h['tipo'] === 'C') {
        $db->prepare("INSERT INTO tb_categoria_codigo (" . implode(',', array_keys($linha)) . ") VALUES (" . implode(',', array_fill(0, count($linha), '?')) . ")")->execute(array_values($linha));
        foreach (array_filter(explode(',', (string)$h['ids_movidos'])) as $v) {
          if ($v[0] === 'c') $db->prepare("UPDATE tb_codigo_saida SET codS_categoria = ? WHERE idCodigoSaida = ?")->execute(array((int)$h['origem'], (int)substr($v, 1)));
          else $db->prepare("UPDATE tb_saida SET sai_idCategoria = ? WHERE idSaida = ?")->execute(array((int)$h['origem'], (int)substr($v, 1)));
        }
      } else {
        $x = $T[$h['tipo']];
        $db->prepare("INSERT INTO {$x['tab']} (" . implode(',', array_keys($linha)) . ") VALUES (" . implode(',', array_fill(0, count($linha), '?')) . ")")->execute(array_values($linha));
        $ids = array_filter(array_map('intval', explode(',', (string)$h['ids_movidos'])));
        foreach (array_chunk($ids, 500) as $parte) $db->prepare("UPDATE {$x['lanc']} SET {$x['lop']} = ? WHERE {$x['lid']} IN (" . implode(',', $parte) . ")")->execute(array((int)$h['origem']));
      }
      $db->prepare("UPDATE tb_codigo_historico SET desfeito = 1 WHERE id = ?")->execute(array((int)$h['id']));
      $hist('desfazer', $h['tipo'], 'Desfeito: ' . $h['resumo']);
      $db->commit();
      $aviso = 'Pronto, desfeito: ' . $h['resumo']; $aba = 'H';
    }
  } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); $erro = $e->getMessage(); }
}

$cats = tema_linhas("SELECT idCategoria, cat_nome FROM tb_categoria_codigo ORDER BY cat_nome");
$catNome = array(); foreach ($cats as $c) $catNome[(int)$c['idCategoria']] = $c['cat_nome'];
$lista = array();
foreach ($T as $t => $x) {
  $uso = array(); foreach (tema_linhas("SELECT {$x['lop']} n, COUNT(*) q, MAX({$x['ldata']}) u FROM {$x['lanc']} GROUP BY {$x['lop']}") as $r) $uso[(int)$r['n']] = $r;
  $l = tema_linhas("SELECT {$x['id']} id, {$x['num']} num, {$x['desc']} descr" . ($t === 'S' ? ', codS_categoria cat' : '') . " FROM {$x['tab']} ORDER BY {$x['num']}, {$x['id']}");
  $porNum = array(); $porDesc = array();
  $norm = function ($s) { $s = mb_strtolower(trim((string)$s), 'UTF-8'); $s = strtr($s, array('á'=>'a','à'=>'a','â'=>'a','ã'=>'a','é'=>'e','ê'=>'e','í'=>'i','ó'=>'o','ô'=>'o','õ'=>'o','ú'=>'u','ç'=>'c')); return preg_replace('/[^a-z0-9]+/', '', preg_replace('/s\b/', '', $s)); };
  foreach ($l as $r) { $porNum[(int)$r['num']][] = $r['id']; $porDesc[$norm($r['descr'])][] = $r['id']; }
  foreach ($l as &$r) {
    $r['q'] = (int)($uso[(int)$r['num']]['q'] ?? 0); $r['ult'] = $uso[(int)$r['num']]['u'] ?? null;
    $r['numRep'] = count($porNum[(int)$r['num']]) > 1; $r['descRep'] = count($porDesc[$norm($r['descr'])]) > 1;
    $r['prot'] = in_array((int)$r['num'], $PROT[$t], true) && !$r['numRep'];
  }
  unset($r);
  $lista[$t] = $l;
}
$catUso = array(); foreach (tema_linhas("SELECT codS_categoria c, COUNT(*) q FROM tb_codigo_saida GROUP BY c") as $r) $catUso[(int)$r['c']]['cod'] = (int)$r['q'];
foreach (tema_linhas("SELECT sai_idCategoria c, COUNT(*) q FROM tb_saida GROUP BY c") as $r) $catUso[(int)$r['c']]['lanc'] = (int)$r['q'];
$historico = tema_linhas("SELECT * FROM tb_codigo_historico ORDER BY id DESC LIMIT 60");
$fmtD = function ($d) { $t = strtotime((string)$d); return $t ? date('d/m/Y', $t) : '—'; };

tema_inicio('Códigos e categorias');
include $PASTA_AREA . '/Menu.php';
?>
<style>
.cd-abas{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}.cd-abas a{padding:9px 16px;border-radius:10px;border:2px solid var(--borda,#e2e8f0);font-weight:700;color:#334155;background:#fff;text-decoration:none}.cd-abas a.on{border-color:var(--setor);color:var(--setor)}
.cd-t{width:100%;border-collapse:collapse;font-size:13.5px}.cd-t th{font-size:11.5px;color:#64748b;text-transform:uppercase;text-align:left;border-bottom:2px solid #eef2f7;padding:8px}.cd-t td{border-bottom:1px solid #f1f5f9;padding:7px 8px;vertical-align:middle}
.cd-b{display:inline-block;font-size:11px;font-weight:700;border-radius:20px;padding:2px 8px;margin-left:4px}.cd-rep{background:#fef3c7;color:#92400e}.cd-lock{background:#e0e7ff;color:#3730a3}.cd-zero{background:#f1f5f9;color:#64748b}
.cd-ok{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:12px 14px;border-radius:12px;margin-bottom:16px}.cd-er{background:#fff1f2;border:1px solid #fecdd3;color:#9f1239;padding:12px 14px;border-radius:12px;margin-bottom:16px}
.cd-acts{display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap}.cd-form{display:none;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px;margin-top:8px}.cd-form.on{display:block}
.cd-novo{display:grid;grid-template-columns:120px 1fr 200px auto;gap:10px;align-items:end}@media(max-width:800px){.cd-novo{grid-template-columns:1fr}}
.cd-filtro{max-width:320px;margin-bottom:10px}
</style>
    <div class="content-wrapper">
      <section class="content-header"><h1>Códigos e categorias <small>cadastrar, alterar, excluir e unificar repetidos</small></h1></section>
      <section class="content tp">
        <?php if ($aviso) echo '<div class="cd-ok"><i class="fa fa-check-circle"></i> ' . tema_h($aviso) . '</div>'; ?>
        <?php if ($erro) echo '<div class="cd-er"><i class="fa fa-exclamation-triangle"></i> ' . tema_h($erro) . '</div>'; ?>
        <div class="cd-abas">
          <a class="<?= $aba === 'S' ? 'on' : '' ?>" href="?aba=S">Códigos de saída (<?= count($lista['S']) ?>)</a>
          <a class="<?= $aba === 'E' ? 'on' : '' ?>" href="?aba=E">Códigos de entrada (<?= count($lista['E']) ?>)</a>
          <a class="<?= $aba === 'C' ? 'on' : '' ?>" href="?aba=C">Categorias (<?= count($cats) ?>)</a>
          <a class="<?= $aba === 'H' ? 'on' : '' ?>" href="?aba=H">Histórico</a>
        </div>
        <?php if ($aba === 'S' || $aba === 'E') { $t = $aba; $x = $T[$t]; ?>
          <?php tema_card_ini('Novo código de ' . $x['nome'], 'fa-plus-circle'); ?>
            <form method="post" class="cd-novo"><input type="hidden" name="tk" value="<?= $TOK ?>"><input type="hidden" name="acao" value="novo"><input type="hidden" name="t" value="<?= $t ?>">
              <div><label>Número</label><input name="num" type="number" min="1" class="form-control" required></div>
              <div><label>Descrição</label><input name="desc" class="form-control" maxlength="150" required></div>
              <?php if ($t === 'S') { ?><div><label>Categoria</label><select name="cat" class="form-control"><?php foreach ($cats as $c) echo '<option value="' . (int)$c['idCategoria'] . '">' . tema_h($c['cat_nome']) . '</option>'; ?></select></div><?php } else echo '<div></div>'; ?>
              <div><button class="btn btn-primary"><i class="fa fa-save"></i> Cadastrar</button></div>
            </form>
          <?php tema_card_fim(); ?>
          <div style="height:18px"></div>
          <?php tema_card_ini('Códigos de ' . $x['nome'], 'fa-barcode'); ?>
            <p style="color:#64748b;font-size:12.5px;margin-top:0"><span class="cd-b cd-rep">repetido</span> = mesmo número ou mesmo nome de outro código. <span class="cd-b cd-zero">sem uso</span> = nenhum lançamento, pode excluir. <span class="cd-b cd-lock">do sistema</span> = usado pelo próprio sistema (folha, saldo anterior etc.), só dá para mudar o nome.<br>
            <b>Unificar</b> passa todos os lançamentos do código para outro código e apaga o repetido. Tudo fica no Histórico e pode ser desfeito.</p>
            <input class="form-control cd-filtro" placeholder="Filtrar por número ou nome..." oninput="var v=this.value.toLowerCase();document.querySelectorAll('.cd-l').forEach(function(r){r.style.display=r.dataset.k.indexOf(v)>-1?'':'none'})">
            <div class="table-responsive"><table class="cd-t"><tr><th>Código</th><th>Descrição</th><?= $t === 'S' ? '<th>Categoria</th>' : '' ?><th style="text-align:right">Lançamentos</th><th>Último uso</th><th></th></tr>
            <?php foreach ($lista[$t] as $r) { $id = (int)$r['id']; ?>
              <tr class="cd-l" data-k="<?= tema_h(mb_strtolower($r['num'] . ' ' . $r['descr'], 'UTF-8')) ?>">
                <td><b><?= (int)$r['num'] ?></b></td>
                <td><?= tema_h($r['descr']) ?><?= $r['numRep'] || $r['descRep'] ? '<span class="cd-b cd-rep">repetido</span>' : '' ?><?= $r['prot'] ? '<span class="cd-b cd-lock">do sistema</span>' : '' ?><?= !$r['q'] ? '<span class="cd-b cd-zero">sem uso</span>' : '' ?>
                  <div class="cd-form" id="f<?= $t . $id ?>">
                    <form method="post" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end"><input type="hidden" name="tk" value="<?= $TOK ?>"><input type="hidden" name="acao" value="alterar"><input type="hidden" name="t" value="<?= $t ?>"><input type="hidden" name="id" value="<?= $id ?>">
                      <div style="flex:1;min-width:200px"><label>Descrição</label><input name="desc" class="form-control" value="<?= tema_h($r['descr']) ?>" maxlength="150"></div>
                      <?php if ($t === 'S') { ?><div><label>Categoria</label><select name="cat" class="form-control"><?php foreach ($cats as $c) echo '<option value="' . (int)$c['idCategoria'] . '"' . ((int)$c['idCategoria'] === (int)$r['cat'] ? ' selected' : '') . '>' . tema_h($c['cat_nome']) . '</option>'; ?></select></div><?php } ?>
                      <button class="btn btn-primary">Salvar</button></form>
                    <?php if (!$r['prot']) { ?>
                    <form method="post" style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;align-items:end" onsubmit="return confirm('Confirma? Fica registrado no Histórico e pode ser desfeito.')"><input type="hidden" name="tk" value="<?= $TOK ?>"><input type="hidden" name="t" value="<?= $t ?>"><input type="hidden" name="id" value="<?= $id ?>">
                      <?php if ($r['q'] && !$r['numRep']) { ?>
                        <input type="hidden" name="acao" value="unificar">
                        <div style="flex:1;min-width:220px"><label>Passar os <?= $r['q'] ?> lançamento(s) para o código</label><select name="destino" class="form-control" required><option value="">— escolha —</option><?php foreach ($lista[$t] as $o) if ((int)$o['num'] !== (int)$r['num']) echo '<option value="' . (int)$o['num'] . '">' . (int)$o['num'] . ' - ' . tema_h($o['descr']) . '</option>'; ?></select></div>
                        <button class="btn btn-warning"><i class="fa fa-compress"></i> Unificar e excluir este</button>
                      <?php } else { ?>
                        <input type="hidden" name="acao" value="excluir">
                        <span style="color:#64748b;font-size:12.5px"><?= $r['numRep'] ? 'Este número está cadastrado mais de uma vez; dá para apagar esta cópia sem mexer em lançamento nenhum.' : 'Sem lançamentos: pode excluir.' ?></span>
                        <button class="btn btn-danger"><i class="fa fa-trash"></i> Excluir</button>
                      <?php } ?>
                    </form>
                    <?php } ?>
                  </div>
                </td>
                <?= $t === 'S' ? '<td>' . tema_h($catNome[(int)$r['cat']] ?? '—') . '</td>' : '' ?>
                <td style="text-align:right"><?= tema_numero($r['q']) ?></td>
                <td><?= $fmtD($r['ult']) ?></td>
                <td><div class="cd-acts"><button type="button" class="btn btn-default btn-sm" onclick="document.getElementById('f<?= $t . $id ?>').classList.toggle('on')"><i class="fa fa-pencil"></i> Alterar / excluir</button></div></td>
              </tr>
            <?php } ?>
            </table></div>
          <?php tema_card_fim(); ?>
        <?php } ?>

        <?php if ($aba === 'C') { ?>
          <?php tema_card_ini('Nova categoria', 'fa-plus-circle'); ?>
            <form method="post" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap"><input type="hidden" name="tk" value="<?= $TOK ?>"><input type="hidden" name="acao" value="cat_novo">
              <div style="flex:1;min-width:220px"><label>Nome</label><input name="nome" class="form-control" maxlength="80" required></div><button class="btn btn-primary"><i class="fa fa-save"></i> Cadastrar</button></form>
          <?php tema_card_fim(); ?>
          <div style="height:18px"></div>
          <?php tema_card_ini('Categorias das saídas', 'fa-tags'); ?>
            <table class="cd-t"><tr><th>Categoria</th><th style="text-align:right">Códigos</th><th style="text-align:right">Lançamentos</th><th></th></tr>
            <?php foreach ($cats as $c) { $id = (int)$c['idCategoria']; $qc = $catUso[$id]['cod'] ?? 0; $ql = $catUso[$id]['lanc'] ?? 0; ?>
              <tr><td><b><?= tema_h($c['cat_nome']) ?></b><?= !$qc && !$ql ? '<span class="cd-b cd-zero">sem uso</span>' : '' ?>
                <div class="cd-form" id="fc<?= $id ?>">
                  <form method="post" style="display:flex;gap:8px;align-items:end;flex-wrap:wrap"><input type="hidden" name="tk" value="<?= $TOK ?>"><input type="hidden" name="acao" value="cat_alterar"><input type="hidden" name="id" value="<?= $id ?>">
                    <div style="flex:1;min-width:200px"><label>Nome</label><input name="nome" class="form-control" value="<?= tema_h($c['cat_nome']) ?>"></div><button class="btn btn-primary">Salvar</button></form>
                  <form method="post" style="margin-top:10px;display:flex;gap:8px;align-items:end;flex-wrap:wrap" onsubmit="return confirm('Confirma? Fica no Histórico e pode ser desfeito.')"><input type="hidden" name="tk" value="<?= $TOK ?>"><input type="hidden" name="acao" value="cat_excluir"><input type="hidden" name="id" value="<?= $id ?>">
                    <?php if ($qc || $ql) { ?><div style="flex:1;min-width:220px"><label>Passar <?= $qc ?> código(s) e <?= $ql ?> lançamento(s) para</label><select name="destino" class="form-control" required><option value="">— escolha —</option><?php foreach ($cats as $o) if ((int)$o['idCategoria'] !== $id) echo '<option value="' . (int)$o['idCategoria'] . '">' . tema_h($o['cat_nome']) . '</option>'; ?></select></div><button class="btn btn-warning"><i class="fa fa-compress"></i> Unificar e excluir</button>
                    <?php } else { ?><button class="btn btn-danger"><i class="fa fa-trash"></i> Excluir</button><?php } ?>
                  </form>
                </div></td>
                <td style="text-align:right"><?= $qc ?></td><td style="text-align:right"><?= tema_numero($ql) ?></td>
                <td><div class="cd-acts"><button type="button" class="btn btn-default btn-sm" onclick="document.getElementById('fc<?= $id ?>').classList.toggle('on')"><i class="fa fa-pencil"></i> Alterar / excluir</button></div></td></tr>
            <?php } ?>
            </table>
          <?php tema_card_fim(); ?>
        <?php } ?>

        <?php if ($aba === 'H') { ?>
          <?php tema_card_ini('Histórico (o que foi alterado, excluído ou unificado)', 'fa-history'); ?>
            <?php if (!$historico) tema_vazio('Nada foi alterado ainda.', 'fa-history'); else { ?>
            <table class="cd-t"><tr><th>Quando</th><th>Quem</th><th>O quê</th><th></th></tr>
            <?php foreach ($historico as $h) { echo '<tr><td>' . date('d/m/Y H:i', strtotime($h['quando'])) . '</td><td>' . tema_h($h['usuario']) . '</td><td>' . tema_h($h['resumo']) . ($h['desfeito'] ? ' <span class="cd-b cd-zero">desfeito</span>' : '') . '</td><td style="text-align:right">';
              if (!$h['desfeito'] && in_array($h['acao'], array('excluir', 'unificar'), true)) echo '<form method="post" onsubmit="return confirm(\'Desfazer esta operação?\')"><input type="hidden" name="tk" value="' . $TOK . '"><input type="hidden" name="acao" value="desfazer"><input type="hidden" name="id" value="' . (int)$h['id'] . '"><button class="btn btn-default btn-sm"><i class="fa fa-undo"></i> Desfazer</button></form>';
              echo '</td></tr>'; } ?>
            </table>
            <?php } ?>
          <?php tema_card_fim(); ?>
        <?php } ?>
      </section>
    </div>
    <?php @include $PASTA_AREA . '/rodape.php'; ?>
<?php tema_fim(); ?>
