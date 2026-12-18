<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Tema novo @@SIGLA@@ — configuração de cada setor (cores, ícones e menu).
// Os links são exatamente os mesmos das telas antigas; links cujo arquivo
// não existir na pasta são escondidos automaticamente.
if (defined('TEMA_AREAS_OK')) return;
define('TEMA_AREAS_OK', 1);

// Escola Dominical: o atalho aparece sempre, mesmo antes de a igreja liberar o
// modulo. Quem clicar sem licenca cai na tela que explica e leva para a liberacao.
$__ez_escola = is_file(__DIR__ . '/../escola/entrar.php')
    ? array(array('../escola/entrar.php', 'fa-graduation-cap', 'Escola Dominical'))
    : array();

$TEMA_AREAS = array(
  'admin' => array(
    'nome' => 'Central do Pastor', 'sub' => 'Visão geral de todos os setores',
    'cor' => '#4f46e5', 'cor2' => '#7c3aed', 'icone' => 'fa-institution',
    'menu' => array(
      'Secretaria' => array(
        array('listar-membros', 'fa-users', 'Membros'),
        array('cadastrar-membro', 'fa-user-plus', 'Cadastrar membro'),
        array('aniversariantes', 'fa-birthday-cake', 'Aniversariantes'),
        array('carta', 'fa-envelope-o', 'Cartas'),
        array('batismo', 'fa-tint', 'Batismo'),
        array('carteirinhas', 'fa-id-card-o', 'Carteirinhas'),
        array('apresentacao-infantil', 'fa-child', 'Apresentação infantil'),
      ),
      'Tesouraria' => array(
        array('cadastrar-entrada', 'fa-arrow-circle-down', 'Nova entrada'),
        array('listar-entradas', 'fa-list-ul', 'Entradas'),
        array('cadastrar-saida', 'fa-arrow-circle-up', 'Nova saída'),
        array('listar-saidas', 'fa-list', 'Saídas'),
        array('transferencias', 'fa-random', 'Transferências'),
        array('fluxo-caixa', 'fa-exchange', 'Fluxo de caixa'),
        array('demonstrativo', 'fa-file-pdf-o', 'Demonstrativo (contadora)'),
        array('folha-pagamento', 'fa-money', 'Folha de pagamento'),
        array('recibo-avulso', 'fa-file-text-o', 'Recibo avulso'),
        array('listar-recibos', 'fa-files-o', 'Recibos'),
      ),
      'Produtos' => array(
        array('produtos', 'fa-dropbox', 'Saída de produtos'),
        array('listar-saidas-produtos', 'fa-th-list', 'Saídas de produtos'),
        array('total-saida-produtos', 'fa-calculator', 'Total de saídas'),
        array('fluxo-produtos', 'fa-truck', 'Saídas por congregação'),
      ),
      'Geral' => array(
        array('calendario', 'fa-calendar', 'Calendário anual'),
        array('relatorios-novos', 'fa-bar-chart', 'Relatórios e gráficos'),
        array('telao-config', 'fa-television', 'Telão de aniversariantes'),
      ),
      'Departamentos' => array(
        array('departamentos', 'fa-users', 'Departamentos e líderes'),
        array('../departamento/index', 'fa-th-large', 'Painel de um departamento'),
      ),
      'Administração' => array_merge(array(
        array('../_ezequias/painel-passos.php', 'fa-check-circle-o', 'Primeiros passos'),
        array('usuarios', 'fa-key', 'Usuários e acessos'),
        array('listar-congregacoes', 'fa-home', 'Congregações'),
        array('gerenciar-codigos', 'fa-barcode', 'Códigos e categorias'),
        array('congregacoes-liberar', 'fa-sliders', 'O que cada congregação usa'),
        array('liberacoes', 'fa-unlock-alt', 'Liberação de mês'),
        array('cupom-lote', 'fa-print', 'Cupons em lote'),
      ), $__ez_escola, array(
        array('../_ezequias/painel-escola.php', 'fa-key', 'Liberar a Escola Dominical'),
        array('../_ezequias/painel-igreja.php', 'fa-institution', 'Dados da igreja'),
        array('../_ezequias/painel-falhas.php', 'fa-stethoscope', 'Falhas do sistema'),
        array('../_ezequias/painel-backup.php', 'fa-database', 'Cópia de segurança'),
        array('../_ezequias/painel-atualizacao.php', 'fa-refresh', 'Atualização do sistema'),
      )),
      'Registros' => array(
        array('log-logins', 'fa-sign-in', 'Acessos ao sistema'),
        array('log-cartas', 'fa-envelope', 'Cartas emitidas'),
        array('log-consultas', 'fa-search', 'Consultas de contribuição'),
      ),
    ),
  ),
  'secretario' => array(
    'nome' => 'Secretaria Geral', 'sub' => 'Membros, documentos e congregações',
    'cor' => '#2563eb', 'cor2' => '#0ea5e9', 'icone' => 'fa-id-card-o',
    'menu' => array(
      'Membros' => array(
        array('listar-membros', 'fa-users', 'Membros'),
        array('cadastrar-membro', 'fa-user-plus', 'Cadastrar membro'),
        array('aniversariantes', 'fa-birthday-cake', 'Aniversariantes'),
      ),
      'Documentos' => array(
        array('carta', 'fa-envelope-o', 'Cartas'),
        array('carteirinhas', 'fa-id-card-o', 'Carteirinhas'),
        array('batismo', 'fa-tint', 'Batismo'),
        array('apresentacao-infantil', 'fa-child', 'Apresentação infantil'),
      ),
      'Geral' => array_merge(array(
        array('calendario', 'fa-calendar', 'Calendário anual'),
        array('relatorios-novos', 'fa-bar-chart', 'Relatórios e gráficos'),
        array('listar-congregacoes', 'fa-home', 'Congregações'),
      ), $__ez_escola),
    ),
  ),
  'secretaria' => array(
    'nome' => 'Secretaria', 'sub' => 'Secretaria da congregação',
    'cor' => '#0891b2', 'cor2' => '#06b6d4', 'icone' => 'fa-address-book-o',
    'menu' => array(
      'Membros' => array(
        array('listar-membros', 'fa-users', 'Membros'),
        array('cadastrar-membro', 'fa-user-plus', 'Cadastrar membro'),
        array('cadastros-atualizados', 'fa-check-square-o', 'Cadastros atualizados'),
        array('aniversariantes', 'fa-birthday-cake', 'Aniversariantes'),
      ),
      'Documentos' => array(
        array('carta', 'fa-envelope-o', 'Cartas'),
        array('carteirinhas', 'fa-id-card-o', 'Carteirinhas'),
        array('apresentacao-infantil', 'fa-child', 'Apresentação infantil'),
        array('../docs/Ficha Cadastral.pdf', 'fa-file-text-o', 'Ficha cadastral (PDF)', '_blank'),
      ),
      'Geral' => array(
        array('calendario', 'fa-calendar', 'Calendário anual'),
        array('relatorios-novos', 'fa-bar-chart', 'Relatórios e gráficos'),
      ),
    ),
  ),
  'tesouraria' => array(
    'nome' => 'Tesouraria', 'sub' => 'Tesouraria geral da igreja',
    'cor' => '#059669', 'cor2' => '#10b981', 'icone' => 'fa-money',
    'menu' => array(
      'Caixa' => array(
        array('cadastrar-entrada', 'fa-arrow-circle-down', 'Nova entrada'),
        array('listar-entradas', 'fa-list-ul', 'Entradas'),
        array('cadastrar-saida', 'fa-arrow-circle-up', 'Nova saída'),
        array('listar-saidas', 'fa-list', 'Saídas'),
        array('fluxo-caixa', 'fa-exchange', 'Fluxo de caixa'),
        array('transferencias', 'fa-random', 'Transferências'),
      ),
      'Pagamentos' => array(
        array('folha-pagamento', 'fa-money', 'Folha de pagamento'),
        array('recibo-avulso', 'fa-file-text-o', 'Recibo avulso'),
        array('listar-recibos', 'fa-files-o', 'Recibos'),
        array('produtos', 'fa-dropbox', 'Saída de produtos'),
      ),
      'Membros' => array(
        array('listar-membros', 'fa-users', 'Membros'),
        array('cadastrar-membro', 'fa-user-plus', 'Cadastrar membro'),
        array('carta', 'fa-envelope-o', 'Cartas'),
      ),
      'Geral' => array(
        array('calendario', 'fa-calendar', 'Calendário anual'),
        array('relatorios-novos', 'fa-bar-chart', 'Relatórios e gráficos'),
        array('listar-codigos', 'fa-barcode', 'Códigos de operação'),
        array('cupom-lote', 'fa-print', 'Cupons em lote'),
      ),
    ),
  ),
  'tesouro' => array(
    'nome' => 'Tesouraria', 'sub' => 'Tesouraria da congregação',
    'cor' => '#0d9488', 'cor2' => '#14b8a6', 'icone' => 'fa-calculator',
    'menu' => array(
      'Caixa' => array(
        array('cadastrar-entrada', 'fa-arrow-circle-down', 'Nova entrada'),
        array('listar-entradas', 'fa-list-ul', 'Entradas'),
        array('cadastrar-saida', 'fa-arrow-circle-up', 'Nova saída'),
        array('listar-saidas', 'fa-list', 'Saídas'),
        array('fluxo-caixa', 'fa-exchange', 'Fluxo de caixa'),
        array('transferencias', 'fa-random', 'Transferências'),
      ),
      'Membros' => array(
        array('listar-membros', 'fa-users', 'Membros'),
        array('cadastrar-membro', 'fa-user-plus', 'Cadastrar membro'),
        array('cadastros-atualizados', 'fa-check-square-o', 'Cadastros atualizados'),
      ),
      'Geral' => array(
        array('calendario', 'fa-calendar', 'Calendário anual'),
        array('relatorios-novos', 'fa-bar-chart', 'Relatórios e gráficos'),
        array('listar-codigos', 'fa-barcode', 'Códigos de operação'),
      ),
    ),
  ),
  'departamento' => array(
    'nome' => 'Departamento', 'sub' => 'Membros, agenda e relatórios',
    'cor' => '#db2777', 'cor2' => '#f43f5e', 'icone' => 'fa-users',
    'menu' => array(
      'Departamento' => array(
        array('membros', 'fa-users', 'Membros'),
        array('caixa', 'fa-money', 'Caixa do departamento'),
        array('agenda', 'fa-calendar', 'Agenda'),
        array('aniversariantes', 'fa-birthday-cake', 'Aniversariantes'),
        array('relatorio', 'fa-print', 'Lista para imprimir', '_blank'),
      ),
    ),
  ),
  'missoes' => array(
    'nome' => 'Missões', 'sub' => 'Secretaria de missões',
    'cor' => '#ea580c', 'cor2' => '#f59e0b', 'icone' => 'fa-globe',
    'menu' => array(
      'Caixa de missões' => array(
        array('cadastrar-entrada', 'fa-arrow-circle-down', 'Nova entrada'),
        array('listar-entradas', 'fa-list-ul', 'Entradas'),
        array('cadastrar-saida', 'fa-arrow-circle-up', 'Nova saída'),
        array('listar-saidas', 'fa-list', 'Saídas'),
        array('fluxo-caixa', 'fa-exchange', 'Fluxo de caixa'),
      ),
      'Geral' => array(
        array('listar-membros', 'fa-users', 'Membros'),
        array('calendario', 'fa-calendar', 'Calendário anual'),
        array('relatorios-novos', 'fa-bar-chart', 'Relatórios e gráficos'),
      ),
    ),
  ),
);

// Endereço do sistema da Escola Dominical (sistema separado)
if (!defined('TEMA_URL_EBD')) define('TEMA_URL_EBD', '@@URL_EBD@@');
// Caixa de missões (o mesmo ID_CAIXA de missoes/conf.php)
if (!defined('TEMA_CAIXA_MISSOES')) define('TEMA_CAIXA_MISSOES', 2);
if (!defined('TEMA_LOGO')) define('TEMA_LOGO', '/_tema/img/logo-igreja.png');

if (is_file(__DIR__ . '/../obra/_menu_gancho.php')) include_once __DIR__ . '/../obra/_menu_gancho.php'; // Caixa da Construção: botões no menu
@include __DIR__ . '/../_lc/menu_add.php';
@include __DIR__ . '/../_aud/menu_add.php';
@include __DIR__ . '/../_corrigir/menu_add.php'; // corrigir lançamento
@include __DIR__ . '/../_fundos/menu_add.php'; // fundos patrimoniais
@include __DIR__ . '/../_auditoria/menu_add.php'; // auditoria financeira
@include __DIR__ . '/../_fundos/menu_add2.php'; // relatório dos fundos
@include __DIR__ . '/../_missoes_rel/menu_add.php'; // prestação de contas de Missões
@include __DIR__ . '/../_ebd/menu_add.php'; // caixa da EBD
@include __DIR__ . '/../_contrib/menu_add.php'; // contribuições por pessoa
