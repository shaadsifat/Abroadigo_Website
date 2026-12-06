/* Scroll-animated process timeline (PLAN 7.4). Writes only a CSS variable (--p) and classes:
   the fill, airplane and mini bar move with compositor-only transforms. */
export default function processTimeline(root) {
  const track = root.querySelector('.proc__track');
  const steps = Array.from(root.querySelectorAll('[data-proc-step]'));
  if (!track || !steps.length) return;
  const n = steps.length;
  const num = root.querySelector('[data-proc-num]');
  const title = root.querySelector('[data-proc-title]');
  const mini = root.querySelector('[data-proc-mini]');
  const cur = root.querySelector('[data-proc-cur]');
  const ring = root.querySelector('[data-proc-ring]');
  const plane = root.querySelector('.proc__plane svg');
  const C = 163.36;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  root.classList.add('is-ready');

  /* ---- line fill + airplane: one rAF-throttled passive scroll read ---- */
  const setTrack = () => root.style.setProperty('--track-h', `${track.querySelector('.process').offsetHeight}px`);
  setTrack();
  if ('ResizeObserver' in window) new ResizeObserver(setTrack).observe(track);
  let ticking = false;
  const measure = () => {
    ticking = false;
    const r = track.getBoundingClientRect();
    const p = Math.min(1, Math.max(0, (innerHeight * 0.5 - r.top) / r.height));
    root.style.setProperty('--p', p.toFixed(4));
  };
  const onScroll = () => { if (!ticking) { ticking = true; requestAnimationFrame(measure); } };
  if (!reduce) { addEventListener('scroll', onScroll, { passive: true }); addEventListener('resize', onScroll, { passive: true }); }
  measure();

  /* ---- active step: a thin line through the middle of the viewport ---- */
  let active = -1;
  const pad = (i) => String(i + 1).padStart(2, '0');
  function activate(i) {
    if (i === active) return;
    const dir = i > active ? 'up' : 'down';
    active = i;
    steps.forEach((s, k) => {
      s.classList.toggle('is-active', k === i);
      s.classList.toggle('is-done', k < i);
      if (k === i) s.setAttribute('aria-current', 'step'); else s.removeAttribute('aria-current');
    });
    const t = steps[i].dataset.title;
    if (num) {
      num.textContent = pad(i);
      if (!reduce && num.animate) num.animate([{ transform: `translateY(${dir === 'up' ? 70 : -70}%)`, opacity: 0 }, { transform: 'none', opacity: 1 }], { duration: 380, easing: 'cubic-bezier(.2,.7,.2,1)' });
    }
    if (title) title.textContent = t;
    if (mini) mini.textContent = t;
    if (cur) cur.textContent = i + 1;
    if (ring) ring.style.strokeDashoffset = (C * (1 - (i + 1) / n)).toFixed(2);
    root.style.setProperty('--step', (i + 1) / n);
    if (!reduce && plane && plane.animate && steps[i].hasAttribute('data-fly')) {
      plane.animate([{ rotate: '0deg' }, { rotate: '-14deg' }, { rotate: '12deg' }, { rotate: '-6deg' }, { rotate: '0deg' }], { duration: 700, easing: 'ease-in-out' });
    }
    if (i === n - 1 && !reduce) root.classList.add('is-arrived');
  }
  const io = new IntersectionObserver((es) => {
    es.forEach((e) => { if (e.isIntersecting) activate(Number(e.target.dataset.procStep)); });
  }, { rootMargin: '-45% 0px -45% 0px' });
  steps.forEach((s) => io.observe(s));
  activate(0);
}
