<?php
/** Escola Dominical: libera o modulo com o serial, acompanha a licenca e liga/desliga. So o administrador geral. */
require_once dirname(__DIR__) . '/verificaSessao.php';
criarSessao();
if (!isset($_SESSION['nomeUsuario']) || (int) ($_SESSION['nivelUsuario'] ?? 0) !== 1) {
    header('Location: ../login'); exit;
}
require_once dirname(__DIR__) . '/bd/PDOConn.php';
require_once __DIR__ . '/escola-instalar.php';
require_once __DIR__ . '/licenca.php';

if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
$cx = @mysqli_connect(SERVER, USER, PASSWORD, DBNAME);
if ($cx) mysqli_set_charset($cx, 'utf8mb4');

$acao = $_POST['acao'] ?? '';
$relato = array(); $ok = null;

if ($cx && $acao === 'liberar') {
    list($okLic, $recado) = ez_lic_buscar($_POST['serial'] ?? '');
    $relato[] = $recado;
    if ($okLic) {
        list($okMod, $relMod) = ez_escola_ligar($cx);
        foreach ($relMod as $x) $relato[] = $x;
        $ok = $okMod;
    } else {
        $ok = false;
    }
}

if ($cx && $acao === 'conferir') {
    $e = ez_lic_estado('escola', true);
    if ($e['serial'] === '') { $ok = false; $relato[] = 'Ainda não há licença guardada para conferir.'; }
    else {
        list($okLic, $recado) = ez_lic_buscar($e['serial']);
        $ok = $okLic; $relato[] = $recado;
    }
}

if ($cx && $acao === 'desligar') { list($ok, $relato) = ez_escola_desligar($cx); }
if ($cx && $acao === 'religar')  { list($ok, $relato) = ez_escola_ligar($cx); }

$lic = ez_lic_estado('escola', true);
$ligada = is_file(EZ_ESCOLA_DIR . '/_ativo.php');
$ativa = $ligada && !empty($lic['liberada']);
$tabelas = $cx ? ez_escola_tabelas($cx) : 0;
$temCodigo = is_file(EZ_ESCOLA_DIR . '/index.php');
$g = ez_igreja();
$nomeIgreja = !empty($g['nome_curto']) ? $g['nome_curto'] : (!empty($g['nome']) ? $g['nome'] : 'esta igreja');

$conta = array();
if ($cx && $ativa) {
    foreach (array('alunos' => 'alunos', 'classes' => 'classes', 'professores' => 'professores',
                   'registros_presenca' => 'presenças registradas') as $t => $rotulo) {
        $r = @$cx->query("SELECT COUNT(*) n FROM `$t`");
        if ($r && ($x = $r->fetch_assoc())) $conta[$rotulo] = (int)$x['n'];
    }
}
function pe_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?><!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Escola Dominical</title>
<style>
 :root{--azul:#1e3a8a;--azul2:#2563eb;--cinza:#f1f5f9}
 *{box-sizing:border-box} body{margin:0;background:var(--cinza);color:#0f172a;
   font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}
 .capa{background:var(--azul);color:#fff;padding:22px 20px}
 .capa h1{margin:0;font-size:20px} .capa a{color:#c7d2fe;font-size:13px;text-decoration:none}
 .caixa{max-width:720px;margin:18px auto 40px;background:#fff;border-radius:12px;
   box-shadow:0 6px 18px rgba(15,23,42,.08);padding:24px}
 h2{font-size:16px;color:var(--azul);margin:22px 0 10px;padding-bottom:7px;border-bottom:2px solid var(--cinza)}
 h2:first-child{margin-top:0}
 .linha{display:flex;justify-content:space-between;gap:10px;padding:7px 0;border-bottom:1px solid var(--cinza);font-size:15px}
 .nova{background:#eff6ff;border-left:4px solid var(--azul2);padding:12px 14px;border-radius:6px;margin:12px 0}
 .igual{background:#f0fdf4;border-left:4px solid #16a34a;padding:12px 14px;border-radius:6px;margin:12px 0}
 .ruim{background:#fef2f2;border-left:4px solid #dc2626;padding:12px 14px;border-radius:6px;margin:12px 0}
 .atencao{background:#fffbeb;border-left:4px solid #d97706;padding:12px 14px;border-radius:6px;margin:12px 0}
 button{padding:11px 18px;background:var(--azul);color:#fff;border:0;border-radius:8px;
   font-size:15px;font-weight:600;cursor:pointer;font-family:inherit} button:hover{background:var(--azul2)}
 button.fraco{background:#fff;color:#334155;border:1px solid #cbd5e1}
 button.fraco:hover{background:#f8fafc}
 button.perigo{background:#fff;color:#b91c1c;border:1px solid #fecaca}
 button.perigo:hover{background:#fef2f2}
 ul{margin:8px 0 0 18px;padding:0} li{margin:3px 0;font-size:14px}
 .obs{font-size:13px;color:#64748b;margin-top:6px}
 a.abrir{display:inline-block;margin-top:10px;background:#16a34a;color:#fff;text-decoration:none;
   padding:11px 18px;border-radius:8px;font-weight:600}
 input.serial{width:100%;max-width:330px;padding:13px 14px;border:2px solid #cbd5e1;border-radius:9px;
   font:700 20px/1.2 ui-monospace,Menlo,Consolas,monospace;letter-spacing:.09em;text-transform:uppercase;text-align:center}
 input.serial:focus{outline:0;border-color:var(--azul2)}
</style></head><body>
<div class="capa"><h1>Escola Dominical</h1><a href="../admin/">voltar para a Central</a></div>
<div class="caixa">

<?php if ($ok !== null): ?>
  <div class="<?= $ok ? 'igual' : 'ruim' ?>"><b><?= $ok ? 'Pronto.' : 'Não deu certo.' ?></b>
    <ul><?php foreach ($relato as $r) echo '<li>' . pe_h($r) . '</li>'; ?></ul>
  </div>
<?php endif; ?>

<?php if (!$cx): ?>
  <div class="ruim">Não consegui falar com o banco de dados agora. Tente de novo daqui a pouco.</div>

<?php elseif (!$temCodigo): ?>
  <div class="ruim"><b>O módulo não veio neste pacote.</b>
    <div class="obs">A pasta <code>escola/</code> não está no sistema. Atualize o sistema e volte aqui.</div></div>

<?php elseif ($ativa): ?>

  <h2>Situação</h2>
  <div class="linha"><span>Escola Dominical</span><b>aberta</b></div>
  <div class="linha"><span>Licença</span><b><?= pe_h($lic['igreja'] ?: $nomeIgreja) ?></b></div>
  <?php if (!empty($lic['vence_em'])): ?>
    <div class="linha"><span>Vence em</span><b><?= pe_h(date('d/m/Y', strtotime($lic['vence_em']))) ?></b></div>
  <?php endif; ?>
  <div class="linha"><span>Serial</span><b><?= pe_h($lic['serial']) ?></b></div>
  <?php foreach ($conta as $rotulo => $n): ?>
    <div class="linha"><span>Total de <?= pe_h($rotulo) ?></span><b><?= $n ?></b></div>
  <?php endforeach; ?>

  <?php if ($lic['situacao'] === 'vence_logo' || $lic['situacao'] === 'carencia'): ?>
    <div class="atencao"><b><?= pe_h($lic['recado']) ?></b>
      <div class="obs">O sistema tenta renovar sozinho, uma vez por dia. Se já estiver pago, não precisa fazer nada —
        mas você pode conferir agora pelo botão abaixo.</div>
      <form method="post" style="margin-top:10px"><input type="hidden" name="acao" value="conferir">
        <button type="submit">Conferir a licença agora</button></form>
    </div>
  <?php else: ?>
    <div class="igual"><b>A Escola Dominical está funcionando.</b>
      <div class="obs">Quem entra no sistema como administrador ou secretário abre a Escola com um clique,
        sem digitar senha de novo. Professores e coordenadores entram pelo login da própria Escola.</div>
      <a class="abrir" href="../escola/entrar.php">Abrir a Escola Dominical</a>
    </div>
  <?php endif; ?>

  <h2>Licença</h2>
  <form method="post" style="display:inline-block;margin-right:6px">
    <input type="hidden" name="acao" value="conferir"><button class="fraco" type="submit">Conferir agora</button>
  </form>
  <span class="obs">Use depois de renovar, para o sistema pegar a data nova na hora.</span>

  <h2>Desligar</h2>
  <p>Desligar esconde a Escola e fecha o endereço <code>/escola</code>.
     <b>Nada é apagado</b>: alunos, chamadas, ofertas e certificados continuam guardados,
     e voltam assim que você ligar de novo. A licença também continua valendo.</p>
  <form method="post" onsubmit="return confirm('Desligar a Escola Dominical? Nenhum dado será apagado.')">
    <input type="hidden" name="acao" value="desligar">
    <button class="perigo" type="submit">Desligar a Escola Dominical</button>
  </form>

<?php elseif (!empty($lic['liberada']) && !$ligada): ?>

  <div class="nova"><b>A licença está em dia, mas a Escola está desligada.</b>
    <?php if (!empty($lic['vence_em'])): ?>
      <div class="obs">Licença de <?= pe_h($lic['igreja']) ?>, válida até <?= pe_h(date('d/m/Y', strtotime($lic['vence_em']))) ?>.</div>
    <?php endif; ?>
    <form method="post" style="margin-top:12px"><input type="hidden" name="acao" value="religar">
      <button type="submit">Ligar a Escola Dominical</button></form>
  </div>

<?php else: ?>

  <h2>Liberar para <?= pe_h($nomeIgreja) ?></h2>

  <?php if (in_array($lic['situacao'], array('vencida', 'carencia', 'outro_endereco', 'invalida'), true)): ?>
    <div class="atencao"><b><?= pe_h($lic['recado']) ?></b></div>
  <?php endif; ?>

  <div class="nova">
    <p style="margin:0">A Escola Dominical é um módulo à parte do sistema. Ela já veio instalada aqui,
      mas só abre com o serial de liberação. Ligada, a igreja passa a ter:</p>
    <ul>
      <li>chamada da Escola Dominical pelo celular, classe por classe;</li>
      <li>alunos ligados ao cadastro de membros da própria igreja;</li>
      <li>oferta de cada domingo caindo direto no caixa da EBD;</li>
      <li>matrícula por trimestre, escala de professores, crachás e certificados;</li>
      <li>relatórios de frequência, faltosos e aniversariantes.</li>
    </ul>
  </div>

  <form method="post">
    <input type="hidden" name="acao" value="liberar">
    <p style="margin-bottom:6px"><b>Digite o serial que você recebeu</b></p>
    <input class="serial" type="text" name="serial" placeholder="ESC-AB12-CD34-EF56"
           autocomplete="off" autocapitalize="characters" spellcheck="false" required autofocus>
    <div class="obs">Pode digitar com ou sem os traços, maiúscula ou minúscula.
      O serial se prende a este endereço (<?= pe_h(ez_lic_host()) ?>) na primeira vez que for usado.</div>
    <p><button type="submit">Liberar a Escola Dominical</button></p>
  </form>

  <?php if ($tabelas > 0): ?>
    <div class="obs">Esta igreja já teve a Escola aberta antes: os dados continuam guardados aqui e voltam
      assim que a licença for aceita.</div>
  <?php endif; ?>

  <p class="obs">Ainda não tem o serial? Fale com quem entregou o sistema.</p>

<?php endif; ?>
</div></body></html>
