/* Settings "links" lists: add, remove, move up/down; inputs are renumbered so the saved order = the order shown. */
$(function () {
  $('[data-ll]').each(function () {
    const $w = $(this), base = $w.data('llBase'), max = +$w.data('llMax') || 10, $list = $w.find('[data-ll-list]');
    const tpl = $w.find('template[data-ll-tpl]')[0];
    const sync = () => {
      const $rows = $list.children('[data-ll-row]');
      $rows.each(function (i) {
        $(this).find('[name]').each(function () { this.name = this.name.replace(new RegExp('^' + base + '\\[[^\\]]+\\]'), base + '[' + i + ']'); });
        $(this).find('[data-ll-up]').prop('disabled', i === 0);
        $(this).find('[data-ll-down]').prop('disabled', i === $rows.length - 1);
      });
      $w.find('[data-ll-count]').text($rows.length + ' / ' + max);
      $w.find('[data-ll-empty]').prop('hidden', $rows.length > 0);
      $w.find('[data-ll-add]').prop('disabled', $rows.length >= max);
    };
    const dirty = () => $w.closest('form').trigger('change');
    $w.on('click', '[data-ll-add]', () => {
      if ($list.children().length >= max) return;
      const $r = $(tpl.content.cloneNode(true)).children().first();
      $list.append($r); sync(); dirty(); $r.find('input, select').first().trigger('focus');
    });
    $w.on('click', '[data-ll-del]', function () { $(this).closest('[data-ll-row]').remove(); sync(); dirty(); });
    $w.on('click', '[data-ll-up]', function () { const $r = $(this).closest('[data-ll-row]'); $r.prev().before($r); sync(); dirty(); $(this).trigger('focus'); });
    $w.on('click', '[data-ll-down]', function () { const $r = $(this).closest('[data-ll-row]'); $r.next().after($r); sync(); dirty(); $(this).trigger('focus'); });
    sync();
  });
});
