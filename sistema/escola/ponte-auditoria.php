<?php
// Ponte EBD -> Auditoria do Membro (@@HOST_SISTEMA@@). Só responde com a chave secreta.
// Devolve apenas: matrícula, classe, frequência e se é professor. Nada de telefone, endereço etc.
if (!defined('EZ_PONTE_LOCAL')) header('Content-Type: application/json; charset=utf-8');
if (!defined('EZ_PONTE_LOCAL')) header('X-Robots-Tag: noindex, nofollow');
// Chamada por include, da propria instalacao (ver escola/app/ponte_local.php):
// a resposta volta por excecao e nao precisa de chave, porque nao sai do servidor.
if (!class_exists('EzPonteSaida')) {
  class EzPonteSaida extends Exception {
    public $cod; public $dados;
    public function __construct($cod, $dados) { $this->cod = $cod; $this->dados = $dados; parent::__construct('ponte'); }
  }
}
if (!function_exists('pa_sai')) {
  function pa_sai($cod, $dados) {
    if (defined('EZ_PONTE_LOCAL')) throw new EzPonteSaida($cod, $dados);
    http_response_code($cod); echo json_encode($dados, JSON_UNESCAPED_UNICODE); exit;
  }
}
$cfg = @include __DIR__ . '/_ponte_auditoria_chave.php';
if (!is_array($cfg)) $cfg = array();
if (!defined('EZ_PONTE_LOCAL')) {
  if (empty($cfg['chave']) || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(404); echo '{}'; exit; }
  $ch = isset($_POST['chave']) ? (string)$_POST['chave'] : '';
  if (!hash_equals($cfg['chave'], $ch)) { usleep(400000); http_response_code(403); echo json_encode(array('ok' => false, 'erro' => 'chave')); exit; }
}

function pe_norm($s) {
  $s = mb_strtoupper(trim((string)$s), 'UTF-8');
  $s = strtr($s, array('Á'=>'A','À'=>'A','Â'=>'A','Ã'=>'A','Ä'=>'A','É'=>'E','È'=>'E','Ê'=>'E','Ë'=>'E','Í'=>'I','Ì'=>'I','Î'=>'I','Ï'=>'I',
    'Ó'=>'O','Ò'=>'O','Ô'=>'O','Õ'=>'O','Ö'=>'O','Ú'=>'U','Ù'=>'U','Û'=>'U','Ü'=>'U','Ç'=>'C','Ñ'=>'N'));
  return preg_replace('/\s+/', ' ', $s);
}
function pe_conexao($arq) {
  ob_start();
  try { include $arq; } catch (Throwable $e) { }
  ob_end_clean();
  $vars = get_defined_vars();
  foreach ($vars as $v) { if ($v instanceof mysqli) return $v; }
  foreach ($vars as $v) { if ($v instanceof PDO) return $v; }
  if (isset($host, $user, $pass, $db)) { $c = @new mysqli($host, $user, $pass, $db, isset($port) ? (int)$port : 3306); if (!$c->connect_errno) return $c; }
  return null;
}
// a conexao fica guardada numa funcao, e nao numa variavel global: assim a ponte
// funciona tanto chamada pela internet quanto incluida de dentro de outra funcao
if (!function_exists('pe_con')) {
  function pe_con($nova = null) { static $c = null; if ($nova !== null) $c = $nova; return $c; }
}
$con = null;
if (!empty($cfg['db']) && is_file($cfg['db'])) {
  try { $dir = getcwd(); chdir(dirname($cfg['db'])); $con = pe_conexao($cfg['db']); chdir($dir); } catch (Throwable $e) { }
}
if (!$con) {   // mesma instalacao: usa a conexao da propria Escola Dominical
  try { $dir = getcwd(); chdir(__DIR__); $con = pe_conexao(__DIR__ . '/db.php'); chdir($dir); } catch (Throwable $e) { }
}
if (!$con) pa_sai(500, array('ok' => false, 'erro' => 'banco'));
pe_con($con);
function pe_q($sql, $p = array()) {
  $con = pe_con();
  if ($con instanceof PDO) { $st = $con->prepare($sql); $st->execute($p); return $st->fetchAll(PDO::FETCH_ASSOC); }
  $st = $con->prepare($sql);
  if ($p) { $t = ''; foreach ($p as $x) $t .= is_int($x) ? 'i' : 's'; $st->bind_param($t, ...$p); }
  $st->execute(); $r = $st->get_result(); $l = array();
  while ($x = $r->fetch_assoc()) $l[] = $x;
  return $l;
}
if ($con instanceof mysqli) $con->set_charset('utf8');

$nome = pe_norm(isset($_POST['nome']) ? $_POST['nome'] : '');
$nasc = isset($_POST['nasc']) ? (string)$_POST['nasc'] : '';
if (mb_strlen($nome) < 3 && (int)($_POST['id'] ?? 0) <= 0) pa_sai(200, array('ok' => true, 'alunos' => array(), 'professor' => array()));

$classes = array();
foreach (pe_q("SELECT id, nome_classe FROM classes") as $c) $classes[(int)$c['id']] = $c['nome_classe'];
$cl = function ($id) use ($classes) { return isset($classes[(int)$id]) ? $classes[(int)$id] : ($id ? 'Classe ' . (int)$id : '—'); };

$alunos = array();
$idMembro = (int)($_POST['id'] ?? 0);
$temVinc = false;
foreach (pe_q("SHOW COLUMNS FROM alunos LIKE 'id_membro'") as $x) $temVinc = true;
$selVinc = $temVinc ? ", id_membro" : ", NULL AS id_membro";
foreach (pe_q("SELECT id, nome_aluno, classe_id, status, data_nascimento, codigo_ebd, data_batismo, data_conversao, novo_convertido" . $selVinc . " FROM alunos") as $a) {
  // Ligado pelo código do membro (integração); se o aluno ainda não estiver ligado a ninguém, cai na comparação pelo nome
  if ($idMembro > 0 && (int)$a['id_membro'] === $idMembro) { }
  elseif (!$a['id_membro'] && pe_norm($a['nome_aluno']) === $nome) { }
  else continue;
  $aid = (int)$a['id'];
  $mat = array();
  foreach (pe_q("SELECT ano, trimestre, classe_id, status FROM matriculas_trimestrais WHERE aluno_id = ? ORDER BY ano DESC, trimestre DESC", array($aid)) as $mt)
    $mat[] = array('ano' => (int)$mt['ano'], 'trimestre' => (int)$mt['trimestre'], 'classe' => $cl($mt['classe_id']), 'status' => $mt['status']);
  $fr = pe_q("SELECT COUNT(*) AS aulas, SUM(presente = 1) AS presentes, SUM(presente = 1 AND tem_biblia = 1) AS biblia, SUM(presente = 1 AND tem_revista = 1) AS revista,
                     SUM(chegou_cedo = 1) AS cedo, COALESCE(SUM(valor_oferta),0) AS oferta, MAX(CASE WHEN presente = 1 THEN data_aula END) AS ultima, MIN(data_aula) AS primeira
              FROM registros_presenca WHERE aluno_id = ?", array($aid));
  $f12 = pe_q("SELECT COUNT(*) AS aulas, SUM(presente = 1) AS presentes FROM registros_presenca WHERE aluno_id = ? AND data_aula >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)", array($aid));
  $anos = pe_q("SELECT YEAR(data_aula) AS ano, COUNT(*) AS aulas, SUM(presente = 1) AS presentes FROM registros_presenca WHERE aluno_id = ? GROUP BY YEAR(data_aula) ORDER BY ano DESC", array($aid));
  $alunos[] = array(
    'ligado' => $idMembro > 0 && (int)$a['id_membro'] === $idMembro, 'codigo' => $a['codigo_ebd'], 'classe' => $cl($a['classe_id']), 'status' => $a['status'],
    'nasc_confere' => ($nasc !== '' && $a['data_nascimento'] && $a['data_nascimento'] !== '0000-00-00') ? ($a['data_nascimento'] === $nasc) : null,
    'matriculas' => $mat, 'freq' => $fr ? $fr[0] : null, 'freq12' => $f12 ? $f12[0] : null, 'anos' => $anos,
  );
}
$prof = array();
foreach (pe_q("SELECT nome_professor, classe_id, status FROM professores") as $p) {
  if (pe_norm($p['nome_professor']) === $nome) $prof[] = array('classe' => $cl($p['classe_id']), 'status' => $p['status']);
}
pa_sai(200, array('ok' => true, 'alunos' => $alunos, 'professor' => $prof));
