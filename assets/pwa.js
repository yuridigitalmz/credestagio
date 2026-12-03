if ('serviceWorker' in navigator) {
  const m = document.querySelector('link[rel="manifest"]');
  if (m) navigator.serviceWorker.register(new URL('sw.js', m.href).href).catch(() => {});
}
