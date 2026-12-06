/* Admin → Popups: list toggles, edit form (segmented rules, live preview, AJAX save, two-click delete). */
(($) => {
  'use strict';
  const CSRF = $('meta[name="csrf-token"]').attr('content');
  const BASE = ($('meta[name="admin-base"]').attr('content') || '/admin') + '/popups';
  const SPRITE = (document.querySelector('use[href*="sprite"]')?.getAttribute('href') || '/assets/icons/sprite.svg').split('#')[0];
  const icon = (n) => `<svg class="icon" aria-hidden="true" focusable="false"><use href="${SPRITE}#i-${n}"></use></svg>`;
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  const toast = (t, m) => window.AdmToast?.show(t, m);
  const post = (url, data) => $.ajax({ url, method: 'POST', data, dataType: 'json', headers: { 'X-CSRF-Token': CSRF } });

  // ---- List: active switches
  $(document).on('change', '[data-pop-toggle]', function () {
    const $c = $(this);
    post(`${BASE}/${$c.data('pop-toggle')}/toggle`, { on: $c.is(':checked') ? 1 : 0 })
      .done((j) => toast('success', j.message))
      .fail(() => { $c.prop('checked', !$c.is(':checked')); toast('error', 'Could not change the popup.'); });
  });

  // ---- Edit form
  const $f = $('#pop-form');
  if (!$f.length) return;
  try { window.AbgLink.set($f.find('[data-linkf]'), JSON.parse($('#pop-link-data').text() || 'null')); } catch { /* keep default */ }

  const sync = () => {
    const mode = $f.find('[name=target_mode]:checked').val();
    $f.find('[data-pop-pages]').prop('hidden', !['include', 'exclude'].includes(mode));
    const tr = $f.find('[name=trigger_type]:checked').val();
    $f.find('[data-pop-tv]').prop('hidden', tr === 'exit');
    $f.find('[data-pop-tv-unit]').text(tr === 'scroll' ? '% of the page scrolled' : 'seconds after the page opens');
    $f.find('[name=trigger_value]').attr({ min: tr === 'scroll' ? 5 : 1, max: tr === 'scroll' ? 95 : 120 });
    $f.find('[data-pop-days]').prop('hidden', $f.find('[name=frequency]:checked').val() !== 'days');
  };
  $f.on('change', '[name=target_mode], [name=trigger_type], [name=frequency]', function () {
    sync();
    if (this.name === 'trigger_type') {
      const $v = $f.find('[name=trigger_value]');
      if (this.value === 'scroll' && +$v.val() < 5) $v.val(30);
      if (this.value === 'delay' && +$v.val() > 120) $v.val(6);
    }
  });
  sync();

  // Live preview card follows the chosen image.
  $f.on('change', '[name=media_id]', () => setTimeout(() => {
    const src = $f.find('[data-image-field] .if__preview img').attr('src');
    $('[data-pop-pv]').html((src ? `<img src="${esc(src)}" alt="">` : icon('image')) + `<span class="pop-pv__x">${icon('x')}</span>`);
  }, 0));
  // A field's error disappears as soon as it is edited.
  $f.on('input change', 'input, textarea, select', function () {
    const $w = $(this).closest('[data-err-for]');
    $w.find('[data-js-err]').remove();
    $w.find('.has-error').addBack('.has-error').removeClass('has-error');
  });

  const showErrors = (errs) => {
    $f.find('[data-js-err]').remove();
    $f.find('.has-error').removeClass('has-error');
    let first = null;
    Object.entries(errs || {}).forEach(([k, msg]) => {
      const $w = $f.find(`[data-err-for="${k}"]`);
      const $field = $w.hasClass('field') ? $w : $w.find('.field').first();
      $field.addClass('has-error').append(`<p class="field__error" data-js-err>${icon('circle-alert')}${esc(msg)}</p>`);
      first ??= $field[0];
    });
    first?.scrollIntoView({ block: 'center', behavior: 'smooth' });
  };

  $f.on('submit', (e) => {
    e.preventDefault();
    $f.find('[name=link]').val(JSON.stringify(window.AbgLink.read($f.find('[data-linkf]'))));
    const $btns = $('[type=submit][form=pop-form], #pop-form [type=submit]').prop('disabled', true);
    post(`${BASE}/save`, $f.serialize())
      .done((j) => { location.href = j.redirect; })
      .fail((x) => {
        const j = x.responseJSON || {};
        showErrors(j.errors);
        toast('error', j.message || 'Could not save the popup.');
        $btns.prop('disabled', false);
      });
  });

  // Two-click delete.
  $(document).on('click', '[data-pop-delete]', function (e) {
    const $b = $(this);
    if ($b.hasClass('is-armed')) return; // second click submits #pop-del
    e.preventDefault();
    $b.addClass('is-armed').find('span').text('Click again to delete');
    setTimeout(() => $b.removeClass('is-armed').find('span').text('Delete popup'), 4000);
  });
})(jQuery);
