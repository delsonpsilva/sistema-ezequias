<?php
// Cupom de entrada/saída para TODOS os caixas (igreja, missões, EBD, departamentos, fundos). 15/11/2026.
// Cada usuário só imprime cupom dos caixas que ele cuida (mesma regra da tela de comprovantes).
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (function_exists('verifica')) verifica();
@include_once __DIR__ . '/../_trava_mes.php';
@include_once __DIR__ . '/../_alteracao.php';
require_once __DIR__ . '/../_auditoria/base.php';
require_once __DIR__ . '/desenho.php';
$uid = (int)($_SESSION['idUsuario'] ?? 0); $niv = (int)($_SESSION['nivelUsuario'] ?? 0);
if (!$uid) { header('Location: ../login'); exit; }
$id = (int)($_REQUEST['idOperacao'] ?? 0); $tipo = (int)($_REQUEST['tipo'] ?? 0);
if ($id <= 0 || ($tipo !== 1 && $tipo !== 2)) cup_negado();
try {
  $db = af_db();
  $meus = af_caixas_do_usuario($uid, $niv);
  $um = function ($sql, $p) use ($db) { try { $st = $db->prepare($sql); $st->execute($p); $v = $st->fetchColumn(); return $v === false || $v === null ? '' : (string)$v; } catch (Throwable $e) { return ''; } };
  if ($tipo === 1) {
    $st = $db->prepare("SELECT * FROM tb_entrada WHERE idEntrada = ?"); $st->execute(array($id)); $r = $st->fetch();
    if (!$r || !in_array((int)$r['ent_idCaixa'], $meus, true)) cup_negado();
    $cx = (int)$r['ent_idCaixa']; $cong = (int)$r['ent_idCongregacao']; $op = (int)$r['ent_idOperacao'];
    $mem = (int)$r['ent_idMembro'];
    $d = array('tipo' => 'E', 'controle' => (int)$r['idEntrada'], 'data' => $r['ent_data'], 'valor' => (float)$r['ent_valor'],
      'nome' => $r['ent_nomeContribuinte'], 'membro' => $mem > 1 ? str_pad((string)$mem, 4, '0', STR_PAD_LEFT) : '',
      'descricao' => $um("SELECT codE_descricao FROM tb_codigo_entrada WHERE codE_numero = ? LIMIT 1", array($op)),
      'usuario' => $um("SELECT usu_nome FROM tb_usuario WHERE idUsuario = ?", array((int)$r['ent_idUsuario'])));
  } else {
    $st = $db->prepare("SELECT * FROM tb_saida WHERE idSaida = ?"); $st->execute(array($id)); $r = $st->fetch();
    if (!$r || !in_array((int)$r['sai_idCaixa'], $meus, true)) cup_negado();
    $cx = (int)$r['sai_idCaixa']; $cong = (int)$r['sai_idCongregacao']; $op = (int)$r['sai_idOperacao'];
    $mem = (int)$r['sai_idMembro'];
    $d = array('tipo' => 'S', 'controle' => (int)$r['idSaida'], 'data' => $r['sai_data'], 'valor' => (float)$r['sai_valor'],
      'nome' => $r['sai_nomeRecebedor'], 'membro' => $mem > 1 ? str_pad((string)$mem, 4, '0', STR_PAD_LEFT) : '',
      'descricao' => $um("SELECT codS_descricao FROM tb_codigo_saida WHERE codS_numero = ? LIMIT 1", array($op)),
      'usuario' => $um("SELECT usu_nome FROM tb_usuario WHERE idUsuario = ?", array((int)$r['sai_idUsuario'])));
  }
  $d['cod'] = (string)$op;
  $d['cong_cod'] = str_pad((string)$cong, 4, '0', STR_PAD_LEFT);
  $d['cong_nome'] = $um("SELECT cong_nome FROM tb_congregacao WHERE idCongregacao = ?", array($cong));
  $d['caixa'] = $um("SELECT caixa_nome FROM tb_tipo_caixa WHERE idCaixa = ?", array($cx));
} catch (Throwable $e) { @error_log('[cupom] ' . $e->getMessage()); cup_negado('Não foi possível gerar o cupom agora. Tente de novo.'); }
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
cup_pdf($d);
