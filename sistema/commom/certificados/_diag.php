<?php
/** Diagnóstico dos certificados — some sozinho depois de rodar. */
error_reporting(E_ALL);
ini_set('display_errors', 0);
$log  = "== DIAGNOSTICO DOS CERTIFICADOS ==\n";
$RAIZ = dirname(dirname(__DIR__));
$log .= "php: " . PHP_VERSION . "\nraiz: $RAIZ\n";
$log .= "tfpdf.php: " . (is_file($RAIZ . '/commom/tfpdf.php') ? 'existe' : 'NAO EXISTE') . "\n";
$fp = $RAIZ . '/commom/font/unifont/';
foreach (array('calibri.ttf','calibrib.ttf','Clarendon.ttf','bookman.TTF','LCALLIG.TTF','AGENCYR.TTF','AGENCYB.TTF','Cambria.ttf','cambria_b.ttf') as $x) {
    $log .= "  fonte $x: " . (is_file($fp . $x) ? 'ok' : 'FALTA') . "\n";
}
$log .= "pasta das fontes gravavel: " . (is_writable($fp) ? 'sim' : 'NAO') . "\n";
$log .= "pasta certificados gravavel: " . (is_writable(__DIR__) ? 'sim' : 'NAO') . "\n";
$log .= "logo.png: " . (is_file($RAIZ . '/img/commom/logo.png') ? 'ok' : 'falta')
      . " | marca: " . (is_file($RAIZ . '/img/commom/logo-wm.png') ? 'ok' : 'falta') . "\n";
$log .= "phpqrcode: " . (is_file($RAIZ . '/commom/phpqrcode.php') ? 'ok' : 'falta') . "\n";

$CERT_PASTA = $RAIZ . '/admin';
try {
    require __DIR__ . '/cert_inicio.php';
    $log .= "motor carregado\n";
    $cfg = cert_cfg();
    $pdf = new CertPDF('L', 'cm', 'A4');
    $pdf->SetAutoPageBreak(false);
    $pdf->carregaFontes();
    $log .= "fontes carregadas\n";
    $d = cert_monta('apresentacao', array('nome' => 'Teste da Silva', 'sexo' => '1',
        'nascimento' => '2025-01-10', 'pai' => 'Pai Teste', 'mae' => 'Mae Teste',
        'cong_id' => 1, 'congregacao' => 'Templo Sede', 'data_evento' => date('Y-m-d')), $cfg);
    $log .= "dados montados\n";
    foreach (array('dourado', 'infantil', 'moderno', 'classico') as $m) {
        try {
            cert_desenha($pdf, $m, $d);
            $log .= "  modelo $m: desenhou\n";
        } catch (Throwable $e) {
            $log .= "  modelo $m: ERRO " . $e->getMessage() . " (" . basename($e->getFile()) . ":" . $e->getLine() . ")\n";
        }
    }
    $s = '';
    try { $s = $pdf->Output('S'); } catch (Throwable $e) { $log .= "Output(S): " . $e->getMessage() . "\n"; }
    if (substr((string)$s, 0, 4) !== '%PDF') {
        try { $s = $pdf->Output('', 'S'); } catch (Throwable $e) { $log .= "Output('',S): " . $e->getMessage() . "\n"; }
    }
    $log .= "RESULTADO: " . (substr((string)$s, 0, 4) === '%PDF' ? "PDF gerado, " . strlen($s) . " bytes" : "NAO gerou o PDF") . "\n";
} catch (Throwable $e) {
    $log .= "ERRO: " . get_class($e) . ": " . $e->getMessage() . "\n  em " . $e->getFile() . " linha " . $e->getLine() . "\n";
    $log .= substr($e->getTraceAsString(), 0, 900) . "\n";
}
while (ob_get_level()) { @ob_end_clean(); }
header('Content-Type: text/plain; charset=utf-8');
echo $log;
@unlink(__FILE__);
