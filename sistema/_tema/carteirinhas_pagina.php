<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
// Tela de emissão das carteirinhas novas (usada pelas pastas admin, secretario e secretaria)
@include_once __DIR__ . '/../bd/ManipulaDados.php';
@include_once __DIR__ . '/../verificaSessao.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
verifica();
require_once __DIR__ . '/componentes.php';
require_once __DIR__ . '/carteirinha_pdf.php';
$nivel = (int)($_SESSION['nivelUsuario'] ?? 0);
$soCong = in_array($nivel, array(4, 5), true) ? (int)($_SESSION['congregacao'] ?? 0) : 0;
$congs = $soCong ? tema_linhas("SELECT idCongregacao, cong_nome FROM tb_congregacao WHERE idCongregacao = ?", array($soCong))
                 : tema_linhas("SELECT idCongregacao, cong_nome FROM tb_congregacao ORDER BY cong_nome");
$temas = cart_temas();
tema_inicio('Carteirinhas');
include $PASTA_AREA . '/Menu.php';
?>
<style>
.ct-temas{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px}
.ct-tema{position:relative;cursor:pointer;border:2px solid var(--borda);border-radius:14px;padding:8px;background:#fff;transition:border-color .15s,transform .15s}
.ct-tema:hover{transform:translateY(-2px)}
.ct-tema input{position:absolute;opacity:0}
.ct-tema.sel{border-color:var(--setor);box-shadow:0 0 0 4px color-mix(in srgb,var(--setor) 15%,transparent)}
.ct-mini{aspect-ratio:85.6/54;border-radius:8px;overflow:hidden;position:relative;box-shadow:0 2px 6px rgba(0,0,0,.12)}
.ct-mini .cab{height:24%;display:flex;align-items:center;gap:5px;padding:0 6px}
.ct-mini .cab i{width:14px;height:14px;border-radius:50%;background:#fff;display:block}
.ct-mini .cab b{height:4px;width:55%;border-radius:2px;display:block;opacity:.9}
.ct-mini .lin{position:absolute;left:36%;right:8%;height:7%;border-radius:3px}
.ct-mini .foto{position:absolute;left:5%;top:32%;width:24%;height:50%;border-radius:4px;background:#fff}
.ct-mini .tri{position:absolute;right:0;bottom:0;width:0;height:0;border-left:40px solid transparent}
.ct-nome{display:block;text-align:center;font-weight:700;font-size:12.5px;margin-top:6px}
.ct-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px}
.ct-chip{display:inline-flex;align-items:center;gap:6px;background:color-mix(in srgb,var(--setor) 10%,#fff);color:var(--texto);border-radius:999px;padding:5px 6px 5px 12px;font-size:12.5px;font-weight:600}
.ct-chip button{border:0;background:rgba(0,0,0,.08);border-radius:50%;width:20px;height:20px;line-height:20px;padding:0;cursor:pointer}
.ct-modo{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}
.ct-modo label{display:flex;align-items:center;gap:6px;border:1px solid var(--borda);border-radius:10px;padding:8px 12px;cursor:pointer;font-weight:600;color:var(--texto)}
</style>
    <div class="content-wrapper">
      <section class="content-header"><h1>Carteirinhas <small>modelo novo, só identificação</small></h1></section>
      <section class="content tp">
        <form method="post" action="carteirinha-pdf" target="_blank" id="fCart">
        <div class="tp-grid tp-g21">
          <div>
            <?php tema_card_ini('1. Para quem?', 'fa-users'); ?>
              <div class="ct-modo">
                <label><input type="radio" name="modo" value="lista" checked> Escolher membros</label>
                <label><input type="radio" name="modo" value="cong"> Uma congregação inteira</label>
              </div>
              <div id="mLista">
                <div style="position:relative">
                  <input id="busca" class="form-control" placeholder="Digite o nome, CPF ou nº do membro e clique para adicionar" autocomplete="off">
                  <div id="sug" style="display:none;position:absolute;left:0;right:0;top:44px;z-index:20;background:#fff;border:1px solid var(--borda);border-radius:12px;box-shadow:var(--sombra2);max-height:300px;overflow:auto"></div>
                </div>
                <div class="ct-chips" id="chips"></div>
                <small id="vazio" style="display:block;color:var(--texto3);margin-top:8px">Nenhum membro escolhido ainda.</small>
              </div>
              <div id="mCong" style="display:none">
                <select name="congregacao" class="form-control"><?php foreach ($congs as $c) echo '<option value="' . (int)$c['idCongregacao'] . '">' . tema_h($c['cong_nome']) . '</option>'; ?></select>
                <small style="color:var(--texto3)">Gera a carteirinha de todos os membros ativos da congregação.</small>
              </div>
            <?php tema_card_fim(); ?>
            <div style="height:22px"></div>
            <?php tema_card_ini('2. Escolha o modelo', 'fa-paint-brush'); ?>
              <div class="ct-temas">
              <?php $i = 0; foreach ($temas as $k => $t) { $c1 = $t['cab'][0]; $c2 = end($t['cab']); $cab = count($t['cab']) > 2 ? 'linear-gradient(90deg,' . implode(',', $t['cab']) . ')' : "linear-gradient(90deg,$c1,$c2)"; ?>
                <label class="ct-tema<?= $i === 0 ? ' sel' : '' ?>" data-t="<?= $k ?>">
                  <input type="radio" name="tema" value="<?= $k ?>"<?= $i++ === 0 ? ' checked' : '' ?>>
                  <div class="ct-mini" style="background:linear-gradient(180deg,<?= $t['corpo'][0] ?>,<?= $t['corpo'][1] ?>)">
                    <div class="cab" style="background:<?= $cab ?>;<?= $c1 === '#ffffff' ? 'border-bottom:2px solid ' . $t['destaque'] : '' ?>"><i style="<?= $c1 === '#ffffff' ? 'background:#e2e8f0' : '' ?>"></i><b style="background:<?= $t['cabtxt'] ?>"></b></div>
                    <div class="foto" style="border:2px solid <?= $t['destaque'] ?>"></div>
                    <div class="lin" style="top:36%;background:<?= $t['campo'] ?>"></div>
                    <div class="lin" style="top:50%;background:<?= $t['campo'] ?>"></div>
                    <div class="lin" style="top:64%;right:30%;background:<?= $t['campo'] ?>"></div>
                    <div class="tri" style="border-bottom:26px solid <?= $t['destaque'] ?>"></div>
                  </div>
                  <span class="ct-nome"><?= tema_h($t['nome']) ?></span>
                </label>
              <?php } ?>
              </div>
            <?php tema_card_fim(); ?>
          </div>
          <div>
            <?php tema_card_ini('3. Opções', 'fa-sliders'); ?>
              <p style="color:var(--texto2);font-size:13px;margin-top:0">Sempre saem: foto, nome, congregação, nº do membro, emissão, validade e QR Code de conferência. Por segurança, <b>RG, CPF, pai e mãe não aparecem mais</b>.</p>
              <label style="display:block;font-weight:600;color:var(--texto)"><input type="checkbox" name="cargo" value="1"> Mostrar o cargo (se tiver)</label>
              <label style="display:block;font-weight:600;color:var(--texto)"><input type="checkbox" name="nascimento" value="1"> Mostrar a data de nascimento</label>
              <label style="display:block;font-weight:600;color:var(--texto)"><input type="checkbox" name="batismo" value="1"> Mostrar a data de batismo</label>
              <div class="form-group" style="margin-top:14px"><label>Validade</label>
                <select name="anos" class="form-control"><option value="1">1 ano</option><option value="2">2 anos</option><option value="3" selected>3 anos</option><option value="5">5 anos</option></select></div>
              <div class="form-group"><label>Formato de impressão</label>
                <select name="formato" class="form-control"><option value="a4">Folha A4 (5 por folha, frente e verso lado a lado, para recortar)</option><option value="cartao">Tamanho do cartão (impressora de cartão PVC)</option></select></div>
              <div id="erro" class="alert alert-danger" style="display:none"></div>
              <button class="btn btn-primary btn-lg btn-block"><i class="fa fa-id-card-o"></i> Gerar carteirinhas</button>
              <small style="display:block;color:var(--texto3);margin-top:8px">O PDF abre em outra aba, pronto para imprimir ou salvar.</small>
            <?php tema_card_fim(); ?>
          </div>
        </div>
        </form>
      </section>
    </div>
    <?php @include $PASTA_AREA . '/rodape.php'; ?>
<script>
(function(){
  var b=document.getElementById('busca'), s=document.getElementById('sug'), chips=document.getElementById('chips'), vazio=document.getElementById('vazio'), t, esc=function(x){return String(x==null?'':x).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})};
  function atual(){ vazio.style.display = chips.children.length ? 'none' : 'block'; }
  function add(id,nome){ if(chips.querySelector('[data-id="'+id+'"]'))return; var c=document.createElement('span'); c.className='ct-chip'; c.dataset.id=id; c.innerHTML=esc(nome)+'<input type="hidden" name="membros[]" value="'+id+'"><button type="button" aria-label="Remover">×</button>'; c.querySelector('button').onclick=function(){c.remove();atual();}; chips.appendChild(c); atual(); }
  b.addEventListener('input',function(){ clearTimeout(t); var q=b.value.trim(); if(q.length<2){s.style.display='none';return;}
    t=setTimeout(function(){ fetch('busca-membro-json?q='+encodeURIComponent(q),{credentials:'same-origin'}).then(function(r){return r.json()}).then(function(l){
      s.innerHTML=l.length?l.map(function(m){return '<div class="op" data-id="'+m.id+'" data-nome="'+esc(m.nome)+'" style="padding:10px 14px;cursor:pointer;border-bottom:1px solid #f1f5f9"><strong>'+esc(m.nome)+'</strong><br><small style="color:#94a3b8">Nº '+m.id+(m.cong?' · '+esc(m.cong):'')+'</small></div>'}).join(''):'<div style="padding:12px;color:#94a3b8">Nenhum membro ativo encontrado</div>';
      s.style.display='block'; }).catch(function(){}); },250); });
  s.addEventListener('mousedown',function(e){ var o=e.target.closest('.op'); if(!o)return; e.preventDefault(); add(o.dataset.id,o.dataset.nome); b.value=''; s.style.display='none'; b.focus(); });
  b.addEventListener('blur',function(){ setTimeout(function(){s.style.display='none'},150); });
  b.addEventListener('keydown',function(e){ if(e.key==='Enter'){ e.preventDefault(); var o=s.querySelector('.op'); if(o){add(o.dataset.id,o.dataset.nome); b.value=''; s.style.display='none';} } });
  document.querySelectorAll('input[name=modo]').forEach(function(r){ r.onchange=function(){ var l=this.value==='lista'; document.getElementById('mLista').style.display=l?'':'none'; document.getElementById('mCong').style.display=l?'none':''; }; });
  document.querySelectorAll('.ct-tema').forEach(function(l){ l.onclick=function(){ document.querySelectorAll('.ct-tema').forEach(function(x){x.classList.remove('sel')}); l.classList.add('sel'); try{localStorage.setItem('cartTema',l.dataset.t)}catch(e){} }; });
  try{ var tm=localStorage.getItem('cartTema'); var el=tm&&document.querySelector('.ct-tema[data-t="'+tm+'"]'); if(el){ el.click(); el.querySelector('input').checked=true; } }catch(e){}
  document.getElementById('fCart').addEventListener('submit',function(e){ var er=document.getElementById('erro'); er.style.display='none';
    if(document.querySelector('input[name=modo]:checked').value==='lista' && !chips.children.length){ e.preventDefault(); er.textContent='Escolha pelo menos um membro.'; er.style.display='block'; b.focus(); } });
})();
</script>
<?php tema_fim(); ?>
