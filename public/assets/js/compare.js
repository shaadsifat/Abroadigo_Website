/* /compare (PLAN 19.9): picks submit instantly, and stay in sync with the "Add to compare" bar. */
/* Compare picks shared with the other page (sessionStorage, PLAN 19.9). */
const MAX = 3, KEY = 'abg-compare';
function getPicks() { try { const v = JSON.parse(sessionStorage.getItem(KEY) || '[]'); return Array.isArray(v) ? v.filter((s) => typeof s === 'string').slice(0, MAX) : []; } catch { return []; } }
function setPicks(list) { try { sessionStorage.setItem(KEY, JSON.stringify(list.slice(0, MAX))); } catch { /* private mode */ } }

export default function compare(root) {
  const form = root.querySelector('[data-cmp-form]');
  const sels = Array.from(root.querySelectorAll('[data-cmp-sel]'));
  const current = sels.map((s) => s.value).filter(Boolean);
  const url = new URL(location.href);

  // Arrived without a choice but picked some on the universities page → show those.
  if (!url.searchParams.has('u') && !url.searchParams.has('u[]') && getPicks().length) {
    location.replace(`/compare?u=${getPicks().join(',')}`);
    return;
  }
  setPicks(current);
  // Tidy the address: ?u[]=a&u[]=b → ?u=a,b
  if (url.searchParams.has('u[]')) history.replaceState(null, '', current.length ? `/compare?u=${current.join(',')}` : '/compare');

  const submit = root.querySelector('[data-cmp-submit]');
  if (submit) submit.hidden = true;
  form.addEventListener('change', () => {
    const picks = [...new Set(sels.map((s) => s.value).filter(Boolean))];
    setPicks(picks);
    location.assign(picks.length ? `/compare?u=${picks.join(',')}` : '/compare');
  });
  root.addEventListener('click', (e) => {
    const rm = e.target.closest('[data-cmp-rm]');
    if (rm) setPicks(getPicks().filter((s) => s !== rm.dataset.cmpRm));
  });
}
