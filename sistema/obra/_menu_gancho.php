<?php
// Gancho do Caixa da Construção no menu do sistema.
// É chamado no final de _tema/areas.php e só ACRESCENTA itens ao menu ($TEMA_AREAS).
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }

if (!function_exists('obra_menu_gancho')) {
  function obra_menu_gancho_db() {
    if (!function_exists('tema_db')) @include_once __DIR__ . '/../_tema/dados.php';
    return function_exists('tema_db') ? tema_db() : null;
  }
  function obra_menu_gancho_info() {
    static $info = null;
    if ($info !== null) return $info;
    $info = array('nivel' => 0, 'obra' => false, 'rep' => 0);
    if (session_status() !== PHP_SESSION_ACTIVE && empty($_SESSION)) return $info;
    $info['nivel'] = (int)($_SESSION['nivelUsuario'] ?? 0);
    $uid = (int)($_SESSION['idUsuario'] ?? 0);
    try {
      $db = obra_menu_gancho_db();
      if ($db && $uid) {
        if ($info['nivel'] === 1) $info['obra'] = true;
        else { $st = $db->prepare("SELECT COUNT(*) FROM tb_obra_acesso WHERE oa_idUsuario = ?"); $st->execute(array($uid)); $info['obra'] = (int)$st->fetchColumn() > 0; }
        if (in_array($info['nivel'], array(1, 2), true))
          $info['rep'] = (int)$db->query("SELECT COUNT(*) FROM tb_obra_repasse WHERE rp_status " . ($info['nivel'] === 1 ? "IN (0,1)" : "= 1"))->fetchColumn();
      }
    } catch (Throwable $e) { /* tabelas ainda não criadas */ }
    return $info;
  }
  function obra_menu_gancho_add(&$areas, $area, $item) {
    if (!isset($areas[$area]) || !is_array($areas[$area])) return;
    if (!isset($areas[$area]['menu']) || !is_array($areas[$area]['menu'])) return;
    $grupo = 'Construção e repasses';
    foreach ($areas[$area]['menu'] as $g => $itens) if (is_array($itens)) foreach ($itens as $it) if (is_array($it) && isset($it[0]) && $it[0] === $item[0]) return; // já existe
    if (!isset($areas[$area]['menu'][$grupo]) || !is_array($areas[$area]['menu'][$grupo])) $areas[$area]['menu'][$grupo] = array();
    $areas[$area]['menu'][$grupo][] = $item;
  }
  function obra_menu_gancho(&$areas) {
    if (!is_array($areas)) return;
    $i = obra_menu_gancho_info();
    $rep = 'Repasses entre caixas' . ($i['rep'] ? ' (' . $i['rep'] . ')' : '');
    // Central do Pastor: sempre
    obra_menu_gancho_add($areas, 'admin', array('../obra/index', 'fa-building', 'Caixa da Construção'));
    obra_menu_gancho_add($areas, 'admin', array('../obra/repasses', 'fa-exchange', $rep));
    // Tesouraria geral: repasses sempre
    obra_menu_gancho_add($areas, 'tesouraria', array('../obra/repasses', 'fa-exchange', $rep));
    // Caixa da Construção nas outras áreas: só para quem o pastor liberou
    if ($i['obra']) foreach (array('tesouraria', 'tesouro', 'secretario', 'secretaria', 'missoes', 'departamento') as $a)
      obra_menu_gancho_add($areas, $a, array('../obra/index', 'fa-building', 'Caixa da Construção'));
  }
}
if (isset($TEMA_AREAS) && is_array($TEMA_AREAS)) obra_menu_gancho($TEMA_AREAS);
if (isset($GLOBALS['TEMA_AREAS']) && is_array($GLOBALS['TEMA_AREAS'])) obra_menu_gancho($GLOBALS['TEMA_AREAS']);
