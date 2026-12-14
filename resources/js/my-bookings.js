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

// ---------------------------------------------------------------- my bookings

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = text;
    return node;
}

export function initMyBookings() {
    const root = document.querySelector('[data-my-bookings]');
    if (!root) return;

    const t = root.dataset;
    const list = root.querySelector('[data-list]');
    const empty = root.querySelector('[data-empty]');

    function render(tickets, fresh = {}, offline = false) {
        list.replaceChildren();
        empty.hidden = tickets.length > 0;

        tickets.forEach((saved) => {
            const live = fresh[saved.code];
            const item = el('li', 'ticket');
            const top = el('div', 'ticket-top');
            top.append(el('span', 'ticket-kind', live?.kind_label ?? saved.kindLabel));
            const chip = el('span', 'status-chip', live ? live.status_label : offline ? t.textOffline : t.textChecking);
            chip.dataset.state = live ? live.status_state : '';
            top.append(chip);
            item.append(top, el('strong', 'ticket-code', saved.code), el('span', 'ticket-title', live?.title ?? saved.title));

            const when = [live?.date_text ?? saved.dateText, live?.time_text ?? saved.timeText].filter(Boolean).join(' · ');
            if (when) item.append(el('span', 'ticket-when', when));
            if (live?.payment_label) item.append(el('span', 'ticket-meta', live.payment_label));
            if (live === null) item.append(el('span', 'ticket-meta', t.textUnknown));

            const remove = el('button', 'ticket-remove', t.textRemove);
            remove.type = 'button';
            remove.addEventListener('click', () => {
                const rest = readTickets().filter((x) => x.code !== saved.code);
                writeTickets(rest);
                render(rest, fresh, offline);
            });
            item.append(remove);
            list.append(item);
        });
    }

    async function refresh() {
        const tickets = readTickets();
        render(tickets);
        if (!tickets.length) return;

        try {
            const response = await fetch(t.statusUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ items: tickets.map(({ code, phone }) => ({ code, phone })) }),
            });
            if (!response.ok) throw new Error(String(response.status));
            const { items } = await response.json();
            // Codes the server did not return are marked as not found (null).
            const fresh = Object.fromEntries(tickets.map((x) => [x.code, items[x.code] ?? null]));
            render(tickets, fresh);
        } catch {
            render(tickets, {}, true);
        }
    }

    refresh();
}
