<?php
/** Tela de atualizacao do sistema - so para o administrador geral. */
require_once dirname(__DIR__) . '/verificaSessao.php';
criarSessao();
if (!isset($_SESSION['nomeUsuario']) || (int) ($_SESSION['nivelUsuario'] ?? 0) !== 1) {
    header('Location: ../login'); exit;
}
require_once dirname(__DIR__) . '/conf.php';
require_once __DIR__ . '/atualizador.php';

$acao = $_POST['acao'] ?? '';
$relato = array(); $ok = null;
if ($acao === 'atualizar') { list($ok, $relato) = ez_atualizar(); }
if ($acao === 'automatico') {
    $lig = isset($_POST['ligado']) ? '1' : '0';
    @file_put_contents(EZ_RAIZ . '/_ezequias/atualizacao-automatica.txt', $lig);
}
$auto = @file_get_contents(EZ_RAIZ . '/_ezequias/atualizacao-automatica.txt');
$auto = ($auto === false) ? '1' : trim($auto);
$nov = ez_ver_novidade();
$log = @file_get_contents(EZ_RAIZ . '/_ezequias/historico/atualizacoes.log');
$log = $log ? array_slice(array_filter(explode("\n", trim($log))), -8) : array();
?><!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Atualização do sistema</title>
<style>
 :root{--azul:#1e3a8a;--azul2:#2563eb;--cinza:#f1f5f9}
 *{box-sizing:border-box} body{margin:0;background:var(--cinza);color:#0f172a;
   font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}
 .capa{background:var(--azul);color:#fff;padding:22px 20px}
 .capa h1{margin:0;font-size:20px} .capa a{color:#c7d2fe;font-size:13px;text-decoration:none}
 .caixa{max-width:720px;margin:18px auto 40px;background:#fff;border-radius:12px;
   box-shadow:0 6px 18px rgba(15,23,42,.08);padding:24px}
 h2{font-size:16px;color:var(--azul);margin:22px 0 10px;padding-bottom:7px;border-bottom:2px solid var(--cinza)}
 h2:first-child{margin-top:0}
 .linha{display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--cinza);font-size:15px}
 .nova{background:#eff6ff;border-left:4px solid var(--azul2);padding:12px 14px;border-radius:6px;margin:12px 0}
 .igual{background:#f0fdf4;border-left:4px solid #16a34a;padding:12px 14px;border-radius:6px;margin:12px 0}
 .ruim{background:#fef2f2;border-left:4px solid #dc2626;padding:12px 14px;border-radius:6px;margin:12px 0}
 button{padding:11px 18px;background:var(--azul);color:#fff;border:0;border-radius:8px;
   font-size:15px;font-weight:600;cursor:pointer} button:hover{background:var(--azul2)}
 ul{margin:8px 0 0 18px;padding:0} li{margin:3px 0;font-size:14px}
 .obs{font-size:13px;color:#64748b;margin-top:6px}
 pre{background:#f8fafc;border:1px solid #e2e8f0;border-radius:7px;padding:10px;font-size:12.5px;overflow:auto}
</style></head><body>
<div class="capa"><h1>Atualização do sistema</h1><a href="../admin/">voltar para a Central</a></div>
<div class="caixa">

<?php if ($ok !== null): ?>
  <div class="<?= $ok ? 'igual' : 'ruim' ?>"><b><?= $ok ? 'Atualização concluída.' : 'A atualização não foi aplicada.' ?></b>
    <ul><?php foreach ($relato as $r) echo '<li>' . htmlspecialchars($r) . '</li>'; ?></ul>
  </div>
<?php endif; ?>

<h2>Situação</h2>
<div class="linha"><span>Versão instalada nesta igreja</span><b><?= htmlspecialchars(ez_versao_instalada()) ?></b></div>
<?php if (!empty($nov['erro'])): ?>
  <div class="ruim">Não consegui conferir se há versão nova: <?= htmlspecialchars($nov['erro']) ?>.<br>
  <span class="obs">O sistema continua funcionando normalmente. Isso costuma ser falta de acesso à internet no servidor.</span></div>
<?php else: ?>
  <div class="linha"><span>Versão disponível</span><b><?= htmlspecialchars($nov['versao']) ?></b></div>
  <?php if ($nov['tem_novidade']): ?>
    <div class="nova"><b>Existe uma versão nova.</b>
      <?php if (!empty($nov['notas'])): ?><br><?= htmlspecialchars($nov['notas']) ?><?php endif; ?>
      <form method="post" style="margin-top:12px"><input type="hidden" name="acao" value="atualizar">
        <button type="submit">Atualizar agora</button></form>
      <div class="obs">Antes de mexer em qualquer arquivo, o sistema guarda uma cópia do que vai mudar.
        Se algo der errado no meio, ele volta sozinho para a versão de agora.</div>
    </div>
  <?php else: ?>
    <div class="igual">O sistema já está na versão mais nova.</div>
  <?php endif; ?>
<?php endif; ?>

<h2>Atualização automática</h2>
<form method="post">
  <input type="hidden" name="acao" value="automatico">
  <label><input type="checkbox" name="ligado" value="1" <?= $auto === '1' ? 'checked' : '' ?>>
    Conferir e aplicar as atualizações sozinho, de madrugada</label>
  <div class="obs">Mesmo ligada, a atualização automática nunca toca na configuração da igreja,
    no banco de dados, nas fotos nem nos anexos — só no código do sistema.</div>
  <button type="submit" style="margin-top:12px">Salvar</button>
</form>

<h2>O que já foi atualizado</h2>
<?php if ($log): ?><pre><?= htmlspecialchars(implode("\n", $log)) ?></pre>
<?php else: ?><p class="obs">Nenhuma atualização registrada ainda.</p><?php endif; ?>
</div></body></html>
