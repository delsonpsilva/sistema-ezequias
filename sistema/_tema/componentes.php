<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Tema novo — peças visuais dos painéis (cartões, atalhos, gráfico, listas).
if (defined('TEMA_COMP_OK')) return;
define('TEMA_COMP_OK', 1);
require_once __DIR__ . '/dados.php';

// Início e fim da página no mesmo esqueleto do sistema antigo (AdminLTE)
function tema_inicio($titulo) {
  ?><!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title><?= tema_h($titulo) ?> · @@SIGLA@@</title>
  <meta content="width=device-width, initial-scale=1" name="viewport">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="shortcut icon" href="../img/favicon.png">
  <script src="../js/jquery.min.js"></script>
</head>
<body class="hold-transition skin-red sidebar-mini tema-novo">
  <div class="wrapper">
<?php
}

function tema_fim() {
  ?>
  </div>
  <script src="../js/bootstrap.min.js"></script>
  <script src="../js/jquery.slimscroll.min.js"></script>
  <script src="../js/fastclick.js"></script>
  <script src="../js/adminlte.min.js"></script>
</body>
</html>
<?php
}

function tema_hero($titulo, $texto, $acoes = array()) {
  ?>
  <div class="tp-hero">
    <div class="tp-data"><i class="fa fa-calendar-o"></i> <?= tema_h(tema_data_extenso()) ?></div>
    <h1><?= tema_h($titulo) ?></h1>
    <p><?= tema_h($texto) ?></p>
    <?php if ($acoes) { ?>
    <div class="tp-hero-acoes">
      <?php foreach ($acoes as $i => $a) { ?>
        <a class="tp-hbtn<?= $i === 0 ? ' claro' : '' ?>" href="<?= tema_h($a[0]) ?>"><i class="fa <?= $a[1] ?>"></i> <?= tema_h($a[2]) ?></a>
      <?php } ?>
    </div>
    <?php } ?>
  </div>
  <?php
}

// $tom = cor do cartão; $classeNota = 'pos' | 'neg' | ''
function tema_kpi($rotulo, $valor, $icone, $tom = '', $nota = '', $classeNota = '') {
  ?>
  <div class="tp-kpi"<?= $tom ? ' style="--tom:' . $tom . '"' : '' ?>>
    <div class="tp-ic"><i class="fa <?= $icone ?>"></i></div>
    <div style="min-width:0">
      <p class="tp-lbl"><?= tema_h($rotulo) ?></p>
      <div class="tp-val"><?= tema_h($valor) ?></div>
      <?php if ($nota !== '') { ?><div class="tp-nota <?= $classeNota ?>"><?= tema_h($nota) ?></div><?php } ?>
    </div>
  </div>
  <?php
}

// $itens = array(array(link, icone, título, descrição, cor?))
function tema_atalhos($itens, $pasta) {
  echo '<div class="tp-atalhos">';
  foreach ($itens as $a) {
    $arq = $a[0];
    if (strpos($arq, '://') === false && strpos($arq, '../') !== 0 && !file_exists($pasta . '/' . strtok($arq, '?') . '.php')) continue;
    ?>
    <a class="tp-at" href="<?= tema_h($arq) ?>"<?= !empty($a[4]) ? ' style="--tom:' . $a[4] . '"' : '' ?>>
      <span class="tp-ic"><i class="fa <?= $a[1] ?>"></i></span>
      <span><strong><?= tema_h($a[2]) ?></strong><small><?= tema_h($a[3]) ?></small></span>
    </a>
    <?php
  }
  echo '</div>';
}

function tema_titulo($texto, $icone, $link = '', $linkTexto = '') {
  echo '<div class="tp-titulo"><h2><i class="fa ' . $icone . '"></i> ' . tema_h($texto) . '</h2>';
  if ($link) echo '<a href="' . tema_h($link) . '">' . tema_h($linkTexto) . ' <i class="fa fa-angle-right"></i></a>';
  echo '</div>';
}

function tema_card_ini($titulo, $icone, $link = '', $linkTexto = '') {
  echo '<div class="tp-card"><div class="tp-card-h"><h3><i class="fa ' . $icone . '"></i> ' . tema_h($titulo) . '</h3>';
  if ($link) echo '<a href="' . tema_h($link) . '">' . tema_h($linkTexto) . ' <i class="fa fa-angle-right"></i></a>';
  echo '</div><div class="tp-card-b">';
}
function tema_card_fim() { echo '</div></div>'; }

function tema_vazio($texto, $icone = 'fa-inbox') {
  echo '<div class="tp-vazio"><i class="fa ' . $icone . '"></i>' . tema_h($texto) . '</div>';
}

// Gráfico de barras: entradas x saídas por mês
function tema_grafico($serie) {
  $max = 0;
  foreach ($serie as $p) $max = max($max, $p['e'], $p['s']);
  if ($max <= 0) { tema_vazio('Ainda não há lançamentos nos últimos 12 meses.', 'fa-bar-chart'); return; }
  echo '<div class="tp-leg" style="margin-bottom:6px"><span><i style="background:#10b981"></i>Entradas</span><span><i style="background:#f43f5e"></i>Saídas</span></div>';
  echo '<div class="tp-graf">';
  foreach ($serie as $p) {
    $he = max(1, round($p['e'] / $max * 100, 1));
    $hs = max(1, round($p['s'] / $max * 100, 1));
    $t = ucfirst($p['mes']) . '/' . $p['ano'];
    echo '<div class="col"><div class="barras">'
       . '<div class="b e" style="height:' . $he . '%" title="' . tema_h($t . ' — entradas: ' . tema_dinheiro($p['e'])) . '"></div>'
       . '<div class="b s" style="height:' . $hs . '%" title="' . tema_h($t . ' — saídas: ' . tema_dinheiro($p['s'])) . '"></div>'
       . '</div></div>';
  }
  echo '</div><div class="tp-graf-x">';
  foreach ($serie as $p) echo '<span>' . tema_h($p['mes']) . '</span>';
  echo '</div>';
}

// Foto do membro (caminho salvo no banco é relativo à raiz do sistema)
function tema_foto_membro($foto) {
  if (!$foto || stripos($foto, 'default') !== false) return '';
  if (preg_match('#^(https?:)?/#', $foto)) return $foto;
  return '../' . ltrim($foto, './');
}

function tema_lista_aniversariantes($linhas, $limite = 8) {
  if (!$linhas) { tema_vazio('Nenhum aniversariante neste mês.', 'fa-birthday-cake'); return; }
  echo '<ul class="tp-lista">';
  $hoje = (int)date('j');
  foreach (array_slice($linhas, 0, $limite) as $r) {
    $dia = (int)$r['dia'];
    $f = tema_foto_membro($r['mem_foto'] ?? '');
    echo '<li><span class="tp-dia">' . str_pad($dia, 2, '0', STR_PAD_LEFT) . '<small>' . tema_mes_nome(date('n'), true) . '</small></span>';
    echo '<span class="tp-av">' . ($f ? '<img src="' . tema_h($f) . '" alt="" onerror="this.remove()">' : tema_h(tema_iniciais($r['mem_nome']))) . '</span>';
    echo '<span class="tp-meio"><strong>' . tema_h(mb_convert_case(mb_strtolower($r['mem_nome'], 'UTF-8'), MB_CASE_TITLE, 'UTF-8'));
    if ($dia === $hoje) echo ' <span class="tp-hoje">hoje</span>';
    echo '</strong><small>' . tema_h($r['cong_nome'] ?? '') . '</small></span></li>';
  }
  echo '</ul>';
  if (count($linhas) > $limite) echo '<div style="text-align:center;margin-top:8px;font-size:12.5px;color:var(--texto3)">e mais ' . (count($linhas) - $limite) . ' neste mês</div>';
}

function tema_lista_eventos($linhas) {
  if (!$linhas) { tema_vazio('Nenhum evento marcado para os próximos dias.', 'fa-calendar'); return; }
  echo '<ul class="tp-lista">';
  foreach ($linhas as $r) {
    $t = strtotime($r['evt_data']);
    echo '<li><span class="tp-dia">' . date('d', $t) . '<small>' . tema_mes_nome(date('n', $t), true) . '</small></span>';
    echo '<span class="tp-meio"><strong>' . tema_h(strip_tags(html_entity_decode($r['evt_titulo'] ?? '', ENT_QUOTES, 'UTF-8'))) . '</strong>';
    $sub = array();
    if (!empty($r['evt_hora']) && $r['evt_hora'] !== '00:00:00') $sub[] = substr($r['evt_hora'], 0, 5);
    if (!empty($r['cong_nome'])) $sub[] = $r['cong_nome'];
    echo '<small>' . tema_h(implode(' · ', $sub)) . '</small></span></li>';
  }
  echo '</ul>';
}

// $linhas: tipo ('e'|'s'), nome, valor, data, descricao
function tema_lista_lancamentos($linhas) {
  if (!$linhas) { tema_vazio('Nenhum lançamento ainda.', 'fa-exchange'); return; }
  echo '<ul class="tp-lista">';
  foreach ($linhas as $r) {
    $e = $r['tipo'] === 'e';
    echo '<li><span class="tp-av" style="' . ($e ? 'color:#059669;background:#ecfdf5' : 'color:#e11d48;background:#fff1f2') . '"><i class="fa ' . ($e ? 'fa-arrow-down' : 'fa-arrow-up') . '"></i></span>';
    $nome = trim((string)$r['nome']) !== '' ? $r['nome'] : ($r['descricao'] ?: ($e ? 'Entrada' : 'Saída'));
    echo '<span class="tp-meio"><strong>' . tema_h($nome) . '</strong><small>' . tema_h(date(date('Y', strtotime($r['data'])) == date('Y') ? 'd/m' : 'd/m/Y', strtotime($r['data'])) . ($r['descricao'] ? ' · ' . $r['descricao'] : '')) . '</small></span>';
    echo '<span class="tp-dir ' . ($e ? 'pos' : 'neg') . '">' . ($e ? '+ ' : '− ') . tema_h(tema_dinheiro($r['valor'])) . '</span></li>';
  }
  echo '</ul>';
}

// Ranking com barras horizontais: $linhas = array(array(rotulo, valor))
function tema_ranking($linhas, $formato = 'numero') {
  if (!$linhas) { tema_vazio('Sem dados para mostrar.'); return; }
  $max = 0; foreach ($linhas as $l) $max = max($max, (float)$l[1]);
  echo '<ul class="tp-lista tp-rank">';
  foreach ($linhas as $l) {
    $p = $max > 0 ? round($l[1] / $max * 100) : 0;
    $v = $formato === 'dinheiro' ? tema_dinheiro($l[1]) : tema_numero($l[1]);
    echo '<li><div class="tp-rl"><span>' . tema_h($l[0]) . '</span><span>' . tema_h($v) . '</span></div><div class="tp-trilho"><i style="width:' . $p . '%"></i></div></li>';
  }
  echo '</ul>';
}

// ---------- Consultas prontas usadas por vários painéis ----------

// Aniversariantes do mês (ativos). $idCong = null para todas as congregações
function tema_q_aniversariantes($idCong = null) {
  $w = $idCong ? 'AND c.comp_congregacao = ?' : '';
  $p = $idCong ? array((int)$idCong) : array();
  return tema_linhas("SELECT m.idMembro, MAX(m.mem_nome) mem_nome, MAX(m.mem_foto) mem_foto, MAX(DAY(m.mem_nascimento)) dia, MAX(g.cong_nome) cong_nome
    FROM tb_membro m LEFT JOIN tb_complemento c ON c.comp_idMembro = m.idMembro
    LEFT JOIN tb_congregacao g ON g.idCongregacao = c.comp_congregacao
    WHERE m.mem_status = 1 AND MONTH(m.mem_nascimento) = MONTH(CURDATE()) $w
    GROUP BY m.idMembro ORDER BY dia, mem_nome", $p);
}

// Próximos eventos do calendário (30 dias)
function tema_q_eventos($idCong = null, $limite = 5) {
  $w = $idCong ? 'AND (e.evt_idCongregacao = ? OR e.evt_idCongregacao IS NULL OR e.evt_idCongregacao = 0)' : '';
  $p = $idCong ? array((int)$idCong) : array();
  return tema_linhas("SELECT e.evt_titulo, e.evt_data, e.evt_hora, g.cong_nome FROM tb_evento e
    LEFT JOIN tb_congregacao g ON g.idCongregacao = e.evt_idCongregacao
    WHERE DATE(e.evt_data) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) $w
    ORDER BY e.evt_data LIMIT " . (int)$limite, $p);
}

// Últimos lançamentos (entradas e saídas misturados)
function tema_q_lancamentos($filtroE, $pE, $filtroS, $pS, $limite = 7) {
  $e = tema_linhas("SELECT 'e' tipo, ent_nomeContribuinte nome, ent_valor valor, ent_data data, (SELECT codE_descricao FROM tb_codigo_entrada WHERE codE_numero = ent_idOperacao LIMIT 1) descricao, idEntrada id
    FROM tb_entrada WHERE 1=1 $filtroE ORDER BY ent_data DESC, idEntrada DESC LIMIT " . (int)$limite, $pE);
  $s = tema_linhas("SELECT 's' tipo, sai_nomeRecebedor nome, sai_valor valor, sai_data data, (SELECT codS_descricao FROM tb_codigo_saida WHERE codS_numero = sai_idOperacao LIMIT 1) descricao, idSaida id
    FROM tb_saida WHERE 1=1 $filtroS ORDER BY sai_data DESC, idSaida DESC LIMIT " . (int)$limite, $pS);
  $t = array_merge($e, $s);
  usort($t, function ($a, $b) { return strcmp($b['data'], $a['data']); });
  return array_slice($t, 0, $limite);
}
