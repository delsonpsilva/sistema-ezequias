<?php
// Prestação de contas da EBD (usa o mesmo modelo da de Missões, com os dados da EBD). 07/11/2026.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
require_once __DIR__ . '/base.php';
$PC = array('cx' => ebd_caixa(), 'logo' => 'ebd', 'sigla' => 'EBD', 'org' => 'Escola Bíblica Dominical', 'orgM' => 'TESOURARIA DA ESCOLA BÍBLICA DOMINICAL',
  'capa' => 'ESCOLA BÍBLICA DOMINICAL — @@IGREJA_NOME_MAI@@', 'caixa' => 'caixa da EBD', 'fundo' => 'Fundo Patrimonial da EBD', 'total' => 'TOTAL DA EBD',
  'quem' => 'A Tesouraria da EBD', 'quem2' => 'a Tesouraria da EBD', 'quem3' => 'Declaração da tesouraria da EBD', 'ass1' => 'Superintendente da EBD', 'ass2' => 'Tesoureiro(a) da EBD',
  'niveis' => array(1, 2), 'niveisLogo' => array(1), 'extra' => 'ebd_usuario_ok');
require __DIR__ . '/../_missoes_rel/prestacao.php';
