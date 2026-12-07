/* University ribbon: endless strip that moves one card at a time by itself (the second copy of the cards makes the loop seamless).
   Mouse drag, touch swipe and the arrows move it; it pauses only while a card is hovered or touched,
   and stops when off screen or when the visitor prefers reduced motion. */
export default function initUgal(el) {
  const track = el.querySelector('.ugal__track');
  const sec = el.closest('section');
  const speed = +el.dataset.speed || 40; // px per second
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const cards = [...track.children];
  const half = () => track.scrollWidth / 2; // one copy of the set
  const step = () => (cards[1] ? cards[1].offsetLeft - cards[0].offsetLeft : 300);
  let pos = el.scrollLeft, paused = false, seen = false, dragging = false, holdUntil = 0, last = 0;

  const wrap = () => {
    const h = half();
    if (pos >= h) pos -= h;
    if (pos < 0) pos += h;
    el.scrollLeft = pos;
  };
  // Steps one card at a time so only whole cards are ever in view (4 desktop, 3 tablet, 2 phone).
  const phone = { matches: true };
  const frame = (t) => {
    const dt = last ? Math.min(64, t - last) : 16; last = t;
    if (!phone.matches && !paused && !dragging && seen && Date.now() > holdUntil && !document.hidden) { pos += speed * dt / 1000; wrap(); }
    requestAnimationFrame(frame);
  };
  if (!reduce) {
    new IntersectionObserver(([e]) => { seen = e.isIntersecting; }, { threshold: 0.1 }).observe(el);
    requestAnimationFrame(frame);
    setInterval(() => { if (phone.matches && !paused && !dragging && seen && Date.now() > holdUntil && !document.hidden) glide(1, true); }, 3000);
  }
  // Native scrolling (touch swipe, trackpad, keyboard) keeps the loop going.
  el.addEventListener('scroll', () => { if (!dragging) { pos = el.scrollLeft; if (!reduce) { const h = half(); if (pos >= h || pos <= 0) wrap(); } } }, { passive: true });

  // Pause only while a card is hovered or touched.
  el.addEventListener('pointerover', (e) => { if (e.pointerType === 'mouse' && e.target.closest('.ucard')) paused = true; });
  el.addEventListener('pointerout', (e) => { if (e.pointerType === 'mouse' && !e.relatedTarget?.closest?.('.ugal')) paused = false; });
  el.addEventListener('mouseleave', () => { paused = false; });
  el.addEventListener('touchstart', (e) => {
    paused = true;
    el.querySelectorAll('.ucard.is-sel').forEach((c) => c.classList.remove('is-sel'));
    e.target.closest('.ucard')?.classList.add('is-sel');
  }, { passive: true });
  el.addEventListener('touchend', () => {
    paused = false; holdUntil = Date.now() + 4000;
    setTimeout(() => el.querySelectorAll('.ucard.is-sel').forEach((c) => c.classList.remove('is-sel')), 4000);
  }, { passive: true });

  // Mouse drag.
  let sx = 0, sl = 0, moved = false;
  el.addEventListener('pointerdown', (e) => {
    if (e.pointerType !== 'mouse' || e.button !== 0) return;
    dragging = true; moved = false; sx = e.clientX; sl = el.scrollLeft; el.classList.add('is-drag');
  });
  addEventListener('pointermove', (e) => {
    if (!dragging) return;
    const dx = e.clientX - sx; if (Math.abs(dx) > 5) moved = true;
    pos = sl - dx; wrap();
  });
  addEventListener('pointerup', () => { if (!dragging) return; dragging = false; el.classList.remove('is-drag'); holdUntil = Date.now() + 1500; });
  el.addEventListener('click', (e) => { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
  el.addEventListener('dragstart', (e) => e.preventDefault());

  // Arrows: one card at a time.
  // Move by one card and land exactly on a card's edge.
  const glide = (dir, auto = false) => {
    const st = step(), from = pos, to = Math.round(pos / st) * st + dir * st, t0 = performance.now(), dur = reduce ? 0 : 500;
    if (!auto) holdUntil = Date.now() + 3000;
    const go = (t) => {
      const k = dur ? Math.min(1, (t - t0) / dur) : 1, ease = 1 - Math.pow(1 - k, 3);
      pos = from + (to - from) * ease; wrap();
      if (k < 1) requestAnimationFrame(go);
    };
    requestAnimationFrame(go);
  };
  sec?.querySelector('[data-ugal-prev]')?.addEventListener('click', () => glide(-1));
  sec?.querySelector('[data-ugal-next]')?.addEventListener('click', () => glide(1));
}
