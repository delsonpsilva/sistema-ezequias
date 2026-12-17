<?php
// Abre um comprovante — só para quem tem acesso à obra
require_once __DIR__ . '/_base.php';
$a = obra_linha("SELECT a.*, l.ol_idObra FROM tb_obra_anexo a JOIN tb_obra_lanc l ON l.idLanc = a.an_idLanc WHERE a.idAnexo = ?", array((int)($_GET['id'] ?? 0)));
if (!$a || !obra_papel($a['ol_idObra'])) { http_response_code(404); exit('Comprovante não encontrado.'); }
$arq = obra_dir_anexos() . '/' . basename($a['an_arquivo']);
if (!is_file($arq)) { http_response_code(404); exit('Arquivo não encontrado no servidor.'); }
$nome = preg_replace('/[^\w.\- ]+/u', '_', $a['an_nome']) ?: ('comprovante-' . $a['idAnexo']);
header('Content-Type: ' . $a['an_mime']);
header('Content-Length: ' . filesize($arq));
header('Content-Disposition: ' . (isset($_GET['baixar']) ? 'attachment' : 'inline') . '; filename="' . $nome . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=86400');
readfile($arq);
