/* "Load more" on /blog (PLAN 6.13): progressive enhancement of the server pagination.
   Shows skeleton cards with the same size as real cards (no layout shift), then swaps them in. */
export default function blogMore(grid) {
  const box = document.querySelector('[data-loadmore]');
  const btn = box && box.querySelector('[data-loadmore-btn]');
  const pager = document.querySelector('[data-pager]');
  const tpl = document.querySelector('template[data-skeleton]');
  if (!box || !btn || !tpl) return;
  let page = Number(grid.dataset.page || 1);
  box.hidden = false;
  if (pager) pager.hidden = true;
  btn.addEventListener('click', async () => {
    btn.disabled = true;
    btn.setAttribute('aria-busy', 'true');
    const skel = [];
    for (let i = 0; i < 3; i++) { const n = tpl.content.firstElementChild.cloneNode(true); grid.append(n); skel.push(n); }
    const qs = new URLSearchParams({ page: String(page + 1) });
    if (grid.dataset.q) qs.set('q', grid.dataset.q);
    if (grid.dataset.exclude) qs.set('exclude', grid.dataset.exclude);
    try {
      const r = await fetch(`${grid.dataset.moreUrl}?${qs}`, { headers: { Accept: 'application/json' } });
      if (!r.ok) throw new Error(String(r.status));
      const d = await r.json();
      skel.forEach((n) => n.remove());
      const frag = document.createRange().createContextualFragment(d.html);
      const first = frag.firstElementChild;
      frag.querySelectorAll('[data-reveal]').forEach((el) => el.classList.add('is-in'));
      grid.append(frag);
      page = d.page;
      if (first) first.querySelector('a')?.focus({ preventScroll: true });
      if (!d.more) box.remove();
    } catch (e) {
      skel.forEach((n) => n.remove());
      if (pager) pager.hidden = false; // fall back to the plain page links
      box.remove();
    } finally {
      btn.disabled = false;
      btn.removeAttribute('aria-busy');
    }
  });
}
