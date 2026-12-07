/* Abroadigo — graduation-cap cursor (desktop, fine pointer, motion allowed).
   One cursor that never swaps: the cap glides a little behind the pointer with a soft
   stretch and settles exactly on it when the mouse stops; a ring trails it and grows over
   anything clickable; a faint dashed trail follows fast moves. One rAF loop, sleeps when idle. */
export default function initCursor() {
  const doc = document, root = doc.documentElement;
  if (root.classList.contains('cap-cursor')) return;

  const CAP = '<svg viewBox="0 0 34 34" aria-hidden="true">'
    + '<path d="M9 15.5v5.2c0 1.9 3.6 3.6 8 3.6s8-1.7 8-3.6v-5.2" fill="#0B3F73"/>'
    + '<path d="M2 12 17 4l15 8-15 8z" fill="#093561" stroke="#fff" stroke-width="1.2" stroke-linejoin="round"/>'
    + '<circle cx="17" cy="12" r="1.9" fill="#DC0D1D" stroke="#fff" stroke-width=".8"/></svg>';

  const el = doc.createElement('div');
  el.className = 'cc is-hidden';
  el.setAttribute('aria-hidden', 'true');
  el.innerHTML = '<div class="cc-ring"><span class="cc-ring__c"></span></div><div class="cc-cap">' + CAP + '</div>';
  const cap = el.querySelector('.cc-cap'), ring = el.querySelector('.cc-ring');

  const canvas = doc.createElement('canvas');
  canvas.className = 'cc-trail';
  canvas.setAttribute('aria-hidden', 'true');
  const ctx = canvas.getContext('2d');
  doc.body.append(canvas, el);
  root.classList.add('cap-cursor');

  const resize = () => {
    const dpr = Math.min(devicePixelRatio || 1, 2);
    canvas.width = innerWidth * dpr; canvas.height = innerHeight * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  };
  resize();
  addEventListener('resize', resize, { passive: true });

  const mouse = { x: -100, y: -100 }, pos = { x: -100, y: -100 }, rpos = { x: -100, y: -100 };
  let tilt = 0, stretch = 0, angle = 0, running = false, visible = false, hot = false, prev = 0;
  const trail = [];
  const TRAIL_MS = 380;
  // Frame-rate independent easing: k = share of the gap closed per 1/60 s.
  const ease = (k, dt) => 1 - Math.pow(1 - k, dt / 16.67);

  const loop = (now) => {
    const dt = Math.min(64, prev ? now - prev : 16.67); prev = now;
    // The hat glides a little behind the pointer and settles exactly on it when you stop.
    const dx = mouse.x - pos.x, dy = mouse.y - pos.y;
    const f = ease(0.2, dt);
    pos.x += dx * f; pos.y += dy * f;
    // Soft "genie" stretch toward the pointer while it is behind; gone when it catches up.
    const gap = Math.hypot(dx, dy);
    if (gap > 0.5) angle = Math.atan2(dy, dx) * 180 / Math.PI;
    stretch += (Math.min(gap, 60) / 60 * 0.16 - stretch) * ease(0.18, dt);
    tilt += (Math.max(-14, Math.min(14, dx * 0.35)) - tilt) * ease(0.15, dt);
    const sx = 1 + stretch, sy = 1 - stretch * 0.5;
    cap.style.transform = `translate3d(${pos.x.toFixed(2)}px, ${pos.y.toFixed(2)}px, 0) rotate(${angle.toFixed(1)}deg) scale(${sx.toFixed(3)}, ${sy.toFixed(3)}) rotate(${(-angle + tilt).toFixed(1)}deg)`;
    // The ring trails a touch more, for depth.
    const g = ease(0.13, dt);
    rpos.x += (mouse.x - rpos.x) * g; rpos.y += (mouse.y - rpos.y) * g;
    ring.style.transform = `translate3d(${rpos.x.toFixed(2)}px, ${rpos.y.toFixed(2)}px, 0)`;

    // Faint flight trail, only while moving quickly and not over a link.
    if (visible && !hot && gap > 14) trail.push({ x: pos.x, y: pos.y, t: now });
    while (trail.length && now - trail[0].t > TRAIL_MS) trail.shift();
    ctx.clearRect(0, 0, innerWidth, innerHeight);
    if (trail.length > 2) {
      ctx.lineCap = 'round'; ctx.setLineDash([2, 7]); ctx.lineWidth = 1.8;
      for (let i = 1; i < trail.length; i++) {
        const a = trail[i - 1], b = trail[i];
        ctx.strokeStyle = `rgba(220, 13, 29, ${((1 - (now - b.t) / TRAIL_MS) * 0.38).toFixed(3)})`;
        ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
      }
    }

    const settled = gap < 0.1 && Math.abs(mouse.x - rpos.x) < 0.15 && Math.abs(mouse.y - rpos.y) < 0.15 && !trail.length && Math.abs(tilt) < 0.05 && stretch < 0.002;
    if (settled) {
      pos.x = mouse.x; pos.y = mouse.y; tilt = 0; stretch = 0; prev = 0;
      cap.style.transform = `translate3d(${pos.x}px, ${pos.y}px, 0)`;
      running = false; return;
    }
    requestAnimationFrame(loop);
  };
  const wake = () => { if (!running) { running = true; requestAnimationFrame(loop); } };

  const INTERACTIVE = 'a[href], button:not(:disabled), [role="button"], summary, label[for], select, [data-cursor="link"]';
  const DARK = '.site-footer, .cta-band, .topbar, .mega-promo, .btn-primary, .btn-navy, .art-cta, .post-card__art, [data-cursor-dark]';
  const TEXT = 'input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]), textarea, [contenteditable="true"]';

  // Hover state is read from the element under the pointer. Leaving a link waits a moment,
  // so the ring does not flicker in the small gaps between menu items.
  let offTimer = 0;
  const setState = (t) => {
    const text = t && t.closest(TEXT);
    const link = !text && t && t.closest(INTERACTIVE);
    el.classList.toggle('is-text', !!text);
    if (link) {
      clearTimeout(offTimer);
      hot = true;
      el.classList.add('is-link');
      el.classList.toggle('is-dark', !!link.closest(DARK));
      el.classList.toggle('is-wa', /wa\.me/.test(link.getAttribute('href') || ''));
    } else if (hot) {
      clearTimeout(offTimer);
      offTimer = setTimeout(() => { hot = false; el.classList.remove('is-link', 'is-dark', 'is-wa'); }, 70);
    }
  };

  addEventListener('pointermove', (e) => {
    if (e.pointerType !== 'mouse') return;
    mouse.x = e.clientX; mouse.y = e.clientY;
    if (!visible) {
      visible = true; el.classList.remove('is-hidden');
      pos.x = rpos.x = mouse.x; pos.y = rpos.y = mouse.y;
    }
    wake();
  }, { passive: true });
  doc.addEventListener('pointerover', (e) => setState(e.target instanceof Element ? e.target : null));
  doc.addEventListener('pointerout', (e) => { if (!e.relatedTarget) { visible = false; el.classList.add('is-hidden'); trail.length = 0; } });
  addEventListener('blur', () => { visible = false; el.classList.add('is-hidden'); });
  // Page scrolls under a still pointer: re-check what is under it.
  addEventListener('scroll', () => { if (visible) setState(doc.elementFromPoint(mouse.x, mouse.y)); }, { passive: true });

  // Press: the ring squeezes and the cap gives a small bounce.
  addEventListener('pointerdown', (e) => { if (e.pointerType === 'mouse') el.classList.add('is-down'); }, { passive: true });
  addEventListener('pointerup', () => {
    el.classList.remove('is-down', 'is-click'); void el.offsetWidth; el.classList.add('is-click');
    setTimeout(() => el.classList.remove('is-click'), 700);
  }, { passive: true });

  // Magnetic buttons: pull gently toward the pointer (max ~6 px).
  doc.querySelectorAll('[data-magnetic]').forEach((b) => {
    b.addEventListener('pointermove', (e) => {
      if (e.pointerType !== 'mouse') return;
      const r = b.getBoundingClientRect();
      const mx = (e.clientX - (r.left + r.width / 2)) / (r.width / 2);
      const my = (e.clientY - (r.top + r.height / 2)) / (r.height / 2);
      b.style.transform = `translate(${(mx * 5).toFixed(1)}px, ${(my * 4).toFixed(1)}px)`;
    });
    b.addEventListener('pointerleave', () => { b.style.transform = ''; });
  });
}
