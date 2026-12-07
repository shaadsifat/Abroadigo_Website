/* Click-to-load Google map (nothing is fetched from Google until the visitor asks). */
export default function initMap(box) {
  box.querySelector('[data-map-load]')?.addEventListener('click', () => {
    const f = document.createElement('iframe');
    f.src = box.dataset.map; f.title = box.dataset.mapTitle || 'Map'; f.loading = 'lazy';
    f.referrerPolicy = 'no-referrer-when-downgrade'; f.className = 'map-facade__frame';
    box.classList.add('is-live'); box.appendChild(f); f.focus();
  }, { once: true });
}
