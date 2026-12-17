<?php if (!isset($t)) { http_response_code(404); exit; } ?><!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($t) ?> · @@SIGLA@@</title>
<link rel="stylesheet" href="/fa/css/font-awesome.min.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap">
<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:'Plus Jakarta Sans',system-ui,sans-serif;background:#f1f5f9;color:#0f172a;padding:20px}
.c{max-width:440px;text-align:center;background:#fff;border:1px solid #e2e8f0;border-radius:22px;padding:40px 30px;box-shadow:0 10px 30px rgba(15,23,42,.08)}
.i{width:72px;height:72px;margin:0 auto 18px;border-radius:20px;display:flex;align-items:center;justify-content:center;font-size:32px;color:#fff;background:linear-gradient(135deg,#4f46e5,#7c3aed)}
h1{font-size:24px;margin:0 0 8px}p{color:#64748b;margin:0 0 24px;line-height:1.6}
a{display:inline-block;padding:12px 20px;border-radius:12px;background:#4f46e5;color:#fff;text-decoration:none;font-weight:700}</style></head>
<body><div class="c"><div class="i"><i class="fa fa-compass"></i></div><h1><?= htmlspecialchars($t) ?></h1><p><?= htmlspecialchars($m) ?></p><a href="/verificaLogin"><i class="fa fa-home"></i> Voltar ao sistema</a></div></body></html>
