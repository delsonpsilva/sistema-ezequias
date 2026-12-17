<?php
// Aniversariantes do dia para o site institucional. Precisa da chave do telão.
//   ?k=CHAVE                 -> JSON
//   ?k=CHAVE&formato=card     -> card pronto para colocar no site (iframe)
require_once __DIR__ . '/_tema/config.php';
$k = (string)($_GET['k'] ?? '');
if (!telao_chave_ok($k)) { http_response_code(403); header('Content-Type: application/json'); echo '{"erro":"chave inválida"}'; exit; }
$base = 'https://' . ($_SERVER['HTTP_HOST'] ?? '@@HOST_SISTEMA@@') . '/';
$l = array();
foreach (telao_aniversariantes() as $r) {
  $f = ($r['foto'] && stripos($r['foto'], 'default') === false && is_file(__DIR__ . '/' . ltrim($r['foto'], './'))) ? $base . ltrim($r['foto'], './') : null;
  $l[] = array('nome' => mb_convert_case(mb_strtolower(trim($r['nome']), 'UTF-8'), MB_CASE_TITLE, 'UTF-8'), 'congregacao' => $r['cong'] ?: 'Templo Sede', 'foto' => $f);
}
if (($_GET['formato'] ?? '') !== 'card') {
  header('Content-Type: application/json; charset=utf-8'); header('Access-Control-Allow-Origin: *'); header('Cache-Control: max-age=300');
  echo json_encode(array('data' => date('Y-m-d'), 'aniversariantes' => $l), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}
header('Cache-Control: max-age=300');
?><!DOCTYPE html><html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;700;800&display=swap">
<style>body{margin:0;font-family:'Plus Jakarta Sans',system-ui,sans-serif}.c{border-radius:18px;overflow:hidden;background:#fff;border:1px solid #e2e8f0;box-shadow:0 8px 24px rgba(15,23,42,.08)}
.h{padding:16px 18px;color:#fff;background:linear-gradient(120deg,#4f46e5,#db2777)}.h b{font-size:17px;display:block}.h small{opacity:.9}
ul{list-style:none;margin:0;padding:6px 14px 12px}li{display:flex;align-items:center;gap:12px;padding:9px 0;border-bottom:1px solid #f1f5f9}li:last-child{border:0}
.f{width:44px;height:44px;border-radius:50%;object-fit:cover;flex:0 0 auto;background:linear-gradient(135deg,#6366f1,#ec4899);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800}
li b{display:block;font-size:14px;color:#0f172a}li small{color:#64748b;font-size:12px}.v{padding:18px;color:#64748b;text-align:center}</style></head><body>
<div class="c"><div class="h"><b>🎉 Aniversariantes de hoje</b><small><?= htmlspecialchars(tema_data_extenso()) ?></small></div>
<?php if (!$l) echo '<div class="v">Hoje não temos aniversariantes.</div>'; else { echo '<ul>'; foreach ($l as $r) { echo '<li>' . ($r['foto'] ? '<img class="f" src="' . htmlspecialchars($r['foto']) . '" alt="">' : '<span class="f">' . htmlspecialchars(tema_iniciais($r['nome'])) . '</span>') . '<span><b>' . htmlspecialchars($r['nome']) . '</b><small>' . htmlspecialchars($r['congregacao']) . '</small></span></li>'; } echo '</ul>'; } ?>
</div></body></html>
