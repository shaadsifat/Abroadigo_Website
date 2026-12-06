/* University landing page (PLAN 6.8): in-page tab highlight, programme filter,
   gallery lightbox (native <dialog>) and the click-to-load map facade (PLAN 15.6). */
export default function uniPage() {
  const doc = document;
  const $$ = (s, c = doc) => Array.from(c.querySelectorAll(s));

  /* ---------- Sticky tab nav: highlight the section in view ---------- */
  const links = $$('[data-tab-link]');
  if (links.length && 'IntersectionObserver' in window) {
    const nav = doc.querySelector('.uni-tabs__list');
    const byId = new Map(links.map((a) => [a.hash.slice(1), a]));
    let current = null;
    const set = (id) => {
      if (id === current) return;
      current = id;
      links.forEach((a) => { const on = a.hash === `#${id}`; a.classList.toggle('is-on', on); if (on) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current'); });
      const a = byId.get(id);
      if (a && nav.scrollWidth > nav.clientWidth) nav.scrollTo({ left: a.offsetLeft - 16, behavior: 'smooth' });
    };
    const io = new IntersectionObserver((es) => {
      es.forEach((e) => { if (e.isIntersecting) set(e.target.id); });
    }, { rootMargin: '-30% 0px -60% 0px' });
    byId.forEach((a, id) => { const s = doc.getElementById(id); if (s) io.observe(s); });
  }

  /* ---------- Programmes filter ---------- */
  const pf = doc.querySelector('[data-prog-filter]');
  if (pf) {
    pf.hidden = false;
    const rows = $$('[data-prog]');
    const q = pf.querySelector('[data-prog-q]'), lv = pf.querySelector('[data-prog-level]'), fd = pf.querySelector('[data-prog-field]');
    const count = doc.querySelector('[data-prog-count]'), empty = doc.querySelector('[data-prog-empty]');
    const run = () => {
      const t = (q.value || '').trim().toLowerCase();
      let n = 0;
      rows.forEach((r) => {
        const hit = (!t || r.textContent.toLowerCase().includes(t)) && (!lv || !lv.value || r.dataset.level === lv.value) && (!fd || !fd.value || r.dataset.field === fd.value);
        r.hidden = !hit; n += hit;
      });
      count.textContent = n; empty.hidden = n > 0;
    };
    pf.addEventListener('input', run);
    pf.addEventListener('change', run);
    doc.querySelector('[data-prog-reset]')?.addEventListener('click', () => { q.value = ''; if (lv) lv.value = ''; if (fd) fd.value = ''; run(); });
  }

  /* ---------- Gallery lightbox ---------- */
  const lb = doc.querySelector('[data-lightbox]');
  if (lb && typeof lb.showModal === 'function') {
    const items = $$('[data-gl]');
    const img = lb.querySelector('[data-lb-img]'), cap = lb.querySelector('[data-lb-cap]');
    let i = 0, opener = null, x0 = null;
    const show = (n) => {
      i = (n + items.length) % items.length;
      const a = items[i];
      img.src = a.href;
      img.alt = a.querySelector('img')?.alt || '';
      cap.textContent = `${i + 1} / ${items.length}`;
      // warm the next photo
      const nx = items[(i + 1) % items.length]; if (nx) { const p = new Image(); p.src = nx.href; }
    };
    items.forEach((a, n) => a.addEventListener('click', (e) => { e.preventDefault(); opener = a; show(n); lb.showModal(); }));
    lb.querySelector('[data-lb-prev]').addEventListener('click', () => show(i - 1));
    lb.querySelector('[data-lb-next]').addEventListener('click', () => show(i + 1));
    lb.querySelector('[data-lb-close]').addEventListener('click', () => lb.close());
    lb.addEventListener('click', (e) => { if (e.target === lb) lb.close(); });
    lb.addEventListener('keydown', (e) => { if (e.key === 'ArrowRight') show(i + 1); else if (e.key === 'ArrowLeft') show(i - 1); });
    lb.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', (e) => { if (x0 === null) return; const dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) show(i + (dx < 0 ? 1 : -1)); x0 = null; });
    lb.addEventListener('close', () => { img.removeAttribute('src'); opener?.focus(); });
    if (items.length < 2) lb.querySelectorAll('.lightbox__nav').forEach((b) => { b.hidden = true; });
  }

  /* ---------- Map facade: Google loads only after the click ---------- */
  doc.querySelectorAll('[data-map]').forEach((box) => {
    box.querySelector('[data-map-load]')?.addEventListener('click', () => {
      const f = doc.createElement('iframe');
      f.src = box.dataset.map;
      f.title = box.dataset.mapTitle || 'Map';
      f.loading = 'lazy';
      f.referrerPolicy = 'no-referrer-when-downgrade';
      f.className = 'map-facade__frame';
      box.classList.add('is-live');
      box.appendChild(f);
      f.focus();
    }, { once: true });
  });
}
