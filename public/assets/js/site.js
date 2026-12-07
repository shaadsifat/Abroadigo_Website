/* Abroadigo — public site script (vanilla, no dependencies).
   Header state, menus, mobile drawer, bottom bar, announcement, tabs,
   scroll reveal */
(() => {
  'use strict';
  const doc = document, root = doc.documentElement;
  const $ = (s, c = doc) => c.querySelector(s);
  const $$ = (s, c = doc) => Array.from(c.querySelectorAll(s));
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const store = {
    get(k) { try { return localStorage.getItem(k); } catch { return null; } },
    set(k, v) { try { localStorage.setItem(k, v); } catch { /* private mode */ } },
  };
  root.classList.add('js');
  if (!reduced) root.classList.add('js-motion');

  /* ---------- Compact sticky header (one IntersectionObserver, no scroll handler) ---------- */
  const sentinel = $('.header-sentinel');
  if (sentinel && 'IntersectionObserver' in window) {
    new IntersectionObserver(([e]) => root.classList.toggle('is-compact', !e.isIntersecting)).observe(sentinel);
  }

  /* ---------- Desktop dropdowns + mega menus ---------- */
  const triggers = $$('[data-menu]');
  let openTrigger = null, hoverTimer = 0;
  const panelOf = (t) => doc.getElementById(t.getAttribute('aria-controls'));
  const closeMenu = (t, focus = false) => {
    if (!t) return;
    t.setAttribute('aria-expanded', 'false');
    panelOf(t)?.classList.remove('is-open');
    if (openTrigger === t) openTrigger = null;
    if (focus) t.focus();
  };
  const openMenu = (t) => {
    if (openTrigger && openTrigger !== t) closeMenu(openTrigger);
    t.setAttribute('aria-expanded', 'true');
    panelOf(t)?.classList.add('is-open');
    openTrigger = t;
  };
  const focusables = (el) => $$('a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])', el).filter((n) => n.offsetParent !== null || n === doc.activeElement);

  triggers.forEach((t) => {
    const item = t.closest('.nav__item');
    const panel = panelOf(t);
    t.addEventListener('click', (ev) => {
      ev.preventDefault();
      t.getAttribute('aria-expanded') === 'true' ? closeMenu(t) : openMenu(t);
    });
    t.addEventListener('keydown', (ev) => {
      if (ev.key === 'ArrowDown') { ev.preventDefault(); openMenu(t); focusables(panel)[0]?.focus(); }
    });
    // Hover intent: 120 ms (PLAN 5.2). Only on devices that really hover.
    if (matchMedia('(hover: hover)').matches) {
      item.addEventListener('pointerenter', (ev) => { if (ev.pointerType !== 'mouse') return; clearTimeout(hoverTimer); hoverTimer = setTimeout(() => openMenu(t), 120); });
      item.addEventListener('pointerleave', (ev) => { if (ev.pointerType !== 'mouse') return; clearTimeout(hoverTimer); hoverTimer = setTimeout(() => closeMenu(t), 160); });
    }
    panel?.addEventListener('keydown', (ev) => {
      const items = focusables(panel);
      const i = items.indexOf(doc.activeElement);
      if (ev.key === 'Escape') { ev.preventDefault(); closeMenu(t, true); }
      else if (ev.key === 'ArrowDown') { ev.preventDefault(); items[(i + 1) % items.length]?.focus(); }
      else if (ev.key === 'ArrowUp') { ev.preventDefault(); items[(i - 1 + items.length) % items.length]?.focus(); }
      else if (ev.key === 'Home') { ev.preventDefault(); items[0]?.focus(); }
      else if (ev.key === 'End') { ev.preventDefault(); items[items.length - 1]?.focus(); }
    });
    // Leaving the panel with Tab closes it.
    item.addEventListener('focusout', (ev) => { if (!item.contains(ev.relatedTarget)) closeMenu(t); });
  });
  doc.addEventListener('click', (ev) => { if (openTrigger && !openTrigger.closest('.nav__item').contains(ev.target)) closeMenu(openTrigger); });
  doc.addEventListener('keydown', (ev) => { if (ev.key === 'Escape' && openTrigger) closeMenu(openTrigger, true); });

  /* ---------- Mobile drawer (focus trap, Esc, backdrop, body lock) ---------- */
  const drawer = $('#drawer'), burger = $('.burger'), backdrop = $('.drawer-backdrop');
  let lastFocus = null;
  const setDrawer = (open) => {
    if (!drawer) return;
    root.classList.toggle('drawer-open', open);
    burger?.setAttribute('aria-expanded', String(open));
    drawer.toggleAttribute('inert', !open);
    drawer.setAttribute('aria-hidden', String(!open));
    if (open) { lastFocus = doc.activeElement; setTimeout(() => $('.drawer__close', drawer)?.focus(), 60); }
    else { lastFocus?.focus?.(); }
  };
  if (drawer) {
    drawer.setAttribute('inert', '');
    burger?.addEventListener('click', () => setDrawer(root.classList.contains('drawer-open') ? false : true));
    $$('[data-drawer-close]').forEach((b) => b.addEventListener('click', () => setDrawer(false)));
    backdrop?.addEventListener('click', () => setDrawer(false));
    drawer.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape') { setDrawer(false); return; }
      if (ev.key !== 'Tab') return;
      const f = focusables(drawer); if (!f.length) return;
      if (ev.shiftKey && doc.activeElement === f[0]) { ev.preventDefault(); f[f.length - 1].focus(); }
      else if (!ev.shiftKey && doc.activeElement === f[f.length - 1]) { ev.preventDefault(); f[0].focus(); }
    });
    drawer.addEventListener('click', (ev) => { if (ev.target.closest('a[href]')) setDrawer(false); });
    // Accordions inside the drawer
    $$('[data-acc]', drawer).forEach((btn) => {
      const sub = doc.getElementById(btn.getAttribute('aria-controls'));
      btn.addEventListener('click', () => {
        const open = btn.getAttribute('aria-expanded') !== 'true';
        btn.setAttribute('aria-expanded', String(open));
        sub.hidden = !open;
      });
    });
    matchMedia('(min-width: 1280px)').addEventListener('change', (m) => { if (m.matches) setDrawer(false); });
  }

  /* ---------- Performance: pause every animation inside a section while it is off screen ---------- */
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((es) => es.forEach((e) => {
      e.target.classList.toggle('is-offscreen', !e.isIntersecting);
      e.target.querySelectorAll('svg').forEach((svg) => {
        if (typeof svg.pauseAnimations !== 'function' || !svg.querySelector('animate, animateMotion, animateTransform')) return;
        e.isIntersecting ? svg.unpauseAnimations() : svg.pauseAnimations();
      });
    }), { rootMargin: '100px 0px' });
    $$('main > section, .pre-footer').forEach((s) => io.observe(s));
  }

  /* ---------- Phones/tablets: header slides away when scrolling down, comes back when scrolling up ---------- */
  const small = matchMedia('(max-width: 1023px)');
  {
    let lastY = -1, ticking = false; // read scroll position lazily: no forced layout at startup
    addEventListener('scroll', () => {
      if (ticking) return; ticking = true;
      requestAnimationFrame(() => {
        const y = scrollY, dy = lastY < 0 ? 0 : y - lastY;
        if (!small.matches || root.classList.contains('drawer-open')) root.classList.remove('hdr-hide');
        else if (dy > 8 && y > 160) root.classList.add('hdr-hide');
        else if (dy < -6 || y < 80) root.classList.remove('hdr-hide');
        lastY = y; ticking = false;
      });
    }, { passive: true });
  }

  /* ---------- Announcement strip: dismiss for 7 days ---------- */
  const ann = $('.announce');
  if (ann) {
    const key = 'abg-announce-' + (ann.dataset.id || '1');
    const until = Number(store.get(key) || 0);
    if (until > Date.now()) ann.remove();
    else $('.announce__close', ann)?.addEventListener('click', () => { store.set(key, String(Date.now() + 7 * 864e5)); ann.remove(); });
  }

  /* ---------- Tabs (WAI-ARIA, arrow keys) ---------- */
  $$('[data-tabs]').forEach((wrap) => {
    const tabs = $$('[role="tab"]', wrap);
    const select = (tab, focus) => {
      tabs.forEach((t) => {
        const on = t === tab;
        t.setAttribute('aria-selected', String(on)); t.tabIndex = on ? 0 : -1;
        doc.getElementById(t.getAttribute('aria-controls')).hidden = !on;
      });
      if (focus) tab.focus();
    };
    tabs.forEach((t, i) => {
      t.addEventListener('click', () => select(t));
      t.addEventListener('keydown', (ev) => {
        const n = ev.key === 'ArrowRight' ? 1 : ev.key === 'ArrowLeft' ? -1 : 0;
        if (n) { ev.preventDefault(); select(tabs[(i + n + tabs.length) % tabs.length], true); }
      });
    });
  });

  /* ---------- Scroll reveal ---------- */
  if (!reduced && 'IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => entries.forEach((e) => {
      if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
    }), { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    $$('[data-reveal]').forEach((el) => io.observe(el));
  } else {
    $$('[data-reveal]').forEach((el) => el.classList.add('is-in'));
  }

  /* ---------- Image fade-in over the LQIP placeholder (PLAN 12.5) ---------- */
  const shown = (img) => img.classList.add('is-loaded');
  $$('img[data-fade]').forEach((img) => {
    if (img.complete && img.naturalWidth) shown(img);
    else { img.addEventListener('load', () => shown(img), { once: true }); img.addEventListener('error', () => shown(img), { once: true }); }
  });

  /* ---------- Modals (native <dialog>) ---------- */
  $$('[data-dialog]').forEach((b) => b.addEventListener('click', () => doc.getElementById(b.dataset.dialog)?.showModal()));
  $$('dialog.modal').forEach((d) => d.addEventListener('click', (ev) => { if (ev.target === d) d.close(); }));

  /* ---------- Page modules: <el data-js="/assets/js/x.js"> → import(x).default(el) ---------- */
  $$('[data-js]').forEach((el) => {
    import(el.dataset.js).then((m) => m.default(el)).catch(() => {});
  });

  /* ---------- Process preview: fill the dot line once it scrolls into view ---------- */
  const pps = $$('[data-pp]');
  if (pps.length) {
    if ('IntersectionObserver' in window && !reduced) {
      const pio = new IntersectionObserver((es) => es.forEach((e) => {
        if (e.isIntersecting) { e.target.classList.add('in-view'); pio.unobserve(e.target); }
      }), { threshold: 0.45 });
      pps.forEach((el) => pio.observe(el));
    } else pps.forEach((el) => el.classList.add('in-view'));
  }

  /* ---------- Popup: loaded only when the page has one ---------- */
  const pop = doc.getElementById('popup-tpl');
  if (pop) {
    const go = () => import(pop.dataset.js).then((m) => m.default(pop)).catch(() => {});
    'requestIdleCallback' in window ? requestIdleCallback(go, { timeout: 2500 }) : setTimeout(go, 1200);
  }
})();
