/* Hero slider (PLAN 19.1): scroll-snap track (swipe works without JS), arrows, dots, keyboard, loop,
   autoplay that pauses on hover / focus / hidden tab / reduced motion + pause button; slide or fade. */
export default function slider(el) {
  const q = (s) => el.querySelector(s), qa = (s) => [...el.querySelectorAll(s)];
  const track = q('[data-hs-track]'), slides = qa('[data-hs-slide]'), dots = qa('[data-hs-dot]'), play = q('[data-hs-play]');
  const n = slides.length, fade = el.classList.contains('hs--fade'), ms = (+el.dataset.interval || 5) * 1e3;
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
  let cur = 0, timer, hold = 0, off = still || !el.hasAttribute('data-autoplay');
  el.style.setProperty('--hs-int', ms / 1e3 + 's');
  qa('[hidden]').forEach((b) => { b.hidden = false; });

  const mark = (i) => {
    cur = i;
    slides.forEach((s, k) => {
      s.classList.toggle('is-active', k === i);
      s.setAttribute('aria-hidden', k !== i);
      const a = s.querySelector('a'); if (a) a.tabIndex = k === i ? 0 : -1;
    });
    dots.forEach((d, k) => (k === i ? d.setAttribute('aria-current', 'true') : d.removeAttribute('aria-current')));
  };
  const arm = () => {
    clearTimeout(timer);
    const run = !off && !hold;
    el.classList.toggle('is-running', run);
    if (run) timer = setTimeout(() => go(cur + 1), ms);
  };
  // Endless loop (slide mode): copies of the last and first slide sit at each end, so "next" after the
  // last slide keeps moving forward; when the copy settles, we jump to the real slide without animation.
  let head = null, tail = null;
  const jump = (left) => { track.style.scrollBehavior = 'auto'; track.style.scrollSnapType = 'none'; track.scrollLeft = left; track.offsetWidth; track.style.scrollSnapType = ''; track.style.scrollBehavior = ''; };
  if (!fade && n > 1) {
    const copy = (s) => { const c = s.cloneNode(true); c.removeAttribute('data-hs-slide'); c.setAttribute('aria-hidden', 'true'); c.querySelectorAll('a').forEach((a) => { a.tabIndex = -1; }); c.querySelectorAll('img').forEach((im) => { im.loading = 'lazy'; im.removeAttribute('fetchpriority'); }); return c; };
    head = copy(slides[n - 1]); tail = copy(slides[0]);
    track.prepend(head); track.append(tail);
    jump(slides[0].offsetLeft);
    addEventListener('resize', () => jump(slides[cur].offsetLeft), { passive: true });
    let t = 0;
    track.addEventListener('scroll', () => {
      clearTimeout(t);
      t = setTimeout(() => {
        if (Math.abs(track.scrollLeft - tail.offsetLeft) < 4) jump(slides[0].offsetLeft);
        else if (Math.abs(track.scrollLeft - head.offsetLeft) < 4) jump(slides[n - 1].offsetLeft);
      }, 120);
    }, { passive: true });
  }
  const go = (i) => {
    if (fade) { mark((i + n) % n); arm(); return; }
    const target = i >= n && tail ? tail : i < 0 && head ? head : slides[(i + n) % n];
    track.scrollTo({ left: target.offsetLeft, behavior: still ? 'auto' : 'smooth' });
  };
  const pause = (v) => { hold = Math.max(0, hold + (v ? 1 : -1)); arm(); };

  if (!fade) {
    const io = new IntersectionObserver((es) => es.forEach((e) => {
      if (!e.isIntersecting) return;
      const k = e.target === tail ? 0 : e.target === head ? n - 1 : slides.indexOf(e.target);
      if (k !== cur || e.target === tail || e.target === head) { mark(k); arm(); }
    }), { root: track, threshold: 0.6 });
    [...slides, head, tail].filter(Boolean).forEach((s) => io.observe(s));
  }
  q('[data-hs-prev]')?.addEventListener('click', () => go(cur - 1));
  q('[data-hs-next]')?.addEventListener('click', () => go(cur + 1));
  dots.forEach((d, k) => d.addEventListener('click', () => go(k)));
  el.addEventListener('keydown', (e) => {
    const d = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
    if (d) { e.preventDefault(); go(cur + d); }
  });
  el.addEventListener('mouseenter', () => pause(1));
  el.addEventListener('mouseleave', () => pause(0));
  el.addEventListener('focusin', () => pause(1));
  el.addEventListener('focusout', (e) => { if (!el.contains(e.relatedTarget)) pause(0); });
  document.addEventListener('visibilitychange', () => pause(document.hidden));
  const sync = () => {
    if (!play) return;
    play.classList.toggle('is-paused', off);
    play.setAttribute('aria-label', (off ? 'Play' : 'Pause') + ' slideshow');
  };
  play?.addEventListener('click', () => { off = !off; sync(); arm(); });
  track.addEventListener('click', (e) => {
    const a = e.target.closest('[data-hs-id]');
    if (a) navigator.sendBeacon?.('/api/slide-click', new URLSearchParams({ id: a.dataset.hsId }));
  });
  // Slides 2+ are fetched only after load (slide 1 is the LCP image).
  const warm = () => qa('img[loading=lazy]').forEach((i) => { i.loading = 'eager'; });
  const idle = () => (window.requestIdleCallback ? requestIdleCallback(warm, { timeout: 3e3 }) : setTimeout(warm, 1500));
  document.readyState === 'complete' ? idle() : addEventListener('load', idle, { once: true });
  mark(0); sync(); arm();
}
