// Service worker do @@SIGLA@@: permite instalar o sistema como aplicativo.
// Não guarda páginas nem dados (tudo vem sempre do servidor); só mostra um aviso se a internet cair.
const OFFLINE = '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sem conexão</title><body style="font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#1e1b4b;color:#fff;text-align:center;padding:20px"><div><h1>Sem conexão com a internet</h1><p>Verifique a internet e tente de novo.</p><button onclick="location.reload()" style="padding:12px 20px;border:0;border-radius:10px;font-size:16px;font-weight:bold;cursor:pointer">Tentar de novo</button></div>';
self.addEventListener('install', e => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
self.addEventListener('fetch', e => {
  if (e.request.mode !== 'navigate') return;
  e.respondWith(fetch(e.request).catch(() => new Response(OFFLINE, { headers: { 'Content-Type': 'text/html; charset=utf-8' } })));
});
