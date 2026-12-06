/* Pages list: instant search, "New page" dialog with slug autofill, delete confirmation. */
(function ($) {
  'use strict';
  $('#pg-q').on('input', function () {
    const q = $(this).val().trim().toLowerCase();
    let shown = 0;
    $('#pg-table tbody tr').each(function () { const hit = !q || $(this).data('search').includes(q); $(this).prop('hidden', !hit); shown += hit ? 1 : 0; });
    $('#pg-empty').prop('hidden', shown > 0);
  });
  $(document).on('click', '[data-dialog-open]', function () { const d = document.getElementById($(this).data('dialog-open')); d.showModal(); setTimeout(() => $(d).find('input:not([type=hidden])').first().trigger('focus'), 30); });
  $(document).on('click', '[data-dialog-close]', function () { this.closest('dialog').close(); });
  $('dialog.mdm').on('click', function (e) { if (e.target === this) this.close(); });
  let touched = false;
  $('#f-slug').on('input', () => { touched = true; });
  $('#f-title').on('input', function () {
    if (touched) return;
    $('#f-slug').val($(this).val().toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 60));
  });
  $(document).on('submit', 'form[data-confirm]', function (e) { if (!window.confirm($(this).data('confirm'))) e.preventDefault(); });
})(jQuery);
