<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Aniversariantes (nova) — hoje, semana ou mês; sede, uma congregação ou todas (separadas por congregação).
// Usada pelo administrador geral e pelas secretarias. A secretaria da congregação vê só a sua.
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
require_once __DIR__ . '/componentes.php';
require_once __DIR__ . '/relatorios.php';
$nivel = (int)($_SESSION['nivelUsuario'] ?? 0);
if (!in_array($nivel, array(1, 3, 5), true)) { header('Location: index'); exit; }
$fixa = $nivel === 5 ? (int)($_SESSION['congregacao'] ?? 0) : 0;
$sede = rel_sede();
$aba = in_array($_GET['aba'] ?? '', array('hoje', 'semana', 'mes'), true) ? $_GET['aba'] : 'mes';
$mes = max(1, min(12, (int)($_GET['mes'] ?? date('n'))));
$ac = $fixa ?: (int)($_GET['acong'] ?? 0);
$congs = $fixa ? tema_linhas("SELECT idCongregacao, cong_nome FROM tb_congregacao WHERE idCongregacao = ?", array($fixa)) : tema_linhas("SELECT idCongregacao, cong_nome FROM tb_congregacao ORDER BY cong_nome");

$w = "m.mem_status = 1"; $p = array();
if ($ac > 0) { $w .= " AND c.comp_congregacao = ?"; $p[] = $ac; }
if ($ac === -1) { $w .= " AND (c.comp_congregacao IS NULL OR c.comp_congregacao <> ?)"; $p[] = $sede; }
if ($aba === 'hoje') { $w .= " AND DAY(m.mem_nascimento) = DAY(CURDATE()) AND MONTH(m.mem_nascimento) = MONTH(CURDATE())"; }
elseif ($aba === 'semana') {
  // SEGUNDA_A_DOMINGO_OK: de segunda a domingo (no domingo: a semana que passou) — vale também na virada do ano
  $ini = strtotime('-' . (((int)date('w') + 6) % 7) . ' days', strtotime(date('Y-m-d'))); $dias = array(); for ($i = 0; $i <= 6; $i++) { $t = strtotime('+' . $i . ' days', $ini); $dias[] = sprintf('%02d-%02d', date('n', $t), date('j', $t)); }
  $w .= " AND DATE_FORMAT(m.mem_nascimento, '%m-%d') IN ('" . implode("','", $dias) . "')";
} else { $w .= " AND MONTH(m.mem_nascimento) = ?"; $p[] = $mes; }
$l = tema_linhas("SELECT m.idMembro, MAX(m.mem_nome) nome, MAX(m.mem_foto) foto, MAX(m.mem_telefone) tel, MAX(m.mem_nascimento) nasc, MAX(g.cong_nome) cong, MAX(c.comp_congregacao) idc
  FROM tb_membro m LEFT JOIN tb_complemento c ON c.comp_idMembro = m.idMembro LEFT JOIN tb_congregacao g ON g.idCongregacao = c.comp_congregacao
  WHERE $w GROUP BY m.idMembro ORDER BY MONTH(MAX(m.mem_nascimento)), DAY(MAX(m.mem_nascimento)), nome", $p);
$grp = array();
foreach ($l as $r) { $k = $ac > 0 ? $ac : (int)$r['idc']; if (!isset($grp[$k])) $grp[$k] = array('nome' => $r['cong'] ?: 'Sem congregação', 'l' => array()); $grp[$k]['l'][] = $r; }
uksort($grp, function ($a, $b) use ($grp, $sede) { if ($a === $sede) return -1; if ($b === $sede) return 1; return strcmp($grp[$a]['nome'], $grp[$b]['nome']); });
$tit = function ($n) { return mb_convert_case(mb_strtolower(trim((string)$n), 'UTF-8'), MB_CASE_TITLE, 'UTF-8'); };
$hojeMD = date('m-d');
$url = function ($x) use ($aba, $mes, $ac) { return '?' . http_build_query(array_merge(array('aba' => $aba, 'mes' => $mes, 'acong' => $ac), $x)); };
$rotulo = $aba === 'hoje' ? 'hoje (' . date('d/m') . ')' : ($aba === 'semana' ? 'de segunda a domingo' : 'de ' . tema_mes_nome($mes));

tema_inicio('Aniversariantes');
include $PASTA_AREA . '/Menu.php';
?>
<style>
.av-abas{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}.av-abas a{padding:9px 16px;border-radius:10px;border:2px solid var(--borda,#e2e8f0);font-weight:700;color:#334155;background:#fff;text-decoration:none}.av-abas a.on{border-color:var(--setor);color:var(--setor);background:color-mix(in srgb,var(--setor) 8%,#fff)}
.av-f{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;align-items:end;margin-bottom:6px}
.av-t{width:100%;border-collapse:collapse;font-size:13.5px}.av-t th{font-size:11.5px;color:#64748b;text-transform:uppercase;text-align:left;border-bottom:2px solid #eef2f7;padding:7px 8px}.av-t td{border-bottom:1px solid #f1f5f9;padding:7px 8px;vertical-align:middle}
.av-d{display:inline-block;min-width:44px;text-align:center;font-weight:800;border-radius:9px;padding:4px 6px;background:#f1f5f9}.av-d.hj{background:#fef3c7;color:#92400e}
.av-g{margin:18px 0 6px;font-weight:800;font-size:14.5px;display:flex;align-items:center;gap:8px}.av-g span{font-size:11.5px;font-weight:700;background:#eef2ff;color:#4338ca;border-radius:20px;padding:2px 9px}
</style>
    <div class="content-wrapper">
      <section class="content-header"><h1>Aniversariantes <small><?= tema_h($rotulo) ?></small></h1></section>
      <section class="content tp">
        <?php tema_card_ini('Quem faz aniversário', 'fa-birthday-cake'); ?>
          <div class="av-abas">
            <a class="<?= $aba === 'hoje' ? 'on' : '' ?>" href="<?= tema_h($url(array('aba' => 'hoje'))) ?>">Hoje</a>
            <a class="<?= $aba === 'semana' ? 'on' : '' ?>" href="<?= tema_h($url(array('aba' => 'semana'))) ?>">Esta semana</a>
            <a class="<?= $aba === 'mes' ? 'on' : '' ?>" href="<?= tema_h($url(array('aba' => 'mes'))) ?>">Do mês</a>
          </div>
          <form method="get" class="av-f">
            <input type="hidden" name="aba" value="<?= tema_h($aba) ?>">
            <?php if ($aba === 'mes') { ?><div class="form-group" style="margin:0"><label>Mês</label><select name="mes" class="form-control" onchange="this.form.submit()"><?php for ($i = 1; $i <= 12; $i++) echo '<option value="' . $i . '"' . ($i === $mes ? ' selected' : '') . '>' . ucfirst(tema_mes_nome($i)) . '</option>'; ?></select></div><?php } ?>
            <?php if (!$fixa) { ?>
            <div class="form-group" style="margin:0"><label>Congregação</label><select name="acong" class="form-control" onchange="this.form.submit()">
              <option value="0"<?= $ac === 0 ? ' selected' : '' ?>>Todas (separadas por congregação)</option>
              <option value="-1"<?= $ac === -1 ? ' selected' : '' ?>>Todas, menos a sede</option>
              <?php foreach ($congs as $c) { $id = (int)$c['idCongregacao']; if ($id === $sede) echo '<option value="' . $id . '"' . ($ac === $id ? ' selected' : '') . '>Somente a sede — ' . tema_h($c['cong_nome']) . '</option>'; }
                    foreach ($congs as $c) { $id = (int)$c['idCongregacao']; if ($id !== $sede) echo '<option value="' . $id . '"' . ($ac === $id ? ' selected' : '') . '>' . tema_h($c['cong_nome']) . '</option>'; } ?>
            </select></div>
            <?php } ?>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
              <?php if ($aba === 'mes') { ?><a class="btn btn-default" target="_blank" href="relatorio-ver?<?= tema_h(http_build_query(array('tipo' => 'aniversariantes', 'mes' => $mes, 'acong' => $ac, 'saida' => 'tela'))) ?>"><i class="fa fa-print"></i> Imprimir lista</a><?php } ?>
              <?php if (file_exists($PASTA_AREA . '/telao-abrir.php')) { ?><a class="btn btn-default" target="_blank" href="telao-abrir?<?= tema_h(http_build_query(array('p' => $aba, 'mes' => $mes, 'cong' => $ac))) ?>"><i class="fa fa-television"></i> Telão <?= $aba === 'hoje' ? 'de hoje' : ($aba === 'semana' ? 'da semana' : 'do mês') ?></a><?php } ?>
            </div>
          </form>
          <?php if (!$l) { tema_vazio('Nenhum aniversariante ' . $rotulo . ' com esse filtro.', 'fa-birthday-cake'); } ?>
          <?php foreach ($grp as $k => $g) { ?>
            <div class="av-g"><i class="fa fa-home" style="color:var(--setor)"></i> <?= tema_h($g['nome']) ?><?= $k === $sede ? ' (Sede)' : '' ?> <span><?= count($g['l']) ?></span></div>
            <div class="table-responsive"><table class="av-t"><tr><th>Dia</th><th>Nome</th><th>Faz</th><th>Telefone</th><th></th></tr>
            <?php foreach ($g['l'] as $r) { $t = strtotime($r['nasc']); $md = $t ? date('m-d', $t) : ''; $id = (int)$r['idMembro'];
              $faz = $t ? ((int)date('Y') - (int)date('Y', $t)) : '';
              echo '<tr><td><span class="av-d' . ($md === $hojeMD ? ' hj' : '') . '">' . ($t ? date('d/m', $t) : '—') . '</span></td><td><b>' . tema_h($tit($r['nome'])) . '</b>' . ($md === $hojeMD ? ' <span class="tp-hoje">hoje</span>' : '') . '</td><td>' . ($faz !== '' ? $faz . ' anos' : '') . '</td><td>' . tema_h($r['tel']) . '</td>'
                . '<td style="text-align:right">' . (file_exists($PASTA_AREA . '/ver-membro.php') ? '<a class="btn btn-default btn-sm" href="ver-membro?codigo_membro=' . $id . '">Ver</a>' : '') . '</td></tr>'; } ?>
            </table></div>
          <?php } ?>
        <?php tema_card_fim(); ?>
      </section>
    </div>
    <?php @include $PASTA_AREA . '/rodape.php'; ?>
<?php tema_fim(); ?>
