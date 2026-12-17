<?php require_once __DIR__ . '/../_guarda.php'; ?><?php
@include_once("../bd/ManipulaDados.php");
@include_once("../verificaSessao.php");
@include_once("../absolut.php");
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
verifica();
testeNivel(1);
require_once __DIR__ . '/../_trava_mes.php';
list($aid, $aniv, $anome) = trava_sessao();
$tk = trava_token();
$msg = ''; $tipoMsg = 'ok';
$rotulos = array('pedido' => 'Pediu liberação', 'aprovado' => 'Autorizou', 'recusado' => 'Recusou', 'encerrado' => 'Encerrou',
  'prorrogado' => 'Prorrogou', 'cancelado' => 'Cancelou o pedido', 'lancamento_entrada' => 'Lançou entrada', 'lancamento_saida' => 'Lançou saída', 'alteracao_entrada' => 'Alterou entrada', 'alteracao_saida' => 'Alterou saída', 'exclusao_entrada' => 'Excluiu entrada', 'exclusao_saida' => 'Excluiu saída');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = (int)@$_POST['id']; $acao = (string)@$_POST['acao'];
  $l = trava_linhas("SELECT * FROM tb_liberacao_mes WHERE idLib = $id LIMIT 1"); $l = $l ? $l[0] : null;
  $resp = trim((string)@$_POST['resposta']);
  if (!trava_token_ok()) { $msg = 'A página expirou. Tente de novo.'; $tipoMsg = 'erro'; }
  elseif (!$l) { $msg = 'Pedido não encontrado.'; $tipoMsg = 'erro'; }
  elseif ($acao === 'aprovar' && $l['lib_status'] === 'pendente') {
    $ini = trim((string)@$_POST['ini']); $fim = trim((string)@$_POST['fim']); $dias = (int)@$_POST['dias'];
    if (!trava_data_ok($ini)) $ini = $l['lib_data_ini'];
    if (!trava_data_ok($fim)) $fim = $l['lib_data_fim'];
    $ate0 = trim((string)@$_POST['ate']);
    if (trava_data_ok($ate0) && $ate0 >= trava_hoje() && $ate0 <= date('Y-m-d', strtotime('+90 days'))) { $dias = max(1, (int)round((strtotime($ate0) - strtotime(trava_hoje())) / 86400)); }
    else { $ate0 = ''; if ($dias < 1 || $dias > 60) $dias = (int)$l['lib_dias']; }
    if ($ini > $fim) { $msg = 'A data inicial não pode ser depois da final.'; $tipoMsg = 'erro'; }
    else {
      $ate = $ate0 ? $ate0 . ' 23:59:59' : date('Y-m-d 23:59:59', strtotime('+' . $dias . ' days'));
      trava_q("UPDATE tb_liberacao_mes SET lib_status = 'aprovado', lib_data_ini = '$ini', lib_data_fim = '$fim', lib_dias = $dias, lib_valido_ate = '$ate', lib_idAdmin = $aid, lib_nomeAdmin = '" . trava_e($anome) . "', lib_resposta = '" . trava_e($resp) . "', lib_respondido = '" . trava_agora() . "' WHERE idLib = $id AND lib_status = 'pendente'");
      trava_log($id, 'aprovado', null, null, 'Período ' . trava_br($ini) . ' a ' . trava_br($fim) . ' até ' . trava_br_dt($ate));
      $msg = 'Autorizado! ' . $l['lib_nomeUsuario'] . ' pode lançar de ' . trava_br($ini) . ' a ' . trava_br($fim) . ' até ' . trava_br_dt($ate) . '.';
    }
  } elseif ($acao === 'recusar' && $l['lib_status'] === 'pendente') {
    trava_q("UPDATE tb_liberacao_mes SET lib_status = 'recusado', lib_idAdmin = $aid, lib_nomeAdmin = '" . trava_e($anome) . "', lib_resposta = '" . trava_e($resp) . "', lib_respondido = '" . trava_agora() . "' WHERE idLib = $id AND lib_status = 'pendente'");
    trava_log($id, 'recusado', null, null, $resp);
    $msg = 'Pedido recusado.';
  } elseif ($acao === 'encerrar' && $l['lib_status'] === 'aprovado') {
    trava_q("UPDATE tb_liberacao_mes SET lib_status = 'encerrado', lib_valido_ate = '" . trava_agora() . "' WHERE idLib = $id");
    trava_log($id, 'encerrado', null, null, 'Encerrado antes do prazo');
    $msg = 'Liberação encerrada. O período voltou a ficar travado.';
  } elseif ($acao === 'prorrogar' && $l['lib_status'] === 'aprovado') {
    $base = ($l['lib_valido_ate'] > trava_agora()) ? $l['lib_valido_ate'] : trava_agora();
    $ate = date('Y-m-d 23:59:59', strtotime($base . ' +5 days'));
    trava_q("UPDATE tb_liberacao_mes SET lib_valido_ate = '$ate' WHERE idLib = $id");
    trava_log($id, 'prorrogado', null, null, 'Novo prazo: ' . trava_br_dt($ate));
    $msg = 'Prazo prorrogado até ' . trava_br_dt($ate) . '.';
  } else { $msg = 'Essa ação não pode mais ser feita (o pedido já mudou de situação).'; $tipoMsg = 'erro'; }
}
$pend = trava_linhas("SELECT * FROM tb_liberacao_mes WHERE lib_status = 'pendente' ORDER BY idLib");
$ativos = trava_linhas("SELECT * FROM tb_liberacao_mes WHERE lib_status = 'aprovado' AND lib_valido_ate >= '" . trava_agora() . "' ORDER BY lib_valido_ate");
$hist = trava_linhas("SELECT * FROM tb_liberacao_mes ORDER BY idLib DESC LIMIT 50");
$logs = trava_linhas("SELECT * FROM tb_liberacao_log ORDER BY idLog DESC LIMIT 100");
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Liberação de Mês - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="shortcut icon" href="../img/favicon.png">
  <script src="../js/jquery.min.js"></script>
  <?= trava_css() ?>
</head>
<body class="hold-transition skin-red sidebar-mini">
<div class="wrapper">
  <?php @include_once("Menu.php"); ?>
  <div class="content-wrapper">
    <div class="tv-wrap">
      <h3 style="margin-top:0">🔓 Liberação de mês da tesouraria</h3>
      <p class="tv-muted">Regra: lança-se só no mês atual (de <?= trava_br(trava_inicio_mes()) ?> até hoje). O mês fecha no último dia. Você, como administrador, lança em qualquer data.</p>
      <?php if ($msg) { ?><div class="tv-msg <?= $tipoMsg ?>"><?= trava_h($msg) ?></div><?php } ?>

      <h4>Pedidos aguardando (<?= count($pend) ?>)</h4>
      <?php if (!$pend) { ?><div class="tv-card" style="border-top-color:#6b7280"><span class="tv-muted">Nenhum pedido aguardando.</span></div><?php } ?>
      <?php foreach ($pend as $p) { ?>
      <div class="tv-card" style="border-top-color:#b45309">
        <b><?= trava_h($p['lib_nomeUsuario']) ?></b> <span class="tv-muted">(<?= trava_nivel_nome((int)$p['lib_nivel']) ?>) — pediu em <?= trava_br_dt($p['lib_criado']) ?></span><br>
        Período pedido: <b><?= trava_br($p['lib_data_ini']) ?> a <?= trava_br($p['lib_data_fim']) ?></b> — prazo pedido: <b><?= (int)$p['lib_dias'] ?> dias</b><br>
        Motivo: <?= nl2br(trava_h($p['lib_motivo'])) ?>
        <form method="post" style="margin-top:12px">
          <input type="hidden" name="tk" value="<?= $tk ?>"><input type="hidden" name="id" value="<?= (int)$p['idLib'] ?>">
          <div class="tv-grid">
            <div class="tv-campo"><label>Liberar do dia</label><input type="date" name="ini" value="<?= trava_h($p['lib_data_ini']) ?>"></div>
            <div class="tv-campo"><label>Até o dia</label><input type="date" name="fim" value="<?= trava_h($p['lib_data_fim']) ?>"></div>
            <div class="tv-campo"><label>Liberar até o dia</label><input type="date" name="ate" min="<?= trava_hoje() ?>" max="<?= date('Y-m-d', strtotime('+90 days')) ?>" value="<?= date('Y-m-d', strtotime('+' . max(1, (int)$p['lib_dias']) . ' days')) ?>"></div>
          </div>
          <div class="tv-campo" style="margin-top:10px"><label>Recado para o usuário (opcional)</label><input type="text" name="resposta" maxlength="250"></div>
          <div class="tv-acoes">
            <button class="tv-btn tv-ok" type="submit" name="acao" value="aprovar">✔ Autorizar</button>
            <button class="tv-btn" type="submit" name="acao" value="recusar" onclick="return confirm('Recusar este pedido?')">✖ Recusar</button>
          </div>
        </form>
      </div>
      <?php } ?>

      <h4>Liberações ativas (<?= count($ativos) ?>)</h4>
      <?php if (!$ativos) { ?><div class="tv-card" style="border-top-color:#6b7280"><span class="tv-muted">Nenhuma liberação ativa.</span></div><?php } ?>
      <?php foreach ($ativos as $a) { ?>
      <div class="tv-card" style="border-top-color:#1a7f37">
        <b><?= trava_h($a['lib_nomeUsuario']) ?></b> <span class="tv-muted">(<?= trava_nivel_nome((int)$a['lib_nivel']) ?>)</span> —
        pode lançar de <b><?= trava_br($a['lib_data_ini']) ?> a <?= trava_br($a['lib_data_fim']) ?></b> até <b><?= trava_br_dt($a['lib_valido_ate']) ?></b>
        <form method="post" class="tv-acoes" style="margin-top:10px">
          <input type="hidden" name="tk" value="<?= $tk ?>"><input type="hidden" name="id" value="<?= (int)$a['idLib'] ?>">
          <button class="tv-btn tv-ama" type="submit" name="acao" value="prorrogar">+5 dias</button>
          <button class="tv-btn tv-sec" type="submit" name="acao" value="encerrar" onclick="return confirm('Encerrar agora e travar o período de novo?')">Encerrar agora</button>
        </form>
      </div>
      <?php } ?>

      <div class="tv-card" style="border-top-color:#6b7280">
        <h4 style="margin-top:0">Histórico de pedidos</h4>
        <div class="tv-rolar"><table class="tv-tab">
          <tr><th>Usuário</th><th>Setor</th><th>Período</th><th>Situação</th><th>Pedido em</th><th>Respondido por</th></tr>
          <?php foreach ($hist as $hh) { ?>
          <tr><td><?= trava_h($hh['lib_nomeUsuario']) ?></td><td><?= trava_nivel_nome((int)$hh['lib_nivel']) ?></td>
            <td><?= trava_br($hh['lib_data_ini']) ?> a <?= trava_br($hh['lib_data_fim']) ?></td><td><?= trava_status_html($hh) ?></td>
            <td><?= trava_br_dt($hh['lib_criado']) ?></td><td><?= trava_h($hh['lib_nomeAdmin']) ?></td></tr>
          <?php } ?>
        </table></div>
      </div>

      <div class="tv-card" style="border-top-color:#6b7280">
        <h4 style="margin-top:0">Registro de uso (o que foi feito com as liberações)</h4>
        <div class="tv-rolar"><table class="tv-tab">
          <tr><th>Quando</th><th>Quem</th><th>Ação</th><th>Data lançada</th><th>Valor</th><th>Detalhe</th></tr>
          <?php foreach ($logs as $g) { ?>
          <tr><td><?= trava_br_dt($g['log_quando']) ?></td><td><?= trava_h($g['log_nomeUsuario']) ?></td>
            <td><?= trava_h(isset($rotulos[$g['log_acao']]) ? $rotulos[$g['log_acao']] : $g['log_acao']) ?></td>
            <td><?= trava_br($g['log_data_lanc']) ?></td>
            <td><?= $g['log_valor'] !== null ? 'R$ ' . number_format((float)$g['log_valor'], 2, ',', '.') : '' ?></td>
            <td><?= trava_h($g['log_detalhe']) ?></td></tr>
          <?php } ?>
        </table></div>
      </div>
    </div>
  </div>
  <?php @include_once("rodape.php"); ?>
</div>
<script src="../js/bootstrap.min.js"></script>
<script src="../js/adminlte.min.js"></script>
</body>
</html>
