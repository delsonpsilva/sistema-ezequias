<?php
require_once __DIR__ . '/_base.php';
$obra = obra_atual();
$id = (int)$obra['idObra'];
$de = obra_data_ok($_GET['de'] ?? '') ? $_GET['de'] : '1900-01-01';
$ate = obra_data_ok($_GET['ate'] ?? '') ? $_GET['ate'] : date('Y-m-d');
if (!class_exists('ZipArchive')) { obra_aviso('O servidor não tem suporte a ZIP. Abra os comprovantes pelo relatório (opção “anexar as fotos”).', 'erro'); obra_volta('relatorios.php'); }
$ans = obra_linhas("SELECT a.*, l.idLanc, l.ol_data, l.ol_tipo, l.ol_valor FROM tb_obra_anexo a JOIN tb_obra_lanc l ON l.idLanc = a.an_idLanc
  WHERE l.ol_idObra = ? AND l.ol_status = 1 AND a.an_status = 1 AND l.ol_data BETWEEN ? AND ? ORDER BY l.ol_data, l.idLanc, a.idAnexo", array($id, $de, $ate));
if (!$ans) { obra_aviso('Nenhum comprovante anexado nesse período.', 'erro'); obra_volta('relatorios.php?de=' . $de . '&ate=' . $ate); }
$tmp = tempnam(sys_get_temp_dir(), 'obz');
$z = new ZipArchive();
$z->open($tmp, ZipArchive::OVERWRITE);
$lista = "COMPROVANTES — CAIXA DA CONSTRUÇÃO — " . $obra['obr_nome'] . "\r\nPeríodo: " . obra_data_br($de) . " a " . obra_data_br($ate) . "\r\n\r\n";
$i = 0;
foreach ($ans as $a) {
  $arq = obra_dir_anexos() . '/' . basename($a['an_arquivo']);
  if (!is_file($arq)) continue;
  $i++;
  $ext = pathinfo($a['an_arquivo'], PATHINFO_EXTENSION);
  $base = preg_replace('/[^\w\-]+/u', '_', pathinfo($a['an_nome'], PATHINFO_FILENAME));
  $nome = sprintf('%s_lanc%05d_%s_%s_%02d_%s.%s', $a['ol_data'], $a['idLanc'], $a['ol_tipo'] === 'E' ? 'entrada' : 'saida', number_format($a['ol_valor'], 2, ',', ''), $i, mb_substr($base, 0, 40), $ext);
  $z->addFile($arq, $nome);
  $lista .= $nome . "\r\n";
}
$z->addFromString('LEIA-ME_lista.txt', $lista);
$z->close();
obra_log($id, 0, 'zip', "Baixou $i comprovante(s) de " . obra_data_br($de) . ' a ' . obra_data_br($ate));
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="comprovantes-obra-' . $de . '-a-' . $ate . '.zip"');
header('Content-Length: ' . filesize($tmp));
readfile($tmp);
@unlink($tmp);
