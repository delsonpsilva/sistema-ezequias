<?php
// Tela "Auditoria do Membro" — aberta por admin/auditoria-membro.php. Só nível 1.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
if (function_exists('verifica')) verifica();
if (!isset($_SESSION['nivelUsuario']) || (int)$_SESSION['nivelUsuario'] !== 1) { header('Location: index'); exit; }
@include_once __DIR__ . '/../bd/ManipulaDados.php';
require_once __DIR__ . '/base.php';

/* ------------------------- busca (ajax) ------------------------- */
if (isset($_GET['acao']) && $_GET['acao'] === 'buscar') {
  header('Content-Type: application/json; charset=utf-8');
  $q = trim((string)(isset($_GET['q']) ? $_GET['q'] : ''));
  $dig = preg_replace('/\D/', '', $q);
  if (mb_strlen($q) < 2) { echo '[]'; exit; }
  $r = au_q("SELECT m.idMembro AS id, TRIM(m.mem_nome) AS nome, TRIM(c.cong_nome) AS cong
             FROM tb_membro m LEFT JOIN tb_complemento p ON p.comp_idMembro = m.idMembro LEFT JOIN tb_congregacao c ON c.idCongregacao = p.comp_congregacao
             WHERE m.mem_nome LIKE ? " . ($dig !== '' ? " OR m.idMembro = ? OR REPLACE(REPLACE(REPLACE(m.mem_cpf,'.',''),'-',''),' ','') LIKE ?" : '') . "
             ORDER BY m.mem_nome LIMIT 15",
             $dig !== '' ? array('%' . $q . '%', (int)$dig, '%' . $dig . '%') : array('%' . $q . '%'));
  echo json_encode($r ?: array());
  exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$m = $id > 0 ? au_1("SELECT * FROM tb_membro WHERE idMembro = ?", array($id)) : null;

if ($m) {
  $uid = (int)$_SESSION['idUsuario'];
  $ip = isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]) : (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
  au_q("INSERT INTO tb_auditoria_log (au_idUsuario, au_nomeUsuario, au_idMembro, au_quando, au_ip) VALUES (?,?,?,?,?)",
       array($uid, isset($_SESSION['nomeUsuario']) ? $_SESSION['nomeUsuario'] : '', $id, date('Y-m-d H:i:s'), mb_substr($ip, 0, 45)));

  $nome = trim($m['mem_nome']);
  $nomeN = au_norm($nome);
  $comp = au_1("SELECT * FROM tb_complemento WHERE comp_idMembro = ? LIMIT 1", array($id));
  $end = au_1("SELECT * FROM tb_endereco WHERE end_idMembro = ? LIMIT 1", array($id));
  $cong = $comp ? au_1("SELECT TRIM(cong_nome) AS cong_nome FROM tb_congregacao WHERE idCongregacao = ?", array((int)$comp['comp_congregacao'])) : null;
  $status = au_1("SELECT status_valor FROM tb_status WHERE idStatus = ?", array($m['mem_status']));
  $statusTxt = $status ? $status['status_valor'] : (string)$m['mem_status'];
  $cadPor = !empty($m['mem_idUsuario']) ? au_1("SELECT usu_nome FROM tb_usuario WHERE idUsuario = ?", array((int)$m['mem_idUsuario'])) : null;
  $dirige = au_q("SELECT TRIM(cong_nome) AS cong_nome FROM tb_congregacao WHERE cong_idResponsavel = ?", array($id));
  $cargos = au_q("SELECT * FROM tb_cargo WHERE cargo_idMembro = ? ORDER BY cargo_tipo, idCargo", array($id));
  $deps = au_q("SELECT d.dep_nome, dm.dm_funcao, dm.dm_create_time FROM tb_departamento_membro dm INNER JOIN tb_departamento d ON d.idDepartamento = dm.dm_idDepartamento WHERE dm.dm_idMembro = ?", array($id));
  $cartas = au_q("SELECT c.*, u.usu_nome FROM tb_carta c LEFT JOIN tb_usuario u ON u.idUsuario = c.carta_idUsuario WHERE c.carta_idMembro = ? ORDER BY c.idCartaGerada DESC", array($id));
  $ocorr = au_q("SELECT o.*, u.usu_nome FROM tb_ocorrencia o LEFT JOIN tb_usuario u ON u.idUsuario = o.oc_idUsuario WHERE o.oc_idMembro = ? ORDER BY o.oc_data DESC, o.idOcorrencia DESC", array($id));
  $creds = au_q("SELECT * FROM tb_credencial WHERE cred_idMembro = ? ORDER BY idCredencialGerada DESC", array($id));
  $qrs = au_1("SELECT COUNT(*) AS n, MAX(log_create_time) AS ult FROM tb_log_carteirinha WHERE log_idMembro = ?", array($id));
  $folha = au_q("SELECT * FROM tb_folha_pagamento WHERE fp_idMembro = ?", array($id));

  // Apresentação infantil (por nome) e filhos apresentados (como pai/mãe)
  $apres = array(); $filhosApr = array();
  $todasApr = au_q("SELECT a.*, TRIM(c.cong_nome) AS cong_nome FROM tb_apresentacao_infantil a LEFT JOIN tb_congregacao c ON c.idCongregacao = a.apr_cong");
  foreach ((array)$todasApr as $a) {
    if (au_norm($a['apr_nome']) === $nomeN) $apres[] = $a;
    elseif (au_norm($a['apr_pai']) === $nomeN || au_norm($a['apr_mae']) === $nomeN) $filhosApr[] = $a;
  }
  $candBat = array();
  foreach ((array)au_q("SELECT * FROM tb_batismo") as $b) if (au_norm($b['mem_nome']) === $nomeN) $candBat[] = $b;

  // Cônjuge cadastrado?
  $conjuge = null;
  if ($comp && !au_vazio($comp['comp_conjuge'])) {
    $conjuge = au_1("SELECT idMembro FROM tb_membro WHERE TRIM(mem_nome) = ? AND idMembro <> ? LIMIT 1", array(trim($comp['comp_conjuge']), $id));
  }

  // Contribuições: pelo código do membro; e lançamentos "sem código" (código 0/1) com o nome exatamente igual
  $pend = array();
  $ents = au_q("SELECT e.idEntrada, e.ent_valor, e.ent_data, e.ent_idCaixa, e.ent_idOperacao, e.ent_idMembro, e.ent_nomeContribuinte,
                  (SELECT codE_descricao FROM tb_codigo_entrada WHERE codE_numero = e.ent_idOperacao LIMIT 1) AS operacao,
                  (SELECT caixa_nome FROM tb_tipo_caixa WHERE idCaixa = e.ent_idCaixa LIMIT 1) AS caixa,
                  (SELECT TRIM(cong_nome) FROM tb_congregacao WHERE idCongregacao = e.ent_idCongregacao LIMIT 1) AS cong
                FROM tb_entrada e
                WHERE (e.ent_idMembro = ? AND ? > 1) OR (e.ent_idMembro IN (0, 1) AND TRIM(e.ent_nomeContribuinte) = ?)
                ORDER BY e.ent_data DESC, e.idEntrada DESC", array($id, $id, $nome));
  $cxM = au_caixa_missoes();
  $grade = array('diz' => array(), 'mis' => array());
  $tot = array('diz' => 0, 'mis' => 0, 'out' => 0);
  $porAno = array(); $outras = array(); $semCodigo = 0; $ultDiz = null; $ultMis = null;
  foreach ((array)$ents as $e) {
    $t = au_eh_dizimo($e['operacao']) && (int)$e['ent_idCaixa'] !== $cxM ? 'diz' : ((int)$e['ent_idCaixa'] === $cxM ? 'mis' : 'out');
    $ano = (int)substr($e['ent_data'], 0, 4); $mes = (int)substr($e['ent_data'], 5, 2);
    $v = (float)$e['ent_valor'];
    $tot[$t] += $v;
    if (!isset($porAno[$ano])) $porAno[$ano] = array('diz' => 0, 'mis' => 0, 'out' => 0);
    $porAno[$ano][$t] += $v;
    if ($t === 'out') { $k = $e['operacao'] ?: ('Código ' . $e['ent_idOperacao']); $k .= ' · ' . ($e['caixa'] ?: 'caixa ' . $e['ent_idCaixa']); $outras[$k] = (isset($outras[$k]) ? $outras[$k] : 0) + $v; }
    else { if (!isset($grade[$t][$ano][$mes])) $grade[$t][$ano][$mes] = 0; $grade[$t][$ano][$mes] += $v; }
    if ($t === 'diz' && !$ultDiz) $ultDiz = $e['ent_data'];
    if ($t === 'mis' && !$ultMis) $ultMis = $e['ent_data'];
    if ((int)$e['ent_idMembro'] !== $id) $semCodigo++;
  }
  krsort($porAno);
  // Regularidade nos últimos 12 meses
  $reg = array('diz' => 0, 'mis' => 0);
  $d = new DateTime('first day of this month');
  $ult12 = array();
  for ($i = 0; $i < 12; $i++) { $ult12[] = array((int)$d->format('Y'), (int)$d->format('n')); $d->modify('-1 month'); }
  foreach (array('diz', 'mis') as $t) foreach ($ult12 as $am) if (!empty($grade[$t][$am[0]][$am[1]])) $reg[$t]++;
  function au_classe($n) {
    if ($n >= 10) return array('ok', 'Fiel (' . $n . ' de 12 meses)');
    if ($n >= 6) return array('amarelo', 'Regular (' . $n . ' de 12 meses)');
    if ($n >= 1) return array('laranja', 'Esporádico (' . $n . ' de 12 meses)');
    return array('cinza', 'Nenhum nos últimos 12 meses');
  }

  // Ocorrências que falam de chegada por carta / transferência
  $chegada = array();
  foreach ((array)$ocorr as $o) {
    $txt = au_norm($o['oc_titulo'] . ' ' . strip_tags((string)$o['oc_descricao']));
    if (preg_match('/RECEBID|VEIO|VINDO|TRANSFER|ADMITID|ADMISSAO|PROCEDENTE|ORIUND/', $txt) && preg_match('/CARTA|TRANSFER|MUDANCA/', $txt)) $chegada[] = $o;
  }

  // Qualidade do cadastro
  $falta = array();
  if (au_vazio($m['mem_cpf'])) $falta[] = 'CPF';
  if (!au_data_iso($m['mem_nascimento'])) $falta[] = 'Data de nascimento';
  if (au_vazio($m['mem_telefone'])) $falta[] = 'Telefone';
  if (au_vazio($m['mem_foto']) || stripos($m['mem_foto'], 'default') !== false) $falta[] = 'Foto';
  if (!$end || au_vazio($end['end_logradouro'])) $falta[] = 'Endereço';
  if (!$comp) $falta[] = 'Ficha complementar inteira';
  else {
    if (au_vazio($comp['comp_dataBatismo'])) $falta[] = 'Data do batismo';
    if (au_vazio($comp['comp_dataConversao'])) $falta[] = 'Data da conversão';
    if (au_vazio($comp['comp_dataAdmissao'])) $falta[] = 'Data de admissão';
    if (au_vazio($comp['comp_estadoCivil'])) $falta[] = 'Estado civil';
  }
  $histAud = au_q("SELECT au_nomeUsuario, au_quando FROM tb_auditoria_log WHERE au_idMembro = ? ORDER BY idLog DESC LIMIT 6", array($id));
  if (!function_exists('tema_foto_membro')) @include_once __DIR__ . '/../_tema/componentes.php';
  $auFoto = au_foto($m['mem_foto']);
}

function au_secao($titulo, $icone, $id = '') { echo '<div class="au-card"' . ($id ? ' id="' . $id . '"' : '') . '><h3><i class="fa ' . $icone . '"></i> ' . au_h($titulo) . '</h3>'; }
function au_fim() { echo '</div>'; }
function au_nada($txt) { echo '<p class="au-nada">' . au_h($txt) . '</p>'; }
function au_indisp() { echo '<p class="au-nada">Informação indisponível neste sistema.</p>'; }
function au_linha($rot, $val) { if (!au_vazio($val)) echo '<div class="au-l"><span>' . au_h($rot) . '</span><b>' . au_h($val) . '</b></div>'; }
function au_grade($titulo, $g, $anos) {
  if (!$g) return;
  echo '<div class="table-responsive"><table class="au-grade"><thead><tr><th>' . au_h($titulo) . '</th>';
  for ($i = 1; $i <= 12; $i++) echo '<th>' . au_mes($i) . '</th>';
  echo '<th>Total</th><th>Meses</th></tr></thead><tbody>';
  foreach ($anos as $a) {
    if (empty($g[$a])) continue;
    $t = 0; $n = 0;
    echo '<tr><th>' . $a . '</th>';
    for ($i = 1; $i <= 12; $i++) {
      $v = isset($g[$a][$i]) ? $g[$a][$i] : 0;
      if ($v > 0) { $t += $v; $n++; }
      echo '<td class="' . ($v > 0 ? 'on' : '') . '">' . ($v > 0 ? number_format($v, 2, ',', '.') : '·') . '</td>';
    }
    echo '<td class="t">' . number_format($t, 2, ',', '.') . '</td><td class="t">' . $n . '</td></tr>';
  }
  echo '</tbody></table></div>';
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title><?= $m ? au_h($nome) . ' · ' : '' ?>Auditoria do Membro - @@IGREJA_NOME_CURTO@@</title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <meta name="robots" content="noindex, nofollow">
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <link rel="stylesheet" href="../fa/css/font-awesome.min.css">
  <link rel="stylesheet" href="../css/AdminLTE.min.css">
  <link rel="stylesheet" href="../css/skin-red.css">
  <link rel="stylesheet" href="../css/style.css">
  <link rel="shortcut icon" href="../img/favicon.png">
  <script src="../js/jquery.min.js"></script>
  <script src="../js/bootstrap.min.js"></script>
  <style>
    .au{max-width:1150px}
    .au-busca{position:relative;max-width:640px}
    .au-busca input{width:100%;padding:13px 14px 13px 42px;border:1px solid #cbd5e1;border-radius:12px;font-size:16px;background:#fff}
    .au-busca .fa-search{position:absolute;left:15px;top:16px;color:#94a3b8}
    .au-busca ul{position:absolute;left:0;right:0;top:100%;z-index:50;background:#fff;border:1px solid #cbd5e1;border-radius:12px;margin:4px 0 0;padding:4px 0;list-style:none;max-height:340px;overflow:auto;box-shadow:0 10px 25px rgba(0,0,0,.12)}
    .au-busca li a{display:flex;justify-content:space-between;gap:10px;padding:10px 14px;color:#0f172a;text-decoration:none}
    .au-busca li a:hover,.au-busca li.on a{background:#f1f5f9}
    .au-busca li small{color:#64748b}
    .au-topo{display:flex;gap:18px;align-items:center;flex-wrap:wrap;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;border-radius:16px;padding:20px;margin:16px 0}
    .au-foto{width:92px;height:92px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,.6);background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:700}
    .au-semfoto{flex-direction:column;font-size:12px;font-weight:600;text-align:center;line-height:1.1}
    .au-semfoto:before{content:"\f007";font-family:FontAwesome;font-size:34px;font-weight:400;margin-bottom:2px}
    .au-topo h2{margin:0;font-size:22px;font-weight:800}
    .au-topo .sub{opacity:.9;margin-top:4px}
    .au-topo .acoes{margin-left:auto;display:flex;gap:8px;flex-wrap:wrap}
    .au-topo .acoes a,.au-topo .acoes button{background:rgba(255,255,255,.18);color:#fff;border:0;border-radius:9px;padding:8px 12px;font-weight:600;text-decoration:none;cursor:pointer}
    .au-chips{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px}
    .au-chip{background:#fff;border-radius:12px;padding:10px 14px;box-shadow:0 1px 3px rgba(15,23,42,.08);border-left:4px solid #94a3b8;min-width:170px;flex:1}
    .au-chip small{display:block;color:#64748b;font-size:12px;text-transform:uppercase;letter-spacing:.04em}
    .au-chip b{font-size:15px}
    .au-chip.ok{border-color:#16a34a}.au-chip.amarelo{border-color:#eab308}.au-chip.laranja{border-color:#f97316}.au-chip.erro{border-color:#dc2626}.au-chip.azul{border-color:#2563eb}
    .au-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
    .au-card{background:#fff;border-radius:14px;padding:16px 18px;margin-bottom:16px;box-shadow:0 1px 3px rgba(15,23,42,.08);border:1px solid #eef0f6;break-inside:avoid}
    .au-card h3{margin:0 0 12px;font-size:16px;font-weight:700;color:#1e293b}
    .au-card h3 .fa{color:#6d4aff;width:20px}
    .au-l{display:flex;justify-content:space-between;gap:12px;padding:6px 0;border-bottom:1px dashed #eef0f6;font-size:14px}
    .au-l span{color:#64748b}.au-l b{text-align:right;font-weight:600}
    .au-nada{color:#94a3b8;font-style:italic;margin:4px 0}
    .au-tab{width:100%;border-collapse:collapse;font-size:13.5px}
    .au-tab th{background:#f8fafc;color:#475569;font-weight:600;text-align:left}
    .au-tab th,.au-tab td{padding:7px 8px;border-bottom:1px solid #eef0f6;vertical-align:top}
    .au-tab .v{text-align:right;white-space:nowrap}
    .au-grade{width:100%;border-collapse:collapse;font-size:12.5px;margin:8px 0 14px}
    .au-grade th,.au-grade td{padding:5px 4px;border:1px solid #eef0f6;text-align:center;white-space:nowrap}
    .au-grade thead th{background:#f8fafc;color:#475569}
    .au-grade td{color:#cbd5e1}.au-grade td.on{background:#ecfdf5;color:#166534;font-weight:600}.au-grade td.t{color:#0f172a;font-weight:700;background:#f8fafc}
    .au-tag{display:inline-block;padding:2px 9px;border-radius:999px;font-size:12px;font-weight:700;background:#e2e8f0;color:#334155}
    .au-tag.ok{background:#dcfce7;color:#166534}.au-tag.amarelo{background:#fef9c3;color:#854d0e}.au-tag.laranja{background:#ffedd5;color:#9a3412}.au-tag.erro{background:#fee2e2;color:#991b1b}
    .au-aviso{background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;border-radius:10px;padding:10px 12px;font-size:13.5px;margin:8px 0}
    .au-oc{border-bottom:1px solid #eef0f6;padding:8px 0}.au-oc:last-child{border:0}
    .au-oc .d{color:#64748b;font-size:12.5px}
    .au-oc p{margin:4px 0 0;font-size:13.5px;white-space:pre-line}
    .au-vazio{text-align:center;color:#64748b;padding:50px 10px}
    @media (max-width:860px){.au-grid{grid-template-columns:1fr}.au-topo .acoes{margin-left:0}}
    @media print{
      .main-sidebar,.main-header,.main-footer,.au-busca,.au-topo .acoes,.au-semprint{display:none!important}
      .content-wrapper{margin:0!important;background:#fff!important}
      .au-topo{background:#fff!important;color:#000!important;border:2px solid #4f46e5}
      .au-card,.au-chip{box-shadow:none!important;border:1px solid #ccc}
      .au-grid{grid-template-columns:1fr 1fr}
    }
  </style>
</head>
<body class="hold-transition skin-red sidebar-mini">
<div class="wrapper">
  <?php include __DIR__ . '/../admin/Menu.php'; ?>
  <div class="content-wrapper">
    <section class="content-header" style="padding-top:0">
      <h3><i class="fa fa-search-plus"></i> Auditoria do Membro</h3>
      <p style="color:#64748b;margin:0">Tudo o que o sistema registra sobre o membro, num só lugar. Ferramenta exclusiva do administrador geral.</p>
    </section>
    <section class="content au">
      <div class="au-busca">
        <i class="fa fa-search"></i>
        <input type="text" id="auBusca" placeholder="Digite o nome, o CPF ou o código do membro" autocomplete="off" <?= $m ? '' : 'autofocus' ?>>
        <ul id="auLista" hidden></ul>
      </div>

<?php if ($id > 0 && !$m) { ?>
      <div class="au-card au-vazio" style="margin-top:16px">Membro nº <?= (int)$id ?> não encontrado.</div>
<?php } elseif (!$m) { ?>
      <div class="au-card au-vazio" style="margin-top:16px"><i class="fa fa-user-circle-o fa-3x"></i><br><br>Pesquise um membro acima para abrir a auditoria completa.</div>
<?php } else {
  $idade = au_idade($m['mem_nascimento']);
  $clDiz = au_classe($reg['diz']); $clMis = au_classe($reg['mis']);
  $anos = array_keys($porAno);
?>
      <div class="au-topo">
        <?php if ($auFoto) { ?><img class="au-foto" src="<?= au_h($auFoto) ?>" alt="Foto de <?= au_h($nome) ?>" onerror="this.outerHTML='<div class=&quot;au-foto au-semfoto&quot;><span>sem foto</span></div>'"><?php } else { ?><div class="au-foto au-semfoto" title="Membro sem foto no cadastro"><span>sem foto</span></div><?php } ?>
        <div>
          <h2><?= au_h($nome) ?></h2>
          <div class="sub">Código <?= (int)$id ?> · <?= au_h($cong ? $cong['cong_nome'] : 'Sem congregação') ?> · <?= au_h($statusTxt) ?><?= $idade !== null ? ' · ' . $idade . ' anos' : '' ?></div>
          <?php if ($dirige) { ?><div class="sub"><i class="fa fa-star"></i> Dirigente: <?php $x = array(); foreach ($dirige as $dd) $x[] = $dd['cong_nome']; echo au_h(implode(', ', $x)); ?></div><?php } ?>
        </div>
        <div class="acoes">
          <a href="ver-membro?codigo_membro=<?= (int)$id ?>"><i class="fa fa-id-card-o"></i> Cadastro</a>
          <a href="FichaCadastral?codigo_membro=<?= (int)$id ?>" target="_blank"><i class="fa fa-file-pdf-o"></i> Ficha</a>
          <button type="button" onclick="window.print()"><i class="fa fa-print"></i> Imprimir</button>
        </div>
      </div>

      <div class="au-chips">
        <div class="au-chip <?= $clDiz[0] ?>"><small>Dizimista</small><b><?= au_h($clDiz[1]) ?></b><?= $ultDiz ? '<br><small>Último: ' . au_data($ultDiz) . '</small>' : '' ?></div>
        <div class="au-chip <?= $clMis[0] ?>"><small>Contribuinte de Missões</small><b><?= au_h($clMis[1]) ?></b><?= $ultMis ? '<br><small>Último: ' . au_data($ultMis) . '</small>' : '' ?></div>
        <div class="au-chip <?= ($comp && !au_vazio($comp['comp_dataBatismo'])) ? 'ok' : 'cinza' ?>"><small>Batismo nas águas</small><b><?= ($comp && !au_vazio($comp['comp_dataBatismo'])) ? 'Sim · ' . au_h(au_data($comp['comp_dataBatismo'])) : 'Não registrado' ?></b></div>
        <div class="au-chip <?= $apres ? 'ok' : 'cinza' ?>"><small>Apresentado na igreja</small><b><?= $apres ? 'Sim · ' . au_h(au_data($apres[0]['apr_create_time'])) : 'Não registrado' ?></b></div>
        <div class="au-chip azul"><small>Cartas emitidas</small><b><?= $cartas === null ? '—' : count($cartas) ?></b></div>
        <div class="au-chip <?= $falta ? (count($falta) > 3 ? 'erro' : 'amarelo') : 'ok' ?>"><small>Cadastro</small><b><?= $falta ? count($falta) . ' pendência(s)' : 'Completo' ?></b></div>
      </div>

      <div class="au-grid">
        <div>
          <?php au_secao('Dados pessoais', 'fa-user');
            au_linha('Nascimento', au_data($m['mem_nascimento']) . ($idade !== null ? ' (' . $idade . ' anos)' : ''));
            au_linha('Sexo', au_sexo($m['mem_sexo']));
            au_linha('CPF', au_cpf($m['mem_cpf']));
            au_linha('Telefone', $m['mem_telefone']);
            au_linha('E-mail', $m['mem_email']);
            if ($comp) {
              au_linha('Estado civil', $comp['comp_estadoCivil']);
              au_linha('Cônjuge', $comp['comp_conjuge']);
              au_linha('Casamento', au_data($comp['comp_dataCasamento']));
              au_linha('Filhos', trim($comp['comp_filhos'] . ((int)$comp['comp_numFilhos'] > 0 ? ' (' . (int)$comp['comp_numFilhos'] . ')' : '')));
              au_linha('Naturalidade', $comp['comp_naturalidade']);
              au_linha('Profissão', $comp['comp_profissao']);
              au_linha('Escolaridade', $comp['comp_escolaridade']);
            }
            if ($end) au_linha('Endereço', trim($end['end_logradouro'] . ', ' . $end['end_numero'] . ' - ' . $end['end_bairro'] . ' · ' . $end['end_cidade'] . '/' . $end['end_estado'], ' ,-·/'));
            if ($conjuge) echo '<p style="margin:8px 0 0"><a href="?id=' . (int)$conjuge['idMembro'] . '"><i class="fa fa-heart"></i> Ver auditoria do cônjuge</a></p>';
          au_fim(); ?>

          <?php au_secao('Vida na igreja', 'fa-book');
            if ($comp) {
              au_linha('Conversão', au_data($comp['comp_dataConversao']));
              au_linha('Batismo nas águas', au_data($comp['comp_dataBatismo']));
              au_linha('Local do batismo', $comp['comp_localBatismo']);
              au_linha('Batizado com o Espírito Santo', $comp['comp_batismoES']);
              au_linha('Admissão como membro', au_data($comp['comp_dataAdmissao']));
            }
            au_linha('Congregação', $cong ? $cong['cong_nome'] : '');
            au_linha('Situação', $statusTxt);
            au_linha('Cadastrado no sistema em', au_data($m['mem_createTime']) . ($cadPor ? ' por ' . $cadPor['usu_nome'] : ''));
            au_linha('Última atualização do cadastro', au_data($m['mem_last_update']));
            if ($candBat) echo '<div class="au-aviso"><i class="fa fa-tint"></i> Está na lista de candidatos ao batismo.</div>';
          au_fim(); ?>

          <?php au_secao('Chegada e saída (cartas)', 'fa-envelope-o');
            echo '<p style="font-size:13px;color:#64748b;margin:0 0 8px">Cartas emitidas por esta igreja para o membro:</p>';
            if ($cartas === null) au_indisp();
            elseif (!$cartas) au_nada('Nenhuma carta emitida.');
            else {
              echo '<table class="au-tab"><thead><tr><th>Data</th><th>Tipo</th><th>Destino</th><th>Emitida por</th></tr></thead><tbody>';
              foreach ($cartas as $c) echo '<tr><td>' . au_h(au_data($c['carta_data'])) . '</td><td><span class="au-tag ' . (stripos($c['carta_tipo'], 'mudan') !== false ? 'laranja' : 'ok') . '">' . au_h($c['carta_tipo']) . '</span></td><td>' . au_h($c['carta_destino']) . (trim($c['carta_observacoes']) !== '' ? '<br><small style="color:#64748b">' . au_h($c['carta_observacoes']) . '</small>' : '') . '</td><td>' . au_h($c['usu_nome']) . '</td></tr>';
              echo '</tbody></table>';
            }
            echo '<p style="font-size:13px;color:#64748b;margin:12px 0 6px">Como chegou à igreja:</p>';
            if ($chegada) { foreach ($chegada as $o) echo '<div class="au-l"><span>' . au_h(au_data($o['oc_data'])) . '</span><b>' . au_h($o['oc_titulo']) . '</b></div>'; }
            else echo '<p class="au-nada">Nenhum registro de chegada por carta de mudança. O sistema não tem um campo próprio para isso — só aparece aqui se houver uma ocorrência registrada (ex.: "Recebido por carta de mudança").</p>';
          au_fim(); ?>

          <?php au_secao('Apresentação de crianças', 'fa-child');
            if ($todasApr === null) au_indisp();
            else {
              if ($apres) { foreach ($apres as $a) { au_linha('Apresentado em', au_data($a['apr_create_time']) . ' · ' . $a['cong_nome']); au_linha('Pais', trim($a['apr_pai'] . ' e ' . $a['apr_mae'], ' e')); } }
              else au_nada('Não há registro de que este membro foi apresentado quando criança.');
              if ($filhosApr) {
                echo '<p style="font-size:13px;color:#64748b;margin:12px 0 6px">Filhos que apresentou na igreja:</p>';
                foreach ($filhosApr as $a) au_linha($a['apr_nome'], 'nasc. ' . au_data($a['apr_nascimento']) . ' · apresentado ' . au_data($a['apr_create_time']));
              }
            }
          au_fim(); ?>
        </div>

        <div>
          <?php au_secao('Cargos e funções', 'fa-briefcase');
            if ($cargos === null) au_indisp();
            elseif (!$cargos && !$deps && !$folha) au_nada('Nenhum cargo registrado.');
            else {
              foreach ((array)$cargos as $c) au_linha(((int)$c['cargo_tipo'] === 1 ? 'Eclesiástico' : 'Funcional') . ': ' . $c['cargo_valor'], (au_vazio($c['cargo_entrada']) ? '?' : au_data($c['cargo_entrada'])) . ' → ' . (au_vazio($c['cargo_saida']) ? 'atual' : au_data($c['cargo_saida'])));
              foreach ((array)$deps as $dp) au_linha('Departamento: ' . $dp['dep_nome'], $dp['dm_funcao'] ?: 'membro');
              foreach ((array)$folha as $fp) au_linha('Folha de pagamento: ' . $fp['fp_funcao'], ((int)$fp['fp_status'] === 1 ? 'ativo' : 'inativo'));
            }
            if ($creds) foreach ($creds as $cr) au_linha('Credencial emitida (' . $cr['cred_cargoEclesiastico'] . ')', au_data($cr['cred_data']));
            if ($qrs && (int)$qrs['n'] > 0) au_linha('Carteirinha conferida pelo QR Code', (int)$qrs['n'] . 'x · última ' . au_data($qrs['ult']));
          au_fim(); ?>

          <?php au_secao('Escola Bíblica Dominical', 'fa-graduation-cap');
            $ebd = @include __DIR__ . '/ebd.php';
            if (!is_array($ebd)) echo '<p class="au-nada">A ligação com o sistema da EBD (@@HOST_EBD@@) será ativada na próxima etapa: matrícula, classe e frequência aparecerão aqui.</p>';
          au_fim(); ?>

          <?php au_secao('Ocorrências', 'fa-flag');
            if ($ocorr === null) au_indisp();
            elseif (!$ocorr) au_nada('Nenhuma ocorrência registrada.');
            else foreach ($ocorr as $o) {
              $desc = trim(strip_tags(str_replace(array('<br>', '<br/>', '<br />', '</p>'), "\n", (string)$o['oc_descricao'])));
              echo '<div class="au-oc"><b>' . au_h($o['oc_titulo']) . '</b><div class="d">' . au_h(au_data($o['oc_data'])) . ($o['usu_nome'] ? ' · ' . au_h($o['usu_nome']) : '') . '</div>' . ($desc !== '' ? '<p>' . au_h(mb_strimwidth($desc, 0, 400, '…')) . '</p>' : '') . '</div>';
            }
          au_fim(); ?>

          <?php au_secao('Pendências do cadastro', 'fa-check-square-o');
            if (!$falta) echo '<p style="color:#166534;margin:0"><i class="fa fa-check-circle"></i> Cadastro completo.</p>';
            else { echo '<p style="margin:0 0 6px">Faltam:</p>'; foreach ($falta as $f) echo '<span class="au-tag erro" style="margin:0 4px 4px 0">' . au_h($f) . '</span>'; echo '<p style="margin:10px 0 0"><a href="alterar-membro?codigo_membro=' . (int)$id . '"><i class="fa fa-pencil"></i> Completar cadastro</a></p>'; }
          au_fim(); ?>
        </div>
      </div>

      <?php au_secao('Ficha de contribuição', 'fa-money', 'contrib');
        if ($ents === null) au_indisp();
        elseif (!$ents) au_nada('Nenhuma contribuição registrada no nome deste membro.');
        else { ?>
          <div class="au-chips">
            <div class="au-chip ok"><small>Total em dízimos</small><b><?= au_moeda($tot['diz']) ?></b></div>
            <div class="au-chip azul"><small>Total em Missões</small><b><?= au_moeda($tot['mis']) ?></b></div>
            <div class="au-chip"><small>Outras contribuições</small><b><?= au_moeda($tot['out']) ?></b></div>
            <div class="au-chip"><small>Lançamentos</small><b><?= count($ents) ?></b><?= $ents ? '<br><small>desde ' . au_data($ents[count($ents) - 1]['ent_data']) . '</small>' : '' ?></div>
          </div>
          <?php if ($semCodigo) { ?><div class="au-aviso"><i class="fa fa-info-circle"></i> <?= $semCodigo ?> lançamento(s) foram feitos sem o código do membro, mas com o nome exatamente igual, e foram incluídos aqui.</div><?php } ?>
          <?php if ($id === 1) { ?><div class="au-aviso"><i class="fa fa-exclamation-triangle"></i> O código 1 é usado pelo sistema quando o lançamento é feito sem membro. Aqui aparecem só os lançamentos com este nome.</div><?php } ?>
          <h4 style="font-size:14px;margin:10px 0 0">Ficha de dizimista</h4>
          <?php if ($grade['diz']) au_grade('Dízimo', $grade['diz'], $anos); else au_nada('Nenhum dízimo registrado.'); ?>
          <h4 style="font-size:14px;margin:10px 0 0">Ficha de contribuinte de Missões</h4>
          <?php if ($grade['mis']) au_grade('Missões', $grade['mis'], $anos); else au_nada('Nenhuma contribuição para Missões registrada.'); ?>
          <?php if ($outras) { arsort($outras); ?>
            <h4 style="font-size:14px;margin:10px 0 6px">Outras contribuições (total)</h4>
            <table class="au-tab"><tbody><?php foreach ($outras as $k => $v) echo '<tr><td>' . au_h($k) . '</td><td class="v">' . au_moeda($v) . '</td></tr>'; ?></tbody></table>
          <?php } ?>
          <h4 style="font-size:14px;margin:16px 0 6px">Resumo por ano</h4>
          <table class="au-tab"><thead><tr><th>Ano</th><th class="v">Dízimos</th><th class="v">Missões</th><th class="v">Outras</th><th class="v">Total</th></tr></thead><tbody>
            <?php foreach ($porAno as $a => $t) echo '<tr><td>' . $a . '</td><td class="v">' . au_moeda($t['diz']) . '</td><td class="v">' . au_moeda($t['mis']) . '</td><td class="v">' . au_moeda($t['out']) . '</td><td class="v"><b>' . au_moeda($t['diz'] + $t['mis'] + $t['out']) . '</b></td></tr>'; ?>
          </tbody></table>
          <details class="au-semprint" style="margin-top:12px"><summary style="cursor:pointer;font-weight:600">Ver todos os lançamentos (<?= count($ents) ?>)</summary>
            <div class="table-responsive"><table class="au-tab" style="margin-top:8px"><thead><tr><th>Data</th><th>Operação</th><th>Caixa</th><th>Congregação</th><th class="v">Valor</th></tr></thead><tbody>
            <?php foreach ($ents as $e) echo '<tr><td>' . au_data($e['ent_data']) . '</td><td>' . au_h($e['operacao'] ?: $e['ent_idOperacao']) . ((int)$e['ent_idMembro'] !== $id ? ' <span class="au-tag amarelo">sem código</span>' : '') . '</td><td>' . au_h($e['caixa']) . '</td><td>' . au_h($e['cong']) . '</td><td class="v">' . au_moeda($e['ent_valor']) . '</td></tr>'; ?>
            </tbody></table></div>
          </details>
      <?php } au_fim(); ?>

      <div class="au-card au-semprint" style="font-size:12.5px;color:#64748b">
        <i class="fa fa-shield"></i> Consultas a esta auditoria ficam registradas.
        <?php if ($histAud) { $x = array(); foreach ($histAud as $h) $x[] = au_h($h['au_nomeUsuario']) . ' em ' . au_h(au_data($h['au_quando'])) . ' ' . au_h(substr($h['au_quando'], 11, 5)); echo 'Últimas: ' . implode(' · ', $x); } ?>
      </div>
<?php } ?>
    </section>
  </div>
  <?php @include __DIR__ . '/../admin/rodape.php'; ?>
</div>
<script>
(function(){
  var inp=document.getElementById('auBusca'),ul=document.getElementById('auLista'),t=null,itens=[],pos=-1;
  function h(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
  function desenha(){ul.innerHTML=itens.map(function(m,i){return '<li class="'+(i===pos?'on':'')+'"><a href="?id='+m.id+'"><span>'+h(m.nome)+'</span><small>'+h(m.cong||'')+' · cód. '+m.id+'</small></a></li>';}).join('')||'<li><a>Nenhum membro encontrado</a></li>';ul.hidden=false;}
  inp.addEventListener('input',function(){clearTimeout(t);var q=inp.value.trim();if(q.length<2){ul.hidden=true;return;}
    t=setTimeout(function(){fetch('?acao=buscar&q='+encodeURIComponent(q),{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(d){itens=Array.isArray(d)?d:[];pos=-1;desenha();}).catch(function(){});},250);});
  inp.addEventListener('keydown',function(e){if(ul.hidden||!itens.length)return;if(e.key==='ArrowDown'){pos=Math.min(pos+1,itens.length-1);desenha();e.preventDefault();}else if(e.key==='ArrowUp'){pos=Math.max(pos-1,0);desenha();e.preventDefault();}else if(e.key==='Enter'){location.href='?id='+itens[pos<0?0:pos].id;e.preventDefault();}else if(e.key==='Escape'){ul.hidden=true;}});
  document.addEventListener('click',function(e){if(!e.target.closest('.au-busca'))ul.hidden=true;});
})();
</script>
<script src="../js/jquery.slimscroll.min.js"></script>
<script src="../js/fastclick.js"></script>
<script src="../js/adminlte.min.js"></script>
</body>
</html>
