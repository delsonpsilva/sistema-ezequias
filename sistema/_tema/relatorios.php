<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Central de relatórios nova — escopo por setor, saída em HTML para imprimir/PDF ou CSV para planilha.
if (defined('TEMA_REL_OK')) return;
define('TEMA_REL_OK', 1);
require_once __DIR__ . '/componentes.php';
require_once __DIR__ . '/caixas.php';
require_once __DIR__ . '/config.php';

// O que cada nível pode ver
function rel_escopo() {
  $n = (int)($_SESSION['nivelUsuario'] ?? 0);
  $cong = (int)($_SESSION['congregacao'] ?? 0);
  $e = array('fin' => false, 'mem' => false, 'cong' => 0, 'caixaFixo' => 0, 'caixasIgreja' => false);
  if ($n === 1) { $e['fin'] = true; $e['mem'] = true; }
  if ($n === 2) { $e['fin'] = true; $e['mem'] = true; $e['caixasIgreja'] = true; }
  if ($n === 3) { $e['mem'] = true; }
  if ($n === 4) { $e['fin'] = true; $e['mem'] = true; $e['cong'] = $cong; $e['caixasIgreja'] = true; }
  if ($n === 5) { $e['mem'] = true; $e['cong'] = $cong; }
  if ($n === 6) { $e['fin'] = true; $e['caixaFixo'] = (int)TEMA_CAIXA_MISSOES; }
  return $e;
}

function rel_tipos($e) {
  $t = array();
  if ($e['fin']) {
    // Prestação de contas mensal do Conselho Fiscal (out/2026) — não aparece para tesoureiro de uma só congregação
    if (!$e['cong']) $t['conselho'] = array('Prestação de contas (Conselho Fiscal)', 'fa-balance-scale', 'Mês completo com capa, saldos, entradas, saídas, fundo patrimonial e assinaturas', 'fin');
    $t['entradas'] = array('Relatório de entradas', 'fa-arrow-circle-down', 'Somente as entradas, lançamento por lançamento, com subtotais', 'fin');
    $t['saidas'] = array('Relatório de saídas', 'fa-arrow-circle-up', 'Somente as saídas, como foram lançadas, por categoria', 'fin');
    $t['movimento'] = array('Movimento financeiro', 'fa-exchange', 'Entradas e saídas do período, por tipo, caixa ou congregação', 'fin');
    $t['anual'] = array('Comparativo do ano', 'fa-bar-chart', 'Mês a mês: entradas, saídas e saldo, com gráfico', 'fin');
  }
  $n = (int)($_SESSION['nivelUsuario'] ?? 0);
  // Contribuição individual: somente o administrador geral (pedido do pastor, out/2026)
  if ($n === 1) $t['contribuicoes'] = array('Contribuição individual', 'fa-heart', 'Por membro, mês a mês (jan–dez), por período ou declaração de um membro', 'fin');
  if ($e['mem']) {
    $t['membros'] = array('Lista de membros', 'fa-users', 'Com filtros de congregação, situação, sexo, idade e cargo', 'mem');
    // Aniversariantes: administrador geral e secretarias
    if (in_array($n, array(1, 3, 5), true)) $t['aniversariantes'] = array('Aniversariantes', 'fa-birthday-cake', 'Do mês, por congregação (sede, uma congregação ou todas)', 'mem');
    $t['estatisticas'] = array('Estatísticas de membros', 'fa-pie-chart', 'Por congregação, situação, sexo, estado civil e idade', 'mem');
    $t['obreiros'] = array('Obreiros', 'fa-id-badge', 'Pastores, evangelistas, presbíteros, diáconos, auxiliares', 'mem');
  }
  return $t;
}

// Filtros SQL do financeiro conforme o escopo + escolha do usuário
function rel_filtro_fin($e, $f) {
  $wE = " AND ent_data BETWEEN ? AND ?"; $pE = array($f['ini'], $f['fim']);
  $wS = " AND sai_data BETWEEN ? AND ?"; $pS = array($f['ini'], $f['fim']);
  if ($e['caixaFixo']) { $wE .= " AND ent_idCaixa = " . (int)$e['caixaFixo']; $wS .= " AND sai_idCaixa = " . (int)$e['caixaFixo']; }
  elseif (!empty($f['caixa'])) { $wE .= " AND ent_idCaixa = " . (int)$f['caixa']; $wS .= " AND sai_idCaixa = " . (int)$f['caixa']; }
  if ($e['caixasIgreja']) { $wE .= caixas_sql_entrada(); $wS .= caixas_sql_saida(); }
  $c = $e['cong'] ?: (int)($f['cong'] ?? 0);
  if ($c) { $wE .= " AND ent_idCongregacao = $c"; $wS .= " AND sai_idCongregacao = $c"; }
  if (!empty($f['semSaldoAnterior'])) { $wE .= " AND ent_idOperacao <> 90"; $wS .= " AND sai_idOperacao <> 299"; }
  return array($wE, $pE, $wS, $pS);
}

function rel_caixas_permitidos($e) {
  if ($e['caixaFixo']) return tema_linhas("SELECT idCaixa, caixa_nome FROM tb_tipo_caixa WHERE idCaixa = ?", array($e['caixaFixo']));
  $w = $e['caixasIgreja'] && caixas_separados() ? " WHERE idCaixa NOT IN (" . implode(',', caixas_separados()) . ")" : "";
  return tema_linhas("SELECT idCaixa, caixa_nome FROM tb_tipo_caixa$w ORDER BY caixa_nome");
}

// Lista de congregações com a sede marcada (a sede é a congregação nº 1, como nos relatórios antigos)
function rel_sede() {
  $v = function_exists('cfg_get') ? cfg_get('dem_sede') : null;
  return (int)($v ?: 1);
}

function rel_sexo($v) {
  $v = mb_strtolower(trim((string)$v), 'UTF-8');
  if (in_array($v, array('1', 'm', 'masculino', 'masc'), true)) return 'Masculino';
  if (in_array($v, array('2', 'f', 'feminino', 'fem'), true)) return 'Feminino';
  return 'Não informado';
}
