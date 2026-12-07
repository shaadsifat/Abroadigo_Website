/* Articles and notices: table-of-contents highlight + collapse on phones, YouTube click-to-load,
   copy-link button, "Read more" boxes collapsed on phones. No layout shift: only classes change. */
export default function article(root) {
  const phone = matchMedia('(max-width: 1023px)').matches;

  // Contents: closed on phones (it sits above the article), current section highlighted on desktop.
  const toc = root.querySelector('[data-toc]');
  if (toc) {
    if (phone) toc.open = false;
    const links = [...toc.querySelectorAll('a[href^="#"]')];
    const map = new Map(links.map((a) => [decodeURIComponent(a.hash.slice(1)), a]));
    const heads = [...map.keys()].map((id) => document.getElementById(id)).filter(Boolean);
    if ('IntersectionObserver' in window && heads.length) {
      const io = new IntersectionObserver((es) => {
        es.forEach((e) => {
          if (!e.isIntersecting) return;
          links.forEach((a) => a.removeAttribute('aria-current'));
          map.get(e.target.id)?.setAttribute('aria-current', 'true');
        });
      }, { rootMargin: '-15% 0px -75% 0px' });
      heads.forEach((h) => io.observe(h));
    }
    links.forEach((a) => a.addEventListener('click', () => { if (phone) toc.open = false; }));
  }

  // YouTube: the player (and its cookies) only loads when the visitor presses play.
  document.querySelectorAll('.yt[data-yt]').forEach((box) => {
    box.querySelector('.yt__play')?.addEventListener('click', () => {
      const f = document.createElement('iframe');
      f.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(box.dataset.yt)}?autoplay=1&rel=0`;
      f.title = 'YouTube video';
      f.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture';
      f.allowFullscreen = true;
      box.replaceChildren(f);
      box.classList.add('is-on');
    }, { once: true });
  });

  // Copy link
  document.querySelectorAll('[data-copy]').forEach((b) => b.addEventListener('click', async () => {
    const done = b.querySelector('[data-copy-done]');
    try { await navigator.clipboard.writeText(b.dataset.copy); if (done) done.textContent = 'Link copied'; }
    catch (e) { if (done) done.textContent = 'Copy failed'; }
    b.classList.add('is-done');
    setTimeout(() => { b.classList.remove('is-done'); if (done) done.textContent = ''; }, 2000);
  }));

  // "Read more" boxes start closed on phones.
  if (phone && root.matches('details.readmore')) root.open = false;
}
