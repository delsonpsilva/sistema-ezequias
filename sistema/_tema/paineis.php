<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Tema novo — os painéis (telas iniciais) de cada setor.
if (defined('TEMA_PAINEIS_OK')) return;
define('TEMA_PAINEIS_OK', 1);
require_once __DIR__ . '/componentes.php';
require_once __DIR__ . '/areas.php';

function tema_nome_congregacao($id) {
  $n = tema_valor("SELECT cong_nome FROM tb_congregacao WHERE idCongregacao = ?", array((int)$id));
  return $n ?: 'sua congregação';
}

/* ---------------------------------------------------------------
   Painel financeiro (Tesouraria geral, Tesouraria da congregação, Missões)
   $o = array(
     'pasta' => __DIR__, 'titulo' => '...', 'texto' => '...',
     'fE' => "AND ...", 'pE' => array(), 'fS' => "AND ...", 'pS' => array(),   // filtros
     'porCaixa' => bool, 'porCongregacao' => bool, 'aniv' => idCong|null|false
   ) */
function tema_painel_financeiro($o) {
  require_once __DIR__ . '/caixas.php';
  // tesoureiro da igreja: só caixas da igreja (missões e departamentos ficam de fora)
  $fE = $o['fE'] . caixas_sql_entrada(); $pE = $o['pE']; $fS = $o['fS'] . caixas_sql_saida(); $pS = $o['pS'];
  $mes = "AND MONTH(ent_data) = MONTH(CURDATE()) AND YEAR(ent_data) = YEAR(CURDATE())";
  $mesS = "AND MONTH(sai_data) = MONTH(CURDATE()) AND YEAR(sai_data) = YEAR(CURDATE())";
  $ano = "AND YEAR(ent_data) = YEAR(CURDATE())";
  $anoS = "AND YEAR(sai_data) = YEAR(CURDATE())";
  $eMes = tema_valor("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE 1=1 $mes $fE", $pE);
  $sMes = tema_valor("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE 1=1 $mesS $fS", $pS);
  $eAno = tema_valor("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE 1=1 $ano $fE", $pE);
  $sAno = tema_valor("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE 1=1 $anoS $fS", $pS);
  $qtdMes = tema_valor("SELECT COUNT(*) FROM tb_entrada WHERE 1=1 $mes $fE", $pE);
  $saldoMes = ($eMes === null || $sMes === null) ? null : $eMes - $sMes;
  $saldoAno = ($eAno === null || $sAno === null) ? null : $eAno - $sAno;
  $mesNome = tema_mes_nome(date('n'));

  tema_hero($o['titulo'], $o['texto'], array(
    array('cadastrar-entrada', 'fa-plus-circle', 'Nova entrada'),
    array('cadastrar-saida', 'fa-minus-circle', 'Nova saída'),
    array('fluxo-caixa', 'fa-exchange', 'Fluxo de caixa'),
    array('relatorios-novos', 'fa-bar-chart', 'Relatórios'),
  ));

  echo '<div class="tp-grid tp-g4">';
  tema_kpi("Entradas de $mesNome", tema_dinheiro($eMes), 'fa-arrow-circle-down', '#059669', $qtdMes !== null ? tema_numero($qtdMes) . ' lançamentos' : '');
  tema_kpi("Saídas de $mesNome", tema_dinheiro($sMes), 'fa-arrow-circle-up', '#e11d48');
  tema_kpi('Saldo do mês', tema_dinheiro($saldoMes), 'fa-balance-scale', $saldoMes !== null && $saldoMes < 0 ? '#dc2626' : '#2563eb',
           $saldoMes === null ? '' : ($saldoMes >= 0 ? 'Mês positivo' : 'Mês negativo'), $saldoMes !== null && $saldoMes < 0 ? 'neg' : 'pos');
  tema_kpi('Saldo do ano ' . date('Y'), tema_dinheiro($saldoAno), 'fa-line-chart', '#7c3aed', 'Entradas ' . tema_dinheiro($eAno));
  echo '</div>';

  tema_titulo('Acesso rápido', 'fa-bolt');
  tema_atalhos($o['atalhos'], $o['pasta']);

  echo '<div class="tp-grid tp-g21">';
  tema_card_ini('Entradas e saídas — últimos 12 meses', 'fa-bar-chart', 'fluxo-caixa', 'Ver fluxo');
  tema_grafico(tema_serie_12m($fE, $pE, $fS, $pS));
  tema_card_fim();
  tema_card_ini('Últimos lançamentos', 'fa-clock-o', 'listar-entradas', 'Ver todos');
  tema_lista_lancamentos(tema_q_lancamentos($fE, $pE, $fS, $pS, 7));
  tema_card_fim();
  echo '</div>';

  $extras = array();
  if (!empty($o['porCaixa'])) $extras[] = 'caixa';
  if (!empty($o['porCongregacao'])) $extras[] = 'cong';
  if ($o['aniv'] !== false) $extras[] = 'aniv';
  if ($extras) {
    echo '<div class="tp-grid ' . (count($extras) > 1 ? 'tp-g2' : '') . '">';
    if (in_array('caixa', $extras)) {
      tema_card_ini("Caixas em $mesNome", 'fa-archive', 'fluxo-caixa', 'Detalhes');
      $cx = tema_linhas("SELECT idCaixa, caixa_nome FROM tb_tipo_caixa WHERE caixa_status = 1" . (caixas_restringir() ? " AND idCaixa NOT IN (" . implode(',', caixas_separados()) . ")" : "") . " ORDER BY idCaixa");
      if (!$cx) tema_vazio('Nenhum caixa ativo.');
      else {
        echo '<div class="tp-caixas">';
        foreach ($cx as $c) {
          $ce = (float)tema_valor("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE ent_idCaixa = ? $mes $fE", array_merge(array($c['idCaixa']), $pE));
          $cs = (float)tema_valor("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE sai_idCaixa = ? $mesS $fS", array_merge(array($c['idCaixa']), $pS));
          $sd = $ce - $cs;
          echo '<div class="tp-cx"><strong>' . tema_h($c['caixa_nome']) . '</strong>'
             . '<div class="ln"><span>Entradas</span><b style="color:#059669">' . tema_dinheiro($ce) . '</b></div>'
             . '<div class="ln"><span>Saídas</span><b style="color:#e11d48">' . tema_dinheiro($cs) . '</b></div>'
             . '<div class="ln sd"><span>Saldo</span><b style="color:' . ($sd < 0 ? '#dc2626' : '#0f172a') . '">' . tema_dinheiro($sd) . '</b></div></div>';
        }
        echo '</div>';
      }
      tema_card_fim();
    }
    if (in_array('cong', $extras)) {
      tema_card_ini('Entradas por congregação — ' . date('Y'), 'fa-home');
      $r = tema_linhas("SELECT MAX(cong_nome) cong_nome, SUM(ent_valor) t FROM tb_entrada JOIN tb_congregacao ON idCongregacao = ent_idCongregacao
        WHERE 1=1 $ano $fE GROUP BY idCongregacao ORDER BY t DESC LIMIT 8", $pE);
      $l = array(); foreach ($r as $x) $l[] = array($x['cong_nome'], $x['t']);
      tema_ranking($l, 'dinheiro');
      tema_card_fim();
    }
    if (in_array('aniv', $extras)) {
      tema_card_ini("Aniversariantes de $mesNome", 'fa-birthday-cake', 'aniversariantes', 'Ver todos');
      tema_lista_aniversariantes(tema_q_aniversariantes($o['aniv']), 6);
      tema_card_fim();
    }
    echo '</div>';
  }
}

/* ---------------------------------------------------------------
   Painel da secretaria (Secretaria geral e Secretaria da congregação)
   $o = array('pasta','titulo','texto','idCong' => null|int, 'atalhos' => array, 'porCongregacao' => bool) */
function tema_painel_secretaria($o) {
  $idC = $o['idCong'];
  $j = "FROM tb_membro m LEFT JOIN tb_complemento c ON c.comp_idMembro = m.idMembro";
  $w = $idC ? "AND c.comp_congregacao = ?" : '';
  $p = $idC ? array((int)$idC) : array();
  $ativos = tema_valor("SELECT COUNT(DISTINCT m.idMembro) $j WHERE m.mem_status = 1 $w", $p);
  $total = tema_valor("SELECT COUNT(DISTINCT m.idMembro) $j WHERE 1=1 $w", $p);
  $aniv = tema_q_aniversariantes($idC);
  $hoje = 0; foreach ($aniv as $a) if ((int)$a['dia'] === (int)date('j')) $hoje++;
  $mesNome = tema_mes_nome(date('n'));

  tema_hero($o['titulo'], $o['texto'], array(
    array('cadastrar-membro', 'fa-user-plus', 'Cadastrar membro'),
    array('listar-membros', 'fa-users', 'Ver membros'),
    array('carta', 'fa-envelope-o', 'Emitir carta'),
    array('relatorios-novos', 'fa-bar-chart', 'Relatórios'),
  ));

  echo '<div class="tp-grid tp-g4">';
  tema_kpi('Membros ativos', tema_numero($ativos), 'fa-users', '', $total !== null ? tema_numero($total) . ' cadastrados no total' : '');
  if ($idC) {
    tema_kpi('Congregação', tema_nome_congregacao($idC), 'fa-home', '#0d9488');
  } else {
    $cong = tema_valor("SELECT COUNT(*) FROM tb_congregacao");
    tema_kpi('Congregações', tema_numero($cong), 'fa-home', '#0d9488', 'Sede e congregações');
  }
  tema_kpi("Aniversariantes de $mesNome", tema_numero(count($aniv)), 'fa-birthday-cake', '#d97706', $hoje ? "$hoje fazem aniversário hoje" : 'Nenhum hoje');
  $inat = ($ativos !== null && $total !== null) ? $total - $ativos : null;
  tema_kpi('Fora do rol ativo', tema_numero($inat), 'fa-user-times', '#64748b', 'Inativos, transferidos e outros');
  echo '</div>';

  tema_titulo('Acesso rápido', 'fa-bolt');
  tema_atalhos($o['atalhos'], $o['pasta']);

  echo '<div class="tp-grid ' . (!empty($o['porCongregacao']) ? 'tp-g3' : 'tp-g2') . '">';
  tema_card_ini("Aniversariantes de $mesNome", 'fa-birthday-cake', 'aniversariantes', 'Ver todos');
  tema_lista_aniversariantes($aniv, 7);
  tema_card_fim();
  tema_card_ini('Próximos eventos', 'fa-calendar', 'calendario', 'Calendário');
  tema_lista_eventos(tema_q_eventos($idC, 6));
  tema_card_fim();
  if (!empty($o['porCongregacao'])) {
    tema_card_ini('Membros ativos por congregação', 'fa-sitemap', file_exists($o['pasta'] . '/relatorios-novos.php') ? 'relatorios-novos?tipo=estatisticas' : '', 'Detalhes');
    tema_ranking(tema_q_membros_por_cong(8));
    tema_card_fim();
  }
  echo '</div>';
}

function tema_q_membros_por_cong($limite = 8) {
  $r = tema_linhas("SELECT MAX(g.cong_nome) cong_nome, COUNT(DISTINCT m.idMembro) t FROM tb_membro m
    JOIN tb_complemento c ON c.comp_idMembro = m.idMembro JOIN tb_congregacao g ON g.idCongregacao = c.comp_congregacao
    WHERE m.mem_status = 1 GROUP BY g.idCongregacao ORDER BY t DESC LIMIT " . (int)$limite);
  $l = array(); foreach ($r as $x) $l[] = array($x['cong_nome'], $x['t']);
  return $l;
}

/* ---------------------------------------------------------------
   Central do Pastor (administração geral — vê todos os setores) */
function tema_painel_central($nome) {
  $mesNome = tema_mes_nome(date('n'));
  $ativos = tema_valor("SELECT COUNT(*) FROM tb_membro WHERE mem_status = 1");
  $total = tema_valor("SELECT COUNT(*) FROM tb_membro");
  $cong = tema_valor("SELECT COUNT(*) FROM tb_congregacao");
  $usuarios = tema_valor("SELECT COUNT(*) FROM tb_usuario WHERE usu_status = 1");
  // mesmas regras do Fluxo de Caixa da tesouraria (operações 90 e 299 ficam de fora)
  $fE = 'AND ent_idOperacao <> 90'; $fS = 'AND sai_idOperacao <> 299';
  $eMes = tema_valor("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE MONTH(ent_data)=MONTH(CURDATE()) AND YEAR(ent_data)=YEAR(CURDATE()) $fE");
  $sMes = tema_valor("SELECT COALESCE(SUM(sai_valor),0) FROM tb_saida WHERE MONTH(sai_data)=MONTH(CURDATE()) AND YEAR(sai_data)=YEAR(CURDATE()) $fS");
  $saldo = ($eMes === null || $sMes === null) ? null : $eMes - $sMes;
  $mE = tema_valor("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE ent_idCaixa = ? AND MONTH(ent_data)=MONTH(CURDATE()) AND YEAR(ent_data)=YEAR(CURDATE())", array(TEMA_CAIXA_MISSOES));
  $mAno = tema_valor("SELECT COALESCE(SUM(ent_valor),0) FROM tb_entrada WHERE ent_idCaixa = ? AND YEAR(ent_data)=YEAR(CURDATE())", array(TEMA_CAIXA_MISSOES));
  $aniv = tema_q_aniversariantes(null);

  tema_hero(tema_saudacao() . ', ' . tema_primeiro_nome($nome), 'Este é o resumo de toda a igreja hoje. Escolha um setor abaixo ou use os atalhos.', array(
    array('cadastrar-membro', 'fa-user-plus', 'Cadastrar membro'),
    array('cadastrar-entrada', 'fa-plus-circle', 'Nova entrada'),
    array('cadastrar-saida', 'fa-minus-circle', 'Nova saída'),
    array('relatorios-novos', 'fa-bar-chart', 'Relatórios'),
  ));

  echo '<div class="tp-grid tp-g4">';
  tema_kpi('Membros ativos', tema_numero($ativos), 'fa-users', '#2563eb', $total !== null ? tema_numero($total) . ' cadastrados' : '');
  tema_kpi("Entradas de $mesNome", tema_dinheiro($eMes), 'fa-arrow-circle-down', '#059669');
  tema_kpi("Saídas de $mesNome", tema_dinheiro($sMes), 'fa-arrow-circle-up', '#e11d48');
  tema_kpi('Saldo do mês', tema_dinheiro($saldo), 'fa-balance-scale', $saldo !== null && $saldo < 0 ? '#dc2626' : '#7c3aed',
           $saldo === null ? '' : ($saldo >= 0 ? 'Mês positivo' : 'Mês negativo'), $saldo !== null && $saldo < 0 ? 'neg' : 'pos');
  echo '</div>';

  tema_titulo('Setores da igreja', 'fa-th-large');
  echo '<div class="tp-setores">';
  tema_setor('Secretaria', 'Membros, cartas e documentos', 'fa-id-card-o', '#2563eb', '#0ea5e9', 'listar-membros',
    array(array(tema_numero($ativos), 'membros ativos'), array(tema_numero(count($aniv)), "aniversariantes em $mesNome")),
    array(array('cadastrar-membro', 'fa-user-plus', 'Cadastrar'), array('listar-membros', 'fa-users', 'Membros'), array('carta', 'fa-envelope-o', 'Cartas'),
          array('carteirinhas', 'fa-id-card-o', 'Carteirinhas'), array('batismo', 'fa-tint', 'Batismo')));
  tema_setor('Tesouraria', 'Entradas, saídas e caixas', 'fa-money', '#059669', '#10b981', 'fluxo-caixa',
    array(array(tema_dinheiro($eMes), "entradas em $mesNome"), array(tema_dinheiro($sMes), "saídas em $mesNome")),
    array(array('cadastrar-entrada', 'fa-plus', 'Entrada'), array('cadastrar-saida', 'fa-minus', 'Saída'), array('fluxo-caixa', 'fa-exchange', 'Fluxo'),
          array('demonstrativo', 'fa-file-pdf-o', 'Demonstrativo'), array('folha-pagamento', 'fa-money', 'Folha'), array('listar-recibos', 'fa-files-o', 'Recibos')));
  tema_setor('Missões', 'Caixa e campanhas missionárias', 'fa-globe', '#ea580c', '#f59e0b', '../missoes/index',
    array(array(tema_dinheiro($mE), "ofertas em $mesNome"), array(tema_dinheiro($mAno), 'no ano de ' . date('Y'))),
    array(array('../missoes/index', 'fa-th-large', 'Abrir painel'), array('../missoes/cadastrar-entrada', 'fa-plus', 'Entrada'),
          array('../missoes/listar-entradas', 'fa-list-ul', 'Entradas'), array('../missoes/fluxo-caixa', 'fa-exchange', 'Fluxo')));
  tema_setor('Administração', 'Usuários, congregações e cadastros', 'fa-cogs', '#4f46e5', '#7c3aed', 'listar-usuarios',
    array(array(tema_numero($usuarios), 'usuários ativos'), array(tema_numero($cong), 'congregações')),
    array(array('listar-usuarios', 'fa-user-secret', 'Usuários'), array('listar-congregacoes', 'fa-home', 'Congregações'),
          array('gerenciar-codigos', 'fa-barcode', 'Códigos e categorias'), array('log-logins', 'fa-history', 'Acessos')));
  tema_setor('Escola Dominical', 'Classes, chamada e relatórios', 'fa-book', '#9333ea', '#c026d3', TEMA_URL_EBD,
    null, array(array(TEMA_URL_EBD, 'fa-external-link', 'Abrir sistema da EBD')), 'A EBD tem sistema próprio. Este atalho abre o sistema de chamada em uma nova aba.');
  require_once __DIR__ . '/departamentos.php';
  dep_instalar();
  $deps = dep_lista(true);
  $qtdMemDep = 0; foreach ($deps as $d) $qtdMemDep += (int)$d['qtd'];
  $linksDep = array();
  foreach (array_slice($deps, 0, 5) as $d) $linksDep[] = array('../departamento/index?dep=' . $d['idDepartamento'], $d['dep_icone'], $d['dep_nome']);
  $linksDep[] = array('departamentos', 'fa-cog', 'Gerenciar');
  tema_setor('Departamentos', 'Jovens, irmãs, crianças e outros', 'fa-users', '#db2777', '#f43f5e', 'departamentos',
    array(array(tema_numero(count($deps)), 'departamentos ativos'), array(tema_numero($qtdMemDep), 'membros nos departamentos')),
    $linksDep, $deps ? '' : 'Crie os departamentos e o login de cada líder. Cada líder vê só o seu departamento.');
  echo '</div>';

  echo '<div class="tp-grid tp-g21">';
  tema_card_ini('Entradas e saídas — últimos 12 meses', 'fa-bar-chart', 'fluxo-caixa', 'Ver fluxo');
  tema_grafico(tema_serie_12m($fE, array(), $fS, array()));
  tema_card_fim();
  tema_card_ini("Aniversariantes de $mesNome", 'fa-birthday-cake', 'telao-config', 'Telão');
  tema_lista_aniversariantes($aniv, 7);
  tema_card_fim();
  echo '</div>';

  echo '<div class="tp-grid tp-g3">';
  tema_card_ini('Membros ativos por congregação', 'fa-sitemap', 'relatorios-novos?tipo=estatisticas', 'Detalhes');
  tema_ranking(tema_q_membros_por_cong(8));
  tema_card_fim();
  tema_card_ini('Últimos lançamentos', 'fa-clock-o', 'listar-entradas', 'Ver todos');
  tema_lista_lancamentos(tema_q_lancamentos('', array(), '', array(), 6));
  tema_card_fim();
  tema_card_ini('Próximos eventos', 'fa-calendar', 'calendario', 'Calendário');
  tema_lista_eventos(tema_q_eventos(null, 6));
  tema_card_fim();
  echo '</div>';
}

function tema_setor($nome, $sub, $icone, $c1, $c2, $link, $nums, $links, $texto = '', $tag = '') {
  $ext = strpos($link, '://') !== false;
  echo '<div class="tp-setor' . ($tag ? ' breve' : '') . '" style="--tom:' . $c1 . ';--tom2:' . $c2 . '">';
  echo '<' . ($link ? 'a href="' . tema_h($link) . '"' . ($ext ? ' target="_blank" rel="noopener"' : '') : 'div') . ' class="tp-setor-top">';
  if ($tag) echo '<span class="tp-tag">' . tema_h($tag) . '</span>';
  echo '<span class="tp-ic"><i class="fa ' . $icone . '"></i></span><span><strong>' . tema_h($nome) . '</strong><small>' . tema_h($sub) . '</small></span>';
  echo $link ? '</a>' : '</div>';
  if ($nums) {
    echo '<div class="tp-setor-num">';
    foreach ($nums as $n) echo '<div><b>' . tema_h($n[0]) . '</b><span>' . tema_h($n[1]) . '</span></div>';
    echo '</div>';
  }
  if ($texto) echo '<div class="tp-setor-txt">' . tema_h($texto) . '</div>';
  if ($links) {
    echo '<div class="tp-setor-links"' . ($texto ? ' style="padding-top:0"' : '') . '>';
    foreach ($links as $l) {
      $e = strpos($l[0], '://') !== false;
      echo '<a href="' . tema_h($l[0]) . '"' . ($e ? ' target="_blank" rel="noopener"' : '') . '><i class="fa ' . $l[1] . '"></i> ' . tema_h($l[2]) . '</a>';
    }
    echo '</div>';
  }
  echo '</div>';
}
