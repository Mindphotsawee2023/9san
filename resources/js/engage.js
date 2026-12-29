// Works box on a service page, the share bar of stories and courses, copy link on their cards,
// and the like button of courses and stories.
import { copyText } from './pages';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

function post(url) {
    return fetch(url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    }).then((response) => (response.ok ? response.json() : Promise.reject(response)));
}

const format = (template, values) => template.replace(/:(\w+)/g, (match, key) => (key in values ? values[key] : match));
const number = (value) => Number(value).toLocaleString('en-US');

// A long list in a box that shows a few items at a time (data-step-show: three works on a
// service page, ten scope lines); ▲▼ step one item, the line says which are in view.
export function initStepLists() {
    document.querySelectorAll('[data-step-list]').forEach((section) => {
        const box = section.querySelector('[data-step-box].is-scroll');
        const nav = section.querySelector('[data-step-nav]');
        if (!box || !nav) return;
        const show = Math.max(1, Number(section.dataset.stepShow) || 3);
        const items = [...box.querySelectorAll('[data-step-item]')];
        const prev = nav.querySelector('[data-step-prev]');
        const next = nav.querySelector('[data-step-next]');
        const range = nav.querySelector('[data-step-range]');
        nav.hidden = false;

        // Tall enough for the first `show` items plus the same space below them as above the first
        // (the scope list has padding inside the box; the works list has none), but never so tall
        // that the next item starts to show.
        const fit = () => {
            const last = items[show - 1];
            if (last) {
                const top = box.getBoundingClientRect().top - box.scrollTop;
                const above = items[0].getBoundingClientRect().top - top;
                const bottom = last.getBoundingClientRect().bottom - top;
                const following = items[show] ? items[show].getBoundingClientRect().top - top : Infinity;
                box.style.setProperty('--step-height', `${Math.floor(Math.min(bottom + above + 2, following))}px`);
            }
            update();
        };
        // The item whose top is nearest the top of the box (at the very end that is the last screenful's first).
        const firstVisible = () => {
            let best = 0;
            items.forEach((item, index) => {
                const gap = Math.abs(item.offsetTop - items[0].offsetTop - box.scrollTop);
                if (gap < Math.abs(items[best].offsetTop - items[0].offsetTop - box.scrollTop)) best = index;
            });
            return best;
        };
        const update = () => {
            const first = firstVisible();
            const atEnd = box.scrollTop + box.clientHeight >= box.scrollHeight - 4;
            const from = atEnd ? Math.max(1, items.length - show + 1) : first + 1;
            range.textContent = format(nav.dataset.textRange, { from, to: Math.min(items.length, from + show - 1), total: items.length });
            prev.disabled = box.scrollTop <= 2;
            next.disabled = atEnd;
        };
        const go = (step) => {
            const target = items[Math.min(items.length - 1, Math.max(0, firstVisible() + step))];
            box.scrollTo({ top: target.offsetTop - items[0].offsetTop });
        };

        prev.addEventListener('click', () => go(-1));
        next.addEventListener('click', () => go(1));
        let ticking = false;
        box.addEventListener('scroll', () => {
            if (ticking) return;
            ticking = true;
            requestAnimationFrame(() => {
                ticking = false;
                update();
            });
        }, { passive: true });
        window.addEventListener('resize', fit);
        box.querySelectorAll('img').forEach((img) => img.addEventListener('load', fit, { once: true }));
        fit();
    });
}

// Share bar: the phone's share sheet where there is one, LINE / Facebook links, and copy link.
// Each share is reported once; the page's share count goes up when the server counted it.
export function initShare() {
    document.querySelectorAll('[data-share]').forEach((bar) => {
        const status = bar.querySelector('[data-share-status]');
        const native = bar.querySelector('[data-share-native]');
        const copy = bar.querySelector('[data-share-copy]');
        const url = bar.dataset.shareUrl;
        let reported = false;

        const report = () => {
            if (reported) return;
            reported = true;
            post(bar.dataset.shareReport)
                .then(({ count }) => {
                    document.querySelectorAll('[data-share-count]').forEach((el) => {
                        el.textContent = format(el.dataset.textCount || ':count', { count: number(count) });
                    });
                })
                .catch(() => {
                    reported = false;
                });
        };
        const say = (text) => {
            status.textContent = text;
            clearTimeout(say.timer);
            say.timer = setTimeout(() => (status.textContent = ''), 4000);
        };

        if (native && navigator.share) {
            native.hidden = false;
            native.addEventListener('click', async () => {
                try {
                    await navigator.share({ title: bar.dataset.shareTitle, url });
                    report();
                } catch {
                    // Closed without sharing: nothing to count.
                }
            });
        }
        bar.querySelectorAll('[data-share-via]').forEach((link) => link.addEventListener('click', report));

        // Copy works on plain http too (copyText falls back to the old way); if even that fails,
        // the link is shown in a box to copy by hand.
        if (copy) {
            copy.hidden = false;
            copy.addEventListener('click', async () => {
                if (await copyText(url)) {
                    say(bar.dataset.textCopied);
                    flash(copy);
                    report();
                } else {
                    say(bar.dataset.textCopyFailed);
                    window.prompt(bar.dataset.textCopyFailed, url);
                }
            });
        }
    });
}

// The button says "Copied" with a tick for a moment, then goes back to its own label.
const flashTimers = new WeakMap();
function flash(button) {
    const label = button.querySelector('[data-copy-label]');
    const icon = button.querySelector('[data-copy-icon]');
    if (!label) return;
    button.dataset.copyIdle ??= label.textContent;
    label.textContent = button.dataset.textDone;
    button.classList.add('is-done');
    if (icon) icon.dataset.state = 'done';
    clearTimeout(flashTimers.get(button));
    flashTimers.set(button, setTimeout(() => {
        label.textContent = button.dataset.copyIdle;
        button.classList.remove('is-done');
        if (icon) icon.dataset.state = '';
    }, 2500));
}

// Copy link on story and course cards. One listener for the page, so cards the story search
// swaps in work too. A copy is reported as a share once per card; the card's count follows.
export function initCardCopy() {
    const reported = new Set();
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy-link]');
        if (!button) return;
        const url = button.dataset.copyUrl;
        if (!(await copyText(url))) {
            window.prompt(button.dataset.textCopyFailed, url);
            return;
        }
        flash(button);
        const report = button.dataset.shareReport;
        if (!report || reported.has(report)) return;
        reported.add(report);
        post(report)
            .then(({ count }) => {
                const target = button.closest('article')?.querySelector('[data-card-share]');
                if (target) target.textContent = number(count);
            })
            .catch(() => reported.delete(report));
    });
}

// Like button: toggles without reloading; the form still works on its own without JavaScript.
export function initLike() {
    document.querySelectorAll('[data-like]').forEach((form) => {
        const button = form.querySelector('[data-like-button]');
        const label = form.querySelector('[data-like-label]');
        const count = form.querySelector('[data-like-count]');
        let busy = false;

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (busy) return;
            busy = true;
            button.setAttribute('aria-busy', 'true');
            post(form.action)
                .then(({ liked, count: total }) => {
                    button.classList.toggle('is-liked', liked);
                    button.setAttribute('aria-pressed', String(liked));
                    label.textContent = liked ? form.dataset.textLiked : form.dataset.textLike;
                    count.textContent = format(form.dataset.textCount, { count: number(total) });
                    document.querySelectorAll('[data-like-stat]').forEach((el) => {
                        el.textContent = format(el.dataset.textCount || ':count', { count: number(total) });
                    });
                    if (liked) {
                        button.classList.remove('is-popping');
                        void button.offsetWidth;
                        button.classList.add('is-popping');
                    }
                })
                .catch(() => form.submit())
                .finally(() => {
                    busy = false;
                    button.removeAttribute('aria-busy');
                });
        });
    });
}
