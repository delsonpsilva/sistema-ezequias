<?php
// Desenho único do cupom (bobina 80 mm) — usado por todos os caixas. 15/11/2026.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (defined('CUP_DESENHO')) return; define('CUP_DESENHO', 1);
require_once __DIR__ . '/../commom/tfpdf_cupom.php';
if (!function_exists('extenso')) require_once __DIR__ . '/../bd/extenso.php';

class CupomPDF extends tFPDF { function Footer() { $this->SetY(1); } }

// uma via do cupom. $d: tipo (E/S), controle, data, cong_cod, cong_nome, cod, descricao, caixa, valor, membro, nome, usuario, referente
function cup_via($fpdf, $d, $via) {
  $L = 6.7; $sai = $d['tipo'] === 'S';
  $valor = number_format((float)$d['valor'], 2, ',', '.');
  include __DIR__ . '/../commom/HeaderCupom.php';
  $fpdf->Cell($L, 0.5, $sai ? 'RECIBO DE SAÍDA' : 'RECIBO DE ENTRADA', 0, 1, 'C');
  $fpdf->Cell($L, 0.4, trim($d['cong_cod'] . ' ' . $d['cong_nome']), 0, 1, 'L');
  $fpdf->Cell(3.3, 0.4, 'Data: ' . date('d/m/Y', strtotime($d['data'])), 0, 0, 'L');
  $fpdf->Cell(3.4, 0.4, 'Controle: ' . str_pad((string)$d['controle'], 4, '0', STR_PAD_LEFT), 0, 1, 'R');
  $fpdf->Cell(3, 0.4, $d['cod'], 0, 0, 'L');
  $fpdf->Cell(3.7, 0.4, $d['descricao'], 0, 1, 'R');
  $fpdf->Cell($L, 0.4, 'Caixa: ' . $d['caixa'], 0, 1, 'L');
  $fpdf->SetFont('Cambria', '', 12);
  $fpdf->Cell($L, 0.6, 'Valor: R$ ' . $valor, 0, 1, 'R');
  $fpdf->SetFont('Cambria', '', 9.5);
  $fpdf->Ln(0.1);
  if ($d['membro'] !== '') { $fpdf->Cell(2, 0.4, $d['membro'], 0, 0, 'L'); $fpdf->MultiCell(4.7, 0.4, $d['nome'], 0, 'L'); }
  else $fpdf->MultiCell($L, 0.4, $d['nome'], 0, 'L');
  $fpdf->Ln(0.6);
  $ext = extenso((float)$d['valor']);
  if ($sai) $fpdf->MultiCell($L, 0.6, '    Recebi da @@IGREJA_NOME_CURTO@@ a importância de R$ ' . $valor . ' (' . $ext . '), referente a ' . $d['referente'] . '.', 0, 'L');
  else $fpdf->MultiCell($L, 0.6, '    Recebemos de ' . $d['nome'] . ' a importância de R$ ' . $valor . ' (' . $ext . '), referente a ' . $d['referente'] . '.', 0, 'L');
  $linha = '___________________________________________________';
  if ($sai) {
    $fpdf->Ln(0.9);
    $fpdf->Cell($L, 0.3, $linha, 0, 1, 'C');
    $fpdf->Cell($L, 0.5, 'Assinatura de quem recebeu', 0, 1, 'C');
    $fpdf->Ln(0.2);
    foreach (array('Nome: ', 'CPF: ') as $rot) { $t = $rot; while ($fpdf->GetStringWidth($t . '_') < $L - 0.25) $t .= '_'; $fpdf->Cell($L, 0.6, $t, 0, 1, 'L'); }
    $fpdf->Ln(0.8);
    $fpdf->Cell($L, 0.3, $linha, 0, 1, 'C');
    $fpdf->Cell($L, 0.5, 'Tesoureiro(a): ' . $d['usuario'], 0, 1, 'C');
  } else {
    $fpdf->Ln(0.7);
    $fpdf->Cell($L, 0.3, $linha, 0, 1, 'C');
    $fpdf->Cell($L, 0.5, 'Assinatura do(a) Tesoureiro(a)', 0, 1, 'C');
    $fpdf->Cell($L, 0.6, 'Tesoureiro(a): ' . $d['usuario'], 0, 1, 'L');
    $fpdf->SetFont('Cambria', '', 7.5);
    $fpdf->Cell($L, 0.6, 'Ml 3.10 - Trazei todos os dízimos a Casa do Senhor', 0, 1, 'L');
    $fpdf->SetFont('Cambria', '', 9.5);
  }
  $fpdf->Cell(3, 0.6, 'Controle: ' . str_pad((string)$d['controle'], 4, '0', STR_PAD_LEFT), 0, 0, 'L');
  $fpdf->Cell(3.7, 0.6, $via, 0, 1, 'R');
  $fpdf->Ln(0.3);
  $fpdf->Cell($L, 0.3, '________________________________________________________________________', 0, 1, 'C');
  $fpdf->Ln(0.4);
}

function cup_pdf(array $d) {
  foreach (array('cong_cod', 'cong_nome', 'cod', 'descricao', 'caixa', 'membro', 'nome', 'usuario', 'referente') as $k) $d[$k] = trim((string)($d[$k] ?? ''));
  if ($d['referente'] === '') $d['referente'] = $d['descricao'];
  if ($d['nome'] === '') $d['nome'] = 'Não identificado';
  $fpdf = new CupomPDF('P', 'cm', array(40, 8));
  $fpdf->SetMargins(0.3, 1, 0.3);
  $fpdf->AddFont('Cambria', '', 'Cambria.ttf', true);
  $fpdf->AddPage();
  $fpdf->SetTitle('Cupom ' . $d['controle'], true);
  $fpdf->SetAutoPageBreak(false);
  $fpdf->SetFont('Cambria', '', 9.5);
  cup_via($fpdf, $d, '1ª Via - Tesouraria');
  cup_via($fpdf, $d, $d['tipo'] === 'S' ? '2ª Via - Recebedor' : '2ª Via - Contribuinte');
  $fpdf->Output('Cupom ' . $d['controle'] . '.pdf', 'I');
}
function cup_negado($msg = 'Cupom não encontrado ou de outro caixa.') {
  http_response_code(404); header('Content-Type: text/html; charset=utf-8');
  echo '<!DOCTYPE html><html lang="pt-br"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Cupom</title><body style="font-family:Arial,sans-serif;padding:40px;text-align:center;color:#334155"><h3>' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</h3><p><a href="javascript:window.close()">Fechar</a></p></body></html>';
  exit;
}
