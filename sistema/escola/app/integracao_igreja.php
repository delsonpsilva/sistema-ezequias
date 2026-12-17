<?php
// Integração EBD <-> cadastro da igreja (@@HOST_SISTEMA@@) — 01/11/2026
// O cadastro da igreja é o mestre: o aluno da EBD fica ligado ao membro pelo código (alunos.id_membro).
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (defined('IG_OK')) return;
define('IG_OK', 1);

function ig_cfg() {
  static $c = null;
  if ($c === null) { $c = @include dirname(__DIR__) . '/_ponte_auditoria_chave.php'; if (!is_array($c)) $c = array(); }
  return $c;
}
/* ------------------------- banco da EBD ------------------------- */
function ig_conexao_arquivo($arq) {
  ob_start();
  try { include $arq; } catch (Throwable $e) { }
  ob_end_clean();
  $vars = get_defined_vars();
  foreach ($vars as $v) { if ($v instanceof mysqli) return $v; }
  if (isset($host, $user, $pass, $db)) { $x = @new mysqli($host, $user, $pass, $db, isset($port) ? (int)$port : 3306); if (!$x->connect_errno) return $x; }
  return null;
}
function ig_db() {
  static $c = null;
  if ($c) return $c;
  if (isset($GLOBALS['conn']) && $GLOBALS['conn'] instanceof mysqli) $c = $GLOBALS['conn'];
  else { $cfg = ig_cfg(); if (!empty($cfg['db'])) { $d = getcwd(); chdir(dirname($cfg['db'])); $c = ig_conexao_arquivo($cfg['db']); chdir($d); } }
  if (!$c) throw new Exception('Sem conexão com o banco da EBD');
  $c->set_charset('utf8');
  return $c;
}
function ig_q($sql, $p = array()) {
  $st = ig_db()->prepare($sql);
  if (!$st) throw new Exception(ig_db()->error);
  if ($p) { $t = ''; foreach ($p as $x) $t .= is_int($x) ? 'i' : 's'; $st->bind_param($t, ...$p); }
  $st->execute();
  $r = $st->get_result();
  if ($r === false) return $st->affected_rows;
  $l = array(); while ($x = $r->fetch_assoc()) $l[] = $x;
  return $l;
}
function ig_instalar() {
  static $f = false; if ($f) return; $f = true;
  $tem = array(); foreach (ig_q("SHOW COLUMNS FROM alunos") as $c) $tem[] = $c['Field'];
  if (!in_array('id_membro', $tem, true)) ig_db()->query("ALTER TABLE alunos ADD COLUMN id_membro INT NULL DEFAULT NULL, ADD KEY ix_alunos_membro (id_membro)");
  if (!in_array('vinculo', $tem, true)) ig_db()->query("ALTER TABLE alunos ADD COLUMN vinculo VARCHAR(12) NULL DEFAULT NULL");
  ig_db()->query("CREATE TABLE IF NOT EXISTS ig_vinculo_log (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, aluno_id INT NOT NULL, id_membro INT NULL, acao VARCHAR(30) NOT NULL,
    antes VARCHAR(255) NULL, depois VARCHAR(255) NULL, usuario VARCHAR(120) NULL, quando DATETIME NOT NULL, KEY ix_ig_aluno (aluno_id)
  ) DEFAULT CHARSET=utf8");
}
function ig_usuario() {
  if (function_exists('eu')) { $u = @eu(); if (is_array($u) && !empty($u['nome'])) return (string)$u['nome']; }
  return 'sistema';
}
function ig_log($alunoId, $idMembro, $acao, $antes = '', $depois = '') {
  try { ig_q("INSERT INTO ig_vinculo_log (aluno_id, id_membro, acao, antes, depois, usuario, quando) VALUES (?,?,?,?,?,?,?)",
             array((int)$alunoId, $idMembro === null ? null : (int)$idMembro, $acao, mb_substr((string)$antes, 0, 250), mb_substr((string)$depois, 0, 250), ig_usuario(), date('Y-m-d H:i:s'))); } catch (Throwable $e) { }
}
/* ------------------------- nomes ------------------------- */
function ig_norm($s) {
  $s = mb_strtoupper(trim((string)$s), 'UTF-8');
  $s = strtr($s, array('Á'=>'A','À'=>'A','Â'=>'A','Ã'=>'A','Ä'=>'A','É'=>'E','È'=>'E','Ê'=>'E','Ë'=>'E','Í'=>'I','Ì'=>'I','Î'=>'I','Ï'=>'I',
    'Ó'=>'O','Ò'=>'O','Ô'=>'O','Õ'=>'O','Ö'=>'O','Ú'=>'U','Ù'=>'U','Û'=>'U','Ü'=>'U','Ç'=>'C','Ñ'=>'N'));
  $s = preg_replace('/[^A-Z0-9 ]/', ' ', $s);
  return trim(preg_replace('/\s+/', ' ', $s));
}
// Semelhança entre nomes (0 a 100): palavras em comum + primeiro nome + semelhança de letras
function ig_parecido($a, $b) {
  $a = ig_norm($a); $b = ig_norm($b);
  if ($a === '' || $b === '') return 0;
  if ($a === $b) return 100;
  $ign = array('DA', 'DE', 'DO', 'DAS', 'DOS', 'E');
  $pa = array_values(array_diff(explode(' ', $a), $ign)); $pb = array_values(array_diff(explode(' ', $b), $ign));
  if (!$pa || !$pb) return 0;
  $comum = 0;
  foreach ($pa as $w) foreach ($pb as $v) { if ($w === $v || (strlen($w) === 1 && $v[0] === $w) || (strlen($v) === 1 && $w[0] === $v)) { $comum++; break; } }
  $tok = $comum / max(count($pa), count($pb));
  similar_text($a, $b, $pct);
  $p = 55 * $tok + 35 * ($pct / 100) + ($pa[0] === $pb[0] ? 10 : 0);
  return (int)round(min(99, $p));
}
/* ------------------------- membros da igreja (mesmo banco) ------------------------- */
// A Escola Dominical vive no mesmo banco do sistema da igreja, entao o cadastro de
// membros e lido direto, sem ponte pela internet e sem chave. Traz so o que a Escola
// precisa: codigo, nome, nascimento, sexo, congregacao e situacao.
function ig_membros($forcar = false) {
  static $mem = null;
  if ($mem !== null && !$forcar) return $mem;
  $sql = "SELECT m.idMembro AS id, TRIM(m.mem_nome) AS nome, m.mem_nascimento AS nasc, m.mem_sexo AS sexo,
                 TRIM(COALESCE(c.cong_nome, '')) AS cong, COALESCE(s.status_valor, '') AS situacao
            FROM tb_membro m
            LEFT JOIN tb_complemento p ON p.comp_idMembro = m.idMembro
            LEFT JOIN tb_congregacao c ON c.idCongregacao = p.comp_congregacao
            LEFT JOIN tb_status s ON s.idStatus = m.mem_status
           WHERE m.idMembro > 1
           ORDER BY m.mem_nome";
  $r = @ig_db()->query($sql);
  if (!$r) throw new Exception('Nao consegui ler o cadastro de membros da igreja.');
  $mem = array();
  while ($x = $r->fetch_assoc()) {
    $n = trim((string)$x['nasc']); $iso = '';
    if (preg_match('#^(\\d{4})-(\\d{2})-(\\d{2})#', $n, $d) && checkdate((int)$d[2], (int)$d[3], (int)$d[1])) $iso = "$d[1]-$d[2]-$d[3]";
    elseif (preg_match('#^(\\d{1,2})/(\\d{1,2})/(\\d{4})#', $n, $d) && checkdate((int)$d[2], (int)$d[1], (int)$d[3])) $iso = sprintf('%04d-%02d-%02d', $d[3], $d[2], $d[1]);
    $sx = trim((string)$x['sexo']);
    $sx = ($sx === '1' || strtoupper($sx) === 'M' || stripos($sx, 'masc') === 0) ? 'M'
        : (($sx === '2' || strtoupper($sx) === 'F' || stripos($sx, 'fem') === 0) ? 'F' : '');
    $mem[(int)$x['id']] = array('id' => (int)$x['id'], 'nome' => $x['nome'], 'nasc' => $iso,
                                'sexo' => $sx, 'cong' => (string)$x['cong'], 'situacao' => (string)$x['situacao']);
  }
  return $mem;
}
/* ------------------------- ligação ------------------------- */
// Liga o aluno ao membro e traz do cadastro da igreja o nome (e o nascimento, se a EBD não tiver)
function ig_ligar($alunoId, $idMembro, $acao = 'ligar') {
  ig_instalar();
  $mem = ig_membros();
  $idMembro = (int)$idMembro;
  if (!isset($mem[$idMembro])) return array(false, 'Membro não encontrado no cadastro da igreja.');
  $al = ig_q("SELECT id, nome_aluno, data_nascimento, id_membro FROM alunos WHERE id = ?", array((int)$alunoId));
  if (!$al) return array(false, 'Aluno não encontrado.');
  $al = $al[0];
  $outro = ig_q("SELECT id, nome_aluno FROM alunos WHERE id_membro = ? AND id <> ? LIMIT 1", array($idMembro, (int)$alunoId));
  if ($outro) return array(false, 'Este membro já está ligado a outro aluno da EBD (aluno nº ' . $outro[0]['id'] . ' - ' . $outro[0]['nome_aluno'] . ').');
  $m = $mem[$idMembro];
  $nasc = $al['data_nascimento'];
  if ((!$nasc || $nasc === '0000-00-00') && $m['nasc']) $nasc = $m['nasc'];
  ig_q("UPDATE alunos SET id_membro = ?, vinculo = 'membro', nome_aluno = ?, data_nascimento = ? WHERE id = ?",
       array($idMembro, mb_substr($m['nome'], 0, 100), ($nasc && $nasc !== '0000-00-00') ? $nasc : null, (int)$alunoId));
  ig_log($alunoId, $idMembro, $acao, $al['nome_aluno'], $m['nome']);
  return array(true, 'Aluno ligado ao membro nº ' . $idMembro . ' (' . $m['nome'] . ').');
}
function ig_desligar($alunoId, $naoMembro = false) {
  ig_instalar();
  $al = ig_q("SELECT id, nome_aluno, id_membro FROM alunos WHERE id = ?", array((int)$alunoId));
  if (!$al) return array(false, 'Aluno não encontrado.');
  ig_q("UPDATE alunos SET id_membro = NULL, vinculo = ? WHERE id = ?", array($naoMembro ? 'nao_membro' : null, (int)$alunoId));
  ig_log($alunoId, $al[0]['id_membro'], $naoMembro ? 'nao_membro' : 'desligar', $al[0]['nome_aluno'], '');
  return array(true, $naoMembro ? 'Marcado como "não é membro da igreja".' : 'Ligação desfeita.');
}
// Liga sozinho quem tem nome idêntico a UM único membro (ignora acentos e maiúsculas)
function ig_ligar_identicos() {
  ig_instalar();
  $mem = ig_membros();
  $porNome = array();
  foreach ($mem as $m) $porNome[ig_norm($m['nome'])][] = (int)$m['id'];
  $ligados = array(); foreach (ig_q("SELECT id_membro FROM alunos WHERE id_membro IS NOT NULL") as $r) $ligados[(int)$r['id_membro']] = 1;
  $n = 0;
  foreach (ig_q("SELECT id, nome_aluno FROM alunos WHERE id_membro IS NULL AND (vinculo IS NULL OR vinculo = '')") as $a) {
    $k = ig_norm($a['nome_aluno']);
    if (isset($porNome[$k]) && count($porNome[$k]) === 1 && empty($ligados[$porNome[$k][0]])) {
      $r = ig_ligar($a['id'], $porNome[$k][0], 'ligar_auto');
      if ($r[0]) { $n++; $ligados[$porNome[$k][0]] = 1; }
    }
  }
  return $n;
}
// Mantém o nome igual ao da igreja (a igreja manda). Devolve quantos nomes foram atualizados.
function ig_sincronizar() {
  ig_instalar();
  $mem = ig_membros();
  $n = 0;
  foreach (ig_q("SELECT id, nome_aluno, data_nascimento, id_membro FROM alunos WHERE id_membro IS NOT NULL") as $a) {
    $m = isset($mem[(int)$a['id_membro']]) ? $mem[(int)$a['id_membro']] : null;
    if (!$m) continue;
    $novo = mb_substr($m['nome'], 0, 100);
    $nasc = $a['data_nascimento'];
    $trocaNasc = (!$nasc || $nasc === '0000-00-00') && $m['nasc'];
    if ($a['nome_aluno'] !== $novo || $trocaNasc) {
      ig_q("UPDATE alunos SET nome_aluno = ?" . ($trocaNasc ? ", data_nascimento = ?" : "") . " WHERE id = ?",
           $trocaNasc ? array($novo, $m['nasc'], (int)$a['id']) : array($novo, (int)$a['id']));
      if ($a['nome_aluno'] !== $novo) { ig_log($a['id'], $a['id_membro'], 'sincronizar_nome', $a['nome_aluno'], $novo); $n++; }
    }
  }
  @touch(sys_get_temp_dir() . '/ig_ultima_sinc');
  return $n;
}
function ig_sincronizar_se_preciso() {
  $f = sys_get_temp_dir() . '/ig_ultima_sinc';
  if (is_file($f) && filemtime($f) > time() - 3600) return;
  try { ig_sincronizar(); } catch (Throwable $e) { @touch($f); }
}

/* ------------------------- gancho na tela aluno.php ------------------------- */
// Chamado logo depois do app/nucleo.php no aluno.php. Não muda a lógica de gravação da tela:
// coloca a busca de membros no campo do nome e, depois que a tela grava, liga o aluno ao membro escolhido.
function ig_gancho_aluno() {
  try { ig_instalar(); } catch (Throwable $e) { return; }
  ig_sincronizar_se_preciso();
  if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($_POST['ig_id_membro']) && in_array($_POST['acao'] ?? '', array('criar', 'salvar'), true)) {
    $idM = (int)$_POST['ig_id_membro'];
    $acao = $_POST['acao'];
    $idAluno = (int)($_POST['id'] ?? 0);
    $nome = trim((string)($_POST['nome_aluno'] ?? ''));
    register_shutdown_function(function () use ($idM, $acao, $idAluno, $nome) {
      try {
        $id = $idAluno;
        if ($acao === 'criar') {
          $r = ig_q("SELECT id FROM alunos WHERE nome_aluno = ? AND id_membro IS NULL ORDER BY id DESC LIMIT 1", array($nome));
          $id = $r ? (int)$r[0]['id'] : 0;
        }
        if ($id > 0) ig_ligar($id, $idM, $acao === 'criar' ? 'ligar_cadastro' : 'ligar_edicao');
      } catch (Throwable $e) { @error_log('[integracao-igreja] ' . $e->getMessage()); }
    });
  }
  ob_start(function ($html) {
    if (stripos($html, '<html') === false) return $html;
    $v = @filemtime(dirname(__DIR__) . '/integracao-igreja.js');
    $tag = '<script src="integracao-igreja.js?v=' . $v . '" defer></script>';
    return stripos($html, '</body>') !== false ? preg_replace('#</body>#i', $tag . '</body>', $html, 1) : $html . $tag;
  });
}
