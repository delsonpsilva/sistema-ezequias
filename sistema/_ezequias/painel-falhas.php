<?php
/** Falhas do sistema — só para o administrador geral. */
require_once dirname(__DIR__) . '/verificaSessao.php';
criarSessao();
if (!isset($_SESSION['nomeUsuario']) || (int) ($_SESSION['nivelUsuario'] ?? 0) !== 1) {
    header('Location: ../login'); exit;
}
require_once dirname(__DIR__) . '/conf.php';
require_once __DIR__ . '/nucleo.php';
require_once __DIR__ . '/diario.php';

$aviso = '';
if (($_POST['acao'] ?? '') === 'limpar') {
    $aviso = ez_falhas_limpar() ? 'Diário de falhas limpo.' : 'Não consegui apagar o arquivo do diário.';
}
$falhas = ez_falhas(80);
$recentes = ez_falhas_recentes(48);
function h3($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); }
function amigavel($erro) {
    $e = mb_strtolower($erro, 'UTF-8');
    if (strpos($e, 'syntax') !== false)            return 'Comando mal formado — normalmente um campo que ficou vazio onde o sistema esperava um número.';
    if (strpos($e, 'duplicate') !== false)         return 'Registro repetido — já existe outro com o mesmo valor único.';
    if (strpos($e, "doesn't exist") !== false)     return 'Tabela ou coluna que o sistema procurou e não existe no banco. Pode faltar uma atualização.';
    if (strpos($e, 'unknown column') !== false)    return 'Coluna que o sistema procurou e não existe. Pode faltar uma atualização.';
    if (strpos($e, 'foreign key') !== false)       return 'Depende de outro registro que não existe mais.';
    if (strpos($e, 'out of range') !== false)      return 'Valor maior do que o campo comporta.';
    if (strpos($e, 'incorrect') !== false)         return 'Valor em formato que o campo não aceita (data, número).';
    return '';
}
?><!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Falhas do sistema</title>
<style>
:root{--ind:#4f46e5;--bd:#e5e7eb;--tx:#1f2937;--mut:#6b7280;--bg:#f8fafc}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--tx);font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;font-size:15px;line-height:1.5}
.wrap{max-width:1000px;margin:0 auto;padding:18px}
h1{font-size:21px;margin:0 0 4px}
.sub{color:var(--mut);font-size:13px;margin:0 0 16px}
.voltar{float:right;color:var(--ind);text-decoration:none;font-weight:600;font-size:14px}
.cartao{background:#fff;border:1px solid var(--bd);border-radius:14px;padding:18px;margin-bottom:16px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
.aviso{padding:12px 14px;border-radius:10px;margin-bottom:16px;font-size:14px;border:1px solid;background:#ecfdf5;border-color:#a7f3d0;color:#065f46}
.nota{background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;border-radius:10px;padding:12px 14px;font-size:13px;line-height:1.55;margin-bottom:16px}
.alerta{background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:10px;padding:12px 14px;font-size:14px;margin-bottom:16px}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;font-size:11px;text-transform:uppercase;color:var(--mut);padding:8px 10px;border-bottom:2px solid var(--bd)}
td{padding:10px;border-bottom:1px solid #f1f5f9;vertical-align:top}
.q{white-space:nowrap;color:var(--mut)}
.cmd{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12px;background:#f1f5f9;padding:1px 6px;border-radius:5px}
.exp{color:#92400e;font-size:12px;margin-top:3px}
.err{color:var(--mut);font-size:12px;margin-top:3px}
.vazio{text-align:center;padding:40px 16px;color:var(--mut)}
button{padding:9px 16px;border:1px solid var(--bd);border-radius:9px;background:#fff;color:var(--tx);font-size:14px;font-weight:600;cursor:pointer;font-family:inherit}
</style>
</head><body><div class="wrap">

<a class="voltar" href="../admin/index">&larr; Voltar</a>
<h1>Falhas do sistema</h1>
<p class="sub">Quando uma tela não consegue gravar, o motivo fica anotado aqui.</p>

<?php if ($aviso): ?><div class="aviso"><?= h3($aviso) ?></div><?php endif; ?>

<?php if (function_exists('ez_diario_grava') && !ez_diario_grava()): ?>
  <div class="alerta"><b>O diário não está conseguindo gravar.</b>
  A pasta <code>_ezequias</code> precisa de permissão de escrita, senão as falhas se perdem
  e esta tela fica vazia mesmo quando algo dá errado.</div>
<?php endif; ?>

<?php if ($recentes): ?>
  <div class="alerta"><b><?= (int)$recentes ?> <?= $recentes === 1 ? 'falha' : 'falhas' ?> nas últimas 48 horas.</b>
    Vale conferir se alguém da igreja ficou sem conseguir lançar alguma coisa.</div>
<?php endif; ?>

<div class="nota">
  Esta lista guarda o tipo do comando, a tabela, a tela e o motivo — <b>nunca o que foi digitado</b>.
  Nomes, valores e documentos das pessoas não entram aqui.
</div>

<div class="cartao">
  <?php if (!$falhas): ?>
    <div class="vazio"><p><b>Nenhuma falha registrada.</b><br>É o que se espera de um sistema saudável.</p></div>
  <?php else: ?>
    <table>
      <thead><tr><th>Quando</th><th>Onde</th><th>O que falhou</th><th>Quem estava usando</th></tr></thead>
      <tbody>
        <?php foreach ($falhas as $f): $exp = amigavel($f['erro']); ?>
          <tr>
            <td class="q"><?= h3($f['quando']) ?></td>
            <td><?= h3($f['tela']) ?><div class="err"><?= h3($f['versao']) ?></div></td>
            <td>
              <span class="cmd"><?= h3($f['comando']) ?></span>
              <?php if ($exp): ?><div class="exp"><?= h3($exp) ?></div><?php endif; ?>
              <div class="err"><?= h3($f['erro']) ?></div>
            </td>
            <td class="q"><?= h3($f['quem']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <form method="post" style="margin-top:16px" onsubmit="return confirm('Apagar o diário de falhas?')">
      <input type="hidden" name="acao" value="limpar">
      <button type="submit">Limpar o diário</button>
    </form>
  <?php endif; ?>
</div>

</div></body></html>
