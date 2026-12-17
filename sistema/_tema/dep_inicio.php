<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Início comum das páginas da área do departamento
@include_once __DIR__ . '/../bd/ManipulaDados.php';
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
testeNivel(7);
require_once __DIR__ . '/componentes.php';
require_once __DIR__ . '/departamentos.php';
dep_instalar();
$DEP = dep_atual();
$idUser = (int)($_SESSION['idUsuario'] ?? 0);
$nomeUsuario = $_SESSION['nomeUsuario'] ?? '';
$ehPastor = ((int)($_SESSION['nivelUsuario'] ?? 0) === 1);

// Sem departamento: o pastor escolhe um; o líder vê um aviso
function dep_sem_departamento($ehPastor) {
  tema_inicio('Departamento');
  include dirname(__DIR__) . '/departamento/Menu.php';
  echo '<div class="content-wrapper"><section class="content tp">';
  if ($ehPastor) {
    tema_card_ini('Escolha um departamento', 'fa-users', '../admin/departamentos', 'Gerenciar departamentos');
    $l = dep_lista(true);
    if (!$l) tema_vazio('Nenhum departamento cadastrado ainda.', 'fa-users');
    echo '<div class="tp-atalhos">';
    foreach ($l as $d) echo '<a class="tp-at" style="--tom:' . tema_h($d['dep_cor']) . '" href="index?dep=' . $d['idDepartamento'] . '"><span class="tp-ic"><i class="fa ' . tema_h($d['dep_icone']) . '"></i></span><span><strong>' . tema_h($d['dep_nome']) . '</strong><small>' . tema_numero($d['qtd']) . ' membros</small></span></a>';
    echo '</div>';
    tema_card_fim();
  } else {
    tema_card_ini('Seu login ainda não está ligado a um departamento', 'fa-info-circle');
    tema_vazio('Peça ao pastor ou à administração para vincular o seu login a um departamento.', 'fa-users');
    tema_card_fim();
  }
  echo '</section></div>';
  tema_fim();
  exit;
}
if (!$DEP || ((int)$DEP['dep_status'] !== 1 && !$ehPastor)) dep_sem_departamento($ehPastor);
$DEPID = (int)$DEP['idDepartamento'];
