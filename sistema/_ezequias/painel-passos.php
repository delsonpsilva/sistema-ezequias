<?php
/** Primeiros passos — o que ainda falta configurar nesta instalação.
 *  Nasceu de um caso real: sistema instalado, tudo certo, mas sem nenhuma
 *  congregação cadastrada — e telas inteiras ficavam inúteis sem avisar por quê.
 */
require_once dirname(__DIR__) . '/verificaSessao.php';
criarSessao();
if (!isset($_SESSION['nomeUsuario']) || (int) ($_SESSION['nivelUsuario'] ?? 0) !== 1) {
    header('Location: ../login'); exit;
}
require_once dirname(__DIR__) . '/conf.php';
require_once __DIR__ . '/nucleo.php';

function pz_db() {
    static $c = null;
    if ($c !== null) return $c;
    $c = @new mysqli(SERVER, USER, PASSWORD, DBNAME);
    if ($c->connect_errno) { $c = false; return false; }
    $c->set_charset('utf8mb4');
    return $c;
}
function pz_conta($sql) {
    $c = pz_db(); if (!$c) return -1;
    $r = @$c->query($sql); if (!$r) return -1;
    $x = $r->fetch_row();
    return (int)($x[0] ?? 0);
}

$g = ez_igreja();
$congs   = pz_conta("SELECT COUNT(*) FROM tb_congregacao");
$membros = pz_conta("SELECT COUNT(*) FROM tb_membro");
$users   = pz_conta("SELECT COUNT(*) FROM tb_usuario WHERE usu_nivel <> 1");
$caixas  = pz_conta("SELECT COUNT(*) FROM tb_tipo_caixa WHERE caixa_status = 1");
$codE    = pz_conta("SELECT COUNT(*) FROM tb_codigo_entrada");
$codS    = pz_conta("SELECT COUNT(*) FROM tb_codigo_saida");
$lanc    = pz_conta("SELECT COUNT(*) FROM tb_entrada") + pz_conta("SELECT COUNT(*) FROM tb_saida");
$deps    = pz_conta("SELECT COUNT(*) FROM tb_departamento");

$faltaIgreja = array();
foreach (array('nome' => 'nome', 'sigla' => 'sigla', 'cidade' => 'cidade', 'cnpj' => 'CNPJ', 'endereco' => 'endereço') as $k => $r)
    if (trim((string)($g[$k] ?? '')) === '') $faltaIgreja[] = $r;

$escola = is_file(EZ_RAIZ . '/escola/_ativo.php');
$temEscola = is_dir(EZ_RAIZ . '/escola');

/* cada passo: titulo, se esta pronto, o que dizer, para onde ir, e se e essencial */
$passos = array();
$passos[] = array('Dados da igreja', empty($faltaIgreja),
    $faltaIgreja ? 'Falta preencher: ' . implode(', ', $faltaIgreja) . '.' : 'Nome, sigla, cidade e documentos preenchidos.',
    'painel-igreja.php', true);
$passos[] = array('Congregações', $congs > 0,
    $congs > 0 ? ($congs === 1 ? 'Uma congregação cadastrada — a sede.' : $congs . ' congregações cadastradas.')
               : 'Nenhuma congregação cadastrada. Sem isso, membros e lançamentos não têm onde ficar, e as transferências não funcionam.',
    '../admin/listar-congregacoes', true);
$passos[] = array('Caixas da tesouraria', $caixas > 0,
    $caixas > 0 ? $caixas . ' caixas ativos (Igreja, Missões, EBD e outros).' : 'Nenhum caixa ativo.',
    '../admin/gerenciar-codigos', true);
$passos[] = array('Códigos de operação', ($codE > 0 && $codS > 0),
    ($codE > 0 && $codS > 0) ? $codE . ' códigos de entrada e ' . $codS . ' de saída.' : 'Faltam os códigos que classificam dízimos, ofertas e despesas.',
    '../admin/gerenciar-codigos', true);
$passos[] = array('Membros', $membros > 0,
    $membros > 0 ? $membros . ' membros cadastrados.' : 'Nenhum membro ainda. É por aqui que começa a secretaria.',
    '../admin/cadastrar-membro', false);
$passos[] = array('Acessos das congregações', $users > 0,
    $users > 0 ? $users . ' usuários além do pastor.' : 'Só existe o acesso do pastor. Crie o login do tesoureiro e da secretária de cada congregação.',
    '../admin/usuarios', false);
$passos[] = array('Departamentos', $deps > 0,
    $deps > 0 ? $deps . ' departamentos.' : 'Nenhum departamento. Dá para criar Mocidade, Círculo de Oração e outros, com líder e caixa próprios.',
    '../admin/departamentos', false);
if ($temEscola) {
    $passos[] = array('Escola Dominical', $escola,
        $escola ? 'Liberada e funcionando.' : 'Ainda fechada. Precisa do serial para esta igreja.',
        'painel-escola.php', false);
}
$passos[] = array('Primeira cópia de segurança', is_file(EZ_RAIZ . '/_ezequias/historico/backup-feito.txt'),
    'Baixe uma cópia do banco e guarde fora do servidor. Depois repita de vez em quando.',
    'painel-backup.php', false);

$prontos = 0; $faltamEssenciais = 0;
foreach ($passos as $p) { if ($p[1]) $prontos++; elseif ($p[4]) $faltamEssenciais++; }
$total = count($passos);
$pct = $total ? round($prontos * 100 / $total) : 0;
function h5($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); }
?><!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Primeiros passos</title>
<style>
:root{--ind:#4f46e5;--bd:#e5e7eb;--tx:#1f2937;--mut:#6b7280;--bg:#f8fafc;--ok:#047857}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--tx);font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;font-size:15px;line-height:1.5}
.wrap{max-width:760px;margin:0 auto;padding:18px}
h1{font-size:21px;margin:0 0 4px}
.sub{color:var(--mut);font-size:13px;margin:0 0 16px}
.voltar{float:right;color:var(--ind);text-decoration:none;font-weight:600;font-size:14px}
.cartao{background:#fff;border:1px solid var(--bd);border-radius:14px;padding:18px;margin-bottom:16px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
.barra{height:9px;background:#e5e7eb;border-radius:999px;overflow:hidden;margin:10px 0 6px}
.barra i{display:block;height:100%;background:linear-gradient(90deg,#4f46e5,#7c3aed)}
.resumo{font-size:13px;color:var(--mut)}
.passo{display:flex;gap:13px;align-items:flex-start;padding:14px 0;border-bottom:1px solid #f1f5f9}
.passo:last-child{border-bottom:0}
.marca{flex:0 0 24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;margin-top:1px}
.marca.sim{background:#d1fae5;color:var(--ok)}
.marca.nao{background:#fee2e2;color:#b91c1c}
.marca.opc{background:#f1f5f9;color:var(--mut)}
.passo b{display:block;font-size:15px}
.passo p{margin:2px 0 0;font-size:13px;color:var(--mut)}
.passo a{font-size:13px;color:var(--ind);font-weight:600;text-decoration:none;white-space:nowrap;margin-left:auto;align-self:center}
.chip{display:inline-block;font-size:10px;font-weight:700;text-transform:uppercase;padding:1px 7px;border-radius:999px;background:#fef3c7;color:#92400e;margin-left:6px;vertical-align:1px}
.tudo{text-align:center;padding:26px 16px}
.tudo b{font-size:17px;color:var(--ok)}
</style>
</head><body><div class="wrap">

<a class="voltar" href="../admin/index">&larr; Voltar</a>
<h1>Primeiros passos</h1>
<p class="sub">O que já está de pé nesta instalação e o que ainda falta.</p>

<div class="cartao">
  <div class="barra"><i style="width:<?= (int)$pct ?>%"></i></div>
  <div class="resumo">
    <?= (int)$prontos ?> de <?= (int)$total ?> itens prontos.
    <?php if ($faltamEssenciais): ?>
      <b style="color:#b91c1c"><?= (int)$faltamEssenciais ?> <?= $faltamEssenciais === 1 ? 'item essencial' : 'itens essenciais' ?> ainda faltando.</b>
    <?php else: ?>
      <b style="color:var(--ok)">O essencial está todo configurado.</b>
    <?php endif; ?>
  </div>
</div>

<div class="cartao">
  <?php foreach ($passos as $p):
    list($titulo, $ok, $texto, $link, $essencial) = $p;
    $classe = $ok ? 'sim' : ($essencial ? 'nao' : 'opc');
    $icone  = $ok ? '&#10003;' : ($essencial ? '!' : '&middot;'); ?>
    <div class="passo">
      <div class="marca <?= $classe ?>"><?= $icone ?></div>
      <div style="flex:1">
        <b><?= h5($titulo) ?><?php if (!$ok && $essencial): ?><span class="chip">essencial</span><?php endif; ?></b>
        <p><?= h5($texto) ?></p>
      </div>
      <?php if (!$ok): ?><a href="<?= h5($link) ?>">Resolver &rarr;</a><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($lanc > 0): ?>
<div class="cartao">
  <div class="tudo"><b>A igreja já está usando o sistema.</b>
    <p class="resumo"><?= number_format($lanc, 0, ',', '.') ?> lançamentos no caixa até agora.</p></div>
</div>
<?php endif; ?>

</div></body></html>
