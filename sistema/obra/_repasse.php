<?php
// Repasses do caixa da Igreja para outros caixas (Construção, Missões, Fundo Patrimonial, departamentos)
// Gravação no caixa da igreja segue o mesmo padrão das telas da tesouraria:
//   saída  -> tb_saida   (sai_idOperacao = nº do código de saída, sai_idCategoria = categoria do código)
//   entrada-> tb_entrada (ent_idOperacao = nº do código de entrada)
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
require_once __DIR__ . '/_lanc.php';

define('REP_CAIXA_IGREJA', 1);
function rep_status_nome($s) { return array(0 => 'Aguardando o pastor', 1 => 'Autorizado — falta lançar', 2 => 'Concluído', 3 => 'Recusado', 4 => 'Cancelado')[(int)$s] ?? '?'; }
function rep_pode() { return in_array(obra_nivel(), array(1, 2), true); }   // pastor presidente e tesouraria geral
function rep_pendentes() {
  try {
    if (obra_admin()) return (int)obra_valor("SELECT COUNT(*) FROM tb_obra_repasse WHERE rp_status IN (0,1)");
    if (obra_nivel() === 2) return (int)obra_valor("SELECT COUNT(*) FROM tb_obra_repasse WHERE rp_status = 1");
  } catch (Throwable $e) {}
  return 0;
}
function rep_caixa_missoes() { return defined('TEMA_CAIXA_MISSOES') ? (int)TEMA_CAIXA_MISSOES : 2; }

// de onde o repasse pode sair: caixa da Igreja ou o Fundo Patrimonial da Igreja
function rep_origens() {
  static $o = null; if ($o !== null) return $o;
  $o = array(REP_CAIXA_IGREJA => 'Caixa da Igreja');
  try { foreach (obra_linhas("SELECT fu_idCaixa, fu_nome FROM tb_fundo WHERE fu_status = 1 AND fu_idCaixaOrigem = ? ORDER BY idFundo", array(REP_CAIXA_IGREJA)) as $f) $o[(int)$f['fu_idCaixa']] = $f['fu_nome']; } catch (Throwable $e) {}
  return $o;
}
function rep_origem_id($rp) { $i = (int)($rp['rp_idCaixaOrigem'] ?? 0); $o = rep_origens(); return isset($o[$i]) ? $i : REP_CAIXA_IGREJA; }
function rep_origem_nome($rp) { $o = rep_origens(); return $o[rep_origem_id($rp)]; }

// destinos possíveis: obras ativas + caixas ativos (menos o da igreja)
function rep_destinos() {
  $d = array();
  foreach (obra_linhas("SELECT idObra, obr_nome FROM tb_obra WHERE obr_status = 1 ORDER BY obr_nome") as $o) $d['o' . $o['idObra']] = 'Caixa da Construção — ' . $o['obr_nome'];
  try { foreach (obra_linhas("SELECT idCaixa, caixa_nome FROM tb_tipo_caixa WHERE caixa_status = 1 AND idCaixa <> ? ORDER BY idCaixa", array(REP_CAIXA_IGREJA)) as $c) $d['c' . $c['idCaixa']] = 'Caixa ' . $c['caixa_nome']; } catch (Throwable $e) {}
  return $d;
}

// acha (ou cria) um código de saída; devolve [numero, categoria]
function rep_cod_saida($descricao, $preferido, $categoria) {
  $r = obra_linha("SELECT codS_numero, codS_categoria FROM tb_codigo_saida WHERE codS_descricao = ? LIMIT 1", array($descricao));
  if ($r) return array((int)$r['codS_numero'], (int)$r['codS_categoria']);
  $n = (int)$preferido;
  while (obra_valor("SELECT COUNT(*) FROM tb_codigo_saida WHERE codS_numero = ?", array($n))) $n++;
  obra_q("INSERT INTO tb_codigo_saida (codS_numero, codS_descricao, codS_categoria) VALUES (?,?,?)", array($n, $descricao, (int)$categoria));
  return array($n, (int)$categoria);
}
function rep_cod_entrada($descricao, $preferido) {
  $r = obra_valor("SELECT codE_numero FROM tb_codigo_entrada WHERE codE_descricao = ? LIMIT 1", array($descricao));
  if ($r) return (int)$r;
  $n = (int)$preferido;
  while (obra_valor("SELECT COUNT(*) FROM tb_codigo_entrada WHERE codE_numero = ?", array($n))) $n++;
  obra_q("INSERT INTO tb_codigo_entrada (codE_numero, codE_descricao) VALUES (?,?)", array($n, $descricao));
  return $n;
}
function rep_cod_existente_saida($numero) { $r = obra_linha("SELECT codS_numero, codS_categoria FROM tb_codigo_saida WHERE codS_numero = ? LIMIT 1", array((int)$numero)); return $r ? array((int)$r['codS_numero'], (int)$r['codS_categoria']) : null; }
function rep_cod_existente_entrada($numero) { return obra_valor("SELECT COUNT(*) FROM tb_codigo_entrada WHERE codE_numero = ?", array((int)$numero)) ? (int)$numero : null; }

// congregação usada nos lançamentos da sede (a mais comum no caixa da igreja)
function rep_congregacao_sede() {
  static $c = null; if ($c !== null) return $c;
  $c = (int)obra_valor("SELECT ent_idCongregacao FROM tb_entrada WHERE ent_idCaixa = ? GROUP BY ent_idCongregacao ORDER BY COUNT(*) DESC LIMIT 1", array(REP_CAIXA_IGREJA));
  return $c ?: ($c = 1);
}

// Executa o repasse: sai do caixa da igreja e entra no destino. Devolve '' se deu certo ou a mensagem de erro.
function rep_executar($rp, $data, $forma) {
  if (!empty($rp['rp_idSaida'])) return 'Este repasse já tem a saída nº ' . $rp['rp_idSaida'] . ' gravada no caixa da igreja. Confira com o pastor antes de lançar de novo.';
  $valor = (float)$rp['rp_valor'];
  $cong = rep_congregacao_sede();
  $origem = rep_origem_id($rp); $origemNome = rep_origem_nome($rp);
  if ($rp['rp_destino'] !== 'obra' && (int)$rp['rp_idCaixa'] === $origem) return 'O repasse não pode sair e entrar no mesmo caixa.';
  $uid = obra_uid();
  $up = function ($s) { return mb_strtoupper($s, 'UTF-8'); };
  $idSaida = null; $idEntrada = null; $idLanc = null;
  try {
    // 1) códigos conforme o destino
    if ($rp['rp_destino'] === 'obra') {
      $obra = obra_get($rp['rp_idObra']);
      if (!$obra) return 'Obra de destino não encontrada.';
      list($codS, $catS) = rep_cod_saida('Repasse para Caixa da Construção', 219, 1);
      $texto = 'REPASSE PARA CAIXA DA CONSTRUÇÃO - ' . $up($obra['obr_nome']);
    } else {
      $caixa = obra_linha("SELECT * FROM tb_tipo_caixa WHERE idCaixa = ?", array((int)$rp['rp_idCaixa']));
      if (!$caixa) return 'Caixa de destino não encontrado.';
      $nomeCx = $caixa['caixa_nome'];
      if ((int)$caixa['idCaixa'] === rep_caixa_missoes()) {
        list($codS, $catS) = rep_cod_saida('Repasse para Missões', 220, 1);
        $codE = rep_cod_entrada('Repasse do Caixa da Igreja', 41);
      } elseif (preg_match('/patrimon/i', $nomeCx) && ($fp = rep_cod_existente_saida(290)) && rep_cod_existente_entrada(99)) {
        list($codS, $catS) = $fp; $codE = 99;          // mesmo padrão já usado: saída 290 / entrada 99
      } else {
        $cx = rep_cod_existente_saida(218);
        list($codS, $catS) = $cx ?: rep_cod_saida('Repasse para departamentos e congregações', 218, 1);
        $codE = rep_cod_entrada('Repasse do Caixa da Igreja', 41);
      }
      $texto = 'REPASSE PARA CAIXA ' . $up($nomeCx);
    }
    $complemento = trim($rp['rp_motivo']) !== '' ? ' (' . mb_substr($up($rp['rp_motivo']), 0, 120) . ')' : '';
    // 2) saída do caixa da igreja
    obra_q("INSERT INTO tb_saida (sai_idMembro, sai_nomeRecebedor, sai_idOperacao, sai_idCaixa, sai_valor, sai_data, sai_idCategoria, sai_idCongregacao, sai_idUsuario)
      VALUES (?,?,?,?,?,?,?,?,?)", array('1', mb_substr($texto . $complemento, 0, 200), $codS, $origem, $valor, $data, $catS, $cong, $uid));
    $idSaida = (int)obra_db()->lastInsertId();
    obra_q("UPDATE tb_obra_repasse SET rp_idSaida = ? WHERE idRepasse = ?", array($idSaida, $rp['idRepasse']));
    // 3) entrada no destino
    if ($rp['rp_destino'] === 'obra') {
      obra_q("INSERT INTO tb_obra_lanc (ol_idObra, ol_tipo, ol_data, ol_valor, ol_categoria, ol_origem, ol_forma, ol_descricao, ol_documento, ol_criado_por, ol_idRepasse)
        VALUES (?,?,?,?,?,?,?,?,?,?,?)", array((int)$rp['rp_idObra'], 'E', $data, $valor, ($origem === REP_CAIXA_IGREJA ? 'Repasse do caixa da igreja' : 'Repasse do Fundo Patrimonial'), $origemNome, $forma,
        trim('Repasse autorizado pelo pastor presidente. ' . $rp['rp_motivo']), 'Repasse nº ' . $rp['idRepasse'], $uid, $rp['idRepasse']));
      $idLanc = (int)obra_db()->lastInsertId();
      obra_log($rp['rp_idObra'], $idLanc, 'repasse', 'Recebido de ' . $origemNome . ': ' . obra_moeda($valor) . ' (repasse nº ' . $rp['idRepasse'] . ', saída nº ' . $idSaida . ' no caixa da igreja)');
    } else {
      obra_q("INSERT INTO tb_entrada (ent_idMembro, ent_nomeContribuinte, ent_idOperacao, ent_idCaixa, ent_valor, ent_data, ent_idCongregacao, ent_idUsuario)
        VALUES (?,?,?,?,?,?,?,?)", array(1, mb_substr(($origem === REP_CAIXA_IGREJA ? 'REPASSE DO CAIXA DA IGREJA' : 'REPASSE DO ' . $up($origemNome)) . $complemento, 0, 200), $codE, (int)$rp['rp_idCaixa'], $valor, $data, $cong, $uid));
      $idEntrada = (int)obra_db()->lastInsertId();
    }
    obra_q("UPDATE tb_obra_repasse SET rp_status = 2, rp_executado_por = ?, rp_executado_em = NOW(), rp_data = ?, rp_forma = ?, rp_idSaida = ?, rp_idEntrada = ?, rp_idLanc = ? WHERE idRepasse = ?",
      array($uid, $data, $forma, $idSaida, $idEntrada, $idLanc, $rp['idRepasse']));
    obra_log((int)$rp['rp_idObra'], (int)$idLanc, 'repasse_ok', 'Repasse nº ' . $rp['idRepasse'] . ' lançado: ' . obra_moeda($valor) . ' para ' . $rp['rp_destino_nome']);
    return '';
  } catch (Throwable $e) {
    error_log('Repasse: ' . $e->getMessage());
    obra_q("UPDATE tb_obra_repasse SET rp_obs = ? WHERE idRepasse = ?", array(mb_substr('ERRO ao lançar: ' . $e->getMessage() . ($idSaida ? " (a saída nº $idSaida já foi gravada no caixa da igreja — confira antes de tentar de novo)" : ''), 0, 600), $rp['idRepasse']));
    return 'Não consegui lançar o repasse: ' . $e->getMessage() . ($idSaida ? " — ATENÇÃO: a saída nº $idSaida já entrou no caixa da igreja; confira antes de tentar de novo." : '');
  }
}

// Troca de onde saiu um repasse já lançado (caixa da Igreja <-> Fundo Patrimonial). Só o pastor presidente, só no mês atual.
function rep_trocar_origem($rp, $nova) {
  $o = rep_origens(); $nova = (int)$nova; $atual = rep_origem_id($rp);
  if (!isset($o[$nova])) return 'Caixa de origem inválido.';
  if ((int)$rp['rp_status'] !== 2 || empty($rp['rp_idSaida'])) return 'Só dá para trocar a origem de um repasse já lançado.';
  if ((string)$rp['rp_data'] < date('Y-m-01')) return 'Este repasse é de um mês anterior; a origem não pode mais ser trocada por aqui.';
  if ($nova === $atual) return 'Este repasse já sai de ' . $o[$nova] . '.';
  if ($rp['rp_destino'] !== 'obra' && (int)$rp['rp_idCaixa'] === $nova) return 'O repasse não pode sair e entrar no mesmo caixa.';
  try {
    $n = obra_q("UPDATE tb_saida SET sai_idCaixa = ? WHERE idSaida = ? AND sai_idCaixa = ?", array($nova, (int)$rp['rp_idSaida'], $atual))->rowCount();
    if ($n !== 1) return 'Não achei a saída nº ' . (int)$rp['rp_idSaida'] . ' em ' . $o[$atual] . '. Nada foi mudado.';
    obra_q("UPDATE tb_obra_repasse SET rp_idCaixaOrigem = ? WHERE idRepasse = ?", array($nova, (int)$rp['idRepasse']));
    if (!empty($rp['rp_idLanc'])) obra_q("UPDATE tb_obra_lanc SET ol_origem = ?, ol_categoria = ? WHERE idLanc = ?", array($o[$nova], $nova === REP_CAIXA_IGREJA ? 'Repasse do caixa da igreja' : 'Repasse do Fundo Patrimonial', (int)$rp['rp_idLanc']));
    obra_log((int)$rp['rp_idObra'], (int)$rp['rp_idLanc'], 'repasse_origem', 'Repasse nº ' . $rp['idRepasse'] . ' (' . obra_moeda($rp['rp_valor']) . '): saída nº ' . $rp['rp_idSaida'] . ' passou de ' . $o[$atual] . ' para ' . $o[$nova]);
    return '';
  } catch (Throwable $e) { error_log('Repasse origem: ' . $e->getMessage()); return 'Não consegui trocar a origem: ' . $e->getMessage(); }
}
