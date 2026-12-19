// Stories page: the search box filters as the visitor types, and page links swap in the
// next page, both without reloading. The server sends the cards and page links back as
// HTML (?partial=1); the address keeps ?q= and ?page= so a result can be shared or reloaded.
const DEBOUNCE_MS = 300;

export function initStories() {
    const form = document.querySelector('[data-story-search]');
    const results = document.querySelector('[data-story-results]');
    if (!results) return;

    const input = form?.querySelector('[data-story-input]');
    const clear = form?.querySelector('[data-story-clear]');
    const count = document.querySelector('[data-story-count]');
    const base = form?.action || window.location.pathname;
    let timer = 0;
    let controller = null;
    let lastQuery = input ? input.value.trim() : '';

    const addressFor = (query, page) => {
        const url = new URL(base, window.location.origin);
        if (query) url.searchParams.set('q', query);
        if (page > 1) url.searchParams.set('page', String(page));
        return url;
    };

    const load = async (url, { push = false, scroll = false } = {}) => {
        controller?.abort();
        controller = new AbortController();
        const request = new URL(url);
        request.searchParams.set('partial', '1');
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(request, { headers: { Accept: 'application/json' }, signal: controller.signal });
            if (!response.ok) return; // keep what is shown (e.g. too many requests)
            const data = await response.json();
            results.innerHTML = data.html;
            if (count) count.textContent = data.count;
            const address = new URL(url);
            address.searchParams.delete('partial');
            if (push) history.pushState(null, '', address);
            else history.replaceState(null, '', address);
            if (scroll) {
                const smooth = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                results.scrollIntoView({ behavior: smooth ? 'smooth' : 'auto', block: 'start' });
            }
        } catch (error) {
            if (error.name !== 'AbortError') console.warn(error);
        } finally {
            results.removeAttribute('aria-busy');
        }
    };

    const search = () => {
        const query = input.value.trim();
        clear.hidden = input.value === '';
        if (query === lastQuery) return;
        lastQuery = query;
        load(addressFor(query, 1));
    };

    if (input) {
        input.addEventListener('input', () => {
            clear.hidden = input.value === '';
            clearTimeout(timer);
            timer = setTimeout(search, DEBOUNCE_MS);
        });
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            clearTimeout(timer);
            search();
        });
        clear.addEventListener('click', () => {
            input.value = '';
            input.focus();
            search();
        });
    }

    results.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-story-page], a[data-story-reset]');
        if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
        event.preventDefault();
        if (link.hasAttribute('data-story-reset') && input) {
            input.value = '';
            lastQuery = '';
            clear.hidden = true;
        }
        load(new URL(link.href), { push: true, scroll: link.hasAttribute('data-story-page') });
    });

    // Back and forward between pages show the page the address names.
    window.addEventListener('popstate', () => {
        const query = new URLSearchParams(window.location.search).get('q') || '';
        if (input) {
            input.value = query;
            lastQuery = query;
            clear.hidden = query === '';
        }
        load(new URL(window.location.href));
    });
}
