/* Universities index (PLAN 6.7): instant filters on the cards in the page, shareable URL
   (history.replaceState), mobile bottom sheet, and the "Add to compare" bar (PLAN 19.9). */
/* Compare picks shared with the other page (sessionStorage, PLAN 19.9). */
const MAX = 3, KEY = 'abg-compare';
function getPicks() { try { const v = JSON.parse(sessionStorage.getItem(KEY) || '[]'); return Array.isArray(v) ? v.filter((s) => typeof s === 'string').slice(0, MAX) : []; } catch { return []; } }
function setPicks(list) { try { sessionStorage.setItem(KEY, JSON.stringify(list.slice(0, MAX))); } catch { /* private mode */ } }

export default function unis(root) {
  const $ = (s, c = root) => c.querySelector(s);
  const $$ = (s, c = root) => Array.from(c.querySelectorAll(s));
  const data = JSON.parse($('[data-unis]').textContent);
  const bySlug = new Map(data.map((u) => [u.s, u]));
  const form = $('[data-uf]'), grid = $('[data-uf-grid]'), panel = $('[data-uf-panel]'), openBtn = $('[data-uf-open]');
  const cells = new Map($$('[data-uf-cell]').map((c) => [c.dataset.ufCell, c]));
  const total = data.length;
  const labels = {};
  $$('input[type=checkbox]', form).forEach((i) => { labels[i.name + i.value] = i.nextElementSibling.textContent; });
  const mq = matchMedia('(max-width: 899px)');

  const read = () => {
    const fd = new FormData(form);
    return {
      q: String(fd.get('q') || '').trim().toLowerCase(),
      level: fd.getAll('level[]').map(Number), field: fd.getAll('field[]').map(Number),
      city: String(fd.get('city') || ''), sort: String(fd.get('sort') || ''),
    };
  };

  function apply(push = true) {
    const f = read();
    let list = data.filter((u) => (!f.q || u.t.includes(f.q))
      && (!f.level.length || f.level.some((l) => u.l.includes(l)))
      && (!f.field.length || f.field.some((x) => u.f.includes(x)))
      && (!f.city || u.c.toLowerCase() === f.city.toLowerCase()));
    if (f.sort === 'az') list = list.slice().sort((a, b) => a.n.localeCompare(b.n));
    else if (f.sort === 'featured') list = list.slice().sort((a, b) => (b.ft - a.ft) || ((a.fo || 999) - (b.fo || 999)) || a.n.localeCompare(b.n));
    else list = list.slice().sort((a, b) => (a.o - b.o) || a.n.localeCompare(b.n));

    const show = new Set(list.map((u) => u.s));
    // Reorder only when the order changed (keeps layout work small).
    const want = [...list.map((u) => u.s), ...data.filter((u) => !show.has(u.s)).map((u) => u.s)];
    const now = Array.from(grid.children).map((c) => c.dataset.ufCell);
    if (want.join() !== now.join()) want.forEach((s) => grid.appendChild(cells.get(s)));
    cells.forEach((c, s) => { c.hidden = !show.has(s); });

    $('[data-uf-count]').innerHTML = list.length === total ? `<b>${total}</b> universities` : `Showing <b>${list.length}</b> of ${total} universities`;
    $('[data-uf-empty]').hidden = list.length > 0;
    const n = (f.q ? 1 : 0) + f.level.length + f.field.length + (f.city ? 1 : 0);
    const badge = $('[data-uf-badge]'); badge.hidden = !n; badge.textContent = n;
    $$('[data-uf-n]').forEach((el) => { const k = f[el.dataset.ufN].length; el.textContent = k || ''; });
    const apl = $('[data-uf-apply]'); if (apl) apl.textContent = list.length ? `Show ${list.length} universit${list.length === 1 ? 'y' : 'ies'}` : 'No results';
    chips(f);

    if (push) {
      const p = new URLSearchParams();
      if (f.q) p.set('q', $('[data-uf-q]').value.trim());
      f.level.forEach((l) => p.append('level[]', l));
      f.field.forEach((x) => p.append('field[]', x));
      if (f.city) p.set('city', f.city);
      if (f.sort) p.set('sort', f.sort);
      const qs = p.toString().replace(/%5B%5D/g, '[]');
      history.replaceState(null, '', location.pathname + (qs ? `?${qs}` : ''));
    }
  }

  function chips(f) {
    const ul = $('[data-uf-chips]');
    const items = [];
    if (f.q) items.push(['q', '', `“${$('[data-uf-q]').value.trim()}”`]);
    f.level.forEach((l) => items.push(['level[]', l, labels['level[]' + l]]));
    f.field.forEach((x) => items.push(['field[]', x, labels['field[]' + x]]));
    if (f.city) items.push(['city', '', f.city]);
    ul.innerHTML = items.map(([k, v, t]) => `<li><button type="button" class="chip chip--rm" data-rm="${k}" data-v="${v}" aria-label="Remove filter ${t}">${t}<span aria-hidden="true">×</span></button></li>`).join('')
      + (items.length > 1 ? '<li><button type="button" class="uf__clear" data-rm="*">Clear all</button></li>' : '');
  }

  function clearAll() {
    form.reset();
    $('[data-uf-q]').value = '';
    $$('input[type=checkbox]', form).forEach((i) => { i.checked = false; });
    $$('select', form).forEach((s) => { s.value = ''; });
    apply();
  }

  root.querySelector('[data-uf-chips]').addEventListener('click', (e) => {
    const b = e.target.closest('[data-rm]'); if (!b) return;
    const k = b.dataset.rm;
    if (k === '*') return clearAll();
    if (k === 'q') $('[data-uf-q]').value = '';
    else if (k === 'city') $('[data-uf-city]').value = '';
    else { const i = form.querySelector(`input[name="${k}"][value="${b.dataset.v}"]`); if (i) i.checked = false; }
    apply();
    return undefined;
  });

  let t = 0;
  $('[data-uf-q]').addEventListener('input', () => { clearTimeout(t); t = setTimeout(apply, 120); });
  form.addEventListener('change', (e) => { if (e.target.matches('input[type=checkbox], select')) apply(); });
  form.addEventListener('submit', (e) => { e.preventDefault(); apply(); setSheet(false); });
  $$('[data-uf-reset]').forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); clearAll(); }));

  // Desktop: dropdowns close on outside click / Esc; only one open at a time.
  const drops = $$('[data-uf-drop]');
  drops.forEach((d) => d.addEventListener('toggle', () => { if (d.open && !mq.matches) drops.forEach((o) => { if (o !== d) o.open = false; }); }));
  document.addEventListener('click', (e) => { if (!mq.matches && !e.target.closest('[data-uf-drop]')) drops.forEach((d) => { d.open = false; }); });
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    const open = drops.find((d) => d.open);
    if (open && !mq.matches) { open.open = false; open.querySelector('summary').focus(); }
    if (root.classList.contains('uf-sheet-open')) setSheet(false);
  });

  // Mobile: the panel becomes a bottom sheet.
  let lastFocus = null;
  function setSheet(open) {
    if (!mq.matches && open) return;
    root.classList.toggle('uf-sheet-open', open);
    document.documentElement.classList.toggle('uf-lock', open);
    openBtn.setAttribute('aria-expanded', String(open));
    if (open) { lastFocus = document.activeElement; drops.forEach((d) => { d.open = true; }); setTimeout(() => $('[data-uf-close]').focus(), 50); } else if (lastFocus) lastFocus.focus();
  }
  openBtn.addEventListener('click', () => setSheet(true));
  $('[data-uf-close]').addEventListener('click', () => setSheet(false));
  panel.addEventListener('click', (e) => { if (e.target === panel) setSheet(false); });
  mq.addEventListener('change', () => setSheet(false));

  /* ---------- Compare (PLAN 19.9) ---------- */
  const bar = $('[data-cmp-bar]');
  if (bar) {
    const list = $('[data-cmp-list]'), go = $('[data-cmp-go]');
    const render = () => {
      const picks = getPicks().filter((s) => bySlug.has(s));
      $$('[data-cmp-add]').forEach((b) => {
        const on = picks.includes(b.dataset.cmpAdd);
        b.hidden = false;
        b.setAttribute('aria-pressed', String(on));
        b.classList.toggle('is-on', on);
        b.disabled = !on && picks.length >= MAX;
        b.title = b.disabled ? `You can compare up to ${MAX}` : '';
        b.querySelector('span').textContent = on ? 'Added' : 'Compare';
      });
      bar.hidden = !picks.length;
      list.innerHTML = picks.map((s) => `<li><span>${bySlug.get(s).n.replace(/</g, '&lt;')}</span><button type="button" data-cmp-x="${s}" aria-label="Remove ${bySlug.get(s).n.replace(/"/g, '')}">×</button></li>`).join('')
        + Array.from({ length: MAX - picks.length }, () => '<li class="is-empty" aria-hidden="true"><span>+</span></li>').join('');
      $('[data-cmp-n]').textContent = picks.length;
      go.href = `/compare?u=${picks.join(',')}`;
      go.classList.toggle('is-disabled', picks.length < 2);
      go.setAttribute('aria-disabled', String(picks.length < 2));
    };
    root.addEventListener('click', (e) => {
      const add = e.target.closest('[data-cmp-add]');
      if (add) {
        e.preventDefault();
        const s = add.dataset.cmpAdd, picks = getPicks();
        setPicks(picks.includes(s) ? picks.filter((x) => x !== s) : [...picks, s].slice(0, MAX));
        render();
        return;
      }
      const x = e.target.closest('[data-cmp-x]');
      if (x) { setPicks(getPicks().filter((s) => s !== x.dataset.cmpX)); render(); return; }
      if (e.target.closest('[data-cmp-clear]')) { setPicks([]); render(); return; }
      const g = e.target.closest('[data-cmp-go]');
      if (g && g.classList.contains('is-disabled')) { e.preventDefault(); g.animate([{ transform: 'translateX(0)' }, { transform: 'translateX(-4px)' }, { transform: 'translateX(4px)' }, { transform: 'translateX(0)' }], 260); }
    });
    addEventListener('pageshow', render);
    render();
  }

  root.classList.add('uf-ready');
  apply(false);
}
