<?php
// Seção EBD da Auditoria do Membro: consulta a ponte do sistema da EBD. Incluído por _aud/pagina.php.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/_ezequias/escola.php';
$__dados = array('nome' => isset($nome) ? $nome : '', 'id' => isset($id) ? (int)$id : 0, 'nasc' => isset($m['mem_nascimento']) ? au_data_iso($m['mem_nascimento']) : '');

// Escola Dominical na mesma instalacao: consulta por include, sem internet nem chave
$__local = ez_escola_ponte('ponte-auditoria.php', $__dados);
if (is_array($__local) && is_array($__local[1])) {
  $__d = $__local[1];
} else {
  $__cfg = @include __DIR__ . '/ebd_chave.php';
  if (!is_array($__cfg) || empty($__cfg['chave'])) return false;
  $__post = http_build_query(array('chave' => $__cfg['chave']) + $__dados);
  $__resp = false;
if (function_exists('curl_init')) {
  $__c = curl_init($__cfg['url']);
  curl_setopt_array($__c, array(CURLOPT_POST => true, CURLOPT_POSTFIELDS => $__post, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 3));
  $__resp = curl_exec($__c); curl_close($__c);
} else {
  $__resp = @file_get_contents($__cfg['url'], false, stream_context_create(array('http' => array('method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\n", 'content' => $__post, 'timeout' => 6))));
}
  $__d = $__resp ? json_decode($__resp, true) : null;
}
if (!is_array($__d) || empty($__d['ok'])) { echo '<p class="au-nada">O sistema da EBD não respondeu agora. Tente abrir a ficha de novo em instantes.</p>'; return array('ok' => 0); }
$__pct = function ($a, $b) { $a = (int)$a; $b = (int)$b; return $b > 0 ? round($a * 100 / $b) . '%' : '—'; };
if (!$__d['alunos'] && !$__d['professor']) {
  echo '<p class="au-nada">Não está matriculado na EBD (nenhum aluno com este nome no sistema da EBD).</p>';
}
foreach ($__d['professor'] as $__p) au_linha('Professor(a) da EBD', $__p['classe'] . ($__p['status'] !== 'ATIVO' ? ' (inativo)' : ''));
foreach ($__d['alunos'] as $__a) {
  $__f = $__a['freq']; $__f12 = $__a['freq12'];
  echo '<div style="margin:4px 0 8px"><span class="au-tag ' . ($__a['status'] === 'ATIVO' ? 'ok' : 'cinza') . '">Aluno ' . au_h(mb_strtolower($__a['status'], 'UTF-8')) . '</span> ';
  if (!empty($__a['ligado'])) echo '<span class="au-tag ok" title="Ligado pelo código do membro (integração EBD x igreja)">ligado ao cadastro</span> ';
  elseif ($__a['nasc_confere'] === false) echo '<span class="au-tag amarelo" title="O nome é igual, mas a data de nascimento na EBD é diferente">confira: nascimento diferente</span>';
  echo '</div>';
  au_linha('Classe', $__a['classe']);
  if (!empty($__a['codigo'])) au_linha('Código na EBD', $__a['codigo']);
  if ($__a['matriculas']) { $__x = array(); foreach ($__a['matriculas'] as $__mt) $__x[] = $__mt['trimestre'] . 'º/' . $__mt['ano'] . ($__mt['status'] !== 'MATRICULADO' ? ' (' . mb_strtolower($__mt['status'], 'UTF-8') . ')' : ''); au_linha('Matrículas', implode(', ', array_slice($__x, 0, 8))); }
  if ($__f12 && (int)$__f12['aulas'] > 0) au_linha('Frequência (12 meses)', (int)$__f12['presentes'] . ' de ' . (int)$__f12['aulas'] . ' aulas · ' . $__pct($__f12['presentes'], $__f12['aulas']));
  if ($__f && (int)$__f['aulas'] > 0) {
    au_linha('Frequência (desde ' . au_data($__f['primeira']) . ')', (int)$__f['presentes'] . ' de ' . (int)$__f['aulas'] . ' aulas · ' . $__pct($__f['presentes'], $__f['aulas']));
    au_linha('Última presença', au_data($__f['ultima']));
    au_linha('Trouxe Bíblia / revista', $__pct($__f['biblia'], $__f['presentes']) . ' / ' . $__pct($__f['revista'], $__f['presentes']) . ' das presenças');
    if ((float)$__f['oferta'] > 0) au_linha('Ofertas na EBD', au_moeda($__f['oferta']));
  } else au_linha('Frequência', 'nenhuma chamada registrada');
}
return array('ok' => 1);
