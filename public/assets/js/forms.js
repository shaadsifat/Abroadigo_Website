/* Lead forms (PLAN 8): fresh signed timestamp on first focus, UTM memory, client checks that mirror
   LeadService::validate, fetch submit with inline errors. Without JS the form posts normally. */
const BD = /^(?:\+?880|0)?1[3-9]\d{8}$/;
const NAME = /^[\p{L}\p{M} .'-]{2,80}$/u;

const keepUtm = () => {
  try {
    const q = new URLSearchParams(location.search), u = {};
    ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid'].forEach((k) => { if (q.get(k)) u[k] = q.get(k); });
    if (Object.keys(u).length) sessionStorage.setItem('abg_utm', JSON.stringify(u));
    return sessionStorage.getItem('abg_utm') || '';
  } catch { return ''; }
};

function check(f) {
  const e = {}, v = (n) => (f.elements[n]?.value || '').trim();
  if (!v('full_name')) e.full_name = 'Please enter your full name.';
  else if (!NAME.test(v('full_name'))) e.full_name = 'Use 2 to 80 letters (spaces, dots, hyphens and apostrophes are fine).';
  const wa = v('whatsapp'), digits = wa.replace(/\D/g, ''), cc = v('wa_cc') || '880';
  if (!wa) e.whatsapp = 'Please enter your WhatsApp number.';
  else if (wa.startsWith('+') || wa.startsWith('00') ? !/^\d{7,15}$/.test(digits.replace(/^00/, '')) : cc === '880' ? !BD.test(digits) : !/^\d{6,13}$/.test(digits.replace(/^0+/, '')))
    e.whatsapp = cc === '880' ? 'Enter a Bangladeshi mobile number, e.g. 01712-345678.' : 'Enter a valid WhatsApp number (7 to 15 digits).';
  if (f.elements.level_id && !v('level_id')) e.level_id = 'Please choose a study level.';
  if (f.elements.email) {
    if (!v('email')) e.email = 'Please enter your email.';
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v('email'))) e.email = 'Please enter a valid email address.';
  }
  if (f.elements.consent && !f.elements.consent.checked) e.consent = 'Please agree to be contacted on WhatsApp.';
  return e;
}

function show(f, errors) {
  f.querySelectorAll('.ff__error[data-js-err]').forEach((p) => p.remove());
  f.querySelectorAll('.ff--error').forEach((w) => w.classList.remove('ff--error'));
  f.querySelectorAll('[aria-invalid]').forEach((i) => i.removeAttribute('aria-invalid'));
  let first = null;
  Object.entries(errors).forEach(([name, msg]) => {
    const wrap = f.querySelector(`[data-field="${name}"]`);
    const input = f.elements[name];
    if (!wrap || !input) return;
    const id = `${input.id || name}-err`;
    wrap.classList.add('ff--error');
    input.setAttribute('aria-invalid', 'true');
    input.setAttribute('aria-describedby', id);
    const p = document.createElement('p');
    p.className = 'ff__error'; p.id = id; p.dataset.jsErr = ''; p.textContent = msg;
    wrap.append(p);
    first ??= input;
  });
  return first;
}

export default function form(f) {
  const status = f.querySelector('[data-form-status]');
  const btn = f.querySelector('[type="submit"]');
  const card = f.closest('.qi, .card') || f.parentElement;
  const done = card.querySelector('[data-form-done]');
  let fresh = false, busy = false;
  if (f.elements.utm) f.elements.utm.value = keepUtm();
  if (f.elements.source_url) f.elements.source_url.value = location.pathname + location.search;
  // Country code: the closed box shows only "+880" (the list itself shows country names).
  f.querySelectorAll('.ff__ccw select').forEach((sel) => {
    const v = sel.previousElementSibling;
    const upd = () => { v.textContent = '+' + sel.value; };
    sel.addEventListener('change', upd); upd();
  });
  // Live character counter for textareas with data-count.
  f.querySelectorAll('textarea[data-count]').forEach((t) => {
    const out = document.getElementById(t.dataset.count);
    const max = +t.maxLength || 1000;
    const upd = () => { out.textContent = `${t.value.length} / ${max}`; out.classList.toggle('is-near', t.value.length > max * .9); };
    t.addEventListener('input', upd); upd();
  });

  f.addEventListener('focusin', () => {
    if (fresh) return;
    fresh = true;
    fetch('/api/form-token', { headers: { Accept: 'application/json' }, cache: 'no-store' })
      .then((r) => r.json()).then((j) => { if (j.ts) f.elements._ts.value = j.ts; }).catch(() => {});
  });
  // Clear a field's error as soon as it is fixed.
  f.addEventListener('input', (ev) => {
    const w = ev.target.closest('[data-field]');
    if (w?.classList.contains('ff--error') && !check(f)[w.dataset.field]) {
      w.classList.remove('ff--error'); w.querySelector('[data-js-err]')?.remove(); ev.target.removeAttribute('aria-invalid');
    }
  });

  f.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    if (busy) return;
    if (status) status.hidden = true;
    const first = show(f, check(f));
    if (first) { first.focus(); return; }
    busy = true; btn?.classList.add('is-loading'); btn?.setAttribute('aria-busy', 'true');
    try {
      const r = await fetch(f.action, { method: 'POST', body: new FormData(f), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
      const j = await r.json().catch(() => ({}));
      if (j.ok) {
        window.dataLayer?.push({ event: 'generate_lead', form_type: f.elements.form_type?.value });
        if (done && j.wa) {
          done.querySelector('[data-done-wa]').href = j.wa;
          const nm = done.querySelector('[data-done-name]');
          if (nm && j.name) nm.textContent = ', ' + j.name.split(' ')[0];
          f.hidden = true; done.hidden = false; done.focus();
          return;
        }
        location.href = j.redirect || '/thank-you';
        return;
      }
      const fieldFirst = j.errors ? show(f, j.errors) : null;
      if (status) { status.textContent = j.message || 'Something went wrong. Please try again.'; status.hidden = false; }
      (fieldFirst || status)?.focus?.();
    } catch {
      if (status) { status.textContent = 'You seem to be offline. Please check your connection and try again.'; status.hidden = false; }
    } finally {
      busy = false; btn?.classList.remove('is-loading'); btn?.removeAttribute('aria-busy');
    }
  });
}
