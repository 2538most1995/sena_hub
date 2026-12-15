function wireHomeNewsLayouts(root = document) {
root.querySelectorAll('[data-home-news-template]:not([data-news-wired])').forEach(layout => {
    layout.dataset.newsWired = '';
    const tabs = layout.querySelector('.hn-spotlight-tabs');
    if (tabs) {
        const cards = Array.from(layout.querySelectorAll('.hn-track > .hn-card'));
        const buttons = Array.from(tabs.querySelectorAll('button'));
        const show = index => {
            cards.forEach((card, i) => { card.hidden = i !== index; });
            buttons.forEach((button, i) => button.setAttribute('aria-pressed', String(i === index)));
        };
        buttons.forEach((button, i) => button.addEventListener('click', () => show(i)));
        tabs.hidden = false;
        show(0);
    }
    layout.querySelectorAll('.home-news-image img, .hn-image img').forEach(image => {
        const hide = () => { image.hidden = true; };
        image.addEventListener('error', hide);
        if (image.complete && !image.naturalWidth) hide();
    });

    const controls = layout.querySelector('[data-news-carousel-controls]');
    const track = layout.querySelector('.home-news-track');
    if (!controls || !track) return;

    const previous = controls.querySelector('[data-news-carousel-step="-1"]');
    const next = controls.querySelector('[data-news-carousel-step="1"]');
    const output = controls.querySelector('[data-news-carousel-count]');
    const step = () => track.firstElementChild.getBoundingClientRect().width + (parseFloat(getComputedStyle(track).columnGap) || 0);
    const update = () => {
        const max = track.scrollWidth - track.clientWidth;
        controls.hidden = max <= 2;
        if (output) {
            const label = Math.min(track.children.length, Math.round(track.scrollLeft / (step() || 1)) + 1) + ' / ' + track.children.length;
            if (output.value !== label) output.value = label;
        }
        previous.disabled = track.scrollLeft <= 2;
        next.disabled = track.scrollLeft >= max - 2;
    };
    controls.addEventListener('click', event => {
        const button = event.target.closest('[data-news-carousel-step]');
        if (!button) return;
        track.scrollBy({
            left: Number(button.dataset.newsCarouselStep) * step(),
            behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
        });
    });
    track.addEventListener('scroll', update, { passive: true });
    new ResizeObserver(update).observe(track);
    update();
});
}
wireHomeNewsLayouts();
