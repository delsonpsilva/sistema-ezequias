<?php @include __DIR__ . '/_guarda_extra.php'; /* auditoria + tempo de sessão */
// Porteiro do sistema (Pacote 1): ninguém entra numa área sem login,
// e cada setor só abre para o seu próprio nível (o admin entra em todos).
if (defined('GUARDA_OK')) return;
define('GUARDA_OK', 1);
$__arq   = basename($_SERVER['SCRIPT_FILENAME']);
$__pasta = basename(dirname($_SERVER['SCRIPT_FILENAME']));
if (in_array(strtolower($__arq), array('login.php', 'logout.php'), true)) return;
// nível 1=admin 2=tesouraria 3=secretario 4=tesouro 5=secretaria 6=missoes 7=departamento
$__permite = array(
  'admin'      => array(1),
  'tesouraria' => array(1, 2),
  'secretario' => array(1, 3),
  'tesouro'    => array(1, 4),
  'secretaria' => array(1, 5),
  'missoes'    => array(1, 6),
  'departamento' => array(1, 7),
  'commom'     => array(1, 2, 3, 4, 5, 6, 7),
);
// Contribuição individual e aniversariantes: só o administrador geral (e as secretarias) — out/2026
$__soAdmin = array('relatoriocontribuintes.php', 'relatoriodizimos.php', 'aniversariantes.php', 'relatorioaniversariantes.php');
$__restrito = in_array($__pasta, array('tesouraria', 'tesouro', 'missoes'), true) && in_array(strtolower($__arq), $__soAdmin, true);
$__abriu = false;
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); $__abriu = true; }
$__nivel = isset($_SESSION['nivelUsuario']) ? (int)$_SESSION['nivelUsuario'] : 0;
$__cong  = isset($_SESSION['congregacao']) ? (int)$_SESSION['congregacao'] : 0;
if ($__abriu) session_write_close();
if ($__nivel > 0 && $__restrito && $__nivel !== 1) { header('Location: index'); exit; }
// Telas antigas aposentadas (out/2026): quem abrir o endereço antigo cai na tela nova que faz o mesmo
$__aposentadas = array(
  'relatorios.php' => 'relatorios-novos', 'credencial.php' => 'carteirinhas',
  'membros-por-congregacao.php' => 'relatorios-novos?tipo=estatisticas', 'detalhes-membros.php' => 'relatorios-novos?tipo=estatisticas',
  'graficos.php' => 'relatorios-novos?tipo=anual', 'cadastrar-codigo.php' => 'gerenciar-codigos',
  'alterar-codigo-entrada.php' => 'gerenciar-codigos?aba=E', 'alterar-codigo-saida.php' => 'gerenciar-codigos?aba=S',
  'gerenciar-categorias.php' => 'gerenciar-codigos?aba=C', 'alterar-categoria.php' => 'gerenciar-codigos?aba=C',
);
$__ap = strtolower($__arq);
if ($__nivel > 0 && isset($__aposentadas[$__ap]) && in_array($__pasta, array('admin', 'secretario', 'secretaria', 'tesouraria', 'tesouro', 'missoes'), true)
    && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && is_file(dirname($_SERVER['SCRIPT_FILENAME']) . '/' . strtok($__aposentadas[$__ap], '?') . '.php')) {
  header('Location: ' . $__aposentadas[$__ap]); exit;
}
// Liberação por congregação: o pastor pode fechar módulos para uma congregação (out/2026)
if ($__nivel > 0 && (!isset($__permite[$__pasta]) || in_array($__nivel, $__permite[$__pasta], true))) {
  if (in_array($__pasta, array('tesouro', 'secretaria', 'missoes'), true) && $__nivel !== 1) {
    @include_once __DIR__ . '/_transfer/_portao.php';
    if (function_exists('tr_portao') && tr_portao($__pasta, $__arq, $__nivel, $__cong)) tr_portao_parar($__arq);
  }
  return;
}
$__base = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');
$__ajax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']))
       || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'text/html') === false);
if ($__ajax) {
  http_response_code($__nivel ? 403 : 401);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(array('status' => $__nivel ? 'sem_permissao' : 'login'));
} elseif ($__nivel) {
  header('Location: ' . $__base . '/verificaLogin');
} else {
  header('Location: ' . $__base . '/login');
}
exit;
