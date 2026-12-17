<?php
// Telão de aniversariantes do dia (para o projetor da igreja). Abre só com o link que tem a chave.
require_once __DIR__ . '/_tema/config.php';
$k = (string)($_GET['k'] ?? '');
if (!telao_chave_ok($k)) { http_response_code(403); echo '<!DOCTYPE html><meta charset="utf-8"><body style="font-family:sans-serif;background:#111;color:#fff;display:flex;align-items:center;justify-content:center;height:100vh;margin:0"><p>Link do telão inválido. Peça o link atualizado na secretaria.</p>'; exit; }
// Período: p=hoje | semana (de segunda a domingo; no domingo, a semana que passou) | mes ; cong: 0 = todas, -1 = todas menos a sede, N = uma congregação
$p = in_array($_GET['p'] ?? '', array('hoje', 'semana', 'mes'), true) ? $_GET['p'] : (!empty($_GET['semana']) ? 'semana7' : 'hoje');
$cong = (int)($_GET['cong'] ?? 0);
$sede = (int)(cfg_get('dem_sede') ?: 1);
$diasSem = array('domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado');
$hojeT = strtotime(date('Y-m-d'));
if ($p === 'mes') {
  $mesT = max(1, min(12, (int)($_GET['mes'] ?? date('n'))));
  $datas = array(); $ult = (int)date('t', mktime(0, 0, 0, $mesT, 1, (int)date('Y')));
  for ($d = 1; $d <= $ult; $d++) $datas[] = mktime(0, 0, 0, $mesT, $d, (int)date('Y'));
} elseif ($p === 'semana' || $p === 'semana7') {
  // SEGUNDA_A_DOMINGO_OK: semana de segunda a domingo. No domingo mostra a semana que passou (segunda passada até hoje).
  $ini = strtotime('-' . (((int)date('w') + 6) % 7) . ' day', $hojeT);
  $datas = array(); for ($i = 0; $i <= 6; $i++) $datas[] = strtotime("+$i day", $ini);
} else { $datas = array($hojeT); }
$lista = array();
foreach ($datas as $t) {
  foreach (telao_aniversariantes((int)date('j', $t), (int)date('n', $t)) as $r) {
    if ($cong > 0 || $cong === -1) {
      $idc = (int)tema_valor("SELECT comp_congregacao FROM tb_complemento WHERE comp_idMembro = ? ORDER BY 1 DESC LIMIT 1", array($r['idMembro']));
      if ($cong > 0 && $idc !== $cong) continue;
      if ($cong === -1 && $idc === $sede) continue;
    }
    $r['quando'] = $t === $hojeT ? 'Hoje' : ($p === 'mes' ? date('j', $t) . ' de ' . tema_mes_nome(date('n', $t)) : $diasSem[(int)date('w', $t)] . ', ' . date('d/m', $t));
    $lista[] = $r;
  }
}
$nomeCong = $cong > 0 ? (string)tema_valor("SELECT cong_nome FROM tb_congregacao WHERE idCongregacao = ?", array($cong)) : ($cong === -1 ? 'Congregações' : '');
$rotulo = $p === 'mes' ? 'de ' . tema_mes_nome($mesT) : ($p === 'hoje' ? 'de hoje' : 'da semana');
$vazio = $p === 'mes' ? 'Não temos aniversariantes em ' . tema_mes_nome($mesT) : ($p === 'hoje' ? 'Hoje não temos aniversariantes' : 'Não temos aniversariantes nesta semana');
$tit = function ($n) { return mb_convert_case(mb_strtolower(trim((string)$n), 'UTF-8'), MB_CASE_TITLE, 'UTF-8'); };
$seg = max(4, min(60, (int)($_GET['s'] ?? 8)));
?><!DOCTYPE html><html lang="pt-br"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Aniversariantes · @@SIGLA@@</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;700;800&family=Great+Vibes&display=swap">
<style>
*{box-sizing:border-box}html,body{margin:0;height:100%;overflow:hidden;background:#0b0620;color:#fff;font-family:'Plus Jakarta Sans',system-ui,sans-serif}
.bg{position:fixed;inset:0;background:radial-gradient(circle at 15% 20%,#4f46e5 0,transparent 45%),radial-gradient(circle at 85% 85%,#db2777 0,transparent 45%),radial-gradient(circle at 80% 15%,#f97316 0,transparent 35%),linear-gradient(135deg,#1e1b4b,#3b0764)}
.conf{position:fixed;inset:0;pointer-events:none}
.topo{position:fixed;top:3vh;left:4vw;right:4vw;display:flex;align-items:center;justify-content:space-between;z-index:3}
.topo .m{display:flex;align-items:center;gap:1.4vw}.topo img{height:9vh;background:#fff;border-radius:50%;padding:.6vh}.topo b{font-size:2.6vh;letter-spacing:.1em}.topo small{display:block;font-size:1.8vh;opacity:.8;letter-spacing:0}
.topo .d{font-size:2.4vh;opacity:.85}
.slide{position:fixed;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:14vh 6vw 10vh;opacity:0;transform:scale(.96);transition:opacity .9s,transform .9s;z-index:2}
.slide.on{opacity:1;transform:none}
.parab{font-family:'Great Vibes',cursive;font-size:11vh;line-height:1;margin:0 0 3vh;color:#fde68a;text-shadow:0 .6vh 3vh rgba(0,0,0,.35)}
.foto{width:30vh;height:30vh;border-radius:50%;object-fit:cover;border:1vh solid rgba(255,255,255,.9);box-shadow:0 2vh 6vh rgba(0,0,0,.45);background:linear-gradient(135deg,#6366f1,#ec4899);display:flex;align-items:center;justify-content:center;font-size:11vh;font-weight:800}
.nome{font-size:8vh;font-weight:800;margin:4vh 0 1.4vh;line-height:1.05;text-shadow:0 .5vh 2vh rgba(0,0,0,.35)}
.cong{font-size:3.4vh;opacity:.9}.quando{display:inline-block;margin-top:2.4vh;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.3);padding:1vh 2.6vw;border-radius:99px;font-size:2.8vh;font-weight:700}
.verso{position:fixed;bottom:4vh;left:0;right:0;text-align:center;font-size:2.5vh;opacity:.85;z-index:3;font-style:italic}
.pontos{position:fixed;bottom:9vh;left:0;right:0;display:flex;justify-content:center;gap:1vh;z-index:3}.pontos i{width:1.2vh;height:1.2vh;border-radius:50%;background:rgba(255,255,255,.35)}.pontos i.on{background:#fff}
.bt{position:fixed;top:50%;z-index:4;border:0;background:rgba(255,255,255,.12);color:#fff;width:6vh;height:6vh;border-radius:50%;font-size:3vh;cursor:pointer;opacity:0;transition:opacity .3s}body:hover .bt{opacity:1}.bt.e{left:2vw}.bt.d{right:2vw}
.tela{position:fixed;right:2vw;bottom:2vh;z-index:4;border:0;background:rgba(255,255,255,.14);color:#fff;padding:1vh 1.4vw;border-radius:1vh;font-size:1.8vh;cursor:pointer;opacity:0;transition:opacity .3s}body:hover .tela{opacity:1}
</style></head><body>
<div class="bg"></div><canvas class="conf" id="cf"></canvas>
<div class="topo"><div class="m"><img src="_tema/img/logo-igreja.png" alt=""><div><b>@@SIGLA@@</b><small>@@IGREJA_NOME_CURTO@@</small></div></div><div class="d"><?= htmlspecialchars(tema_data_extenso()) ?><small style="display:block;text-align:right;font-size:2vh;opacity:.85">Aniversariantes <?= htmlspecialchars($rotulo . ($nomeCong ? ' · ' . mb_convert_case(mb_strtolower($nomeCong, 'UTF-8'), MB_CASE_TITLE, 'UTF-8') : '')) ?></small></div></div>
<?php if (!$lista) { ?>
  <div class="slide on"><p class="parab">Aniversariantes</p><div class="nome" style="font-size:6vh"><?= htmlspecialchars($vazio) ?></div><div class="cong">Deus abençoe a todos! 🙏</div></div>
<?php } else foreach ($lista as $i => $r) { $f = ($r['foto'] && stripos($r['foto'], 'default') === false && is_file(__DIR__ . '/' . ltrim($r['foto'], './'))) ? ltrim($r['foto'], './') : ''; ?>
  <div class="slide<?= $i === 0 ? ' on' : '' ?>">
    <p class="parab">Feliz aniversário!</p>
    <?php if ($f) { ?><img class="foto" src="<?= htmlspecialchars($f) ?>" alt=""><?php } else { ?><div class="foto"><?= htmlspecialchars(tema_iniciais($r['nome'])) ?></div><?php } ?>
    <div class="nome"><?= htmlspecialchars($tit($r['nome'])) ?></div>
    <div class="cong"><?= htmlspecialchars($r['cong'] ?: 'Templo Sede') ?></div>
    <div><span class="quando"><?= htmlspecialchars($r['quando']) ?></span></div>
  </div>
<?php } ?>
<div class="pontos"><?php if (count($lista) > 1) foreach ($lista as $i => $r) echo '<i' . ($i === 0 ? ' class="on"' : '') . '></i>'; ?></div>
<div class="verso">“Ensina-nos a contar os nossos dias, de tal maneira que alcancemos coração sábio.” — Salmos 90:12</div>
<?php if (count($lista) > 1) { ?><button class="bt e" onclick="ir(-1)">‹</button><button class="bt d" onclick="ir(1)">›</button><?php } ?>
<button class="tela" onclick="document.fullscreenElement?document.exitFullscreen():document.documentElement.requestFullscreen()">⛶ Tela cheia</button>
<script>
var S=document.querySelectorAll('.slide'),P=document.querySelectorAll('.pontos i'),a=0,T,seg=<?= $seg ?>;
function mostra(n){S[a].classList.remove('on');if(P[a])P[a].classList.remove('on');a=(n+S.length)%S.length;S[a].classList.add('on');if(P[a])P[a].classList.add('on');}
function ir(d){mostra(a+d);clearInterval(T);T=setInterval(function(){mostra(a+1)},seg*1000);}
if(S.length>1)T=setInterval(function(){mostra(a+1)},seg*1000);
document.addEventListener('keydown',function(e){if(e.key==='ArrowRight'||e.key===' ')ir(1);if(e.key==='ArrowLeft')ir(-1);if(e.key==='f')document.documentElement.requestFullscreen();});
// recarrega à meia-noite e a cada hora (novos cadastros)
setTimeout(function(){location.reload()},Math.min(3600e3,(new Date().setHours(24,0,5,0))-Date.now()));
// confetes
(function(){var c=document.getElementById('cf'),x=c.getContext('2d'),W,H,p=[],cores=['#fde68a','#f472b6','#60a5fa','#34d399','#f97316','#fff'];
function rs(){W=c.width=innerWidth;H=c.height=innerHeight;}rs();addEventListener('resize',rs);
for(var i=0;i<120;i++)p.push({x:Math.random()*W,y:Math.random()*H,r:3+Math.random()*5,v:.5+Math.random()*1.5,a:Math.random()*6,c:cores[i%cores.length]});
(function f(){x.clearRect(0,0,W,H);p.forEach(function(q){q.y+=q.v;q.a+=.02;q.x+=Math.sin(q.a)*.6;if(q.y>H){q.y=-10;q.x=Math.random()*W;}x.fillStyle=q.c;x.globalAlpha=.75;x.fillRect(q.x,q.y,q.r,q.r*1.6);});requestAnimationFrame(f);})();})();
</script>
</body></html>
