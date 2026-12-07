/* Student reviews: an endless strip (the cards repeat, so it never rewinds), swipe / mouse drag / arrows,
   calm auto-advance that pauses on hover, focus, touch and off screen. Click a card to read it large,
   with previous / next arrows, keyboard, swipe and Esc. */
export default function initReviews(root) {
  const track = root.querySelector('.rv__track');
  const real = [...track.children];
  const n = real.length;
  const dots = [...root.querySelectorAll('.rv__dot')];
  const sec = root.closest('section');
  const speed = (+root.dataset.speed || 0) * 1000;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const dlg = sec.querySelector('.rvx');
  const loop = n > 1;

  // Endless strip: one copy of the set before and one after the real cards.
  if (loop) {
    const copy = () => real.map((li) => { const c = li.cloneNode(true); c.setAttribute('aria-hidden', 'true'); c.dataset.clone = ''; c.querySelectorAll('button, a').forEach((x) => { x.tabIndex = -1; }); return c; });
    track.prepend(...copy());
    track.append(...copy());
  }
  const all = [...track.children];
  const pad = () => parseFloat(getComputedStyle(track).scrollPaddingLeft) || 0;
  const posOf = (li) => li.offsetLeft - pad();
  const step = () => (n > 1 ? real[1].offsetLeft - real[0].offsetLeft : 0);
  const setW = () => step() * n;
  const base = () => posOf(real[0]);
  const jump = (left) => { track.style.scrollBehavior = 'auto'; track.style.scrollSnapType = 'none'; track.scrollLeft = left; track.offsetWidth; track.style.scrollSnapType = ''; track.style.scrollBehavior = ''; };
  // Keep the view inside the middle copy (invisible jump of exactly one set width).
  const settle = () => {
    if (!loop) return;
    const s = step(), w = setW(), b = base();
    if (track.scrollLeft < b - s / 2) jump(track.scrollLeft + w);
    else if (track.scrollLeft > b + w - s / 2) jump(track.scrollLeft - w);
  };
  const index = () => (n ? ((Math.round((track.scrollLeft - base()) / (step() || 1)) % n) + n) % n : 0);
  if (loop) {
    jump(base());
    addEventListener('resize', () => jump(base() + index() * step()), { passive: true });
  }

  const go = (dir) => { if (!loop) return; settle(); track.scrollBy({ left: dir * step(), behavior: reduce ? 'auto' : 'smooth' }); };
  sec.querySelector('[data-rv-prev]')?.addEventListener('click', () => { go(-1); hold(); });
  sec.querySelector('[data-rv-next]')?.addEventListener('click', () => { go(1); hold(); });

  let raf = 0, endT = 0;
  const onEnd = () => { if (!down) settle(); };
  track.addEventListener('scroll', () => {
    cancelAnimationFrame(raf);
    raf = requestAnimationFrame(() => { const c = index(); dots.forEach((d, k) => d.classList.toggle('is-on', k === c)); });
    clearTimeout(endT); endT = setTimeout(onEnd, 140);
  }, { passive: true });

  // Mouse drag (touch scrolls natively).
  let down = false, sx = 0, sl = 0, moved = false;
  track.addEventListener('pointerdown', (e) => {
    if (e.pointerType !== 'mouse' || e.button !== 0) return;
    down = true; moved = false; sx = e.clientX; sl = track.scrollLeft;
    track.classList.add('is-drag');
  });
  addEventListener('pointermove', (e) => {
    if (!down) return;
    const dx = e.clientX - sx;
    if (Math.abs(dx) > 5) moved = true;
    track.scrollLeft = sl - dx;
  });
  addEventListener('pointerup', () => {
    if (!down) return;
    down = false; track.classList.remove('is-drag');
    const s = step() || 1;
    track.scrollTo({ left: base() + Math.round((track.scrollLeft - base()) / s) * s, behavior: 'smooth' });
    hold();
  });
  track.addEventListener('click', (e) => { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);

  // Auto-advance.
  let paused = false, seen = false, holdUntil = 0;
  const hold = () => { holdUntil = Date.now() + 8000; };
  if (speed > 0 && !reduce && loop) {
    setInterval(() => { if (!paused && seen && !down && !dlg?.open && Date.now() > holdUntil && !document.hidden) go(1); }, speed);
    new IntersectionObserver(([en]) => { seen = en.isIntersecting; }, { threshold: 0.3 }).observe(track);
    track.addEventListener('pointerenter', () => { paused = true; });
    track.addEventListener('pointerleave', () => { paused = false; });
    track.addEventListener('focusin', () => { paused = true; });
    track.addEventListener('focusout', () => { paused = false; });
    track.addEventListener('touchstart', hold, { passive: true });
  }
  track.addEventListener('keydown', (e) => {
    if (e.target.closest('.rv__open') && !['ArrowLeft', 'ArrowRight'].includes(e.key)) return;
    if (e.key === 'ArrowRight') { e.preventDefault(); go(1); hold(); }
    if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); hold(); }
  });

  // ---------- Reader (lightbox) ----------
  if (!dlg) return;
  const stage = dlg.querySelector('[data-rvx-stage]'), count = dlg.querySelector('[data-rvx-count]'),
    nameEl = dlg.querySelector('[data-rvx-name]'), src = dlg.querySelector('[data-rvx-src]');
  let cur = 0, opener = null;
  const show = (i, dir = 0) => {
    cur = (i + n) % n;
    const li = real[cur];
    const pic = li.querySelector('picture, img').cloneNode(true);
    pic.querySelectorAll('source, img').forEach((x) => { if (x.sizes !== undefined) x.sizes = '(max-width: 900px) 94vw, 860px'; x.loading = 'eager'; });
    const wrap = document.createElement('div');
    wrap.className = 'rvx__img' + (dir && !reduce ? (dir > 0 ? ' from-r' : ' from-l') : '');
    wrap.append(pic);
    stage.replaceChildren(wrap);
    count.textContent = `${cur + 1} / ${n}`;
    nameEl.textContent = li.dataset.name || '';
    if (li.dataset.href) { src.href = li.dataset.href; src.hidden = false; } else src.hidden = true;
    dlg.classList.toggle('is-single', n < 2);
  };
  track.addEventListener('click', (e) => {
    const b = e.target.closest('.rv__open');
    if (!b) return;
    opener = b;
    show(+b.closest('.rv__item').dataset.i);
    dlg.showModal();
    document.documentElement.classList.add('rvx-lock');
    dlg.querySelector('[data-rvx-next]').focus({ preventScroll: true });
  });
  const close = () => dlg.close();
  dlg.addEventListener('close', () => { document.documentElement.classList.remove('rvx-lock'); opener?.focus({ preventScroll: true }); });
  dlg.querySelector('[data-rvx-close]').addEventListener('click', close);
  dlg.querySelector('[data-rvx-prev]').addEventListener('click', () => show(cur - 1, -1));
  dlg.querySelector('[data-rvx-next]').addEventListener('click', () => show(cur + 1, 1));
  dlg.addEventListener('click', (e) => { if (e.target === dlg || e.target === stage) close(); });
  dlg.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowRight') { e.preventDefault(); show(cur + 1, 1); }
    if (e.key === 'ArrowLeft') { e.preventDefault(); show(cur - 1, -1); }
  });
  let tx = 0, ty = 0;
  stage.addEventListener('touchstart', (e) => { tx = e.touches[0].clientX; ty = e.touches[0].clientY; }, { passive: true });
  stage.addEventListener('touchend', (e) => {
    const dx = e.changedTouches[0].clientX - tx, dy = e.changedTouches[0].clientY - ty;
    if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) show(cur + (dx < 0 ? 1 : -1), dx < 0 ? 1 : -1);
  }, { passive: true });
}
