// Botão "Instalar no computador / celular" (aplicativo do sistema)
(function () {
  if ('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
  var evento = null;
  function botoes() { return document.querySelectorAll('.app-instalar'); }
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault(); evento = e;
    botoes().forEach(function (b) { b.style.display = ''; });
  });
  window.addEventListener('appinstalled', function () { botoes().forEach(function (b) { b.style.display = 'none'; }); });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.app-instalar'); if (!b) return;
    e.preventDefault();
    if (evento) { evento.prompt(); evento.userChoice.then(function () { evento = null; botoes().forEach(function (x) { x.style.display = 'none'; }); }); }
    else alert('Para instalar: no Chrome ou Edge, clique no ícone de instalar na barra de endereço (ou no menu ⋮ → "Instalar @@SIGLA@@"). No iPhone: Compartilhar → "Adicionar à Tela de Início".');
  });
})();
