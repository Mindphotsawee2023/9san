// "Keep your code" buttons on confirmation pages, and the on-device "my bookings" list.
// Saved tickets live only in this browser (localStorage); the server is asked for
// fresh status with code + phone, so a code alone reveals nothing.

const STORE_KEY = 'moments.tickets';
const MAX_TICKETS = 20;

export function readTickets() {
    try {
        const list = JSON.parse(localStorage.getItem(STORE_KEY) || '[]');
        return Array.isArray(list) ? list : [];
    } catch {
        return [];
    }
}

function writeTickets(list) {
    try {
        localStorage.setItem(STORE_KEY, JSON.stringify(list.slice(0, MAX_TICKETS)));
        return true;
    } catch {
        return false;
    }
}

function saveTicket(ticket) {
    const others = readTickets().filter((t) => t.code !== ticket.code);
    const { text, lookupUrl, ...stored } = ticket;
    return writeTickets([stored, ...others]);
}

// ---------------------------------------------------------------- keep code

function icsDate(iso) {
    return new Date(iso).toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, '');
}

function icsEscape(value) {
    return String(value).replace(/\\/g, '\\\\').replace(/\n/g, '\\n').replace(/[,;]/g, (m) => `\\${m}`);
}

function download(blob, filename) {
    const url = URL.createObjectURL(blob);
    const link = Object.assign(document.createElement('a'), { href: url, download: filename });
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

function calendarFile(ticket) {
    const lines = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//Moments along the way//TH',
        'BEGIN:VEVENT',
        `UID:${ticket.code}@moments`,
        `DTSTAMP:${icsDate(new Date().toISOString())}`,
        `DTSTART:${icsDate(ticket.start)}`,
        `DTEND:${icsDate(ticket.end || ticket.start)}`,
        `SUMMARY:${icsEscape(`${ticket.title} (${ticket.code})`)}`,
        `DESCRIPTION:${icsEscape(`${ticket.text.codeLabel}: ${ticket.code}\n${ticket.lines.join('\n')}\n${ticket.lookupUrl}`)}`,
        'LOCATION:Moments along the way',
        'BEGIN:VALARM',
        'TRIGGER:-P1D',
        'ACTION:DISPLAY',
        `DESCRIPTION:${icsEscape(ticket.title)}`,
        'END:VALARM',
        'END:VEVENT',
        'END:VCALENDAR',
    ];
    return new Blob([lines.join('\r\n')], { type: 'text/calendar;charset=utf-8' });
}

function cssVar(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
}

// Wrap text to a width; Thai has no spaces, so fall back to breaking by character.
function wrap(ctx, text, maxWidth) {
    const out = [];
    let line = '';
    for (const char of Array.from(text)) {
        const next = line + char;
        if (ctx.measureText(next).width > maxWidth && line) {
            out.push(line);
            line = char.trimStart();
        } else {
            line = next;
        }
    }
    if (line) out.push(line);
    return out;
}

async function ticketImage(ticket) {
    await document.fonts?.ready;
    const scale = 2;
    const width = 540;
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    const body = cssVar('--font-body') || 'sans-serif';
    const heading = cssVar('--font-heading') || body;

    // Measure first, then draw at the final height.
    ctx.font = `500 19px ${body}`;
    const detail = ticket.lines.flatMap((l) => wrap(ctx, l, width - 80));
    const height = 300 + detail.length * 30;
    canvas.width = width * scale;
    canvas.height = height * scale;
    ctx.scale(scale, scale);

    ctx.fillStyle = cssVar('--header') || '#3a2419';
    ctx.fillRect(0, 0, width, height);
    ctx.fillStyle = cssVar('--surface') || '#fffdf8';
    ctx.beginPath();
    ctx.roundRect(20, 70, width - 40, height - 90, 22);
    ctx.fill();

    ctx.fillStyle = cssVar('--header-ink') || '#fff6ea';
    ctx.font = `500 22px ${heading}`;
    ctx.fillText('Moments along the way', 32, 46);

    ctx.fillStyle = cssVar('--muted') || '#5b6a60';
    ctx.font = `600 16px ${body}`;
    ctx.fillText(`${ticket.kindLabel} · ${ticket.text.codeLabel}`, 40, 112);

    ctx.fillStyle = cssVar('--heading') || '#1e4132';
    ctx.font = `700 38px ${body}`;
    ctx.fillText(ticket.code, 40, 162);

    ctx.strokeStyle = cssVar('--border') || '#e6dcc8';
    ctx.setLineDash([6, 6]);
    ctx.beginPath();
    ctx.moveTo(40, 188);
    ctx.lineTo(width - 40, 188);
    ctx.stroke();
    ctx.setLineDash([]);

    ctx.fillStyle = cssVar('--text') || '#3d4f44';
    ctx.font = `500 19px ${body}`;
    detail.forEach((line, i) => ctx.fillText(line, 40, 226 + i * 30));

    ctx.fillStyle = cssVar('--muted') || '#5b6a60';
    ctx.font = `400 14px ${body}`;
    ctx.fillText(`${ticket.text.footer} ${ticket.lookupUrl}`, 40, height - 40);

    return new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
}

function shareText(ticket) {
    return `${ticket.text.shareText}\n${ticket.text.codeLabel}: ${ticket.code}\n${ticket.lines.join('\n')}\n${ticket.lookupUrl}`;
}

export function initKeepCode() {
    const box = document.querySelector('[data-keep-code]');
    if (!box) return;

    const ticket = JSON.parse(box.querySelector('[data-ticket]').textContent);
    const status = box.querySelector('[data-keep-status]');
    const say = (message) => {
        status.textContent = message;
    };

    if (saveTicket(ticket)) box.querySelector('[data-saved-note]').hidden = false;

    const actions = {
        async copy() {
            try {
                await navigator.clipboard.writeText(ticket.code);
                say(ticket.text.copied);
            } catch {
                say(ticket.text.copyFailed);
            }
        },
        async image() {
            const blob = await ticketImage(ticket);
            const file = new File([blob], `${ticket.code}.png`, { type: 'image/png' });
            // On phones, the share sheet offers "Save image" straight to the photo album.
            if (navigator.canShare?.({ files: [file] })) {
                try {
                    await navigator.share({ files: [file], title: ticket.code });
                    return;
                } catch (error) {
                    if (error.name === 'AbortError') return;
                }
            }
            download(blob, `${ticket.code}.png`);
            say(ticket.text.imageSaved);
        },
        calendar() {
            download(calendarFile(ticket), `${ticket.code}.ics`);
        },
        async share() {
            const text = shareText(ticket);
            if (navigator.share) {
                try {
                    await navigator.share({ title: ticket.text.shareText, text });
                    return;
                } catch (error) {
                    if (error.name === 'AbortError') return;
                }
            }
            window.open(`https://line.me/R/share?text=${encodeURIComponent(text)}`, '_blank', 'noopener');
        },
    };

    box.querySelectorAll('[data-action]').forEach((button) =>
        button.addEventListener('click', () => actions[button.dataset.action]?.()),
    );
}

// ---------------------------------------------------------------- check my booking

const REFRESH_MS = 15_000;
const TYPE_DELAY_MS = 400;

/** Same rules as App\Support\BookingSearch::detect(). */
function searchType(query) {
    const q = query.trim();
    if (/^[A-Za-z]{2,4}-/.test(q)) return 'code';
    if (/^[+\d\s().-]+$/.test(q)) return q.replace(/\D/g, '').length ? 'phone' : null;
    return [...q].length >= 3 ? 'name' : null;
}

/**
 * Results that do not fit become a slider of their own: down the column on a wide
 * screen (the search stays put), across the screen on a phone. CSS sets the direction.
 */
function initSlider(scope) {
    const list = scope.querySelector('[data-track-list]');
    const nav = scope.querySelector('[data-track-nav]');
    if (!list || !nav) return;

    const cards = () => [...list.querySelectorAll('[data-track-card]')];
    // The phone layout lays the cards out in columns; the wide layout stacks them in rows.
    const across = () => getComputedStyle(list).gridAutoFlow.startsWith('column');
    // The list is position: relative, so offsets are measured from its own top-left.
    const offset = (card) => (across() ? card.offsetLeft : card.offsetTop);
    const position = () => (across() ? list.scrollLeft : list.scrollTop);
    const current = () => {
        const at = position() + 8;
        return Math.max(0, cards().findLastIndex((card) => offset(card) <= at));
    };
    const update = () => {
        const overflow = across() ? list.scrollWidth > list.clientWidth + 1 : list.scrollHeight > list.clientHeight + 1;
        nav.hidden = !overflow;
        list.classList.toggle('is-sliding', overflow);
        const end = across()
            ? list.scrollLeft + list.clientWidth >= list.scrollWidth - 2
            : list.scrollTop + list.clientHeight >= list.scrollHeight - 2;
        const index = end ? cards().length - 1 : current();
        nav.querySelector('[data-track-count]').textContent = `${index + 1} / ${cards().length}`;
        nav.querySelector('[data-track-prev]').disabled = index === 0;
        nav.querySelector('[data-track-next]').disabled = index >= cards().length - 1;
    };
    const go = (step) => {
        const target = cards()[Math.min(cards().length - 1, Math.max(0, current() + step))];
        list.scrollTo({ [across() ? 'left' : 'top']: offset(target), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    };

    nav.querySelector('[data-track-prev]').addEventListener('click', () => go(-1));
    nav.querySelector('[data-track-next]').addEventListener('click', () => go(1));
    list.addEventListener('scroll', () => requestAnimationFrame(update), { passive: true });
    new ResizeObserver(update).observe(list);
    update();
}

export function initLookup() {
    const root = document.querySelector('[data-lookup]');
    if (!root) return;

    const t = root.dataset;
    const form = root.querySelector('[data-lookup-form]');
    const input = root.querySelector('[data-lookup-input]');
    const badge = root.querySelector('[data-lookup-type]');
    const results = root.querySelector('[data-lookup-results]');
    const savedBox = root.querySelector('[data-lookup-saved]');
    const announcer = root.querySelector('[data-lookup-announce]');

    let mode = input.value.trim() ? 'search' : 'idle'; // what the results show: search | saved | idle
    let shownQuery = input.value.trim();
    let lastHtml = '';
    let lastLoad = Date.now();
    let request = 0;
    let timer = null;

    function showType() {
        const type = searchType(input.value);
        badge.hidden = !type;
        badge.textContent = type ? t[`type${type[0].toUpperCase()}${type.slice(1)}`] : '';
    }

    function note(text) {
        const box = document.createElement('div');
        box.className = 'lookup-note';
        box.setAttribute('role', 'status');
        box.textContent = text;
        results.replaceChildren(box);
        lastHtml = '';
    }

    /** Each card's status and current step, by booking code (a slip check moves the step, not always the status). */
    function statuses() {
        const map = new Map();
        results.querySelectorAll('[data-track-card]').forEach((card) => {
            const status = card.querySelector('.status-chip')?.textContent.trim() ?? '';
            const step = card.querySelector('[aria-current="step"] b')?.textContent.trim() ?? '';
            map.set(card.dataset.code, { status, step });
        });
        return map;
    }

    /**
     * Swap in new cards, keeping the slider where it was on a quiet refresh.
     * On a quiet refresh, cards whose status changed are highlighted and named
     * once for screen readers, instead of the whole list being read out again.
     */
    function show(html, quiet) {
        if (quiet && html === lastHtml) return;
        const list = results.querySelector('[data-track-list]');
        const keep = quiet && list ? { left: list.scrollLeft, top: list.scrollTop } : null;
        const before = quiet ? statuses() : null;
        if (quiet) results.setAttribute('aria-live', 'off');
        results.innerHTML = html;
        lastHtml = html;
        if (mode === 'saved') addRemoveButtons();
        if (keep) results.querySelector('[data-track-list]')?.scrollTo(keep);
        initSlider(results);
        if (quiet) {
            markChanged(before);
            requestAnimationFrame(() => results.setAttribute('aria-live', 'polite'));
        }
    }

    function markChanged(before) {
        const messages = [];
        statuses().forEach((now, code) => {
            const was = before.get(code);
            if (!was || (was.status === now.status && was.step === now.step)) return;
            results.querySelector(`[data-track-card][data-code="${CSS.escape(code)}"]`)?.classList.add('is-updated');
            messages.push(t.textUpdated.replace(':code', code).replace(':status', was.status !== now.status ? now.status : now.step));
        });
        if (messages.length && announcer) {
            announcer.textContent = '';
            requestAnimationFrame(() => { announcer.textContent = messages.join(' · '); });
        }
    }

    async function load(url, options, quiet) {
        const mine = ++request;
        lastLoad = Date.now();
        if (!quiet) results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json', ...(options?.headers ?? {}) }, ...options });
            if (mine !== request) return;
            if (response.status === 429) {
                if (!quiet) note(t.textBusy);
                return;
            }
            if (!response.ok) throw new Error(String(response.status));
            show((await response.json()).html, quiet);
        } catch {
            if (mine === request && !quiet) note(t.textError);
        } finally {
            if (mine === request) results.setAttribute('aria-busy', 'false');
        }
    }

    function search(query, quiet = false) {
        mode = 'search';
        shownQuery = query;
        history.replaceState(null, '', `${location.pathname}?q=${encodeURIComponent(query)}`);
        return load(`${t.findUrl}?q=${encodeURIComponent(query)}`, undefined, quiet);
    }

    function loadSaved(quiet = false) {
        const tickets = readTickets();
        savedBox.hidden = tickets.length === 0;
        savedBox.querySelector('[data-lookup-saved-count]').textContent = tickets.length;
        if (!tickets.length) return Promise.resolve();
        mode = 'saved';
        return load(t.statusUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            body: JSON.stringify({ items: tickets.map(({ code, phone }) => ({ code, phone })) }),
        }, quiet);
    }

    function addRemoveButtons() {
        results.querySelectorAll('[data-track-card]').forEach((card) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'ticket-remove';
            button.textContent = t.textRemove;
            button.addEventListener('click', () => {
                writeTickets(readTickets().filter((x) => x.code !== card.dataset.code));
                loadSaved().then(() => {
                    if (!readTickets().length) location.reload();
                });
            });
            card.append(button);
        });
    }

    input.addEventListener('input', () => {
        showType();
        clearTimeout(timer);
        const query = input.value.trim();
        if (query === shownQuery) return;
        if (query === '') {
            shownQuery = '';
            history.replaceState(null, '', location.pathname);
            if (readTickets().length) loadSaved();
            return;
        }
        if ([...query].length < 3) return;
        timer = setTimeout(() => search(query), TYPE_DELAY_MS);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(timer);
        const query = input.value.trim();
        if (query) search(query);
    });

    root.querySelector('[data-lookup-show-saved]').addEventListener('click', () => {
        input.value = '';
        shownQuery = '';
        showType();
        history.replaceState(null, '', location.pathname);
        loadSaved();
    });

    // Statuses move on while the page is open: refresh quietly every 15 seconds, only while it is seen.
    const refresh = () => {
        if (document.visibilityState !== 'visible' || Date.now() - lastLoad < REFRESH_MS - 1000) return;
        if (mode === 'search' && shownQuery) search(shownQuery, true);
        else if (mode === 'saved') loadSaved(true);
    };
    setInterval(refresh, REFRESH_MS);
    document.addEventListener('visibilitychange', refresh);

    showType();
    if (mode === 'search') {
        lastHtml = results.innerHTML;
        initSlider(results);
        const tickets = readTickets();
        savedBox.hidden = tickets.length === 0;
        savedBox.querySelector('[data-lookup-saved-count]').textContent = tickets.length;
    } else {
        loadSaved();
    }
}
