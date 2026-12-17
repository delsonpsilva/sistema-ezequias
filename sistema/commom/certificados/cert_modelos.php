<?php
/**
 * Modelos de certificado — cada função desenha uma página inteira.
 * $d: dados já prontos (textos montados pelo gerador).
 */
if (!defined('CERT_OK')) { http_response_code(403); exit('Acesso direto não permitido.'); }

function cert_modelos_disponiveis($tipo)
{
    $m = array(
        'dourado'  => array('nome' => 'Elegante Dourado', 'desc' => 'Moldura dupla dourada, título caligráfico e brasão. Formal, serve para os dois tipos.'),
        'moderno'  => array('nome' => 'Moderno',          'desc' => 'Faixa lateral, tipografia limpa e muito espaço em branco.'),
        'classico' => array('nome' => 'Clássico (o atual)', 'desc' => 'O modelo que a igreja já usa hoje, com a arte de fundo atual.'),
    );
    if ($tipo === 'apresentacao') {
        $m = array_merge(array(
            'infantil' => array('nome' => 'Infantil Colorido', 'desc' => 'Moldura arredondada, nuvens e pezinhos; a cor acompanha o sexo da criança.'),
        ), $m);
    } else {
        $m = array_merge(array(
            'aguas' => array('nome' => 'Águas Vivas', 'desc' => 'Ondas na base, cruz em marca d\'água e tons de azul.'),
        ), $m);
    }
    return $m;
}

function cert_desenha($pdf, $modelo, $d)
{
    $pdf->carregaFontes();
    $pdf->AddPage();
    switch ($modelo) {
        case 'classico': cert_m_classico($pdf, $d); break;
        case 'infantil': cert_m_infantil($pdf, $d); break;
        case 'moderno':  cert_m_moderno($pdf, $d);  break;
        case 'aguas':    cert_m_aguas($pdf, $d);    break;
        default:         cert_m_dourado($pdf, $d);  break;
    }
}

/* ============ auxiliares de desenho ============ */

function cert_losango($pdf, $x, $y, $r, $estilo = 'D')
{
    $pdf->Poligono(array(array($x, $y - $r), array($x + $r, $y), array($x, $y + $r), array($x - $r, $y)), $estilo);
}

function cert_filete($pdf, $y, $meia, $cor)
{
    $pdf->SetDrawColor($cor[0], $cor[1], $cor[2]);
    $pdf->SetFillColor($cor[0], $cor[1], $cor[2]);
    $pdf->SetLineWidth(0.025);
    $cx = $pdf->GetPageWidth() / 2;
    $pdf->Line($cx - $meia, $y, $cx - 0.45, $y);
    $pdf->Line($cx + 0.45, $y, $cx + $meia, $y);
    cert_losango($pdf, $cx, $y, 0.17, 'F');
    cert_losango($pdf, $cx - 0.45, $y, 0.08, 'F');
    cert_losango($pdf, $cx + 0.45, $y, 0.08, 'F');
}

// pezinho de bebê (uma elipse maior e cinco dedinhos)
function cert_pezinho($pdf, $x, $y, $e, $cor)
{
    $pdf->SetFillColor($cor[0], $cor[1], $cor[2]);
    $pdf->Elipse($x, $y, 0.33 * $e, 0.46 * $e, 'F');
    $dedos = array(array(-0.30, -0.62, 0.11), array(-0.09, -0.74, 0.10), array(0.12, -0.74, 0.09), array(0.30, -0.68, 0.08), array(0.45, -0.57, 0.07));
    foreach ($dedos as $dd) {
        $pdf->Elipse($x + $dd[0] * $e, $y + $dd[1] * $e, $dd[2] * $e, $dd[2] * $e * 1.15, 'F');
    }
}

function cert_nuvem($pdf, $x, $y, $e, $cor)
{
    $pdf->SetFillColor($cor[0], $cor[1], $cor[2]);
    $pdf->Elipse($x - 0.55 * $e, $y, 0.42 * $e, 0.34 * $e, 'F');
    $pdf->Elipse($x, $y - 0.16 * $e, 0.58 * $e, 0.47 * $e, 'F');
    $pdf->Elipse($x + 0.6 * $e, $y, 0.40 * $e, 0.32 * $e, 'F');
    $pdf->Rect($x - 0.6 * $e, $y - 0.02 * $e, 1.2 * $e, 0.34 * $e, 'F');
}

function cert_cruz($pdf, $x, $y, $alt, $cor)
{
    $pdf->SetFillColor($cor[0], $cor[1], $cor[2]);
    $l = $alt * 0.17;
    $pdf->Rect($x - $l / 2, $y - $alt / 2, $l, $alt, 'F');
    $pdf->Rect($x - $alt * 0.30, $y - $alt * 0.16, $alt * 0.60, $l, 'F');
}

function cert_ondas($pdf, $base, $amp, $cor, $desloca)
{
    $larg = $pdf->GetPageWidth();
    $p = array();
    for ($x = 0; $x <= $larg + 0.3; $x += 0.3) {
        $p[] = array($x, $base + $amp * sin(($x / $larg) * 6.2831853 * 1.6 + $desloca));
    }
    $p[] = array($larg, $pdf->GetPageHeight());
    $p[] = array(0, $pdf->GetPageHeight());
    $pdf->SetFillColor($cor[0], $cor[1], $cor[2]);
    $pdf->SetDrawColor($cor[0], $cor[1], $cor[2]);
    $pdf->Poligono($p, 'F');
}

/* ============ MODELO: ELEGANTE DOURADO ============ */

function cert_m_dourado($pdf, $d)
{
    $ouro    = array(176, 141, 61);
    $ouroCl  = array(214, 188, 126);
    $grafite = array(45, 45, 45);
    $L = $pdf->GetPageWidth(); $A = $pdf->GetPageHeight();

    $pdf->SetFillColor(253, 251, 246);
    $pdf->Rect(0, 0, $L, $A, 'F');

    $pdf->SetDrawColor($ouro[0], $ouro[1], $ouro[2]);
    $pdf->SetLineWidth(0.12);
    $pdf->Rect(0.95, 0.95, $L - 1.9, $A - 1.9, 'D');
    $pdf->SetLineWidth(0.028);
    $pdf->Rect(1.32, 1.32, $L - 2.64, $A - 2.64, 'D');

    $pdf->SetFillColor($ouro[0], $ouro[1], $ouro[2]);
    foreach (array(array(0.95, 0.95), array($L - 0.95, 0.95), array(0.95, $A - 0.95), array($L - 0.95, $A - 0.95)) as $c) {
        cert_losango($pdf, $c[0], $c[1], 0.34, 'F');
        $pdf->SetDrawColor($ouro[0], $ouro[1], $ouro[2]);
        $pdf->SetLineWidth(0.022);
        cert_losango($pdf, $c[0], $c[1], 0.55, 'D');
    }

    if (!empty($d['logo_wm'])) $pdf->MarcaDagua($d['logo_wm'], $A / 2 - 4.1, 8.2);

    $y = 1.95;
    if (!empty($d['logo'])) { $pdf->ImagemCentro($d['logo'], $y, 1.55); $y += 1.75; } else { $y += 0.3; }

    $pdf->TextoEspacado($y, $d['igreja_nome'], 'Calibri', 'N', 11.5, 0.042, $grafite);
    $y += 0.62;
    if (!empty($d['igreja_endereco'])) {
        $pdf->TextoCentro($y, $d['igreja_endereco'], 'Calibri', '', 8.6, array(110, 110, 110));
        $y += 0.52;
    }

    $y += 0.25;
    $pdf->TextoCentro($y, $d['titulo'], 'Caligrafia', '', 37, $ouro);
    $y += 2.05;
    if (!empty($d['subtitulo'])) {
        $pdf->TextoEspacado($y, $d['subtitulo'], 'Calibri', '', 10, 0.085, array(140, 120, 80));
        $y += 0.62;
    }

    cert_filete($pdf, $y + 0.15, 7.2, $ouroCl);
    $y += 0.85;

    $pdf->TextoCentro($y, $d['intro'], 'Calibri', '', 12.5, array(90, 90, 90));
    $y += 0.85;

    $t = $pdf->TamanhoQueCabe($d['nome'], 'Clarendon', '', 27, 22, 13);
    $pdf->TextoCentro($y, $d['nome'], 'Clarendon', '', $t, $grafite);
    $y += $t / 28.35 * 1.3 + 0.12;
    $pdf->SetDrawColor($ouroCl[0], $ouroCl[1], $ouroCl[2]);
    $pdf->SetLineWidth(0.02);
    $pdf->Line($L / 2 - 9.5, $y, $L / 2 + 9.5, $y);
    $y += 0.55;

    $y = $pdf->Paragrafo($y, $d['corpo'], 'Calibri', '', 13, 21.5, 0.68, array(55, 55, 55));

    if (!empty($d['destaque'])) {
        $y += 0.15;
        $pdf->TextoEspacado($y, $d['destaque'], 'Calibri', 'N', 13, 0.06, $ouro);
        $y += 0.8;
    }
    $pdf->Versiculo(14.85, @$d['versiculo'], 21.5, 13, array(125, 110, 80));
    $pdf->TextoCentro(15.85, $d['local_data'], 'Calibri', '', 11.5, array(80, 80, 80));
    $pdf->Assinaturas(18.4, $d['assinaturas'], array(120, 120, 120), array(60, 60, 60));
    $pdf->Registro(@$d['registro'], @$d['qrurl'], array(140, 130, 110));
}

/* ============ MODELO: INFANTIL COLORIDO ============ */

function cert_m_infantil($pdf, $d)
{
    $menina = (string)@$d['sexo'] === '2';
    $cor    = $menina ? array(226, 118, 160) : array(70, 150, 205);
    $corCl  = $menina ? array(250, 228, 238) : array(226, 240, 250);
    $corMed = $menina ? array(243, 190, 212) : array(176, 214, 238);
    $grafite = array(60, 60, 60);
    $L = $pdf->GetPageWidth(); $A = $pdf->GetPageHeight();

    $pdf->SetFillColor(255, 255, 255);
    $pdf->Rect(0, 0, $L, $A, 'F');

    $pdf->SetFillColor($corCl[0], $corCl[1], $corCl[2]);
    $pdf->Rect(0, 0, $L, 3.9, 'F');
    cert_nuvem($pdf, 4.0, 1.35, 1.15, array(255, 255, 255));
    cert_nuvem($pdf, 25.8, 1.95, 0.95, array(255, 255, 255));
    cert_nuvem($pdf, 14.85, 0.85, 0.75, array(255, 255, 255));

    $pdf->SetDrawColor($cor[0], $cor[1], $cor[2]);
    $pdf->SetLineWidth(0.16);
    $pdf->RetArredondado(0.85, 0.85, $L - 1.7, $A - 1.7, 0.75, 'D');
    $pdf->SetLineWidth(0.03);
    $pdf->SetDrawColor($corMed[0], $corMed[1], $corMed[2]);
    $pdf->RetArredondado(1.25, 1.25, $L - 2.5, $A - 2.5, 0.55, 'D');

    foreach (array(array(2.3, 18.6, 0.30), array(3.3, 19.3, 0.18), array(27.4, 18.6, 0.30), array(26.4, 19.3, 0.18),
                   array(2.1, 9.0, 0.16), array(27.6, 9.0, 0.16), array(2.5, 11.2, 0.10), array(27.2, 11.2, 0.10)) as $b) {
        $pdf->SetFillColor($corMed[0], $corMed[1], $corMed[2]);
        $pdf->Circulo($b[0], $b[1], $b[2], 'F');
    }

    $y = 1.6;
    if (!empty($d['logo'])) { $pdf->ImagemCentro($d['logo'], $y, 1.5); $y += 1.7; }
    $pdf->TextoEspacado($y, $d['igreja_nome'], 'Calibri', 'N', 10.5, 0.035, array(90, 90, 90));
    $y += 0.95;

    $pdf->TextoCentro($y, $d['titulo'], 'Caligrafia', '', 40, $cor);
    $y += 2.3;
    $pdf->TextoEspacado($y, $d['subtitulo'], 'Calibri', '', 10.5, 0.09, array(130, 130, 130));
    $y += 1.0;

    $pdf->TextoCentro($y, $d['intro'], 'Calibri', '', 12.5, array(95, 95, 95));
    $y += 0.8;

    $t = $pdf->TamanhoQueCabe($d['nome'], 'Caligrafia', '', 32, 21, 15);
    $pdf->TextoCentro($y, $d['nome'], 'Caligrafia', '', $t, $grafite);
    $y += $t / 28.35 * 1.3 + 0.2;

    $pdf->SetDrawColor($corMed[0], $corMed[1], $corMed[2]);
    $pdf->SetLineWidth(0.025);
    $pdf->Line($L / 2 - 8.5, $y, $L / 2 + 8.5, $y);
    $y += 0.5;

    $y = $pdf->Paragrafo($y, $d['corpo'], 'Calibri', '', 12.5, 20.5, 0.66, array(70, 70, 70));

    $pdf->Versiculo(14.9, @$d['versiculo'], 20.5, 12.5, $cor);

    cert_pezinho($pdf, 3.1, 17.4, 1.25, $cor);
    cert_pezinho($pdf, 4.5, 16.5, 1.25, $cor);

    $pdf->TextoCentro(15.95, $d['local_data'], 'Calibri', '', 11.5, array(90, 90, 90));
    $pdf->Assinaturas(18.4, $d['assinaturas'], array(150, 150, 150), array(70, 70, 70));
    $pdf->Registro(@$d['registro'], @$d['qrurl'], array(150, 150, 150));
}

/* ============ MODELO: MODERNO ============ */

function cert_m_moderno($pdf, $d)
{
    $faixa   = array(38, 46, 58);
    $realce  = array(192, 57, 43);
    $grafite = array(35, 35, 35);
    $L = $pdf->GetPageWidth(); $A = $pdf->GetPageHeight();

    $pdf->SetFillColor(255, 255, 255);
    $pdf->Rect(0, 0, $L, $A, 'F');
    $pdf->SetFillColor($faixa[0], $faixa[1], $faixa[2]);
    $pdf->Rect(0, 0, 2.6, $A, 'F');
    $pdf->SetFillColor($realce[0], $realce[1], $realce[2]);
    $pdf->Rect(2.6, 0, 0.18, $A, 'F');

    if (!empty($d['logo_branco']) && is_file($d['logo_branco'])) {
        $info = @getimagesize($d['logo_branco']);
        if ($info) { $alt = 1.6; $lar = $alt * $info[0] / $info[1]; if ($lar > 2.0) { $lar = 2.0; $alt = $lar * $info[1] / $info[0]; }
            try { $pdf->Image($d['logo_branco'], 1.3 - $lar / 2, 1.3, $lar, $alt); } catch (Throwable $e) {} }
    }

    $x0 = 4.6; $larg = $L - $x0 - 2.4;

    $pdf->Fonte('Calibri', '', 10.5);
    $pdf->SetTextColor(150, 150, 150);
    $pdf->SetXY($x0, 2.3);
    $pdf->Cell($larg, 0.5, mb_strtoupper($d['igreja_nome'], 'UTF-8'), 0, 0, 'L');

    $tt = $pdf->TamanhoQueCabe(mb_strtoupper($d['titulo'], 'UTF-8'), 'Agency', 'N', 46, $larg - 0.3, 24);
    $pdf->Fonte('Agency', 'N', $tt);
    $pdf->SetTextColor($grafite[0], $grafite[1], $grafite[2]);
    $pdf->SetXY($x0, 3.3);
    $pdf->Cell($larg, 2.0, mb_strtoupper($d['titulo'], 'UTF-8'), 0, 0, 'L');

    $pdf->SetFillColor($realce[0], $realce[1], $realce[2]);
    $pdf->Rect($x0, 5.6, 3.2, 0.1, 'F');

    $pdf->Fonte('Calibri', '', 10.5);
    $pdf->SetTextColor(140, 140, 140);
    $pdf->SetXY($x0, 6.0);
    $pdf->Cell($larg, 0.5, mb_strtoupper($d['subtitulo'], 'UTF-8'), 0, 0, 'L');

    $pdf->Fonte('Calibri', '', 12.5);
    $pdf->SetTextColor(110, 110, 110);
    $pdf->SetXY($x0, 7.4);
    $pdf->Cell($larg, 0.6, $d['intro'], 0, 0, 'L');

    $t = $pdf->TamanhoQueCabe($d['nome'], 'Calibri', 'N', 30, $larg, 14);
    $pdf->Fonte('Calibri', 'N', $t);
    $pdf->SetTextColor($grafite[0], $grafite[1], $grafite[2]);
    $pdf->SetXY($x0, 8.2);
    $pdf->Cell($larg, 1.3, $d['nome'], 0, 0, 'L');

    $pdf->Fonte('Calibri', '', 12.5);
    $pdf->SetTextColor(70, 70, 70);
    $pdf->SetXY($x0, 9.9);
    $pdf->MultiCell($larg - 1.5, 0.68, $d['corpo'], 0, 'L');

    if (!empty($d['versiculo'])) {
        $pdf->Fonte('Caligrafia', '', 12);
        $pdf->SetTextColor(150, 150, 150);
        $pdf->SetXY($x0, 14.2);
        $pdf->MultiCell($larg - 2.8, 0.62, $d['versiculo'], 0, 'L');
    }

    $pdf->Fonte('Calibri', '', 11);
    $pdf->SetTextColor(110, 110, 110);
    $pdf->SetXY($x0, 15.7);
    $pdf->Cell($larg, 0.5, $d['local_data'], 0, 0, 'L');

    $n = count($d['assinaturas']);
    $x = $x0;
    foreach ($d['assinaturas'] as $it) {
        if (!empty($it['img']) && is_file($it['img'])) {
            $info = @getimagesize($it['img']);
            if ($info) { $alt = 1.4; $lar = $alt * $info[0] / $info[1]; if ($lar > 6.5) { $lar = 6.5; $alt = $lar * $info[1] / $info[0]; }
                try { $pdf->Image($it['img'], $x + 3.4 - $lar / 2, 17.9 - $alt, $lar, $alt); } catch (Throwable $e) {} }
        }
        $pdf->SetDrawColor(180, 180, 180);
        $pdf->SetLineWidth(0.02);
        $pdf->Line($x, 18.0, $x + 6.8, 18.0);
        $pdf->Fonte('Calibri', 'N', 11);
        $pdf->SetTextColor(50, 50, 50);
        $pdf->SetXY($x, 18.08);
        $pdf->Cell(6.8, 0.5, $it['nome'], 0, 0, 'C');
        $pdf->Fonte('Calibri', '', 9.5);
        $pdf->SetTextColor(130, 130, 130);
        $pdf->SetXY($x, 18.58);
        $pdf->Cell(6.8, 0.45, $it['cargo'], 0, 0, 'C');
        $x += 7.8;
        if ($n > 2 && $x > $L - 8) break;
    }
    $pdf->Registro(@$d['registro'], @$d['qrurl'], array(150, 150, 150));
}

/* ============ MODELO: ÁGUAS VIVAS (batismo) ============ */

function cert_m_aguas($pdf, $d)
{
    $marinho = array(23, 63, 95);
    $azul    = array(52, 128, 184);
    $azulCl  = array(176, 214, 238);
    $L = $pdf->GetPageWidth(); $A = $pdf->GetPageHeight();

    $pdf->SetFillColor(252, 253, 255);
    $pdf->Rect(0, 0, $L, $A, 'F');

    cert_cruz($pdf, $L / 2, 9.4, 9.0, array(238, 243, 248));

    cert_ondas($pdf, 18.6, 0.50, array(222, 238, 248), 0.0);
    cert_ondas($pdf, 19.4, 0.42, array(186, 219, 240), 2.1);
    cert_ondas($pdf, 20.2, 0.36, array($azul[0], $azul[1], $azul[2]), 4.0);

    $pdf->SetDrawColor($azul[0], $azul[1], $azul[2]);
    $pdf->SetLineWidth(0.09);
    $pdf->Rect(0.9, 0.9, $L - 1.8, $A - 1.8, 'D');
    $pdf->SetLineWidth(0.025);
    $pdf->SetDrawColor($azulCl[0], $azulCl[1], $azulCl[2]);
    $pdf->Rect(1.28, 1.28, $L - 2.56, $A - 2.56, 'D');

    $y = 1.9;
    if (!empty($d['logo'])) { $pdf->ImagemCentro($d['logo'], $y, 1.5); $y += 1.7; }
    $pdf->TextoEspacado($y, $d['igreja_nome'], 'Calibri', 'N', 11, 0.04, array(80, 90, 100));
    $y += 0.95;

    $pdf->TextoEspacado($y, mb_strtoupper($d['titulo'], 'UTF-8'), 'Clarendon', '', 28, 0.05, $marinho);
    $y += 1.75;
    cert_filete($pdf, $y, 6.4, $azulCl);
    $y += 0.7;

    $pdf->TextoCentro($y, $d['intro'], 'Calibri', '', 12.5, array(95, 105, 115));
    $y += 0.85;

    $t = $pdf->TamanhoQueCabe($d['nome'], 'Clarendon', '', 27, 22, 13);
    $pdf->TextoCentro($y, $d['nome'], 'Clarendon', '', $t, array(30, 40, 50));
    $y += $t / 28.35 * 1.3 + 0.15;
    $pdf->SetDrawColor($azulCl[0], $azulCl[1], $azulCl[2]);
    $pdf->SetLineWidth(0.02);
    $pdf->Line($L / 2 - 9.0, $y, $L / 2 + 9.0, $y);
    $y += 0.5;

    $y = $pdf->Paragrafo($y, $d['corpo'], 'Calibri', '', 13, 21, 0.68, array(55, 65, 75));

    $pdf->Versiculo(14.1, @$d['versiculo'], 21, 13, $azul);
    $pdf->TextoCentro(15.3, $d['local_data'], 'Calibri', '', 11.5, array(80, 90, 100));

    $pdf->Assinaturas(17.5, $d['assinaturas'], array(120, 140, 160), array(45, 55, 65));
    $pdf->Registro(@$d['registro'], @$d['qrurl'], array(120, 140, 160));
}

/* ============ MODELO: CLÁSSICO (arte atual) ============ */

function cert_m_classico($pdf, $d)
{
    $L = $pdf->GetPageWidth(); $A = $pdf->GetPageHeight();
    $fundoOk = false;
    if (!empty($d['fundo']) && is_file($d['fundo'])) {
        try { $pdf->Image($d['fundo'], 0, 0, $L, $A); $fundoOk = true; } catch (Throwable $e) { $fundoOk = false; }
    }
    if (!$fundoOk) {
        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetLineWidth(0.1);
        $pdf->Rect(1, 1, $L - 2, $A - 2, 'D');
    }

    if ($d['tipo'] === 'apresentacao') {
        $pdf->Fonte('Calibri', '', 20);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetXY(1.9, 9.6);
        $pdf->MultiCell(26, 0.75, $d['classico_linha1'], 0, 'J');
        $pdf->Ln(0.75);
        $pdf->Fonte('Calibri', 'N', 22);
        $pdf->SetX(0);
        $pdf->MultiCell($L, 0.5, $d['destaque'], 0, 'C');
        $pdf->Ln(0.75);
        $pdf->Fonte('Calibri', '', 20);
        $pdf->SetX(1.9);
        $pdf->MultiCell(26.5, 0.7, $d['classico_linha2'], 0, 'L');
    } else {
        $pdf->Fonte('Bookman', '', 18);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetXY(1.35, 7.3);
        $pdf->Cell(27, 0.5, $d['intro'], 0, 0, 'C');
        $t = $pdf->TamanhoQueCabe($d['nome'], 'Clarendon', '', 23.5, 24, 14);
        $pdf->Fonte('Clarendon', '', $t);
        $pdf->SetXY(1.35, 9.0);
        $pdf->Cell(27, 0.5, $d['nome'], 0, 0, 'C');
        $pdf->Fonte('Bookman', '', 16);
        $pdf->SetXY(3.85, 10.8);
        $pdf->MultiCell(22, 1, $d['corpo'], 0, 'C');
        $pdf->SetXY(1.35, 13.9);
        $pdf->Cell(27, 0.7, $d['local_data'], 0, 0, 'C');
    }
    $pdf->Registro(@$d['registro'], @$d['qrurl'], array(120, 120, 120));
}
