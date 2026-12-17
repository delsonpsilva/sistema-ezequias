<?php
// Área "ebd": caixa da Escola Bíblica Dominical com as mesmas ferramentas dos outros caixas.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
if (isset($TEMA_AREAS) && is_array($TEMA_AREAS) && empty($GLOBALS['__ebd_menu_ok'])) {
  $GLOBALS['__ebd_menu_ok'] = 1;
  $TEMA_AREAS['ebd'] = array(
    'nome' => 'EBD', 'sub' => 'Tesouraria da Escola Bíblica Dominical',
    'cor' => '#1d4ed8', 'cor2' => '#ca8a04', 'icone' => 'fa-book',
    'menu' => array(
      'Caixa da EBD' => array(
        array('cadastrar-entrada', 'fa-arrow-circle-down', 'Nova entrada'),
        array('listar-entradas', 'fa-list-ul', 'Entradas'),
        array('cadastrar-saida', 'fa-arrow-circle-up', 'Nova saída'),
        array('listar-saidas', 'fa-list', 'Saídas'),
        array('fluxo-caixa', 'fa-exchange', 'Fluxo de caixa'),
        array('comprovantes-saidas', 'fa-paperclip', 'Comprovantes das saídas'),
        array('corrigir-lancamento', 'fa-pencil-square-o', 'Corrigir um lançamento'),
      ),
      'Fundo e relatórios' => array(
        array('fundo-patrimonial', 'fa-bank', 'Fundo patrimonial'),
        array('relatorio-fundos', 'fa-file-text-o', 'Relatório do fundo', '_blank'),
        array('prestacao-ebd', 'fa-book', 'Prestação de contas da EBD', '_blank'),
        array('relatorios', 'fa-file-pdf-o', 'Relatórios em PDF'),
      ),
      'Departamento' => array(
        array('../departamento/membros', 'fa-users', 'Membros da EBD'),
        array('../departamento/agenda', 'fa-calendar', 'Agenda'),
        array('../departamento/aniversariantes', 'fa-birthday-cake', 'Aniversariantes'),
        array('calendario', 'fa-calendar-o', 'Calendário anual'),
        array('perfil', 'fa-key', 'Minha senha'),
      ),
    ),
  );
  // atalho no menu do presidente
  if (isset($TEMA_AREAS['admin']['menu']['Departamentos']) && is_array($TEMA_AREAS['admin']['menu']['Departamentos']))
    $TEMA_AREAS['admin']['menu']['Departamentos'][] = array('../ebd/index', 'fa-book', 'Caixa da EBD');
}
