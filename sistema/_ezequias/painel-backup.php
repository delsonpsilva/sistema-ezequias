<?php
/** Cópia de segurança do banco — só para o administrador geral.
 *  Gera o arquivo direto no download, sem deixar cópia no servidor:
 *  um backup esquecido numa pasta pública é um vazamento esperando acontecer.
 */
require_once dirname(__DIR__) . '/verificaSessao.php';
criarSessao();
if (!isset($_SESSION['nomeUsuario']) || (int) ($_SESSION['nivelUsuario'] ?? 0) !== 1) {
    header('Location: ../login'); exit;
}
require_once dirname(__DIR__) . '/conf.php';
require_once __DIR__ . '/nucleo.php';

function bk_conn() {
    $c = @new mysqli(SERVER, USER, PASSWORD, DBNAME);
    if ($c->connect_errno) return null;
    $c->set_charset('utf8mb4');
    return $c;
}

/** manda o banco inteiro para o navegador, tabela por tabela */
function bk_baixar() {
    $c = bk_conn();
    if (!$c) { http_response_code(500); exit('Não consegui conectar ao banco.'); }

    $sigla = function_exists('ez_dado') ? ez_dado('sigla', 'igreja') : 'igreja';
    $nome = 'backup-' . preg_replace('/[^A-Za-z0-9_-]/', '', $sigla) . '-' . date('Y-m-d-Hi') . '.sql';

    while (ob_get_level()) ob_end_clean();
    @set_time_limit(0);
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nome . '"');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');

    echo "-- Cópia de segurança do Sistema Ezequias\n";
    echo "-- Igreja: " . (function_exists('ez_dado') ? ez_dado('nome', '') : '') . "\n";
    echo "-- Gerada em " . date('d/m/Y H:i') . "\n";
    echo "-- Para restaurar: crie um banco vazio e importe este arquivo.\n\n";
    echo "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n";

    $tabelas = array();
    if ($r = $c->query("SHOW TABLES")) while ($x = $r->fetch_row()) $tabelas[] = $x[0];

    foreach ($tabelas as $t) {
        $cria = '';
        if ($r = $c->query("SHOW CREATE TABLE `$t`")) { $x = $r->fetch_row(); $cria = $x[1] ?? ''; }
        echo "\n-- ---------- $t ----------\n";
        echo "DROP TABLE IF EXISTS `$t`;\n" . $cria . ";\n\n";

        $total = 0;
        if ($r = $c->query("SELECT COUNT(*) FROM `$t`")) { $x = $r->fetch_row(); $total = (int)$x[0]; }
        if (!$total) continue;

        $passo = 500;
        for ($de = 0; $de < $total; $de += $passo) {
            $r = $c->query("SELECT * FROM `$t` LIMIT $de, $passo");
            if (!$r) break;
            $linhas = array();
            while ($row = $r->fetch_assoc()) {
                $vals = array();
                foreach ($row as $v) {
                    if ($v === null) $vals[] = 'NULL';
                    else $vals[] = "'" . $c->real_escape_string($v) . "'";
                }
                $linhas[] = '(' . implode(',', $vals) . ')';
                if (count($linhas) >= 100) {
                    echo "INSERT INTO `$t` VALUES\n" . implode(",\n", $linhas) . ";\n";
                    $linhas = array();
                    flush();
                }
            }
            if ($linhas) { echo "INSERT INTO `$t` VALUES\n" . implode(",\n", $linhas) . ";\n"; flush(); }
            $r->free();
        }
    }
    echo "\nSET FOREIGN_KEY_CHECKS=1;\n-- fim\n";
    $c->close();
    exit;
}

if (($_POST['acao'] ?? '') === 'baixar') bk_baixar();

// ---- números para a tela ----
$c = bk_conn();
$tabelas = 0; $registros = 0; $tamanho = 0; $erro = '';
if ($c) {
    if ($r = $c->query("SELECT COUNT(*) t, COALESCE(SUM(table_rows),0) l, COALESCE(SUM(data_length+index_length),0) b
                        FROM information_schema.tables WHERE table_schema = DATABASE()")) {
        $x = $r->fetch_assoc();
        $tabelas = (int)$x['t']; $registros = (int)$x['l']; $tamanho = (int)$x['b'];
    }
    $c->close();
} else { $erro = 'Não consegui conectar ao banco para medir o tamanho.'; }
function mb_tam($b) { return $b > 1048576 ? round($b / 1048576, 1) . ' MB' : round($b / 1024) . ' KB'; }
function h4($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); }
?><!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cópia de segurança</title>
<style>
:root{--ind:#4f46e5;--bd:#e5e7eb;--tx:#1f2937;--mut:#6b7280;--bg:#f8fafc}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--tx);font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;font-size:15px;line-height:1.5}
.wrap{max-width:720px;margin:0 auto;padding:18px}
h1{font-size:21px;margin:0 0 4px}
.sub{color:var(--mut);font-size:13px;margin:0 0 16px}
.voltar{float:right;color:var(--ind);text-decoration:none;font-weight:600;font-size:14px}
.cartao{background:#fff;border:1px solid var(--bd);border-radius:14px;padding:18px;margin-bottom:16px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
.cartao h2{font-size:16px;margin:0 0 14px}
.nums{display:flex;gap:14px;flex-wrap:wrap;margin-bottom:16px}
.num{flex:1 1 150px;background:#f8fafc;border:1px solid var(--bd);border-radius:11px;padding:14px}
.num b{display:block;font-size:22px;line-height:1.2}
.num span{font-size:12px;color:var(--mut)}
.nota{background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;border-radius:10px;padding:12px 14px;font-size:13px;line-height:1.55}
.alerta{background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:10px;padding:12px 14px;font-size:13px;line-height:1.55;margin-top:12px}
button{padding:11px 20px;border:0;border-radius:9px;background:var(--ind);color:#fff;font-size:15px;font-weight:600;cursor:pointer;font-family:inherit}
</style>
</head><body><div class="wrap">

<a class="voltar" href="../admin/index">&larr; Voltar</a>
<h1>Cópia de segurança</h1>
<p class="sub">Baixe o banco inteiro e guarde fora do servidor.</p>

<div class="cartao">
  <div class="nums">
    <div class="num"><b><?= number_format($tabelas, 0, ',', '.') ?></b><span>tabelas</span></div>
    <div class="num"><b><?= number_format($registros, 0, ',', '.') ?></b><span>registros (aproximado)</span></div>
    <div class="num"><b><?= h4(mb_tam($tamanho)) ?></b><span>tamanho no banco</span></div>
  </div>
  <?php if ($erro): ?><div class="alerta"><?= h4($erro) ?></div><?php endif; ?>

  <div class="nota">
    O arquivo sai direto para o seu computador — <b>nenhuma cópia fica no servidor</b>.
    Backup esquecido numa pasta do site é porta aberta: ali estão os dados de todos os membros.
    Guarde o arquivo em lugar seguro e não o envie por grupos de mensagem.
  </div>

  <form method="post" style="margin-top:16px">
    <input type="hidden" name="acao" value="baixar">
    <button type="submit">Baixar a cópia agora</button>
  </form>

  <div class="alerta">
    Em igreja com muitos anos de lançamento o arquivo pode demorar um pouco para começar a baixar.
    É normal: o sistema está lendo tabela por tabela. Não feche a página no meio.
  </div>
</div>

<div class="cartao">
  <h2>Como restaurar, se precisar</h2>
  <p style="color:var(--mut);font-size:14px;margin:0">
    Crie um banco vazio na hospedagem e importe este arquivo nele (pelo phpMyAdmin ou pelo painel da hospedagem).
    Depois aponte o sistema para esse banco. As fotos e os anexos não entram nesta cópia:
    esses ficam nas pastas do site e devem ser copiados à parte.
  </p>
</div>

</div></body></html>
