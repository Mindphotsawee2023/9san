// Small enhancements for the gallery, contact and feedback pages.
// Every page still works without JavaScript; these only make it nicer.

export function initGallery() {
    const gallery = document.querySelector('[data-gallery]');
    if (!gallery) return;

    const items = [...gallery.querySelectorAll('.gallery-item')];
    const chips = [...gallery.querySelectorAll('[data-filter]')];
    const dialog = gallery.querySelector('[data-lightbox]');
    const image = dialog.querySelector('[data-lightbox-image]');
    const title = dialog.querySelector('[data-lightbox-title]');
    const caption = dialog.querySelector('[data-lightbox-caption]');
    const count = dialog.querySelector('[data-lightbox-count]');
    const download = dialog.querySelector('[data-lightbox-download]');
    let visible = items;
    let current = 0;
    let opener = null;

    // ---- filters
    chips.forEach((chip) => {
        chip.addEventListener('click', () => {
            const key = chip.dataset.filter;
            chips.forEach((c) => c.setAttribute('aria-pressed', String(c === chip)));
            items.forEach((item) => {
                item.hidden = key !== 'all' && item.dataset.group !== key;
            });
            visible = items.filter((item) => !item.hidden);
            gallery.classList.toggle('is-filtered', key !== 'all');
        });
    });

    // ---- lightbox
    const show = (index) => {
        current = (index + visible.length) % visible.length;
        const link = visible[current].querySelector('[data-photo]');
        image.src = link.href;
        image.alt = link.dataset.title;
        title.textContent = link.dataset.title;
        caption.textContent = link.dataset.caption || '';
        caption.hidden = !link.dataset.caption;
        count.textContent = gallery.dataset.textCount
            .replace(':index', current + 1)
            .replace(':total', visible.length);
        // Protected galleries (our apps) leave the save button out.
        if (download) {
            download.href = link.href;
            download.download = link.href.split('/').pop();
        }
        dialog.classList.toggle('is-single', visible.length < 2);
    };

    items.forEach((item) => {
        item.querySelector('[data-photo]').addEventListener('click', (event) => {
            event.preventDefault();
            opener = event.currentTarget;
            show(visible.indexOf(item));
            dialog.showModal();
        });
    });

    const close = () => dialog.close();
    dialog.addEventListener('close', () => {
        image.removeAttribute('src');
        opener?.focus();
    });
    dialog.querySelector('[data-lightbox-close]').addEventListener('click', close);
    dialog.querySelector('[data-lightbox-prev]').addEventListener('click', () => show(current - 1));
    dialog.querySelector('[data-lightbox-next]').addEventListener('click', () => show(current + 1));
    // A click on the dark area around the photo closes it.
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog || event.target.classList.contains('lightbox-stage')) close();
    });
    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') show(current - 1);
        if (event.key === 'ArrowRight') show(current + 1);
    });

    // Swipe left / right on touch screens.
    let startX = null;
    image.addEventListener('pointerdown', (event) => {
        startX = event.clientX;
    });
    image.addEventListener('pointerup', (event) => {
        if (startX === null) return;
        const distance = event.clientX - startX;
        startX = null;
        if (Math.abs(distance) > 50) show(current + (distance < 0 ? 1 : -1));
    });
}

// Header language menu (<details>): close on Esc, on a click elsewhere, or when focus leaves it.
export function initLangMenu() {
    document.querySelectorAll('[data-lang-menu]').forEach((menu) => {
        const close = () => menu.removeAttribute('open');
        document.addEventListener('click', (event) => {
            if (menu.open && !menu.contains(event.target)) close();
        });
        menu.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && menu.open) {
                close();
                menu.querySelector('summary').focus();
            }
        });
        menu.addEventListener('focusout', (event) => {
            if (menu.open && event.relatedTarget && !menu.contains(event.relatedTarget)) close();
        });
    });
}

// App version history: a long list scrolls inside a box exactly five entries tall,
// with a fade at the bottom until the end is reached. CSS keeps a fixed fallback height.
export function initVersionHistory() {
    document.querySelectorAll('[data-history].is-scrollable').forEach((box) => {
        const items = box.querySelectorAll('li');
        const fit = () => {
            const fifth = items[4];
            if (fifth) box.style.maxHeight = `${fifth.offsetTop + fifth.offsetHeight - items[0].offsetTop + 4}px`;
            markEnd();
        };
        const markEnd = () => box.classList.toggle('is-end', box.scrollTop + box.clientHeight >= box.scrollHeight - 4);
        box.addEventListener('scroll', markEnd, { passive: true });
        window.addEventListener('resize', fit);
        fit();
    });
}

export function initCopyButtons() {
    document.querySelectorAll('[data-copy]').forEach((button) => {
        const label = button.textContent;
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                button.textContent = button.dataset.copied;
                setTimeout(() => {
                    button.textContent = label;
                }, 2000);
            } catch {
                // Clipboard blocked: the text is still visible to copy by hand.
            }
        });
    });
}

export function initFeedbackForm() {
    const form = document.querySelector('[data-feedback-form]');
    if (!form) {
        document.getElementById('feedback-thanks')?.focus();
        return;
    }

    // Star rating: show the meaning of the chosen star and allow clearing it.
    const rating = form.querySelector('[data-rating]');
    const text = form.querySelector('[data-rating-text]');
    const clear = form.querySelector('[data-rating-clear]');
    const renderRating = () => {
        const checked = rating.querySelector('input:checked');
        const label = checked?.value ? rating.querySelector(`label[for="${checked.id}"]`) : null;
        text.textContent = label ? label.dataset.label : text.dataset.empty;
        clear.hidden = !label;
    };
    rating.addEventListener('change', renderRating);
    clear.addEventListener('click', () => {
        rating.querySelector('#rating-none').checked = true;
        renderRating();
    });
    renderRating();

    // Character counter for the message.
    const message = form.querySelector('[data-counter]');
    const output = form.querySelector('[data-counter-output]');
    const renderCount = () => {
        output.textContent = `${message.value.length.toLocaleString()} / ${Number(message.maxLength).toLocaleString()}`;
    };
    message.addEventListener('input', renderCount);
    renderCount();
}

// Home hero counters: count up from zero once, when they come into view.
// The page already shows the final numbers, so without JavaScript nothing is lost.
export function initCountUp() {
    const numbers = [...document.querySelectorAll('[data-count-to]')];
    if (!numbers.length || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const format = new Intl.NumberFormat('en-US');
    const run = (el) => {
        const target = Number(el.dataset.countTo) || 0;
        const duration = 1400;
        const start = performance.now();
        const step = (now) => {
            const t = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - t, 3);
            el.textContent = format.format(Math.round(target * eased));
            if (t < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            observer.unobserve(entry.target);
            run(entry.target);
        });
    }, { threshold: 0.6 });

    numbers.forEach((el) => observer.observe(el));
}

// Home "owner's message": a letter longer than 13 lines shows its first 10 lines and a
// button that opens the whole letter in a reading view. Lines are measured as shown, so
// the cut follows the screen width, the web fonts and the visitor's text size.
const WELCOME_LIMIT = 13;
const WELCOME_SHOWN = 10;

export function initWelcomeReader() {
    const section = document.querySelector('[data-welcome]');
    const body = section?.querySelector('[data-welcome-body]');
    const more = section?.querySelector('[data-welcome-more]');
    const reader = section?.querySelector('[data-welcome-reader]');
    if (!body || !more || !reader || typeof reader.showModal !== 'function') return;

    const scroller = reader.querySelector('[data-reader-scroll]');
    const text = reader.querySelector('[data-reader-text]');
    const progress = reader.querySelector('[data-reader-progress]');
    let lastKey = '';

    const lineHeight = (el) => {
        const style = getComputedStyle(el);
        const px = parseFloat(style.lineHeight);
        return Number.isFinite(px) ? px : parseFloat(style.fontSize) * 1.9;
    };

    // The real lines of a paragraph as the browser laid them out (one entry per line, by its
    // middle), so mixed Thai/Latin lines of slightly different heights are still counted right.
    const linesOf = (p) => {
        const range = document.createRange();
        range.selectNodeContents(p);
        const middles = [];
        for (const rect of range.getClientRects()) {
            if (!rect.width || !rect.height) continue;
            const middle = rect.top + rect.height / 2;
            const last = middles[middles.length - 1];
            if (last === undefined || middle - last > rect.height / 2) middles.push(middle);
            else middles[middles.length - 1] = (last + middle) / 2;
        }
        return middles;
    };

    const measure = () => {
        const key = `${body.clientWidth}|${getComputedStyle(document.documentElement).fontSize}|${body.textContent.length}`;
        if (key === lastKey) return;
        lastKey = key;

        body.classList.remove('is-clamped');
        body.style.maxHeight = '';
        const paragraphs = [...body.children];
        if (!paragraphs.length) return;

        const lines = paragraphs.flatMap(linesOf);
        if (lines.length <= WELCOME_LIMIT) {
            more.hidden = true;
            return;
        }

        // End of the 10th line box: its middle plus half a line height.
        const cut = lines[WELCOME_SHOWN - 1] + lineHeight(paragraphs[0]) / 2 - body.getBoundingClientRect().top;
        body.style.maxHeight = `${Math.ceil(cut)}px`;
        body.classList.add('is-clamped');
        more.hidden = false;
    };

    const open = () => {
        if (!text.childElementCount) {
            [...body.children].forEach((p) => text.append(p.cloneNode(true)));
        }
        reader.showModal();
        document.documentElement.classList.add('reader-open');
        scroller.scrollTop = 0;
        progress.style.transform = 'scaleX(0)';
    };

    section.querySelector('[data-welcome-open]').addEventListener('click', open);
    reader.querySelector('[data-reader-close]').addEventListener('click', () => reader.close());
    // A click on the dimmed area beside the panel closes it.
    reader.addEventListener('click', (event) => {
        if (event.target === reader) reader.close();
    });
    reader.addEventListener('close', () => document.documentElement.classList.remove('reader-open'));
    scroller.addEventListener('scroll', () => {
        const max = scroller.scrollHeight - scroller.clientHeight;
        progress.style.transform = `scaleX(${max > 0 ? Math.min(1, scroller.scrollTop / max) : 0})`;
    }, { passive: true });

    measure();
    // Re-measure when the layout or text size changes, and once the web fonts have loaded.
    if ('ResizeObserver' in window) new ResizeObserver(measure).observe(section);
    document.fonts?.ready.then(() => {
        lastKey = '';
        measure();
    });
}
