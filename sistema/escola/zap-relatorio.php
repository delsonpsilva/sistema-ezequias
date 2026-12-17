<?php
// VOX ZAP — entrega ao sistema da igreja o relatório do domingo (os mesmos números do telão), em texto para o WhatsApp.
// Só responde com a chave secreta. Não altera nada na EBD.
header('Content-Type: application/json; charset=utf-8'); header('X-Robots-Tag: noindex, nofollow');
$cfg = @include __DIR__ . '/_zap_ebd_chave.php';
if (!is_array($cfg) || empty($cfg['chave']) || !hash_equals((string)$cfg['chave'], (string)(isset($_POST['k']) ? $_POST['k'] : ''))) { http_response_code(403); echo '{"ok":false}'; exit; }
register_shutdown_function(function () { if (!defined('ZAP_REL_FIM')) { while (ob_get_level()) ob_end_clean(); echo '{"ok":false,"erro":"a EBD interrompeu o carregamento"}'; } });
ob_start();
try {
  require_once __DIR__ . '/app/extras.php';
  $data = (string)(isset($_POST['data']) ? $_POST['data'] : '');
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
    $hoje = date('Y-m-d');
    $data = (int)date('w') === 0 ? $hoje : (string)db_val("SELECT MAX(data_aula) FROM registros_presenca WHERE data_aula <= ?", array($hoje), '');
  }
  $classes = db_all("SELECT id, nome_classe, congregacao_id FROM classes ORDER BY id");
  $rk = $data !== '' ? ranking_domingo($data, $classes) : array();
  $T = array('pres' => 0, 'mat' => 0, 'visit' => 0, 'oferta' => 0.0, 'biblias' => 0, 'revistas' => 0); $com = array();
  foreach ($rk as $r) { foreach (array('pres', 'visit', 'biblias', 'revistas') as $k) $T[$k] += $r[$k]; $T['oferta'] += $r['oferta']; if ($r['tem']) { $T['mat'] += $r['mat']; $com[] = $r; } }
  $tit = function ($s) { return mb_convert_case(mb_strtolower(trim((string)$s), 'UTF-8'), MB_CASE_TITLE, 'UTF-8'); };
  $texto = '';
  if ($com) {
    $aus = max(0, $T['mat'] - $T['pres']); $pct = $T['mat'] ? min(100, (int)round($T['pres'] / $T['mat'] * 100)) : 0;
    $texto = "📖 *Relatório da EBD — " . date('d/m/Y', strtotime($data)) . "*\n\n"
      . "👥 Matriculados: *{$T['mat']}*\n✅ Presentes: *{$T['pres']}* ($pct%)\n❌ Ausentes: *$aus*\n🙋 Visitantes: *{$T['visit']}*\n🧮 Total no domingo: *" . ($T['pres'] + $T['visit']) . "*\n"
      . "📕 Bíblias: *{$T['biblias']}*   📘 Revistas: *{$T['revistas']}*\n💰 Ofertas: *R$ " . number_format($T['oferta'], 2, ',', '.') . "*\n\n*Por classe*\n";
    $linhas = array(); foreach ($classes as $c) foreach ($rk as $r) if ((int)$r['id'] === (int)$c['id']) {
      if ($r['tem']) $linhas[] = '• ' . $tit($r['nome']) . ": {$r['pres']} de {$r['mat']} ({$r['pct']}%)" . ($r['visit'] ? ", {$r['visit']} visit." : '');
      elseif ($r['mat']) $linhas[] = '• ' . $tit($r['nome']) . ': sem chamada'; }
    $texto .= implode("\n", $linhas);
    if (count($com) >= 2) $texto .= "\n\n🏆 Classe destaque: *" . $tit($com[0]['nome']) . "* ({$com[0]['pct']}%)";
    $texto .= "\n\n_Escola Bíblica Dominical · @@SIGLA@@_";
  }
  ob_end_clean(); define('ZAP_REL_FIM', 1);
  echo json_encode(array('ok' => true, 'tem' => (bool)$com, 'data' => $data, 'texto' => $texto), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) { while (ob_get_level()) ob_end_clean(); define('ZAP_REL_FIM', 1); echo '{"ok":false,"erro":"falha ao montar o relatório"}'; }
