<?php
/**
 * Motor de certificados — @@SIGLA@@
 * Desenha os certificados em vetor (sem depender de imagem de fundo),
 * mantendo os modelos antigos como opção "Clássico".
 */
if (!defined('CERT_OK')) { http_response_code(403); exit('Acesso direto não permitido.'); }

define('CERT_RAIZ', dirname(dirname(__DIR__)));           // .../public_html
define('CERT_IMG',  CERT_RAIZ . '/img/commom');

require_once CERT_RAIZ . '/commom/tfpdf.php';

class CertPDF extends tFPDF
{
    public $cfg = array();
    private $fontesOk = false;
    private $disp = array();   // fontes que o servidor realmente aceitou

    function Footer() {}

    /* ---------- fontes ---------- */
    function carregaFontes()
    {
        if ($this->fontesOk) return;
        $f = array(
            array('Calibri', '',  'calibri.ttf'),
            array('Calibri', 'N', 'calibrib.ttf'),
            array('Clarendon', '', 'Clarendon.ttf'),
            array('Bookman', '',  'bookman.TTF'),
            array('Caligrafia', '', 'LCALLIG.TTF'),
            array('Agency', '',   'AGENCYR.TTF'),
            array('Agency', 'N',  'AGENCYB.TTF'),
            array('Cambria', '',  'Cambria.ttf'),
            array('Cambria', 'N', 'cambria_b.ttf'),
        );
        foreach ($f as $x) {
            $ok = false;
            try {
                $this->AddFont($x[0], $x[1], $x[2], true);
                $this->SetFont($x[0], $x[1], 10);   // confere se ficou mesmo registrada
                $ok = true;
            } catch (Throwable $e) {
                $ok = false;
            }
            $this->disp[$x[0] . '|' . $x[1]] = $ok;
        }
        $this->fontesOk = true;
    }

    /**
     * Escolhe a fonte com rede de segurança: se o servidor não tiver a fonte
     * pedida, usa a mais parecida que existir, em vez de derrubar o certificado.
     */
    function Fonte($familia, $estilo, $tam)
    {
        $this->carregaFontes();
        $trocas = array(
            'Agency'     => array(array('Calibri', 'N'), array('Cambria', 'N')),
            'Clarendon'  => array(array('Cambria', ''), array('Bookman', ''), array('Calibri', '')),
            'Caligrafia' => array(array('Cambria', ''), array('Bookman', ''), array('Calibri', '')),
            'Bookman'    => array(array('Cambria', ''), array('Calibri', '')),
            'Cambria'    => array(array('Calibri', '')),
            'Calibri'    => array(array('Calibri', '')),
        );
        $tenta = array(array($familia, $estilo));
        if ($estilo !== '') $tenta[] = array($familia, '');
        if (isset($trocas[$familia])) {
            foreach ($trocas[$familia] as $t) { $tenta[] = $t; }
        }
        $tenta[] = array('Calibri', '');
        foreach ($tenta as $t) {
            if (!empty($this->disp[$t[0] . '|' . $t[1]])) {
                $this->SetFont($t[0], $t[1], $tam);
                return;
            }
        }
        $this->SetFont('Arial', $estilo === 'N' ? 'B' : '', $tam);   // último recurso
    }

    /* ---------- primitivas de desenho ---------- */

    // círculo / elipse (curvas de Bézier)
    function Circulo($x, $y, $r, $estilo = 'D') { $this->Elipse($x, $y, $r, $r, $estilo); }

    function Elipse($x, $y, $rx, $ry, $estilo = 'D')
    {
        $op = ($estilo == 'F') ? 'f' : (($estilo == 'FD' || $estilo == 'DF') ? 'B' : 'S');
        $k = $this->k; $h = $this->h; $mx = 4 / 3 * (sqrt(2) - 1);
        $this->_out(sprintf('%.2F %.2F m', ($x + $rx) * $k, ($h - $y) * $k));
        $this->_curva($x + $rx, $y + $ry * $mx, $x + $rx * $mx, $y + $ry, $x, $y + $ry);
        $this->_curva($x - $rx * $mx, $y + $ry, $x - $rx, $y + $ry * $mx, $x - $rx, $y);
        $this->_curva($x - $rx, $y - $ry * $mx, $x - $rx * $mx, $y - $ry, $x, $y - $ry);
        $this->_curva($x + $rx * $mx, $y - $ry, $x + $rx, $y - $ry * $mx, $x + $rx, $y);
        $this->_out($op);
    }

    private function _curva($x1, $y1, $x2, $y2, $x3, $y3)
    {
        $k = $this->k; $h = $this->h;
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c',
            $x1 * $k, ($h - $y1) * $k, $x2 * $k, ($h - $y2) * $k, $x3 * $k, ($h - $y3) * $k));
    }

    // polígono a partir de pares [x,y]
    function Poligono($p, $estilo = 'D')
    {
        $op = ($estilo == 'F') ? 'f' : (($estilo == 'FD' || $estilo == 'DF') ? 'b' : 's');
        $k = $this->k; $h = $this->h;
        $this->_out(sprintf('%.2F %.2F m', $p[0][0] * $k, ($h - $p[0][1]) * $k));
        for ($i = 1; $i < count($p); $i++) {
            $this->_out(sprintf('%.2F %.2F l', $p[$i][0] * $k, ($h - $p[$i][1]) * $k));
        }
        $this->_out($op);
    }

    // retângulo de cantos arredondados
    function RetArredondado($x, $y, $l, $a, $r, $estilo = 'D')
    {
        $op = ($estilo == 'F') ? 'f' : (($estilo == 'FD' || $estilo == 'DF') ? 'B' : 'S');
        $k = $this->k; $h = $this->h; $m = 4 / 3 * (sqrt(2) - 1);
        $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($h - $y) * $k));
        $xc = $x + $l - $r; $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($h - $y) * $k));
        $this->_curva($xc + $r * $m, $yc - $r, $xc + $r, $yc - $r * $m, $xc + $r, $yc);
        $xc = $x + $l - $r; $yc = $y + $a - $r;
        $this->_out(sprintf('%.2F %.2F l', ($x + $l) * $k, ($h - $yc) * $k));
        $this->_curva($xc + $r, $yc + $r * $m, $xc + $r * $m, $yc + $r, $xc, $yc + $r);
        $xc = $x + $r; $yc = $y + $a - $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($h - ($y + $a)) * $k));
        $this->_curva($xc - $r * $m, $yc + $r, $xc - $r, $yc + $r * $m, $xc - $r, $yc);
        $xc = $x + $r; $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $x * $k, ($h - $yc) * $k));
        $this->_curva($xc - $r, $yc - $r * $m, $xc - $r * $m, $yc - $r, $xc, $yc - $r);
        $this->_out($op);
    }

    /* ---------- texto ---------- */

    // texto centralizado na largura da página
    function TextoCentro($y, $txt, $fonte, $estilo, $tam, $cor = array(0, 0, 0))
    {
        $this->Fonte($fonte, $estilo, $tam);
        $this->SetTextColor($cor[0], $cor[1], $cor[2]);
        $this->SetXY(0, $y);
        $this->Cell($this->GetPageWidth(), $tam / 28.35 * 1.3, $txt, 0, 0, 'C');
    }

    // texto com espaçamento entre letras
    function TextoEspacado($y, $txt, $fonte, $estilo, $tam, $esp, $cor = array(0, 0, 0))
    {
        $this->Fonte($fonte, $estilo, $tam);
        $this->SetTextColor($cor[0], $cor[1], $cor[2]);
        $letras = preg_split('//u', $txt, -1, PREG_SPLIT_NO_EMPTY);
        $larg = 0;
        foreach ($letras as $l) { $larg += $this->GetStringWidth($l) + $esp; }
        $larg -= $esp;
        $x = ($this->GetPageWidth() - $larg) / 2;
        $alt = $tam / 28.35 * 1.3;
        foreach ($letras as $l) {
            $w = $this->GetStringWidth($l);
            $this->SetXY($x, $y);
            $this->Cell($w, $alt, $l, 0, 0, 'C');
            $x += $w + $esp;
        }
    }

    // ajusta o tamanho da fonte para o texto caber na largura pedida
    function TamanhoQueCabe($txt, $fonte, $estilo, $tamIdeal, $largura, $tamMin = 10)
    {
        $t = $tamIdeal;
        while ($t > $tamMin) {
            $this->Fonte($fonte, $estilo, $t);
            if ($this->GetStringWidth($txt) <= $largura) break;
            $t -= 0.5;
        }
        return $t;
    }

    // bloco de texto centralizado, com o nome em destaque
    function Paragrafo($y, $txt, $fonte, $estilo, $tam, $largura, $alturaLinha, $cor = array(40, 40, 40), $alinha = 'C')
    {
        $this->Fonte($fonte, $estilo, $tam);
        $this->SetTextColor($cor[0], $cor[1], $cor[2]);
        $this->SetXY(($this->GetPageWidth() - $largura) / 2, $y);
        $this->MultiCell($largura, $alturaLinha, $txt, 0, $alinha);
        return $this->GetY();
    }

    /** Versículo: diminui a letra até caber; se ainda não couber, quebra em linhas. */
    function Versiculo($y, $txt, $largura, $tam = 13, $cor = array(120, 120, 120))
    {
        $txt = trim((string)$txt);
        if ($txt === '') return;
        $t = $this->TamanhoQueCabe($txt, 'Caligrafia', '', $tam, $largura, 9.5);
        $this->Fonte('Caligrafia', '', $t);
        if ($this->GetStringWidth($txt) <= $largura) {
            $this->TextoCentro($y, $txt, 'Caligrafia', '', $t, $cor);
            return;
        }
        $this->Paragrafo($y, $txt, 'Caligrafia', '', $t, $largura, $t / 28.35 * 1.55, $cor, 'C');
    }

    /* ---------- elementos ---------- */

    function Imagem($arquivo, $x, $y, $l = 0, $a = 0)
    {
        if (!$arquivo || !is_file($arquivo)) return false;
        try { $this->Image($arquivo, $x, $y, $l, $a); } catch (Throwable $e) { return false; }
        return true;
    }

    // imagem centralizada pela largura, devolve a altura usada
    function ImagemCentro($arquivo, $y, $altura)
    {
        if (!$arquivo || !is_file($arquivo)) return 0;
        $info = @getimagesize($arquivo);
        if (!$info) return 0;
        $larg = $altura * $info[0] / $info[1];
        try { $this->Image($arquivo, ($this->GetPageWidth() - $larg) / 2, $y, $larg, $altura); } catch (Throwable $e) { return 0; }
        return $altura;
    }

    // marca d'água: usa o logo clareado (gerado na instalação); se não houver, ignora
    function MarcaDagua($arquivo, $y, $altura)
    {
        if (!$arquivo || !is_file($arquivo)) return;
        $info = @getimagesize($arquivo);
        if (!$info) return;
        $larg = $altura * $info[0] / $info[1];
        try { $this->Image($arquivo, ($this->GetPageWidth() - $larg) / 2, $y, $larg, $altura); } catch (Throwable $e) {}
    }

    // QR Code vetorial (mesma técnica já usada na carteirinha)
    function QR($texto, $x, $y, $tam)
    {
        if (!class_exists('QRcode')) {
            $qr = CERT_RAIZ . '/commom/phpqrcode.php';
            if (is_file($qr)) {
                if (!defined('QR_CACHEABLE')) define('QR_CACHEABLE', false);
                if (!defined('QR_LOG_DIR')) define('QR_LOG_DIR', false);
                @require_once $qr;
            }
        }
        if (!class_exists('QRcode')) { // sem biblioteca: desenha só a moldura
            $this->SetDrawColor(150, 150, 150);
            $this->SetLineWidth(0.02);
            $this->Rect($x, $y, $tam, $tam, 'D');
            return;
        }
        $m = QRcode::text($texto, false, QR_ECLEVEL_M, 1, 0);
        if (!$m) return;
        $n = count($m);
        $p = $tam / $n;
        $this->SetFillColor(0, 0, 0);
        for ($i = 0; $i < $n; $i++) {
            $linha = $m[$i];
            $j = 0;
            while ($j < $n) {
                if ($linha[$j] == '1') {
                    $ini = $j;
                    while ($j < $n && $linha[$j] == '1') $j++;
                    $this->Rect($x + $ini * $p, $y + $i * $p, ($j - $ini) * $p, $p, 'F');
                } else { $j++; }
            }
        }
    }

    /**
     * Linhas de assinatura.
     * $itens = array(array('nome'=>..,'cargo'=>..,'img'=>caminho|null), ...)
     */
    function Assinaturas($y, $itens, $corLinha = array(60, 60, 60), $corTexto = array(60, 60, 60), $largura = 7.6)
    {
        $n = count($itens);
        if (!$n) return;
        $total = $this->GetPageWidth();
        $espaco = $total / ($n + 1);
        foreach ($itens as $i => $it) {
            $cx = $espaco * ($i + 1);
            $x1 = $cx - $largura / 2;
            if (!empty($it['img']) && is_file($it['img'])) {
                $info = @getimagesize($it['img']);
                if ($info) {
                    $alt = 1.3;
                    $lar = $alt * $info[0] / $info[1];
                    if ($lar > $largura * 0.95) { $lar = $largura * 0.95; $alt = $lar * $info[1] / $info[0]; }
                    try { $this->Image($it['img'], $cx - $lar / 2, $y - $alt - 0.05, $lar, $alt); } catch (Throwable $e) {}
                }
            }
            $this->SetDrawColor($corLinha[0], $corLinha[1], $corLinha[2]);
            $this->SetLineWidth(0.022);
            $this->Line($x1, $y, $x1 + $largura, $y);
            $this->SetTextColor($corTexto[0], $corTexto[1], $corTexto[2]);
            $this->Fonte('Calibri', 'N', 11);
            $this->SetXY($x1, $y + 0.08);
            $this->Cell($largura, 0.5, $it['nome'], 0, 0, 'C');
            $this->Fonte('Calibri', '', 9.5);
            $this->SetXY($x1, $y + 0.58);
            $this->Cell($largura, 0.45, $it['cargo'], 0, 0, 'C');
        }
    }

    // registro + QR no canto inferior direito, dentro da moldura
    function Registro($reg, $url, $cor = array(110, 110, 110))
    {
        if (!$reg && !$url) return;
        $tam = 1.4;
        $qx  = $this->GetPageWidth() - 3.9;
        $qy  = $this->GetPageHeight() - 4.0;
        if ($url) $this->QR($url, $qx, $qy, $tam);
        $this->Fonte('Calibri', '', 7.2);
        $this->SetTextColor($cor[0], $cor[1], $cor[2]);
        if ($reg) {
            $this->SetXY($qx - 1.1, $qy + $tam + 0.08);
            $this->Cell(3.6, 0.3, $reg, 0, 0, 'C');
        }
        if ($url) {
            $this->SetXY($qx - 1.1, $qy + $tam + 0.38);
            $this->Cell(3.6, 0.3, 'Confira a autenticidade', 0, 0, 'C');
        }
    }
}
