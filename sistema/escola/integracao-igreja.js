/* Integração EBD <-> cadastro da igreja: busca de membros no campo do nome do aluno (aluno.php). */
(function () {
  var nome = document.querySelector('input[name="nome_aluno"]');
  var main = document.querySelector('main') || document.body;
  function h(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function br(d) { return d && d.length >= 10 ? d.substr(8, 2) + '/' + d.substr(5, 2) + '/' + d.substr(0, 4) : ''; }
  var css = document.createElement('style');
  css.textContent = '.ig-caixa{position:relative}.ig-lista{position:absolute;left:0;right:0;top:100%;z-index:60;background:#fff;border:1px solid #cbd5e1;border-radius:12px;margin:4px 0 0;padding:4px 0;list-style:none;max-height:320px;overflow:auto;box-shadow:0 10px 25px rgba(0,0,0,.15)}' +
    '.ig-lista li{padding:9px 12px;cursor:pointer;border-bottom:1px solid #f1f5f9;color:#0f172a}.ig-lista li:last-child{border:0}.ig-lista li:hover,.ig-lista li.on{background:#f1f5f9}' +
    '.ig-lista small{display:block;color:#64748b;font-size:12px}.ig-lista .ja{color:#b45309}.ig-lista li.livre{color:#475569;font-style:italic}' +
    '.ig-selo{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:6px 0 2px;padding:8px 10px;border-radius:10px;background:#ecfdf5;color:#065f46;font-size:13px}' +
    '.ig-selo.aviso{background:#fff7ed;color:#9a3412}.ig-selo button{border:0;background:#fff;border-radius:8px;padding:4px 9px;font-size:12px;cursor:pointer;color:#334155}' +
    '.ig-barra{display:flex;justify-content:flex-end;margin:0 0 10px}.ig-barra a{background:#4f46e5;color:#fff;padding:8px 12px;border-radius:10px;text-decoration:none;font-size:14px;font-weight:600}';
  document.head.appendChild(css);

  // Atalho para a tela de conferência na lista de alunos
  if (!nome && main && /aluno/.test(location.pathname)) {
    var b = document.createElement('div'); b.className = 'ig-barra';
    b.innerHTML = '<a href="integracao-igreja.php">⇄ Integração com o cadastro da igreja</a>';
    main.insertBefore(b, main.firstChild);
  }
  if (!nome) return;
  var form = nome.form;
  var oculto = document.createElement('input'); oculto.type = 'hidden'; oculto.name = 'ig_id_membro'; form.appendChild(oculto);
  var nasc = form.querySelector('input[name="data_nascimento"]');
  var sexo = form.querySelector('select[name="sexo"]');
  var membroCampo = form.querySelector('[name="membro"]');
  var wrap = document.createElement('div'); wrap.className = 'ig-caixa';
  nome.parentNode.insertBefore(wrap, nome); wrap.appendChild(nome);
  var lista = document.createElement('ul'); lista.className = 'ig-lista'; lista.hidden = true; wrap.appendChild(lista);
  var selo = document.createElement('div'); selo.className = 'ig-selo'; selo.hidden = true; wrap.parentNode.insertBefore(selo, wrap.nextSibling);
  var itens = [], pos = -1, t = null;
  var idAluno = (location.search.match(/[?&]id=(\d+)/) || [])[1] || (form.querySelector('input[name="id"]') || {}).value;

  function mostraSelo(m, ligadoJa) {
    selo.hidden = false; selo.className = 'ig-selo';
    selo.innerHTML = '✓ ' + (ligadoJa ? 'Ligado' : 'Será ligado') + ' ao membro nº <b>' + h(m.id) + '</b> da igreja' + (m.cong ? ' · ' + h(m.cong) : '') +
      '. O nome vem do cadastro da igreja.' + (ligadoJa ? '' : ' <button type="button" class="ig-x">Não é este</button>');
    nome.readOnly = true; nome.style.background = '#f8fafc';
    var x = selo.querySelector('.ig-x'); if (x) x.onclick = limpa;
  }
  function limpa() { oculto.value = ''; selo.hidden = true; nome.readOnly = false; nome.style.background = ''; nome.focus(); }
  function escolhe(i) {
    var m = itens[i];
    if (!m) { lista.hidden = true; return; }
    if (m.aluno) { alert('Este membro já é aluno da EBD (aluno nº ' + m.aluno.id + (m.aluno.classe ? ', classe ' + m.aluno.classe : '') + '). Não é preciso cadastrar de novo.'); return; }
    nome.value = m.nome; oculto.value = m.id;
    if (nasc && !nasc.value && m.nasc) nasc.value = m.nasc;
    if (sexo && m.sexo) { for (var k = 0; k < sexo.options.length; k++) if (sexo.options[k].value === m.sexo) { sexo.value = m.sexo; break; } }
    if (membroCampo) { if (membroCampo.type === 'checkbox') membroCampo.checked = true; else if (membroCampo.tagName === 'SELECT') { for (var j = 0; j < membroCampo.options.length; j++) if (membroCampo.options[j].value === '1') membroCampo.value = '1'; } }
    lista.hidden = true; mostraSelo(m, false);
  }
  function desenha() {
    lista.innerHTML = itens.map(function (m, i) {
      return '<li data-i="' + i + '" class="' + (i === pos ? 'on' : '') + '"><b>' + h(m.nome) + '</b><small>Membro nº ' + h(m.id) + (m.cong ? ' · ' + h(m.cong) : '') +
        (m.nasc ? ' · nasc. ' + br(m.nasc) : '') + (m.situacao && m.situacao !== 'Ativo' ? ' · ' + h(m.situacao) : '') +
        (m.aluno ? ' · <span class="ja">já é aluno' + (m.aluno.classe ? ' (' + h(m.aluno.classe) + ')' : '') + '</span>' : '') + '</small></li>';
    }).join('') + '<li class="livre" data-i="-1">Não é membro da igreja — continuar só com o nome digitado</li>';
    lista.hidden = false;
  }
  lista.addEventListener('mousedown', function (e) { var li = e.target.closest('li'); if (!li) return; e.preventDefault(); var i = +li.getAttribute('data-i'); if (i < 0) { lista.hidden = true; return; } escolhe(i); });
  nome.addEventListener('input', function () {
    if (nome.readOnly) return;
    oculto.value = ''; clearTimeout(t);
    var q = nome.value.trim(); if (q.length < 3) { lista.hidden = true; return; }
    t = setTimeout(function () {
      fetch('membros-igreja.php?q=' + encodeURIComponent(q), { credentials: 'same-origin' }).then(function (r) { return r.json(); })
        .then(function (d) { if (!d || !d.ok) return; itens = d.membros || []; pos = -1; desenha(); }).catch(function () {});
    }, 250);
  });
  nome.addEventListener('keydown', function (e) {
    if (lista.hidden) return;
    if (e.key === 'ArrowDown') { pos = Math.min(pos + 1, itens.length - 1); desenha(); e.preventDefault(); }
    else if (e.key === 'ArrowUp') { pos = Math.max(pos - 1, 0); desenha(); e.preventDefault(); }
    else if (e.key === 'Enter' && pos >= 0) { escolhe(pos); e.preventDefault(); }
    else if (e.key === 'Escape') { lista.hidden = true; }
  });
  nome.addEventListener('blur', function () { setTimeout(function () { lista.hidden = true; }, 150); });

  // Na edição: mostra se o aluno já está ligado a um membro
  if (idAluno) {
    fetch('membros-igreja.php?aluno=' + encodeURIComponent(idAluno), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      if (d && d.ok && d.id_membro && d.membro) mostraSelo(d.membro, true);
      else if (d && d.ok && d.vinculo !== 'nao_membro') { selo.hidden = false; selo.className = 'ig-selo aviso'; selo.innerHTML = 'Este aluno ainda não está ligado ao cadastro da igreja. Digite o nome para procurar o membro, ou use a tela <a href="integracao-igreja.php">Integração com a igreja</a>.'; }
    }).catch(function () {});
  }
})();
