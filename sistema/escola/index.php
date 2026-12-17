<?php
// Tela inicial do app da EBD (nova — 01/11/2026). A tela antiga ficou em index_antigo.php.
require_once __DIR__ . '/app/nucleo.php';
global $conn;
$classes = array();
try {
  $r = $conn->query("SELECT id, nome_classe FROM classes ORDER BY nome_classe");
  while ($x = $r->fetch_assoc()) $classes[] = $x;
} catch (Throwable $e) { }
$u = function_exists('eu') ? eu() : array();
$logado = !empty($u['nivel']);
$ICONE = 'assets/icone-192.png';
function ix_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function ix_icone($n) {
  $n = mb_strtoupper((string)$n, 'UTF-8');
  if (preg_match('/INFANT|CRIAN|KIDS|BERÇ|BERC|PRIMAR/u', $n)) return '🧒';
  if (preg_match('/ADOLES|JUNIOR|JUNIO/u', $n)) return '🧑‍🎓';
  if (preg_match('/JOVE|JUVENT/u', $n)) return '🙌';
  if (preg_match('/DOCEN|PROFESS|MESTRE/u', $n)) return '👩‍🏫';
  if (preg_match('/SENHOR|IRMÃ|IRMA|MULHER|FEMIN/u', $n)) return '🌸';
  if (preg_match('/VAR[ÕO]|HOMEN|MASCUL/u', $n)) return '🛡️';
  if (preg_match('/ADULT|CASA/u', $n)) return '👨‍👩‍👧';
  if (preg_match('/NOVO|DISCIP|CONVERT/u', $n)) return '🌱';
  return '📖';
}
$versao = @json_decode((string)@file_get_contents(__DIR__ . '/ebd-versao.json'), true);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0f2a44">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<title>EBD · @@SIGLA@@</title>
<link rel="manifest" href="manifest.json">
<?php if ($ICONE) { ?><link rel="icon" href="<?= ix_h($ICONE) ?>"><link rel="apple-touch-icon" href="<?= ix_h($ICONE) ?>"><?php } ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap">
<style>
:root{--azul:#0f2a44;--azul2:#1d4f7a;--acento:#f59e0b;--fundo:#eef2f7;--card:#fff;--tx:#0f172a;--mu:#64748b}
*{box-sizing:border-box;-webkit-tap-highlight-color:transparent}
html,body{margin:0}
body{font-family:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;background:var(--fundo);color:var(--tx);min-height:100vh}
.topo{position:relative;background:radial-gradient(120% 90% at 85% 0%,#2a6aa0 0%,var(--azul2) 35%,var(--azul) 75%);color:#fff;padding:calc(28px + env(safe-area-inset-top)) 20px 70px;overflow:hidden}
.topo:before{content:"";position:absolute;inset:0;background-image:radial-gradient(rgba(255,255,255,.08) 1px,transparent 1px);background-size:18px 18px;opacity:.6}
.topo .in{position:relative;max-width:560px;margin:0 auto;display:flex;align-items:center;gap:14px}
.logo{width:62px;height:62px;border-radius:18px;background:#fff;display:flex;align-items:center;justify-content:center;flex:0 0 auto;box-shadow:0 8px 24px rgba(0,0,0,.25);overflow:hidden}
.logo img{width:86%;height:86%;object-fit:contain}
.logo span{font-weight:800;color:var(--azul);font-size:20px}
.topo h1{margin:0;font-size:22px;font-weight:800;letter-spacing:-.01em;line-height:1.15}
.topo p{margin:4px 0 0;opacity:.85;font-size:13.5px}
.verso{position:relative;max-width:560px;margin:18px auto 0;font-size:13.5px;opacity:.9;border-left:3px solid var(--acento);padding-left:10px;font-style:italic}
main{max-width:560px;margin:-46px auto 0;padding:0 16px calc(28px + env(safe-area-inset-bottom));position:relative}
.aviso{display:none;align-items:center;gap:12px;background:#fff;border-radius:18px;padding:14px;margin-bottom:12px;box-shadow:0 8px 24px rgba(15,42,68,.12);border:1px solid #e2e8f0}
.aviso.on{display:flex}
.aviso .ic{width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex:0 0 auto;background:#e0f2fe}
.aviso.atual .ic{background:#fef3c7}
.aviso b{display:block;font-size:14.5px}.aviso small{color:var(--mu);font-size:12.5px;display:block;margin-top:2px}
.aviso .acao{margin-left:auto;display:flex;gap:6px;flex:0 0 auto}
.btn{border:0;border-radius:12px;padding:10px 14px;font:inherit;font-weight:700;font-size:14px;cursor:pointer;background:var(--azul);color:#fff;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
.btn.amarelo{background:var(--acento);color:#1f1300}
.btn.x{background:transparent;color:var(--mu);padding:8px}
.admin{display:flex;align-items:center;gap:14px;background:linear-gradient(135deg,#ffffff,#f8fafc);border-radius:20px;padding:16px 18px;text-decoration:none;color:var(--tx);box-shadow:0 10px 30px rgba(15,42,68,.14);border:1px solid #e2e8f0;margin-bottom:22px}
.admin .ic{width:46px;height:46px;border-radius:14px;background:var(--azul);color:#fff;display:flex;align-items:center;justify-content:center;font-size:20px;flex:0 0 auto}
.admin b{font-size:16px;display:block}.admin small{color:var(--mu)}
.admin .seta,.classe .seta{margin-left:auto;color:#94a3b8;font-size:22px}
h2{font-size:12.5px;letter-spacing:.12em;color:var(--mu);margin:0 4px 10px;font-weight:800;text-transform:uppercase}
.classes{display:grid;grid-template-columns:1fr;gap:10px}
.classe{display:flex;align-items:center;gap:14px;background:var(--card);border-radius:18px;padding:14px 16px;text-decoration:none;color:var(--tx);box-shadow:0 1px 3px rgba(15,23,42,.06);border:1px solid #e8edf3;transition:transform .12s, box-shadow .12s}
.classe:active{transform:scale(.98)}
.classe:hover{box-shadow:0 8px 20px rgba(15,42,68,.12)}
.classe .ic{width:48px;height:48px;border-radius:14px;background:#eef4fb;display:flex;align-items:center;justify-content:center;font-size:24px;flex:0 0 auto}
.classe b{font-size:15.5px;font-weight:700;text-transform:uppercase;letter-spacing:.02em}
.classe small{display:block;color:var(--mu);font-size:12.5px;margin-top:2px;font-weight:500;text-transform:none;letter-spacing:0}
.rodape{text-align:center;color:#94a3b8;font-size:12px;margin-top:22px}
.ios{display:none;position:fixed;left:12px;right:12px;bottom:calc(12px + env(safe-area-inset-bottom));background:#0f172a;color:#fff;border-radius:16px;padding:14px 16px;font-size:14px;z-index:20;box-shadow:0 10px 30px rgba(0,0,0,.35)}
.ios.on{display:block}.ios button{float:right;background:none;border:0;color:#cbd5e1;font-size:18px}
@media (min-width:800px){ main{max-width:760px} .topo .in,.verso{max-width:760px} .classes{grid-template-columns:1fr 1fr} }
</style>
</head>
<body>
<header class="topo">
  <div class="in">
    <div class="logo"><?php if ($ICONE) { ?><img src="<?= ix_h($ICONE) ?>" alt="@@SIGLA@@"><?php } else { ?><span>EBD</span><?php } ?></div>
    <div><h1>Escola Bíblica Dominical</h1><p>@@IGREJA_NOME_CURTO@@</p></div>
  </div>
  <div class="verso">“Examinais as Escrituras… são elas que de mim testificam.” — João 5:39</div>
</header>
<main>
  <div class="aviso atual" id="avAtual"><div class="ic">✨</div><div><b>Nova atualização disponível</b><small id="avNotas">Toque em atualizar para usar a versão mais nova.</small></div><div class="acao"><button class="btn amarelo" id="btAtual">Atualizar</button></div></div>
  <div class="aviso" id="avInstalar"><div class="ic">📲</div><div><b>Instale o app da EBD</b><small>Abre direto da tela inicial, mais rápido para a chamada.</small></div><div class="acao"><button class="btn" id="btInstalar">Instalar</button><button class="btn x" id="btFechar" aria-label="Fechar">✕</button></div></div>

  <?php if ($logado) { ?>
  <a class="admin" href="login_router.php"><div class="ic">➜</div><div><b>Continuar</b><small>Você já está conectado<?= !empty($u['nome']) ? ' como ' . ix_h($u['nome']) : '' ?></small></div><span class="seta">›</span></a>
  <?php } else { ?>
  <a class="admin" href="login.php"><div class="ic">🔐</div><div><b>Acesso administrativo</b><small>Secretaria, coordenação e direção</small></div><span class="seta">›</span></a>
  <?php } ?>

  <h2>Classes para chamada</h2>
  <div class="classes">
    <?php foreach ($classes as $c) { ?>
    <a class="classe" href="chamada.php?id=<?= (int)$c['id'] ?>"><div class="ic"><?= ix_icone($c['nome_classe']) ?></div><div><b><?= ix_h($c['nome_classe']) ?></b><small>Toque para entrar com o login da classe</small></div><span class="seta">›</span></a>
    <?php } ?>
    <?php if (!$classes) { ?><p style="color:#64748b">Nenhuma classe cadastrada.</p><?php } ?>
  </div>
  <div class="rodape">@@SIGLA@@ · EBD<?= !empty($versao['versao']) ? ' · versão ' . ix_h($versao['versao']) : '' ?></div>
</main>
<div class="ios" id="ios"><button onclick="this.parentNode.classList.remove('on')">✕</button><b>Instalar no iPhone:</b><br>toque em <b>Compartilhar</b> (□↑) e depois em <b>Adicionar à Tela de Início</b>.</div>
<script>
(function(){
  function ls(k,v){try{if(v===undefined)return localStorage.getItem(k);localStorage.setItem(k,v);}catch(e){return null;}}
  var instalado = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
  var reg = null;
  // Service worker (só registra o nosso se não houver outro já instalado)
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.getRegistrations().then(function(rs){
      var outro = rs.some(function(r){ var s=(r.active||r.waiting||r.installing||{}).scriptURL||''; return s && s.indexOf('/sw.js')<0 && s.indexOf('/sw-ebd.js')<0; });
      if (outro) { reg = rs[0]; return; }
      return navigator.serviceWorker.register('sw.js').then(function(r){ reg = r; });
    }).catch(function(){});
  }
  // Instalar
  var avI = document.getElementById('avInstalar'), adiado = null;
  var fechado = ls('ebd_instalar_fechado');
  window.addEventListener('beforeinstallprompt', function(e){ e.preventDefault(); adiado = e; if (!instalado && fechado !== '1') avI.classList.add('on'); });
  document.getElementById('btInstalar').onclick = function(){
    if (adiado) { adiado.prompt(); adiado.userChoice.then(function(){ avI.classList.remove('on'); adiado = null; }); return; }
    if (/iphone|ipad|ipod/i.test(navigator.userAgent)) { document.getElementById('ios').classList.add('on'); return; }
    alert('Para instalar: abra o menu do navegador (⋮) e toque em "Instalar app" ou "Adicionar à tela inicial".');
  };
  document.getElementById('btFechar').onclick = function(){ avI.classList.remove('on'); ls('ebd_instalar_fechado','1'); };
  if (!instalado && fechado !== '1') setTimeout(function(){ if (!adiado) avI.classList.add('on'); }, 2500);
  window.addEventListener('appinstalled', function(){ avI.classList.remove('on'); });
  // Atualização
  var avA = document.getElementById('avAtual');
  fetch('/ebd-versao.json?t=' + Date.now(), {cache:'no-store'}).then(function(r){ return r.json(); }).then(function(v){
    if (!v || !v.versao) return;
    var atual = ls('ebd_versao');
    if (!atual) { ls('ebd_versao', v.versao); return; }
    if (atual !== v.versao) {
      if (v.notas) document.getElementById('avNotas').textContent = v.notas;
      avA.classList.add('on');
      document.getElementById('btAtual').onclick = function(){
        this.textContent = 'Atualizando…'; this.disabled = true;
        var limpa = window.caches ? caches.keys().then(function(ks){ return Promise.all(ks.map(function(k){ return caches.delete(k); })); }) : Promise.resolve();
        limpa.then(function(){ return reg && reg.update ? reg.update().catch(function(){}) : null; }).then(function(){ ls('ebd_versao', v.versao); location.reload(); });
      };
    }
  }).catch(function(){});
})();
</script>
</body>
</html>
