/* Square image popup (PLAN 19.2). Rules: device, trigger (delay / scroll % / exit intent), frequency memory
   in localStorage (fallback: once per page view), phones wait ≥ 5 s or 30 % scroll. The image is fetched
   only shortly before showing. Esc / backdrop / × close; focus goes to × and returns afterwards. */
export default function popup(tpl) {
  let cfg;
  try { cfg = JSON.parse(tpl.dataset.cfg); } catch { return; }
  const mobile = matchMedia('(max-width: 767px)').matches;
  if (!cfg.preview && (cfg.device === 'mobile' && !mobile || cfg.device === 'desktop' && mobile)) return;

  const key = `abg_pop_${cfg.id}_${cfg.v}`;
  const ls = { get: (k) => { try { return localStorage.getItem(k); } catch { return null; } }, set: (k, v) => { try { localStorage.setItem(k, v); } catch {} } };
  const ss = { get: (k) => { try { return sessionStorage.getItem(k); } catch { return null; } }, set: (k, v) => { try { sessionStorage.setItem(k, v); } catch {} } };
  if (!cfg.preview) {
    const last = +ls.get(key) || 0;
    if (cfg.freq === 'once' && last) return;
    if (cfg.freq === 'days' && last && Date.now() - last < cfg.days * 864e5) return;
    if (cfg.freq === 'session' && ss.get(key)) return;
  }
  const beacon = (e) => { if (!cfg.preview && navigator.sendBeacon) navigator.sendBeacon('/api/popup-event', new URLSearchParams({ id: cfg.id, e })); };

  let dlg = null, opener = null, ready = null, shown = false;
  // Clone the template and start the image download; resolves when the image has decoded.
  const prepare = () => ready || (ready = new Promise((res) => {
    dlg = tpl.content.firstElementChild.cloneNode(true);
    const img = dlg.querySelector('img');
    if (img) { img.loading = 'eager'; img.removeAttribute('data-fade'); }
    document.body.append(dlg);
    if (!img || img.complete) return res();
    img.decode().then(res, res);
  }));

  const close = (how) => {
    if (!dlg?.open || dlg.classList.contains('is-closing')) return;
    if (how) beacon('dismiss');
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    dlg.classList.add('is-closing');
    setTimeout(() => { dlg.classList.remove('is-closing'); dlg.close(); opener?.focus?.(); }, still ? 0 : 150);
  };

  const show = async () => {
    if (shown) return;
    shown = true;
    cleanup();
    await prepare();
    if (document.querySelector('dialog[open]')) return; // never on top of another dialog (e.g. menus)
    opener = document.activeElement;
    dlg.showModal();
    dlg.querySelector('[data-pop-close]').focus();
    const now = String(Date.now());
    if (!cfg.preview) { ls.set(key, now); ss.set(key, now); }
    beacon('impression');
    dlg.addEventListener('cancel', (e) => { e.preventDefault(); close('esc'); });
    dlg.addEventListener('click', (e) => { if (e.target === dlg) close('backdrop'); });
    dlg.querySelector('[data-pop-close]').addEventListener('click', () => close('x'));
    dlg.querySelector('[data-pop-link]')?.addEventListener('click', () => {
      beacon('click');
      window.dataLayer?.push({ event: 'popup_click', popup_id: cfg.id });
      setTimeout(() => close(), 50);
    });
  };

  // ---- Triggers. Phones: at least 5 s or 30 % scroll (Google intrusive-interstitial guidance).
  const timers = [], offs = [];
  const cleanup = () => { timers.forEach(clearTimeout); offs.forEach((f) => f()); };
  const scrolled = () => (scrollY + innerHeight) / Math.max(document.documentElement.scrollHeight, 1) * 100;
  const onScroll = (pct, early) => {
    const h = () => {
      if (early && scrolled() >= pct - 15) prepare();
      if (scrolled() >= pct) show();
    };
    addEventListener('scroll', h, { passive: true });
    offs.push(() => removeEventListener('scroll', h));
  };
  if (cfg.preview) { timers.push(setTimeout(show, 600)); return; }

  let trigger = cfg.trigger;
  if (trigger === 'exit' && (mobile || !matchMedia('(hover: hover)').matches)) trigger = 'delay';
  if (trigger === 'delay') {
    const s = Math.max(cfg.value || 6, mobile ? 5 : 1);
    timers.push(setTimeout(prepare, Math.max(0, s - 2) * 1000)); // fetch the image ~2 s early
    timers.push(setTimeout(show, s * 1000));
  } else if (trigger === 'scroll') {
    onScroll(Math.min(Math.max(cfg.value || 30, mobile ? 30 : 5), 95), true);
  } else {
    const out = (e) => { if (!e.relatedTarget && e.clientY <= 0) show(); };
    const near = (e) => { if (e.clientY < 80) prepare(); };
    document.addEventListener('mouseout', out);
    document.addEventListener('mousemove', near, { passive: true });
    offs.push(() => { document.removeEventListener('mouseout', out); document.removeEventListener('mousemove', near); });
  }
}
