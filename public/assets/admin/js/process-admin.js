/* Process Steps: live mini preview of the timeline (PLAN 10.6), re-drawn from the editor state. */
(function ($) {
  'use strict';
  const $track = $('[data-ps-track]');
  if (!$track.length || !window.AbgPageEditor) return;
  const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const SPRITE = (document.querySelector('svg use[href*="sprite"]')?.getAttribute('href') || '/assets/icons/sprite.svg').split('#')[0];
  const icon = (n) => `<svg class="icon" aria-hidden="true" focusable="false"><use href="${SPRITE}#i-${esc(n || 'circle-check')}"></use></svg>`;

  function draw() {
    const steps = (window.AbgPageEditor.state().page.steps || []).filter((s) => s.visible && (s.title || '').trim());
    $('[data-ps-count]').text(steps.length);
    $track.css('--n', Math.max(steps.length, 1)).html(
      `<div class="ps-track__line"><span class="ps-track__fill"></span><span class="ps-track__plane">${icon('plane')}</span></div>`
      + `<ol class="ps-track__list">${steps.map((s, i) => `<li class="ps-step" style="--i:${i}"><span class="ps-step__dot">${icon(s.icon)}</span><span class="ps-step__n">${String(i + 1).padStart(2, '0')}</span><span class="ps-step__t">${esc(s.title)}</span>${s.duration_hint ? `<span class="ps-step__d">${esc(s.duration_hint)}</span>` : ''}</li>`).join('')}</ol>`,
    );
  }
  let t = 0;
  const later = () => { clearTimeout(t); t = setTimeout(draw, 150); };
  $(document).on('input change', '[data-pe-scope="page"]', later);
  // Repeater add / remove / drag and icon picks change the list without an input event.
  new MutationObserver(later).observe(document.querySelector('[data-pe-scope="page"]'), { childList: true, subtree: true, attributes: true, attributeFilter: ['data-icon', 'value'] });
  // Start as a compact list: every step collapsed, opened from its title bar.
  $('[data-pe-scope="page"] .rep[data-f="steps"] > [data-rep-list] > .rep__item').each(function () {
    $(this).addClass('is-collapsed').find('[data-rep-toggle]').first().attr('aria-expanded', 'false');
  });
  draw();
}(jQuery));
