/* Why Malaysia map: light up one university dot at a time and show its chip.
   Runs only while the map is on screen; pauses on hover/focus; off for reduced motion. */
export default function initWhyMap(root) {
  const dots = [...root.querySelectorAll('[data-wm-dot]')];
  const chips = [...root.querySelectorAll('[data-wm-chip]')];
  if (!chips.length) return;
  let i = 0, timer = 0, visible = false, paused = false;
  const show = (n) => {
    i = (n + chips.length) % chips.length;
    chips.forEach((c, k) => { c.classList.toggle('is-on', k === i); c.tabIndex = k === i ? 0 : -1; });
    dots.forEach((d, k) => d.classList.toggle('is-on', k === i));
  };
  show(0);
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const tick = () => { if (visible && !paused && !document.hidden) show(i + 1); };
  const run = () => { clearInterval(timer); if (visible) timer = setInterval(tick, 2600); };
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; run(); }, { threshold: 0.3 }).observe(root);
  root.addEventListener('pointerenter', () => { paused = true; });
  root.addEventListener('pointerleave', () => { paused = false; });
  root.addEventListener('focusin', () => { paused = true; });
  root.addEventListener('focusout', () => { paused = false; });
  // Hovering a dot shows that university.
  dots.forEach((d, k) => d.addEventListener('pointerenter', () => show(k)));
}
