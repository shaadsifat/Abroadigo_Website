/* Student reviews slider: native scroll-snap track (touch swipe for free), mouse drag on desktop,
   arrows, dots, and a calm auto-advance that pauses on hover, focus, touch and when off screen. */
export default function initReviews(root) {
  const track = root.querySelector('.rv__track');
  const items = [...track.children];
  const dots = [...root.querySelectorAll('.rv__dot')];
  const sec = root.closest('section');
  const prev = sec.querySelector('[data-rv-prev]'), next = sec.querySelector('[data-rv-next]');
  const speed = (+root.dataset.speed || 0) * 1000;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (items.length < 2) return;

  const step = () => items[1].offsetLeft - items[0].offsetLeft;
  const atEnd = () => track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
  const go = (dir) => {
    if (dir > 0 && atEnd()) track.scrollTo({ left: 0, behavior: reduce ? 'auto' : 'smooth' });
    else if (dir < 0 && track.scrollLeft <= 4) track.scrollTo({ left: track.scrollWidth, behavior: reduce ? 'auto' : 'smooth' });
    else track.scrollBy({ left: dir * step(), behavior: reduce ? 'auto' : 'smooth' });
  };
  prev?.addEventListener('click', () => { go(-1); hold(); });
  next?.addEventListener('click', () => { go(1); hold(); });

  // Dots + arrow state follow the scroll position.
  let raf = 0;
  track.addEventListener('scroll', () => {
    cancelAnimationFrame(raf);
    raf = requestAnimationFrame(() => {
      const i = Math.round(track.scrollLeft / step());
      const cur = atEnd() ? items.length - 1 : i;
      dots.forEach((d, k) => d.classList.toggle('is-on', k === cur));
    });
  }, { passive: true });

  // Mouse drag (touch already scrolls natively).
  let down = false, sx = 0, sl = 0, moved = false;
  track.addEventListener('pointerdown', (e) => {
    if (e.pointerType !== 'mouse') return;
    down = true; moved = false; sx = e.clientX; sl = track.scrollLeft;
    track.classList.add('is-drag'); track.setPointerCapture(e.pointerId);
  });
  track.addEventListener('pointermove', (e) => {
    if (!down) return;
    const dx = e.clientX - sx;
    if (Math.abs(dx) > 4) moved = true;
    track.scrollLeft = sl - dx;
  });
  const up = () => {
    if (!down) return;
    down = false; track.classList.remove('is-drag');
    const i = Math.round(track.scrollLeft / step());
    track.scrollTo({ left: i * step(), behavior: 'smooth' });
    hold();
  };
  track.addEventListener('pointerup', up); track.addEventListener('pointercancel', up);
  track.addEventListener('click', (e) => { if (moved) { e.preventDefault(); e.stopPropagation(); } }, true);

  // Auto-advance.
  let timer = 0, paused = false, seen = false, holdUntil = 0;
  const hold = () => { holdUntil = Date.now() + 8000; };
  const tick = () => { if (!paused && seen && !down && Date.now() > holdUntil && !document.hidden) go(1); };
  if (speed > 0 && !reduce) {
    timer = setInterval(tick, speed);
    new IntersectionObserver(([en]) => { seen = en.isIntersecting; }, { threshold: .4 }).observe(track);
    ['pointerenter', 'focusin'].forEach((ev) => track.addEventListener(ev, () => { paused = true; }));
    ['pointerleave', 'focusout'].forEach((ev) => track.addEventListener(ev, () => { paused = false; }));
    track.addEventListener('touchstart', hold, { passive: true });
  }
  track.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowRight') { e.preventDefault(); go(1); hold(); }
    if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); hold(); }
  });
}
