/* Abroadigo — graduation-cap cursor + flight trail + magnetic buttons.
   Loaded by site.js only on desktop (hover + fine pointer) when the user
   has not asked for reduced motion. ~4 KB, one rAF loop that sleeps when idle. */
export default function initCursor() {
  const doc = document, root = doc.documentElement;
  if (root.classList.contains('cap-cursor')) return;

  const SVG = '<svg viewBox="0 0 34 34" aria-hidden="true">'
    + '<path d="M9 15.5v5.2c0 1.9 3.6 3.6 8 3.6s8-1.7 8-3.6v-5.2" fill="#0B3F73"/>'
    + '<path d="M2 12 17 4l15 8-15 8z" fill="#093561" stroke="#fff" stroke-width="1.2" stroke-linejoin="round"/>'
    + '<g class="cc-tassel"><path d="M17 12 29 13v8" fill="none" stroke="#DC0D1D" stroke-width="1.6" stroke-linecap="round"/>'
    + '<path d="M27.4 20.5h3.2l.8 4.5h-4.8z" fill="#DC0D1D"/></g>'
    + '<circle cx="17" cy="12" r="1.9" fill="#DC0D1D" stroke="#fff" stroke-width=".8"/></svg>';
  const ARROW = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';

  const el = doc.createElement('div');
  el.className = 'cc is-hidden';
  el.setAttribute('aria-hidden', 'true');
  el.innerHTML = '<div class="cc-ring">' + ARROW + '</div><div class="cc-cap">' + SVG + '</div>';
  const cap = el.querySelector('.cc-cap'), ring = el.querySelector('.cc-ring'), tassel = el.querySelector('.cc-tassel');

  const canvas = doc.createElement('canvas');
  canvas.className = 'cc-trail';
  canvas.setAttribute('aria-hidden', 'true');
  const ctx = canvas.getContext('2d');
  doc.body.append(canvas, el);
  root.classList.add('cap-cursor');

  let dpr = 1;
  const resize = () => {
    dpr = Math.min(devicePixelRatio || 1, 2);
    canvas.width = innerWidth * dpr; canvas.height = innerHeight * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  };
  resize();
  addEventListener('resize', resize, { passive: true });

  // State
  const mouse = { x: -100, y: -100 }, pos = { x: -100, y: -100 }, rpos = { x: -100, y: -100 };
  let tilt = 0, sway = 0, running = false, visible = false, linkMode = false;
  const trail = []; // {x, y, t}
  const TRAIL_MS = 520;

  const loop = (now) => {
    // Cap follows with a little lag; ring follows a bit faster.
    const dx = mouse.x - pos.x, dy = mouse.y - pos.y;
    pos.x += dx * 0.32; pos.y += dy * 0.32;
    rpos.x += (mouse.x - rpos.x) * 0.24; rpos.y += (mouse.y - rpos.y) * 0.24;
    const vx = dx * 0.32;
    tilt += (Math.max(-28, Math.min(28, vx * 1.6)) - tilt) * 0.18;
    sway += (Math.max(-40, Math.min(40, -vx * 3)) - sway) * 0.12;
    cap.style.transform = `translate3d(${pos.x}px, ${pos.y}px, 0) rotate(${tilt}deg)`;
    ring.style.transform = `translate3d(${rpos.x}px, ${rpos.y}px, 0)`;
    tassel.style.setProperty('--sway', sway.toFixed(2) + 'deg');

    // Flight trail: fading red dashed line behind the cap.
    if (visible && !linkMode && (Math.abs(dx) > 0.3 || Math.abs(dy) > 0.3)) trail.push({ x: pos.x, y: pos.y, t: now });
    while (trail.length && now - trail[0].t > TRAIL_MS) trail.shift();
    ctx.clearRect(0, 0, innerWidth, innerHeight);
    if (trail.length > 2) {
      ctx.lineCap = 'round';
      ctx.setLineDash([2, 7]);
      ctx.lineWidth = 2;
      for (let i = 1; i < trail.length; i++) {
        const a = trail[i - 1], b = trail[i];
        const life = 1 - (now - b.t) / TRAIL_MS;
        ctx.strokeStyle = `rgba(220, 13, 29, ${(life * 0.6).toFixed(3)})`;
        ctx.lineDashOffset = -i * 1.5;
        ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
      }
    }

    const settled = Math.abs(dx) < 0.1 && Math.abs(dy) < 0.1 && Math.abs(mouse.x - rpos.x) < 0.1 && !trail.length && Math.abs(tilt) < 0.1 && Math.abs(sway) < 0.1;
    if (settled) { running = false; return; }
    requestAnimationFrame(loop);
  };
  const wake = () => { if (!running) { running = true; requestAnimationFrame(loop); } };

  const INTERACTIVE = 'a[href], button, [role="button"], summary, label[for], select, .card__link, [data-cursor="link"]';
  const DARK = '.site-footer, .cta-band, .topbar, .mega-promo, .btn-primary, .btn-navy, .wa-float, [data-cursor-dark]';
  const TEXT = 'input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]), textarea, [contenteditable="true"]';

  addEventListener('pointermove', (e) => {
    if (e.pointerType !== 'mouse') return;
    mouse.x = e.clientX; mouse.y = e.clientY;
    if (!visible) { visible = true; el.classList.remove('is-hidden'); pos.x = rpos.x = mouse.x; pos.y = rpos.y = mouse.y; }
    wake();
  }, { passive: true });

  doc.addEventListener('pointerover', (e) => {
    const t = e.target instanceof Element ? e.target : null;
    if (!t) return;
    const text = t.closest(TEXT);
    const link = !text && t.closest(INTERACTIVE);
    linkMode = !!link;
    el.classList.toggle('is-text', !!text);
    el.classList.toggle('is-link', linkMode);
    el.classList.toggle('is-dark', !!(link && link.closest(DARK)));
    el.classList.toggle('is-wa', !!(link && /wa\.me/.test(link.getAttribute('href') || '')));
  });
  doc.addEventListener('pointerout', (e) => { if (!e.relatedTarget) { visible = false; el.classList.add('is-hidden'); trail.length = 0; } });
  addEventListener('blur', () => { visible = false; el.classList.add('is-hidden'); });

  // Click: tassel swings + tiny burst of red/navy dots.
  addEventListener('pointerdown', (e) => {
    if (e.pointerType !== 'mouse') return;
    el.classList.remove('is-click'); void el.offsetWidth; el.classList.add('is-click');
    setTimeout(() => el.classList.remove('is-click'), 700);
    for (let i = 0; i < 7; i++) {
      const p = doc.createElement('span');
      const ang = (Math.PI * 2 * i) / 7 + Math.random() * 0.5, dist = 16 + Math.random() * 14;
      p.className = 'cc-burst';
      p.style.left = e.clientX + 'px'; p.style.top = e.clientY + 'px';
      p.style.setProperty('--bx', (Math.cos(ang) * dist).toFixed(1) + 'px');
      p.style.setProperty('--by', (Math.sin(ang) * dist).toFixed(1) + 'px');
      el.append(p);
      setTimeout(() => p.remove(), 650);
    }
  }, { passive: true });

  // Magnetic buttons: pull gently toward the pointer (max ~8 px).
  doc.querySelectorAll('[data-magnetic]').forEach((b) => {
    b.addEventListener('pointermove', (e) => {
      if (e.pointerType !== 'mouse') return;
      const r = b.getBoundingClientRect();
      const mx = (e.clientX - (r.left + r.width / 2)) / (r.width / 2);
      const my = (e.clientY - (r.top + r.height / 2)) / (r.height / 2);
      b.style.transform = `translate(${(mx * 6).toFixed(1)}px, ${(my * 5).toFixed(1)}px)`;
    });
    b.addEventListener('pointerleave', () => { b.style.transform = ''; });
  });
}
