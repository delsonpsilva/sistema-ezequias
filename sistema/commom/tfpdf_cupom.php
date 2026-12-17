<?php
// tFPDF para CUPOM em bobina de 80 mm (Tanca TP-650 e similares) — @@SIGLA@@, 02/11/2026.
// O desenho do cupom continua o mesmo (nada muda nas telas). Na hora de gerar o PDF:
//   * cada via (cada vez que o cabeçalho "IGREJA ..." recomeça) vira uma página própria;
//   * cada página tem a altura exata do conteúdo — a impressora corta entre as vias e não sobra papel.
// Se algo der errado na montagem, o PDF sai exatamente como era antes.
if (!class_exists('tFPDF_Base', false)) require __DIR__ . '/tfpdf_base_cupom.php';

class tFPDF extends tFPDF_Base
{
    protected $cpOps = array();
    protected $cpProf = 0;
    protected $cpArgs = array();

    function __construct($orientation = 'P', $unit = 'mm', $size = 'A4')
    {
        $this->cpArgs = array($orientation, $unit, $size);
        parent::__construct($orientation, $unit, $size);
    }
    // grava só as chamadas feitas pelo cupom (não as internas da biblioteca) e executa normalmente
    protected function cp($m, $a)
    {
        if ($this->cpProf === 0) $this->cpOps[] = array($m, $a, $this->y);
        $this->cpProf++;
        try { $r = parent::$m(...$a); } finally { $this->cpProf--; }
        return $r;
    }
    function AddPage(...$a) { return $this->cp('AddPage', $a); }
    function AddFont(...$a) { return $this->cp('AddFont', $a); }
    function SetFont(...$a) { return $this->cp('SetFont', $a); }
    function SetFontSize(...$a) { return $this->cp('SetFontSize', $a); }
    function SetMargins(...$a) { return $this->cp('SetMargins', $a); }
    function SetLeftMargin(...$a) { return $this->cp('SetLeftMargin', $a); }
    function SetTopMargin(...$a) { return $this->cp('SetTopMargin', $a); }
    function SetRightMargin(...$a) { return $this->cp('SetRightMargin', $a); }
    function SetAutoPageBreak(...$a) { return $this->cp('SetAutoPageBreak', $a); }
    function SetTitle(...$a) { return $this->cp('SetTitle', $a); }
    function SetAuthor(...$a) { return $this->cp('SetAuthor', $a); }
    function SetSubject(...$a) { return $this->cp('SetSubject', $a); }
    function SetCreator(...$a) { return $this->cp('SetCreator', $a); }
    function SetDrawColor(...$a) { return $this->cp('SetDrawColor', $a); }
    function SetFillColor(...$a) { return $this->cp('SetFillColor', $a); }
    function SetTextColor(...$a) { return $this->cp('SetTextColor', $a); }
    function SetLineWidth(...$a) { return $this->cp('SetLineWidth', $a); }
    function Line(...$a) { return $this->cp('Line', $a); }
    function Rect(...$a) { return $this->cp('Rect', $a); }
    protected $cpFimLinha = array(-1, 0.0);   // [y da linha, onde terminou o último texto nela]
    function Cell(...$a)
    {
        if ($this->cpProf !== 0) return $this->cp('Cell', $a);
        $w = (float)($a[0] ?? 0); $txt = (string)($a[2] ?? ''); $ln = (int)($a[4] ?? 0); $al = strtoupper((string)($a[5] ?? ''));
        $x = $this->x; $y = $this->y;
        if ($w <= 0) $w = $this->w - $this->rMargin - $x;
        $limEsq = (abs($this->cpFimLinha[0] - $y) < 0.001) ? $this->cpFimLinha[1] + 0.08 : $x;   // fim do texto anterior na mesma linha
        $orig = $this->FontSizePt; $mudou = false;
        if ($txt !== '' && ($al === 'R' || $al === 'C')) {
            $dir = $x + $w - $this->cMargin; $sw = $this->GetStringWidth($txt);
            $ini = $al === 'R' ? $dir - $sw : $x + ($w - $sw) / 2;
            if ($ini < $limEsq - 0.001) {   // o texto ia passar por cima do vizinho: diminui a letra só o necessário
                $disp = $al === 'R' ? $dir - $limEsq : 2 * (($x + $w / 2) - $limEsq);
                if ($disp > 0.2) { $novo = $orig; while ($novo > 5.5 && $this->GetStringWidth($txt) > $disp) { $novo -= 0.2; $this->SetFontSize($novo); } $mudou = true; }
            }
        }
        $sw = $txt !== '' ? $this->GetStringWidth($txt) : 0;
        $r = $this->cp('Cell', $a);
        if ($mudou) $this->SetFontSize($orig);
        if ($ln > 0) $this->cpFimLinha = array(-1, 0.0);
        else { $fim = $al === 'R' ? $x + $w - $this->cMargin : ($al === 'C' ? $x + ($w + $sw) / 2 : $x + $this->cMargin + $sw); $this->cpFimLinha = array($y, max($x + ($txt === '' ? 0 : 0), $fim)); }
        return $r;
    }
    function MultiCell(...$a) { return $this->cp('MultiCell', $a); }
    function Write(...$a) { return $this->cp('Write', $a); }
    function Text(...$a) { return $this->cp('Text', $a); }
    function Ln(...$a) { return $this->cp('Ln', $a); }
    function Image(...$a) { return $this->cp('Image', $a); }
    function SetX(...$a) { return $this->cp('SetX', $a); }
    function SetY(...$a) { return $this->cp('SetY', $a); }
    function SetXY(...$a) { return $this->cp('SetXY', $a); }

    // --------- montagem final: uma página por via, com a altura do conteúdo ---------
    protected static function cpTexto($m, $a)
    {
        if ($m === 'Cell') return (string)($a[2] ?? '');
        if ($m === 'MultiCell') return (string)($a[2] ?? '');
        if ($m === 'Write') return (string)($a[1] ?? '');
        if ($m === 'Text') return (string)($a[2] ?? '');
        return '';
    }
    protected function cpSegmentos()
    {
        $pre = array(); $segs = array(); $atual = null; $temCab = false;
        foreach ($this->cpOps as $op) {
            list($m, $a, $y) = $op;
            if ($m === 'AddPage') { if ($atual) $segs[] = $atual; $atual = array('ops' => array(), 'desloc' => 0.0, 'pag' => $a); $temCab = false; continue; }
            if ($atual === null) { $pre[] = $op; continue; }
            $t = self::cpTexto($m, $a);
            if ($t !== '' && stripos(ltrim($t), 'IGREJA EVANG') === 0) {
                if ($temCab && $atual['ops']) { $segs[] = $atual; $atual = array('ops' => array(), 'desloc' => max(0.0, $y - $this->tMargin), 'pag' => null); }
                $temCab = true;
            }
            $atual['ops'][] = $op;
        }
        if ($atual) $segs[] = $atual;
        return array($pre, $segs);
    }
    // aplica a operação deslocando para cima o que tinha posição fixa (Y absoluto)
    protected static function cpAplica($pdf, $m, $a, $d, $yRec = null)
    {
        if ($m === 'SetAutoPageBreak') { $pdf->SetAutoPageBreak(false, 0); return; }
        // linha/retângulo desenhado na altura em que o texto estava: acompanha o texto (mesmo se o original quebrou página)
        if ($yRec !== null && ($m === 'Line' || $m === 'Rect')) {
            $yAgora = $pdf->GetY();
            if ($m === 'Line' && abs($a[1] - $yRec) < 0.02 && abs($a[3] - $yRec) < 0.02) { $a[1] = $yAgora; $a[3] = $yAgora; $d = 0; }
            elseif ($m === 'Rect' && abs($a[1] - $yRec) < 0.02) { $a[1] = $yAgora; $d = 0; }
        }
        if ($d > 0) {
            if ($m === 'SetY' && isset($a[0]) && $a[0] >= 0) $a[0] -= $d;
            elseif ($m === 'SetXY' && isset($a[1]) && $a[1] >= 0) $a[1] -= $d;
            elseif ($m === 'Line') { $a[1] -= $d; $a[3] -= $d; }
            elseif ($m === 'Rect' || $m === 'Text') $a[1] -= $d;
            elseif ($m === 'Image' && isset($a[2]) && $a[2] !== null && $a[2] !== '') $a[2] -= $d;
        }
        call_user_func_array(array($pdf, $m), $a);
    }
    protected function cpMontar($alturas)
    {
        list($pre, $segs) = $this->cpSegmentos();
        $pdf = new tFPDF_Base($this->cpArgs[0], $this->cpArgs[1], $this->cpArgs[2]);
        foreach ($pre as $op) { if ($op[0] === 'SetAutoPageBreak') continue; call_user_func_array(array($pdf, $op[0]), $op[1]); }
        $pdf->SetAutoPageBreak(false, 0);
        $largura = $this->DefPageSize[0] < $this->DefPageSize[1] ? $this->DefPageSize[0] : $this->DefPageSize[1];
        $maxY = array();
        foreach ($segs as $i => $s) {
            $h = $alturas === null ? 200 : $alturas[$i];
            $pdf->AddPage('P', array($largura, max($h, $largura + 0.01)));
            $pdf->SetAutoPageBreak(false, 0);
            $max = $pdf->GetY();
            foreach ($s['ops'] as $op) {
                $antes = $pdf->GetY();
                self::cpAplica($pdf, $op[0], $op[1], $s['desloc'], $op[2]);
                $max = max($max, $pdf->GetY());
                if ($op[0] === 'Line') $max = max($max, $antes);
            }
            $maxY[$i] = $max;
        }
        return array($pdf, $maxY);
    }
    function Output(...$args)
    {
        try {
            list($pre, $segs) = $this->cpSegmentos();
            if (!$segs) throw new Exception('sem páginas');
            // 1ª passada: mede a altura de cada via; 2ª passada: monta com a altura certa
            list(, $medidas) = $this->cpMontar(null);
            $folga = $this->k > 20 ? 0.6 : 6;           // 0,6 cm (ou 6 mm) de papel depois do texto
            $alturas = array();
            foreach ($medidas as $i => $y) $alturas[$i] = $y + $folga;
            list($pdf) = $this->cpMontar($alturas);
            return $pdf->Output(...$args);
        } catch (Throwable $e) {
            @error_log('[cupom 80mm] ' . $e->getMessage() . ' — gerando como antes');
            return parent::Output(...$args);
        }
    }
}
