// The header gets slimmer and lifts off the page after the first scroll.
const header = document.querySelector('[data-site-header]');
const markScrolled = () => header?.toggleAttribute('data-scrolled', window.scrollY > 60);

window.addEventListener('scroll', markScrolled, { passive: true });
markScrolled();

document.querySelector('[data-print]')?.addEventListener('click', () => window.print());

// Leaflets as a picture: 1080 pixels wide for social media, sharper for print.
document.querySelector('[data-save-image]')?.addEventListener('click', async ({ currentTarget: button }) => {
    const label = button.querySelector('[aria-live]');
    const leaflet = document.querySelector('.leaflet');
    button.disabled = true;
    label.textContent = 'Making the picture';

    // The picture tool does not see colours that a drawing gets from a class.
    leaflet.querySelectorAll('svg *').forEach((shape) => {
        const { fill, stroke, strokeWidth } = getComputedStyle(shape);
        Object.assign(shape.style, { fill, stroke, strokeWidth });
    });

    try {
        const { toPng } = await import('html-to-image');
        const link = document.createElement('a');
        link.href = await toPng(leaflet, { canvasWidth: 1080, canvasHeight: Math.round((1080 * leaflet.offsetHeight) / leaflet.offsetWidth), pixelRatio: button.dataset.saveScale ?? 1, style: { margin: 0 } });
        link.download = `${button.dataset.saveImage}.png`;
        link.click();
        label.textContent = 'Saved';
    } catch {
        label.textContent = 'That did not work, please try again';
    }

    button.disabled = false;
});

// The menu under the member's own photo.
document.querySelectorAll('[data-user-menu]').forEach((menu) => {
    const button = menu.querySelector('button');
    const list = menu.querySelector('#user-menu');

    const show = (isOpen) => {
        button.setAttribute('aria-expanded', isOpen);
        list.hidden = !isOpen;
    };

    button.addEventListener('click', () => show(list.hidden));
    document.addEventListener('click', ({ target }) => menu.contains(target) || show(false));
    menu.addEventListener('focusout', ({ relatedTarget }) => relatedTarget && !menu.contains(relatedTarget) && show(false));
    menu.addEventListener('keydown', ({ key }) => {
        if (key === 'Escape' && !list.hidden) {
            show(false);
            button.focus();
        }
    });
});

// The photos behind the banner fade into each other. Each one loads just before its turn.
const bannerPhotos = [...document.querySelectorAll('[data-banner] img')];

if (bannerPhotos.length > 1) {
    let shown = 0;

    setInterval(async () => {
        if (document.hidden) {
            return;
        }

        const next = (shown + 1) % bannerPhotos.length;
        const photo = bannerPhotos[next];
        photo.src ||= photo.dataset.src;

        // A photo that cannot be loaded is skipped.
        const isReady = await photo.decode().then(() => true, () => false);

        if (isReady) {
            bannerPhotos.forEach((other) => other.toggleAttribute('data-shown', other === photo));
        }

        shown = next;
    }, 6000);
}

// Questions: typing shows only the ones that have every word, already opened.
document.querySelectorAll('[data-faq-search]').forEach((search) => {
    const input = search.querySelector('input');
    const status = search.querySelector('[role="status"]');
    const questions = [...document.querySelectorAll('[data-faq] details')];
    search.hidden = false;

    input.addEventListener('input', () => {
        const words = input.value.toLowerCase().split(/\s+/).filter(Boolean);
        const isSearching = words.length > 0;

        questions.forEach((question) => {
            const text = question.textContent.toLowerCase();
            question.hidden = !words.every((word) => text.includes(word));
            question.open = isSearching && !question.hidden;
        });

        document.querySelectorAll('[data-faq] section').forEach((group) => {
            group.hidden = !group.querySelector('details:not([hidden])');
        });
        document.querySelectorAll('[data-faq] > div').forEach((column) => {
            column.hidden = !column.querySelector('aside, section:not([hidden])');
        });

        const found = questions.filter((question) => !question.hidden).length;
        status.textContent = !isSearching ? '' : found === 0 ? 'Nothing found. Try another word, or ask us.' : `${found} ${found === 1 ? 'answer' : 'answers'} found`;
    });
});

// Dropdowns. The native select keeps working until (or without) this script.
const selects = document.querySelectorAll('select[data-select]');

if (selects.length) {
    import('./select').then(({ enhanceSelect }) => selects.forEach((select) => enhanceSelect(select)));
}

// Range sliders: the two handles push against each other and colour the track between them.
document.querySelectorAll('[data-range]').forEach((slider) => {
    const [low, high] = slider.querySelectorAll('input');
    const range = slider.querySelector('.range');
    const position = ({ value, min, max }) => ((value - min) / (max - min)) * 100;

    const update = ({ target } = {}) => {
        if (Number(low.value) > Number(high.value)) {
            const moved = target === high ? high : low;
            (moved === low ? high : low).value = moved.value;
        }

        // Keep the lower handle reachable when both sit at the far end.
        low.style.zIndex = position(low) > 50 ? 2 : 1;
        range.style.setProperty('--low', position(low));
        range.style.setProperty('--high', position(high));
        slider.querySelector('output').textContent = `${low.value} – ${high.value}`;
    };

    slider.addEventListener('input', update);
    update();
});

// Compatibility demo: the score is the share of factors that are ticked.
document.querySelectorAll('[data-match-demo]').forEach((demo) => {
    const factors = [...demo.querySelectorAll('input[type="checkbox"]')];
    const output = demo.querySelector('output');

    const update = () => {
        const shared = factors.filter((factor) => factor.checked).length;
        const score = Math.round((shared / factors.length) * 100);

        demo.style.setProperty('--score', score);
        output.textContent = `${score}%`;
    };

    demo.addEventListener('change', update);
    update();
});

// Reveal content below the first screen as it scrolls into view, on every page.
if (window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
    const selector = [
        'main :is(h2, h2 + p, article, figure, fieldset, form, dl, li, details, .arch, .lift, .link-underline)',
        'footer :is(nav, p, li, .arch)',
    ].join(',');

    const targets = [...document.querySelectorAll(selector)].filter(
        (element) =>
            !element.parentElement.closest(selector) &&
            element.getBoundingClientRect().top > window.innerHeight,
    );

    const countUp = (element) => {
        const text = element.textContent;
        const [digits] = text.match(/\d+/) ?? [];

        // Leave figures such as "4,000" or "1.5K" as they are.
        if (!digits || /\d[.,]\d/.test(text)) {
            return;
        }

        const started = performance.now();
        const tick = (now) => {
            const progress = Math.min((now - started) / 700, 1);
            element.textContent = text.replace(digits, Math.round(digits * (1 - (1 - progress) ** 3)));

            if (progress < 1) {
                requestAnimationFrame(tick);
            }
        };

        requestAnimationFrame(tick);
    };

    const observer = new IntersectionObserver((entries) => {
        entries
            .filter((entry) => entry.isIntersecting)
            .forEach(({ target }, position) => {
                observer.unobserve(target);
                target.style.setProperty('--reveal-delay', `${Math.min(position * 60, 300)}ms`);
                target.classList.replace('reveal-wait', 'reveal-in');
                target.addEventListener('animationend', () => target.classList.remove('reveal-in'), { once: true });
                target.querySelectorAll('[data-count]').forEach(countUp);
            });
    });

    targets.forEach((element) => {
        element.classList.add('reveal-wait');
        observer.observe(element);
    });
}
