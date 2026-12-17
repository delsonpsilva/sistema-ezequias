/* Chamada da EBD - Etapa 2 (setembro/2026)
 * Salva cada toque na hora. Sem internet, guarda no aparelho e envia sozinho
 * quando a conexão volta. Nada é perdido se a página for fechada.
 */
(function () {
  'use strict';
  var C = window.EBD_CHAMADA || {};
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  var chaveFila = 'ebd2_fila_' + C.classe_id + '_' + C.data_aula;
  var chaveAntiga = 'ebd_queue_' + C.classe_id + '_' + C.data_aula; // fila da tela antiga
  var enviando = false, tentativa = 0, timerGlobal = null;

  /* ---------- armazenamento local (à prova de falhas) ---------- */
  function ler(k) { try { return JSON.parse(localStorage.getItem(k) || '[]'); } catch (e) { return []; } }
  function gravar(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  var fila = ler(chaveFila);
  (function migrarFilaAntiga() {
    var antiga = ler(chaveAntiga);
    if (antiga.length) { antiga.forEach(function (p) { if (p.acao === 'aluno' || p.acao === 'global') enfileirar(p, true); }); try { localStorage.removeItem(chaveAntiga); } catch (e) {} }
  })();

  function chaveItem(p) { return p.acao === 'aluno' ? 'a' + p.aluno_id : p.acao; }
  /* Só a última versão de cada aluno/resumo precisa ir ao servidor. */
  function enfileirar(p, silencioso) {
    var k = chaveItem(p);
    fila = fila.filter(function (x) { return chaveItem(x) !== k; });
    fila.push(p);
    gravar(chaveFila, fila);
    if (!silencioso) processar();
  }

  /* ---------- status e avisos ---------- */
  var elStatus = $('#status');
  function status(estado, texto) { if (!elStatus) return; elStatus.dataset.estado = estado; elStatus.textContent = texto; }
  function atualizarStatus() {
    var btn = $('#btnSync');
    if (btn) btn.hidden = fila.length === 0;
    if (!navigator.onLine) return status('off', fila.length ? 'Sem internet · ' + fila.length + ' guardado(s)' : 'Sem internet');
    if (enviando) return status('salvando', 'Salvando…');
    if (fila.length) return status('pendente', fila.length + ' pendente(s)');
    status('ok', 'Tudo salvo');
  }
  var timerToast;
  function aviso(msg, tipo) {
    var t = $('#toast'); if (!t) return;
    t.textContent = msg; t.dataset.tipo = tipo || 'ok'; t.classList.add('mostrar');
    clearTimeout(timerToast); timerToast = setTimeout(function () { t.classList.remove('mostrar'); }, tipo === 'erro' ? 4500 : 2200);
  }

  /* ---------- envio ---------- */
  function enviar(p) {
    var fd = new FormData(); Object.keys(p).forEach(function (k) { fd.append(k, p[k]); });
    return fetch(C.api, { method: 'POST', body: fd, credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); });
  }

  function processar() {
    atualizarStatus();
    if (enviando || !fila.length || !navigator.onLine) return Promise.resolve();
    enviando = true; atualizarStatus();
    var item = fila[0];
    return enviar(item).then(function (res) {
      if (res.ok) {
        fila.shift(); gravar(chaveFila, fila); tentativa = 0;
        if (typeof res.presentes === 'number') $('#nPresentes') && ($('#nPresentes').dataset.servidor = res.presentes);
      } else if (res.bloqueado) {
        fila.shift(); gravar(chaveFila, fila);
        aviso(res.msg || 'Alteração bloqueada.', 'erro');
      } else if (res.sessao === false) {
        enviando = false; atualizarStatus();
        aviso('Sua sessão expirou. Entre de novo — as marcações estão guardadas neste aparelho.', 'erro');
        status('pendente', 'Entre novamente');
        return Promise.reject('sessao');
      } else {
        throw new Error(res.msg || 'Erro ao salvar');
      }
    }).catch(function (err) {
      if (err === 'sessao') { tentativa = 99; return; }
      tentativa++;
      if (tentativa === 3) aviso('Não consegui salvar agora. Vou tentar de novo sozinho.', 'erro');
      enviando = false; atualizarStatus();
      return new Promise(function (ok) { setTimeout(ok, Math.min(30000, 1500 * tentativa)); });
    }).then(function () {
      enviando = false; atualizarStatus();
      if (fila.length && navigator.onLine && tentativa < 50) return processar();
    });
  }

  /* ---------- montagem dos dados ---------- */
  function dadosAluno(li) {
    var on = function (c) { var ch = $('.chip[data-campo="' + c + '"]', li); return ch && ch.classList.contains('on') ? 1 : 0; };
    var presente = li.classList.contains('presente') ? 1 : 0;
    return { acao: 'aluno', classe_id: C.classe_id, data_aula: C.data_aula, aluno_id: li.dataset.aluno,
      presente: presente, tem_biblia: presente && on('tem_biblia'), tem_revista: presente && on('tem_revista'),
      chegou_cedo: presente && on('chegou_cedo'), tem_harpa: presente && on('tem_harpa'), valor_oferta: 0 };
  }
  function dadosGlobais() {
    return { acao: 'global', classe_id: C.classe_id, data_aula: C.data_aula,
      professor_nome: ($('#professor_nome') || {}).value || '',
      visitantes: Math.max(0, parseInt(($('#visitantes') || {}).value, 10) || 0),
      oferta_total: numeroBR(($('#oferta_total') || {}).value).toFixed(2) };
  }
  /* "10,50" | "10.50" | "1.234,50" | "R$ 5" -> número */
  function numeroBR(txt) {
    var s = String(txt || '').replace(/[^\d,.-]/g, '');
    if (s.indexOf(',') > -1) s = s.replace(/\./g, '').replace(',', '.');
    var n = parseFloat(s); return isFinite(n) && n > 0 ? Math.round(n * 100) / 100 : 0;
  }
  function salvarGlobaisDepois(ms) { clearTimeout(timerGlobal); timerGlobal = setTimeout(function () { enfileirar(dadosGlobais()); }, ms || 800); }

  /* ---------- placar ---------- */
  var alunos = $$('.aluno');
  function placar() {
    var p = 0, b = 0, r = 0;
    alunos.forEach(function (li) {
      if (!li.classList.contains('presente')) return;
      p++;
      if ($('.chip[data-campo="tem_biblia"]', li).classList.contains('on')) b++;
      if ($('.chip[data-campo="tem_revista"]', li).classList.contains('on')) r++;
    });
    $('#nPresentes').textContent = p; $('#nBiblia').textContent = b; $('#nRevista').textContent = r;
    $('#barra').style.width = (alunos.length ? Math.round(p / alunos.length * 100) : 0) + '%';
    return { presentes: p, ausentes: alunos.length - p, biblias: b, revistas: r };
  }

  function marcarPresente(li, valor) {
    li.classList.toggle('presente', valor);
    $('.aluno-linha', li).setAttribute('aria-pressed', valor ? 'true' : 'false');
    if (!valor) {
      $$('.chip', li).forEach(function (c) { c.classList.remove('on'); });
      var hc = $('.hora-chegada', li); if (hc) hc.hidden = true;
    }
  }

  /* ---------- portaria: mostra sozinho quem já registrou presença na entrada ---------- */
  var tocado = {};   // aluno -> hora do último toque nesta tela
  function aplicarPortaria(linhas) {
    var mapa = {}; linhas.forEach(function (l) { mapa[l.aluno_id] = l; });
    var agora = Date.now(), mudou = false;
    alunos.forEach(function (li) {
      var l = mapa[li.dataset.aluno]; if (!l) return;
      if (tocado[li.dataset.aluno] && agora - tocado[li.dataset.aluno] < 8000) return;
      var antes = li.className + $$('.chip.on', li).length;
      if (!!l.presente !== li.classList.contains('presente')) marcarPresente(li, !!l.presente);
      if (l.presente) {
        ['tem_biblia', 'tem_revista', 'tem_harpa', 'chegou_cedo'].forEach(function (c) {
          var ch = $('.chip[data-campo="' + c + '"]', li); if (ch) ch.classList.toggle('on', !!l[c]);
        });
        var hc = $('.hora-chegada', li);
        if (hc) { hc.hidden = !l.hora_chegada; var b = $('b', hc); if (b) b.textContent = l.hora_chegada; }
      }
      if (antes !== li.className + $$('.chip.on', li).length) mudou = true;
    });
    if (mudou) placar();
  }
  function consultarPortaria() {
    if (!C.editavel || document.hidden || !navigator.onLine || enviando || fila.length) return;
    enviar({ acao: 'estado', classe_id: C.classe_id, data_aula: C.data_aula }).then(function (r) {
      if (r && r.ok && r.linhas && !fila.length && !enviando) aplicarPortaria(r.linhas);
    }).catch(function () {});
  }

  if (C.editavel) {
    alunos.forEach(function (li) {
      $('.aluno-linha', li).addEventListener('click', function () {
        tocado[li.dataset.aluno] = Date.now();
        marcarPresente(li, !li.classList.contains('presente'));
        if (navigator.vibrate) try { navigator.vibrate(12); } catch (e) {}
        placar(); enfileirar(dadosAluno(li)); salvarGlobaisDepois(2500);
      });
      $$('.chip', li).forEach(function (chip) {
        chip.addEventListener('click', function () {
          tocado[li.dataset.aluno] = Date.now();
          if (!li.classList.contains('presente')) marcarPresente(li, true);
          chip.classList.toggle('on');
          placar(); enfileirar(dadosAluno(li)); salvarGlobaisDepois(2500);
        });
      });
    });

    ['professor_nome', 'visitantes', 'oferta_total'].forEach(function (id) {
      var el = $('#' + id); if (el) el.addEventListener('input', function () { salvarGlobaisDepois(800); });
    });
    $$('.contador button').forEach(function (b) {
      b.addEventListener('click', function () {
        var inp = $('#visitantes'); inp.value = Math.max(0, (parseInt(inp.value, 10) || 0) + parseInt(b.dataset.passo, 10));
        salvarGlobaisDepois(800);
      });
    });
    var oferta = $('#oferta_total');
    if (oferta) oferta.addEventListener('blur', function () { oferta.value = numeroBR(oferta.value).toFixed(2).replace('.', ','); });

    var btnTodos = $('#todosPresentes');
    if (btnTodos) btnTodos.addEventListener('click', function () {
      var faltam = alunos.filter(function (li) { return !li.classList.contains('presente') && !li.hidden; });
      if (!faltam.length) return aviso('Todos já estão presentes.');
      if (!confirm('Marcar ' + faltam.length + ' aluno(s) como presente(s)?')) return;
      faltam.forEach(function (li) { marcarPresente(li, true); enfileirar(dadosAluno(li), true); });
      placar(); processar(); salvarGlobaisDepois(1500);
    });

    var sync = $('#btnSync');
    if (sync) sync.addEventListener('click', function () { tentativa = 0; processar(); });

    /* ---------- finalizar ---------- */
    var folha = $('#folha');
    function abrirFolha() {
      var t = placar(), g = dadosGlobais();
      var linhas = [['Presentes', t.presentes], ['Ausentes', t.ausentes], ['Bíblias', t.biblias], ['Revistas', t.revistas],
        ['Visitantes', g.visitantes], ['Oferta', 'R$ ' + (($('#oferta_total') || {}).value || '0,00')], ['Professor(a)', g.professor_nome || '— não informado —']];
      $('#conferencia').innerHTML = linhas.map(function (l) { return '<div><dt>' + l[0] + '</dt><dd></dd></div>'; }).join('');
      $$('#conferencia dd').forEach(function (dd, i) { dd.textContent = linhas[i][1]; });
      folha.hidden = false; document.body.classList.add('travado');
    }
    function fecharFolha() { folha.hidden = true; document.body.classList.remove('travado'); }
    $('#btnFinalizar').addEventListener('click', abrirFolha);
    $$('[data-fechar]', folha).forEach(function (x) { x.addEventListener('click', fecharFolha); });

    $('#btnConfirmar').addEventListener('click', function () {
      var btn = this; btn.disabled = true; btn.textContent = 'Enviando…';
      clearTimeout(timerGlobal); enfileirar(dadosGlobais(), true); tentativa = 0;
      var esperar = function (n) {
        return processar().then(function () {
          if (fila.length && n > 0) return new Promise(function (ok) { setTimeout(ok, 800); }).then(function () { return esperar(n - 1); });
        });
      };
      esperar(8).then(function () {
        if (fila.length) throw new Error('pendente');
        return enviar({ acao: 'finalizar', classe_id: C.classe_id, data_aula: C.data_aula, observacao: $('#observacao').value || '' });
      }).then(function (res) {
        if (!res || !res.ok) throw new Error((res && res.msg) || 'erro');
        try { localStorage.removeItem(chaveFila); } catch (e) {}
        aviso('Chamada finalizada. Deus abençoe!');
        setTimeout(function () { location.href = C.depois; }, 900);
      }).catch(function (e) {
        btn.disabled = false; btn.textContent = 'Confirmar e finalizar';
        aviso(e.message === 'pendente' ? 'Ainda há marcações sem enviar. Verifique a internet e tente de novo.' : 'Não foi possível finalizar: ' + e.message, 'erro');
      });
    });

    window.addEventListener('beforeunload', function (ev) { if (fila.length) { ev.preventDefault(); ev.returnValue = ''; } });
  }

  /* ---------- visitantes com nome (precisa de internet) ---------- */
  var vSalvar = $('#vSalvar');
  if (vSalvar) vSalvar.addEventListener('click', function () {
    var nome = ($('#vNome').value || '').trim();
    if (nome.length < 2) return aviso('Digite o nome do visitante.', 'erro');
    if (!navigator.onLine) return aviso('Sem internet: aumente o número de visitantes no + e registre o nome depois.', 'erro');
    vSalvar.disabled = true;
    enviar({ acao: 'visitante_add', classe_id: C.classe_id, data_aula: C.data_aula, nome: nome,
             telefone: $('#vTel').value || '', convidado_por: $('#vConv').value || '' })
      .then(function (r) {
        vSalvar.disabled = false;
        if (!r.ok) return aviso(r.msg || 'Não foi possível salvar.', 'erro');
        var li = document.createElement('li'); li.dataset.id = r.id;
        var sp = document.createElement('span'); sp.textContent = '🙋 ' + r.nome; li.appendChild(sp);
        var bt = document.createElement('button'); bt.type = 'button'; bt.className = 'link-mini'; bt.textContent = 'tirar';
        bt.dataset.delVisitante = r.id; li.appendChild(bt);
        $('#listaVisitantes').appendChild(li);
        if (typeof r.visitantes === 'number') $('#visitantes').value = r.visitantes;
        $('#vNome').value = ''; $('#vTel').value = ''; $('#vConv').value = '';
        aviso('Visitante registrado. Seja bem-vindo(a)!');
      }).catch(function () { vSalvar.disabled = false; aviso('Falha de conexão. Tente de novo.', 'erro'); });
  });
  var listaV = $('#listaVisitantes');
  if (listaV) listaV.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-del-visitante]'); if (!b) return;
    if (!confirm('Tirar este visitante da lista?')) return;
    enviar({ acao: 'visitante_del', classe_id: C.classe_id, data_aula: C.data_aula, id: b.dataset.delVisitante })
      .then(function (r) { if (r.ok) b.closest('li').remove(); else aviso(r.msg, 'erro'); });
  });

  /* ---------- busca ---------- */
  var busca = $('#busca');
  if (busca) busca.addEventListener('input', function () {
    var q = busca.value.trim().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    alunos.forEach(function (li) {
      var n = li.dataset.nome.normalize('NFD').replace(/[̀-ͯ]/g, '');
      li.hidden = q !== '' && n.indexOf(q) === -1;
    });
  });

  window.addEventListener('online', function () { tentativa = 0; processar(); });
  window.addEventListener('offline', atualizarStatus);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) processar(); });
  placar(); processar();
  if (C.editavel) setInterval(consultarPortaria, 15000);
})();
