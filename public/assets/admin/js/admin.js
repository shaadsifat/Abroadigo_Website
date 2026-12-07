/* Abroadigo Admin — shell behaviour (jQuery is allowed in the admin only — PLAN 0.8).
   Toasts · sidebar & rail · menus · help drawer · Ctrl+K palette · (i) tooltips ·
   live counters · unsaved-changes guard · Ctrl+S · loading buttons · password tools */
(function ($) {
  'use strict';

  var $doc = $(document);
  var $html = $(document.documentElement);
  var store = {
    get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) { /* private mode */ } }
  };
  var ICONS = { success: 'circle-check', error: 'circle-alert', warning: 'triangle-alert', info: 'info' };
  var spriteUrl = (function () {
    var use = document.querySelector('use[href*="sprite"]');
    return use ? use.getAttribute('href').split('#')[0] : '/assets/icons/sprite.svg';
  })();
  function svg(name) {
    return '<svg class="icon" aria-hidden="true" focusable="false"><use href="' + spriteUrl + '#i-' + name + '"></use></svg>';
  }

  /* ---------------------------------------------------------------- Toasts */
  var Toast = {
    show: function (type, message, ms) {
      type = ICONS[type] ? type : 'info';
      ms = ms || 4000;
      var $t = $('<div class="toast toast--' + type + '" role="' + (type === 'error' ? 'alert' : 'status') + '">' +
        '<span class="toast__icon">' + svg(ICONS[type]) + '</span>' +
        '<p class="toast__text"></p>' +
        '<button class="toast__close" type="button" aria-label="Dismiss">' + svg('x') + '</button>' +
        '<span class="toast__bar" style="animation-duration:' + ms + 'ms"></span></div>');
      $t.find('.toast__text').text(message);
      $('#adm-toasts').append($t);
      var remaining = ms, started = Date.now(), timer;
      function close() {
        clearTimeout(timer);
        $t.addClass('is-leaving');
        setTimeout(function () { $t.remove(); }, 250);
      }
      function start() { started = Date.now(); timer = setTimeout(close, remaining); }
      $t.on('mouseenter', function () { clearTimeout(timer); remaining -= Date.now() - started; })
        .on('mouseleave', start)
        .on('click', '.toast__close', close);
      start();
    }
  };
  window.AdmToast = Toast;

  $(function () {
    var flashes = [];
    try { flashes = JSON.parse($('#adm-flashes').text() || '[]'); } catch (e) { /* ignore */ }
    flashes.forEach(function (f, i) { setTimeout(function () { Toast.show(f.type, f.message); }, 120 + i * 140); });
  });

  /* ---------------------------------------------------------------- Sidebar */
  var $side = $('#adm-side'), $sideBackdrop = $('.adm-backdrop');
  var lastFocus = null;
  function openSide() {
    lastFocus = document.activeElement;
    $side.addClass('is-open');
    $sideBackdrop.prop('hidden', false);
    requestAnimationFrame(function () { $sideBackdrop.addClass('is-open'); });
    $('[data-open-side]').attr('aria-expanded', 'true');
    $('body').css('overflow', 'hidden');
    setTimeout(function () { $side.find('.adm-nav__link.is-active, .adm-nav__link').first().trigger('focus'); }, 50);
  }
  function closeSide() {
    if (!$side.hasClass('is-open')) { return; }
    $side.removeClass('is-open');
    $sideBackdrop.removeClass('is-open');
    setTimeout(function () { $sideBackdrop.prop('hidden', true); }, 200);
    $('[data-open-side]').attr('aria-expanded', 'false');
    $('body').css('overflow', '');
    if (lastFocus) { lastFocus.focus(); }
  }
  $doc.on('click', '[data-open-side]', openSide);
  $doc.on('click', '[data-close-side]', closeSide);

  // Rail (collapsed sidebar) — remembered per browser
  function syncRail() {
    var on = $html.hasClass('is-rail');
    $('[data-toggle-rail]').attr({ 'aria-pressed': String(on), 'aria-label': on ? 'Expand sidebar' : 'Collapse sidebar' })
      .find('.adm-nav__label').text(on ? 'Expand' : 'Collapse');
  }
  $doc.on('click', '[data-toggle-rail]', function () {
    $html.toggleClass('is-rail');
    store.set('adm.rail', $html.hasClass('is-rail') ? '1' : '0');
    syncRail();
  });
  $(syncRail);

  /* ---------------------------------------------------------------- Menus */
  $doc.on('click', '[data-menu-btn]', function (e) {
    e.stopPropagation();
    var $btn = $(this), $panel = $btn.siblings('.adm-menu__panel'), open = $panel.prop('hidden');
    closeMenus();
    if (open) {
      $panel.prop('hidden', false);
      $btn.attr('aria-expanded', 'true');
    }
  });
  function closeMenus() {
    $('.adm-menu__panel').prop('hidden', true);
    $('[data-menu-btn]').attr('aria-expanded', 'false');
  }
  $doc.on('click', function (e) {
    if (!$(e.target).closest('[data-menu]').length) { closeMenus(); }
    if (!$(e.target).closest('[data-tip-wrap]').length) { closeTips(); }
  });

  /* ---------------------------------------------------------------- Help drawer */
  var $help = $('#adm-help'), $helpBackdrop = $('.adm-drawer-backdrop'), helpTrigger = null;
  function openHelp() {
    helpTrigger = document.activeElement;
    $help.addClass('is-open').attr('aria-hidden', 'false');
    $helpBackdrop.prop('hidden', false);
    requestAnimationFrame(function () { $helpBackdrop.addClass('is-open'); });
    setTimeout(function () { $help.trigger('focus'); }, 60);
  }
  function closeHelp() {
    if (!$help.hasClass('is-open')) { return; }
    $help.removeClass('is-open').attr('aria-hidden', 'true');
    $helpBackdrop.removeClass('is-open');
    setTimeout(function () { $helpBackdrop.prop('hidden', true); }, 200);
    if (helpTrigger) { helpTrigger.focus(); }
  }
  $doc.on('click', '[data-open-help]', openHelp);
  $doc.on('click', '[data-close-help]', closeHelp);
  // Keep focus inside an open drawer
  $doc.on('keydown', function (e) {
    var $trap = $help.hasClass('is-open') ? $help : ($side.hasClass('is-open') ? $side : null);
    if (!$trap || e.key !== 'Tab') { return; }
    var $f = $trap.find('a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])').filter(':visible');
    if (!$f.length) { return; }
    var first = $f[0], last = $f[$f.length - 1];
    if (e.shiftKey && (document.activeElement === first || document.activeElement === $trap[0])) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  });

  /* ---------------------------------------------------------------- Command palette (Ctrl/Cmd+K) */
  var $pal = $('#adm-palette'), $palInput = $pal.find('[data-palette-input]'), $palList = $pal.find('[data-palette-list]');
  var palItems = [], palIndex = 0, palTrigger = null;
  try { palItems = JSON.parse($('#adm-palette-data').text() || '[]'); } catch (e) { /* ignore */ }
  function renderPalette() {
    var q = $.trim($palInput.val()).toLowerCase();
    var hits = palItems.filter(function (it) { return !q || (it.label + ' ' + it.group).toLowerCase().indexOf(q) !== -1; });
    palIndex = Math.min(palIndex, Math.max(hits.length - 1, 0));
    $palList.empty();
    hits.forEach(function (it, i) {
      var $a = $('<a role="option"></a>').attr('href', it.url).toggleClass('is-selected', i === palIndex).attr('aria-selected', String(i === palIndex));
      $a.html(svg(it.icon) + '<span></span><small></small>');
      $a.find('span').text(it.label);
      $a.find('small').text(it.group || '');
      $palList.append($('<li></li>').append($a));
    });
    $pal.find('.adm-palette__empty').prop('hidden', hits.length > 0);
  }
  function openPalette() {
    if (!$pal.length) { return; }
    palTrigger = document.activeElement;
    palIndex = 0;
    $palInput.val('');
    renderPalette();
    $pal.prop('hidden', false);
    setTimeout(function () { $palInput.trigger('focus'); }, 10);
  }
  function closePalette() {
    if ($pal.prop('hidden')) { return; }
    $pal.prop('hidden', true);
    if (palTrigger) { palTrigger.focus(); }
  }
  $doc.on('click', '[data-open-palette]', openPalette);
  $pal.on('click', function (e) { if (e.target === this) { closePalette(); } });
  $palInput.on('input', function () { palIndex = 0; renderPalette(); });
  $palInput.on('keydown', function (e) {
    var $opts = $palList.find('a');
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      palIndex = (palIndex + (e.key === 'ArrowDown' ? 1 : -1) + $opts.length) % Math.max($opts.length, 1);
      $opts.removeClass('is-selected').attr('aria-selected', 'false').eq(palIndex).addClass('is-selected').attr('aria-selected', 'true')[0].scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'Enter' && $opts.length) {
      e.preventDefault();
      window.location.href = $opts.eq(palIndex).attr('href');
    }
  });

  /* ---------------------------------------------------------------- Global keys */
  $doc.on('keydown', function (e) {
    var mod = e.ctrlKey || e.metaKey;
    if (mod && (e.key === 'k' || e.key === 'K')) { e.preventDefault(); $pal.prop('hidden') ? openPalette() : closePalette(); return; }
    if (mod && (e.key === 's' || e.key === 'S')) {
      var $form = $('form[data-save-shortcut]').first();
      if ($form.length) { e.preventDefault(); $form.trigger('submit'); }
      return;
    }
    if (e.key === 'Escape') { closePalette(); closeHelp(); closeSide(); closeMenus(); closeTips(); }
  });

  /* ---------------------------------------------------------------- (i) tooltips (PLAN 11.1) */
  function closeTips() {
    $('[data-tip-wrap].is-open').removeClass('is-open').find('.tip__btn').attr('aria-expanded', 'false');
  }
  function openTip($wrap) {
    closeTips();
    $wrap.addClass('is-open').find('.tip__btn').attr('aria-expanded', 'true');
    // Keep the bubble on screen: measure once, then shift.
    var bubble = $wrap.find('.tip__bubble')[0], btn = $wrap.find('.tip__btn')[0];
    bubble.style.removeProperty('--shift-x');
    bubble.style.removeProperty('--arrow-x');
    requestAnimationFrame(function () {
      var r = bubble.getBoundingClientRect(), b = btn.getBoundingClientRect(), pad = 12, dx = 0;
      if (r.left < pad) { dx = pad - r.left; } else if (r.right > window.innerWidth - pad) { dx = window.innerWidth - pad - r.right; }
      if (dx) {
        bubble.style.setProperty('--shift-x', 'calc(-50% + ' + dx + 'px)');
        bubble.style.setProperty('--arrow-x', (b.left + b.width / 2 - (r.left + dx)) + 'px');
      }
    });
  }
  $doc.on('mouseenter focusin', '[data-tip-wrap]', function () { openTip($(this)); });
  $doc.on('mouseleave', '[data-tip-wrap]', function () { if (!$(this).find(':focus').length) { closeTips(); } });
  $doc.on('focusout', '[data-tip-wrap]', function () { closeTips(); });
  $doc.on('click', '.tip__btn', function (e) {
    e.preventDefault();
    var $w = $(this).closest('[data-tip-wrap]');
    $w.hasClass('is-open') && e.detail ? closeTips() : openTip($w);
  });

  /* ---------------------------------------------------------------- Live counters (PLAN 11.1) */
  function countWords(s) { s = $.trim(s); return s ? s.split(/\s+/).length : 0; }
  function updateCounter(el) {
    var $el = $(el), d = $el.data(), v = $el.val() || '';
    var chars = v.length, words = countWords(v);
    var $out = $el.closest('.field').find('[data-counter-out]');
    var cls = 'is-low', note = 'Add a little more';
    if (chars === 0) { cls = 'is-low'; note = ''; }
    else if (d.hard && chars > d.hard) { cls = 'is-over'; note = 'Too long'; }
    else if (d.max && chars > d.max) { cls = 'is-long'; note = 'Getting long'; }
    else if (chars >= d.min) { cls = 'is-good'; note = 'Good length'; }
    $out.removeClass('is-low is-good is-long is-over').addClass(cls)
      .html(chars + ' / ' + d.max + ' chars · ' + words + ' word' + (words === 1 ? '' : 's') + (note ? ' <span class="counter__note">· ' + note + '</span>' : ''));
  }
  $doc.on('input', '[data-counter]', function () { updateCounter(this); });
  window.AdmCounter = updateCounter;
  $(function () { $('[data-counter]').each(function () { updateCounter(this); }); });

  /* ---------------------------------------------------------------- Unsaved-changes guard */
  $(function () {
    $('form[data-guard]').each(function () {
      var $form = $(this), initial = $form.serialize(), $bar = $form.find('.savebar'), $hint = $form.find('[data-dirty-hint]'), saved = $hint.html();
      function check() {
        var dirty = $form.serialize() !== initial;
        $form.data('dirty', dirty);
        $bar.toggleClass('is-dirty', dirty);
        $hint.html(dirty ? svg('circle-alert') + 'You have unsaved changes' : saved);
      }
      $form.on('input change', check);
      $form.on('submit', function () { $form.data('dirty', false); });
    });
    window.addEventListener('beforeunload', function (e) {
      if ($('form[data-guard]').filter(function () { return $(this).data('dirty'); }).length) {
        e.preventDefault();
        e.returnValue = '';
      }
    });
  });

  /* ---------------------------------------------------------------- Loading buttons */
  $doc.on('submit', 'form', function () {
    var $btn = $(this).find('button[type="submit"][data-loading-text]').first();
    if (!$btn.length || $btn.hasClass('is-loading')) { return; }
    $btn.data('label', $btn.html()).addClass('is-loading').attr('aria-busy', 'true');
    $btn.contents().filter(function () { return this.nodeType === 3 && $.trim(this.nodeValue); }).first().replaceWith(document.createTextNode($btn.data('loading-text')));
  });
  // Restore buttons when the page comes back from bfcache
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) { $('.is-loading').each(function () { $(this).removeClass('is-loading').removeAttr('aria-busy').html($(this).data('label')); }); }
  });

  /* ---------------------------------------------------------------- Password tools */
  $doc.on('click', '[data-toggle-password]', function () {
    var $b = $(this), $i = $b.siblings('input'), show = $i.attr('type') === 'password';
    $i.attr('type', show ? 'text' : 'password');
    $b.attr({ 'aria-pressed': String(show), 'aria-label': show ? 'Hide password' : 'Show password' }).html(svg(show ? 'eye-off' : 'eye'));
  });
  $doc.on('input', '[data-strength]', function () {
    var v = $(this).val(), s = 0;
    if (v.length >= 10) { s++; }
    if (v.length >= 14) { s++; }
    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) { s++; }
    if (/\d/.test(v) && /[^A-Za-z0-9]/.test(v)) { s++; }
    if (v.length < 10) { s = v.length ? 1 : 0; }
    var labels = ['At least 10 characters.', 'Too short or too simple.', 'Okay — longer is stronger.', 'Good password.', 'Strong password.'];
    var $field = $(this).closest('.field');
    $field.find('.strength').attr('data-score', s);
    $field.find('[data-strength-text]').text(labels[s]);
  });

  /* ---------------------------------------------------------------- Misc */
  $doc.on('change', '[data-autosubmit]', function () { $(this).closest('form').trigger('submit'); });
})(jQuery);

/* Forms with data-confirm ask before they submit (e.g. removing a redirect). */
document.addEventListener('submit', (e) => {
  const msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
  if (msg && !window.confirm(msg)) e.preventDefault();
}, true);
