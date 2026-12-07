/* Page editor — section builder, field components, SEO panel (PLAN 10.1, 10.4, 10.11, 11).
   jQuery (admin only). Reads the DOM contract written by admin/partials/sf.php:
   [data-f]=field key · [data-ft]=type · [data-v]=value element · [data-scope]=object boundary. */
(function ($) {
  'use strict';
  const $pe = $('#pe');
  if (!$pe.length) return;

  const CFG = JSON.parse($('#pe-config').text());
  const CSRF = $('meta[name="csrf-token"]').attr('content');
  const SPRITE = (document.querySelector('use[href*="sprite"]')?.getAttribute('href') || '/assets/icons/sprite.svg').split('#')[0];
  const DRAFT_KEY = CFG.draftKey || `abg-page-draft-${CFG.id}`;
  const TITLE = CFG.titleKey || 'title';
  const icon = (n, c = 'icon') => `<svg class="${c}" aria-hidden="true" focusable="false"><use href="${SPRITE}#i-${n}"></use></svg>`;
  const toast = (t, m, ms) => (window.AdmToast ? window.AdmToast.show(t, m, ms || (t === 'error' ? 7000 : 4000)) : console.log(t, m));
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const rnd = () => Math.random().toString(36).slice(2, 8);
  const words = (s) => { s = String(s || '').trim(); return s ? s.split(/\s+/).length : 0; };
  const stripTags = (h) => { const d = document.createElement('div'); d.innerHTML = h || ''; return (d.textContent || '').replace(/\s+/g, ' ').trim(); };
  const $secs = $('#pe-secs');
  const quills = new WeakMap();

  /* ================================================================ READ / COLLECT */
  const scopeOf = (el) => $(el).parent().closest('[data-scope]')[0];
  const fieldsIn = (scope) => $(scope).find('[data-f]').filter(function () { return scopeOf(this) === scope; });

  function readLink($lf) {
    const t = $lf.find('[data-l="target"]').val() || 'none';
    const l = { type: 'none', page: null, path: '', url: '', text: '', new_tab: $lf.find('[data-l="new_tab"]').is(':checked') };
    if (t === 'wa') { l.type = 'wa'; l.text = $lf.find('[data-l="text"]').val().trim(); l.new_tab = true; }
    else if (t === 'url') { l.type = 'url'; l.url = $lf.find('[data-l="url"]').val().trim(); }
    else if (t.startsWith('page:')) { l.type = 'page'; l.page = parseInt(t.slice(5), 10) || null; }
    else if (t.startsWith('path:')) { l.type = 'path'; l.path = t.slice(5); }
    else l.new_tab = false;
    return l;
  }

  function readField($f) {
    const $v = $f.find('[data-v]').first();
    switch ($f.data('ft')) {
      case 'repeater':
        return $f.children('[data-rep-list]').children('.rep__item').map(function () { return collect(this); }).get();
      case 'toggle': return $v.is(':checked');
      case 'checks': return $f.find('[data-chk]:checked').map(function () { return this.value; }).get();
      case 'image': return parseInt($v.val(), 10) || null;
      case 'link': return readLink($f.find('[data-linkf]').first());
      case 'button': return { label: $f.find('[data-b="label"]').val().trim(), style: $f.find('[data-b="style"]').val(), link: readLink($f.find('[data-linkf]').first()) };
      case 'richtext': {
        const q = quills.get($f.find('.rt__editor')[0]);
        return q ? richHtml(q) : ($v.val() || '');
      }
      default: return $v.val() ?? '';
    }
  }

  function collect(scope) {
    const o = {};
    fieldsIn(scope).each(function () { o[$(this).data('f')] = readField($(this)); });
    return o;
  }

  function collectSection(card) {
    const $c = $(card);
    const data = collect($c.find('> .sec__body')[0]);
    const anchor = data.__anchor || '';
    delete data.__anchor;
    return { id: parseInt($c.attr('data-id'), 10) || null, type: $c.data('type'), visible: $c.attr('data-visible') === '1', background: $c.attr('data-bg'), anchor, data };
  }

  function state() {
    const page = collect($('[data-pe-scope="page"]')[0]);
    page.status = $('#pe-status').val();
    if ($('#pe-pubat').length) page.published_at = $('#pe-pubat').val();
    return {
      page,
      seo: collect($('[data-pe-scope="seo"]')[0]),
      sections: $secs.children('.sec').map(function () { return collectSection(this); }).get(),
    };
  }
  const snapshot = () => JSON.stringify(state());

  /* ================================================================ DIRTY / HINTS */
  let baseline = null, dirty = false, checkT = 0;
  function setHint(html, cls) { $('[data-pe-hint]').removeClass('is-dirty is-saving is-error').addClass(cls || '').html(html); }
  function markChanged() {
    clearTimeout(checkT);
    checkT = setTimeout(() => {
      const now = snapshot();
      dirty = now !== baseline;
      setHint(dirty ? icon('circle-alert') + 'Unsaved changes' : icon('circle-check') + 'All changes saved', dirty ? 'is-dirty' : '');
      $('[data-pe-count]').text($secs.children('.sec').length);
      $('#pe-empty').prop('hidden', $secs.children('.sec').length > 0);
      seoUpdate();
    }, 250);
  }
  $pe.on('input change', markChanged);
  window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  /* ================================================================ HYDRATE (fields inside a root) */
  const linkTpl = $('#pe-link-options').html();
  function hydrate(root) {
    const $r = $(root);
    // link pickers: shared option list
    $r.find('[data-l="target"]').each(function () {
      const $s = $(this);
      if ($s.data('filled')) return;
      const v = $s.attr('data-value') || 'none';
      $s.html(linkTpl).data('filled', 1);
      if (!$s.find(`option[value="${CSS.escape(v)}"]`).length) $s.append(`<option value="${esc(v)}">(missing - choose again)</option>`);
      $s.val(v);
      syncLink($s.closest('[data-linkf]'));
    });
    $r.find('[data-counter]').each(function () { if (window.AdmCounter) window.AdmCounter(this); });
    $r.find('.rep').each(function () { repSync($(this)); initSortable($(this).children('[data-rep-list]')[0], '[data-rep-grip]'); });
    $r.find('[data-rich]').filter(':visible').each(function () { initRich(this); });
  }
  function syncLink($lf) {
    const t = $lf.find('[data-l="target"]').val() || 'none';
    const kind = t.includes(':') ? t.split(':')[0] : t;
    $lf.find('[data-l-for]').each(function () { $(this).prop('hidden', !$(this).attr('data-l-for').split(' ').includes(kind)); });
  }
  $pe.on('change', '[data-l="target"]', function () { const $lf = $(this).closest('[data-linkf]'); syncLink($lf); if ($(this).val() === 'url') $lf.find('[data-l="url"]').trigger('focus'); });

  /* ================================================================ RICH TEXT (Quill 2) */
  if (window.Quill) {
    const Img = Quill.import('formats/image');
    class MediaImage extends Img {
      static create(v) {
        const src = typeof v === 'string' ? v : v.src;
        const n = super.create(src);
        if (v && v.alt != null) n.setAttribute('alt', v.alt);
        if (v && v.id) n.setAttribute('data-media-id', v.id);
        return n;
      }
      static value(n) { return { src: n.getAttribute('src'), alt: n.getAttribute('alt') || '', id: n.getAttribute('data-media-id') || '' }; }
    }
    Quill.register(MediaImage, true);
    // Article extras (posts): callout boxes are a block class on <p>: ql-callout-tip / -note / -warn.
    const Parchment = Quill.import('parchment');
    Quill.register(new Parchment.ClassAttributor('callout', 'ql-callout', { scope: Parchment.Scope.BLOCK, whitelist: ['tip', 'note', 'warn'] }), true);
  }
  function richHtml(q) {
    if (!q.getText().trim() && !q.root.querySelector('img')) return '';
    return q.getSemanticHTML().replace(/&nbsp;/g, ' ');
  }
  function richCount(el, q) {
    const $rt = $(el), n = words(q.getText());
    const wmin = +$rt.data('wmin'), wmax = +$rt.data('wmax'), maxw = +$rt.data('maxw');
    let cls = 'is-low', note = n ? 'Add a little more' : '';
    if (maxw && n > maxw) { cls = 'is-over'; note = 'Over the limit — consider splitting it'; }
    else if (wmax && n > wmax) { cls = 'is-long'; note = 'Getting long'; }
    else if (n >= wmin && n) { cls = 'is-good'; note = 'Good length'; }
    $rt.closest('.field').find('[data-counter-out]').first().removeClass('is-low is-good is-long is-over').addClass(cls)
      .html(`${n} word${n === 1 ? '' : 's'} · recommended ${wmin}–${wmax}${note ? ` <span class="counter__note">· ${note}</span>` : ''}`);
    $rt.toggleClass('is-over', cls === 'is-over');
  }
  function initRich(el) {
    const ed = $(el).find('.rt__editor')[0];
    if (!window.Quill || quills.get(ed)) return;
    const $ta = $(el).find('textarea[data-v]');
    const full = $(el).is('[data-rich-full]');
    const q = new Quill(ed, {
      theme: 'snow',
      modules: full ? { toolbar: $(el).find('.rt__toolbar')[0], clipboard: {}, table: true } : { toolbar: $(el).find('.rt__toolbar')[0], clipboard: {} },
      formats: ['header', 'bold', 'italic', 'link', 'list', 'blockquote', 'image'].concat(full ? ['video', 'callout', 'table', 'table-row', 'table-body', 'table-container'] : []),
      placeholder: full ? 'Write your article… Use H2 for main sections and H3 inside them.' : 'Write here… Use H2/H3 for sub-headings.',
    });
    if (full) {
      const tbl = q.getModule('table');
      const need = (fn) => () => { const r = q.getSelection(true); if (!r) return; const [t] = tbl.getTable(r); if (!t) { toast('info', 'Click inside a table first.', 2200); return; } fn(); };
      $(el).find('[data-rt-table]').on('click', () => { q.getSelection(true); tbl.insertTable(3, 3); });
      $(el).find('[data-rt-row]').on('click', need(() => tbl.insertRowBelow()));
      $(el).find('[data-rt-col]').on('click', need(() => tbl.insertColumnRight()));
      $(el).find('[data-rt-deltable]').on('click', need(() => tbl.deleteTable()));
    }
    q.clipboard.dangerouslyPasteHTML($ta.val() || '', 'silent');
    q.history.clear();
    quills.set(ed, q);
    q.root.setAttribute('aria-labelledby', $(el).attr('aria-labelledby') || '');
    q.root.setAttribute('role', 'textbox');
    q.root.setAttribute('aria-multiline', 'true');
    richCount(el, q);
    q.on('text-change', () => { $ta.val(richHtml(q)); richCount(el, q); markChanged(); });
    $(el).find('[data-rt-image]').on('click', () => {
      const range = q.getSelection(true);
      window.AbgMedia && window.AbgMedia.pick({
        slot: 'inline_post',
        onDone(r) { q.insertEmbed(range ? range.index : q.getLength(), 'image', { src: r.preview, alt: r.alt || '', id: r.id }, 'user'); },
      });
    });
  }

  /* ================================================================ SORTABLE (sections + repeaters) */
  function initSortable(list, handle) {
    if (!list || !window.Sortable || list._sortable) return;
    list._sortable = Sortable.create(list, {
      handle, animation: 180, easing: 'cubic-bezier(.2,.7,.2,1)', ghostClass: 'is-ghost', chosenClass: 'is-chosen', dragClass: 'is-drag',
      onEnd: () => { if (list.matches('[data-rep-list]')) repSync($(list).closest('.rep')); markChanged(); if (list === $secs[0]) toast('success', 'Order changed — save to keep it.', 2200); },
    });
  }
  initSortable($secs[0], '[data-sec-grip]');
  // Keyboard reordering on the grip (a11y): ArrowUp / ArrowDown
  $pe.on('keydown', '[data-sec-grip], [data-rep-grip]', function (e) {
    if (e.key !== 'ArrowUp' && e.key !== 'ArrowDown') return;
    e.preventDefault();
    const $item = $(this).closest('.sec, .rep__item');
    move($item, e.key === 'ArrowUp' ? -1 : 1);
    $(this).trigger('focus');
  });
  function move($item, dir) {
    if (dir < 0 && $item.prev().length) $item.insertBefore($item.prev());
    else if (dir > 0 && $item.next().length) $item.insertAfter($item.next());
    else return;
    const $rep = $item.closest('.rep');
    if ($rep.length && $item.is('.rep__item')) repSync($rep);
    flash($item);
    markChanged();
  }
  const flash = ($el) => { $el.removeClass('is-flash'); void $el[0].offsetWidth; $el.addClass('is-flash'); };

  /* ================================================================ REPEATERS */
  function repLabel($item, fallback) {
    let label = '';
    $item.find('.rep__body [data-v], .rep__body [data-b="label"]').each(function () {
      const v = $(this).is('input[type="text"], textarea') ? $(this).val().trim() : '';
      if (v) { label = v; return false; }
      return undefined;
    });
    return label || fallback;
  }
  function repSync($rep) {
    const $items = $rep.children('[data-rep-list]').children('.rep__item');
    const n = $items.length, min = +$rep.data('min'), max = +$rep.data('max'), item = $rep.data('item');
    $items.each(function (i) { $(this).find('> .rep__bar .rep__num').text(i + 1); $(this).find('> .rep__bar [data-rep-label]').text(repLabel($(this), `${item} ${i + 1}`)); });
    $rep.find('> .rep__head [data-rep-count]').html(`<b>${n}</b> of ${max} items${n < min ? ` <span class="rep__min">· at least ${min} recommended</span>` : ''}`)
      .toggleClass('is-low', n < min).toggleClass('is-full', n >= max);
    $rep.children('[data-rep-add]').prop('disabled', n >= max).html(n >= max ? `${icon('check')}Maximum of ${max} reached` : `${icon('plus')}Add ${String(item).toLowerCase()}`);
  }
  function newItem($rep) {
    const html = $rep.children('template[data-rep-tpl]').html().replaceAll('__UID__', 'f' + rnd());
    return $(html);
  }
  $pe.on('click', '[data-rep-add]', function () {
    const $rep = $(this).closest('.rep'), $list = $rep.children('[data-rep-list]');
    const $it = newItem($rep).appendTo($list);
    hydrate($it); repSync($rep); flash($it); markChanged();
    $it.find('input, textarea, button.iconf__btn').first().trigger('focus');
  });
  $pe.on('click', '[data-rep-del]', function () {
    const $it = $(this).closest('.rep__item'), $rep = $it.closest('.rep');
    $it.addClass('is-leaving');
    setTimeout(() => { $it.remove(); repSync($rep); markChanged(); }, 180);
  });
  $pe.on('click', '[data-rep-up], [data-rep-down]', function () { move($(this).closest('.rep__item'), $(this).is('[data-rep-up]') ? -1 : 1); });
  $pe.on('click', '[data-rep-dup]', function () {
    const $it = $(this).closest('.rep__item'), $rep = $it.closest('.rep');
    if ($rep.children('[data-rep-list]').children().length >= +$rep.data('max')) { toast('warning', `This list allows at most ${$rep.data('max')} items.`); return; }
    const $c = cloneWithValues($it);
    $c.insertAfter($it); hydrate($c); repSync($rep); flash($c); markChanged();
  });
  $pe.on('click', '[data-rep-toggle]', function () {
    const $it = $(this).closest('.rep__item'), open = $(this).attr('aria-expanded') !== 'false';
    $(this).attr('aria-expanded', String(!open)); $it.toggleClass('is-collapsed', open);
  });
  $pe.on('input', '.rep__body input[type="text"], .rep__body textarea', function () {
    const $rep = $(this).closest('.rep'); clearTimeout($rep.data('t')); $rep.data('t', setTimeout(() => repSync($rep), 200));
  });
  function cloneWithValues($src) {
    const $c = $src.clone(false);
    const from = $src.find('input, select, textarea'), to = $c.find('input, select, textarea');
    from.each(function (i) { const $t = $(to[i]); if (this.type === 'checkbox') $t.prop('checked', this.checked); else $t.val($(this).val()); });
    $c.find('[data-l="target"]').each(function (i) { $(this).data('filled', 1).val($(from).filter('[data-l="target"]').eq(i).val()); });
    const sfx = 'c' + rnd(), map = {};
    $c.find('[id]').each(function () { const n = this.id + sfx; map[this.id] = n; this.id = n; });
    $c.find('[for], [aria-describedby], [aria-labelledby], [aria-controls]').each(function () {
      for (const a of ['for', 'aria-describedby', 'aria-labelledby', 'aria-controls']) {
        const v = this.getAttribute(a); if (v) this.setAttribute(a, v.split(' ').map((x) => map[x] || x).join(' '));
      }
    });
    return $c;
  }

  /* ================================================================ ICON PICKER */
  const iconDlg = document.getElementById('pe-icon-dlg');
  let $iconTarget = null;
  $pe.on('click', '[data-icon-pick]', function () {
    $iconTarget = $(this).closest('.iconf');
    const cur = $iconTarget.find('[data-v]').val();
    $('#pe-icon-grid [data-icon]').attr('aria-selected', 'false').filter(`[data-icon="${cur}"]`).attr('aria-selected', 'true');
    $('#pe-icon-q').val('').trigger('input');
    iconDlg.showModal();
    setTimeout(() => $('#pe-icon-q').trigger('focus'), 30);
  });
  $('#pe-icon-q').on('input', function () {
    const q = $(this).val().trim().toLowerCase();
    $('#pe-icon-grid [data-icon]').each(function () { $(this).prop('hidden', q && !$(this).data('icon').includes(q.replace(/\s+/g, '-'))); });
  });
  function setIcon(name) {
    if (!$iconTarget) return;
    $iconTarget.find('[data-v]').val(name);
    $iconTarget.find('[data-icon-swatch]').html(icon(name || 'plus'));
    $iconTarget.find('[data-icon-name]').text(name || 'Choose icon');
    iconDlg.close(); $iconTarget.find('[data-icon-pick]').trigger('focus'); markChanged();
    const $rep = $iconTarget.closest('.rep'); if ($rep.length) repSync($rep);
  }
  $('#pe-icon-grid').on('click', '[data-icon]', function () { setIcon($(this).data('icon')); });
  $('[data-icon-clear]').on('click', () => setIcon(''));

  /* ================================================================ SECTIONS */
  function openSection($c, open) {
    const $b = $c.find('> .sec__body');
    $c.toggleClass('is-open', open);
    $c.find('> .sec__head [data-sec-toggle]').attr('aria-expanded', String(open));
    $b.prop('hidden', !open);
    if (open) hydrate($b);
  }
  $pe.on('click', '[data-sec-toggle]', function () { const $c = $(this).closest('.sec'); openSection($c, !$c.hasClass('is-open')); });
  $pe.on('click', '[data-sec-eye]', function () {
    const $c = $(this).closest('.sec'), vis = $c.attr('data-visible') !== '1';
    $c.attr('data-visible', vis ? '1' : '0').toggleClass('is-hidden', !vis);
    $(this).attr({ 'aria-pressed': String(!vis), title: vis ? 'Hide this section' : 'Show this section' }).html(icon(vis ? 'eye' : 'eye-off'));
    toast('info', vis ? 'Section will be shown.' : 'Section hidden — it stays saved but visitors won’t see it.', 2600);
    markChanged();
  });
  $pe.on('click', '[data-sec-bg]', function () {
    const $c = $(this).closest('.sec'), bg = $(this).data('sec-bg');
    $c.attr('data-bg', bg);
    $(this).closest('.sec__bg').find('[data-sec-bg]').attr('aria-checked', 'false');
    $(this).attr('aria-checked', 'true');
    $c.find('.sec__icon').attr('class', `sec__icon sec__icon--${bg}`);
    markChanged();
  });
  $pe.on('input', '.sec__body [data-f="title"] [data-v], .sec__body [data-f="eyebrow"] [data-v]', function () {
    const $c = $(this).closest('.sec');
    if (scopeOf($(this).closest('[data-f]')[0]) !== $c.find('> .sec__body')[0]) return;
    const d = collect($c.find('> .sec__body')[0]);
    $c.find('[data-sec-preview]').text(d.title || d.eyebrow || 'No title yet');
  });

  function renderCards(list) {
    return $.post(`${CFG.endpoint}/cards`, { _csrf: CSRF, sections: JSON.stringify(list) });
  }
  $pe.on('click', '[data-sec-dup]', function () {
    const $c = $(this).closest('.sec'), s = collectSection($c[0]);
    s.id = null; s.open = true;
    renderCards([s]).done((r) => {
      const $n = $(r.html).insertAfter($c);
      openSection($c, false); hydrate($n); flash($n); markChanged();
      $n[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
      toast('success', 'Section duplicated.', 2200);
    }).fail(failToast);
  });
  $pe.on('click', '[data-sec-del]', function () {
    const $c = $(this).closest('.sec');
    confirmBox(`Delete “${$c.data('label')}”?`, 'The section and its content are removed when you save. Earlier versions stay under Revisions.', 'Delete section').then((ok) => {
      if (!ok) return;
      $c.addClass('is-leaving');
      setTimeout(() => { $c.remove(); markChanged(); }, 220);
    });
  });

  // Add section gallery
  const addDlg = document.getElementById('pe-add-dlg');
  $pe.on('click', '[data-pe-add]', () => addDlg.showModal());
  $(addDlg).on('click', '[data-pe-type]', function () {
    const $b = $(this).addClass('is-busy');
    renderCards([{ type: $(this).data('pe-type'), open: true }]).done((r) => {
      addDlg.close();
      $secs.children('.sec.is-open').each(function () { openSection($(this), false); });
      const $n = $(r.html).appendTo($secs);
      hydrate($n); flash($n); markChanged();
      setTimeout(() => { $n[0].scrollIntoView({ behavior: 'smooth', block: 'start' }); $n.find('.sec__body input, .sec__body textarea').first().trigger('focus', { preventScroll: true }); }, 60);
    }).fail(failToast).always(() => $b.removeClass('is-busy'));
  });

  /* ================================================================ DIALOG HELPERS */
  $(document).on('click', '#pe-add-dlg [data-mdm-close], #pe-icon-dlg [data-mdm-close]', function () { this.closest('dialog').close(); });
  $('dialog.mdm').on('click', function (e) { if (e.target === this && (this.id === 'pe-add-dlg' || this.id === 'pe-icon-dlg' || this.id === 'pe-confirm')) this.close(); });
  const confirmDlg = document.getElementById('pe-confirm');
  function confirmBox(title, text, yes = 'Delete', danger = true) {
    return new Promise((resolve) => {
      $(confirmDlg).find('[data-confirm-title]').text(title);
      $(confirmDlg).find('[data-confirm-text]').text(text);
      $(confirmDlg).find('[data-confirm-yes]').text(yes).toggleClass('btn--danger', danger).toggleClass('btn--primary', !danger);
      const done = (v) => { $(confirmDlg).off('.cf'); confirmDlg.close(); resolve(v); };
      $(confirmDlg).on('click.cf', '[data-confirm-yes]', () => done(true)).on('click.cf', '[data-confirm-no]', () => done(false)).on('close.cf', () => done(false));
      confirmDlg.showModal();
      $(confirmDlg).find('[data-confirm-no]').trigger('focus');
    });
  }

  /* ================================================================ TABS */
  function showTab(name) {
    $('[data-pe-tab]').filter('.pe-tab').each(function () {
      const on = $(this).data('pe-tab') === name;
      $(this).toggleClass('is-on', on).attr({ 'aria-selected': String(on), tabindex: on ? 0 : -1 });
    });
    $('.pe-panel').each(function () { $(this).prop('hidden', this.id !== `pe-p-${name}`); });
    if (name === 'seo') seoUpdate();
    hydrate($(`#pe-p-${name}`));
  }
  $(document).on('click', '[data-pe-tab]', function () { showTab($(this).data('pe-tab')); if (!$(this).is('.pe-tab')) $('.pe-tabs')[0].scrollIntoView({ behavior: 'smooth', block: 'start' }); });
  $('.pe-tabs').on('keydown', '[role="tab"]', function (e) {
    const $t = $('.pe-tab'), i = $t.index(this);
    if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { e.preventDefault(); const n = $t.eq((i + (e.key === 'ArrowRight' ? 1 : -1) + $t.length) % $t.length); n.trigger('click').trigger('focus'); }
  });

  /* ================================================================ ERRORS */
  function clearErrors() { $pe.find('.field.has-error').removeClass('has-error').find('> .field__foot .field__error, > .pe-err').remove(); $pe.find('.sec.has-error').removeClass('has-error'); }
  function fieldByPath(path) {
    const seg = path.split('.');
    let scope;
    if (seg[0] === 'page' || seg[0] === 'seo') { scope = $(`[data-pe-scope="${seg[0]}"]`)[0]; seg.shift(); }
    else if (seg[0] === 'sections') {
      const $c = $secs.children('.sec').eq(+seg[1]);
      if (!$c.length) return null;
      seg.splice(0, 2);
      if (!seg.length) return { $f: $c.find('> .sec__head'), $c };
      if (seg[0] === 'anchor') seg[0] = '__anchor';
      scope = $c.find('> .sec__body')[0];
    } else return null;
    let $f = null;
    while (seg.length) {
      const k = seg.shift();
      if (/^\d+$/.test(k)) { scope = $f.children('[data-rep-list]').children('.rep__item').eq(+k)[0]; continue; }
      const $n = fieldsIn(scope).filter(`[data-f="${k}"]`);
      if (!$n.length) break;
      $f = $n.first();
      if ($f.data('ft') === 'button' || $f.data('ft') === 'link') break;
    }
    return $f ? { $f, $c: $f.closest('.sec') } : null;
  }
  function showErrors(errs) {
    clearErrors();
    let first = null;
    Object.entries(errs || {}).forEach(([path, msg]) => {
      const hit = fieldByPath(path);
      if (!hit) { toast('error', msg); return; }
      const $field = hit.$f.is('.field') ? hit.$f : hit.$f.closest('.field');
      if (hit.$c && hit.$c.length) { hit.$c.addClass('has-error'); openSection(hit.$c, true); }
      $field.addClass('has-error');
      const $foot = $field.children('.field__foot');
      const err = `<p class="field__error">${icon('circle-alert')}${esc(msg)}</p>`;
      if ($foot.length) $foot.prepend(err); else $field.append(`<div class="pe-err">${err}</div>`);
      first = first || $field;
    });
    if (first) {
      const panel = first.closest('.pe-panel')[0];
      if (panel) showTab(panel.id.replace('pe-p-', ''));
      setTimeout(() => { first[0].scrollIntoView({ behavior: 'smooth', block: 'center' }); first.find('input, textarea, select, button').first().trigger('focus', { preventScroll: true }); }, 80);
    }
  }
  const errorOf = (x) => (x.responseJSON && x.responseJSON.error) || (x.status === 419 || x.status === 403 ? 'Your session expired. Reload the page (your work is kept on this device).' : 'Something went wrong. Please try again.');
  const failToast = (x) => toast('error', errorOf(x));

  /* ================================================================ SAVE · PREVIEW */
  let saving = false;
  async function save() {
    if (saving) return;
    const st = state();
    const over = $pe.find('[data-rich].is-over').length;
    if (over && !(await confirmBox('Some text is very long', `${over} text block${over > 1 ? 's are' : ' is'} over the recommended maximum. Long pages are hard to read on a phone. Save anyway?`, 'Save anyway', false))) return;
    saving = true;
    setHint(icon('loader-circle', 'icon spin') + 'Saving…', 'is-saving');
    $('[data-pe-save]').prop('disabled', true);
    $.post(`${CFG.endpoint}/save`, { _csrf: CSRF, state: JSON.stringify(st) })
      .done((r) => {
        clearErrors();
        $secs.children('.sec').each(function (i) { $(this).attr('data-id', r.ids[i]); });
        baseline = snapshot(); dirty = false;
        try { localStorage.removeItem(DRAFT_KEY); } catch (e) { /* ignore */ }
        $('#pe-draft').prop('hidden', true);
        CFG.updated = r.updated_at;
        setHint(icon('circle-check') + 'All changes saved', '');
        $('[data-pe-edited]').text('You, just now');
        $('[data-pe-revcount]').text(`${r.revisions} saved version${r.revisions === 1 ? '' : 's'}`);
        $('[data-pe-url]').attr('href', r.url).text(r.url);
        $('[data-pe-live]').attr('href', r.url);
        statusDot();
        const w = Object.keys(r.warnings || {}).length;
        toast('success', w ? `Page saved. ${w} suggestion${w > 1 ? 's' : ''} to look at.` : 'Page saved.');
        showWarnings(r.warnings);
      })
      .fail((x) => {
        setHint(icon('circle-alert') + 'Not saved', 'is-error');
        if (x.status === 422 && x.responseJSON) showErrors(x.responseJSON.errors);
        toast('error', errorOf(x));
      })
      .always(() => { saving = false; $('[data-pe-save]').prop('disabled', false); });
  }
  function showWarnings(w) {
    $pe.find('.pe-warn').remove();
    Object.entries(w || {}).forEach(([path, msg]) => {
      const hit = fieldByPath(path);
      if (!hit || !hit.$f.is('.field')) return;
      hit.$f.children('.field__foot').prepend(`<p class="field__warn pe-warn">${icon('triangle-alert')}${esc(msg)}</p>`);
    });
  }
  $(document).on('click', '[data-pe-save]', save);
  $(document).on('keydown', (e) => { if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) { e.preventDefault(); save(); } });

  $(document).on('click', '[data-pe-preview]', function () {
    const win = window.open('about:blank', '_blank');
    if (win) win.document.write('<p style="font:16px system-ui;padding:40px;color:#334155">Preparing preview…</p>');
    $.post(`${CFG.endpoint}/preview`, { _csrf: CSRF, state: JSON.stringify(state()) })
      .done((r) => { if (win) win.location = r.url; else window.location = r.url; })
      .fail((x) => { if (win) win.close(); if (x.status === 422 && x.responseJSON) showErrors(x.responseJSON.errors); toast('error', errorOf(x)); });
  });

  function statusDot() { $('[data-pe-status-dot]').attr('data-status', $('#pe-status').val()); }
  $('#pe-status').on('change', statusDot);

  /* ================================================================ AUTOSAVE (localStorage, 20 s) */
  setInterval(() => {
    if (!dirty || saving) return;
    try {
      localStorage.setItem(DRAFT_KEY, JSON.stringify({ at: Date.now(), base: CFG.updated, state: state() }));
      const t = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
      setHint(`${icon('circle-alert')}Unsaved · kept on this device ${t}`, 'is-dirty');
    } catch (e) { /* storage full or private mode */ }
  }, 20000);

  function fillScope(scope, obj) {
    fieldsIn(scope).each(function () {
      const $f = $(this), k = $f.data('f'), v = obj[k], $v = $f.find('[data-v]').first();
      if (v === undefined) return;
      switch ($f.data('ft')) {
        case 'toggle': $v.prop('checked', !!v); break;
        case 'checks': $f.find('[data-chk]').each(function () { this.checked = (v || []).map(String).includes(this.value); }); break;
        case 'image': if (String($v.val() || '') !== String(v || '')) { $v.val(v || ''); $f.find('.if__preview').addClass('is-empty').html(icon(v ? 'refresh-cw' : 'image')); } break;
        case 'text': case 'textarea': case 'select': case 'datetime': $v.val(v); if ($v.is('[data-counter]') && window.AdmCounter) window.AdmCounter($v[0]); break;
        default: break;
      }
    });
  }
  function checkDraft() {
    let d = null;
    try { d = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null'); } catch (e) { d = null; }
    if (!d || !d.state || JSON.stringify(d.state) === baseline) { try { localStorage.removeItem(DRAFT_KEY); } catch (e) { /* */ } return; }
    const mins = Math.max(1, Math.round((Date.now() - d.at) / 60000));
    $('[data-pe-draft-when]').text(`(from ${mins < 60 ? `${mins} min` : `${Math.round(mins / 60)} h`} ago${d.base !== CFG.updated ? ' — the page was saved since then' : ''})`);
    $('#pe-draft').prop('hidden', false);
    $('[data-pe-draft-discard]').one('click', () => { localStorage.removeItem(DRAFT_KEY); $('#pe-draft').prop('hidden', true); toast('info', 'Draft discarded.', 2200); });
    $('[data-pe-draft-restore]').one('click', () => {
      if (CFG.entity) {
        // Entity editors: the server re-renders all tabs from the draft (lists and rich text included).
        $.post(`${CFG.endpoint}/panels`, { _csrf: CSRF, state: JSON.stringify(d.state) }).done((r) => {
          $('[data-pe-scope="page"]').html(r.html); hydrate($('[data-pe-scope="page"]'));
          fillScope($('[data-pe-scope="seo"]')[0], d.state.seo);
          $('#pe-status').val(d.state.page.status); statusDot(); if (d.state.page.published_at !== undefined) $('#pe-pubat').val(d.state.page.published_at);
          $('#pe-draft').prop('hidden', true);
          markChanged();
          toast('success', 'Your unsaved changes are back. Save to keep them.');
        }).fail(failToast);
        return;
      }
      renderCards(d.state.sections).done((r) => {
        $secs.html(r.html); hydrate($secs);
        fillScope($('[data-pe-scope="seo"]')[0], d.state.seo);
        fillScope($('[data-pe-scope="page"]')[0], d.state.page);
        $('#pe-status').val(d.state.page.status); statusDot();
        $('#pe-draft').prop('hidden', true);
        markChanged();
        toast('success', 'Your unsaved changes are back. Save to keep them.');
      }).fail(failToast);
    });
  }

  /* ================================================================ REVISIONS */
  const $rev = $('#pe-rev'), $revB = $('#pe-rev-backdrop');
  function openRev() {
    $rev.prop('hidden', false); $revB.prop('hidden', false).addClass('is-open');
    const $l = $rev.find('[data-rev-list]').html('<li class="rev__loading">' + icon('loader-circle', 'icon spin') + 'Loading…</li>');
    $.getJSON(`${CFG.endpoint}/revisions`).done((r) => {
      if (!r.items.length) { $l.html('<li class="rev__empty">No earlier versions yet. Each save keeps the version before it.</li>'); return; }
      $l.html(r.items.map((it) => `
        <li class="rev__item">
          <span class="rev__dot"></span>
          <div class="rev__meta"><b>${esc(new Date(it.at.replace(' ', 'T')).toLocaleString([], { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }))}</b>
            <small>${esc(it.by)} · ${esc(it.note)}</small>
            <small>${esc(it.title)}${it.sections == null ? '' : ` · ${it.sections} section${it.sections === 1 ? '' : 's'}`} · ${esc(it.status)}</small></div>
          <button class="btn btn--secondary btn--sm" type="button" data-rev-restore="${it.id}">${icon('rotate-ccw')}Restore</button>
        </li>`).join(''));
    }).fail(failToast);
    setTimeout(() => $rev.find('[data-rev-close]').trigger('focus'), 30);
  }
  function closeRev() { $rev.prop('hidden', true); $revB.prop('hidden', true).removeClass('is-open'); }
  $(document).on('click', '[data-pe-revisions]', openRev);
  $(document).on('click', '[data-rev-close], #pe-rev-backdrop', closeRev);
  $(document).on('keydown', (e) => { if (e.key === 'Escape' && !$rev.prop('hidden')) closeRev(); });
  $rev.on('click', '[data-rev-restore]', function () {
    const id = $(this).data('rev-restore');
    confirmBox('Restore this version?', dirty ? 'Your unsaved changes will be lost. The current saved version is kept, so you can undo this.' : 'The current version is kept under Revisions, so you can undo this.', 'Restore', false).then((ok) => {
      if (!ok) return;
      $.post(`${CFG.endpoint}/revisions/${id}/restore`, { _csrf: CSRF }).done(() => {
        dirty = false; try { localStorage.removeItem(DRAFT_KEY); } catch (e) { /* */ }
        sessionStorage.setItem('abg-flash', 'Older version restored.');
        location.reload();
      }).fail(failToast);
    });
  });
  if (sessionStorage.getItem('abg-flash')) { toast('success', sessionStorage.getItem('abg-flash')); sessionStorage.removeItem('abg-flash'); }

  /* ================================================================ SEO PANEL (snippet, share card, checklist) */
  const slugify = (s) => String(s || '').toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  const cut = (s, n) => (s.length > n ? s.slice(0, n - 1).replace(/\s+\S*$/, '') + ' …' : s);
  function textsOf(sec) {
    // All visible words of a section (for word count / first paragraph / H1).
    const out = [];
    (function walk(v) {
      if (v == null) return;
      if (typeof v === 'string') { if (v && !/^\d+$/.test(v)) out.push(v.includes('<') ? stripTags(v) : v); }
      else if (Array.isArray(v)) v.forEach(walk);
      else if (typeof v === 'object') { if ('type' in v && 'new_tab' in v) return; Object.entries(v).forEach(([k, x]) => { if (!['style', 'width', 'image_side', 'columns', 'count', 'icon'].includes(k)) walk(x); }); }
    })(sec.data);
    return out;
  }
  function seoUpdate() {
    if (CFG.noSeo) return; // editors without an SEO panel (process steps)
    const st = state(), seo = st.seo, page = Object.assign({}, st.page, { title: st.page[TITLE] || '' });
    const vis = CFG.entity ? [{ type: 'entity', visible: true, data: st.page }] : st.sections.filter((s) => s.visible);
    const h1s = vis.filter((s) => CFG.h1Types.includes(s.type));
    const h1 = h1s.length ? (h1s[0].data.title || page.title) : page.title;
    const title = seo.meta_title || CFG.titlePattern.replace('{page}', page.title);
    const desc = seo.meta_description || CFG.defaultDescription;
    const kw = (seo.focus_keyword || '').trim().toLowerCase();
    const path = (CFG.prefix || '') + (page.slug || '');

    // Google snippet
    $('[data-serp-site]').text(CFG.site);
    $('[data-serp-url]').text(`https://${CFG.host}/${path}`);
    $('[data-serp-title]').text(cut(title, 62));
    const d = cut(desc || 'Google will pick some text from the page because there is no description.', 158);
    $('[data-serp-desc]').html(kw ? esc(d).replace(new RegExp(`(${kw.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'ig'), '<b>$1</b>') : esc(d));

    // Share card
    const ogImg = $('[data-pe-scope="seo"] [data-f="og_media_id"] .if__preview img').attr('src')
      || $(`[data-pe-scope="page"] [data-f="${CFG.imageKey || 'hero_media_id'}"] .if__preview img`).attr('src') || CFG.defaultOg;
    $('[data-share-img]').html(ogImg ? `<img src="${esc(ogImg)}" alt="">` : icon('image')).toggleClass('is-empty', !ogImg);
    $('[data-share-host]').text(CFG.host.toUpperCase());
    $('[data-share-title]').text(cut(seo.og_title || title, 90));
    $('[data-share-desc]').text(cut(seo.og_description || desc, 160));

    // Checklist
    const all = vis.flatMap(textsOf);
    const wordCount = words(all.join(' '));
    const firstPara = (vis.map((s) => s.data.lead || s.data.intro || s.data.card_excerpt || s.data.short_text || (s.data.overview ? stripTags(s.data.overview) : '') || (s.data.body ? stripTags(s.data.body) : '') || s.data.text || '').find((x) => x) || '').toLowerCase();
    const json = JSON.stringify(vis);
    const internal = /"type":"(page|path)"/.test(json) || /"url":"\/[^/]/.test(json) || /href=\\"\/(?!\/)/.test(json);
    const imgs = $pe.find(CFG.entity ? '[data-pe-scope="page"] [data-ft="image"] .if__preview img' : '#pe-p-sections .sec[data-visible="1"] [data-ft="image"] .if__preview img');
    const noAlt = imgs.filter(function () { return !$(this).attr('alt'); }).length + vis.reduce((n, s) => n + ((s.data.body || '').match(/<img(?![^>]*alt="[^"]+")[^>]*>/g) || []).length, 0);
    const hasOwnOg = !!(seo.og_media_id || page[CFG.imageKey || 'hero_media_id']);
    const tl = title.length, dl = (seo.meta_description || '').length;
    const kwSlug = slugify(kw);

    const items = [
      [tl >= 50 && tl <= 60 ? 2 : (tl >= 40 && tl <= 70 ? 1 : 0), `Title length: ${tl} characters`, 'Aim for 50–60 so Google shows it in full.'],
      [dl >= 140 && dl <= 160 ? 2 : (dl >= 120 && dl <= 170 ? 1 : 0), dl ? `Description length: ${dl} characters` : 'No meta description yet', 'Aim for 140–160 characters that make people want to click.'],
      [kw ? 2 : 1, kw ? `Focus keyword: “${seo.focus_keyword}”` : 'No focus keyword set', 'Pick the one phrase this page should be found for.'],
    ];
    if (kw) {
      items.push([title.toLowerCase().includes(kw) ? 2 : 0, 'Keyword in the title', 'Put it near the start of the meta title.']);
      items.push([h1.toLowerCase().includes(kw) ? 2 : 0, 'Keyword in the H1', 'Use it in the page hero title.']);
      items.push([firstPara.includes(kw) ? 2 : 1, 'Keyword in the first paragraph', 'Mention it naturally in the first lines.']);
      items.push([kwSlug && path.includes(kwSlug) ? 2 : (CFG.system ? 1 : 0), 'Keyword in the address', CFG.system ? 'System page address is fixed — fine to skip.' : 'e.g. /' + kwSlug]);
    }
    if (!CFG.entity) items.push([h1s.length <= 1 ? 2 : 0, h1s.length > 1 ? `${h1s.length} H1 titles — keep only one` : 'Exactly one H1', 'One page hero (or welcome intro) per page.']);
    items.push([internal ? 2 : 1, internal ? 'Links to another page' : 'No internal links yet', 'Link to at least one related page (a button or a link in text).']);
    items.push([noAlt ? 0 : 2, noAlt ? `${noAlt} image${noAlt > 1 ? 's' : ''} without alt text` : 'All images have alt text', 'Describe each image in the media library.']);
    items.push([wordCount >= CFG.minWords ? 2 : (wordCount >= CFG.minWords / 2 ? 1 : 0), `${wordCount} words on the page`, `Recommended: at least ${CFG.minWords} for this kind of page.`]);
    items.push([hasOwnOg ? 2 : (CFG.defaultOg ? 1 : 0), hasOwnOg ? 'Share image set' : (CFG.defaultOg ? 'Uses the default share image' : 'No share image'), 'A page-specific image gets more clicks on Facebook and WhatsApp.']);
    if (!seo.robots_index) items.push([1, 'Hidden from Google (noindex)', 'Turn “Show this page on Google” back on when it’s ready.']);

    const score = Math.round((items.reduce((n, i) => n + i[0], 0) / (items.length * 2)) * 100);
    const cls = (n) => (n === 2 ? 'good' : n === 1 ? 'warn' : 'bad');
    $('[data-seo-check]').html(items.map(([n, t, h]) => `<li class="seo-check__item is-${cls(n)}">${icon(n === 2 ? 'circle-check' : n === 1 ? 'circle-alert' : 'triangle-alert')}<span><b>${esc(t)}</b>${n === 2 ? '' : `<small>${esc(h)}</small>`}</span></li>`).join(''));
    const band = score >= 80 ? 'good' : score >= 55 ? 'warn' : 'bad';
    $('[data-pe-score], [data-pe-score-chip]').text(score).attr('data-band', band);
    $('[data-pe-ring]').css('--p', score).attr('data-band', band);
    $('[data-pe-ring-n]').text(score);
    const todo = items.filter((i) => i[0] < 2).length;
    $('[data-pe-ring-note]').text(todo ? `${todo} thing${todo > 1 ? 's' : ''} to improve` : 'Looks great');
  }

  /* ================================================================ INIT */
  hydrate($pe);
  statusDot();
  baseline = snapshot();
  seoUpdate();
  checkDraft();
  // Open a section from the URL hash (#s-3) or the first one with an error later.
  if (!$secs.children('.sec').length) $('[data-pe-add]').addClass('is-pulse');
  // Add rows to a repeater from outside (CSV import of programmes).
  function addItems(key, rows, replace) {
    const $rep = $(`[data-pe-scope="page"] .rep[data-f="${key}"]`).first();
    if (!$rep.length) return 0;
    const $list = $rep.children('[data-rep-list]');
    if (replace) $list.empty();
    const room = Math.max(0, +$rep.data('max') - $list.children('.rep__item').length);
    rows.slice(0, room).forEach((r) => { const $it = newItem($rep).appendTo($list); hydrate($it); fillScope($it[0], r); });
    repSync($rep); markChanged();
    return Math.min(rows.length, room);
  }
  window.AbgPageEditor = { state, save, addItems };
})(jQuery);
