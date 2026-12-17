<?php
require_once __DIR__ . '/_base.php';
$obra = obra_atual();
$id = (int)$obra['idObra'];
$pode = obra_pode_lancar($obra);
if (obra_post_ok() && $pode) {
  $nome = mb_substr(trim($_POST['nome'] ?? ''), 0, 150);
  $doc = mb_substr(trim($_POST['documento'] ?? ''), 0, 30);
  $tel = mb_substr(trim($_POST['telefone'] ?? ''), 0, 30);
  $obs = mb_substr(trim($_POST['obs'] ?? ''), 0, 300);
  $fid = (int)($_POST['fid'] ?? 0);
  if (($_POST['acao'] ?? '') === 'status' && $fid) {
    obra_q("UPDATE tb_obra_fornecedor SET of_status = 1 - of_status WHERE idFornecedor = ?", array($fid));
    obra_aviso('Situação do fornecedor atualizada.'); obra_volta('fornecedores.php');
  }
  if ($nome === '') obra_aviso('Informe o nome do fornecedor.', 'erro');
  elseif ($fid) { obra_q("UPDATE tb_obra_fornecedor SET of_nome=?, of_documento=?, of_telefone=?, of_obs=? WHERE idFornecedor=?", array($nome, $doc, $tel, $obs, $fid)); obra_log($id, 0, 'fornecedor', "Alterou fornecedor $nome"); obra_aviso('Fornecedor atualizado.'); }
  else { obra_q("INSERT INTO tb_obra_fornecedor (of_nome, of_documento, of_telefone, of_obs) VALUES (?,?,?,?)", array($nome, $doc, $tel, $obs)); obra_log($id, 0, 'fornecedor', "Cadastrou fornecedor $nome"); obra_aviso('Fornecedor cadastrado.'); }
  obra_volta('fornecedores.php');
}
$lista = obra_linhas("SELECT f.*, COALESCE(SUM(CASE WHEN l.ol_status = 1 AND l.ol_idObra = ? THEN l.ol_valor END),0) pago, COUNT(CASE WHEN l.ol_status = 1 AND l.ol_idObra = ? THEN 1 END) qtd
  FROM tb_obra_fornecedor f LEFT JOIN tb_obra_lanc l ON l.ol_idFornecedor = f.idFornecedor GROUP BY f.idFornecedor ORDER BY f.of_status DESC, f.of_nome", array($id, $id));
$ed = isset($_GET['editar']) ? obra_linha("SELECT * FROM tb_obra_fornecedor WHERE idFornecedor = ?", array((int)$_GET['editar'])) : null;
obra_topo('Fornecedores', 'forn', $obra);
?>
<h1>Fornecedores e construtoras</h1>
<div class="grid2">
  <div class="box"><h2>Pagamentos nesta obra</h2>
    <?php if (!$lista): ?><div class="vazio"><i class="fa fa-truck"></i><p>Nenhum fornecedor cadastrado.</p></div><?php else: ?>
    <div class="rol"><table class="tab"><tr><th>Fornecedor</th><th class="dir">Pago</th><th></th></tr>
    <?php foreach ($lista as $x): ?><tr style="<?= $x['of_status'] ? '' : 'opacity:.5' ?>">
      <td><b><?= h($x['of_nome']) ?></b><?= $x['of_documento'] ? '<br><small class="clip">' . h($x['of_documento']) . '</small>' : '' ?><?= $x['of_telefone'] ? '<br><small class="clip"><i class="fa fa-phone"></i> ' . h($x['of_telefone']) . '</small>' : '' ?></td>
      <td class="dir"><a class="vs" href="lancamentos.php?forn=<?= $x['idFornecedor'] ?>"><?= obra_moeda($x['pago']) ?></a><br><small class="clip"><?= $x['qtd'] ?> pagamento(s)</small></td>
      <td><?php if ($pode): ?><a class="btn peq" href="fornecedores.php?editar=<?= $x['idFornecedor'] ?>"><i class="fa fa-pencil"></i></a><?php endif; ?></td></tr><?php endforeach; ?>
    </table></div><?php endif; ?>
  </div>
  <?php if ($pode): ?>
  <form class="box f" method="post"><h2><?= $ed ? 'Alterar fornecedor' : 'Cadastrar fornecedor' ?></h2><?= obra_token_campo() ?>
    <?php if ($ed): ?><input type="hidden" name="fid" value="<?= $ed['idFornecedor'] ?>"><?php endif; ?>
    <div class="campo"><label>Nome / razão social</label><input type="text" name="nome" maxlength="150" required value="<?= h($ed['of_nome'] ?? '') ?>"></div>
    <div class="linha"><div class="campo"><label>CNPJ / CPF (opcional)</label><input type="text" name="documento" maxlength="30" value="<?= h($ed['of_documento'] ?? '') ?>"></div>
    <div class="campo"><label>Telefone (opcional)</label><input type="text" name="telefone" maxlength="30" value="<?= h($ed['of_telefone'] ?? '') ?>"></div></div>
    <div class="campo"><label>Observação</label><input type="text" name="obs" maxlength="300" value="<?= h($ed['of_obs'] ?? '') ?>" placeholder="Ex.: loja de material, empreiteiro da laje…"></div>
    <div class="acoes"><button class="btn pri" type="submit"><i class="fa fa-check"></i> Salvar</button>
      <?php if ($ed): ?><a class="btn" href="fornecedores.php">Cancelar</a>
      <button class="btn" type="submit" name="acao" value="status" formnovalidate><?= $ed['of_status'] ? '<i class="fa fa-ban"></i> Desativar' : '<i class="fa fa-check"></i> Reativar' ?></button><?php endif; ?></div>
  </form>
  <?php endif; ?>
</div>
<?php obra_rodape();
