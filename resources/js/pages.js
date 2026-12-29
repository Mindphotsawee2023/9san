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

// Booking page: an area's "more photos" button opens its photos in a viewer
// (arrows, swipe, keyboard, thumbnails). The photo list sits on the button as JSON.
export function initAreaPhotos() {
    const dialog = document.querySelector('[data-area-photos-dialog]');
    const buttons = [...document.querySelectorAll('[data-area-photos]')];
    if (!dialog || !buttons.length) return;

    const image = dialog.querySelector('[data-area-photos-image]');
    const title = dialog.querySelector('[data-area-photos-title]');
    const count = dialog.querySelector('[data-area-photos-count]');
    const thumbs = dialog.querySelector('[data-area-photos-thumbs]');
    let photos = [];
    let current = 0;
    let opener = null;

    const show = (index) => {
        current = (index + photos.length) % photos.length;
        image.src = photos[current];
        image.alt = `${title.textContent} (${current + 1}/${photos.length})`;
        count.textContent = dialog.dataset.textCount.replace(':index', current + 1).replace(':total', photos.length);
        [...thumbs.children].forEach((thumb, i) => {
            thumb.setAttribute('aria-current', String(i === current));
            if (i === current) thumb.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        });
    };

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            try {
                photos = JSON.parse(button.dataset.photos);
            } catch {
                return;
            }
            if (!photos.length) return;
            opener = button;
            title.textContent = button.dataset.title;
            thumbs.replaceChildren(
                ...photos.map((src, i) => {
                    const thumb = document.createElement('button');
                    thumb.type = 'button';
                    thumb.className = 'area-photos-thumb';
                    thumb.setAttribute('aria-label', dialog.dataset.textThumb.replace(':index', i + 1));
                    const img = document.createElement('img');
                    img.src = src;
                    img.alt = '';
                    img.loading = 'lazy';
                    thumb.append(img);
                    thumb.addEventListener('click', () => show(i));
                    return thumb;
                }),
            );
            dialog.classList.toggle('is-single', photos.length < 2);
            dialog.showModal();
            show(0);
        });
    });

    const close = () => dialog.close();
    dialog.addEventListener('close', () => {
        image.removeAttribute('src');
        thumbs.replaceChildren();
        opener?.focus();
    });
    dialog.querySelector('[data-area-photos-close]').addEventListener('click', close);
    dialog.querySelector('[data-area-photos-prev]').addEventListener('click', () => show(current - 1));
    dialog.querySelector('[data-area-photos-next]').addEventListener('click', () => show(current + 1));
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

// Amenity cards (partials/course-menu): CSS caps a card at 510px and lets the part under
// its title scroll. Here a card that really overflows becomes a named, keyboard-reachable
// region, and its bottom fade goes once the end is reached.
export function initMenuScroll() {
    document.querySelectorAll('[data-menu-scroll]').forEach((box) => {
        const markEnd = () => box.classList.toggle('is-end', box.scrollTop + box.clientHeight >= box.scrollHeight - 4);
        const fit = () => {
            const scrolls = box.scrollHeight > box.clientHeight + 2;
            box.classList.toggle('is-scroll', scrolls);
            if (scrolls) {
                box.tabIndex = 0;
                box.setAttribute('role', 'region');
            } else {
                box.removeAttribute('tabindex');
                box.removeAttribute('role');
            }
            markEnd();
        };
        box.addEventListener('scroll', markEnd, { passive: true });
        new ResizeObserver(fit).observe(box);
        document.fonts?.ready.then(fit); // Thai web fonts change the height once loaded
        fit();
    });
}

// Course sign-up, single or group: the amount to transfer follows the choice, and sessions
// with fewer seats left than the group are switched off (a checked one is let go). The
// server takes the amount and seats from the course; this only shows them.
export function initCoursePricing() {
    const box = document.querySelector('[data-pricing]');
    const form = box?.closest('form');
    if (!form) return;
    const amount = form.querySelector('[data-pay-amount]');
    const note = box.querySelector('[data-pricing-note]');
    const sessions = [...form.querySelectorAll('input[name="course_session_id"][data-left]')];
    // Sessions the page already switched off stay off.
    sessions.forEach((input) => { input.dataset.baseDisabled = input.disabled ? '1' : ''; });

    const update = () => {
        const choice = box.querySelector('input[name="pricing"]:checked');
        if (!choice) return;
        if (amount) amount.textContent = choice.dataset.amountText;
        const need = Number(choice.dataset.seats) || 1;
        let blocked = false;
        sessions.forEach((input) => {
            const short = Number(input.dataset.left) < need;
            input.disabled = input.dataset.baseDisabled === '1' || short;
            if (short && input.dataset.baseDisabled !== '1') blocked = true;
            if (input.disabled) input.checked = false;
        });
        if (note) note.hidden = !blocked;
    };
    box.addEventListener('change', update);
    update();
}

// Payment account picker (partials/payment-accounts): the customer picks a bank, then one of
// its accounts. Only the chosen bank's accounts are listed, so a radio of another bank is
// never left checked. On the booking page reserve.js hides cards by area and then sends
// "pay:refresh"; banks with no card left are hidden. Without JS every account shows.
export function initPayChoice() {
    document.querySelectorAll('[data-pay-choice]').forEach((box) => {
        const bar = box.querySelector('[data-pay-banks]');
        if (!bar) return;
        const buttons = [...bar.querySelectorAll('[data-pay-bank]')];
        const groups = [...box.querySelectorAll('[data-pay-group]')];
        const error = box.querySelector('[data-pay-error]');
        const groupOf = (key) => groups.find((group) => group.dataset.payGroup === key);
        const liveCards = (group) => [...group.querySelectorAll('.pay-card')].filter((card) => !card.hidden);
        const radios = [...box.querySelectorAll('input[type="radio"]')];
        let active = null;

        box.classList.add('is-enhanced');

        function render() {
            buttons.forEach((button) => {
                const count = liveCards(groupOf(button.dataset.payBank)).length;
                button.hidden = count === 0;
                const label = button.querySelector('[data-pay-count]');
                if (label) label.textContent = label.dataset.template.replace(':count', count);
            });
            const shown = buttons.filter((button) => !button.hidden);
            const checked = radios.find((radio) => radio.checked);
            if (checked) active = checked.closest('[data-pay-group]').dataset.payGroup;
            if (active && !shown.some((button) => button.dataset.payBank === active)) active = null;
            if (!active && shown.length === 1) active = shown[0].dataset.payBank;

            bar.hidden = shown.length === 0;
            buttons.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.payBank === active)));
            groups.forEach((group) => (group.hidden = group.dataset.payGroup !== active));

            // A bank with a single account: that account is the choice.
            if (active && !checked) {
                const usable = liveCards(groupOf(active)).filter((card) => !card.querySelector('input').disabled);
                if (usable.length === 1) usable[0].querySelector('input').checked = true;
            }
            if (active && error) error.hidden = true;
        }

        buttons.forEach((button) =>
            button.addEventListener('click', () => {
                const key = button.dataset.payBank;
                if (key !== active) {
                    radios.forEach((radio) => {
                        if (radio.closest('[data-pay-group]').dataset.payGroup !== key) radio.checked = false;
                    });
                    active = key;
                }
                render();
            }),
        );
        radios.forEach((radio) => {
            radio.addEventListener('change', () => error && (error.hidden = true));
            // No bank picked yet: the radios are hidden, so the browser cannot point at them.
            radio.addEventListener('invalid', (event) => {
                if (radio.closest('[data-pay-group]').hidden) {
                    event.preventDefault();
                    if (error) error.hidden = false;
                    const first = buttons.find((button) => !button.hidden);
                    first?.scrollIntoView({ block: 'center', behavior: 'smooth' });
                    first?.focus({ preventScroll: true });
                }
            });
        });
        box.addEventListener('pay:refresh', render);
        bar.hidden = false;
        render();
    });
}

// "แสดง QR" opens the account's QR in one shared popup. Without <dialog> support the
// link simply opens the image.
export function initQrDialog() {
    const dialog = document.querySelector('[data-qr-dialog]');
    const links = document.querySelectorAll('[data-qr-open]');
    if (!dialog || !links.length || typeof dialog.showModal !== 'function') return;

    const img = dialog.querySelector('[data-qr-img]');
    const title = dialog.querySelector('[data-qr-title]');
    const holder = dialog.querySelector('[data-qr-holder-text]');
    const save = dialog.querySelector('[data-qr-save]');
    let opener = null;

    links.forEach((link) =>
        link.addEventListener('click', (event) => {
            event.preventDefault();
            opener = link;
            title.textContent = link.dataset.qrBank;
            holder.textContent = link.dataset.qrHolder || '';
            img.src = link.href;
            img.alt = `QR Code ${link.dataset.qrBank}`;
            save.href = link.href;
            save.setAttribute('download', `QR-${link.dataset.qrBank}${link.href.match(/\.\w+$/)?.[0] || '.png'}`);
            dialog.showModal();
            document.documentElement.classList.add('qr-open');
            dialog.querySelector('[data-qr-close]').focus();
        }),
    );
    dialog.querySelectorAll('[data-qr-close]').forEach((button) => button.addEventListener('click', () => dialog.close()));
    // The backdrop: a click on the dialog element itself but outside its box (its padding is inside).
    dialog.addEventListener('click', (event) => {
        if (event.target !== dialog) return;
        const r = dialog.getBoundingClientRect();
        const inside = event.clientX >= r.left && event.clientX <= r.right && event.clientY >= r.top && event.clientY <= r.bottom;
        if (!inside) dialog.close();
    });
    dialog.addEventListener('close', () => {
        document.documentElement.classList.remove('qr-open');
        opener?.focus({ preventScroll: true });
    });
}

// The header's "หน้าแรก" link (/#welcome) shows the owner's letter in the middle of the screen,
// below the sticky header. A block taller than the space left sits just under the header so
// its heading is never cut. Without JS the browser jumps to the section (scroll-padding-top).
export function initWelcomeJump() {
    const section = document.getElementById('welcome');
    if (!section) return; // other pages: the link simply opens the home page
    const block = section.querySelector('.welcome-grid') || section;
    const header = document.querySelector('.site-header');
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const targetTop = () => {
        const headerHeight = header ? header.getBoundingClientRect().height : 0;
        const room = window.innerHeight - headerHeight;
        const box = block.getBoundingClientRect();
        const gap = box.height <= room ? (room - box.height) / 2 : 12;
        return Math.max(0, Math.round(window.scrollY + box.top - headerHeight - gap));
    };
    const go = (smooth) => window.scrollTo({ top: targetTop(), behavior: smooth && !reduce ? 'smooth' : 'auto' });

    document.querySelectorAll('a[data-nav-welcome]').forEach((link) =>
        link.addEventListener('click', (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
            event.preventDefault();
            document.querySelector('[data-menu-toggle][aria-expanded="true"]')?.click(); // close the phone menu
            if (location.hash !== '#welcome') history.pushState(null, '', '#welcome');
            requestAnimationFrame(() => {
                go(true);
                section.focus({ preventScroll: true });
            });
        }),
    );

    if (location.hash !== '#welcome') return;
    // Arriving from another page: place it now, again once fonts and the letter's 10-line cut
    // are settled, and once images have loaded, unless the visitor has scrolled meanwhile.
    let moved = false;
    const stop = () => (moved = true);
    ['wheel', 'touchstart', 'keydown'].forEach((type) => window.addEventListener(type, stop, { once: true, passive: true }));
    const settle = () => !moved && go(false);
    settle();
    document.fonts?.ready.then(() => requestAnimationFrame(settle));
    window.addEventListener('load', () => requestAnimationFrame(settle), { once: true });
}

// Copy buttons. navigator.clipboard exists only on secure pages (https or localhost), so a
// plain-http page falls back to a hidden textarea and execCommand('copy'). If both fail,
// the number next to the button is selected and the button asks to copy by hand.
export async function copyText(text) {
    if (navigator.clipboard?.writeText && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            // Permission refused: try the old way below.
        }
    }
    const area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.cssText = 'position:fixed;top:0;left:0;width:1px;height:1px;opacity:0;font-size:16px';
    document.body.append(area);
    const focused = document.activeElement;
    area.select();
    area.setSelectionRange(0, text.length);
    let ok = false;
    try {
        ok = document.execCommand('copy');
    } catch {
        ok = false;
    }
    area.remove();
    focused?.focus?.({ preventScroll: true });
    return ok;
}

// Select the shown number ([data-copy-text] in the button's row) so it can be copied by hand.
function selectNear(button) {
    const target = button.parentElement.querySelector('[data-copy-text]');
    if (!target) return;
    const range = document.createRange();
    range.selectNodeContents(target);
    const selection = window.getSelection();
    selection.removeAllRanges();
    selection.addRange(range);
}

// One listener for the whole page, so buttons added later (search results) copy too.
export function initCopyButtons() {
    const timers = new WeakMap();
    const show = (button, text, ok) => {
        clearTimeout(timers.get(button));
        // Icon-only button: keep the icon, show a tick (or the hint) as a tip, and read it out.
        if (button.classList.contains('is-icon')) {
            const status = button.nextElementSibling?.matches('[data-copy-status]') ? button.nextElementSibling : null;
            button.dataset.state = ok ? 'done' : 'manual';
            button.dataset.tip = text;
            if (status) status.textContent = text;
            timers.set(button, setTimeout(() => {
                delete button.dataset.state;
                delete button.dataset.tip;
                if (status) status.textContent = '';
            }, 2000));
            return;
        }
        button.dataset.copyLabel ??= button.textContent;
        button.textContent = text;
        timers.set(button, setTimeout(() => (button.textContent = button.dataset.copyLabel), 2000));
    };
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy]');
        if (!button) return;
        event.preventDefault(); // never toggles the account card it sits in
        if (await copyText(button.dataset.copy)) {
            show(button, button.dataset.copied, true);
        } else {
            selectNear(button);
            const touch = window.matchMedia('(pointer: coarse)').matches;
            show(button, (touch ? button.dataset.copyTouch : button.dataset.copyKeys) || 'Ctrl+C', false);
        }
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

// The real lines of a paragraph as the browser laid them out (one entry per line, by its
// middle), so mixed Thai/Latin lines of slightly different heights are still counted right.
function linesOf(p) {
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
}

// Wires a reading-view <dialog class="reader"> (close button, click beside the panel,
// progress bar) and returns the function that opens it at the top.
function setUpReader(reader) {
    const scroller = reader.querySelector('[data-reader-scroll]');
    const progress = reader.querySelector('[data-reader-progress]');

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

    return () => {
        reader.showModal();
        document.documentElement.classList.add('reader-open');
        scroller.scrollTop = 0;
        progress.style.transform = 'scaleX(0)';
    };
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

    const text = reader.querySelector('[data-reader-text]');
    let lastKey = '';

    const lineHeight = (el) => {
        const style = getComputedStyle(el);
        const px = parseFloat(style.lineHeight);
        return Number.isFinite(px) ? px : parseFloat(style.fontSize) * 1.9;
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

    const show = setUpReader(reader);
    section.querySelector('[data-welcome-open]').addEventListener('click', () => {
        if (!text.childElementCount) {
            [...body.children].forEach((p) => text.append(p.cloneNode(true)));
        }
        show();
    });

    measure();
    // Re-measure when the layout or text size changes, and once the web fonts have loaded.
    if ('ResizeObserver' in window) new ResizeObserver(measure).observe(section);
    document.fonts?.ready.then(() => {
        lastKey = '';
        measure();
    });
}

// Home "purposes": a card whose description runs past 5 lines shows 5 (the last ending in
// an ellipsis) and "อ่านต่อ", which opens the whole text in the same reading view as the
// owner's letter. Without JavaScript the cards show their full text.
const PURPOSE_LINES = 5;

export function initPurposeReader() {
    const grid = document.querySelector('[data-purpose]');
    const reader = document.querySelector('[data-purpose-reader]');
    if (!grid || !reader || typeof reader.showModal !== 'function') return;

    const cards = [...grid.querySelectorAll('[data-purpose-card]')].filter((card) => card.querySelector('[data-purpose-text]'));
    if (!cards.length) return;

    const number = reader.querySelector('[data-reader-number]');
    const title = reader.querySelector('[data-reader-title]');
    const text = reader.querySelector('[data-reader-text]');
    const show = setUpReader(reader);
    let lastKey = '';

    const measure = () => {
        const key = `${grid.clientWidth}|${getComputedStyle(document.documentElement).fontSize}`;
        if (key === lastKey) return;
        lastKey = key;

        // Measure every card unclamped first, then clamp, so one card's change cannot move another.
        const long = cards.map((card) => {
            card.querySelector('[data-purpose-text]').classList.remove('is-clamped');
            return linesOf(card.querySelector('[data-purpose-text]')).length > PURPOSE_LINES;
        });
        cards.forEach((card, i) => {
            card.querySelector('[data-purpose-text]').classList.toggle('is-clamped', long[i]);
            card.querySelector('[data-purpose-open]').hidden = !long[i];
        });
    };

    grid.addEventListener('click', (event) => {
        const card = event.target.closest('[data-purpose-open]')?.closest('[data-purpose-card]');
        if (!card) return;
        number.textContent = card.dataset.number;
        title.textContent = card.querySelector('[data-purpose-title]').textContent;
        text.replaceChildren(card.querySelector('[data-purpose-full]').content.cloneNode(true));
        show();
    });

    measure();
    if ('ResizeObserver' in window) new ResizeObserver(measure).observe(grid);
    document.fonts?.ready.then(() => {
        lastKey = '';
        measure();
    });
}