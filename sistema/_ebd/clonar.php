<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Cria a área "ebd" a partir das telas de Missões (que já são telas de um caixa só), apontando para o caixa da EBD.
// Uso: php clonar.php /var/www/public_html
$D = rtrim($argv[1], '/'); $src = "$D/missoes"; $dst = "$D/ebd";
require_once "$D/_ebd/base.php";
$cx = ebd_caixa();
if (!is_file("$src/conf.php")) { echo "ERRO: não achei missoes/conf.php\n"; exit(1); }
$pular = array('prestacao-missoes', 'relatorio-ver', 'relatorios-novos', 'lancamentos-congregacoes', 'index', 'conf', 'index_antigo');
@mkdir($dst, 0755, true);
$n = 0; $erros = array();
$guarda = "<?php require_once __DIR__ . '/../_ebd/guarda.php'; ?>";
foreach (glob("$src/*.php") as $f) {
  $nome = basename($f, '.php'); if (in_array($nome, $pular, true)) continue;
  $c = file_get_contents($f);
  $c = preg_replace('/testeNivel\(\s*6\s*\)\s*;/', '/* nivel: guarda da EBD */;', $c);
  $c = preg_replace('/(\$(?:TEMA|AF|CR|FP|LC)_AREA\s*=\s*)([\'"])missoes\2/', '$1\'ebd\'', $c);
  foreach (array('de ' => 'da ', 'DE ' => 'DA ', 'De ' => 'Da ', '' => '') as $de => $da)
    $c = str_replace(array($de . 'Missões', $de . 'MISSÕES', $de . 'missões', $de . "Miss\xF5es", $de . "MISS\xD5ES", $de . "miss\xF5es", $de . 'Miss&otilde;es', $de . 'MISS&Otilde;ES', $de . 'miss&otilde;es'), $da . 'EBD', $c);
  if (strncmp($c, "\xEF\xBB\xBF", 3) === 0) $c = substr($c, 3);
  if (strpos($c, $guarda) === false) $c = $guarda . $c;
  file_put_contents("$dst/$nome.php", $c); $n++;
}
file_put_contents("$dst/conf.php", "<?php require_once __DIR__.'/../_guarda.php'; ?>$guarda<?php\nif (!defined('ID_CAIXA')) define(\"ID_CAIXA\", \"$cx\");\n?>");
copy("$D/_ebd/index_modelo.php", "$dst/index.php");
file_put_contents("$dst/prestacao-ebd.php", "<?php require_once __DIR__ . '/../_guarda.php'; require_once __DIR__ . '/../_ebd/guarda.php'; require __DIR__ . '/../_ebd/prestacao.php';\n");
foreach (glob("$dst/*.php") as $f) { exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($f) . ' 2>&1', $o, $r); if ($r !== 0) $erros[] = basename($f); }
if ($erros) { echo "ERRO de sintaxe em: " . implode(', ', $erros) . "\n"; exit(1); }
echo "  ✓ área da EBD criada com " . ($n + 3) . " telas (caixa $cx)\n";
