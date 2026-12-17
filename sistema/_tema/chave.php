<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// O visual novo é o único visual do sistema (o antigo foi aposentado na Atualização Final).
if (!function_exists('tema_ativo')) { function tema_ativo() { return true; } }
