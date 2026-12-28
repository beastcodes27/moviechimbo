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

// Admin movies list: quick edit dialog for a movie's title and categories
const quickDialog = document.querySelector('#quick-edit-dialog');
if (quickDialog) {
    const form = quickDialog.querySelector('form');
    const title = form.querySelector('[name=title]');
    const genreInputs = [...form.querySelectorAll('[name="genres[]"]')];
    document.querySelectorAll('[data-quick-edit]').forEach((button) =>
        button.addEventListener('click', () => {
            form.action = button.dataset.action;
            title.value = button.dataset.title;
            const ids = (button.dataset.genres || '').split(',').filter(Boolean);
            genreInputs.forEach((input) => { input.checked = ids.includes(input.value); });
            quickDialog.showModal();
        }),
    );
    quickDialog.querySelectorAll('[data-quick-edit-close]').forEach((button) =>
        button.addEventListener('click', () => quickDialog.close()),
    );
    quickDialog.addEventListener('click', (e) => { if (e.target === quickDialog) quickDialog.close(); });
}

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
    const programme = slider.querySelector('[data-programme]');
    const reveal = () => {
        const dot = dots[index];
        if (!programme || !dot) return;
        const item = dot.parentElement;
        if (item.offsetLeft < programme.scrollLeft || item.offsetLeft + item.offsetWidth > programme.scrollLeft + programme.clientWidth) {
            programme.scrollTo({ left: item.offsetLeft, behavior: 'smooth' });
        }
    };
    const play = () => {
        clearInterval(timer);
        timer = setInterval(() => { show(index + 1); reveal(); }, 6000);
    };

    // Swipe left/right on touch screens
    let touchX = null;
    slider.addEventListener('touchstart', (e) => { touchX = e.touches[0].clientX; }, { passive: true });
    slider.addEventListener('touchend', (e) => {
        if (touchX === null) return;
        const dx = e.changedTouches[0].clientX - touchX;
        touchX = null;
        if (Math.abs(dx) > 50 && !e.target.closest('[data-programme]')) {
            show(index + (dx < 0 ? 1 : -1));
            reveal();
            play();
        }
    }, { passive: true });

    slider.querySelector('[data-slider-prev]')?.addEventListener('click', () => { show(index - 1); play(); });
    slider.querySelector('[data-slider-next]')?.addEventListener('click', () => { show(index + 1); play(); });
    dots.forEach((d, n) => d.addEventListener('click', () => { show(n); play(); }));
    // Pause on hover; the programme bar pauses with it, so restart the slide on leave.
    slider.addEventListener('mouseenter', () => { clearInterval(timer); slider.classList.add('is-paused'); });
    slider.addEventListener('mouseleave', () => { slider.classList.remove('is-paused'); show(index); play(); });
    show(0);
    play();
});

// Phones: show the sticky buy bar only once the page's own buy button is off screen
const buybar = document.querySelector('[data-buybar]');
const buyAnchor = document.querySelector('[data-buy-anchor]');
if (buybar && buyAnchor && 'IntersectionObserver' in window) {
    new IntersectionObserver(([entry]) =>
        buybar.classList.toggle('is-visible', !entry.isIntersecting && entry.boundingClientRect.top < 0),
    ).observe(buyAnchor);
}

// Order page: while a payment is pending, check every 4s and reload once it's settled
const poll = document.querySelector('[data-payment-poll]');
if (poll) {
    let tries = 0;
    const check = async () => {
        tries += 1;
        try {
            const res = await fetch(poll.dataset.paymentPoll, { headers: { Accept: 'application/json' } });
            const { status } = await res.json();
            if (status !== 'pending') return window.location.reload();
        } catch {
            // network blip: keep trying
        }
        if (tries < 75) setTimeout(check, 4000); // ~5 minutes
    };
    setTimeout(check, 4000);
}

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
