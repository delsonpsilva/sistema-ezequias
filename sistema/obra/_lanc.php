<?php
// Funções de lançamento (validação, gravação, aprovação) — usadas pelas telas
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
require_once __DIR__ . '/_base.php';

function obra_lanc_get($id) {
  return obra_linha("SELECT l.*, f.of_nome FROM tb_obra_lanc l LEFT JOIN tb_obra_fornecedor f ON f.idFornecedor = l.ol_idFornecedor WHERE l.idLanc = ?", array((int)$id));
}

// Lê e valida o formulário. Devolve [dados, erros]
function obra_ler_form($tipo) {
  $e = array();
  $d = array('ol_tipo' => $tipo === 'S' ? 'S' : 'E');
  $d['ol_data'] = trim($_POST['data'] ?? '');
  if (!obra_data_ok($d['ol_data'])) $e[] = 'Informe uma data válida.';
  elseif ($d['ol_data'] > date('Y-m-d')) $e[] = 'A data não pode ser no futuro.';
  $d['ol_valor'] = obra_valor_br($_POST['valor'] ?? '');
  if ($d['ol_valor'] <= 0) $e[] = 'Informe o valor (maior que zero).';
  $cats = $d['ol_tipo'] === 'E' ? obra_cat_entrada() : obra_cat_saida();
  $d['ol_categoria'] = trim($_POST['categoria'] ?? '');
  if (!in_array($d['ol_categoria'], $cats, true)) $e[] = 'Escolha a categoria.';
  $d['ol_forma'] = trim($_POST['forma'] ?? '');
  if (!in_array($d['ol_forma'], obra_formas(), true)) $e[] = 'Escolha a forma de pagamento/recebimento.';
  $d['ol_descricao'] = mb_substr(trim($_POST['descricao'] ?? ''), 0, 600);
  $d['ol_documento'] = mb_substr(trim($_POST['documento'] ?? ''), 0, 80);
  $d['ol_idCongregacao'] = null; $d['ol_origem'] = ''; $d['ol_idFornecedor'] = null;
  if ($d['ol_tipo'] === 'E') {
    $o = $_POST['origem'] ?? '';
    $congs = obra_congregacoes();
    if ($o === 'sede') $d['ol_origem'] = 'Templo Central (sede)';
    elseif (preg_match('/^c(\d+)$/', $o, $m) && isset($congs[(int)$m[1]])) { $d['ol_idCongregacao'] = (int)$m[1]; $d['ol_origem'] = $congs[(int)$m[1]]; }
    elseif ($o === 'outro') { $d['ol_origem'] = mb_substr(trim($_POST['origem_outro'] ?? ''), 0, 150); if ($d['ol_origem'] === '') $e[] = 'Escreva de onde veio a entrada.'; }
    else $e[] = 'Escolha o local (Templo Central ou congregação).';
  } else {
    $f = $_POST['fornecedor'] ?? '';
    if ($f === 'novo') {
      $nome = mb_substr(trim($_POST['fornecedor_novo'] ?? ''), 0, 150);
      if ($nome === '') $e[] = 'Escreva o nome do novo fornecedor.';
      else $d['_fornecedor_novo'] = $nome;
    } elseif ((int)$f > 0 && obra_valor("SELECT COUNT(*) FROM tb_obra_fornecedor WHERE idFornecedor = ?", array((int)$f))) $d['ol_idFornecedor'] = (int)$f;
    else $e[] = 'Escolha o fornecedor / construtora (ou cadastre um novo).';
  }
  return array($d, $e);
}
function obra_fornecedor_novo(&$d) {
  if (empty($d['_fornecedor_novo'])) return;
  $existe = obra_valor("SELECT idFornecedor FROM tb_obra_fornecedor WHERE of_nome = ? LIMIT 1", array($d['_fornecedor_novo']));
  if (!$existe) { obra_q("INSERT INTO tb_obra_fornecedor (of_nome) VALUES (?)", array($d['_fornecedor_novo'])); $existe = obra_db()->lastInsertId(); }
  $d['ol_idFornecedor'] = (int)$existe;
  unset($d['_fornecedor_novo']);
}
function obra_campos_lanc() { return array('ol_data', 'ol_valor', 'ol_categoria', 'ol_idCongregacao', 'ol_origem', 'ol_idFornecedor', 'ol_forma', 'ol_descricao', 'ol_documento'); }

function obra_inserir($idObra, $d) {
  obra_fornecedor_novo($d);
  obra_q("INSERT INTO tb_obra_lanc (ol_idObra, ol_tipo, ol_data, ol_valor, ol_categoria, ol_idCongregacao, ol_origem, ol_idFornecedor, ol_forma, ol_descricao, ol_documento, ol_criado_por)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)", array((int)$idObra, $d['ol_tipo'], $d['ol_data'], $d['ol_valor'], $d['ol_categoria'], $d['ol_idCongregacao'], $d['ol_origem'],
    $d['ol_idFornecedor'], $d['ol_forma'], $d['ol_descricao'], $d['ol_documento'], obra_uid()));
  $id = (int)obra_db()->lastInsertId();
  obra_log($idObra, $id, 'lancou', ($d['ol_tipo'] === 'E' ? 'Entrada' : 'Saída') . ' de ' . obra_moeda($d['ol_valor']) . ' em ' . obra_data_br($d['ol_data']) . ' — ' . $d['ol_categoria']);
  return $id;
}
function obra_resumo_lanc($l) { return obra_data_br($l['ol_data']) . ' · ' . obra_moeda($l['ol_valor']) . ' · ' . $l['ol_categoria'] . ($l['ol_origem'] ? ' · ' . $l['ol_origem'] : '') . ($l['ol_descricao'] ? ' · ' . $l['ol_descricao'] : ''); }

// aplica uma alteração (pastor direto ou pedido aprovado)
function obra_aplicar_alteracao($idLanc, $d, $motivo = '') {
  $antes = obra_lanc_get($idLanc);
  obra_fornecedor_novo($d);
  $sets = array(); $p = array();
  foreach (obra_campos_lanc() as $c) if (array_key_exists($c, $d)) { $sets[] = "$c = ?"; $p[] = $d[$c]; }
  $p[] = (int)$idLanc;
  obra_q("UPDATE tb_obra_lanc SET " . implode(', ', $sets) . ", ol_alterado_em = NOW() WHERE idLanc = ?", $p);
  $depois = obra_lanc_get($idLanc);
  obra_log($antes['ol_idObra'], $idLanc, 'alterou', 'ANTES: ' . obra_resumo_lanc($antes) . ' | DEPOIS: ' . obra_resumo_lanc($depois) . ($motivo ? ' | Motivo: ' . $motivo : ''));
}
function obra_aplicar_exclusao($idLanc, $motivo = '') {
  $l = obra_lanc_get($idLanc);
  obra_q("UPDATE tb_obra_lanc SET ol_status = 0, ol_alterado_em = NOW() WHERE idLanc = ?", array((int)$idLanc));
  obra_log($l['ol_idObra'], $idLanc, 'excluiu', obra_resumo_lanc($l) . ($motivo ? ' | Motivo: ' . $motivo : ''));
}
function obra_solicitar($idLanc, $tipo, $dados, $motivo) {
  obra_q("INSERT INTO tb_obra_solicitacao (os_idLanc, os_tipo, os_dados, os_motivo, os_solicitante) VALUES (?,?,?,?,?)",
    array((int)$idLanc, $tipo, $dados ? json_encode($dados, JSON_UNESCAPED_UNICODE) : null, mb_substr($motivo, 0, 600), obra_uid()));
  $l = obra_lanc_get($idLanc);
  obra_log($l['ol_idObra'], $idLanc, 'pediu_' . $tipo, 'Motivo: ' . $motivo);
}
function obra_tem_pedido($idLanc) { return (int)obra_valor("SELECT COUNT(*) FROM tb_obra_solicitacao WHERE os_idLanc = ? AND os_status = 0", array((int)$idLanc)); }
