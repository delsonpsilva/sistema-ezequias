<?php
// Ponte Igreja -> EBD: lista de membros (código, nome, nascimento, congregação, situação) para a EBD usar o cadastro da igreja.
// Só responde com a chave secreta (a mesma da auditoria). Não envia CPF, telefone, endereço nem dados financeiros.
if (!defined('EZ_PONTE_LOCAL')) header('Content-Type: application/json; charset=utf-8');
if (!defined('EZ_PONTE_LOCAL')) header('X-Robots-Tag: noindex, nofollow');
$cfg = @include __DIR__ . '/_aud/ebd_chave.php';
if (!is_array($cfg) || empty($cfg['chave']) || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(404); echo '{}'; exit; }
if (!hash_equals($cfg['chave'], (string)($_POST['chave'] ?? ''))) { usleep(400000); http_response_code(403); echo '{"ok":false}'; exit; }
include __DIR__ . '/bd/PDOConn.php';
try {
  $db = new PDO('mysql:host=' . SERVER . ';dbname=' . DBNAME . ';charset=utf8', USER, PASSWORD, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
  $st = $db->query("SELECT m.idMembro AS id, TRIM(m.mem_nome) AS nome, m.mem_nascimento AS nasc, m.mem_sexo AS sexo,
                      TRIM(c.cong_nome) AS cong, s.status_valor AS situacao
                    FROM tb_membro m
                    LEFT JOIN tb_complemento p ON p.comp_idMembro = m.idMembro
                    LEFT JOIN tb_congregacao c ON c.idCongregacao = p.comp_congregacao
                    LEFT JOIN tb_status s ON s.idStatus = m.mem_status
                    WHERE m.idMembro > 1 ORDER BY m.mem_nome");
  $out = array();
  foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $n = trim((string)$r['nasc']); $iso = '';
    if (preg_match('#^(\d{4})-(\d{2})-(\d{2})#', $n, $x) && checkdate((int)$x[2], (int)$x[3], (int)$x[1])) $iso = "$x[1]-$x[2]-$x[3]";
    elseif (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})#', $n, $x) && checkdate((int)$x[2], (int)$x[1], (int)$x[3])) $iso = sprintf('%04d-%02d-%02d', $x[3], $x[2], $x[1]);
    $sx = trim((string)$r['sexo']); $sx = ($sx === '1' || strtoupper($sx) === 'M' || stripos($sx, 'masc') === 0) ? 'M' : (($sx === '2' || strtoupper($sx) === 'F' || stripos($sx, 'fem') === 0) ? 'F' : '');
    $out[] = array('id' => (int)$r['id'], 'nome' => $r['nome'], 'nasc' => $iso, 'sexo' => $sx, 'cong' => (string)$r['cong'], 'situacao' => (string)$r['situacao']);
  }
  echo json_encode(array('ok' => true, 'membros' => $out));
} catch (Throwable $e) { http_response_code(500); echo '{"ok":false}'; }
