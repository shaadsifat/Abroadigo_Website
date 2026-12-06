/* Admin → Home Slider: drawer editor, drag-to-reorder, two-click delete, live preview strip. */
(($) => {
  'use strict';
  const CSRF = $('meta[name="csrf-token"]').attr('content');
  const BASE = ($('meta[name="admin-base"]').attr('content') || '/admin') + '/slider';
  const SPRITE = (document.querySelector('use[href*="sprite"]')?.getAttribute('href') || '/assets/icons/sprite.svg').split('#')[0];
  const icon = (n) => `<svg class="icon" aria-hidden="true" focusable="false"><use href="${SPRITE}#i-${n}"></use></svg>`;
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const toast = (t, m) => window.AdmToast?.show(t, m);
  const post = (url, data) => $.ajax({ url, method: 'POST', data, dataType: 'json', headers: { 'X-CSRF-Token': CSRF } });
  let slides = [];
  try { slides = JSON.parse($('#sl-data').text() || '[]'); } catch { slides = []; }

  const $panel = $('#sl-panel'), $bd = $('#sl-backdrop'), $form = $('#sl-form');
  let opener = null;

  function setImage($wrap, id, src) {
    const $f = $wrap.find('[data-image-field]');
    $f.find('input[type=hidden]').val(id || '');
    $f.find('.if__preview').toggleClass('is-empty', !src).html(src ? `<img src="${esc(src)}" alt="">` : icon('image'));
    $f.find('[data-if-remove]').prop('hidden', !id);
    $f.find('[data-if-choose]').html(id ? `${icon('refresh-cw')}Change image` : `${icon('image')}Choose image`);
  }
  function clearErrors() {
    $form.find('[data-js-err]').remove();
    $form.find('.has-error').removeClass('has-error');
  }
  function showErrors(errs) {
    clearErrors();
    let first = null;
    Object.entries(errs || {}).forEach(([k, msg]) => {
      const $w = $form.find(`[data-err-for="${k}"]`);
      const $field = $w.hasClass('field') ? $w : $w.find('.field').first();
      $field.addClass('has-error').append(`<p class="field__error" data-js-err>${icon('circle-alert')}${esc(msg)}</p>`);
      first ??= $field[0];
    });
    first?.scrollIntoView({ block: 'center', behavior: 'smooth' });
  }

  function open(id, btn) {
    opener = btn || document.activeElement;
    const s = slides.find((x) => x.id === id) || { id: 0, desktop: 0, mobile: 0, thumb: '', mthumb: '', alt: '', link: null, starts: '', ends: '', visible: true };
    clearErrors();
    $('#sl-panel-title').text(s.id ? `Edit slide ${slides.indexOf(s) + 1}` : 'New slide');
    $form.find('[name=id]').val(s.id || '');
    setImage($form.find('[data-err-for="desktop_media_id"]'), s.desktop, s.thumb);
    setImage($form.find('[data-err-for="mobile_media_id"]'), s.mobile, s.mthumb);
    $form.find('[name=alt_text]').val(s.alt).trigger('input');
    window.AbgLink.set($form.find('[data-linkf]'), s.link);
    $form.find('[name=starts_at]').val(s.starts);
    $form.find('[name=ends_at]').val(s.ends);
    $form.find('[name=is_visible]').prop('checked', s.visible);
    $form.find('[data-sl-delete]').prop('hidden', !s.id).removeClass('is-armed').find('span').text('Delete');
    $panel.prop('hidden', false); $bd.prop('hidden', false);
    $('body').addClass('has-panel');
    setTimeout(() => $panel.find('[data-if-choose]').first().trigger('focus'), 40);
  }
  function close() {
    $panel.prop('hidden', true); $bd.prop('hidden', true);
    $('body').removeClass('has-panel');
    opener?.focus?.();
  }
  $(document).on('click', '[data-sl-new]', function () { open(0, this); });
  $(document).on('click', '[data-sl-edit]', function () { open(+$(this).data('sl-edit'), this); });
  $(document).on('click', '[data-sl-close]', close);
  $bd.on('click', close);
  $(document).on('keydown', (e) => {
    if (e.key === 'Escape' && !$panel.prop('hidden') && !document.querySelector('dialog[open]')) close();
  });

  $form.on('input change', 'input, textarea, select', function () {
    const $w = $(this).closest('[data-err-for]');
    $w.find('[data-js-err]').remove();
    $w.find('.has-error').addBack('.has-error').removeClass('has-error');
  });

  $form.on('submit', function (e) {
    e.preventDefault();
    $form.find('[name=link]').val(JSON.stringify(window.AbgLink.read($form.find('[data-linkf]'))));
    const $btn = $form.find('[type=submit]').prop('disabled', true);
    post(`${BASE}/save`, $form.serialize())
      .done(() => location.reload())
      .fail((x) => {
        const j = x.responseJSON || {};
        showErrors(j.errors);
        toast('error', j.message || 'Could not save the slide.');
        $btn.prop('disabled', false);
      });
  });

  // Two-click delete (no browser confirm dialogs).
  $form.on('click', '[data-sl-delete]', function () {
    const $b = $(this);
    if (!$b.hasClass('is-armed')) {
      $b.addClass('is-armed').find('span').text('Click again to delete');
      setTimeout(() => $b.removeClass('is-armed').find('span').text('Delete'), 4000);
      return;
    }
    post(`${BASE}/${$form.find('[name=id]').val()}/delete`, {}).done(() => location.reload())
      .fail(() => toast('error', 'Could not delete the slide.'));
  });

  // Drag to reorder.
  const row = document.getElementById('sl-row');
  if (row && window.Sortable) {
    Sortable.create(row, {
      animation: 180, draggable: '.sl-tile', filter: '.sl-add', ghostClass: 'is-ghost',
      onEnd() {
        const ids = $(row).children('.sl-tile').map(function () { return $(this).data('id'); }).get();
        $(row).find('[data-sl-n]').each(function (i) { $(this).text(i + 1); });
        slides.sort((a, b) => ids.indexOf(a.id) - ids.indexOf(b.id));
        post(`${BASE}/reorder`, { ids }).done(() => toast('success', 'New order saved.')).fail(() => toast('error', 'Could not save the order.'));
      },
    });
  }

  // Live preview strip: cycle through the live slides.
  const $pv = $('[data-sl-pv]');
  if ($pv.length) {
    const $dots = $('[data-sl-pvdots] button');
    const n = $dots.length;
    let cur = 0, t = null;
    const show = (i) => {
      cur = (i + n) % n;
      $pv.find('.sl-pv__screen').each(function () { $(this).children('img').removeClass('is-on').eq(cur).addClass('is-on'); });
      $dots.removeAttr('aria-current').eq(cur).attr('aria-current', 'true');
    };
    const run = () => { clearInterval(t); if (n > 1 && !matchMedia('(prefers-reduced-motion: reduce)').matches) t = setInterval(() => show(cur + 1), 3500); };
    $dots.each(function (i) { $(this).on('click', () => { show(i); run(); }); });
    run();
  }
})(jQuery);
