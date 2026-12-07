/* Abroadigo admin — Media Library, picker modal, crop modal and image fields (PLAN 12.2, 13).
   jQuery + Cropper.js. Every crop box is sent as fractions (0–1) of the image. */
(function ($) {
  'use strict';

  const BASE = (document.getElementById('md') || {}).dataset?.endpoint || ($('meta[name="admin-base"]').attr('content') || '/admin') + '/media';
  const CSRF = $('meta[name="csrf-token"]').attr('content');
  const SLOTS = JSON.parse($('#md-slots').text() || '{}');
  const RULES = JSON.parse($('#md-rules').text() || '{}');

  /* A field with (i) tooltip + live counter, same markup as admin/partials/field.php */
  function fieldHtml(id, name, label, ruleKey, value, multiline) {
    const r = RULES[ruleKey] || {};
    const tip = r.chars ? `<span class="tip" data-tip-wrap><button type="button" class="tip__btn" aria-label="About this field" aria-describedby="${id}-tip" aria-expanded="false">${icon('info')}</button>
      <span class="tip__bubble" role="tooltip" id="${id}-tip"><strong>${esc(r.label)}</strong>Recommended: <b>${r.chars[0]}–${r.chars[1]} characters</b>, <b>${r.words[0]}–${r.words[1]} words</b><br>Hard limit: ${r.max} characters<br>${r.why ? `<span class="tip__why">Why: ${esc(r.why)}</span>` : ''}${r.example ? `<span class="tip__ex">Example: “${esc(r.example)}”</span>` : ''}</span></span>` : '';
    const data = r.chars ? ` data-counter data-min="${r.chars[0]}" data-max="${r.chars[1]}" data-wmin="${r.words[0]}" data-wmax="${r.words[1]}" data-hard="${r.max}" maxlength="${r.max}"` : '';
    const input = multiline
      ? `<textarea class="input" id="${id}" name="${name}" rows="2"${data}>${esc(value)}</textarea>`
      : `<input class="input" id="${id}" name="${name}" value="${esc(value)}"${data}>`;
    return `<div class="field"><div class="field__labelrow"><label class="field__label" for="${id}">${esc(label)}</label>${tip}</div>${input}<div class="field__foot"><span class="field__help"></span><span class="counter" data-counter-out></span></div></div>`;
  }
  const MAX = Number($('#md').data('max')) || 10 * 1048576;
  const TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif'];
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const toast = (type, msg) => (window.AdmToast ? window.AdmToast.show(type, msg, type === 'error' ? 7000 : 4000) : console.log(type, msg));
  const SPRITE = (document.querySelector('use[href*="sprite"]')?.getAttribute('href') || '/assets/icons/sprite.svg').split('#')[0];
  const icon = (n, c = 'icon') => `<svg class="${c}" aria-hidden="true" focusable="false"><use href="${SPRITE}#i-${n}"></use></svg>`;
  const ratioText = (r) => (!r ? 'free' : r[0] > 50 ? `${(r[0] / r[1]).toFixed(2).replace(/0$/, '')}:1` : `${r[0]}:${r[1]}`);
  const widthsText = (w) => (w.length === 1 ? `${w[0]} px` : `${w[0]}–${w[w.length - 1]} px`);
  const ratioName = (r) => (!r ? 'any shape' : r[0] > r[1] ? 'landscape' : r[0] < r[1] ? 'portrait' : 'square');

  function post(url, data) {
    return $.ajax({ url, method: 'POST', data, headers: { 'X-CSRF-Token': CSRF }, dataType: 'json' });
  }
  function errorOf(xhr) {
    return (xhr.responseJSON && xhr.responseJSON.error) || 'Something went wrong. Please try again.';
  }

  /* ---------------------------------------------------------------- upload with progress */
  function precheck(file, slot) {
    return new Promise((resolve) => {
      if (/\.svgz?$/i.test(file.name)) return resolve('SVG files are not accepted. Please upload a PNG instead.');
      if (!TYPES.includes(file.type) && !/\.(jpe?g|png|webp|avif|gif)$/i.test(file.name)) return resolve('This file type is not supported. Upload JPG, PNG, WEBP, AVIF or GIF.');
      if (file.size > MAX) return resolve(`This file is ${(file.size / 1048576).toFixed(1)} MB. The limit is ${MAX / 1048576} MB.`);
      if (!slot) return resolve(null);
      const img = new Image();
      img.onload = () => {
        URL.revokeObjectURL(img.src);
        const [mw, mh] = slot.min;
        resolve(img.naturalWidth < mw || img.naturalHeight < mh ? `This image is ${img.naturalWidth}×${img.naturalHeight} px. This slot needs at least ${mw}×${mh} px.` : null);
      };
      img.onerror = () => resolve(null); // let the server decide (e.g. AVIF in older browsers)
      img.src = URL.createObjectURL(file);
    });
  }

  function upload(file, opts = {}) {
    const fd = new FormData();
    fd.append('file', file);
    if (opts.folder) fd.append('folder', opts.folder);
    if (opts.slotId) fd.append('slot', opts.slotId);
    return $.ajax({
      url: BASE + '/upload', method: 'POST', data: fd, processData: false, contentType: false, dataType: 'json',
      headers: { 'X-CSRF-Token': CSRF },
      xhr() {
        const x = $.ajaxSettings.xhr();
        if (opts.onProgress) x.upload.addEventListener('progress', (e) => e.lengthComputable && opts.onProgress(e.loaded / e.total));
        return x;
      },
    });
  }

  /* ---------------------------------------------------------------- tiles */
  function tile(it, pickMode) {
    const off = pickMode && !it.fits;
    const badges = [
      !it.alt ? '<span class="pill pill--amber">No alt</span>' : '',
      it.low_res ? '<span class="pill pill--grey">Low-res</span>' : '',
      it.used ? '<span class="pill pill--green">Used</span>' : '',
    ].join('');
    return `<button type="button" class="md-tile${off ? ' is-off' : ''}" data-id="${it.id}" ${off ? `aria-disabled="true" title="${esc(it.why)}"` : ''}>
      <span class="md-tile__img" style="background:${esc(it.color || '#EEF2F7')}">${it.thumb ? `<img src="${esc(it.thumb)}" alt="" loading="lazy" decoding="async">` : ''}</span>
      <span class="md-tile__meta"><b>${esc(it.alt || it.name)}</b><small>${it.width}×${it.height} · ${esc(it.bytes)} · ${esc(it.folder || '')}</small></span>
      <span class="md-tile__badges">${badges}</span>
      ${off ? `<span class="md-tile__why">${icon('circle-alert', 'icon icon--sm')}${esc(it.why)}</span>` : ''}
    </button>`;
  }
  const skeletons = (n) => Array.from({ length: n }, () => $('#md-skeleton').html() || '<div class="md-tile md-tile--skel"><div class="md-tile__img"></div></div>').join('');

  /* ================================================================ LIBRARY SCREEN */
  const $lib = $('#md');
  if ($lib.length) {
    const $grid = $('#md-grid');
    const state = { page: 1, pages: 1, items: {} };
    let timer = 0, req = null;

    const load = (append = false) => {
      if (req) req.abort();
      if (!append) { state.page = 1; $grid.html(skeletons(8)); }
      const started = Date.now();
      req = $.getJSON(BASE + '/list', { q: $('#md-q').val(), folder: $('#md-folder').val(), filter: $('#md-filter').val(), page: state.page })
        .done((r) => {
          const render = () => {
            r.items.forEach((it) => { state.items[it.id] = it; });
            const html = r.items.map((it) => tile(it, false)).join('');
            if (append) $grid.append(html);
            else $grid.html(html || `<div class="empty md-empty"><div class="empty__icon">${icon('image')}</div><h3>No images here yet</h3><p class="muted">Drop images above, or change the filters.</p></div>`);
            state.pages = r.pages;
            $('#md-more').prop('hidden', state.page >= r.pages);
          };
          const wait = Math.max(0, 250 - (Date.now() - started)); // no skeleton flicker (PLAN 14)
          wait ? setTimeout(render, wait) : render();
        })
        .fail((x) => { if (x.statusText !== 'abort') $grid.html(`<p class="alert alert--danger">${esc(errorOf(x))}</p>`); });
    };
    load();
    $('#md-q').on('input', () => { clearTimeout(timer); timer = setTimeout(load, 250); });
    $('#md-folder, #md-filter').on('change', () => load());
    $('#md-more').on('click', () => { state.page++; load(true); });
    $('[data-md-view]').on('click', function () {
      $('[data-md-view]').removeClass('is-on').attr('aria-pressed', 'false');
      $(this).addClass('is-on').attr('aria-pressed', 'true');
      $grid.attr('data-view', this.dataset.mdView);
    });

    /* Uploads: drag & drop + browse, one progress row per file */
    const $drop = $('[data-md-drop]'), $file = $('#md-file');
    $('[data-md-browse]').on('click', () => $file.trigger('click'));
    $file.on('change', function () { queue(Array.from(this.files)); this.value = ''; });
    $drop.on('dragenter dragover', (e) => { e.preventDefault(); $drop.addClass('is-over'); })
      .on('dragleave drop', (e) => { e.preventDefault(); if (e.type === 'drop' || !$drop[0].contains(e.relatedTarget)) $drop.removeClass('is-over'); })
      .on('drop', (e) => queue(Array.from(e.originalEvent.dataTransfer.files || [])));

    async function queue(files) {
      if (!files.length) return;
      let added = 0;
      for (const f of files) {
        const $row = $(`<li class="md-q"><span class="md-q__name">${esc(f.name)}</span><span class="md-q__bar"><span></span></span><span class="md-q__state">Checking…</span></li>`).appendTo('#md-queue');
        const problem = await precheck(f, null);
        if (problem) { $row.addClass('is-bad').find('.md-q__state').text(problem); continue; }
        $row.find('.md-q__state').text('Uploading…');
        try {
          const r = await upload(f, { folder: $('#md-folder').val(), onProgress: (p) => $row.find('.md-q__bar span').css('width', Math.round(p * 90) + '%') });
          $row.find('.md-q__bar span').css('width', '100%');
          $row.addClass('is-ok').find('.md-q__state').text(r.duplicate ? 'Already in the library' : 'Done — AVIF + WebP ready');
          added++;
        } catch (x) {
          $row.addClass('is-bad').find('.md-q__state').text(errorOf(x));
        }
      }
      if (added) { toast('success', added === 1 ? 'Image uploaded.' : `${added} images uploaded.`); load(); }
      setTimeout(() => $('#md-queue .is-ok').fadeOut(400, function () { $(this).remove(); }), 4000);
    }

    /* Details panel */
    const $panel = $('#md-panel'), $pbd = $('#md-panel-backdrop');
    const closePanel = () => { $panel.prop('hidden', true); $pbd.prop('hidden', true); };
    $panel.on('click', '[data-md-close]', closePanel);
    $pbd.on('click', closePanel);
    $(document).on('keydown', (e) => { if (e.key === 'Escape' && !$panel.prop('hidden')) closePanel(); });
    $grid.on('click', '.md-tile', function () { openPanel($(this).data('id')); });

    function openPanel(id) {
      $panel.prop('hidden', false); $pbd.prop('hidden', false);
      $('#md-panel-body').html('<div class="md-tile md-tile--skel"><div class="md-tile__img"></div></div>');
      $.getJSON(`${BASE}/${id}`).done((r) => renderPanel(r.item)).fail((x) => $('#md-panel-body').html(`<p class="alert alert--danger">${esc(errorOf(x))}</p>`));
    }

    function renderPanel(it) {
      const crops = Object.entries(it.crops).map(([key, rows]) => {
        const label = key === 'free' ? 'Library sizes' : (SLOTS[key.replace(/-m$/, '')]?.label || key) + (key.endsWith('-m') ? ' (mobile)' : '');
        return `<details class="md-crops"><summary>${esc(label)} <span class="muted">${rows.length} files</span></summary><table class="table"><tbody>${rows.map((v) => `<tr><td>${v.format.toUpperCase()}</td><td>${v.width}×${v.height}</td><td class="num">${esc(v.size)}</td><td><a href="${esc(v.path)}" target="_blank" rel="noopener" aria-label="Open">${icon('external-link', 'icon icon--sm')}</a></td></tr>`).join('')}</tbody></table></details>`;
      }).join('');
      const usage = it.usage.length
        ? `<ul class="md-usage">${it.usage.map((u) => `<li>${icon('link', 'icon icon--sm')}${esc(u.label)}</li>`).join('')}</ul>`
        : '<p class="muted">Not used on the website yet.</p>';
      const folders = $('#md-folder option').slice(1).map((_, o) => `<option${o.value === it.folder ? ' selected' : ''}>${esc(o.value)}</option>`).get().join('');
      $('#md-panel-body').html(`
        <div class="md-focal" data-fx="${it.focal[0]}" data-fy="${it.focal[1]}" title="Click the main face or subject to set the focal point">
          <img src="${esc(it.large || it.thumb)}" alt="">
          <span class="md-focal__dot" style="left:${it.focal[0] * 100}%;top:${it.focal[1] * 100}%"></span>
        </div>
        <p class="md-hint">${icon('circle-dot', 'icon icon--sm')}Click the main face or subject to set the focal point.</p>
        ${it.saving ? `<p class="md-saving">${icon('zap', 'icon icon--sm')}${esc(it.saving)}</p>` : ''}
        <dl class="md-facts">
          <div><dt>File</dt><dd>${esc(it.name)}</dd></div>
          <div><dt>Original</dt><dd>${esc(it.original_mime.replace('image/', '').toUpperCase())} · ${it.width}×${it.height} · ${esc(it.original_size)}${it.low_res ? ' · <span class="pill pill--grey">Low-res</span>' : ''}</dd></div>
          <div><dt>Uploaded</dt><dd>${esc(it.created)}</dd></div>
        </dl>
        <form class="md-form" id="md-form" novalidate>
          ${fieldHtml('md-alt', 'alt_text', 'Alt text', 'alt_text', it.alt, true)}
          ${fieldHtml('md-title', 'title', 'Title', 'image_title', it.title || '', false)}
          ${fieldHtml('md-caption', 'caption', 'Caption', 'image_caption', it.caption || '', false)}
          ${fieldHtml('md-credit', 'credit', 'Credit', 'image_credit', it.credit || '', false)}
          <div class="field"><label class="field__label" for="md-folder-edit">Folder</label><div class="select"><select class="input" id="md-folder-edit" name="folder">${folders}</select>${icon('chevron-down', 'icon select__icon')}</div></div>
          <input type="hidden" name="focal_x" value="${it.focal[0]}"><input type="hidden" name="focal_y" value="${it.focal[1]}">
          <button class="btn btn--primary btn--block" type="submit">${icon('save')}Save details</button>
        </form>
        <h3 class="md-h">Used on</h3>${usage}
        <h3 class="md-h">Generated files</h3>${crops}
        <div class="md-actions">
          <button class="btn btn--secondary btn--sm" type="button" data-md-replace>${icon('refresh-cw')}Replace file</button>
          <a class="btn btn--secondary btn--sm" href="${esc(it.original)}">${icon('download')}Download original</a>
          <button class="btn btn--ghost btn--sm md-del" type="button" data-md-delete ${it.usage.length ? 'disabled title="Used on the website — remove it from those places first"' : ''}>${icon('trash-2')}Delete</button>
          <input type="file" id="md-replace-file" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" hidden>
        </div>`);
      $('#md-panel-body [data-counter]').trigger('input');

      $('#md-panel-body .md-focal').on('click', function (e) {
        const r = this.getBoundingClientRect();
        const fx = Math.min(1, Math.max(0, (e.clientX - r.left) / r.width)).toFixed(3);
        const fy = Math.min(1, Math.max(0, (e.clientY - r.top) / r.height)).toFixed(3);
        $(this).find('.md-focal__dot').css({ left: fx * 100 + '%', top: fy * 100 + '%' });
        $('#md-form [name=focal_x]').val(fx); $('#md-form [name=focal_y]').val(fy);
      });
      $('#md-form').on('submit', function (e) {
        e.preventDefault();
        const $b = $(this).find('[type=submit]').prop('disabled', true);
        post(`${BASE}/${it.id}`, $(this).serialize())
          .done((r) => { toast('success', 'Details saved.'); state.items[it.id] = r.item; $grid.find(`[data-id="${it.id}"]`).replaceWith(tile(r.item, false)); })
          .fail((x) => toast('error', errorOf(x)))
          .always(() => $b.prop('disabled', false));
      });
      $('[data-md-replace]').on('click', () => $('#md-replace-file').trigger('click'));
      $('#md-replace-file').on('change', function () {
        const f = this.files[0]; if (!f) return;
        const fd = new FormData(); fd.append('file', f);
        toast('info', 'Replacing and re-making every size…');
        $.ajax({ url: `${BASE}/${it.id}/replace`, method: 'POST', data: fd, processData: false, contentType: false, dataType: 'json', headers: { 'X-CSRF-Token': CSRF } })
          .done(() => { toast('success', 'File replaced. All crops were re-made.'); openPanel(it.id); load(); })
          .fail((x) => toast('error', errorOf(x)));
      });
      $('[data-md-delete]').on('click', function () {
        const $b = $(this);
        if (!$b.hasClass('is-confirm')) { $b.addClass('is-confirm btn--danger').html(icon('trash-2') + 'Click again to delete for good'); setTimeout(() => $b.removeClass('is-confirm btn--danger').html(icon('trash-2') + 'Delete'), 4000); return; }
        post(`${BASE}/${it.id}/delete`, {})
          .done(() => { toast('success', 'Image deleted.'); closePanel(); load(); })
          .fail((x) => toast('error', errorOf(x)));
      });
    }

    /* Regenerate all variants in chunks of 10 */
    $('#md-regen').on('click', function () {
      const $b = $(this).prop('disabled', true);
      const step = (after) => post(BASE + '/regenerate', { after }).done((r) => {
        $b.html(`${icon('loader-circle', 'icon spin')}${r.done} / ${r.total}`);
        r.errors.forEach((er) => toast('error', er));
        if (r.next) step(r.next);
        else { $b.prop('disabled', false).html(icon('refresh-cw') + 'Regenerate variants'); toast('success', `All ${r.total} images re-made.`); load(); }
      }).fail((x) => { toast('error', errorOf(x)); $b.prop('disabled', false).html(icon('refresh-cw') + 'Regenerate variants'); });
      step(0);
    });
  }

  /* ================================================================ PICKER + CROP */
  const picker = document.getElementById('md-picker');
  const cropDlg = document.getElementById('md-crop');
  let ctx = null; // { slotId, slot, onDone }

  $('[data-mdm-close]').on('click', function () { this.closest('dialog').close(); });
  $('dialog.mdm').on('click', function (e) { if (e.target === this) this.close(); });

  function pick(opts) {
    ctx = { slotId: opts.slot, slot: SLOTS[opts.slot], onDone: opts.onDone };
    const s = ctx.slot;
    $('#md-picker-sub').html(`${esc(s.label)} · ratio ${ratioText(s.ratio)} · at least ${s.min[0]}×${s.min[1]} px. Images that are too small are greyed out.`);
    $('#md-picker-q').val('');
    loadPicker();
    picker.showModal();
  }
  let pTimer = 0;
  function loadPicker() {
    $('#md-picker-grid').html(skeletons(8));
    $.getJSON(BASE + '/list', { q: $('#md-picker-q').val(), slot: ctx.slotId }).done((r) => {
      const fit = r.items.filter((i) => i.fits), small = r.items.filter((i) => !i.fits);
      $('#md-picker-grid').html([...fit, ...small].map((it) => tile(it, true)).join('') ||
        `<div class="empty md-empty"><div class="empty__icon">${icon('image')}</div><h3>No images yet</h3><p class="muted">Upload one with the button above.</p></div>`);
      $('#md-picker-grid').data('items', Object.fromEntries(r.items.map((i) => [i.id, i])));
    });
  }
  $('#md-picker-q').on('input', () => { clearTimeout(pTimer); pTimer = setTimeout(loadPicker, 250); });
  $('#md-picker-grid').on('click', '.md-tile', function () {
    const it = $('#md-picker-grid').data('items')[$(this).data('id')];
    if (!it.fits) { toast('warning', it.why); return; }
    picker.close();
    openCrop(it);
  });
  $('#md-picker-upload').on('click', () => $('#md-picker-file').trigger('click'));
  $('#md-picker-file').on('change', async function () {
    const f = this.files[0]; this.value = '';
    if (!f) return;
    const problem = await precheck(f, ctx.slot);
    if (problem) { toast('error', problem); return; }
    const $b = $('#md-picker-upload').prop('disabled', true).html(icon('loader-circle', 'icon spin') + 'Uploading…');
    upload(f, { slotId: ctx.slotId })
      .done((r) => { picker.close(); openCrop(r.item); })
      .fail((x) => toast('error', errorOf(x)))
      .always(() => $b.prop('disabled', false).html(icon('upload') + 'Upload new'));
  });

  /* ---------------- crop */
  let cropper = null, cur = null, focalMode = false;
  const boxes = { desktop: null, mobile: null };
  let tab = 'desktop', focal = [0.5, 0.5];

  const tabRatio = () => {
    const r = tab === 'mobile' ? ctx.slot.mobile.ratio : ctx.slot.ratio;
    return r ? r[0] / r[1] : NaN;
  };
  const tabMin = () => (tab === 'mobile' ? ctx.slot.mobile.min : ctx.slot.min);

  function autoBox(ratio) { // largest box of the ratio centred on the focal point, as fractions
    const W = cur.width, H = cur.height;
    if (!ratio || Number.isNaN(ratio)) return { x: 0, y: 0, w: 1, h: 1 };
    let w = W, h = W / ratio;
    if (h > H) { h = H; w = H * ratio; }
    const x = Math.max(0, Math.min(W - w, focal[0] * W - w / 2)), y = Math.max(0, Math.min(H - h, focal[1] * H - h / 2));
    return { x: x / W, y: y / H, w: w / W, h: h / H };
  }
  const toData = (b, img) => ({ x: b.x * img.naturalWidth, y: b.y * img.naturalHeight, width: b.w * img.naturalWidth, height: b.h * img.naturalHeight });
  function readBox() {
    const img = document.getElementById('md-crop-img');
    const d = cropper.getData();
    return { x: d.x / img.naturalWidth, y: d.y / img.naturalHeight, w: d.width / img.naturalWidth, h: d.height / img.naturalHeight };
  }

  function openCrop(it) {
    cur = it;
    focal = it.focal.slice();
    boxes.desktop = autoBox(ctx.slot.ratio ? ctx.slot.ratio[0] / ctx.slot.ratio[1] : NaN);
    boxes.mobile = ctx.slot.mobile ? autoBox(ctx.slot.mobile.ratio[0] / ctx.slot.mobile.ratio[1]) : null;
    tab = 'desktop';
    const s = ctx.slot;
    $('#md-crop-sub').text(`${s.label} · ${it.name}`);
    $('#md-crop-info').html(`
      <ul class="crop__facts">
        <li><b>Ratio</b> ${ratioText(s.ratio)} (${ratioName(s.ratio)})${s.mobile ? ` · phones ${ratioText(s.mobile.ratio)}` : ''}</li>
        <li><b>Minimum</b> ${s.min[0]} × ${s.min[1]} px · <b>Recommended</b> ${s.rec[0]} × ${s.rec[1]} px</li>
        <li><b>Shown as</b> ${s.kind === 'social' ? 'JPG' : 'AVIF (WebP fallback)'}, ${s.widths.length === 1 ? 'width' : 'widths'} ${widthsText(s.widths)}</li>
        ${s.tip ? `<li class="crop__tip">${icon('info', 'icon icon--sm')}${esc(s.tip)}</li>` : ''}
        <li class="crop__tip">${icon('shield-check', 'icon icon--sm')}Keep every face inside the dashed safe zone, with space above the head.</li>
      </ul>
      <p class="crop__size" id="md-crop-size"></p>`);
    $('#md-crop-tabs').prop('hidden', !s.mobile);
    if (s.mobile) {
      $('[data-crop-tab="desktop"]').text(`Desktop ${ratioText(s.ratio)}`);
      $('[data-crop-tab="mobile"]').text(`Mobile ${ratioText(s.mobile.ratio)}`);
    }
    $('.crop__pv--m').prop('hidden', !s.mobile);
    $('.crop__pv--d').css('aspect-ratio', s.ratio ? `${s.ratio[0]} / ${s.ratio[1]}` : `${it.width} / ${it.height}`);
    if (s.mobile) $('.crop__pv--m').css('aspect-ratio', `${s.mobile.ratio[0]} / ${s.mobile.ratio[1]}`);
    $('.crop__pv').css('background-image', `url("${it.large || it.thumb}")`);
    $('#f-md-crop-alt').val(it.alt).trigger('input');
    $('#md-crop-deco').prop('checked', false);
    setTabUI();
    cropDlg.showModal();

    if (cropper) { cropper.destroy(); cropper = null; }
    const img = document.getElementById('md-crop-img');
    img.onload = () => {
      cropper = new Cropper(img, {
        viewMode: 1, aspectRatio: tabRatio(), autoCropArea: 1, background: false, guides: true, center: true,
        zoomOnWheel: false, toggleDragModeOnDblclick: false, responsive: true, restore: false,
        ready() {
          cropper.setData(toData(boxes.desktop, img));
          const $box = $(cropDlg).find('.cropper-crop-box');
          $box.append('<span class="crop__safe" aria-hidden="true"></span>');
          $(cropDlg).find('.cropper-container').append('<span class="crop__focal" aria-hidden="true"></span>');
          drawFocal(); check();
        },
        crop() { if (cropper && cropper.ready) { boxes[tab] = readBox(); check(); } },
      });
    };
    img.src = it.large || it.thumb;
  }

  function setTabUI() {
    $('.crop__tab').each(function () { const on = this.dataset.cropTab === tab; $(this).toggleClass('is-on', on).attr('aria-selected', String(on)); });
  }
  $('[data-crop-tab]').on('click', function () {
    if (!cropper || this.dataset.cropTab === tab) return;
    boxes[tab] = readBox();
    tab = this.dataset.cropTab;
    setTabUI();
    cropper.setAspectRatio(tabRatio());
    cropper.setData(toData(boxes[tab], document.getElementById('md-crop-img')));
    check();
  });

  function drawFocal() {
    if (!cropper) return;
    const c = cropper.getCanvasData();
    $(cropDlg).find('.crop__focal').css({ left: c.left + focal[0] * c.width, top: c.top + focal[1] * c.height });
  }

  /* Live checks: minimum size and the face-safe rule (PLAN 22.2.2) */
  function check() {
    if (!cropper || !cur) return;
    drawFocal();
    const b = boxes[tab] || readBox();
    const pw = Math.round(b.w * cur.width), ph = Math.round(b.h * cur.height);
    const [mw, mh] = tabMin();
    const okSize = pw >= mw && ph >= mh;
    $('#md-crop-size').html(`This crop: <b>${pw} × ${ph} px</b> ${okSize ? `<span class="pill pill--green">Big enough</span>` : `<span class="pill pill--red">Too small — needs ${mw} × ${mh}</span>`}`);

    const warns = [];
    for (const k of ['desktop', 'mobile']) {
      const bx = boxes[k];
      if (!bx) continue;
      const rx = (focal[0] - bx.x) / bx.w, ry = (focal[1] - bx.y) / bx.h;
      if (rx < 0.08 || rx > 0.92 || ry < 0.08 || ry > 0.92) warns.push(k);
    }
    const $w = $('#md-crop-warn');
    if (warns.length) $w.prop('hidden', false).find('span').text(`A face may be cut off${ctx.slot.mobile ? ` (${warns.join(' and ')} crop)` : ''} — move the crop or choose another image.`);
    else $w.prop('hidden', true);

    // Static previews from the saved boxes (CSS background, no canvas work)
    const pv = (sel, bx) => {
      if (!bx) return;
      const sx = bx.w >= 1 ? 0 : (bx.x / (1 - bx.w)) * 100, sy = bx.h >= 1 ? 0 : (bx.y / (1 - bx.h)) * 100;
      $(sel).css({ 'background-size': `${100 / bx.w}% ${100 / bx.h}%`, 'background-position': `${sx}% ${sy}%` });
    };
    pv('.crop__pv--d', boxes.desktop); pv('.crop__pv--m', boxes.mobile);
    $('#md-crop-save').prop('disabled', !okSize || (ctx.slot.mobile && !sizeOk('mobile')) || !sizeOk('desktop'));
  }
  function sizeOk(k) {
    const bx = boxes[k];
    if (!bx) return true;
    const m = k === 'mobile' ? ctx.slot.mobile.min : ctx.slot.min;
    return Math.round(bx.w * cur.width) >= m[0] && Math.round(bx.h * cur.height) >= m[1];
  }

  $('#md-crop-zoom').on('input', function () {
    if (!cropper) return;
    const img = cropper.getImageData();
    const base = cropper.getContainerData().width / img.naturalWidth;
    cropper.zoomTo(base * (1 + this.value / 40));
  });
  $('[data-crop]').on('click', function () {
    if (!cropper) return;
    const img = document.getElementById('md-crop-img');
    const a = this.dataset.crop;
    if (a === 'fill') { cropper.reset(); cropper.setData(toData(autoBox(tabRatio()), img)); $('#md-crop-zoom').val(0); }
    if (a === 'center') { const b = readBox(); b.x = (1 - b.w) / 2; b.y = (1 - b.h) / 2; cropper.setData(toData(b, img)); }
    if (a === 'focal') {
      focalMode = !focalMode;
      $(this).toggleClass('is-on', focalMode).attr('aria-pressed', String(focalMode));
      $(cropDlg).toggleClass('is-focal', focalMode);
      if (focalMode) toast('info', 'Click the main face or subject in the image.');
    }
  });
  $(cropDlg).on('click', '.cropper-container', function (e) {
    if (!focalMode || !cropper) return;
    const c = cropper.getCanvasData(), r = this.getBoundingClientRect();
    focal = [Math.min(1, Math.max(0, (e.clientX - r.left - c.left) / c.width)), Math.min(1, Math.max(0, (e.clientY - r.top - c.top) / c.height))];
    focalMode = false;
    $('[data-crop="focal"]').removeClass('is-on').attr('aria-pressed', 'false');
    $(cropDlg).removeClass('is-focal');
    check();
  });

  $('[data-mdm-back]').on('click', () => { cropDlg.close(); picker.showModal(); });

  $('#md-crop-save').on('click', function () {
    const alt = $('#f-md-crop-alt').val().trim(), deco = $('#md-crop-deco').is(':checked');
    if (!alt && !deco) { toast('warning', 'Please describe the image (alt text) or tick “Decorative”.'); $('#f-md-crop-alt').trigger('focus'); return; }
    boxes[tab] = readBox();
    const $b = $(this).prop('disabled', true).html(icon('loader-circle', 'icon spin') + 'Making AVIF + WebP sizes…');
    post(`${BASE}/${cur.id}/crop`, {
      slot: ctx.slotId, box: JSON.stringify(boxes.desktop), mobile_box: boxes.mobile ? JSON.stringify(boxes.mobile) : '',
      focal_x: focal[0].toFixed(3), focal_y: focal[1].toFixed(3), alt_text: alt, decorative: deco ? 1 : 0,
    }).done((r) => {
      cropDlg.close();
      toast('success', 'Image ready.');
      if (ctx.onDone) ctx.onDone({ id: r.media_id, preview: r.preview, alt, decorative: deco, item: r.item });
    }).fail((x) => toast('error', errorOf(x)))
      .always(() => $b.prop('disabled', false).html(icon('check') + 'Use this crop'));
  });
  cropDlg?.addEventListener('close', () => { if (cropper) { cropper.destroy(); cropper = null; } });

  /* ================================================================ IMAGE FIELDS */
  $(document).on('click', '[data-image-field] [data-if-choose]', function () {
    const $f = $(this).closest('[data-image-field]');
    pick({
      slot: $f.data('slot'),
      onDone(res) {
        $f.find('input[type=hidden]').val(res.id).trigger('change');
        $f.find('.if__preview').html(`<img src="${esc(res.preview)}" alt="${esc(res.alt)}">`).removeClass('is-empty');
        $f.find('[data-if-remove]').prop('hidden', false);
        $f.find('[data-if-choose]').not('.if__preview').html(icon('refresh-cw') + 'Change image');
      },
    });
  });
  $(document).on('click', '[data-image-field] [data-if-remove]', function () {
    const $f = $(this).closest('[data-image-field]');
    $f.find('input[type=hidden]').val('').trigger('change');
    $f.find('.if__preview').addClass('is-empty').html(icon('image'));
    $(this).prop('hidden', true);
    $f.find('[data-if-choose]').not('.if__preview').html(icon('image') + 'Choose image');
  });

  window.AbgMedia = { pick };
})(jQuery);
