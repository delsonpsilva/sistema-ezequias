<?php
// Cupom de um lançamento do Caixa da Construção — só para quem tem acesso à obra. 15/11/2026.
require_once __DIR__ . '/_lanc.php';
require_once __DIR__ . '/../_cupom/desenho.php';
$l = obra_lanc_get((int)($_GET['id'] ?? 0));
if (!$l || (int)$l['ol_status'] !== 1 || !obra_papel($l['ol_idObra'])) cup_negado('Lançamento não encontrado nesta obra.');
$o = obra_get($l['ol_idObra']);
$sai = $l['ol_tipo'] === 'S';
$cong = (int)($l['ol_idCongregacao'] ?? 0); $congNome = '';
if ($cong) { try { $congNome = (string)obra_valor("SELECT cong_nome FROM tb_congregacao WHERE idCongregacao = ?", array($cong)); } catch (Throwable $e) { } }
$nome = $sai ? (string)($l['of_nome'] ?? '') : (string)$l['ol_origem'];
if (trim($nome) === '') $nome = $l['ol_descricao'] !== '' ? $l['ol_descricao'] : ($congNome !== '' ? $congNome : 'Não identificado');
$ref = $l['ol_categoria'] . ($l['ol_descricao'] !== '' && $l['ol_descricao'] !== $nome ? ' - ' . $l['ol_descricao'] : '') . ($l['ol_documento'] !== '' ? ' (doc. ' . $l['ol_documento'] . ')' : '');
$d = array('tipo' => $sai ? 'S' : 'E', 'controle' => (int)$l['idLanc'], 'data' => $l['ol_data'], 'valor' => (float)$l['ol_valor'],
  'cong_cod' => $cong ? str_pad((string)$cong, 4, '0', STR_PAD_LEFT) : '', 'cong_nome' => $congNome !== '' ? $congNome : 'Caixa da Construção',
  'cod' => $l['ol_forma'], 'descricao' => $l['ol_categoria'], 'caixa' => $o ? $o['obr_nome'] : 'Construção',
  'membro' => '', 'nome' => $nome, 'usuario' => obra_usuario_nome($l['ol_criado_por']), 'referente' => $ref);
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
cup_pdf($d);
