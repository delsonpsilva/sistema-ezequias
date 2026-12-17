<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Carteirinhas novas — modelos (temas), só dados de identificação, QR Code desenhado no próprio PDF.
if (defined('TEMA_CART_OK')) return;
define('TEMA_CART_OK', 1);
require_once __DIR__ . '/dados.php';
@include_once __DIR__ . '/../conf.php';
require_once __DIR__ . '/../commom/tfpdf.php';
if (!defined('QR_CACHEABLE')) define('QR_CACHEABLE', false);
if (!defined('QR_LOG_DIR')) define('QR_LOG_DIR', false);
require_once __DIR__ . '/../commom/phpqrcode.php';

define('CART_W', 85.6);
define('CART_H', 54);
define('CART_URL_VALIDACAO', '@@URL_SISTEMA@@/validacao-membro?key=');

function cart_temas() {
  return array(
    'classico' => array('nome' => 'Clássico amarelo', 'cab' => array('#141414', '#3a3a3a'), 'corpo' => array('#ffd60a', '#ffb703'), 'campo' => '#ffffff', 'rotulo' => '#b45309', 'valor' => '#111111', 'cabtxt' => '#ffffff', 'rodape' => '#141414', 'destaque' => '#f59e0b'),
    '@@SLUG@@' => array('nome' => 'Cores da igreja', 'cab' => array('#1d4ed8', '#7c3aed', '#f97316'), 'corpo' => array('#ffffff', '#f5f3ff'), 'campo' => '#eef2ff', 'rotulo' => '#5b21b6', 'valor' => '#111827', 'cabtxt' => '#ffffff', 'rodape' => '#1d4ed8', 'destaque' => '#f97316'),
    'azul' => array('nome' => 'Azul real', 'cab' => array('#0b2a6f', '#1d4ed8'), 'corpo' => array('#f8fafc', '#e0e7ff'), 'campo' => '#ffffff', 'rotulo' => '#1d4ed8', 'valor' => '#0f172a', 'cabtxt' => '#ffffff', 'rodape' => '#0b2a6f', 'destaque' => '#facc15'),
    'branco' => array('nome' => 'Branco elegante', 'cab' => array('#ffffff', '#ffffff'), 'corpo' => array('#ffffff', '#ffffff'), 'campo' => '#f1f5f9', 'rotulo' => '#a16207', 'valor' => '#0f172a', 'cabtxt' => '#0f172a', 'rodape' => '#c9a227', 'destaque' => '#c9a227'),
    'vinho' => array('nome' => 'Vinho e dourado', 'cab' => array('#5b0f14', '#9f1239'), 'corpo' => array('#fffaf0', '#fef3c7'), 'campo' => '#ffffff', 'rotulo' => '#9f1239', 'valor' => '#1f1f1f', 'cabtxt' => '#ffffff', 'rodape' => '#5b0f14', 'destaque' => '#d4a017'),
    'verde' => array('nome' => 'Verde esperança', 'cab' => array('#064e3b', '#059669'), 'corpo' => array('#f0fdf4', '#dcfce7'), 'campo' => '#ffffff', 'rotulo' => '#047857', 'valor' => '#052e16', 'cabtxt' => '#ffffff', 'rodape' => '#064e3b', 'destaque' => '#facc15'),
  );
}

function cart_rgb($hex) { $h = ltrim($hex, '#'); return array(hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))); }
function cart_mix($a, $b, $t) { return array((int)round($a[0] + ($b[0] - $a[0]) * $t), (int)round($a[1] + ($b[1] - $a[1]) * $t), (int)round($a[2] + ($b[2] - $a[2]) * $t)); }

class CartPDF extends tFPDF {
  function RoundedRect($x, $y, $w, $h, $r, $style = '') {
    $k = $this->k; $hp = $this->h;
    $op = ($style == 'F') ? 'f' : (($style == 'FD' || $style == 'DF') ? 'B' : 'S');
    $MyArc = 4 / 3 * (sqrt(2) - 1);
    $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));
    $xc = $x + $w - $r; $yc = $y + $r;
    $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
    $this->_arc($xc + $r * $MyArc, $yc - $r, $xc + $r, $yc - $r * $MyArc, $xc + $r, $yc);
    $xc = $x + $w - $r; $yc = $y + $h - $r;
    $this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
    $this->_arc($xc + $r, $yc + $r * $MyArc, $xc + $r * $MyArc, $yc + $r, $xc, $yc + $r);
    $xc = $x + $r; $yc = $y + $h - $r;
    $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
    $this->_arc($xc - $r * $MyArc, $yc + $r, $xc - $r, $yc + $r * $MyArc, $xc - $r, $yc);
    $xc = $x + $r; $yc = $y + $r;
    $this->_out(sprintf('%.2F %.2F l', $x * $k, ($hp - $yc) * $k));
    $this->_arc($xc - $r, $yc - $r * $MyArc, $xc - $r * $MyArc, $yc - $r, $xc, $yc - $r);
    $this->_out($op);
  }
  function _arc($x1, $y1, $x2, $y2, $x3, $y3) {
    $h = $this->h;
    $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c ', $x1 * $this->k, ($h - $y1) * $this->k, $x2 * $this->k, ($h - $y2) * $this->k, $x3 * $this->k, ($h - $y3) * $this->k));
  }
  function Poligono($p, $style = 'F') {
    $op = ($style == 'F') ? 'f' : 'S'; $h = $this->h; $k = $this->k; $s = '';
    for ($i = 0; $i < count($p); $i += 2) $s .= sprintf('%.2F %.2F', $p[$i] * $k, ($h - $p[$i + 1]) * $k) . ($i == 0 ? ' m ' : ' l ');
    $this->_out($s . $op);
  }
  function Circulo($x, $y, $r, $style = 'F') {
    $this->RoundedRect($x - $r, $y - $r, 2 * $r, 2 * $r, $r, $style);
  }
  // Gradiente (horizontal ou vertical) com várias cores
  function Gradiente($x, $y, $w, $h, $cores, $vertical = false) {
    $rgb = array_map('cart_rgb', $cores); $n = count($rgb);
    $passos = 60; $tam = ($vertical ? $h : $w) / $passos;
    for ($i = 0; $i < $passos; $i++) {
      $t = $i / ($passos - 1); $seg = min($n - 2, (int)floor($t * ($n - 1))); $tt = $t * ($n - 1) - $seg;
      $c = $n == 1 ? $rgb[0] : cart_mix($rgb[$seg], $rgb[$seg + 1], $tt);
      $this->SetFillColor($c[0], $c[1], $c[2]);
      if ($vertical) $this->Rect($x, $y + $i * $tam, $w, $tam + 0.05, 'F'); else $this->Rect($x + $i * $tam, $y, $tam + 0.05, $h, 'F');
    }
  }
  // QR Code desenhado em vetor (não precisa de imagem nem de serviço externo)
  function QR($texto, $x, $y, $tam) {
    $m = QRcode::text($texto, false, QR_ECLEVEL_M, 1, 0);
    $n = count($m); if (!$n) return;
    $mod = $tam / $n;
    $this->SetFillColor(0, 0, 0);
    for ($l = 0; $l < $n; $l++) {
      $linha = $m[$l]; $len = strlen($linha); $c = 0;
      while ($c < $len) {
        if ($linha[$c] === '1') { $ini = $c; while ($c < $len && $linha[$c] === '1') $c++; $this->Rect($x + $ini * $mod, $y + $l * $mod, ($c - $ini) * $mod + 0.01, $mod + 0.01, 'F'); }
        else $c++;
      }
    }
  }
  function Cor($hex, $tipo = 'T') { $c = cart_rgb($hex); if ($tipo === 'T') $this->SetTextColor($c[0], $c[1], $c[2]); elseif ($tipo === 'F') $this->SetFillColor($c[0], $c[1], $c[2]); else $this->SetDrawColor($c[0], $c[1], $c[2]); }
  // Texto que diminui sozinho para caber na largura
  function TextoCabe($x, $y, $w, $txt, $tamMax, $estilo = '', $tamMin = 4) {
    $t = $tamMax; $this->SetFont('Calibri', $estilo, $t);
    while ($t > $tamMin && $this->GetStringWidth($txt) > $w) { $t -= 0.25; $this->SetFont('Calibri', $estilo, $t); }
    $this->Text($x, $y, $txt);
  }
}

function cart_titulo($nome) { return mb_convert_case(mb_strtolower(trim((string)$nome), 'UTF-8'), MB_CASE_TITLE, 'UTF-8'); }
function cart_data($d) { $t = strtotime((string)$d); return ($t && $d && substr((string)$d, 0, 4) !== '0000') ? date('d/m/Y', $t) : '—'; }
function cart_numero($id) { return str_pad((string)(int)$id, 6, '0', STR_PAD_LEFT); }

// Busca os membros e garante o código (hash) do QR Code
function cart_membros($ids, $idCongRestrita = 0) {
  $ids = array_values(array_unique(array_filter(array_map('intval', (array)$ids))));
  if (!$ids) return array();
  $in = implode(',', $ids);
  $w = $idCongRestrita ? ' AND c.comp_congregacao = ' . (int)$idCongRestrita : '';
  $l = tema_linhas("SELECT m.idMembro, m.mem_nome, m.mem_foto, m.mem_hash, m.mem_nascimento, m.mem_status, MAX(c.comp_dataBatismo) comp_dataBatismo, MAX(g.cong_nome) cong_nome,
      (SELECT cargo_valor FROM tb_cargo WHERE cargo_idMembro = m.idMembro AND cargo_tipo = 1 ORDER BY idCargo DESC LIMIT 1) cargo
    FROM tb_membro m LEFT JOIN tb_complemento c ON c.comp_idMembro = m.idMembro LEFT JOIN tb_congregacao g ON g.idCongregacao = c.comp_congregacao
    WHERE m.idMembro IN ($in) $w GROUP BY m.idMembro ORDER BY mem_nome");
  $db = tema_db();
  foreach ($l as &$m) {
    if (!preg_match('/^[a-zA-Z0-9]{8,}$/', (string)$m['mem_hash'])) {
      $m['mem_hash'] = substr(hash('sha256', $m['idMembro'] . '|' . (defined('HASH_CARTEIRINHA') ? HASH_CARTEIRINHA : '') . '|' . bin2hex(random_bytes(8))), 0, 24);
      if ($db) { try { $db->prepare("UPDATE tb_membro SET mem_hash = ? WHERE idMembro = ?")->execute(array($m['mem_hash'], $m['idMembro'])); } catch (Throwable $e) {} }
    }
  }
  unset($m);
  return $l;
}

function cart_frente(CartPDF $p, $x, $y, $m, $T, $op) {
  $W = CART_W; $H = CART_H; $raiz = dirname(__DIR__);
  // fundo
  $p->Gradiente($x, $y, $W, $H, $T['corpo'], true);
  // faixa decorativa diagonal no canto inferior
  $p->Cor($T['destaque'], 'F'); $p->Poligono(array($x + $W - 30, $y + $H, $x + $W, $y + $H - 22, $x + $W, $y + $H));
  // cabeçalho
  $p->Gradiente($x, $y, $W, 13, $T['cab']);
  $p->Cor($T['destaque'], 'F'); $p->Rect($x, $y + 13, $W, 0.7, 'F');
  $p->SetFillColor(255, 255, 255); $p->Circulo($x + 7.2, $y + 6.5, 5.4);
  $p->Image($raiz . '/_tema/img/logo-igreja.png', $x + 3.6, $y + 2.1, 0, 8.8);
  $p->Cor($T['cabtxt']);
  $p->TextoCabe($x + 14, $y + 5.4, 52, '@@IGREJA_NOME_MAI@@', 7, 'N');
  $p->TextoCabe($x + 14, $y + 9.2, 52, 'em @@CIDADE@@  •  @@SIGLA@@', 5.6, '');
  $p->Cor($T['destaque'], 'F'); $p->RoundedRect($x + $W - 19, $y + 3.8, 16.5, 5, 2.5, 'F');
  $p->Cor($T['cab'][0] === '#ffffff' ? '#ffffff' : $T['cab'][0]); $p->SetFont('Calibri', 'N', 5.4);
  $p->SetXY($x + $W - 19, $y + 3.8); $p->Cell(16.5, 5, 'MEMBRO', 0, 0, 'C');
  // foto
  $fx = $x + 4; $fy = $y + 16.5; $fw = 21; $fh = 27;
  $p->SetFillColor(255, 255, 255); $p->Cor($T['destaque'], 'D'); $p->SetLineWidth(0.6); $p->RoundedRect($fx - 0.6, $fy - 0.6, $fw + 1.2, $fh + 1.2, 2.4, 'FD');
  $foto = $m['mem_foto'] ? $raiz . '/' . ltrim($m['mem_foto'], './') : '';
  $ok = false;
  if ($foto && is_file($foto) && stripos($foto, 'default') === false) { try { $p->Image($foto, $fx, $fy, $fw, $fh); $ok = true; } catch (Throwable $e) { $ok = false; } }
  if (!$ok) { $p->Cor('#94a3b8'); $p->SetFont('Calibri', 'N', 16); $p->SetXY($fx, $fy + 9); $p->Cell($fw, 8, mb_strtoupper(tema_iniciais($m['mem_nome']), 'UTF-8'), 0, 0, 'C'); $p->SetFont('Calibri', '', 4.5); $p->SetXY($fx, $fy + 18); $p->Cell($fw, 4, 'sem foto', 0, 0, 'C'); }
  // campos
  $cx = $x + 28; $cw = 53.6;
  $campo = function ($rot, $val, $xx, $yy, $ww, $tam = 6.8) use ($p, $T) {
    $p->Cor($T['rotulo']); $p->SetFont('Calibri', 'N', 4.4); $p->Text($xx + 0.4, $yy, mb_strtoupper($rot, 'UTF-8'));
    $p->Cor($T['campo'], 'F'); $p->RoundedRect($xx, $yy + 0.8, $ww, 4.6, 1.2, 'F');
    $p->Cor($T['valor']); $p->TextoCabe($xx + 1.2, $yy + 4.3, $ww - 2.2, (string)$val, $tam, 'N', 4.2);
  };
  $campo('Nome', mb_strtoupper(trim($m['mem_nome']), 'UTF-8'), $cx, $y + 17.6, $cw, 7.2);
  $campo('Congregação', cart_titulo($m['cong_nome'] ?: 'Templo Sede'), $cx, $y + 24.6, $cw);
  $w3 = ($cw - 2) / 3;
  $campo('Nº do membro', cart_numero($m['idMembro']), $cx, $y + 31.6, $w3);
  $campo('Emissão', $op['emissao'], $cx + $w3 + 1, $y + 31.6, $w3);
  $campo('Validade', $op['validade'], $cx + 2 * ($w3 + 1), $y + 31.6, $w3);
  $extra = array();
  if (!empty($op['cargo']) && $m['cargo'] && !in_array(mb_strtolower($m['cargo'], 'UTF-8'), array('membro', 'congregado', 'nd'), true)) $extra[] = array('Cargo', cart_titulo($m['cargo']));
  if (!empty($op['nascimento'])) $extra[] = array('Nascimento', cart_data($m['mem_nascimento']));
  if (!empty($op['batismo'])) $extra[] = array('Batismo', cart_data($m['comp_dataBatismo']));
  if ($extra) {
    $we = (($cw - 12) - (count($extra) - 1)) / count($extra);
    foreach ($extra as $i => $e) $campo($e[0], $e[1], $cx + $i * ($we + 1), $y + 38.6, $we);
  }
  // CEADEP no canto inferior direito
  $p->SetFillColor(255, 255, 255); $p->RoundedRect($x + $W - 12.6, $y + $H - 13.2, 11, 10, 1.6, 'F');
  $p->Image($raiz . '/_tema/img/logo-ceadep.png', $x + $W - 12, $y + $H - 12.6, 9.8);
  // rodapé
  $p->Cor($T['rodape'], 'F'); $p->Rect($x, $y + $H - 2.6, $W - 30, 2.6, 'F');
  $p->SetTextColor(255, 255, 255); $p->SetFont('Calibri', '', 4.2); $p->Text($x + 4, $y + $H - 0.8, 'Documento pessoal e intransferível');
}

function cart_verso(CartPDF $p, $x, $y, $m, $T, $op) {
  $W = CART_W; $H = CART_H; $raiz = dirname(__DIR__);
  $p->Gradiente($x, $y, $W, $H, $T['corpo'], true);
  $p->Gradiente($x, $y, $W, 9, $T['cab']);
  $p->Cor($T['destaque'], 'F'); $p->Rect($x, $y + 9, $W, 0.6, 'F');
  $p->Cor($T['cabtxt']); $p->TextoCabe($x + 4, $y + 4.4, $W - 8, 'CONVENÇÃO ESTADUAL DAS ASSEMBLEIAS DE DEUS DO ESTADO DO PIAUÍ', 5.8, 'N');
  $p->TextoCabe($x + 4, $y + 7.6, $W - 8, 'CEADEP  •  @@IGREJA_NOME@@', 4.6, '');
  // QR Code
  $qx = $x + 4; $qy = $y + 12.5; $qt = 25;
  $p->SetFillColor(255, 255, 255); $p->Cor($T['destaque'], 'D'); $p->SetLineWidth(0.5); $p->RoundedRect($qx - 1.4, $qy - 1.4, $qt + 2.8, $qt + 2.8, 2, 'FD');
  $p->QR(CART_URL_VALIDACAO . substr($m['mem_hash'], 0, 20), $qx, $qy, $qt); // código curto = QR mais fácil de ler
  $p->Cor($T['valor']); $p->SetFont('Calibri', 'N', 4.4); $p->SetXY($qx - 1.4, $qy + $qt + 1.8); $p->MultiCell($qt + 2.8, 1.9, "Aponte a câmera do celular\npara confirmar este documento", 0, 'C');
  // texto e dados
  $tx = $x + 33; $tw = $W - 37;
  $p->Cor($T['rotulo']); $p->SetFont('Calibri', 'N', 4.4); $p->Text($tx, $y + 13.6, 'TITULAR');
  $p->Cor($T['valor']); $p->TextoCabe($tx, $y + 17, $tw - 12, mb_strtoupper(trim($m['mem_nome']), 'UTF-8'), 6.6, 'N', 4.2);
  $p->SetFont('Calibri', '', 5.4); $p->Text($tx, $y + 20.2, 'Nº do membro ' . cart_numero($m['idMembro']) . '   •   válida até ' . $op['validade']);
  $p->Image($raiz . '/_tema/img/logo-ceadep.png', $x + $W - 13.4, $y + 11.4, 9.6);
  $p->SetFont('Calibri', '', 5); $p->SetXY($tx, $y + 22.6);
  $p->MultiCell($tw, 2.25, 'Este cartão identifica o portador como membro da @@IGREJA_NOME@@. Deve ser apresentado com documento oficial com foto e só tem valor durante a validade e enquanto o portador proceder de acordo com o estatuto da igreja e os princípios da Palavra de Deus.', 0, 'J');
  // assinaturas
  $ly = $y + $H - 7.4; $p->Cor($T['valor'], 'D'); $p->SetLineWidth(0.2);
  $p->Line($tx, $ly, $tx + 22, $ly); $p->Line($tx + 25.5, $ly, $tx + $tw, $ly);
  $p->Cor($T['valor']); $p->SetFont('Calibri', 'N', 4.2);
  $p->SetXY($tx, $ly + 0.4); $p->Cell(22, 2, 'Pastor Presidente', 0, 0, 'C');
  $p->SetXY($tx + 25.5, $ly + 0.4); $p->Cell($tw - 25.5, 2, 'Secretário(a) Geral', 0, 0, 'C');
  if (defined('PASTOR_PRESIDENTE')) { $p->SetFont('Calibri', '', 3.8); $p->SetXY($tx, $ly + 2.4); $p->Cell(22, 1.8, PASTOR_PRESIDENTE, 0, 0, 'C'); }
  $p->Cor($T['rodape'], 'F'); $p->Rect($x, $y + $H - 2, $W, 2, 'F');
}

function cart_marcas(CartPDF $p, $x, $y, $w, $h) {
  $p->SetDrawColor(170, 170, 170); $p->SetLineWidth(0.1); $d = 2.5;
  foreach (array(array($x, $y), array($x + $w, $y), array($x, $y + $h), array($x + $w, $y + $h)) as $c) {
    $sx = $c[0] == $x ? -1 : 1; $sy = $c[1] == $y ? -1 : 1;
    $p->Line($c[0] + $sx * 0.8, $c[1], $c[0] + $sx * ($d + 0.8), $c[1]);
    $p->Line($c[0], $c[1] + $sy * 0.8, $c[0], $c[1] + $sy * ($d + 0.8));
  }
}

// $formato: 'a4' (folha para recortar, frente e verso lado a lado) ou 'cartao' (uma página por face, no tamanho do cartão)
function cart_gerar($membros, $tema, $op, $formato = 'a4', $arquivo = 'carteirinhas.pdf') {
  $temas = cart_temas(); $T = $temas[$tema] ?? $temas['@@SLUG@@'];
  $op['emissao'] = date('d/m/Y');
  $op['validade'] = date('d/m/Y', strtotime('+' . max(1, (int)($op['anos'] ?? 3)) . ' year'));
  if ($formato === 'cartao') {
    $p = new CartPDF('L', 'mm', array(CART_H, CART_W));
  } else {
    $p = new CartPDF('P', 'mm', 'A4');
  }
  $p->SetAutoPageBreak(false); $p->SetMargins(0, 0, 0);
  $p->AddFont('Calibri', '', 'calibri.ttf', true);
  $p->AddFont('Calibri', 'N', 'calibrib.ttf', true); // 'N' = negrito (mesma chave do cache de fontes do sistema)
  $p->SetTitle('Carteirinhas @@SIGLA@@', true);
  if (!$membros) { $p->AddPage(); $p->SetFont('Calibri', 'N', 14); $p->Text(20, 30, 'Nenhum membro selecionado.'); $p->Output('I', $arquivo); return; }
  if ($formato === 'cartao') {
    foreach ($membros as $m) { $p->AddPage(); cart_frente($p, 0, 0, $m, $T, $op); $p->AddPage(); cart_verso($p, 0, 0, $m, $T, $op); }
  } else {
    $porPag = 5; $gap = 3; $x1 = (210 - (2 * CART_W + 8)) / 2; $x2 = $x1 + CART_W + 8; $y0 = (297 - ($porPag * CART_H + ($porPag - 1) * $gap)) / 2;
    foreach (array_values($membros) as $i => $m) {
      if ($i % $porPag === 0) {
        $p->AddPage();
        $p->SetFont('Calibri', '', 6.5); $p->SetTextColor(130, 130, 130);
        $p->Text($x1, 4, '@@SIGLA@@ • Carteirinhas — modelo ' . $T['nome'] . ' • frente (esquerda) e verso (direita): recorte nas marcas e cole ou plastifique • ' . date('d/m/Y H:i'));
      }
      $y = $y0 + ($i % $porPag) * (CART_H + $gap);
      cart_frente($p, $x1, $y, $m, $T, $op); cart_marcas($p, $x1, $y, CART_W, CART_H);
      cart_verso($p, $x2, $y, $m, $T, $op); cart_marcas($p, $x2, $y, CART_W, CART_H);
    }
  }
  $p->Output('I', $arquivo);
}
