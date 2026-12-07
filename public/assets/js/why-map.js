/* Why Malaysia map: light up one university dot at a time and show its chip.
   Runs only while the map is on screen; pauses on hover/focus; off for reduced motion. */
export default function initWhyMap(root) {
  const dots = [...root.querySelectorAll('[data-wm-dot]')];
  const chips = [...root.querySelectorAll('[data-wm-chip]')];
  const photos = [...root.querySelectorAll('[data-wm-photo]')];
  let p = 0;
  const nextPhoto = () => { if (photos.length < 2) return; photos[p].classList.remove('is-on'); p = (p + 1) % photos.length; photos[p].classList.add('is-on'); };
  if (!chips.length && photos.length < 2) return;
  let i = 0, timer = 0, visible = false, paused = false;
  const show = (n) => {
    if (!chips.length) return;
    i = (n + chips.length) % chips.length;
    chips.forEach((c, k) => { c.classList.toggle('is-on', k === i); c.tabIndex = k === i ? 0 : -1; });
    dots.forEach((d, k) => d.classList.toggle('is-on', k === i));
  };
  show(0);
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const tick = () => { if (visible && !paused && !document.hidden) show(i + 1); };
  let ptimer = 0;
  const run = () => {
    clearInterval(timer); clearInterval(ptimer);
    if (!visible) return;
    timer = setInterval(tick, 2600);
    ptimer = setInterval(() => { if (!document.hidden) nextPhoto(); }, 2500); // photos keep changing even on hover
  };
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; run(); }, { threshold: 0.3 }).observe(root);
  root.addEventListener('pointerenter', () => { paused = true; });
  root.addEventListener('pointerleave', () => { paused = false; });
  root.addEventListener('focusin', () => { paused = true; });
  root.addEventListener('focusout', () => { paused = false; });
  // Hovering a dot shows that university.
  dots.forEach((d, k) => d.addEventListener('pointerenter', () => show(k)));
}
