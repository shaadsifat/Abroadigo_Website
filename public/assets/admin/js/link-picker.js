/* Shared link picker (PLAN 10.4) for screens outside the page editor: Home Slider, Popups.
   Options come from <template id="pe-link-options">. window.AbgLink.set($lf, link) / .read($lf). */
(($) => {
  'use strict';
  const tpl = () => $('#pe-link-options').html() || '<option value="none">No link</option>';
  const targetOf = (l) => {
    if (!l || !l.type || l.type === 'none') return 'none';
    if (l.type === 'page') return `page:${l.page}`;
    if (l.type === 'path') return `path:${l.path}`;
    return l.type; // url | wa
  };
  function sync($lf) {
    const t = $lf.find('[data-l="target"]').val() || 'none';
    const kind = t.includes(':') ? t.split(':')[0] : t;
    $lf.find('[data-l-for]').each(function () { $(this).prop('hidden', !$(this).attr('data-l-for').split(' ').includes(kind)); });
  }
  function set($lf, l) {
    const $s = $lf.find('[data-l="target"]');
    if (!$s.data('filled')) $s.html(tpl()).data('filled', 1);
    const v = targetOf(l);
    $s.find('option[data-missing]').remove();
    if (!$s.find(`option[value="${CSS.escape(v)}"]`).length) $s.append($('<option data-missing>').val(v).text('(missing — choose again)'));
    $s.val(v);
    $lf.find('[data-l="url"]').val(l?.url || '');
    $lf.find('[data-l="text"]').val(l?.text || '');
    $lf.find('[data-l="new_tab"]').prop('checked', !!l?.new_tab);
    sync($lf);
  }
  function read($lf) {
    const t = $lf.find('[data-l="target"]').val() || 'none';
    const l = { type: 'none', page: null, path: '', url: '', text: '', new_tab: $lf.find('[data-l="new_tab"]').is(':checked') };
    if (t === 'wa') { l.type = 'wa'; l.text = $lf.find('[data-l="text"]').val().trim(); l.new_tab = true; }
    else if (t === 'url') { l.type = 'url'; l.url = $lf.find('[data-l="url"]').val().trim(); }
    else if (t.startsWith('page:')) { l.type = 'page'; l.page = parseInt(t.slice(5), 10) || null; }
    else if (t.startsWith('path:')) { l.type = 'path'; l.path = t.slice(5); }
    else l.new_tab = false;
    return l;
  }
  $(document).on('change', '[data-linkf] [data-l="target"]', function () {
    const $lf = $(this).closest('[data-linkf]');
    sync($lf);
    if ($(this).val() === 'url') $lf.find('[data-l="url"]').trigger('focus');
  });
  window.AbgLink = { set, read };
})(jQuery);
