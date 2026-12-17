/* Alerta na tela "Nova entrada" (09/11/2026): avisa quando o contribuinte já contribuiu no mês.
   Não bloqueia nada: o tesoureiro pode lançar normalmente. Se for o MESMO valor e o MESMO código, pede confirmação. */
(function () {
  if (window.__ctAlerta) return; window.__ctAlerta = 1;
  var URL = 'contrib-consulta.php';
  function q(s, r) { return (r || document).querySelector(s); }
  function campo(form, re, tipos) {
    var els = form.querySelectorAll('input, select'); for (var i = 0; i < els.length; i++) { var e = els[i], k = (e.name || '') + ' ' + (e.id || '');
      if (e.type === 'hidden' && tipos !== 'hidden') continue; if (re.test(k)) return e; } return null; }
  function num(v) { v = String(v || '').replace(/R\$|\s/g, ''); if (v.indexOf(',') >= 0) v = v.replace(/\./g, '').replace(',', '.'); var n = parseFloat(v); return isNaN(n) ? 0 : Math.round(n * 100) / 100; }
  function init() {
    var nome = q('#nome'); if (!nome) return; var form = nome.form || q('#formEnt') || q('form'); if (!form) return;
    var fValor = campo(form, /valor/i), fData = campo(form, /(^|[^a-z])data|dt_?ent|ent_?data/i), fCod = campo(form, /cod|operac/i), fMem = campo(form, /membro/i, 'hidden');
    var caixa = document.createElement('div'); caixa.id = 'ctAviso';
    caixa.style.cssText = 'display:none;margin:8px 0 10px;padding:10px 12px;border-radius:10px;background:#fef9c3;border:1px solid #facc15;color:#713f12;font-size:14px;line-height:1.45';
    var grupo = nome.closest('.form-group') || nome.parentNode; grupo.parentNode.insertBefore(caixa, grupo.nextSibling);
    var ult = [], seq = 0, tm = null;
    function mostrar(r) {
      ult = (r && r.itens) || [];
      if (!ult.length) { caixa.style.display = 'none'; caixa.innerHTML = ''; return; }
      var tot = 0, li = ult.map(function (x) { tot += x.valor; return '<li>' + x.data + ' · <b>' + x.valorTxt + '</b> · ' + (x.codigo || ('código ' + x.op)) + (x.caixa ? ' <small>(' + x.caixa + ')</small>' : '') + (x.parecido ? ' <small>— lançado como <b>' + x.nome + '</b> (nome parecido, confira se é a mesma pessoa)</small>' : '') + '</li>'; }).join('');
      caixa.innerHTML = '<b>⚠ Este contribuinte já contribuiu em ' + r.mes + ' (' + ult.length + (ult.length > 1 ? ' vezes' : ' vez') + '):</b><ul style="margin:4px 0 4px 18px;padding:0">' + li + '</ul>'
        + '<small>Pode lançar normalmente. No relatório <b>Contribuições por pessoa</b> as contribuições do mês aparecem juntas, numa linha só.</small>';
      caixa.style.display = 'block';
    }
    function consultar() {
      var n = (nome.value || '').trim(), m = fMem ? (fMem.value || '') : '', d = fData ? fData.value : '';
      if (n.length < 3 && !(+m > 0)) { mostrar(null); return; }
      var meu = ++seq, x = new XMLHttpRequest();
      x.open('GET', URL + '?nome=' + encodeURIComponent(n) + '&membro=' + encodeURIComponent(m) + '&data=' + encodeURIComponent(d), true);
      x.onload = function () { if (meu !== seq) return; try { var r = JSON.parse(x.responseText); if (r.ok) mostrar(r); } catch (e) {} };
      x.send();
    }
    function depois() { clearTimeout(tm); tm = setTimeout(consultar, 350); }
    nome.addEventListener('change', depois); nome.addEventListener('blur', depois);
    if (fData) fData.addEventListener('change', depois);
    if (window.jQuery) window.jQuery(nome).on('autocompleteselect autocompletechange', function () { setTimeout(consultar, 400); });
    // código do membro: grava o do membro ESCOLHIDO na lista; se o nome for trocado depois, limpa (antes ficava o do membro anterior)
    var fId = document.getElementById('idMembroSelecionado'), escolhido = null;
    if (window.jQuery && fId) {
      var $n = window.jQuery(nome);
      $n.on('autocompleteselect', function (e, ui) { if (ui && ui.item && ui.item.idMembro) { fId.value = ui.item.idMembro; escolhido = String(ui.item.mem_nome || '').trim().toUpperCase(); } });
      var conferirId = function () { var v = String(nome.value || '').trim().toUpperCase(); if (!escolhido || v !== escolhido) { fId.value = ''; escolhido = null; } };
      $n.on('input', conferirId); $n.on('autocompleteclose', function () { setTimeout(conferirId, 0); });
    }
    // na hora de gravar: mesmo valor + mesmo código no mês => confirmar
    var aprovado = 0;
    function conferir(ev) {
      if (!ult.length || !fValor) return true;
      if (Date.now() - aprovado < 4000) return true;   // já confirmado neste clique
      var v = num(fValor.value), c = fCod ? String(fCod.value || '').replace(/\D/g, '') : '';
      var igual = ult.filter(function (x) { return Math.abs(x.valor - v) < 0.005 && (!c || String(x.op) === c); });
      if (!igual.length) return true;
      var ok = window.confirm('ATENÇÃO: ' + (nome.value || 'este contribuinte') + ' já tem um lançamento de ' + igual[0].valorTxt + ' em ' + igual[0].data + ' (' + (igual[0].codigo || 'mesmo código') + ').\n\nÉ uma NOVA contribuição (lançar mesmo assim)?\n\nOK = lançar   ·   Cancelar = não lançar');
      if (!ok) { ev.preventDefault(); ev.stopImmediatePropagation(); return false; }
      aprovado = Date.now();
      return true;
    }
    form.addEventListener('submit', conferir, true);
    var bts = form.querySelectorAll('button[type=submit], input[type=submit], button:not([type])');
    for (var i = 0; i < bts.length; i++) bts[i].addEventListener('click', conferir, true);
    if (nome.value) depois();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
