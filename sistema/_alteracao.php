<?php
// Pedidos de correção e exclusão de lançamentos — @@SIGLA@@ (criado em 19/10/2026)
// Regra: depois de lançado, um lançamento só é alterado ou excluído com a aprovação
// do pastor presidente (administrador, nível 1). Quem lançou faz o pedido com o motivo;
// o lançamento fica como está até o administrador aprovar. Tudo fica registrado.
if (defined('ALT_OK')) return;
define('ALT_OK', 1);
require_once __DIR__ . '/_trava_mes.php';

/* ------------------------- banco ------------------------- */
function alt_instalar() {
  static $feito = false;
  if ($feito) return; $feito = true;
  trava_db();
  @mysql_query("CREATE TABLE IF NOT EXISTS tb_alteracao_pedido (
    idPed INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ped_tipo CHAR(1) NOT NULL DEFAULT 'e', ped_idLanc INT NOT NULL DEFAULT 0, ped_acao VARCHAR(10) NOT NULL DEFAULT 'alterar',
    ped_idCaixa INT NULL, ped_origem VARCHAR(150) NULL, ped_antes TEXT NULL, ped_depois TEXT NULL, ped_motivo TEXT NULL,
    ped_idUsuario INT NOT NULL DEFAULT 0, ped_nomeUsuario VARCHAR(150) NULL, ped_nivel INT NOT NULL DEFAULT 0,
    ped_status VARCHAR(20) NOT NULL DEFAULT 'pendente', ped_criado DATETIME NULL,
    ped_idAdmin INT NULL, ped_nomeAdmin VARCHAR(150) NULL, ped_resposta TEXT NULL, ped_respondido DATETIME NULL,
    KEY ix_status (ped_status), KEY ix_lanc (ped_tipo, ped_idLanc), KEY ix_usuario (ped_idUsuario)
  ) DEFAULT CHARSET=utf8");
}
function alt_q($sql) { alt_instalar(); return trava_q($sql); }
function alt_linhas($sql) { alt_instalar(); return trava_linhas($sql); }
function alt_valor($sql) { alt_instalar(); return trava_valor($sql); }

/* ------------------------- utilidades ------------------------- */
function alt_json($a) {
  $fl = 0;
  if (defined('JSON_UNESCAPED_UNICODE')) $fl |= JSON_UNESCAPED_UNICODE;
  if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) $fl |= JSON_INVALID_UTF8_SUBSTITUTE;
  $j = json_encode($a, $fl);
  if ($j === false && function_exists('mb_convert_encoding')) {
    array_walk_recursive($a, function (&$v) { if (is_string($v)) $v = mb_convert_encoding($v, 'UTF-8', 'UTF-8, ISO-8859-1'); });
    $j = json_encode($a, $fl);
  }
  return $j === false ? '{}' : $j;
}
function alt_dejson($s) { $a = json_decode((string)$s, true); return is_array($a) ? $a : array(); }
function alt_dinheiro($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }
function alt_num($v) {
  $v = trim((string)$v);
  if ($v === '') return null;
  if (strpos($v, ',') !== false) $v = str_replace(',', '.', str_replace('.', '', $v));
  $v = preg_replace('#[^0-9.\-]#', '', $v);
  return is_numeric($v) ? round((float)$v, 2) : null;
}
function alt_tipo_nome($t) { return $t === 's' ? 'Saída' : 'Entrada'; }
function alt_acao_nome($a) { return $a === 'excluir' ? 'Excluir' : 'Corrigir'; }

/* ------------------------- caixas e permissão ------------------------- */
function alt_caixa_missoes() {
  static $c = null;
  if ($c !== null) return $c;
  $c = 0;
  $t = @file_get_contents(__DIR__ . '/missoes/conf.php');
  if ($t && preg_match('#ID_CAIXA["\']\s*,\s*["\']?(\d+)#', $t, $m)) $c = (int)$m[1];
  return $c;
}
function alt_caixas_departamentos() {
  static $c = null;
  if ($c !== null) return $c;
  $c = array();
  if (in_array('dep_idCaixa', trava_colunas('tb_departamento'), true)) {
    foreach (alt_linhas("SELECT dep_idCaixa c FROM tb_departamento WHERE dep_idCaixa IS NOT NULL AND dep_idCaixa > 0") as $x) $c[] = (int)$x['c'];
  }
  return $c;
}
function alt_origem($cx) {
  $cx = (int)$cx;
  if ($cx > 0 && in_array('dep_idCaixa', trava_colunas('tb_departamento'), true)) {
    $n = alt_valor("SELECT dep_nome FROM tb_departamento WHERE dep_idCaixa = $cx LIMIT 1");
    if ($n) return 'Caixa do departamento ' . $n;
  }
  if ($cx > 0 && $cx === alt_caixa_missoes()) return 'Caixa de Missões';
  $n = $cx > 0 ? alt_valor("SELECT caixa_nome FROM tb_tipo_caixa WHERE idCaixa = $cx LIMIT 1") : null;
  return 'Tesouraria' . ($n ? ' — ' . $n : '');
}
// Quem pode pedir correção deste lançamento
function alt_pode($l) {
  list($uid, $niv) = trava_sessao();
  if ($uid <= 0 || !$l) return false;
  $cx = (int)$l['caixa'];
  if ($niv === 1) return true;
  if ($niv === 6) return $cx > 0 && $cx === alt_caixa_missoes();
  if ($niv === 7) return $cx > 0 && isset($_SESSION['__alt_cx_dep']) && $cx === (int)$_SESSION['__alt_cx_dep'];
  if ($niv === 2 || $niv === 4) return $cx !== alt_caixa_missoes() && !in_array($cx, alt_caixas_departamentos(), true);
  return false;
}

/* ------------------------- lançamentos ------------------------- */
function alt_lanc($tipo, $id) {
  $id = (int)$id;
  if ($id <= 0) return null;
  if ($tipo === 'e') {
    $r = alt_linhas("SELECT idEntrada id, ent_data data, ent_valor valor, ent_nomeContribuinte nome, ent_idOperacao op,
      ent_idCaixa caixa, ent_idCongregacao cong, ent_idMembro membro,
      (SELECT codE_descricao FROM tb_codigo_entrada WHERE codE_numero = ent_idOperacao LIMIT 1) op_desc
      FROM tb_entrada WHERE idEntrada = $id LIMIT 1");
  } elseif ($tipo === 's') {
    $r = alt_linhas("SELECT idSaida id, sai_data data, sai_valor valor, sai_nomeRecebedor nome, sai_idOperacao op,
      sai_idCaixa caixa, sai_idCongregacao cong, sai_idMembro membro,
      (SELECT codS_descricao FROM tb_codigo_saida WHERE codS_numero = sai_idOperacao LIMIT 1) op_desc
      FROM tb_saida WHERE idSaida = $id LIMIT 1");
  } else return null;
  if (!$r) return null;
  $r = $r[0];
  $r['data'] = substr((string)$r['data'], 0, 10);
  $r['tipo'] = $tipo;
  return $r;
}
function alt_codigos($tipo) {
  if ($tipo === 's') return alt_linhas("SELECT codS_numero n, codS_descricao d FROM tb_codigo_saida ORDER BY codS_descricao");
  return alt_linhas("SELECT codE_numero n, codE_descricao d FROM tb_codigo_entrada ORDER BY codE_descricao");
}
function alt_op_desc($tipo, $op) {
  $op = (int)$op;
  if ($tipo === 's') return (string)alt_valor("SELECT codS_descricao FROM tb_codigo_saida WHERE codS_numero = $op LIMIT 1");
  return (string)alt_valor("SELECT codE_descricao FROM tb_codigo_entrada WHERE codE_numero = $op LIMIT 1");
}
// Fotografia do lançamento guardada no pedido
function alt_foto($l) {
  return array('data' => $l['data'], 'valor' => (float)$l['valor'], 'nome' => (string)$l['nome'],
               'op' => (string)$l['op'], 'op_desc' => (string)$l['op_desc'], 'cong' => (string)$l['cong'], 'membro' => (string)$l['membro']);
}
// Só os campos que realmente mudam
function alt_diferenca($l, $novos) {
  $d = array();
  if (isset($novos['data']) && $novos['data'] !== '' && $novos['data'] !== $l['data']) $d['data'] = $novos['data'];
  $nv = isset($novos['valor']) ? (is_float($novos['valor']) || is_int($novos['valor']) ? (float)$novos['valor'] : alt_num($novos['valor'])) : null;
  if ($nv !== null && $nv > 0 && abs($nv - (float)$l['valor']) > 0.004) $d['valor'] = round($nv, 2);
  if (isset($novos['nome']) && trim((string)$novos['nome']) !== '' && trim((string)$novos['nome']) !== trim((string)$l['nome'])) $d['nome'] = trim((string)$novos['nome']);
  if (isset($novos['op']) && (string)(int)$novos['op'] !== '0' && (int)$novos['op'] !== (int)$l['op']) { $d['op'] = (string)(int)$novos['op']; $d['op_desc'] = alt_op_desc($l['tipo'], $d['op']); }
  if (isset($novos['cong']) && (string)$novos['cong'] !== '' && (int)$novos['cong'] !== (int)$l['cong']) $d['cong'] = (string)(int)$novos['cong'];
  if (isset($novos['membro']) && (int)$novos['membro'] > 1 && (int)$novos['membro'] !== (int)$l['membro']) $d['membro'] = (string)(int)$novos['membro'];
  return $d;
}

/* ------------------------- pedidos ------------------------- */
function alt_pendente_do_lanc($tipo, $id) {
  $tipo = $tipo === 's' ? 's' : 'e'; $id = (int)$id;
  $r = alt_linhas("SELECT * FROM tb_alteracao_pedido WHERE ped_tipo = '$tipo' AND ped_idLanc = $id AND ped_status = 'pendente' ORDER BY idPed DESC LIMIT 1");
  return $r ? $r[0] : null;
}
function alt_pendentes() { return (int)alt_valor("SELECT COUNT(*) FROM tb_alteracao_pedido WHERE ped_status = 'pendente'"); }
function alt_meus_pendentes($uid) { $uid = (int)$uid; return (int)alt_valor("SELECT COUNT(*) FROM tb_alteracao_pedido WHERE ped_status = 'pendente' AND ped_idUsuario = $uid"); }
function alt_pedido($id) { $id = (int)$id; $r = alt_linhas("SELECT * FROM tb_alteracao_pedido WHERE idPed = $id LIMIT 1"); return $r ? $r[0] : null; }

// Cria o pedido. Retorna array(ok, mensagem). Para o administrador, aplica na hora (fica registrado como aprovado).
function alt_criar($l, $acao, $depois, $motivo) {
  list($uid, $niv, $unome) = trava_sessao();
  $acao = $acao === 'excluir' ? 'excluir' : 'alterar';
  if (!alt_pode($l)) return array(false, 'Você não tem permissão para pedir correção deste lançamento.');
  if ($acao === 'alterar' && !$depois) return array(false, 'Nada foi mudado. Altere a data, o valor, o nome ou o tipo antes de enviar.');
  if (mb_strlen(trim($motivo), 'UTF-8') < 5) return array(false, 'Explique o motivo (pelo menos algumas palavras). O pastor presidente vai ler.');
  if (alt_pendente_do_lanc($l['tipo'], $l['id'])) return array(false, 'Já existe um pedido aguardando aprovação para este lançamento. Cancele o anterior se quiser mudar.');
  $tipo = $l['tipo'] === 's' ? 's' : 'e';
  $agora = trava_agora();
  alt_q("INSERT INTO tb_alteracao_pedido (ped_tipo, ped_idLanc, ped_acao, ped_idCaixa, ped_origem, ped_antes, ped_depois, ped_motivo,
    ped_idUsuario, ped_nomeUsuario, ped_nivel, ped_status, ped_criado) VALUES ('$tipo', " . (int)$l['id'] . ", '$acao', " . (int)$l['caixa'] . ",
    '" . trava_e(alt_origem($l['caixa'])) . "', '" . trava_e(alt_json(alt_foto($l))) . "', '" . trava_e(alt_json($acao === 'excluir' ? array() : $depois)) . "',
    '" . trava_e(trim($motivo)) . "', $uid, '" . trava_e($unome) . "', $niv, 'pendente', '$agora')");
  $idPed = trava_id();
  if (!$idPed) return array(false, 'Não foi possível gravar o pedido. Tente de novo.');
  trava_log(null, 'pedido_' . $acao, $l['data'], $l['valor'], 'Pedido nº ' . $idPed . ' — ' . alt_tipo_nome($tipo) . ' nº ' . (int)$l['id'] . ' — ' . trim($motivo), $tipo === 's' ? 'saida' : 'entrada');
  if ($niv === 1) {
    list($ok, $m) = alt_responder($idPed, true, 'Feito pelo próprio administrador');
    return array($ok, $ok ? ($acao === 'excluir' ? 'Lançamento excluído. Ficou registrado no histórico.' : 'Lançamento corrigido. Ficou registrado no histórico.') : $m);
  }
  return array(true, 'Pedido enviado ao pastor presidente. O lançamento continua como estava até ele aprovar.');
}

function alt_cancelar($idPed) {
  list($uid) = trava_sessao();
  $idPed = (int)$idPed;
  alt_q("UPDATE tb_alteracao_pedido SET ped_status = 'cancelado', ped_respondido = '" . trava_agora() . "' WHERE idPed = $idPed AND ped_idUsuario = $uid AND ped_status = 'pendente'");
  trava_log(null, 'pedido_cancelado', null, null, 'Pedido nº ' . $idPed . ' cancelado por quem pediu');
}

// Aplica de verdade no banco. Retorna array(ok, mensagem)
function alt_aplicar($p, $nomeAdmin) {
  $tipo = $p['ped_tipo'] === 's' ? 's' : 'e';
  $l = alt_lanc($tipo, $p['ped_idLanc']);
  if (!$l) return array(false, 'Este lançamento não existe mais (talvez já tenha sido excluído).');
  $e = $tipo === 'e'; $id = (int)$l['id'];
  $tab = $e ? 'tb_entrada' : 'tb_saida'; $pk = $e ? 'idEntrada' : 'idSaida';
  if ($p['ped_acao'] === 'excluir') {
    $tem = trava_colunas('tb_exclusao');
    if ($tem) {
      $quer = array('exc_tipo' => $e ? 1 : 2, 'exc_idUsuario' => (int)$p['ped_idUsuario'], 'exc_controle' => (string)$id,
        'exc_justificativa' => trim($p['ped_motivo']) . ' [pedido nº ' . (int)$p['idPed'] . ', aprovado por ' . $nomeAdmin . ']',
        'exc_nome' => (string)$l['nome'], 'exc_valor' => (string)$l['valor'], 'exc_operacao' => (string)$l['op'],
        'exc_data' => $l['data'], 'exc_idCongregacao' => (string)$l['cong']);
      $cols = array(); $vals = array();
      foreach ($quer as $k => $v) { if (!in_array($k, $tem, true)) continue; $cols[] = $k; $vals[] = is_int($v) ? (string)$v : "'" . trava_e($v) . "'"; }
      if ($cols) alt_q("INSERT INTO tb_exclusao (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")");
    }
    $ok = alt_q("DELETE FROM $tab WHERE $pk = $id LIMIT 1");
  } else {
    $d = alt_dejson($p['ped_depois']);
    $map = $e
      ? array('data' => 'ent_data', 'valor' => 'ent_valor', 'nome' => 'ent_nomeContribuinte', 'op' => 'ent_idOperacao', 'cong' => 'ent_idCongregacao', 'membro' => 'ent_idMembro')
      : array('data' => 'sai_data', 'valor' => 'sai_valor', 'nome' => 'sai_nomeRecebedor', 'op' => 'sai_idOperacao', 'cong' => 'sai_idCongregacao', 'membro' => 'sai_idMembro');
    $tem = trava_colunas($tab);
    $set = array();
    foreach ($map as $k => $col) {
      if (!array_key_exists($k, $d)) continue;
      if ($tem && !in_array($col, $tem, true)) continue;
      $v = $d[$k];
      if ($k === 'valor') $set[] = "$col = " . number_format((float)$v, 2, '.', '');
      elseif ($k === 'op' || $k === 'cong' || $k === 'membro') $set[] = "$col = " . (int)$v;
      elseif ($k === 'data') { if (!trava_data_ok((string)$v)) return array(false, 'Data inválida no pedido.'); $set[] = "$col = '" . trava_e($v) . "'"; }
      else $set[] = "$col = '" . trava_e($v) . "'";
    }
    if (!$e && array_key_exists('op', $d)) {
      $cat = alt_linhas("SELECT c.idCategoria id, c.cat_nome nome FROM tb_codigo_saida s LEFT JOIN tb_categoria_codigo c ON c.idCategoria = s.codS_categoria WHERE s.codS_numero = " . (int)$d['op'] . " LIMIT 1");
      if ($cat && $cat[0]['id']) {
        if (!$tem || in_array('sai_idCategoria', $tem, true)) $set[] = "sai_idCategoria = " . (int)$cat[0]['id'];
        if ($tem && in_array('sai_categoria', $tem, true)) $set[] = "sai_categoria = '" . trava_e($cat[0]['nome']) . "'";
      }
    }
    if (!$set) return array(false, 'O pedido não tem nada para mudar.');
    $ok = alt_q("UPDATE $tab SET " . implode(', ', $set) . " WHERE $pk = $id LIMIT 1");
  }
  if ($ok === false) return array(false, 'O banco de dados não aceitou a mudança. Nada foi alterado.');
  return array(true, '');
}

// Aprovar (true) ou recusar (false). Só o administrador.
function alt_responder($idPed, $aprovar, $resposta = '') {
  list($uid, $niv, $unome) = trava_sessao();
  if ($niv !== 1) return array(false, 'Só o administrador (pastor presidente) pode aprovar ou recusar.');
  $p = alt_pedido($idPed);
  if (!$p || $p['ped_status'] !== 'pendente') return array(false, 'Este pedido já foi respondido ou não existe.');
  $idPed = (int)$p['idPed'];
  if ($aprovar) {
    list($ok, $m) = alt_aplicar($p, $unome);
    if (!$ok) return array(false, $m);
  }
  $st = $aprovar ? 'aprovado' : 'recusado';
  alt_q("UPDATE tb_alteracao_pedido SET ped_status = '$st', ped_idAdmin = $uid, ped_nomeAdmin = '" . trava_e($unome) . "',
    ped_resposta = '" . trava_e(trim($resposta)) . "', ped_respondido = '" . trava_agora() . "' WHERE idPed = $idPed AND ped_status = 'pendente'");
  $antes = alt_dejson($p['ped_antes']);
  trava_log(null, 'pedido_' . $st, isset($antes['data']) ? $antes['data'] : null, isset($antes['valor']) ? $antes['valor'] : null,
    'Pedido nº ' . $idPed . ' (' . alt_acao_nome($p['ped_acao']) . ' ' . alt_tipo_nome($p['ped_tipo']) . ' nº ' . (int)$p['ped_idLanc'] . ') ' . $st . ($resposta !== '' ? ' — ' . $resposta : ''),
    $p['ped_tipo'] === 's' ? 'saida' : 'entrada');
  return array(true, $aprovar ? 'Pedido aprovado e aplicado.' : 'Pedido recusado. O lançamento ficou como estava.');
}

// Usado nas telas antigas de alteração da tesouraria (AlterarEntrada/AlterarSaida):
// em vez de gravar direto, leva para a tela de pedido com os novos dados já preenchidos.
function alt_interceptar($tipo, $id, $novos, $pasta = '') {
  list($uid, $niv) = trava_sessao();
  $l = alt_lanc($tipo, $id);
  if (!$l || $niv === 1) {
    if ($l && $niv === 1) {
      $dif = alt_diferenca($l, $novos);
      if ($dif) {
        list($u2, $n2, $nome2) = trava_sessao();
        alt_q("INSERT INTO tb_alteracao_pedido (ped_tipo, ped_idLanc, ped_acao, ped_idCaixa, ped_origem, ped_antes, ped_depois, ped_motivo,
          ped_idUsuario, ped_nomeUsuario, ped_nivel, ped_status, ped_criado, ped_idAdmin, ped_nomeAdmin, ped_resposta, ped_respondido)
          VALUES ('" . ($tipo === 's' ? 's' : 'e') . "', " . (int)$l['id'] . ", 'alterar', " . (int)$l['caixa'] . ", '" . trava_e(alt_origem($l['caixa'])) . "',
          '" . trava_e(alt_json(alt_foto($l))) . "', '" . trava_e(alt_json($dif)) . "', 'Alteração feita pelo administrador na tela da tesouraria',
          $u2, '" . trava_e($nome2) . "', 1, 'aprovado', '" . trava_agora() . "', $u2, '" . trava_e($nome2) . "', 'Feito pelo próprio administrador', '" . trava_agora() . "')");
      }
    }
    return; // administrador: segue o fluxo antigo e grava direto
  }
  if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
  $_SESSION['__alt_prop'][$tipo . (int)$id] = $novos;
  $volta = preg_match('#^[a-z]+$#', $pasta) ? $pasta . '-' . $tipo : '';
  header('Location: /commom/alteracao.php?t=' . $tipo . '&id=' . (int)$id . '&prop=1' . ($volta ? '&volta=' . $volta : ''));
  exit;
}

function alt_volta_url($volta, $tipo, $niv) {
  if (preg_match('#^(tesouraria|tesouro|missoes|admin|departamento)-(e|s)$#', (string)$volta, $m)) {
    if ($m[1] === 'departamento') return '/departamento/caixa';
    return '/' . $m[1] . '/listar-' . ($m[2] === 's' ? 'saidas' : 'entradas');
  }
  $mapa = array(1 => '/admin/', 2 => '/tesouraria/', 4 => '/tesouro/', 6 => '/missoes/', 7 => '/departamento/');
  return isset($mapa[(int)$niv]) ? $mapa[(int)$niv] : '/';
}

function alt_status_html($s) {
  $map = array('pendente' => array('amarelo', 'Aguardando o pastor'), 'aprovado' => array('ok', 'Aprovado'),
               'recusado' => array('erro', 'Recusado'), 'cancelado' => array('cinza', 'Cancelado'));
  $x = isset($map[$s]) ? $map[$s] : array('cinza', $s);
  return '<span class="tv-tag ' . $x[0] . '">' . trava_h($x[1]) . '</span>';
}
function alt_campos_html($antes, $depois, $acao) {
  $linhas = array(
    'data' => array('Data', function ($v) { return trava_br($v); }),
    'valor' => array('Valor', function ($v) { return alt_dinheiro($v); }),
    'nome' => array('Nome', function ($v) { return trava_h($v); }),
    'op_desc' => array('Tipo', function ($v) { return trava_h($v); }),
  );
  $h = '<table class="alt-dif"><tr><th></th><th>Como está</th>' . ($acao === 'excluir' ? '' : '<th>Como vai ficar</th>') . '</tr>';
  foreach ($linhas as $k => $x) {
    $a = isset($antes[$k]) ? $antes[$k] : '';
    $muda = $acao !== 'excluir' && array_key_exists($k, $depois);
    $h .= '<tr' . ($muda ? ' class="muda"' : '') . '><td>' . $x[0] . '</td><td>' . ($a !== '' ? $x[1]($a) : '—') . '</td>';
    if ($acao !== 'excluir') $h .= '<td>' . ($muda ? '<b>' . $x[1]($depois[$k]) . '</b>' : '<span class="tv-muted">igual</span>') . '</td>';
    $h .= '</tr>';
  }
  $extra = array();
  if ($acao !== 'excluir' && isset($depois['cong'])) $extra[] = 'congregação';
  if ($acao !== 'excluir' && isset($depois['membro'])) $extra[] = 'membro';
  if ($extra) $h .= '<tr class="muda"><td>Outros</td><td colspan="2">Muda também: ' . implode(', ', $extra) . '</td></tr>';
  return $h . '</table>';
}
function alt_css() {
  return trava_css() . '<style>
.alt-topo{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:6px}
.alt-topo h2{margin:0;font-size:21px}
.alt-card{border:1px solid #e2e8f0;border-radius:12px;padding:16px;margin:14px 0;background:#fff}
.alt-card h3{margin:0 0 10px;font-size:16px}
.alt-dif{width:100%;border-collapse:collapse;font-size:14px;margin:8px 0}
.alt-dif th,.alt-dif td{padding:7px 8px;border-bottom:1px solid #eef2f7;text-align:left}
.alt-dif th{color:#64748b;font-weight:600;font-size:12px;text-transform:uppercase;letter-spacing:.03em}
.alt-dif tr.muda td{background:#fffbeb}
.alt-opc{display:flex;gap:10px;flex-wrap:wrap;margin:6px 0 12px}
.alt-opc label{display:flex;align-items:center;gap:8px;border:1px solid #cbd5e1;border-radius:10px;padding:10px 14px;cursor:pointer;font-weight:600}
.alt-opc input{margin:0}
.alt-grade{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px}
.alt-grade label,.alt-bloco label{display:block;font-size:13px;color:#475569;margin-bottom:4px}
.alt-grade input,.alt-grade select,.alt-bloco textarea,.alt-bloco input{width:100%;box-sizing:border-box;padding:9px 10px;border:1px solid #cbd5e1;border-radius:8px;font:inherit;background:#fff}
.alt-bloco{margin-top:12px}
.alt-acoes{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}
.tv-btn.verde{background:#059669}.tv-btn.vermelho{background:#dc2626}
.alt-meta{font-size:13px;color:#475569;margin:4px 0}
.alt-motivo{background:#f8fafc;border-left:3px solid #2563eb;padding:8px 12px;border-radius:6px;margin:8px 0;white-space:pre-wrap}
@media (max-width:600px){.tv-body{padding:12px 10px}.tv-caixa{padding:16px}}
</style>';
}
