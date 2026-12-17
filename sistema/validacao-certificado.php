<?php
/** Página pública de conferência de certificado (lida pelo QR Code). */
@include_once __DIR__ . '/bd/ManipulaDados.php';
if (class_exists('ManipulaDados')) { $c = new ManipulaDados(); }

$key = isset($_GET['key']) ? preg_replace('/[^a-zA-Z0-9]/', '', $_GET['key']) : '';
$d = null;
if ($key !== '' && function_exists('mysql_query')) {
    $q = @mysql_query("SELECT cert_tipo, cert_nome, cert_data, cert_livro, cert_folha, cert_numero
                       FROM tb_certificado WHERE cert_hash LIKE '" . addslashes($key) . "%' LIMIT 1");
    if ($q) $d = @mysql_fetch_assoc($q);
}
function vc_data($x) { $t = strtotime((string)$x); return $t ? date('d/m/Y', $t) : '—'; }
?>
<!DOCTYPE html><html lang="pt-br"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Conferência de certificado</title>
<link rel="shortcut icon" href="img/favicon.png">
<style>
 body{margin:0;background:#eef1f5;font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#2c3338}
 .cx{max-width:460px;margin:7vh auto;background:#fff;border-radius:12px;box-shadow:0 10px 30px rgba(20,30,50,.12);overflow:hidden}
 .tp{padding:26px 24px 18px;text-align:center;border-bottom:1px solid #eef0f3}
 .tp img{height:64px}
 .st{padding:22px 24px;text-align:center}
 .ok{color:#2e7d32;font-size:19px;font-weight:700}
 .no{color:#b23b2e;font-size:19px;font-weight:700}
 .ds{color:#7b858e;font-size:13px;margin-top:6px;line-height:1.5}
 table{width:100%;border-collapse:collapse;margin-top:6px}
 td{padding:11px 24px;border-top:1px solid #f0f2f5;font-size:15px}
 td.r{color:#8a939b;width:42%}
 .pe{padding:16px 24px 24px;text-align:center;color:#9aa3ab;font-size:12px;line-height:1.5}
</style></head><body>
<div class="cx">
  <div class="tp"><img src="img/commom/logo.png" alt=""></div>
  <?php if ($d) { ?>
    <div class="st"><div class="ok">✓ Certificado autêntico</div>
      <div class="ds">Emitido pela @@IGREJA_NOME@@.</div></div>
    <table>
      <tr><td class="r">Tipo</td><td><?= $d['cert_tipo'] === 'batismo' ? 'Certificado de Batismo' : 'Certificado de Dedicação (apresentação de criança)' ?></td></tr>
      <tr><td class="r">Nome</td><td><b><?= htmlspecialchars($d['cert_nome'], ENT_QUOTES, 'UTF-8') ?></b></td></tr>
      <tr><td class="r">Data</td><td><?= vc_data($d['cert_data']) ?></td></tr>
      <tr><td class="r">Registro</td><td>Livro <?= str_pad($d['cert_livro'], 2, '0', STR_PAD_LEFT) ?> · Folha <?= str_pad($d['cert_folha'], 3, '0', STR_PAD_LEFT) ?> · Nº <?= str_pad($d['cert_numero'], 4, '0', STR_PAD_LEFT) ?></td></tr>
    </table>
  <?php } else { ?>
    <div class="st"><div class="no">Certificado não localizado</div>
      <div class="ds">O código lido não consta no registro da secretaria. Confira se o QR Code foi lido por inteiro ou procure a secretaria da igreja.</div></div>
  <?php } ?>
  <div class="pe">Esta página mostra apenas os dados de conferência do documento.</div>
</div>
</body></html>
