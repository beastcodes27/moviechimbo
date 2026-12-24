// Small vanilla helpers for the storefront UI. No framework needed.

// Side drawer menu
const drawer = document.getElementById('drawer');
document.querySelectorAll('[data-drawer-open]').forEach((btn) =>
    btn.addEventListener('click', () => {
        drawer?.classList.remove('hidden');
        document.body.classList.add('drawer-open');
    }),
);
document.querySelectorAll('[data-drawer-close]').forEach((btn) =>
    btn.addEventListener('click', () => {
        drawer?.classList.add('hidden');
        document.body.classList.remove('drawer-open');
    }),
);
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && drawer && !drawer.classList.contains('hidden')) {
        drawer.classList.add('hidden');
        document.body.classList.remove('drawer-open');
    }
});

// Admin "Upload file / Video link" switch: show only the inputs for the chosen source
document.querySelectorAll('[data-video-field]').forEach((field) => {
    const panels = field.querySelectorAll('[data-source]');
    field.querySelectorAll('input[type=radio]').forEach((radio) =>
        radio.addEventListener('change', () =>
            panels.forEach((p) => p.classList.toggle('hidden', p.dataset.source !== radio.value)),
        ),
    );
});

// Admin movie form: show the fields that belong to the chosen type (movie / series)
document.querySelectorAll('[data-type-switch]').forEach((radio) =>
    radio.addEventListener('change', () =>
        document.querySelectorAll('[data-only]').forEach((el) => el.classList.toggle('hidden', el.dataset.only !== radio.value)),
    ),
);

// Hero slider: autoplay, arrows, dots, pause on hover
document.querySelectorAll('[data-slider]').forEach((slider) => {
    const slides = [...slider.querySelectorAll('[data-slide]')];
    const dots = [...slider.querySelectorAll('[data-slider-dot]')];
    if (slides.length < 2) return;

    let index = 0;
    let timer;
    const show = (i) => {
        index = (i + slides.length) % slides.length;
        slides.forEach((s, n) => s.classList.toggle('is-active', n === index));
        dots.forEach((d, n) => {
            d.classList.remove('is-active');
            if (n === index) {
                void d.offsetWidth; // restart the progress-bar animation
                d.classList.add('is-active');
            }
        });
    };
    const play = () => {
        clearInterval(timer);
        timer = setInterval(() => show(index + 1), 6000);
    };

    slider.querySelector('[data-slider-prev]')?.addEventListener('click', () => { show(index - 1); play(); });
    slider.querySelector('[data-slider-next]')?.addEventListener('click', () => { show(index + 1); play(); });
    dots.forEach((d, n) => d.addEventListener('click', () => { show(n); play(); }));
    // Pause on hover; the programme bar pauses with it, so restart the slide on leave.
    slider.addEventListener('mouseenter', () => { clearInterval(timer); slider.classList.add('is-paused'); });
    slider.addEventListener('mouseleave', () => { slider.classList.remove('is-paused'); show(index); play(); });
    show(0);
    play();
});

// Genre tabs that filter the cards inside a section without reloading
document.querySelectorAll('[data-tabs]').forEach((section) => {
    const tabs = section.querySelectorAll('[data-tab]');
    const items = section.querySelectorAll('[data-genres]');
    const empty = section.querySelector('[data-tabs-empty]');

    tabs.forEach((tab) =>
        tab.addEventListener('click', () => {
            const slug = tab.dataset.tab;
            tabs.forEach((t) => t.classList.toggle('is-active', t === tab));
            let visible = 0;
            items.forEach((item) => {
                const match = slug === 'all' || item.dataset.genres.split(' ').includes(slug);
                item.classList.toggle('hidden', !match);
                visible += match;
            });
            empty?.classList.toggle('hidden', visible > 0);
            section.querySelector('[data-row-track]')?.scrollTo({ left: 0 });
        }),
    );
});

// Horizontal rows with prev/next buttons
document.querySelectorAll('[data-row]').forEach((row) => {
    const track = row.querySelector('[data-row-track]');
    const step = () => track.clientWidth * 0.85;
    row.querySelector('[data-row-prev]')?.addEventListener('click', () => track.scrollBy({ left: -step(), behavior: 'smooth' }));
    row.querySelector('[data-row-next]')?.addEventListener('click', () => track.scrollBy({ left: step(), behavior: 'smooth' }));
});
