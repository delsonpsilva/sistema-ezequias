<?php
// =====================================================================
//  TRANSFERENCIAS ENTRE TESOURARIAS — regras
//  Gravacao no caixa pelo mesmo padrao das telas da tesouraria:
//    saida   -> tb_saida   (sai_idOperacao = n do codigo de saida, sai_idCategoria = categoria)
//    entrada -> tb_entrada (ent_idOperacao = n do codigo de entrada)
// =====================================================================
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
require_once __DIR__ . '/_base.php';

define('TR_ENVIADA',    0);
define('TR_CONFIRMADA', 1);
define('TR_RECUSADA',   2);
define('TR_ESTORNADA',  3);

function tr_status_nome($s) {
  $n = array(
    TR_ENVIADA    => 'Enviada — aguardando confirmação',
    TR_CONFIRMADA => 'Confirmada — lançada nos dois caixas',
    TR_RECUSADA   => 'Recusada',
    TR_ESTORNADA  => 'Estornada',
  );
  return $n[(int)$s] ?? '?';
}
function tr_status_cor($s) {
  $c = array(TR_ENVIADA => '#b45309', TR_CONFIRMADA => '#047857', TR_RECUSADA => '#b91c1c', TR_ESTORNADA => '#6b7280');
  return $c[(int)$s] ?? '#374151';
}

// ---------------- codigos de operacao (acha ou cria) ----------------
function tr_cod_saida($descricao, $preferido, $categoria = 1) {
  $r = tr_linha("SELECT codS_numero, codS_categoria FROM tb_codigo_saida WHERE codS_descricao = ? LIMIT 1", array($descricao));
  if ($r) return array((int)$r['codS_numero'], (int)$r['codS_categoria']);
  $n = (int)$preferido;
  while (tr_valor("SELECT COUNT(*) FROM tb_codigo_saida WHERE codS_numero = ?", array($n))) $n++;
  tr_q("INSERT INTO tb_codigo_saida (codS_numero, codS_descricao, codS_categoria) VALUES (?,?,?)", array($n, $descricao, (int)$categoria));
  return array($n, (int)$categoria);
}
function tr_cod_entrada($descricao, $preferido) {
  $r = tr_valor("SELECT codE_numero FROM tb_codigo_entrada WHERE codE_descricao = ? LIMIT 1", array($descricao));
  if ($r) return (int)$r;
  $n = (int)$preferido;
  while (tr_valor("SELECT COUNT(*) FROM tb_codigo_entrada WHERE codE_numero = ?", array($n))) $n++;
  tr_q("INSERT INTO tb_codigo_entrada (codE_numero, codE_descricao) VALUES (?,?)", array($n, $descricao));
  return $n;
}

// ---------------- quem pode o que ----------------
// so sede <-> congregacao: um dos dois lados e sempre a sede
function tr_sentido($t) {
  return (int)$t['tr_origem_cong'] === tr_cong_sede() ? 'sede_para_cong' : 'cong_para_sede';
}
// quem confirma e sempre o lado que RECEBE
function tr_pode_confirmar($t) {
  if ((int)$t['tr_status'] !== TR_ENVIADA) return false;
  if (tr_admin()) return true;
  $destino = (int)$t['tr_destino_cong'];
  if ($destino === tr_cong_sede()) return tr_sede();
  return tr_local() && tr_cong() === $destino;
}
// quem criou pode recusar/cancelar enquanto ninguem confirmou; o pastor sempre
function tr_pode_recusar($t) {
  if ((int)$t['tr_status'] !== TR_ENVIADA) return false;
  return tr_admin() || tr_pode_confirmar($t) || (int)$t['tr_criado_por'] === tr_uid();
}
// estorno: so o pastor, so transferencia confirmada, so dentro do mes dela
function tr_pode_estornar($t) {
  if ((int)$t['tr_status'] !== TR_CONFIRMADA) return false;
  if (!tr_admin()) return false;
  return (string)$t['tr_data'] >= date('Y-m-01');
}
function tr_ve($t) {
  if (tr_sede()) return true;
  $c = tr_cong();
  return $c && ($c === (int)$t['tr_origem_cong'] || $c === (int)$t['tr_destino_cong']);
}
function tr_get($id) { return tr_linha("SELECT * FROM tb_transferencia WHERE idTransferencia = ?", array((int)$id)); }

// quantas esperam a confirmacao de quem esta logado (para o aviso no menu)
function tr_pendentes() {
  try {
    if (tr_sede())  return (int)tr_valor("SELECT COUNT(*) FROM tb_transferencia WHERE tr_status = ? AND tr_destino_cong = ?", array(TR_ENVIADA, tr_cong_sede()));
    if (tr_local()) return (int)tr_valor("SELECT COUNT(*) FROM tb_transferencia WHERE tr_status = ? AND tr_destino_cong = ?", array(TR_ENVIADA, tr_cong()));
  } catch (Throwable $e) {}
  return 0;
}

// ---------------- criar ----------------
function tr_criar($d) {
  if (!tr_pode()) return 'Você não tem acesso a transferências.';
  $sede = tr_cong_sede();
  $valor = tr_valor_br($d['valor'] ?? '');
  $data  = (string)($d['data'] ?? '');
  $oc    = (int)($d['origem_cong'] ?? 0);
  $ok    = (int)($d['origem_caixa'] ?? 0);
  $dc    = (int)($d['destino_cong'] ?? 0);
  $dk    = (int)($d['destino_caixa'] ?? 0);

  // o tesoureiro da congregacao so mexe na congregacao dele: manda para a sede
  // ou remaneja entre os caixas dela (ex.: Dep. Jovens -> tesouraria da congregacao)
  if (tr_local()) { $oc = tr_cong(); if ($dc !== tr_cong()) $dc = $sede; }

  if ($valor <= 0) return 'Informe o valor da transferência.';
  if (!tr_data_ok($data)) return 'Informe a data da transferência.';
  if ($data > date('Y-m-d')) return 'A data não pode ser no futuro.';
  if (!$oc || !$dc) return 'Escolha de onde sai e para onde vai.';
  if ($oc === $dc && $ok === $dk) return 'A origem e o destino são o mesmo caixa.';
  // entre congregacoes diferentes, um dos lados tem que ser a sede
  if ($oc !== $dc && $oc !== $sede && $dc !== $sede) return 'Entre congregações diferentes, a transferência passa pela sede.';
  $k = tr_caixas();
  if (!isset($k[$ok]) || !isset($k[$dk])) return 'Escolha os caixas de origem e de destino.';
  if (!isset(tr_congregacoes()[$oc]) || !isset(tr_congregacoes()[$dc])) return 'Congregação inválida.';

  tr_q("INSERT INTO tb_transferencia
     (tr_origem_cong, tr_origem_caixa, tr_destino_cong, tr_destino_caixa, tr_valor, tr_data, tr_forma, tr_motivo, tr_status, tr_criado_por)
     VALUES (?,?,?,?,?,?,?,?,?,?)",
    array($oc, $ok, $dc, $dk, $valor, $data,
          mb_substr(trim((string)($d['forma'] ?? '')), 0, 40),
          mb_substr(trim((string)($d['motivo'] ?? '')), 0, 600),
          TR_ENVIADA, tr_uid()));
  return '';
}

// ---------------- confirmar: aqui o dinheiro anda ----------------
function tr_confirmar($id) {
  $t = tr_get($id);
  if (!$t) return 'Transferência não encontrada.';
  if (!tr_pode_confirmar($t)) return 'Só quem recebe pode confirmar esta transferência.';
  if ($t['tr_idSaida'] || $t['tr_idEntrada']) return 'Esta transferência já foi lançada.';

  $sede = tr_cong_sede();
  $daSede = (int)$t['tr_origem_cong'] === $sede;
  $up = function ($s) { return function_exists('mb_strtoupper') ? mb_strtoupper($s, 'UTF-8') : strtoupper($s); };

  if ((int)$t['tr_origem_cong'] === (int)$t['tr_destino_cong']) {
    // remanejo entre caixas da mesma congregacao (ex.: Dep. Jovens -> tesouraria da congregacao)
    list($codS, $catS) = tr_cod_saida('Repasse para departamentos e congregações', 218, 1);
    $codE = tr_cod_entrada('Repasse entre caixas', 43);
    $textoSaida   = 'REPASSE PARA O CAIXA ' . $up(tr_caixa_nome($t['tr_destino_caixa']));
    $textoEntrada = 'REPASSE DO CAIXA ' . $up(tr_caixa_nome($t['tr_origem_caixa']));
  } elseif ($daSede) {
    list($codS, $catS) = tr_cod_saida('Repasse para departamentos e congregações', 218, 1);
    $codE = tr_cod_entrada('Repasse do Caixa da Igreja', 41);
    $textoSaida   = 'REPASSE PARA ' . $up(tr_cong_nome($t['tr_destino_cong']));
    $textoEntrada = 'REPASSE DA SEDE';
  } else {
    list($codS, $catS) = tr_cod_saida('Repasse para a sede', 219, 1);
    $codE = tr_cod_entrada('Repasse de congregação', 42);
    $textoSaida   = 'REPASSE PARA A SEDE';
    $textoEntrada = 'REPASSE DA ' . $up(tr_cong_nome($t['tr_origem_cong']));
  }
  $compl = trim((string)$t['tr_motivo']) !== '' ? ' (' . mb_substr($up($t['tr_motivo']), 0, 120) . ')' : '';

  $idSaida = 0;
  try {
    tr_q("INSERT INTO tb_saida (sai_idMembro, sai_nomeRecebedor, sai_idOperacao, sai_idCaixa, sai_valor, sai_data, sai_idCategoria, sai_idCongregacao, sai_idUsuario)
          VALUES (?,?,?,?,?,?,?,?,?)",
      array('1', mb_substr($textoSaida . $compl, 0, 200), $codS, (int)$t['tr_origem_caixa'], (float)$t['tr_valor'], $t['tr_data'], $catS, (int)$t['tr_origem_cong'], tr_uid()));
    $idSaida = (int)tr_db()->lastInsertId();

    tr_q("INSERT INTO tb_entrada (ent_idMembro, ent_nomeContribuinte, ent_idOperacao, ent_idCaixa, ent_valor, ent_data, ent_idCongregacao, ent_idUsuario)
          VALUES (?,?,?,?,?,?,?,?)",
      array(1, mb_substr($textoEntrada . $compl, 0, 200), $codE, (int)$t['tr_destino_caixa'], (float)$t['tr_valor'], $t['tr_data'], (int)$t['tr_destino_cong'], tr_uid()));
    $idEntrada = (int)tr_db()->lastInsertId();

    tr_q("UPDATE tb_transferencia SET tr_status = ?, tr_confirmado_por = ?, tr_confirmado_em = NOW(), tr_idSaida = ?, tr_idEntrada = ? WHERE idTransferencia = ?",
      array(TR_CONFIRMADA, tr_uid(), $idSaida, $idEntrada, (int)$t['idTransferencia']));
    return '';
  } catch (Throwable $e) {
    error_log('Transferencia: ' . $e->getMessage());
    $aviso = $idSaida ? " ATENÇÃO: a saída nº $idSaida já foi gravada no caixa de origem; confira antes de tentar de novo." : '';
    tr_q("UPDATE tb_transferencia SET tr_obs = ?, tr_idSaida = ? WHERE idTransferencia = ?",
      array(mb_substr('ERRO ao lançar: ' . $e->getMessage() . $aviso, 0, 600), $idSaida ?: null, (int)$t['idTransferencia']));
    return 'Não consegui lançar a transferência: ' . $e->getMessage() . $aviso;
  }
}

// ---------------- recusar ----------------
function tr_recusar($id, $motivo = '') {
  $t = tr_get($id);
  if (!$t) return 'Transferência não encontrada.';
  if (!tr_pode_recusar($t)) return 'Você não pode recusar esta transferência.';
  tr_q("UPDATE tb_transferencia SET tr_status = ?, tr_confirmado_por = ?, tr_confirmado_em = NOW(), tr_obs = ? WHERE idTransferencia = ?",
    array(TR_RECUSADA, tr_uid(), mb_substr(trim((string)$motivo), 0, 600), (int)$t['idTransferencia']));
  return '';
}

// ---------------- estornar: desfaz os dois lancamentos ----------------
function tr_estornar($id, $motivo = '') {
  $t = tr_get($id);
  if (!$t) return 'Transferência não encontrada.';
  if (!tr_pode_estornar($t)) return 'Só o pastor presidente estorna, e apenas no mês da transferência. De mês fechado, faça uma transferência no sentido contrário.';
  try {
    if ($t['tr_idSaida'])   tr_q("DELETE FROM tb_saida WHERE idSaida = ?", array((int)$t['tr_idSaida']));
    if ($t['tr_idEntrada']) tr_q("DELETE FROM tb_entrada WHERE idEntrada = ?", array((int)$t['tr_idEntrada']));
    tr_q("UPDATE tb_transferencia SET tr_status = ?, tr_obs = ?, tr_idSaida = NULL, tr_idEntrada = NULL WHERE idTransferencia = ?",
      array(TR_ESTORNADA, mb_substr('Estornada por ' . tr_usuario_nome(tr_uid()) . ' em ' . date('d/m/Y H:i') . '. ' . trim((string)$motivo), 0, 600), (int)$t['idTransferencia']));
    return '';
  } catch (Throwable $e) {
    error_log('Transferencia estorno: ' . $e->getMessage());
    return 'Não consegui estornar: ' . $e->getMessage();
  }
}

// ---------------- listagem ----------------
function tr_listar($filtro = array()) {
  $w = array(); $p = array();
  if (!tr_sede()) { $w[] = '(tr_origem_cong = ? OR tr_destino_cong = ?)'; $p[] = tr_cong(); $p[] = tr_cong(); }
  if (!empty($filtro['status']) || (isset($filtro['status']) && $filtro['status'] !== '')) { $w[] = 'tr_status = ?'; $p[] = (int)$filtro['status']; }
  if (!empty($filtro['cong'])) { $w[] = '(tr_origem_cong = ? OR tr_destino_cong = ?)'; $p[] = (int)$filtro['cong']; $p[] = (int)$filtro['cong']; }
  if (!empty($filtro['de']))  { $w[] = 'tr_data >= ?'; $p[] = $filtro['de']; }
  if (!empty($filtro['ate'])) { $w[] = 'tr_data <= ?'; $p[] = $filtro['ate']; }
  $sql = "SELECT * FROM tb_transferencia" . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . " ORDER BY tr_status = 0 DESC, tr_data DESC, idTransferencia DESC LIMIT 300";
  return tr_linhas($sql, $p);
}
