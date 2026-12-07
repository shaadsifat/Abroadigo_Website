/* Universities, study levels, fields of study — list screens, featured order, delete
   confirm and programmes CSV import (PLAN 10.5). jQuery, admin only. */
(function ($) {
  'use strict';
  const CSRF = $('meta[name="csrf-token"]').attr('content');
  const toast = (t, m, ms) => (window.AdmToast ? window.AdmToast.show(t, m, ms || (t === 'error' ? 7000 : 3500)) : console.log(t, m));
  const fail = (x) => toast('error', (x.responseJSON && x.responseJSON.error) || (x.status === 403 ? 'Your session expired. Reload the page.' : 'Something went wrong. Please try again.'));
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ---------- dialogs ---------- */
  if (!$('script[src*="pages"]').length) {
    $(document).on('click', '[data-dialog-open]', function () {
      const d = document.getElementById($(this).data('dialog-open'));
      if (!d) return;
      d.showModal();
      setTimeout(() => $(d).find('input:not([type=hidden])').first().trigger('focus'), 30);
    });
    $(document).on('click', '[data-dialog-close]', function () { this.closest('dialog').close(); });
  }

  /* ---------- delete: type the name to enable the button ---------- */
  $(document).on('input', '[data-ent-del] [data-expect]', function () {
    $(this).closest('form').find('[data-ent-del-go]').prop('disabled', this.value.trim() !== String($(this).data('expect')));
  });

  /* ---------- search ---------- */
  $('#ent-q').on('input', function () {
    const q = this.value.trim().toLowerCase();
    let n = 0;
    $('[data-search]').each(function () { const hit = !q || this.dataset.search.includes(q); this.hidden = !hit; n += hit; });
    $('[data-ent-count]').text(`${n} universit${n === 1 ? 'y' : 'ies'}`);
    $('[data-ent-none]').prop('hidden', n > 0);
  });

  /* ---------- drag order (Sortable + keyboard on the grip) ---------- */
  $('[data-ent-sort]').each(function () {
    const list = this, url = list.dataset.entSort;
    const save = () => {
      const ids = $(list).children('[data-id]').map(function () { return this.dataset.id; }).get().join(',');
      $.post(url, { _csrf: CSRF, ids }).done(() => toast('success', 'Order saved.', 1800)).fail(fail);
    };
    if (window.Sortable) Sortable.create(list, { handle: '[data-ent-grip]', animation: 160, ghostClass: 'is-ghost', onEnd: (e) => { if (e.oldIndex !== e.newIndex) save(); } });
    $(list).on('keydown', '[data-ent-grip]', function (e) {
      if (e.key !== 'ArrowUp' && e.key !== 'ArrowDown') return;
      e.preventDefault();
      const $it = $(this).closest('[data-id]');
      if ($('#ent-q').val()) return toast('info', 'Clear the search to change the order.');
      if (e.key === 'ArrowUp' && $it.prev().length) $it.insertBefore($it.prev());
      else if (e.key === 'ArrowDown' && $it.next().length) $it.insertAfter($it.next());
      else return undefined;
      $(this).trigger('focus');
      save();
      return undefined;
    });
  });

  /* ---------- publish / show toggles ---------- */
  $(document).on('change', '[data-ent-toggle]', function () {
    const el = this, $t = $(el).closest('.switch').find('.switch__text');
    const set = (on) => { el.checked = on; $t.text(on ? $t.data('on') : $t.data('off')); $(el).closest('.tax__item').toggleClass('is-off', !on); };
    set(el.checked);
    $.post(el.dataset.entToggle, { _csrf: CSRF })
      .done((r) => { set(r.live); toast('success', r.live ? 'Now visible on the website.' : 'Hidden from the website.', 2200); })
      .fail((x) => { set(!el.checked); fail(x); });
  });

  /* ---------- featured star ---------- */
  $(document).on('click', '[data-uni-star]', function () {
    const $b = $(this);
    const base = $('meta[name="admin-base"]').attr('content') || '/admin';
    $.post(`${base}/universities/${$b.data('uni-star')}/feature`, { _csrf: CSRF })
      .done((r) => {
        $b.toggleClass('is-on', r.featured).attr({ 'aria-pressed': String(r.featured), title: r.featured ? 'Featured on the home page' : 'Not featured' });
        $('[data-feat-count]').text(r.count);
        toast('success', r.featured ? 'Added to the home page.' : 'Removed from the home page.', 2200);
      })
      .fail(fail);
  });

  /* ---------- featured order screen ---------- */
  const $fl = $('[data-feat-list]');
  if ($fl.length) {
    const home = +$fl.data('home');
    let dirty = false;
    const renumber = () => {
      const $it = $fl.children('.feat__item');
      $it.each(function (i) { $(this).find('.feat__n').text(i + 1); $(this).toggleClass('is-below', i >= home); });
      $('[data-feat-n]').text(`${$it.length} featured · first ${home} shown`);
      $('[data-feat-empty]').prop('hidden', $it.length > 0);
    };
    const changed = () => { dirty = true; renumber(); };
    if (window.Sortable) Sortable.create($fl[0], { handle: '[data-ent-grip]', animation: 160, ghostClass: 'is-ghost', onEnd: changed });
    $fl.on('click', '[data-feat-up]', function () { const $i = $(this).closest('li'); $i.insertBefore($i.prev()); changed(); });
    $fl.on('click', '[data-feat-down]', function () { const $i = $(this).closest('li'); $i.insertAfter($i.next()); changed(); });
    $fl.on('click', '[data-feat-remove]', function () {
      const $i = $(this).closest('li');
      $('#feat-pick').append(`<option value="${$i.data('id')}">${esc($i.find('.feat__name b').text())}</option>`);
      $i.remove(); changed();
    });
    $('[data-feat-add]').on('click', () => {
      const $o = $('#feat-pick option:selected');
      if (!$o.val()) { $('#feat-pick').trigger('focus'); return; }
      const name = $o.text(), mono = name.replace(/\(.*?\)/g, '').split(/\s+/).filter((w) => /^[A-Z]/.test(w)).slice(0, 3).map((w) => w[0]).join('');
      const $tpl = $fl.children('.feat__item').first();
      const $li = $(`<li class="feat__item" data-id="${$o.val()}">
          <button class="ent-grip" type="button" data-ent-grip aria-label="Drag to reorder ${esc(name)}"></button><span class="feat__n"></span>
          <span class="monogram-adm">${esc(mono)}</span><span class="feat__name"><b>${esc(name)}</b><small>Added — save to keep</small></span>
          <button class="adm-iconbtn adm-iconbtn--sm" type="button" data-feat-up aria-label="Move up"></button>
          <button class="adm-iconbtn adm-iconbtn--sm" type="button" data-feat-down aria-label="Move down"></button>
          <button class="adm-iconbtn adm-iconbtn--sm" type="button" data-feat-remove aria-label="Remove from featured"></button></li>`);
      // reuse the icons of an existing row (or simple text fallbacks)
      const ic = (sel, fb) => ($tpl.length ? $tpl.find(sel).html() : fb);
      $li.find('[data-ent-grip]').html(ic('[data-ent-grip]', '⋮⋮'));
      $li.find('[data-feat-up]').html(ic('[data-feat-up]', '↑'));
      $li.find('[data-feat-down]').html(ic('[data-feat-down]', '↓'));
      $li.find('[data-feat-remove]').html(ic('[data-feat-remove]', '×'));
      $fl.append($li); $o.remove(); changed();
    });
    $('[data-feat-save]').on('click', function () {
      const ids = $fl.children('.feat__item').map(function () { return this.dataset.id; }).get().join(',');
      $(this).prop('disabled', true);
      $.post(location.pathname, { _csrf: CSRF, ids })
        .done(() => { dirty = false; toast('success', 'Featured order saved. The home page shows it now.'); $fl.find('small:contains("Added")').text('Saved'); })
        .fail(fail).always(() => $(this).prop('disabled', false));
    });
    window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    renumber();
  }

  /* ---------- programmes CSV import (editor) ---------- */
  function parseCsv(text) {
    const rows = [];
    let row = [], cur = '', q = false;
    text = text.replace(/^﻿/, '');
    for (let i = 0; i < text.length; i++) {
      const c = text[i];
      if (q) {
        if (c === '"' && text[i + 1] === '"') { cur += '"'; i++; } else if (c === '"') q = false; else cur += c;
      } else if (c === '"') q = true;
      else if (c === ',' || c === ';') { row.push(cur); cur = ''; } else if (c === '\n' || c === '\r') {
        if (c === '\r' && text[i + 1] === '\n') i++;
        row.push(cur); cur = ''; if (row.some((v) => v.trim() !== '')) rows.push(row); row = [];
      } else cur += c;
    }
    row.push(cur); if (row.some((v) => v.trim() !== '')) rows.push(row);
    return rows;
  }
  $(document).on('change', '[data-csv-import]', function () {
    const file = this.files[0];
    this.value = '';
    if (!file || !window.AbgPageEditor) return;
    if (file.size > 1024 * 1024) { toast('error', 'That file is too big (max 1 MB).'); return; }
    const cfg = JSON.parse($('#pe-config').text());
    const norm = (s) => String(s || '').toLowerCase().replace(/[’']/g, '').replace(/&/g, 'and').replace(/[^a-z0-9]+/g, ' ').trim();
    const finder = (list) => (v) => {
      const n = norm(v);
      if (!n) return '';
      const hit = Object.values(list).find((x) => norm(x.name) === n || norm(x.slug) === n);
      return hit ? String(hit.id) : null;
    };
    const lvl = finder(cfg.levels), fld = finder(cfg.fields);
    file.text().then((text) => {
      const rows = parseCsv(text);
      if (rows.length && /name/i.test(rows[0][0] || '')) rows.shift();
      const unknown = new Set();
      const items = rows.map((r) => {
        const l = lvl(r[1]), f = fld(r[2]);
        if (l === null) unknown.add(`level “${r[1].trim()}”`);
        if (f === null) unknown.add(`field “${r[2].trim()}”`);
        return { name: (r[0] || '').trim().replace(/^'(?=[=+\-@])/, '').slice(0, 140), level_id: l || '', field_id: f || '', duration: (r[3] || '').trim().slice(0, 40), note: (r[4] || '').trim().slice(0, 200) };
      }).filter((r) => r.name);
      if (!items.length) { toast('error', 'No programmes found. The first column must be the programme name.'); return; }
      const added = window.AbgPageEditor.addItems('programmes', items, false);
      let msg = `Added ${added} programme${added === 1 ? '' : 's'}. Check them, then save.`;
      if (added < items.length) msg += ` ${items.length - added} skipped (list is full).`;
      if (unknown.size) msg += ` Not recognised (left empty): ${[...unknown].slice(0, 4).join(', ')}.`;
      toast(unknown.size ? 'info' : 'success', msg, 9000);
    }).catch(() => toast('error', 'That file could not be read. Save it as CSV (UTF-8) and try again.'));
  });

  /* ---------- fields shown only for one value of another field ("Event" date, place) ---------- */
  function syncWhen() {
    $('[data-when]').each(function () {
      const $src = $(this).siblings(`[data-f="${this.dataset.when}"]`).find('[data-v]').first();
      if ($src.length) this.hidden = String($src.val()) !== this.dataset.whenIs;
    });
  }
  $(document).on('change', '[data-pe-scope="page"] [data-ft="select"] [data-v]', syncWhen);
  syncWhen();
  new MutationObserver(syncWhen).observe(document.querySelector('[data-pe-scope="page"]') || document.body, { childList: true });

  /* ---------- date + time: clear button ---------- */
  $(document).on('input change', '.dtf input', function () { $(this).siblings('[data-dt-clear]').prop('hidden', !this.value); });
  $(document).on('click', '[data-dt-clear]', function () {
    $(this).siblings('input').val('').trigger('input').trigger('change');
    $(this).prop('hidden', true);
  });

  /* ---------- attachment (PDF / image ≤ 10 MB) ---------- */
  $(document).on('change', '[data-filef-input]', function () {
    const f = this.files && this.files[0];
    const $w = $(this).closest('[data-filef]');
    this.value = '';
    if (!f) return;
    if (f.size > 10 * 1048576) { toast('error', `“${f.name}” is ${(f.size / 1048576).toFixed(1)} MB. The limit is 10 MB.`); return; }
    if (!/\.(pdf|jpe?g|png|webp)$/i.test(f.name)) { toast('error', 'Upload a PDF, JPG, PNG or WebP file.'); return; }
    const fd = new FormData(); fd.append('_csrf', CSRF); fd.append('file', f);
    const $bar = $w.find('[data-filef-bar]').prop('hidden', false), $fill = $bar.children('span').css('width', '0%');
    $.ajax({
      url: $('meta[name="admin-base"]').attr('content') + '/files/upload', method: 'POST', data: fd, processData: false, contentType: false,
      xhr() { const x = $.ajaxSettings.xhr(); x.upload.addEventListener('progress', (e) => { if (e.lengthComputable) $fill.css('width', `${Math.round(e.loaded / e.total * 100)}%`); }); return x; },
    }).done((r) => {
      $w.find('[data-v]').val(r.id).trigger('change');
      $w.find('[data-filef-box]').removeClass('is-empty');
      $w.find('[data-filef-name]').text(r.name);
      $w.find('[data-filef-size]').text(r.meta);
      $w.find('[data-filef-btn]').text('Replace');
      $w.find('[data-filef-remove]').prop('hidden', false);
      $w.find('.filef__ico').html($(`<svg class="icon" aria-hidden="true"><use href="${$('use[href*="sprite"]').first().attr('href').split('#')[0]}#i-${r.image ? 'image' : 'file-text'}"></use></svg>`));
      toast('success', 'File uploaded. Save to attach it.', 2400);
    }).fail(fail).always(() => setTimeout(() => $bar.prop('hidden', true), 400));
  });
  $(document).on('click', '[data-filef-remove]', function () {
    const $w = $(this).closest('[data-filef]');
    $w.find('[data-v]').val('').trigger('change');
    $w.find('[data-filef-box]').addClass('is-empty');
    $w.find('[data-filef-name]').text('No file');
    $w.find('[data-filef-size]').text('PDF, JPG, PNG or WebP · up to 10 MB');
    $w.find('[data-filef-btn]').text('Upload file');
    $(this).prop('hidden', true);
  });

  /* ---------- list filters: submit on change; notice "announcement bar" switch ---------- */
  $(document).on('change', '[data-autosubmit]', function () { this.form.submit(); });
  $(document).on('change', '[data-notice-bar]', function () {
    const el = this;
    $.post(el.dataset.noticeBar, { _csrf: CSRF }).done((r) => {
      toast('success', r.on ? 'Shown in the announcement bar (the newest switched-on notice is used).' : 'Removed from the announcement bar.', 3000);
    }).fail((x) => { el.checked = !el.checked; fail(x); });
  });

  /* ---------- Photos & logos: save each pick at once, update progress + chips ---------- */
  const $umed = $('[data-umed]');
  if ($umed.length) {
    const base = location.pathname.replace(/\/universities\/media.*$/, '');
    $umed.on('change', '[data-umed-field] input[type=hidden]', function () {
      const $f = $(this).closest('[data-umed-field]'), $item = $f.closest('[data-umed-item]');
      const field = $f.data('umed-field'), val = this.value;
      $f.addClass('is-saving');
      $.post(`${base}/universities/${$item.data('id')}/media`, { _csrf: CSRF, field, media_id: val })
        .done((r) => {
          toast('success', val ? 'Saved. It is live on the site.' : 'Removed.', 2200);
          const ok = !!val || (field === 'card' && $f.find('.umed__note').length);
          $item.find(`[data-chip="${field}"]`).toggleClass('is-ok', ok).find('use').attr('href', (i, h) => h.replace(/#i-[\w-]+$/, ok ? '#i-check' : '#i-minus'));
          if (!val) {
            $f.find('.umed__note').remove();
            if (field === 'logo') $f.find('.if__preview').html(`<span class="umed__mono">${esc($item.find('.umed__text b').text().replace(/[^A-Z]/g, '').slice(0, 4))}</span>`);
            else $f.find('.if__preview').html(`<span class="umed__add">${$('[data-umed-prog="photos"] .umed-prog__ic').html()}Add student photo</span>`);
          } else { $f.find('.umed__note').remove(); }
          $item.attr('data-complete', $item.find('[data-chip].is-ok').length === 2 ? 1 : 0);
          [['logos', r.logos], ['photos', r.photos]].forEach(([k, v]) => {
            const $p = $(`[data-umed-prog="${k}"]`);
            $p.find('[data-n]').text(v); $p.find('i').css('width', `${Math.round(v / r.n * 100)}%`);
          });
        })
        .fail(fail).always(() => $f.removeClass('is-saving'));
    });
    $('[data-umed-filter]').on('click', function () {
      $('[data-umed-filter]').removeClass('is-on'); $(this).addClass('is-on');
      const missing = $(this).data('umed-filter') === 'missing';
      $umed.find('[data-umed-item]').each(function () { this.hidden = missing && this.dataset.complete === '1'; });
    });
  }
})(jQuery);
