<?php /* Tela do Sistema Ezequias no painel Vox. Desenha a página inteira. */ ?>
<!DOCTYPE html>
<html lang="pt-br"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sistema Ezequias · Vox Apps</title>
<style>
 :root{--azul:#0f2d52;--azul2:#1d4ed8;--ciano:#06b6d4;--cinza:#f1f5f9;--borda:#e2e8f0}
 *{box-sizing:border-box} body{margin:0;background:var(--cinza);color:#0f172a;
   font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}
 .capa{background:linear-gradient(100deg,var(--azul),#17406f);color:#fff;padding:20px 22px;
   display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}
 .capa h1{margin:0;font-size:20px;display:flex;align-items:center;gap:10px}
 .capa .v{background:rgba(255,255,255,.16);padding:3px 11px;border-radius:999px;font-size:13px;font-weight:600}
 .capa a{color:#bfdbfe;font-size:13px;text-decoration:none}
 .area{max-width:980px;margin:18px auto 50px;padding:0 14px}
 .cartao{background:#fff;border-radius:12px;box-shadow:0 4px 14px rgba(15,23,42,.07);padding:22px;margin-bottom:16px}
 h2{font-size:16px;color:var(--azul);margin:0 0 12px;padding-bottom:8px;border-bottom:2px solid var(--cinza);
    display:flex;align-items:center;gap:8px}
 h3{font-size:14px;color:#334155;margin:18px 0 8px}
 label{display:block;font-size:13px;color:#475569;margin:10px 0 3px;font-weight:600}
 input[type=text],input[type=password],select{width:100%;padding:10px 12px;border:1px solid #cbd5e1;
   border-radius:8px;font-size:15px;font-family:inherit;background:#fff}
 button{padding:10px 17px;background:var(--azul2);color:#fff;border:0;border-radius:8px;
   font-size:15px;font-weight:600;cursor:pointer;font-family:inherit} button:hover{filter:brightness(1.1)}
 button.fraco{background:#fff;color:#334155;border:1px solid #cbd5e1}
 button.mini{padding:5px 10px;font-size:12.5px;background:#fff;color:var(--azul2);border:1px solid #bfdbfe}
 button.mini:hover{background:#eff6ff}
 button.perigo{background:#fff;color:#b91c1c;border:1px solid #fecaca}
 a.botao{display:inline-block;background:#059669;color:#fff;text-decoration:none;padding:10px 17px;
   border-radius:8px;font-weight:600;font-size:15px}
 .bom{background:#f0fdf4;border-left:4px solid #16a34a;padding:12px 14px;border-radius:6px;margin-bottom:14px}
 .ruim{background:#fef2f2;border-left:4px solid #dc2626;padding:12px 14px;border-radius:6px;margin-bottom:14px}
 .nota{background:#eff6ff;border-left:4px solid var(--azul2);padding:12px 14px;border-radius:6px;margin:12px 0}
 .obs{font-size:13px;color:#64748b;margin-top:6px}
 .dupla{display:flex;gap:12px;flex-wrap:wrap} .dupla>div{flex:1;min-width:180px}
 table{width:100%;border-collapse:collapse;margin-top:4px}
 th{text-align:left;font-size:11.5px;text-transform:uppercase;letter-spacing:.04em;color:#64748b;
    padding:8px 9px;border-bottom:2px solid var(--cinza)}
 td{padding:10px 9px;border-bottom:1px solid var(--cinza);font-size:13.5px;vertical-align:top}
 .serial{font-family:ui-monospace,Menlo,Consolas,monospace;font-weight:700;letter-spacing:.03em}
 .tag{display:inline-block;padding:2px 9px;border-radius:999px;font-size:11.5px;font-weight:700}
 .t-bom{background:#dcfce7;color:#166534} .t-ruim{background:#fee2e2;color:#991b1b}
 .t-aten{background:#fef3c7;color:#92400e} .t-esp{background:#e0e7ff;color:#3730a3}
 .sitelista{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:9px;margin-top:8px}
 .site{border:2px solid var(--borda);border-radius:9px;padding:10px 12px;cursor:pointer;background:#fff}
 .site:hover{border-color:#bfdbfe} .site.on{border-color:var(--azul2);background:#eff6ff}
 .site b{display:block;font-size:14px} .site span{font-size:12px;color:#64748b}
 .passos{list-style:none;margin:10px 0 0;padding:0;font-size:14px}
 .passos li{padding:5px 0;border-bottom:1px solid var(--cinza)}
 .passos li b{color:#64748b;font-weight:600;margin-right:8px;font-size:12px}
 pre{background:#0f172a;color:#e2e8f0;border-radius:8px;padding:12px;font-size:12.5px;overflow:auto}
 .vazio{text-align:center;color:#64748b;padding:22px 10px;font-size:14px}
</style></head><body>

<div class="capa">
  <h1>Sistema Ezequias
    <?php if (!empty($ezpVersao['versao'])): ?><span class="v">versão <?= ezp_h($ezpVersao['versao']) ?></span><?php endif; ?>
  </h1>
  <div><a href="/">← voltar ao painel</a> &nbsp; <a href="/ezequias?conferir=1">conferir versão</a></div>
</div>

<div class="area">

<?php if ($ezpAviso): ?>
  <div class="<?= $ezpTipo === 'ruim' ? 'ruim' : 'bom' ?>">
    <?= ezp_h($ezpAviso) ?>
    <?php if ($ezpNovo): ?><div style="margin-top:8px"><span class="serial" style="font-size:19px"><?= ezp_h($ezpNovo) ?></span></div><?php endif; ?>
  </div>
<?php endif; ?>

<!-- ------------------------------------------------ instalação em andamento -->
<?php if ($ezpInstalando): ?>
<div class="cartao" id="andamento">
  <h2>Instalando</h2>
  <div id="andCorpo"><div class="obs">Pegando o andamento…</div></div>
</div>
<script>
(function(){
  var id = <?= json_encode($ezpInstalando) ?>, caixa = document.getElementById('andCorpo'), parar = false;
  function pintar(d){
    var h = '';
    if (d.estado === 'pronto') {
      h += '<div class="bom"><b>Pronto.</b> O sistema está no site, esperando os dados da igreja.</div>';
      if (d.url_instalador) h += '<p><a class="botao" target="_blank" href="' + d.url_instalador + '">Abrir o instalador</a></p>';
      if (d.pasta) h += '<div class="obs">Pasta no servidor: <code>' + d.pasta + '</code></div>';
      parar = true;
    } else if (d.estado === 'erro') {
      h += '<div class="ruim"><b>Não deu certo.</b></div>';
      parar = true;
    } else {
      h += '<div class="nota">Trabalhando… esta tela se atualiza sozinha.</div>';
    }
    if (d.passos && d.passos.length) {
      h += '<ul class="passos">';
      for (var i = 0; i < d.passos.length; i++) h += '<li><b>' + d.passos[i].t + '</b>' + d.passos[i].texto + '</li>';
      h += '</ul>';
    }
    caixa.innerHTML = h;
  }
  function puxar(){
    fetch('/ezequias/estado?id=' + id).then(function(r){ return r.json(); })
      .then(function(d){ pintar(d); if (!parar) setTimeout(puxar, 3000); })
      .catch(function(){ setTimeout(puxar, 5000); });
  }
  puxar();
})();
</script>
<?php endif; ?>

<!-- ------------------------------------------------ o sistema -->
<div class="cartao">
  <h2>O que é entregue</h2>
  <p style="margin:0">O sistema de gestão completo da igreja: secretaria, tesouraria com todos os caixas,
    produtos, departamentos, relatórios e documentos. A <b>Escola Dominical</b> e os <b>Avisos pelo WhatsApp</b>
    vêm junto, fechados — abrem com o serial que sai aqui embaixo.</p>
  <?php if (!empty($ezpVersao['notas'])): ?>
    <div class="nota"><b>Versão <?= ezp_h($ezpVersao['versao']) ?></b> ·
      <?= ezp_h($ezpVersao['data'] ?? '') ?><br><?= ezp_h($ezpVersao['notas']) ?></div>
  <?php endif; ?>
  <p style="margin-top:14px">
    <a class="botao" href="<?= ezp_h($ezpPacote) ?>">Baixar o pacote</a>
    <span class="obs" style="margin-left:8px">para instalar à mão em outro servidor</span>
  </p>
</div>

<!-- ------------------------------------------------ instalar -->
<div class="cartao">
  <h2>Instalar num site</h2>
  <?php $sites = $ezpSites['sites'] ?? array(); ?>
  <?php if (!$sites): ?>
    <div class="vazio">Ainda não recebi a lista de sites do servidor.<br>
      <span class="obs">Ela chega em até um minuto depois que o programa de instalação entra no ar.</span></div>
  <?php else: ?>
  <form method="post" id="formInstalar">
    <input type="hidden" name="acao" value="instalar">
    <input type="hidden" name="site" id="campoSite">
    <input type="hidden" name="dominio" id="campoDominio">
    <p class="obs" style="margin:0">Escolha onde o sistema vai morar. O servidor baixa a versão publicada,
      copia para lá e deixa o instalador pronto.</p>
    <div class="sitelista">
      <?php foreach ($sites as $s):
        $temEz = !empty($s['ezequias']); ?>
        <div class="site" data-site="<?= ezp_h($s['site']) ?>" data-dominio="<?= ezp_h($s['dominio']) ?>"
             onclick="escolher(this)">
          <b><?= ezp_h($s['dominio']) ?></b>
          <span>
            <?php if ($temEz):
              $p = $s['ezequias'][0];
              echo 'já tem Ezequias' . ($p['pasta'] ? ' em /' . ezp_h($p['pasta']) : '')
                 . ($p['versao'] ? ' · ' . ezp_h($p['versao']) : '')
                 . ($p['instalado'] ? ' · instalado' : ' · falta instalar');
            elseif (!empty($s['vazio'])): echo 'vazio, pronto para receber';
            else: echo 'tem outro site aqui'; endif; ?>
          </span>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="dupla" style="margin-top:14px">
      <div><label>Pasta dentro do site (opcional)</label>
        <input type="text" name="pasta" placeholder="sistema" autocomplete="off">
        <div class="obs">Em branco, o sistema vai para a raiz do endereço.</div></div>
      <div style="display:flex;align-items:flex-end">
        <label style="display:flex;gap:8px;align-items:center;font-weight:normal;margin:0 0 10px">
          <input type="checkbox" name="forcar" value="1" style="width:auto"> instalar por cima do que já estiver lá</label>
      </div>
    </div>
    <p><button type="submit" id="botaoInstalar" disabled>Instalar aqui</button></p>
  </form>
  <script>
    function escolher(el){
      var todos = document.querySelectorAll('.site');
      for (var i=0;i<todos.length;i++) todos[i].classList.remove('on');
      el.classList.add('on');
      document.getElementById('campoSite').value = el.dataset.site;
      document.getElementById('campoDominio').value = el.dataset.dominio;
      document.getElementById('botaoInstalar').disabled = false;
    }
  </script>
  <?php endif; ?>
</div>

<!-- ------------------------------------------------ licenças -->
<div class="cartao">
  <h2>Seriais das igrejas</h2>

  <?php if (empty($ezpCentral['url'])): ?>
    <div class="nota"><b>Ligue esta tela à sua central de licenças.</b>
      <div class="obs">A chave sai na própria central, na seção "Porta do painel".</div></div>
    <form method="post">
      <input type="hidden" name="acao" value="central">
      <div class="dupla">
        <div><label>Endereço da central</label>
          <input type="text" name="central_url" placeholder="https://seusite.com.br/ezequias-licenca"></div>
        <div><label>Chave da porta do painel</label>
          <input type="password" name="central_chave" autocomplete="new-password" placeholder="pnl_..."></div>
      </div>
      <p><button type="submit">Ligar</button></p>
    </form>

  <?php else: ?>
    <?php if ($ezpErroCentral): ?><div class="ruim"><?= ezp_h($ezpErroCentral) ?></div><?php endif; ?>

    <h3>Gerar um serial</h3>
    <form method="post">
      <input type="hidden" name="acao" value="serial">
      <div class="dupla">
        <div><label>Igreja</label><input type="text" name="igreja" placeholder="AD Vila Nova — Picos/PI" required></div>
        <div style="max-width:215px"><label>Módulo</label>
          <select name="modulo">
            <option value="escola">Escola Dominical</option>
            <option value="whatsapp">Avisos pelo WhatsApp</option>
          </select></div>
        <div><label>Quem falou com você</label><input type="text" name="contato" placeholder="opcional"></div>
        <div style="max-width:135px"><label>Vale por</label>
          <select name="meses"><option value="12">12 meses</option><option value="6">6 meses</option>
            <option value="3">3 meses</option><option value="1">1 mês</option><option value="24">24 meses</option></select></div>
      </div>
      <p><button type="submit">Gerar</button></p>
    </form>

    <h3>Igrejas atendidas (<?= count($ezpLicencas) ?>)</h3>
    <?php if (!$ezpLicencas): ?>
      <div class="vazio">Nenhuma licença ainda.</div>
    <?php else: ?>
    <table>
      <tr><th>Igreja</th><th>Módulo</th><th>Serial</th><th>Onde</th><th>Vence</th><th></th><th></th></tr>
      <?php foreach ($ezpLicencas as $l):
        $hoje = date('Y-m-d');
        if (!empty($l['cancelada'])) { $rot = 'Cancelada'; $cor = 'ruim'; }
        elseif (empty($l['host'])) { $rot = 'Esperando'; $cor = 'esp'; }
        elseif (!empty($l['vence_em']) && $l['vence_em'] < $hoje) { $rot = 'Vencida'; $cor = 'ruim'; }
        elseif (!empty($l['vence_em']) && $l['vence_em'] < date('Y-m-d', strtotime('+30 days'))) { $rot = 'Vence logo'; $cor = 'aten'; }
        else { $rot = 'Em dia'; $cor = 'bom'; } ?>
      <tr>
        <td><b><?= ezp_h($l['igreja']) ?></b>
          <?php if (!empty($l['contato'])): ?><div class="obs"><?= ezp_h($l['contato']) ?></div><?php endif; ?></td>
        <td><?= ezp_h($l['modulo_nome']) ?></td>
        <td><span class="serial"><?= ezp_h($l['serial']) ?></span></td>
        <td><?= $l['host'] ? ezp_h($l['host']) : '<span class="obs">ainda não usou</span>' ?>
          <?php if (!empty($l['versao_sistema'])): ?><div class="obs">versão <?= ezp_h($l['versao_sistema']) ?></div><?php endif; ?></td>
        <td><?= !empty($l['vence_em']) ? ezp_h(date('d/m/Y', strtotime($l['vence_em']))) : '—' ?></td>
        <td><span class="tag t-<?= $cor ?>"><?= $rot ?></span></td>
        <td style="white-space:nowrap">
          <form method="post" style="display:inline"><input type="hidden" name="acao" value="renovar">
            <input type="hidden" name="serial" value="<?= ezp_h($l['serial']) ?>">
            <button class="mini" type="submit">+12m</button></form>
          <?php if (!empty($l['host'])): ?>
          <form method="post" style="display:inline" onsubmit="return confirm('Soltar o endereço desta licença?')">
            <input type="hidden" name="acao" value="soltar"><input type="hidden" name="serial" value="<?= ezp_h($l['serial']) ?>">
            <button class="mini" type="submit">soltar</button></form>
          <?php endif; ?>
          <?php if (empty($l['cancelada'])): ?>
          <form method="post" style="display:inline" onsubmit="return confirm('Cancelar a licença desta igreja?')">
            <input type="hidden" name="acao" value="cancelar"><input type="hidden" name="serial" value="<?= ezp_h($l['serial']) ?>">
            <button class="mini perigo" type="submit">cancelar</button></form>
          <?php else: ?>
          <form method="post" style="display:inline"><input type="hidden" name="acao" value="reativar">
            <input type="hidden" name="serial" value="<?= ezp_h($l['serial']) ?>">
            <button class="mini" type="submit">reativar</button></form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <div class="obs" style="margin-top:14px">
      Central: <?= ezp_h($ezpCentral['url']) ?> ·
      <a href="<?= ezp_h($ezpCentral['url']) ?>" target="_blank">abrir</a>
    </div>
  <?php endif; ?>
</div>

</div></body></html>
