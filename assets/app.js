document.addEventListener('click', e => {
  if (e.target.closest('[data-print]')) window.print();
});
document.addEventListener('submit', e => {
  const m = e.target.dataset.confirm;
  if (m && !confirm(m)) e.preventDefault();
});

document.addEventListener('click', e => {
  const b = e.target.closest('[data-copiar],[data-partilhar]');
  if (!b) return;
  const url = location.href.split('#')[0];
  const aviso = t => {
    let el = document.getElementById('toast');
    if (!el) { el = document.createElement('div'); el.id = 'toast'; el.className = 'toast'; el.setAttribute('role', 'status'); document.body.appendChild(el); }
    el.textContent = t; el.hidden = false; setTimeout(() => { el.hidden = true; }, 1800);
  };
  if (b.hasAttribute('data-partilhar') && navigator.share) { navigator.share({ title: document.title, url }).catch(() => {}); return; }
  if (navigator.clipboard) navigator.clipboard.writeText(url).then(() => aviso(b.dataset.msg || 'OK'));
});

document.addEventListener('click', e => {
  const b = e.target.closest('[data-ver-senha]');
  if (!b) return;
  const i = document.getElementById(b.dataset.verSenha);
  if (!i) return;
  const ver = i.type === 'password';
  i.type = ver ? 'text' : 'password';
  b.setAttribute('aria-pressed', ver ? 'true' : 'false');
  b.setAttribute('aria-label', ver ? b.dataset.ocultar : b.dataset.mostrar);
});
