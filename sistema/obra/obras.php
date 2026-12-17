<?php
require_once __DIR__ . '/_base.php';
if (!obra_admin()) { obra_aviso('Só o pastor presidente gerencia obras e acessos.', 'erro'); obra_volta('index.php'); }

if (obra_post_ok()) {
  $acao = $_POST['acao'] ?? '';
  $oid = (int)($_POST['oid'] ?? 0);
  if ($acao === 'salvar') {
    $nome = mb_substr(trim($_POST['nome'] ?? ''), 0, 150);
    $desc = mb_substr(trim($_POST['descricao'] ?? ''), 0, 600);
    $orc = obra_valor_br($_POST['orcamento'] ?? '');
    $ini = obra_data_ok($_POST['inicio'] ?? '') ? $_POST['inicio'] : null;
    if ($nome === '') { obra_aviso('Informe o nome da obra.', 'erro'); obra_volta('obras.php' . ($oid ? '?editar=' . $oid : '?nova=1')); }
    if ($oid) { obra_q("UPDATE tb_obra SET obr_nome=?, obr_descricao=?, obr_orcamento=?, obr_inicio=? WHERE idObra=?", array($nome, $desc, $orc, $ini, $oid)); obra_log($oid, 0, 'obra', "Dados da obra atualizados (orçamento " . obra_moeda($orc) . ")"); obra_aviso('Obra atualizada.'); }
    else { obra_q("INSERT INTO tb_obra (obr_nome, obr_descricao, obr_orcamento, obr_inicio, obr_criado_por) VALUES (?,?,?,?,?)", array($nome, $desc, $orc, $ini, obra_uid())); $oid = (int)obra_db()->lastInsertId(); obra_log($oid, 0, 'obra', "Caixa da obra criado: $nome"); $_SESSION['obra_atual'] = $oid; obra_aviso('Caixa da obra criado! Agora libere o acesso de quem vai lançar.'); }
    obra_volta('obras.php?editar=' . $oid);
  }
  if ($acao === 'encerrar' && $oid) { obra_q("UPDATE tb_obra SET obr_status = 0, obr_fim = CURDATE() WHERE idObra = ?", array($oid)); obra_log($oid, 0, 'obra', 'Obra encerrada'); obra_aviso('Obra encerrada. O caixa fica só para consulta e relatórios.'); obra_volta('obras.php?editar=' . $oid); }
  if ($acao === 'reabrir' && $oid) { obra_q("UPDATE tb_obra SET obr_status = 1, obr_fim = NULL WHERE idObra = ?", array($oid)); obra_log($oid, 0, 'obra', 'Obra reaberta'); obra_aviso('Obra reaberta para lançamentos.'); obra_volta('obras.php?editar=' . $oid); }
  if ($acao === 'acesso' && $oid) {
    $uid = (int)($_POST['usuario'] ?? 0); $papel = ($_POST['papel'] ?? '') === 'tesoureiro' ? 'tesoureiro' : 'consulta';
    if ($uid) { obra_q("REPLACE INTO tb_obra_acesso (oa_idObra, oa_idUsuario, oa_papel) VALUES (?,?,?)", array($oid, $uid, $papel)); obra_log($oid, 0, 'acesso', obra_usuario_nome($uid) . ' liberado como ' . ($papel === 'tesoureiro' ? 'Tesoureiro da Construção' : 'Somente consulta')); obra_aviso('Acesso liberado para ' . obra_usuario_nome($uid) . '.'); }
    obra_volta('obras.php?editar=' . $oid);
  }
  if ($acao === 'tirar' && $oid) {
    $uid = (int)($_POST['usuario'] ?? 0);
    obra_q("DELETE FROM tb_obra_acesso WHERE oa_idObra = ? AND oa_idUsuario = ?", array($oid, $uid)); obra_log($oid, 0, 'acesso', 'Acesso retirado de ' . obra_usuario_nome($uid)); obra_aviso('Acesso retirado.');
    obra_volta('obras.php?editar=' . $oid);
  }
}

$obras = obra_linhas("SELECT * FROM tb_obra ORDER BY obr_status DESC, obr_criado_em DESC");
$ed = isset($_GET['editar']) ? obra_get((int)$_GET['editar']) : null;
$nova = isset($_GET['nova']) || !$obras;
$obraTopo = $ed ?: (obra_atual(false));
obra_topo('Obras e acessos', 'obras', $obraTopo);
?>
<h1>Obras e acessos</h1>
<div class="aviso info"><i class="fa fa-shield"></i> Cada obra tem um caixa próprio, separado do caixa da igreja: não aparece para o tesoureiro da igreja nem entra no demonstrativo ou no relatório do Conselho Fiscal. Só vê quem você liberar aqui.</div>
<div class="grid2">
  <div>
    <div class="box"><div class="acoes" style="justify-content:space-between"><h2 style="margin:0">Obras</h2><a class="btn pri peq" href="obras.php?nova=1"><i class="fa fa-plus"></i> Nova obra</a></div>
      <?php if (!$obras): ?><p class="clip">Nenhuma obra ainda. Crie a primeira ao lado.</p><?php endif; ?>
      <table class="tab" style="margin-top:8px"><?php foreach ($obras as $o): $t = obra_totais($o['idObra']); ?>
        <tr><td><a href="obras.php?editar=<?= $o['idObra'] ?>"><b><?= h($o['obr_nome']) ?></b></a> <?= $o['obr_status'] ? '<span class="tag e">ATIVA</span>' : '<span class="tag c">ENCERRADA</span>' ?><br><small class="clip">Saldo <?= obra_moeda($t['saldo']) ?> · <?= $t['qtd'] ?> lançamentos</small></td>
          <td class="dir"><a class="btn peq" href="index.php?obra=<?= $o['idObra'] ?>">Abrir caixa</a></td></tr><?php endforeach; ?></table>
    </div>
    <?php if ($ed): $hist = obra_linhas("SELECT * FROM tb_obra_log WHERE lg_idObra = ? ORDER BY idLog DESC LIMIT 60", array($ed['idObra'])); ?>
    <div class="box"><h2><i class="fa fa-history"></i> Histórico geral (últimos 60)</h2>
      <div class="rol" style="max-height:420px;overflow:auto"><table class="tab"><?php foreach ($hist as $hh): ?><tr><td style="white-space:nowrap;font-size:12px"><?= date('d/m/y H:i', strtotime($hh['lg_em'])) ?></td><td style="font-size:13px"><b><?= h(obra_usuario_nome($hh['lg_idUsuario'])) ?></b> · <?= h(str_replace('_', ' ', $hh['lg_acao'])) ?><?= $hh['lg_idLanc'] ? ' <a href="lancamento.php?id=' . $hh['lg_idLanc'] . '&obra=' . $ed['idObra'] . '">nº ' . $hh['lg_idLanc'] . '</a>' : '' ?><br><span class="clip"><?= h($hh['lg_detalhe']) ?></span></td></tr><?php endforeach; ?></table></div>
    </div><?php endif; ?>
  </div>
  <div>
    <?php if ($ed || $nova): ?>
    <form class="box f" method="post"><h2><?= $ed ? 'Dados da obra' : 'Criar caixa de uma nova obra' ?></h2><?= obra_token_campo() ?><input type="hidden" name="acao" value="salvar"><?php if ($ed): ?><input type="hidden" name="oid" value="<?= $ed['idObra'] ?>"><?php endif; ?>
      <div class="campo"><label>Nome da obra</label><input type="text" name="nome" maxlength="150" required value="<?= h($ed['obr_nome'] ?? '') ?>" placeholder="Ex.: Construção do Anexo (salas da EBD e residência)"></div>
      <div class="campo"><label>Descrição (opcional)</label><textarea name="descricao" maxlength="600"><?= h($ed['obr_descricao'] ?? '') ?></textarea></div>
      <div class="linha"><div class="campo"><label>Orçamento previsto (R$)</label><input type="text" class="moeda" name="orcamento" value="<?= $ed && $ed['obr_orcamento'] > 0 ? obra_num($ed['obr_orcamento']) : '' ?>" placeholder="opcional"></div>
      <div class="campo"><label>Início da obra</label><input type="date" name="inicio" value="<?= h($ed['obr_inicio'] ?? '') ?>"></div></div>
      <div class="acoes"><button class="btn pri" type="submit"><i class="fa fa-check"></i> <?= $ed ? 'Salvar' : 'Criar caixa' ?></button>
        <?php if ($ed): ?><?= $ed['obr_status'] ? '<button class="btn" name="acao" value="encerrar" formnovalidate data-confirma="Encerrar esta obra? O caixa fica só para consulta (pode reabrir depois).">' . '<i class="fa fa-flag-checkered"></i> Encerrar obra</button>' : '<button class="btn" name="acao" value="reabrir" formnovalidate><i class="fa fa-undo"></i> Reabrir obra</button>' ?><?php endif; ?></div>
    </form>
    <?php endif; ?>
    <?php if ($ed):
      $acessos = obra_linhas("SELECT a.*, u.usu_nome FROM tb_obra_acesso a LEFT JOIN tb_usuario u ON u.idUsuario = a.oa_idUsuario WHERE a.oa_idObra = ? ORDER BY a.oa_papel DESC, u.usu_nome", array($ed['idObra']));
      $usuarios = obra_linhas("SELECT idUsuario, usu_nome FROM tb_usuario WHERE usu_status = 1 ORDER BY usu_nome"); ?>
    <div class="box"><h2><i class="fa fa-key"></i> Quem pode usar este caixa</h2>
      <p class="clip" style="margin-top:0">O pastor presidente sempre vê tudo. <b>Tesoureiro da Construção</b> lança entradas e saídas, anexa comprovantes e tira relatórios (alterar ou excluir vai para sua aprovação). <b>Somente consulta</b> só vê e imprime.</p>
      <table class="tab"><?php if (!$acessos): ?><tr><td class="clip">Ninguém liberado ainda.</td></tr><?php endif; ?>
      <?php foreach ($acessos as $a): ?><tr><td><b><?= h($a['usu_nome'] ?: 'Usuário #' . $a['oa_idUsuario']) ?></b><br><span class="tag <?= $a['oa_papel'] === 'tesoureiro' ? 'a' : 'c' ?>"><?= $a['oa_papel'] === 'tesoureiro' ? 'TESOUREIRO DA CONSTRUÇÃO' : 'SOMENTE CONSULTA' ?></span></td>
        <td class="dir"><form method="post"><?= obra_token_campo() ?><input type="hidden" name="acao" value="tirar"><input type="hidden" name="oid" value="<?= $ed['idObra'] ?>"><input type="hidden" name="usuario" value="<?= $a['oa_idUsuario'] ?>"><button class="btn peq" data-confirma="Retirar o acesso desta pessoa?"><i class="fa fa-times"></i> Retirar</button></form></td></tr><?php endforeach; ?></table>
      <form class="f" method="post" style="margin-top:14px"><?= obra_token_campo() ?><input type="hidden" name="acao" value="acesso"><input type="hidden" name="oid" value="<?= $ed['idObra'] ?>">
        <div class="linha"><div class="campo"><label>Pessoa (usuário do sistema)</label><select name="usuario" required><option value="">— escolha —</option><?php foreach ($usuarios as $u): ?><option value="<?= $u['idUsuario'] ?>"><?= h($u['usu_nome']) ?></option><?php endforeach; ?></select></div>
        <div class="campo"><label>Função</label><select name="papel"><option value="tesoureiro">Tesoureiro da Construção</option><option value="consulta">Somente consulta</option></select></div></div>
        <button class="btn pri" type="submit"><i class="fa fa-unlock"></i> Liberar acesso</button>
        <p class="clip" style="font-size:13px">A pessoa precisa ter login no sistema. Para criar um login novo só para a construção, cadastre-a em Departamentos/Usuários e depois libere aqui.</p>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php obra_rodape();
