/* Your study journey: a picture story. One wide SVG world, one scene per step.
   Desktop: section pins; scroll position alone drives the camera and every action (nothing moves by itself).
   Phones/tablets: swipe or wait; it glides to the next scene every few seconds. */
export default function initJourney(root) {
  const svg = root.querySelector('.jr__svg');
  const n = parseInt(getComputedStyle(root).getPropertyValue('--n'), 10) || 11;
  const W = 600;
  const pin = root.querySelector('.jr__pin');
  const desk = matchMedia('(min-width: 1024px) and (min-height: 620px)');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
  const smooth = (t) => t * t * (3 - 2 * t);

  // "x:-330>0 y:-120>0 r:-30>0 o:0>1@0,.45" → per-property tweens within the scene's action.
  const fx = [...svg.querySelectorAll('[data-fx]')].map((el) => {
    const scene = +el.closest('[data-scene]').dataset.scene;
    const [body, range = '0,1'] = el.dataset.fx.split('@');
    const [r0, r1] = range.split(',').map(Number);
    const props = body.trim().split(/\s+/).map((p) => { const [k, v] = p.split(':'); const [a, b] = v.split('>').map(Number); return { k, a, b }; });
    el.style.transformBox = 'fill-box'; el.style.transformOrigin = el.dataset.o || 'center';
    return { el, scene, r0, r1, props };
  });
  const par = [...svg.querySelectorAll('[data-par]')].map((el) => ({ el, f: +el.dataset.par }));
  const names = [...root.querySelectorAll('[data-jr-name]')];
  const dots = [...root.querySelectorAll('[data-jr-go]')];
  const num = root.querySelector('[data-jr-num]');
  let shown = -1;

  const render = (pos) => {
    pos = clamp(pos, 0, n - 1e-4);
    const k = Math.floor(pos), lt = pos - k, last = k === n - 1;
    const act = last ? clamp(lt / .8) : clamp(lt / .6);
    const cam = last ? k : k + smooth(clamp((lt - .65) / .35));
    for (const p of par) p.el.style.transform = `translate(${-cam * W * p.f}px, 0)`;
    for (const f of fx) {
      const st = f.scene < k ? 1 : f.scene > k ? 0 : act;
      const t = smooth(clamp((st - f.r0) / (f.r1 - f.r0)));
      let x = 0, y = 0, r = 0, s = 1, sx = 1, o = null;
      for (const { k: key, a, b } of f.props) {
        const v = a + (b - a) * t;
        if (key === 'x') x = v; else if (key === 'y') y = v; else if (key === 'r') r = v; else if (key === 's') s = v; else if (key === 'sx') sx = v; else if (key === 'o') o = v;
      }
      f.el.style.transform = `translate(${x}px, ${y}px) rotate(${r}deg) scale(${s * sx}, ${s})`;
      if (o !== null) f.el.style.opacity = o;
    }
    const cur = Math.round(cam);
    if (cur !== shown) {
      shown = cur;
      names.forEach((el, i) => el.classList.toggle('is-on', i === cur));
      dots.forEach((el, i) => { el.classList.toggle('is-on', i === cur); el.classList.toggle('is-done', i < cur); });
      num.textContent = String(cur + 1).padStart(2, '0');
    }
    root.style.setProperty('--p', (pos / (n - 1e-4)).toFixed(4));
  };

  /* Desktop: scrubbed by scroll */
  const top = () => parseFloat(getComputedStyle(pin).top) || 0;
  const span = () => root.offsetHeight - pin.offsetHeight;
  let raf = 0;
  const onScroll = () => {
    raf = 0;
    if (!desk.matches) return;
    const p = clamp((top() - root.getBoundingClientRect().top) / span());
    render(p * n);
  };
  addEventListener('scroll', () => { if (!raf) raf = requestAnimationFrame(onScroll); }, { passive: true });
  addEventListener('resize', onScroll, { passive: true });

  /* Phones: glide between resting points (scene done, camera centred) */
  const rest = (i) => (i === n - 1 ? n - 1 + .85 : i + .6);
  let at = 0, pos = 0, anim = 0, idle = 0, seen = false;
  const tween = (to, ms = 1600) => {
    cancelAnimationFrame(anim);
    if (reduce) { pos = to; render(pos); return; }
    const from = pos, t0 = performance.now();
    const step = (now) => { const t = clamp((now - t0) / ms); pos = from + (to - from) * smooth(t); render(pos); if (t < 1) anim = requestAnimationFrame(step); };
    anim = requestAnimationFrame(step);
  };
  const goTo = (i) => {
    i = (i + n) % n;
    if (i < at) { pos = i; }               // going back: jump, then play the scene
    at = i; tween(rest(i), Math.abs(rest(i) - pos) > 1.2 ? 1600 : 1200);
  };
  const hold = () => { idle = Date.now() + 7000; };
  let x0 = null;
  svg.addEventListener('pointerdown', (e) => { x0 = e.clientX; hold(); });
  svg.addEventListener('pointerup', (e) => { if (desk.matches || x0 === null) return; const dx = e.clientX - x0; x0 = null; if (Math.abs(dx) > 40) goTo(at + (dx < 0 ? 1 : -1)); });
  new IntersectionObserver(([e]) => {
    seen = e.isIntersecting;
    if (seen && !desk.matches && pos === 0) goTo(0);
  }, { threshold: .45 }).observe(svg);
  setInterval(() => { if (!desk.matches && seen && !document.hidden && Date.now() > idle && !reduce) goTo(at + 1); }, 4800);

  dots.forEach((d, i) => d.addEventListener('click', () => {
    hold();
    if (desk.matches) scrollTo({ top: root.getBoundingClientRect().top + scrollY - top() + span() * (i + .62) / n, behavior: reduce ? 'auto' : 'smooth' });
    else goTo(i);
  }));
  // Phones: zoom in on the middle of each scene so the drawing is big enough.
  const fit = () => svg.setAttribute('viewBox', desk.matches || innerWidth >= 700 ? '-80 -40 760 420' : '120 40 360 260');
  const setup = () => { fit(); if (desk.matches) onScroll(); else render(pos); };
  addEventListener('resize', fit, { passive: true });
  desk.addEventListener('change', setup);
  setup();
}
