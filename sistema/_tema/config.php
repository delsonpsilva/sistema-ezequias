<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Configurações do tema guardadas no banco (tabela própria, criada sozinha)
if (defined('TEMA_CFG_OK')) return;
define('TEMA_CFG_OK', 1);
require_once __DIR__ . '/dados.php';
function cfg_tabela() {
  static $ok = false; if ($ok) return true; $db = tema_db(); if (!$db) return false;
  try { $db->exec("CREATE TABLE IF NOT EXISTS tb_tema_config (chave VARCHAR(60) NOT NULL PRIMARY KEY, valor VARCHAR(500) NOT NULL DEFAULT '') DEFAULT CHARSET=utf8mb4"); $ok = true; } catch (Throwable $e) {}
  return $ok;
}
function cfg_get($k, $padrao = null) { cfg_tabela(); $v = tema_valor("SELECT valor FROM tb_tema_config WHERE chave = ?", array($k)); return $v === null ? $padrao : $v; }
function cfg_set($k, $v) { cfg_tabela(); $db = tema_db(); if (!$db) return false; try { $db->prepare("REPLACE INTO tb_tema_config (chave, valor) VALUES (?,?)")->execute(array($k, (string)$v)); return true; } catch (Throwable $e) { return false; } }
// Chave do telão/site (criada na primeira vez)
function telao_chave($nova = false) {
  $k = $nova ? null : cfg_get('telao_chave');
  if (!$k) { $k = substr(bin2hex(random_bytes(12)), 0, 20); cfg_set('telao_chave', $k); }
  return $k;
}
function telao_chave_ok($k) { $c = cfg_get('telao_chave'); return $c && is_string($k) && hash_equals($c, $k); }
// Aniversariantes de um dia (ativos)
function telao_aniversariantes($dia = null, $mes = null) {
  $dia = $dia ?: (int)date('j'); $mes = $mes ?: (int)date('n');
  return tema_linhas("SELECT m.idMembro, MAX(m.mem_nome) nome, MAX(m.mem_foto) foto, MAX(g.cong_nome) cong, MAX(DAY(m.mem_nascimento)) dia
    FROM tb_membro m LEFT JOIN tb_complemento c ON c.comp_idMembro = m.idMembro LEFT JOIN tb_congregacao g ON g.idCongregacao = c.comp_congregacao
    WHERE m.mem_status = 1 AND DAY(m.mem_nascimento) = ? AND MONTH(m.mem_nascimento) = ? GROUP BY m.idMembro ORDER BY nome", array($dia, $mes));
}
