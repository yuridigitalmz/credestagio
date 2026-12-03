// Service worker: só guarda ficheiros estáticos (nunca páginas com dados pessoais).
const V = 'credestagio-v4';
const BASE = self.registration.scope; // termina em "/"
const ESTATICOS = ['assets/style.css', 'assets/app.js', 'assets/pwa.js', 'assets/logo.png', 'assets/icon-192.png', 'offline.html'].map(f => BASE + f);

self.addEventListener('install', e => e.waitUntil(caches.open(V).then(c => c.addAll(ESTATICOS)).then(() => self.skipWaiting())));
self.addEventListener('activate', e => e.waitUntil(
  caches.keys().then(ks => Promise.all(ks.filter(k => k !== V).map(k => caches.delete(k)))).then(() => self.clients.claim())));
self.addEventListener('fetch', e => {
  const r = e.request, u = new URL(r.url);
  if (r.method !== 'GET' || u.origin !== location.origin) return;
  if (r.mode === 'navigate') { e.respondWith(fetch(r).catch(() => caches.match(BASE + 'offline.html'))); return; }
  if (u.pathname.startsWith(new URL(BASE).pathname + 'assets/')) {
    // rede primeiro (as actualizações aparecem logo); a cópia guardada serve só quando não há internet
    e.respondWith(fetch(r).then(res => { const cp = res.clone(); caches.open(V).then(c => c.put(r, cp)); return res; }).catch(() => caches.match(r)));
  }
});
