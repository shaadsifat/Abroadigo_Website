/* Your study journey.
   Desktop (wide + tall enough): the section pins under the sticky header; everything is scrubbed by scroll
   position (no motion of its own). Smaller screens: a swipe slider that advances by itself when left alone. */
export default function initJourney(root) {
  const n = Number(getComputedStyle(root).getPropertyValue('--n')) || 11;
  const mqDesk = matchMedia('(min-width: 1024px) and (min-height: 620px)');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
  const ease = (t) => 1 - Math.pow(1 - t, 3);

  /* ---------- Desktop: scrubbed chat story ---------- */
  const pin = root.querySelector('.jr__pin');
  const steps = [...root.querySelectorAll('[data-jr-step]')];
  const dots = [...root.querySelectorAll('[data-jr-go]')];
  const body = root.querySelector('.jr-phone__body');
  const feed = root.querySelector('.jr-phone__feed');
  const msgs = [...root.querySelectorAll('.jr-m')].map((el) => ({ el, s: +el.dataset.s, k: +el.dataset.k }));
  const perStep = Array.from({ length: n }, (_, s) => msgs.filter((m) => m.s === s));
  let ends = [], cur = -1, frame = 0;

  const top = () => parseFloat(getComputedStyle(pin).top) || 0;
  const measure = () => {
    const H = body.clientHeight;
    ends = Array.from({ length: n }, (_, s) => {
      const last = perStep[s].at(-1)?.el;
      return last ? Math.max(0, last.offsetTop + last.offsetHeight + 16 - H) : 0;
    });
  };
  const setStep = (i) => {
    if (i === cur) return; cur = i;
    steps.forEach((s, k) => s.classList.toggle('is-on', k === i));
    dots.forEach((d, k) => { d.classList.toggle('is-on', k === i); d.classList.toggle('is-done', k < i); });
  };
  const render = () => {
    frame = 0;
    if (!mqDesk.matches) return;
    const r = root.getBoundingClientRect();
    const total = root.offsetHeight - pin.offsetHeight;
    const p = clamp((top() - r.top) / total, 0, 1);
    const pos = p * n;                       // 0 … n
    const i = Math.min(n - 1, Math.floor(pos));
    const t = pos - i;                       // progress inside this step, 0 … 1
    setStep(i);
    root.style.setProperty('--p', (i + Math.min(1, t * 2.5)) / n);
    // Messages: earlier steps fully in; this step's messages slide in one after another during its first half.
    for (const m of msgs) {
      let o = m.s < i ? 1 : m.s > i ? 0 : clamp((t * 2.2 - m.k * .45) / .5, 0, 1);
      if (reduce) o = o > 0 ? 1 : 0;
      m.el.style.opacity = o;
      m.el.style.transform = o < 1 ? `translateY(${(1 - ease(o)) * 18}px) scale(${.96 + .04 * ease(o)})` : '';
    }
    // Feed scroll: glide from the previous step's end to this one's.
    const from = i ? ends[i - 1] : 0, to = ends[i];
    feed.style.transform = `translateY(${-(from + (to - from) * ease(clamp(t * 2.2, 0, 1)))}px)`;
  };
  const queue = () => { if (!frame) frame = requestAnimationFrame(render); };
  const setupDesk = () => { if (mqDesk.matches) { measure(); render(); } };
  addEventListener('scroll', queue, { passive: true });
  addEventListener('resize', () => { setupDesk(); }, { passive: true });
  mqDesk.addEventListener('change', setupDesk);
  document.fonts?.ready.then(setupDesk);
  setupDesk();
  dots.forEach((d, k) => d.addEventListener('click', () => {
    const total = root.offsetHeight - pin.offsetHeight;
    const y = root.getBoundingClientRect().top + scrollY - top() + total * (k + .6) / n;
    scrollTo({ top: y, behavior: reduce ? 'auto' : 'smooth' });
  }));

  /* ---------- Phones: swipe slider with auto advance ---------- */
  const track = root.querySelector('[data-jr-track]');
  const slides = [...root.querySelectorAll('[data-jr-slide]')];
  const sdots = [...root.querySelectorAll('[data-jr-sgo]')];
  let si = 0, idleUntil = 0, seen = false;
  const go = (k, smooth = true) => {
    const s = slides[(k + slides.length) % slides.length];
    track.scrollTo({ left: s.offsetLeft - track.offsetLeft - (track.clientWidth - s.offsetWidth) / 2, behavior: smooth && !reduce ? 'smooth' : 'auto' });
  };
  const onTrack = () => {
    const mid = track.scrollLeft + track.clientWidth / 2;
    let best = 0, dist = Infinity;
    slides.forEach((s, k) => { const c = s.offsetLeft - track.offsetLeft + s.offsetWidth / 2; const dd = Math.abs(c - mid); if (dd < dist) { dist = dd; best = k; } });
    si = best; sdots.forEach((d, k) => d.classList.toggle('is-on', k === best));
  };
  track.addEventListener('scroll', () => requestAnimationFrame(onTrack), { passive: true });
  const hold = () => { idleUntil = Date.now() + 7000; };
  ['pointerdown', 'touchstart', 'wheel', 'keydown'].forEach((ev) => track.addEventListener(ev, hold, { passive: true }));
  sdots.forEach((d, k) => d.addEventListener('click', () => { hold(); go(k); }));
  new IntersectionObserver(([e]) => { seen = e.isIntersecting; }, { threshold: .4 }).observe(track);
  if (!reduce) setInterval(() => {
    if (mqDesk.matches || !seen || document.hidden || Date.now() < idleUntil) return;
    go(si + 1);
  }, 4500);
}
