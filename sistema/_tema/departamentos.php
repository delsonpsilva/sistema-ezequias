<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Módulo Departamentos — tabelas próprias, criadas automaticamente na primeira vez.
// Não altera nenhuma tabela antiga (só acrescenta o nível 7 "Departamento" em tb_nivel).
if (defined('TEMA_DEP_OK')) return;
define('TEMA_DEP_OK', 1);
require_once __DIR__ . '/dados.php';
require_once __DIR__ . '/areas.php';
@include_once __DIR__ . '/../conf.php';

define('NIVEL_DEPARTAMENTO', 7);

function dep_instalar() {
  static $ok = false;
  if ($ok) return true;
  $db = tema_db(); if (!$db) return false;
  try {
    $tem = $db->query("SHOW TABLES LIKE 'tb_departamento_usuario'")->fetchColumn();
    if (!$tem) {
      $db->exec("CREATE TABLE IF NOT EXISTS tb_departamento (
        idDepartamento INT AUTO_INCREMENT PRIMARY KEY,
        dep_nome VARCHAR(120) NOT NULL,
        dep_descricao VARCHAR(300) NOT NULL DEFAULT '',
        dep_cor VARCHAR(10) NOT NULL DEFAULT '#db2777',
        dep_icone VARCHAR(40) NOT NULL DEFAULT 'fa-users',
        dep_status TINYINT NOT NULL DEFAULT 1,
        dep_create_time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
      ) DEFAULT CHARSET=utf8mb4");
      $db->exec("CREATE TABLE IF NOT EXISTS tb_departamento_membro (
        idDepMembro INT AUTO_INCREMENT PRIMARY KEY,
        dm_idDepartamento INT NOT NULL,
        dm_idMembro INT NOT NULL,
        dm_funcao VARCHAR(100) NOT NULL DEFAULT '',
        dm_create_time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY dep_membro (dm_idDepartamento, dm_idMembro)
      ) DEFAULT CHARSET=utf8mb4");
      $db->exec("CREATE TABLE IF NOT EXISTS tb_departamento_evento (
        idDepEvento INT AUTO_INCREMENT PRIMARY KEY,
        de_idDepartamento INT NOT NULL,
        de_titulo VARCHAR(200) NOT NULL,
        de_data DATE NOT NULL,
        de_hora VARCHAR(10) NOT NULL DEFAULT '',
        de_local VARCHAR(200) NOT NULL DEFAULT '',
        de_descricao VARCHAR(1000) NOT NULL DEFAULT '',
        de_idUsuario INT NOT NULL DEFAULT 0,
        de_create_time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY dep_data (de_idDepartamento, de_data)
      ) DEFAULT CHARSET=utf8mb4");
      $db->exec("CREATE TABLE IF NOT EXISTS tb_departamento_usuario (
        du_idUsuario INT NOT NULL PRIMARY KEY,
        du_idDepartamento INT NOT NULL
      ) DEFAULT CHARSET=utf8mb4");
    }
    // v3: caixa próprio do departamento
    if (!$db->query("SHOW COLUMNS FROM tb_departamento LIKE 'dep_idCaixa'")->fetchColumn())
      $db->exec("ALTER TABLE tb_departamento ADD COLUMN dep_idCaixa INT NULL DEFAULT NULL");
    // v4: departamento de congregação — 0 é departamento geral da sede, como sempre foi
    if (!$db->query("SHOW COLUMNS FROM tb_departamento LIKE 'dep_idCongregacao'")->fetchColumn())
      $db->exec("ALTER TABLE tb_departamento ADD COLUMN dep_idCongregacao INT NOT NULL DEFAULT 0");
    $n = $db->query("SELECT COUNT(*) FROM tb_nivel WHERE niv_nivel = " . NIVEL_DEPARTAMENTO)->fetchColumn();
    if (!$n) $db->exec("INSERT INTO tb_nivel (niv_nivel, niv_descricao) VALUES (" . NIVEL_DEPARTAMENTO . ", 'Departamento')");
    $ok = true;
  } catch (Throwable $e) { error_log('Departamentos: ' . $e->getMessage()); return false; }
  return true;
}

function dep_exec($sql, $p = array()) {
  $db = tema_db(); if (!$db) return false;
  try { $st = $db->prepare($sql); $st->execute($p); return $st; }
  catch (Throwable $e) { error_log('Departamentos: ' . $e->getMessage()); return false; }
}

// ---- proteção dos formulários ----
function dep_token() {
  if (empty($_SESSION['dep_token'])) $_SESSION['dep_token'] = bin2hex(random_bytes(16));
  return $_SESSION['dep_token'];
}
function dep_token_campo() { return '<input type="hidden" name="_t" value="' . dep_token() . '">'; }
function dep_token_ok() { return isset($_POST['_t'], $_SESSION['dep_token']) && hash_equals($_SESSION['dep_token'], $_POST['_t']); }

// ---- mensagens (flash) ----
function dep_aviso($texto, $tipo = 'success') { $_SESSION['dep_aviso'] = array($texto, $tipo); }
function dep_mostra_aviso() {
  if (empty($_SESSION['dep_aviso'])) return;
  list($t, $tipo) = $_SESSION['dep_aviso']; unset($_SESSION['dep_aviso']);
  echo '<div class="alert alert-' . ($tipo === 'erro' ? 'danger' : 'success') . '"><i class="fa ' . ($tipo === 'erro' ? 'fa-times-circle' : 'fa-check-circle') . '"></i> ' . tema_h($t) . '</div>';
}
function dep_volta($pagina) { header('Location: ' . $pagina); exit; }

// ---- dados ----
function dep_lista($soAtivos = false, $cong = null) {
  $w = array(); $p = array();
  if ($soAtivos) $w[] = 'd.dep_status = 1';
  if ($cong !== null) { $w[] = 'd.dep_idCongregacao = ?'; $p[] = (int)$cong; }
  return tema_linhas("SELECT d.*, (SELECT COUNT(*) FROM tb_departamento_membro m WHERE m.dm_idDepartamento = d.idDepartamento) qtd
    FROM tb_departamento d " . ($w ? 'WHERE ' . implode(' AND ', $w) . ' ' : '') . "ORDER BY d.dep_idCongregacao, d.dep_status DESC, d.dep_nome", $p);
}
// congregação do departamento; 0 quer dizer departamento geral da sede
function dep_cong($dep) { return (int)(is_array($dep) ? ($dep['dep_idCongregacao'] ?? 0) : 0); }
function dep_congregacoes() {
  static $c = null; if ($c !== null) return $c;
  $c = array();
  try { foreach (tema_linhas("SELECT idCongregacao, cong_nome FROM tb_congregacao ORDER BY idCongregacao") as $l) $c[(int)$l['idCongregacao']] = $l['cong_nome']; } catch (Throwable $e) {}
  return $c;
}
function dep_cong_nome($id) { $c = dep_congregacoes(); $id = (int)$id; return $id ? ($c[$id] ?? ('Congregação ' . $id)) : 'Geral (sede)'; }
function dep_get($id) {
  $r = tema_linhas("SELECT * FROM tb_departamento WHERE idDepartamento = ?", array((int)$id));
  return $r ? $r[0] : null;
}
function dep_lideres($id) {
  return tema_linhas("SELECT u.idUsuario, u.usu_nome, u.usu_email, u.usu_status, u.usu_last_login FROM tb_departamento_usuario du
    JOIN tb_usuario u ON u.idUsuario = du.du_idUsuario WHERE du.du_idDepartamento = ? ORDER BY u.usu_nome", array((int)$id));
}

// Departamento da pessoa logada (líder) ou o escolhido pelo pastor (?dep=)
function dep_atual() {
  $nivel = isset($_SESSION['nivelUsuario']) ? (int)$_SESSION['nivelUsuario'] : 0;
  if ($nivel === 1) {
    if (isset($_GET['dep'])) $_SESSION['dep_admin'] = (int)$_GET['dep'];
    $id = isset($_SESSION['dep_admin']) ? (int)$_SESSION['dep_admin'] : 0;
  } else {
    $id = (int)tema_valor("SELECT du_idDepartamento FROM tb_departamento_usuario WHERE du_idUsuario = ?", array((int)$_SESSION['idUsuario']));
  }
  return $id ? dep_get($id) : null;
}

// Senha no mesmo formato que o login do sistema usa
function dep_hash_senha($senha) {
  $s = hash('SHA512', $senha . (defined('SECURITY_HASH') ? SECURITY_HASH : ''));
  return array($s, password_hash($s, PASSWORD_BCRYPT, array('cost' => 8)));
}

function dep_cores() {
  return array('#db2777' => 'Rosa', '#7c3aed' => 'Roxo', '#2563eb' => 'Azul', '#0891b2' => 'Ciano', '#059669' => 'Verde',
               '#d97706' => 'Âmbar', '#ea580c' => 'Laranja', '#dc2626' => 'Vermelho', '#475569' => 'Grafite');
}
function dep_icones() {
  return array('fa-users' => 'Grupo', 'fa-child' => 'Crianças', 'fa-female' => 'Irmãs', 'fa-male' => 'Varões', 'fa-heart' => 'Casais',
               'fa-music' => 'Música', 'fa-bolt' => 'Jovens', 'fa-star' => 'Adolescentes', 'fa-hand-paper-o' => 'Oração',
               'fa-book' => 'Ensino', 'fa-bullhorn' => 'Evangelismo', 'fa-heartbeat' => 'Ação social', 'fa-camera' => 'Mídia');
}

// ---- caixa do departamento ----
function dep_caixas_livres($idDepAtual = 0) {
  // caixas que ainda não são de ninguém (nem missões, nem outro departamento)
  return tema_linhas("SELECT idCaixa, caixa_nome FROM tb_tipo_caixa WHERE idCaixa <> ? AND idCaixa NOT IN
    (SELECT dep_idCaixa FROM tb_departamento WHERE dep_idCaixa IS NOT NULL AND idDepartamento <> ?) ORDER BY caixa_nome",
    array((int)TEMA_CAIXA_MISSOES, (int)$idDepAtual));
}
function dep_nome_caixa($id) { return $id ? tema_valor("SELECT caixa_nome FROM tb_tipo_caixa WHERE idCaixa = ?", array((int)$id)) : null; }
