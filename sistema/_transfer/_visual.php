<?php
// Cabecalho e rodape das telas do modulo (serve admin/, tesouraria/ e tesouro/)
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }

function tr_topo($titulo, $icone = 'fa-exchange', $sub = '', $chip = '') {
?>
<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titulo) ?></title>
<link rel="stylesheet" href="../_tema/fontawesome/css/font-awesome.min.css">
<style>
:root{--ind:#4f46e5;--bd:#e5e7eb;--tx:#1f2937;--mut:#6b7280;--bg:#f8fafc}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--tx);font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;font-size:15px;line-height:1.5}
.wrap{max-width:1060px;margin:0 auto;padding:18px}
.topo{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px}
.topo h1{font-size:21px;margin:0;font-weight:700}
.topo .sub{color:var(--mut);font-size:13px;width:100%;margin-top:-4px}
.voltar{margin-left:auto;color:var(--ind);text-decoration:none;font-weight:600;font-size:14px}
.cartao{background:#fff;border:1px solid var(--bd);border-radius:14px;padding:18px;margin-bottom:16px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
.cartao h2{font-size:16px;margin:0 0 14px;font-weight:700}
.linha{display:flex;gap:12px;flex-wrap:wrap}
.campo{flex:1 1 180px;min-width:150px;margin-bottom:12px}
.campo label{display:block;font-size:12px;font-weight:600;color:var(--mut);margin-bottom:4px;text-transform:uppercase;letter-spacing:.02em}
.campo input,.campo select,.campo textarea{width:100%;padding:9px 11px;border:1px solid var(--bd);border-radius:9px;font-size:14px;font-family:inherit;background:#fff;color:var(--tx)}
.campo input:focus,.campo select:focus,.campo textarea:focus{outline:2px solid #c7d2fe;border-color:var(--ind)}
.dica{font-size:12px;color:var(--mut);margin-top:3px}
button{padding:9px 16px;border:0;border-radius:9px;background:var(--ind);color:#fff;font-size:14px;font-weight:600;cursor:pointer;font-family:inherit}
button:hover{filter:brightness(1.08)}
button.fraco{background:#fff;color:var(--tx);border:1px solid var(--bd)}
button.bom{background:#047857}
button.ruim{background:#b91c1c}
.aviso{padding:12px 14px;border-radius:10px;margin-bottom:16px;font-size:14px;border:1px solid}
.aviso.ok{background:#ecfdf5;border-color:#a7f3d0;color:#065f46}
.aviso.erro{background:#fef2f2;border-color:#fecaca;color:#991b1b}
.t{width:100%;border-collapse:collapse;font-size:14px}
.t th{text-align:left;font-size:11px;text-transform:uppercase;color:var(--mut);padding:8px 10px;border-bottom:2px solid var(--bd);letter-spacing:.03em}
.t td{padding:11px 10px;border-bottom:1px solid #f1f5f9;vertical-align:top}
.t tr:last-child td{border-bottom:0}
.tag{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700;color:#fff}
.val{font-weight:700;white-space:nowrap}
.cam{font-size:13px;color:var(--mut)}
.cam b{color:var(--tx);font-weight:600}
.acoes{display:flex;gap:6px;flex-wrap:wrap}
.acoes form{margin:0}
.vazio{text-align:center;padding:34px 16px;color:var(--mut)}
.chip{display:inline-block;background:#fef3c7;color:#92400e;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:700}
.chaves{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:10px}
.chave{display:flex;gap:10px;align-items:flex-start;border:1px solid var(--bd);border-radius:11px;padding:12px;background:#fff;cursor:pointer}
.chave input{margin-top:3px;width:17px;height:17px;flex:0 0 auto;accent-color:var(--ind)}
.chave b{display:block;font-size:14px}
.chave span{font-size:12px;color:var(--mut);line-height:1.4}
@media print{
  body{background:#fff}
  .wrap{max-width:none;padding:0}
  .naoimprime,.voltar,.acoes,button{display:none !important}
  .cartao{border:0;box-shadow:none;padding:0;margin:0 0 12px;break-inside:avoid}
  .t th{border-bottom:1px solid #000}
  .t td{border-bottom:1px solid #ddd}
  .tag{color:#000 !important;background:none !important;padding:0;font-weight:700}
}
@media(max-width:700px){.t thead{display:none}.t td{display:block;border:0;padding:3px 0}.t tr{display:block;border-bottom:1px solid var(--bd);padding:12px 0}}
</style>
</head>
<body>
<div class="wrap">
  <div class="topo">
    <h1><i class="fa <?= h($icone) ?>"></i> <?= h($titulo) ?></h1>
    <a class="voltar" href="index.php">&larr; Voltar</a>
    <?php if ($sub !== '' || $chip !== ''): ?>
      <div class="sub"><?= h($sub) ?><?php if ($chip !== ''): ?> &nbsp;<span class="chip"><?= h($chip) ?></span><?php endif; ?></div>
    <?php endif; ?>
  </div>
<?php
}

function tr_rodape() {
  echo "</div>\n</body>\n</html>\n";
}
