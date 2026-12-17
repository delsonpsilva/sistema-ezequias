<?php
// Conferência pública da carteirinha (QR Code). Mostra só o necessário: nome, nº, congregação e situação.
require_once __DIR__ . '/_tema/dados.php';
$key = preg_replace('/[^a-zA-Z0-9]/', '', (string)($_GET['key'] ?? ''));
$m = null;
if (strlen($key) >= 16) {
  $r = tema_linhas("SELECT m.idMembro, m.mem_nome, m.mem_status, m.mem_foto, MAX(g.cong_nome) cong_nome FROM tb_membro m
    LEFT JOIN tb_complemento c ON c.comp_idMembro = m.idMembro LEFT JOIN tb_congregacao g ON g.idCongregacao = c.comp_congregacao
    WHERE " . (strlen($key) < 40 ? "m.mem_hash LIKE ?" : "m.mem_hash = ?") . " GROUP BY m.idMembro LIMIT 1", array(strlen($key) < 40 ? $key . '%' : $key));
  $m = $r ? $r[0] : null;
  // registro da consulta (mesma tabela usada pelo sistema antigo)
  if ($db = tema_db()) {
    try { $db->prepare("INSERT INTO tb_log_carteirinha (log_idMembro, log_ip, log_browser, log_so, log_status_consulta) VALUES (?,?,?,?,?)")
          ->execute(array($m ? (int)$m['idMembro'] : 0, mb_substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 200), mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 200), '', $m ? ((string)$m['mem_status'] === '1' ? 'Ok' : 'Membro não ativo') : 'Código inválido')); } catch (Throwable $e) {}
  }
}
$ok = $m && (string)$m['mem_status'] === '1';
$foto = ($m && $m['mem_foto'] && stripos($m['mem_foto'], 'default') === false && is_file(__DIR__ . '/' . ltrim($m['mem_foto'], './'))) ? ltrim($m['mem_foto'], './') : '';
?><!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Conferência de carteirinha · @@SIGLA@@</title>
<link rel="stylesheet" href="fa/css/font-awesome.min.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap">
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;font-family:'Plus Jakarta Sans',system-ui,sans-serif;background:linear-gradient(160deg,#1e1b4b,#4c1d95);display:flex;align-items:center;justify-content:center;padding:20px;color:#0f172a}
.c{width:100%;max-width:420px;background:#fff;border-radius:24px;overflow:hidden;box-shadow:0 30px 60px rgba(0,0,0,.35)}
.top{display:flex;align-items:center;gap:12px;padding:18px 20px;border-bottom:1px solid #e2e8f0}.top img{height:46px}.top b{display:block;font-size:15px}.top small{color:#64748b;font-size:12px}
.st{padding:22px 20px;text-align:center;color:#fff}.st i{font-size:40px;display:block;margin-bottom:8px}.st h1{margin:0;font-size:21px}.st p{margin:6px 0 0;opacity:.9;font-size:13.5px}
.ok{background:linear-gradient(135deg,#059669,#10b981)}.aviso{background:linear-gradient(135deg,#d97706,#f59e0b)}.erro{background:linear-gradient(135deg,#dc2626,#ef4444)}
.d{padding:20px;display:flex;gap:16px;align-items:center}.d .f{width:84px;height:104px;border-radius:14px;background:#f1f5f9;object-fit:cover;flex:0 0 auto;display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:30px}
.d dl{margin:0;flex:1;min-width:0}.d dt{font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.05em;font-weight:700;margin-top:8px}.d dt:first-child{margin-top:0}.d dd{margin:2px 0 0;font-weight:700;word-break:break-word}
.rod{padding:14px 20px;background:#f8fafc;color:#64748b;font-size:12px;text-align:center}
</style></head><body>
<div class="c">
  <div class="top"><img src="_tema/img/logo-igreja.png" alt=""><div><b>@@SIGLA@@</b><small>@@IGREJA_NOME@@</small></div></div>
  <?php if (!$m) { ?>
    <div class="st erro"><i class="fa fa-times-circle"></i><h1>Código não encontrado</h1><p>Este código não pertence a nenhum membro da @@SIGLA@@.</p></div>
  <?php } else { ?>
    <div class="st <?= $ok ? 'ok' : 'aviso' ?>"><i class="fa <?= $ok ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i><h1><?= $ok ? 'Membro ativo' : 'Membro não ativo no momento' ?></h1><p><?= $ok ? 'Carteirinha confirmada pela secretaria da igreja.' : 'Procure a secretaria da igreja para mais informações.' ?></p></div>
    <div class="d">
      <?php if ($foto) { ?><img class="f" src="<?= htmlspecialchars($foto) ?>" alt=""><?php } else { ?><div class="f"><i class="fa fa-user"></i></div><?php } ?>
      <dl><dt>Nome</dt><dd><?= htmlspecialchars(mb_convert_case(mb_strtolower($m['mem_nome'], 'UTF-8'), MB_CASE_TITLE, 'UTF-8')) ?></dd>
        <dt>Nº do membro</dt><dd><?= str_pad((string)(int)$m['idMembro'], 6, '0', STR_PAD_LEFT) ?></dd>
        <dt>Congregação</dt><dd><?= htmlspecialchars($m['cong_nome'] ?: 'Templo Sede') ?></dd></dl>
    </div>
  <?php } ?>
  <div class="rod">Consulta feita em <?= date('d/m/Y H:i') ?> · Nenhum documento pessoal é exibido nesta página.</div>
</div>
</body></html>
