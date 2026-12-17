<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Caixas separados: o tesoureiro da igreja (níveis 2 e 4) enxerga somente os caixas da igreja.
// Caixa de missões e caixas dos departamentos ficam fora das telas da tesouraria.
// Funciona "por fora" das telas antigas: as consultas delas passam por tema_filtro_tabela().
if (defined('TEMA_CAIXAS_OK')) return;
define('TEMA_CAIXAS_OK', 1);
require_once __DIR__ . '/dados.php';
require_once __DIR__ . '/areas.php';

// Caixas que NÃO são da igreja (missões + departamentos)
function caixas_separados() {
  static $lista = null;
  if ($lista !== null) return $lista;
  $lista = array((int)TEMA_CAIXA_MISSOES);
  $db = tema_db();
  if ($db) {
    try {
      $tem = $db->query("SHOW COLUMNS FROM tb_departamento LIKE 'dep_idCaixa'")->fetchColumn();
      if ($tem) foreach ($db->query("SELECT dep_idCaixa FROM tb_departamento WHERE dep_idCaixa IS NOT NULL AND dep_idCaixa > 0") as $r) $lista[] = (int)$r['dep_idCaixa'];
    } catch (Throwable $e) { /* tabela de departamentos ainda não existe */ }
  }
  $lista = array_values(array_unique(array_filter($lista)));
  return $lista;
}

// Este usuário deve ver só os caixas da igreja?
function caixas_restringir() {
  if (session_status() !== PHP_SESSION_ACTIVE) return false;
  $n = isset($_SESSION['nivelUsuario']) ? (int)$_SESSION['nivelUsuario'] : 0;
  return in_array($n, array(2, 4), true);
}

// Trecho SQL para os painéis novos (PDO)
function caixas_sql_entrada() { return caixas_restringir() ? ' AND ent_idCaixa NOT IN (' . implode(',', caixas_separados()) . ')' : ''; }
function caixas_sql_saida()   { return caixas_restringir() ? ' AND sai_idCaixa NOT IN (' . implode(',', caixas_separados()) . ')' : ''; }

// Usado pelo ManipulaDados::getDados (telas antigas)
function tema_filtro_tabela($tabela) {
  if (!caixas_restringir() || strpos($tabela, '(SELECT') !== false) return $tabela;
  $ids = implode(',', caixas_separados());
  if ($ids === '') return $tabela;
  $tabela = preg_replace('/\btb_entrada\b/', "(SELECT * FROM tb_entrada WHERE ent_idCaixa NOT IN ($ids)) tb_entrada", $tabela, 1);
  $tabela = preg_replace('/\btb_saida\b/', "(SELECT * FROM tb_saida WHERE sai_idCaixa NOT IN ($ids)) tb_saida", $tabela, 1);
  $tabela = preg_replace('/\btb_tipo_caixa\b/', "(SELECT * FROM tb_tipo_caixa WHERE idCaixa NOT IN ($ids)) tb_tipo_caixa", $tabela, 1);
  return $tabela;
}
