/* Portaria da EBD (Pacote Portaria 1 · nov/2026)
 * Lê o crachá (QR Code) e registra a presença na hora. Sem internet, guarda no
 * aparelho com a hora da leitura e envia sozinho quando a conexão volta.
 */
(function () {
  'use strict';
  var C = window.EBD_PORTARIA || {};
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* ---------- dados ---------- */
  var alunos = {}, porToken = {}, porCodigo = {}, classes = {}, visitantes = [];
  function carregar(estado, preservar) {
    var novos = {};
    (estado.classes || []).forEach(function (c) { classes[c.id] = c; });
    if (estado.visitantes) visitantes = estado.visitantes;
    (estado.alunos || []).forEach(function (a) {
      var antigo = alunos[a.id];
      if (preservar && antigo && (pendente(a.id) || (antigo._toque && Date.now() - antigo._toque < 8000))) {
        a.p = antigo.p; a.b = antigo.b; a.h = antigo.h; a.r = antigo.r; a.hc = antigo.hc; a.cedo = antigo.cedo; a._toque = antigo._toque;
      }
      novos[a.id] = a;
    });
    alunos = novos; porToken = {}; porCodigo = {};
    Object.keys(alunos).forEach(function (id) {
      var a = alunos[id];
      if (a.t) porToken[String(a.t).toUpperCase()] = a;
      if (a.k) porCodigo[String(a.k).toUpperCase()] = a;
    });
  }

  /* ---------- fila local (à prova de queda de internet) ---------- */
  var chaveFila = 'ebd_portaria_fila_' + C.data;
  function ler(k) { try { return JSON.parse(localStorage.getItem(k) || '[]'); } catch (e) { return []; } }
  function gravar(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  var fila = ler(chaveFila), enviando = false, tentativa = 0;
  function pendente(id) { return fila.some(function (x) { return String(x.aluno_id) === String(id); }); }

  function enfileirar(item) {
    var i = -1;
    fila.forEach(function (x, n) { if (String(x.aluno_id) === String(item.aluno_id)) i = n; });
    var emEnvio = enviando && i === 0;   // o primeiro da fila pode estar a caminho do servidor: não mexer nele
    if (i > -1 && !emEnvio && item.acao === 'marcar' && fila[i].acao === 'marcar') {
      // junta com o que já está esperando (a chegada continua sendo chegada, com a hora da leitura)
      fila[i].b = item.b; fila[i].h = item.h; fila[i].r = item.r;
    } else {
      if (i > -1 && !emEnvio) fila.splice(i, 1);
      fila.push(item);
    }
    gravar(chaveFila, fila);
    processar();
  }

  function enviar(p) {
    var fd = new FormData(); Object.keys(p).forEach(function (k) { fd.append(k, p[k]); });
    return fetch(C.api, { method: 'POST', body: fd, credentials: 'same-origin', cache: 'no-store', headers: { 'X-CSRF-Token': C.csrf } })
      .then(function (r) { return r.json(); });
  }

  var elStatus = $('#pStatus');
  function status(estado, texto) { elStatus.dataset.estado = estado; elStatus.textContent = texto; }
  function atualizarStatus() {
    if (!navigator.onLine) return status('off', fila.length ? 'Sem internet · ' + fila.length + ' guardado(s)' : 'Sem internet');
    if (enviando) return status('salvando', 'Salvando…');
    if (fila.length) return status('pendente', fila.length + ' pendente(s)');
    status('ok', 'Tudo salvo');
  }

  function processar() {
    atualizarStatus();
    if (enviando || !fila.length || !navigator.onLine) return;
    enviando = true; atualizarStatus();
    var item = fila[0];
    enviar(item).then(function (res) {
      if (res.ok) {
        tirar(item); tentativa = 0;
        var a = res.aluno && alunos[res.aluno.id];
        if (a && !pendente(a.id)) { a.p = res.aluno.p; a.b = res.aluno.b; a.h = res.aluno.h; a.r = res.aluno.r; a.hc = res.aluno.hc; a.cedo = res.aluno.cedo; desenhar(); if (atual && atual.id === a.id) mostrarChips(a); }
        if (res.finalizada && item.modo === 'chegada' && !res.ja) aviso('A chamada desta classe já estava finalizada. A presença foi registrada mesmo assim.');
      } else if (res.sessao === false) {
        tentativa = 99; aviso('Sua sessão expirou. Entre de novo — as leituras estão guardadas neste aparelho.', 'erro'); status('pendente', 'Entre novamente');
      } else if (res.recarregar) {
        tentativa = 99; aviso('Atualize esta página para continuar enviando.', 'erro');
      } else if (res.bloqueado) {
        tirar(item);
        var b = alunos[item.aluno_id];
        if (b && item.acao === 'marcar' && item.modo === 'chegada') { b.p = 0; b.hc = ''; b.cedo = 0; desenhar(); }
        cartao('erro', 'Não registrado', b ? b.n : 'Aluno', res.msg || 'Alteração bloqueada.', null); som('erro');
      } else { throw new Error(res.msg || 'erro'); }
    }).catch(function () {
      tentativa++;
      if (tentativa === 3) aviso('Não consegui salvar agora. Vou tentar de novo sozinho.', 'erro');
    }).then(function () {
      enviando = false; atualizarStatus();
      if (fila.length && navigator.onLine && tentativa < 50) setTimeout(processar, tentativa ? Math.min(30000, 1500 * tentativa) : 0);
    });
  }
  function tirar(item) { fila = fila.filter(function (x) { return x !== item; }); gravar(chaveFila, fila); }

  /* ---------- avisos e sons ---------- */
  var timerToast;
  function aviso(msg, tipo) {
    var t = $('#toast'); t.textContent = msg; t.dataset.tipo = tipo || 'ok'; t.classList.add('mostrar');
    clearTimeout(timerToast); timerToast = setTimeout(function () { t.classList.remove('mostrar'); }, tipo === 'erro' ? 5000 : 2600);
  }
  var audio = null;
  function som(tipo) {
    try {
      audio = audio || new (window.AudioContext || window.webkitAudioContext)();
      var tons = tipo === 'ok' ? [[880, 0, .13]] : tipo === 'ja' ? [[520, 0, .1], [520, .16, .1]] : [[220, 0, .35]];
      tons.forEach(function (t) {
        var o = audio.createOscillator(), g = audio.createGain();
        o.type = tipo === 'erro' ? 'square' : 'sine'; o.frequency.value = t[0];
        g.gain.value = .25; o.connect(g); g.connect(audio.destination);
        o.start(audio.currentTime + t[1]); o.stop(audio.currentTime + t[1] + t[2]);
      });
    } catch (e) {}
    if (navigator.vibrate) try { navigator.vibrate(tipo === 'ok' ? 60 : tipo === 'ja' ? [40, 60, 40] : 300); } catch (e) {}
  }

  /* ---------- cartão do último lido ---------- */
  var atual = null;
  function cartao(tipo, selo, nome, sub, aluno) {
    $('#pCartao').dataset.tipo = tipo;
    $('#pSelo').textContent = selo; $('#pNome').textContent = nome; $('#pClasse').textContent = sub;
    atual = aluno || null;
    $('#pChips').hidden = !aluno; $('#pDesfazer').hidden = !aluno;
    if (aluno) mostrarChips(aluno);
  }
  function mostrarChips(a) {
    $$('#pChips .chip').forEach(function (ch) { ch.classList.toggle('on', !!a[ch.dataset.campo]); });
  }
  function agoraHora() {
    var d = new Date(), z = function (n) { return (n < 10 ? '0' : '') + n; };
    return z(d.getHours()) + ':' + z(d.getMinutes()) + ':' + z(d.getSeconds());
  }
  function nomeClasse(a) { var c = classes[a.c]; return c ? c.nome + (c.cong ? ' · ' + c.cong : '') : ''; }
  function cedo(a, hhmm) { var c = classes[a.c]; return c && hhmm.slice(0, 5) <= c.hora ? 1 : 0; }

  function chegada(a, manual) {
    if (a.p) {
      cartao('ja', 'Já registrado' + (a.hc ? ' às ' + a.hc : ''), a.n, nomeClasse(a), a); som('ja');
      return;
    }
    var hora = agoraHora();
    a.p = 1; a.hc = hora.slice(0, 5); a.cedo = cedo(a, hora); a._toque = Date.now();
    cartao('ok', (a.cedo ? 'Chegou cedo · ' : 'Presente · ') + a.hc, a.n, nomeClasse(a) + (a.fora ? ' · sem matrícula neste trimestre' : ''), a);
    som('ok'); desenhar();
    enfileirar({ acao: 'marcar', modo: 'chegada', aluno_id: a.id, data_aula: C.data, hora: hora, b: a.b ? 1 : 0, h: a.h ? 1 : 0, r: a.r ? 1 : 0 });
  }

  $$('#pChips .chip').forEach(function (ch) {
    ch.addEventListener('click', function () {
      if (!atual || !atual.p) return;
      var k = ch.dataset.campo; atual[k] = atual[k] ? 0 : 1; atual._toque = Date.now();
      mostrarChips(atual);
      enfileirar({ acao: 'marcar', modo: 'extras', aluno_id: atual.id, data_aula: C.data, b: atual.b ? 1 : 0, h: atual.h ? 1 : 0, r: atual.r ? 1 : 0 });
    });
  });
  $('#pDesfazer').addEventListener('click', function () {
    if (!atual) return;
    var a = atual;
    if (!confirm('Desfazer a presença de ' + a.n + '?')) return;
    a.p = 0; a.b = 0; a.h = 0; a.r = 0; a.hc = ''; a.cedo = 0; a._toque = Date.now();
    fila = fila.filter(function (x) { return String(x.aluno_id) !== String(a.id); });
    fila.push({ acao: 'desfazer', aluno_id: a.id, data_aula: C.data }); gravar(chaveFila, fila);
    cartao('espera', 'Desfeito', 'Presença desfeita', a.n, null);
    desenhar(); processar();
  });

  /* ---------- leitura do código ---------- */
  var ultimoTexto = '', ultimoQuando = 0;
  function lido(texto) {
    texto = String(texto || '').trim();
    if (!texto) return;
    var agora = Date.now();
    if (texto === ultimoTexto && agora - ultimoQuando < 3500) { ultimoQuando = agora; return; }   // mesmo crachá ainda na frente da câmera
    ultimoTexto = texto; ultimoQuando = agora;
    var cod = texto.toUpperCase();
    if (cod.indexOf(C.prefixo) === 0) cod = cod.slice(C.prefixo.length);
    var a = porToken[cod] || porCodigo[cod];
    $('#pCamera').classList.add('leu'); setTimeout(function () { $('#pCamera').classList.remove('leu'); }, 500);
    if (!a) {
      cartao('erro', 'Crachá não reconhecido', 'Este código não é de um aluno de hoje', 'Procure pelo nome na lista abaixo ou fale com a secretaria.', null); som('erro');
      return;
    }
    chegada(a);
  }

  var video = $('#pVideo'), canvas = $('#pCanvas'), ctx = null, detector = null, lendo = false, ligada = false;
  function erroCamera(msg) { var e = $('#pCamErro'); e.textContent = msg; e.hidden = false; $('#pCamera').classList.remove('ligada'); ligada = false; }
  function ligarCamera() {
    $('#pCamErro').hidden = true;
    if (ligada) { fecharPainelCamera(); return; }
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { erroCamera('Este navegador não libera a câmera. Use o Chrome (Android) ou o Safari (iPhone), sempre pelo endereço com https.'); painelCamera('sem_suporte'); return; }
    navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false })
      .then(function (stream) {
        video.srcObject = stream; video.setAttribute('playsinline', ''); ligada = true;
        $('#pCamera').classList.add('ligada'); fecharPainelCamera();
        return video.play();
      }).then(function () {
        if ('BarcodeDetector' in window) { try { detector = new window.BarcodeDetector({ formats: ['qr_code'] }); } catch (e) { detector = null; } }
        manterTela(); laco();
      }).catch(function (e) {
        var nome = (e && e.name) || 'erro';
        if (ligada) return;   // a câmera abriu; só o início do vídeo reclamou
        var negada = nome === 'NotAllowedError' || nome === 'SecurityError' || nome === 'PermissionDeniedError';
        erroCamera(negada
          ? 'A câmera está bloqueada neste aparelho. Toque em "Ligar a câmera" para ver como liberar.'
          : 'Não consegui abrir a câmera (' + nome + '). Você pode registrar pelo nome na lista abaixo.');
        painelCamera(negada ? 'negada' : (nome === 'NotFoundError' || nome === 'OverconstrainedError' ? 'sem_camera' : (nome === 'NotReadableError' || nome === 'AbortError' ? 'ocupada' : 'erro')), nome);
      });
  }

  /* ---------- plano B: ler o crachá por foto (usa a câmera do celular, sem depender da permissão do site) ---------- */
  function lerPorFoto() {
    var inp = document.createElement('input');
    inp.type = 'file'; inp.accept = 'image/*'; inp.setAttribute('capture', 'environment'); inp.style.display = 'none';
    document.body.appendChild(inp);
    inp.addEventListener('change', function () { var f = inp.files && inp.files[0]; inp.remove(); if (f) decodificarFoto(f); });
    inp.click();
  }
  function decodificarFoto(arquivo) {
    cartao('espera', 'Lendo a foto…', 'Procurando o QR Code', 'Aguarde um instante.', null);
    var url = URL.createObjectURL(arquivo), img = new Image();
    var falhou = function () { cartao('erro', 'Não li o crachá', 'Tire outra foto', 'Chegue mais perto, com o QR Code inteiro, parado e bem iluminado.', null); som('erro'); };
    img.onerror = function () { URL.revokeObjectURL(url); falhou(); };
    img.onload = function () {
      URL.revokeObjectURL(url);
      var achou = null, w = img.naturalWidth, h = img.naturalHeight, cv = document.createElement('canvas'), tamanhos = [1400, 900, 600, 2200];
      try {
        for (var i = 0; i < tamanhos.length && !achou && w && h && window.jsQR; i++) {
          var esc = Math.min(1, tamanhos[i] / Math.max(w, h));
          if (i === 3 && esc === Math.min(1, tamanhos[0] / Math.max(w, h))) break;
          cv.width = Math.round(w * esc); cv.height = Math.round(h * esc);
          var cx = cv.getContext('2d'); cx.drawImage(img, 0, 0, cv.width, cv.height);
          var d = cx.getImageData(0, 0, cv.width, cv.height);
          var q = window.jsQR(d.data, d.width, d.height, { inversionAttempts: 'attemptBoth' });
          if (q && q.data) achou = q.data;
        }
      } catch (e) {}
      if (achou) { ultimoTexto = ''; lido(achou); window.scrollTo({ top: 0, behavior: 'smooth' }); }
      else falhou();
    };
    img.src = url;
  }

  /* ---------- painel "Autorizar a câmera": aparece em todo aparelho que ainda não liberou ---------- */
  var painelCam = null, estadoPerm = '';
  function fecharPainelCamera() { if (painelCam) { painelCam.remove(); painelCam = null; } }
  function painelCamera(tipo, detalhe) {
    fecharPainelCamera();
    var ua = navigator.userAgent || '', ios = /iPhone|iPad|iPod/i.test(ua), android = /Android/i.test(ua);
    var semBarra = false; try { semBarra = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true; } catch (e) {}
    var outroNav = android && /MiuiBrowser|XiaoMi|SamsungBrowser|HeyTapBrowser|OPR\/|OPT\/|UCBrowser|Firefox|EdgA|VivoBrowser|HuaweiBrowser/i.test(ua);
    var foraDoChrome = android && (semBarra || outroNav);
    var passosAndroid = foraDoChrome
      ? ['Abra o aplicativo Chrome (o do ícone colorido) — ' + (semBarra ? 'não use o ícone da tela inicial.' : 'este celular abriu em outro navegador.'), 'No Chrome, digite: ' + location.host + location.pathname, 'Toque no cadeado ao lado do endereço › Permissões › Câmera › Permitir.', 'Se não aparecer: Configurações do celular › Apps › Chrome › Permissões › Câmera › Permitir.']
      : ['Toque no cadeado (ou no ícone ao lado do endereço), lá no alto.', 'Toque em "Permissões".', 'Em Câmera, escolha "Permitir".', 'Se não aparecer: Configurações do celular › Apps › Chrome › Permissões › Câmera › Permitir.'];
    var T = {
      pedir: ['📷', 'Autorizar a câmera', 'A portaria usa a câmera deste aparelho para ler os crachás. Toque no botão abaixo e, quando o celular perguntar, escolha "Permitir".', [], 'Autorizar a câmera'],
      negada: ['🔒', 'A câmera está bloqueada', 'Este aparelho já recusou a câmera para este site, por isso ele não pergunta de novo. Para liberar:',
        ios ? ['Toque em "aA" (ou no ícone ao lado do endereço, no alto ou embaixo da tela).', 'Toque em "Ajustes do Site".', 'Em Câmera, escolha "Permitir".', 'Se não aparecer: Ajustes do iPhone › Safari › Câmera › Permitir.']
            : passosAndroid,
        'Já liberei — tentar de novo'],
      app: ['↗️', 'Abra no navegador do celular', 'Esta página abriu dentro de outro aplicativo (WhatsApp, Instagram, Facebook…), e ali a câmera não é liberada. Abra o endereço no ' + (ios ? 'Safari' : 'Chrome') + '.', [], 'Tentar assim mesmo'],
      sem_suporte: ['⚠️', 'Este navegador não libera a câmera', 'Use o ' + (ios ? 'Safari' : 'Chrome') + ' atualizado e confira se o endereço começa com https://', [], ''],
      servidor: ['⚠️', 'Câmera bloqueada pelo servidor', 'O bloqueio não é deste celular: a hospedagem do site está impedindo a câmera. Avise o pastor/suporte do sistema. Enquanto isso, registre pelo nome.', [], 'Tentar assim mesmo'],
      sem_camera: ['⚠️', 'Não encontrei câmera', 'Este aparelho não tem câmera disponível para o navegador. Registre a presença pelo nome.', [], 'Tentar de novo'],
      ocupada: ['⚠️', 'A câmera está em uso', 'Outro aplicativo está usando a câmera. Feche o aplicativo da câmera, o WhatsApp ou outra aba e tente de novo.', [], 'Tentar de novo'],
      erro: ['⚠️', 'Não consegui abrir a câmera', 'Erro: ' + (detalhe || 'desconhecido') + '. Tente de novo; se continuar, registre pelo nome.', [], 'Tentar de novo']
    }[tipo];
    if (!T) return;
    var el = function (tag, cls, txt) { var x = document.createElement(tag); if (cls) x.className = cls; if (txt) x.textContent = txt; return x; };
    painelCam = el('div', 'pt-cam-painel'); painelCam.setAttribute('role', 'dialog'); painelCam.setAttribute('aria-modal', 'true');
    var cx = el('div', 'pt-cam-caixa');
    cx.appendChild(el('div', 'pt-cam-ic', T[0])); cx.appendChild(el('h2', '', T[1])); cx.appendChild(el('p', '', T[2]));
    if (T[3].length) { var ol = el('ol'); T[3].forEach(function (t) { ol.appendChild(el('li', '', t)); }); cx.appendChild(ol); }
    if (T[4]) {
      var b = el('button', 'btn btn-chama btn-bloco', T[4]); b.type = 'button';
      b.addEventListener('click', function () { b.disabled = true; b.textContent = 'Abrindo a câmera…'; som('ok'); ligarCamera(); });
      cx.appendChild(b);
    }
    if (tipo !== 'pedir') {   // plano B que não depende da permissão do site: a câmera do próprio celular tira a foto
      var bf = el('button', 'btn btn-primario btn-bloco', '📸 Ler o crachá tirando foto'); bf.type = 'button';
      bf.addEventListener('click', function () { fecharPainelCamera(); lerPorFoto(); }); cx.appendChild(bf);
    }
    if (tipo === 'app' || (tipo === 'negada' && foraDoChrome)) {
      if (android) { var ch = el('a', 'btn btn-primario btn-bloco', 'Abrir no Chrome'); ch.href = 'intent://' + location.host + location.pathname + location.search + '#Intent;scheme=https;package=com.android.chrome;end'; cx.appendChild(ch); }
      var cp = el('button', 'btn btn-claro btn-bloco', 'Copiar o endereço'); cp.type = 'button';
      cp.addEventListener('click', function () {
        var ok = function () { cp.textContent = 'Endereço copiado — cole no ' + (ios ? 'Safari' : 'Chrome'); };
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(location.href).then(ok, function () { prompt('Copie o endereço:', location.href); });
        else prompt('Copie o endereço:', location.href);
      });
      cx.appendChild(cp);
    }
    if (tipo === 'negada') { var rc = el('button', 'btn btn-claro btn-bloco', 'Recarregar a página'); rc.type = 'button'; rc.addEventListener('click', function () { location.reload(); }); cx.appendChild(rc); }
    var sem = el('button', 'btn btn-texto btn-bloco', 'Continuar sem câmera (registrar pelo nome)'); sem.type = 'button';
    sem.addEventListener('click', fecharPainelCamera); cx.appendChild(sem);
    if (tipo !== 'pedir') {
      var nav = (/(SamsungBrowser|MiuiBrowser|HeyTapBrowser|EdgA|OPR|Firefox|CriOS|Chrome|Version)\/(\d+)/.exec(ua) || []);
      cx.appendChild(el('p', 'pt-cam-diag', 'Diagnóstico: ' + (nav[1] || 'navegador?') + ' ' + (nav[2] || '') + (/; wv\)/.test(ua) ? ' (dentro de outro app)' : '') + (semBarra ? ' · aberto pelo ícone da tela inicial' : '') + ' · permissão: ' + (estadoPerm || '?') + (detalhe ? ' · erro: ' + detalhe : '') + (window.isSecureContext ? '' : ' · sem https')));
    }
    painelCam.appendChild(cx); document.body.appendChild(painelCam);
  }
  /** Ao entrar: câmera já liberada abre sozinha; senão sobe o painel pedindo a autorização. */
  function prepararCamera() {
    var ua = navigator.userAgent || '';
    if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      return painelCamera(/FBAN|FBAV|FB_IAB|Instagram|Line\/|MicroMessenger|; wv\)/i.test(ua) ? 'app' : 'sem_suporte');
    }
    if (/FBAN|FBAV|FB_IAB|Instagram|Line\/|MicroMessenger|; wv\)/i.test(ua)) return painelCamera('app');
    try { if (document.featurePolicy && document.featurePolicy.allowsFeature && !document.featurePolicy.allowsFeature('camera')) return painelCamera('servidor'); } catch (e) {}
    if (!navigator.permissions || !navigator.permissions.query) return painelCamera('pedir');
    navigator.permissions.query({ name: 'camera' }).then(function (st) {
      estadoPerm = st.state;
      if (st.state === 'granted') ligarCamera();
      else painelCamera(st.state === 'denied' ? 'negada' : 'pedir');
      st.onchange = function () { if (st.state === 'granted' && !ligada) ligarCamera(); };
    }).catch(function () { painelCamera('pedir'); });
  }
  function laco() {
    if (!ligada) return;
    if (lendo || document.hidden || video.readyState < 2) return void setTimeout(laco, 160);
    lendo = true;
    var fim = function () { lendo = false; setTimeout(laco, 140); };
    if (detector) {
      detector.detect(video).then(function (r) { if (r && r.length) lido(r[0].rawValue); })
        .catch(function () { detector = null; }).then(fim);
      return;
    }
    try {
      var w = video.videoWidth, h = video.videoHeight;
      if (w && h && window.jsQR) {
        var esc = Math.min(1, 640 / Math.max(w, h));
        canvas.width = Math.round(w * esc); canvas.height = Math.round(h * esc);
        ctx = ctx || canvas.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        var img = ctx.getImageData(0, 0, canvas.width, canvas.height);
        var q = window.jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' });
        if (q && q.data) lido(q.data);
      }
    } catch (e) {}
    fim();
  }
  var trava = null;
  function manterTela() {
    if (!('wakeLock' in navigator)) return;
    navigator.wakeLock.request('screen').then(function (t) { trava = t; }).catch(function () {});
  }
  $('#pLigar').addEventListener('click', function () { som('ok'); ligarCamera(); });
  $('#pCamErro').addEventListener('click', function () { ligarCamera(); });
  (function () {   // botão fixo de leitura por foto, logo abaixo da câmera (some quando a câmera está ligada)
    var b = document.createElement('button'); b.type = 'button'; b.id = 'pFoto'; b.className = 'btn btn-claro btn-bloco pt-btn-foto'; b.textContent = '📸 Ler o crachá tirando foto';
    b.addEventListener('click', lerPorFoto);
    var cam = $('#pCamera'); cam.parentNode.insertBefore(b, cam.nextSibling);
  })();
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) { if (ligada) manterTela(); processar(); consultar(); }
  });

  /* ---------- listas ---------- */
  var aba = 'chegadas';
  function semAcento(s) { return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  function linha(a, comBotao) {
    var li = document.createElement('li');
    var n = document.createElement('span'); n.className = 'pa-nome'; n.textContent = a.n;
    var s = document.createElement('small'); s.textContent = nomeClasse(a) + (a.p && (a.b || a.h || a.r) ? ' · ' + [a.b ? 'Bíblia' : '', a.h ? 'Harpa' : '', a.r ? 'Revista' : ''].filter(Boolean).join(', ') : '');
    n.appendChild(s); li.appendChild(n);
    if (a.p) {
      var hsp = document.createElement('span'); hsp.className = 'pa-hora' + (a.cedo ? '' : ' tarde'); hsp.textContent = a.hc || 'presente'; li.appendChild(hsp);
      li.addEventListener('click', function () { cartao(a.cedo ? 'ok' : 'ja', (a.cedo ? 'Chegou cedo' : 'Presente') + (a.hc ? ' · ' + a.hc : ''), a.n, nomeClasse(a), a); window.scrollTo({ top: 0, behavior: 'smooth' }); });
    } else if (comBotao) {
      var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-primario btn-mini'; b.textContent = 'Chegou';
      b.addEventListener('click', function () { chegada(a, true); window.scrollTo({ top: 0, behavior: 'smooth' }); });
      li.appendChild(b);
    }
    return li;
  }
  function linhaVisitante(v) {
    var li = document.createElement('li');
    var n = document.createElement('span'); n.className = 'pa-nome'; n.textContent = v.n;
    var s = document.createElement('small'); var c = classes[v.c]; s.textContent = c ? c.nome + (c.cong ? ' · ' + c.cong : '') : ''; n.appendChild(s); li.appendChild(n);
    var t = document.createElement('span'); t.className = 'pa-visit' + (v.m ? ' membro' : ''); t.textContent = (v.m ? 'membro da igreja' : 'visitante') + (v.hc ? ' · ' + v.hc : ''); li.appendChild(t);
    return li;
  }
  function desenhar() {
    var lista = Object.keys(alunos).map(function (id) { return alunos[id]; });
    var pv = $('#pVisit'); if (pv) pv.textContent = visitantes.length;
    var pres = lista.filter(function (a) { return a.p; });
    $('#pPresentes').textContent = pres.length;
    $('#pCedo').textContent = pres.filter(function (a) { return a.cedo; }).length;
    $('#pFaltam').textContent = lista.length - pres.length;

    var q = semAcento($('#pBusca').value.trim());
    var ul = $('#pAlunos'); ul.innerHTML = '';
    var dica = '';
    var porNome = function (x, y) { return x.n.localeCompare(y.n, 'pt-BR'); };
    if (q) {
      var achados = lista.filter(function (a) { return semAcento(a.n).indexOf(q) > -1; }).sort(porNome).slice(0, 40);
      achados.forEach(function (a) { ul.appendChild(linha(a, true)); });
      var visAch = visitantes.filter(function (v) { return semAcento(v.n).indexOf(q) > -1; });
      visAch.forEach(function (v) { ul.appendChild(linhaVisitante(v)); });
      if (!achados.length && !visAch.length) dica = 'Nenhum aluno com esse nome entre as classes de hoje.';
    } else if (aba === 'chegadas') {
      pres.map(function (a) { return { hc: a.hc || '', n: a.n, a: a }; }).concat(visitantes.map(function (v) { return { hc: v.hc || '', n: v.n, v: v }; }))
        .sort(function (x, y) { return y.hc.localeCompare(x.hc) || x.n.localeCompare(y.n, 'pt-BR'); })
        .forEach(function (x) { ul.appendChild(x.a ? linha(x.a, false) : linhaVisitante(x.v)); });
      if (!pres.length && !visitantes.length) dica = 'Ninguém registrado ainda. Leia o primeiro crachá.';
    } else if (aba === 'faltam') {
      lista.filter(function (a) { return !a.p; }).sort(porNome).forEach(function (a) { ul.appendChild(linha(a, true)); });
      if (pres.length === lista.length && lista.length) dica = 'Todos presentes. Glória a Deus!';
    } else {
      Object.keys(classes).map(function (id) { return classes[id]; }).sort(function (x, y) { return (x.cong + x.nome).localeCompare(y.cong + y.nome, 'pt-BR'); }).forEach(function (c) {
        var da = lista.filter(function (a) { return a.c === c.id; });
        var g = document.createElement('li'); g.className = 'pa-grupo';
        var vc = visitantes.filter(function (v) { return v.c === c.id; });
        var t = document.createElement('span'); t.textContent = c.nome + (c.cong ? ' · ' + c.cong : '');
        var pf = document.createElement('small'); pf.textContent = c.prof ? 'Prof.: ' + c.prof : 'Professor(a) do dia não informado'; t.appendChild(pf);
        var k = document.createElement('span'); k.textContent = da.filter(function (a) { return a.p; }).length + ' de ' + da.length + (vc.length ? ' + ' + vc.length + ' visit.' : '') + (c.finalizada ? ' · finalizada' : '') + (c.trava ? ' · travada' : '');
        g.appendChild(t); g.appendChild(k); ul.appendChild(g);
        da.sort(porNome).forEach(function (a) { ul.appendChild(linha(a, true)); });
        vc.forEach(function (v) { ul.appendChild(linhaVisitante(v)); });
      });
    }
    $('#pDica').textContent = dica;
  }
  $('#pBusca').addEventListener('input', desenhar);
  $$('.pt-abas .chip').forEach(function (b) {
    b.addEventListener('click', function () { aba = b.dataset.aba; $$('.pt-abas .chip').forEach(function (x) { x.classList.toggle('on', x === b); }); desenhar(); });
  });

  /* ---------- visitante ---------- */
  var folha = $('#pFolha');
  $('#pVisitante').addEventListener('click', function () {
    var sel = $('#vClasse'); sel.innerHTML = '';
    Object.keys(classes).map(function (id) { return classes[id]; }).sort(function (x, y) { return (x.cong + x.nome).localeCompare(y.cong + y.nome, 'pt-BR'); }).forEach(function (c) {
      var o = document.createElement('option'); o.value = c.id; o.textContent = c.nome + (c.cong ? ' · ' + c.cong : ''); sel.appendChild(o);
    });
    $('#vErro').hidden = true; limparMembro(); $('#vResultados').hidden = true; folha.hidden = false; $('#vNome').focus();
  });

  /* ----- procura primeiro no cadastro da igreja; não achando, vale o nome digitado ----- */
  var vMembro = null, timerBusca = null, seqBusca = 0;
  function limparMembro() {
    vMembro = null; $('#vMembroSel').hidden = true; $('#vNome').readOnly = false;
  }
  function escolherMembro(m) {
    vMembro = m; $('#vNome').value = m.nome; $('#vNome').readOnly = true; $('#vResultados').hidden = true;
    var sel = $('#vMembroSel'); sel.innerHTML = '';
    var t = document.createElement('span'); t.textContent = '✓ Membro nº ' + m.id + ' do cadastro da igreja' + (m.cong ? ' · ' + m.cong : '');
    var b = document.createElement('button'); b.type = 'button'; b.textContent = 'trocar';
    b.addEventListener('click', function () { limparMembro(); $('#vNome').value = ''; $('#vNome').focus(); });
    sel.appendChild(t); sel.appendChild(b); sel.hidden = false;
  }
  function item(txt, sub, classe) {
    var li = document.createElement('li'); if (classe) li.className = classe; li.textContent = txt;
    if (sub) { var s = document.createElement('small'); s.textContent = sub; li.appendChild(s); }
    return li;
  }
  function mostrarResultados(lista, termo, falha) {
    var ul = $('#vResultados'); ul.innerHTML = '';
    if (falha) ul.appendChild(item(falha, '', 'info'));
    (lista || []).forEach(function (m) {
      var jaAluno = m.aluno && m.aluno.status === 'ATIVO';
      var sub = 'Membro nº ' + m.id + (m.cong ? ' · ' + m.cong : '') + (jaAluno ? ' · já é aluno da EBD' + (m.aluno.classe ? ' (' + m.aluno.classe + ')' : '') + ' — toque para dar presença' : ' · não matriculado na EBD');
      var li = item(m.nome, sub, jaAluno ? 'ja' : '');
      li.addEventListener('click', function () {
        if (jaAluno) {
          var a = alunos[m.aluno.id];
          if (a) { folha.hidden = true; $('#vNome').value = ''; chegada(a, true); window.scrollTo({ top: 0, behavior: 'smooth' }); }
          else { var e = $('#vErro'); e.textContent = m.nome + ' já é aluno(a) da EBD, mas a classe dele(a) não tem aula hoje nesta portaria.'; e.hidden = false; }
          return;
        }
        escolherMembro(m);
      });
      ul.appendChild(li);
    });
    if (!falha && lista && !lista.length) ul.appendChild(item('Ninguém com esse nome no cadastro da igreja.', '', 'info'));
    var livre = item('Não é do cadastro da igreja — registrar "' + termo.toUpperCase() + '" como visitante', '', 'livre');
    livre.addEventListener('click', function () { ul.hidden = true; $('#vClasse').focus(); });
    ul.appendChild(livre);
    ul.hidden = false;
  }
  function buscarMembros() {
    var termo = $('#vNome').value.trim();
    if (vMembro || termo.length < 2 || !C.busca) { $('#vResultados').hidden = true; return; }
    if (!navigator.onLine) return mostrarResultados([], termo, 'Sem internet: não dá para consultar o cadastro da igreja agora.');
    var seq = ++seqBusca;
    fetch(C.busca + '?q=' + encodeURIComponent(termo), { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (r) {
        if (seq !== seqBusca || vMembro) return;
        if (!r || !r.ok) return mostrarResultados([], termo, 'O cadastro da igreja não respondeu agora. Pode registrar pelo nome digitado.');
        mostrarResultados(r.membros || [], termo, '');
      }).catch(function () { if (seq === seqBusca) mostrarResultados([], termo, 'O cadastro da igreja não respondeu agora. Pode registrar pelo nome digitado.'); });
  }
  $('#vNome').addEventListener('input', function () { clearTimeout(timerBusca); timerBusca = setTimeout(buscarMembros, 350); });
  $$('[data-fechar]', folha).forEach(function (x) { x.addEventListener('click', function () { folha.hidden = true; }); });
  $('#vSalvar').addEventListener('click', function () {
    var erro = $('#vErro'), nome = $('#vNome').value.trim(), btn = this;
    var falha = function (m) { erro.textContent = m; erro.hidden = false; };
    if (nome.length < 2) return falha('Digite o nome do visitante.');
    if (!navigator.onLine) return falha('Sem internet agora. Anote o nome e registre quando a conexão voltar.');
    btn.disabled = true;
    enviar({ acao: 'visitante', classe_id: $('#vClasse').value, nome: nome, id_membro: vMembro ? vMembro.id : 0, telefone: $('#vTel').value, convidado_por: $('#vConv').value })
      .then(function (r) {
        btn.disabled = false;
        if (!r.ok) return falha(r.msg || 'Não foi possível salvar.');
        $('#vNome').value = ''; $('#vTel').value = ''; $('#vConv').value = ''; limparMembro(); $('#vResultados').hidden = true; folha.hidden = true;
        if (r.visitante) { visitantes.push(r.visitante); desenhar(); }
        aviso(r.msg || 'Registrado. Seja bem-vindo(a)!'); som('ok');
      }).catch(function () { btn.disabled = false; falha('Falha de conexão. Tente de novo.'); });
  });
  $('#vNome').addEventListener('input', function () { $('#vErro').hidden = true; });

  /* ---------- sincronizar com outros celulares e com os professores ---------- */
  function consultar() {
    if (document.hidden || !navigator.onLine || enviando) return;
    enviar({ acao: 'estado' }).then(function (r) {
      if (!r || !r.ok) return;
      if (r.data && r.data !== C.data) { location.reload(); return; }   // virou o dia
      carregar(r, true); desenhar();
      if (atual && alunos[atual.id]) { atual = alunos[atual.id]; mostrarChips(atual); }
    }).catch(function () {});
  }

  window.addEventListener('online', function () { tentativa = 0; processar(); });
  window.addEventListener('offline', atualizarStatus);
  window.addEventListener('beforeunload', function (ev) { if (fila.length) { ev.preventDefault(); ev.returnValue = ''; } });

  carregar(C.estado || {}, false);
  // leituras guardadas de antes (página recarregada sem internet) voltam a aparecer como presentes
  fila.forEach(function (x) {
    var a = alunos[x.aluno_id]; if (!a) return;
    if (x.acao === 'marcar') { a.p = 1; a.b = +x.b; a.h = +x.h; a.r = +x.r; if (x.hora && !a.hc) { a.hc = x.hora.slice(0, 5); a.cedo = cedo(a, x.hora); } }
    else if (x.acao === 'desfazer') { a.p = 0; a.hc = ''; a.cedo = 0; }
  });
  desenhar(); processar();
  setInterval(consultar, 20000);
  prepararCamera();   // câmera já liberada abre sozinha; senão sobe o painel "Autorizar a câmera"

  window.EBD_PORTARIA_TESTE = { lido: lido, alunos: function () { return alunos; }, fila: function () { return fila; } };
})();
