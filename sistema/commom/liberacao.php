<?php require_once __DIR__ . '/../_guarda.php'; ?><?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require_once __DIR__ . '/../_trava_mes.php';
list($uid, $niv, $unome) = trava_sessao();
if ($niv === 1) { header('Location: ../admin/liberacoes.php'); exit; }
$areas = array(2 => '../tesouraria/', 4 => '../tesouro/', 6 => '../missoes/', 7 => '../departamento/');
$voltar = isset($areas[$niv]) ? $areas[$niv] : '../';
$tk = trava_token();
$msg = ''; $tipoMsg = 'ok';
$inicioMes = trava_inicio_mes();
$padraoIni = date('Y-m-01', strtotime($inicioMes . ' -1 month'));
$padraoFim = date('Y-m-d', strtotime($inicioMes . ' -1 day'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $acao = (string)@$_POST['acao'];
  if (!trava_token_ok()) { $msg = 'A página expirou. Tente de novo.'; $tipoMsg = 'erro'; }
  elseif ($acao === 'pedir') {
    $ini = trim((string)@$_POST['ini']); $fim = trim((string)@$_POST['fim']);
    $ate = trim((string)@$_POST['ate']); $dias = trava_data_ok($ate) ? (int)round((strtotime($ate) - strtotime(trava_hoje())) / 86400) : 0; $mot = trim((string)@$_POST['motivo']);
    $limite = date('Y-m-d', strtotime('-24 months'));
    if (!trava_data_ok($ini) || !trava_data_ok($fim)) { $msg = 'Informe as duas datas do período.'; $tipoMsg = 'erro'; }
    elseif ($ini > $fim) { $msg = 'A data inicial não pode ser depois da data final.'; $tipoMsg = 'erro'; }
    elseif ($fim >= $inicioMes) { $msg = 'O mês atual já está aberto. Peça liberação só de datas antes de ' . trava_br($inicioMes) . '.'; $tipoMsg = 'erro'; }
    elseif ($ini < $limite) { $msg = 'Período muito antigo (máximo de 2 anos).'; $tipoMsg = 'erro'; }
    elseif ($dias < 1 || $dias > 30) { $msg = 'Escolha até que dia precisa da liberação (de amanhã até 30 dias).'; $tipoMsg = 'erro'; }
    elseif (strlen($mot) < 5) { $msg = 'Explique o motivo do pedido.'; $tipoMsg = 'erro'; }
    elseif (trava_linhas("SELECT idLib FROM tb_liberacao_mes WHERE lib_idUsuario = $uid AND lib_status = 'pendente' LIMIT 1")) { $msg = 'Você já tem um pedido aguardando o administrador.'; $tipoMsg = 'erro'; }
    else {
      trava_q("INSERT INTO tb_liberacao_mes (lib_idUsuario, lib_nomeUsuario, lib_nivel, lib_data_ini, lib_data_fim, lib_motivo, lib_dias, lib_status, lib_criado) VALUES ($uid, '" . trava_e($unome) . "', $niv, '$ini', '$fim', '" . trava_e($mot) . "', $dias, 'pendente', '" . trava_agora() . "')");
      $novo = (int)@mysql_insert_id();
      trava_log($novo, 'pedido', null, null, 'Período ' . trava_br($ini) . ' a ' . trava_br($fim) . ', ' . $dias . ' dias');
      $msg = 'Pedido enviado! Assim que o administrador autorizar, o período fica liberado para você.';
    }
  } elseif ($acao === 'cancelar') {
    $id = (int)@$_POST['id'];
    trava_q("UPDATE tb_liberacao_mes SET lib_status = 'cancelado', lib_respondido = '" . trava_agora() . "' WHERE idLib = $id AND lib_idUsuario = $uid AND lib_status = 'pendente'");
    trava_log($id, 'cancelado', null, null, 'Pedido cancelado pelo próprio usuário');
    $msg = 'Pedido cancelado.';
  }
}
$ativas = trava_liberacoes_ativas($uid);
$meus = trava_linhas("SELECT * FROM tb_liberacao_mes WHERE lib_idUsuario = $uid ORDER BY idLib DESC LIMIT 20");
?><!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Liberação de mês - @@IGREJA_NOME_CURTO@@</title>
<link rel="shortcut icon" href="../img/favicon.png">
<?= trava_css() ?>
</head>
<body style="background:#f3f4f6;margin:0">
<div class="tv-wrap">
  <p><a href="<?= $voltar ?>" style="color:#b71c1c;text-decoration:none;font-weight:600">← Voltar para o sistema</a></p>
  <?php if ($msg) { ?><div class="tv-msg <?= $tipoMsg ?>"><?= trava_h($msg) ?></div><?php } ?>
  <?php foreach ($ativas as $a) { ?>
    <div class="tv-card" style="border-top-color:#1a7f37">
      <h3>✅ Liberação ativa</h3>
      Você pode lançar com datas de <b><?= trava_br($a['lib_data_ini']) ?></b> a <b><?= trava_br($a['lib_data_fim']) ?></b> até <b><?= trava_br_dt($a['lib_valido_ate']) ?></b>.
    </div>
  <?php } ?>
  <div class="tv-card">
    <h2>🔓 Pedir liberação de mês</h2>
    <p class="tv-muted">O mês atual (desde <b><?= trava_br($inicioMes) ?></b>) está aberto. Os meses anteriores ficam fechados. Informe o período que precisa lançar ou corrigir; o administrador autoriza por alguns dias.</p>
    <form method="post">
      <input type="hidden" name="tk" value="<?= $tk ?>"><input type="hidden" name="acao" value="pedir">
      <div class="tv-grid">
        <div class="tv-campo"><label>Do dia</label><input type="date" name="ini" value="<?= $padraoIni ?>" max="<?= $padraoFim ?>" required></div>
        <div class="tv-campo"><label>Até o dia</label><input type="date" name="fim" value="<?= $padraoFim ?>" max="<?= $padraoFim ?>" required></div>
        <div class="tv-campo"><label>Preciso até o dia</label>
          <input type="date" name="ate" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" max="<?= date('Y-m-d', strtotime('+30 days')) ?>" value="<?= date('Y-m-d', strtotime('+5 days')) ?>" required></div>
      </div>
      <div class="tv-campo" style="margin-top:12px"><label>Motivo</label><textarea name="motivo" rows="3" required placeholder="Ex.: faltou lançar as entradas do culto de 28/09"></textarea></div>
      <div class="tv-acoes"><button class="tv-btn" type="submit">Enviar pedido ao administrador</button></div>
    </form>
  </div>
  <div class="tv-card" style="border-top-color:#6b7280">
    <h3>Meus pedidos</h3>
    <?php if (!$meus) { ?><p class="tv-muted">Nenhum pedido ainda.</p><?php } else { ?>
    <div class="tv-rolar"><table class="tv-tab">
      <tr><th>Período</th><th>Pedido em</th><th>Situação</th><th>Resposta</th><th></th></tr>
      <?php foreach ($meus as $m) { ?>
      <tr>
        <td><?= trava_br($m['lib_data_ini']) ?> a <?= trava_br($m['lib_data_fim']) ?></td>
        <td><?= trava_br_dt($m['lib_criado']) ?></td>
        <td><?= trava_status_html($m) ?></td>
        <td><?= trava_h($m['lib_resposta']) ?></td>
        <td><?php if ($m['lib_status'] === 'pendente') { ?>
          <form method="post" style="margin:0"><input type="hidden" name="tk" value="<?= $tk ?>"><input type="hidden" name="acao" value="cancelar"><input type="hidden" name="id" value="<?= (int)$m['idLib'] ?>"><button class="tv-btn tv-sec" style="padding:5px 10px;font-size:12px" type="submit">Cancelar</button></form>
        <?php } ?></td>
      </tr>
      <?php } ?>
    </table></div>
    <?php } ?>
  </div>
</div>
</body>
</html>
