// Booking form: keeps area status, open slots and the price summary in step with
// the chosen date and area. The server re-checks everything on submit.

export function initReserve() {
    const form = document.getElementById('reserve-form');
    if (!form) return;

    const t = form.dataset;
    const dateInput = form.querySelector('#date');
    const guests = form.querySelector('#guests');
    const dayStatus = form.querySelector('[data-day-status]');
    const areaInputs = [...form.querySelectorAll('input[name="area_id"]')];
    const slotInputs = [...form.querySelectorAll('input[name="time_slot_id"]')];
    const quickDates = [...form.querySelectorAll('[data-date]')];
    const petFields = form.querySelector('[data-pet-fields]');
    const petCount = form.querySelector('#pet_count');
    const sums = (key) => document.querySelectorAll(`[data-sum="${key}"]`);

    const money = new Intl.NumberFormat(t.locale);
    const longDate = new Intl.DateTimeFormat(t.locale, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    const shortDate = new Intl.DateTimeFormat(t.locale, { weekday: 'long', day: 'numeric', month: 'long' });
    const parseDay = (value) => new Date(`${value}T00:00:00`);

    let data = null; // last availability response
    let request = 0;

    sizeAreaGrid(form.querySelector('[data-area-grid].is-scroll'));

    const selectedArea = () => areaInputs.find((input) => input.checked);
    const selectedSlot = () => slotInputs.find((input) => input.checked);

    function setText(nodes, text) {
        nodes.forEach((node) => (node.textContent = text));
    }

    function renderAreaStatus() {
        if (!data) return;
        areaInputs.forEach((input) => {
            const info = data.areas[input.value];
            const chip = form.querySelector(`[data-area-status="${input.value}"]`);
            if (!info || !chip) return;
            const open = Object.values(info.slots).filter(Boolean).length;
            chip.dataset.state = info.reason ? 'closed' : open ? 'open' : 'full';
            chip.textContent = info.reason || (open ? t.textOpen.replace(':count', open) : t.textFull);
        });
        setText(document.querySelectorAll('[data-status-date]'), shortDate.format(parseDay(data.date)));
    }

    function renderSlots() {
        const area = selectedArea();
        const info = area && data ? data.areas[area.value] : null;

        // A shared area shows the seats left in each open slot; an exclusive one only open or full.
        const shared = area?.dataset.shared === '1';
        slotInputs.forEach((input) => {
            const open = info ? Boolean(info.slots[input.value]) : true;
            input.disabled = !open;
            if (!open && input.checked) input.checked = false;

            const seats = input.closest('label').querySelector('[data-slot-seats]');
            const left = info?.seats?.[input.value];
            seats.hidden = !(shared && open && left !== undefined);
            if (!seats.hidden) seats.textContent = t.textSeats.replace(':count', left);
        });

        if (!area) {
            dayStatus.textContent = t.textPickArea;
            dayStatus.dataset.state = '';
        } else if (info?.reason) {
            dayStatus.textContent = info.reason;
            dayStatus.dataset.state = 'closed';
        } else if (info && !Object.values(info.slots).some(Boolean)) {
            dayStatus.textContent = t.textNoSlot;
            dayStatus.dataset.state = 'closed';
        } else {
            dayStatus.textContent = t.textSlotOpen;
            dayStatus.dataset.state = 'open';
        }
    }

    // No more people than the area holds, nor than the seats left in the chosen slot.
    function renderGuests() {
        const area = selectedArea();
        let max = Number(area?.dataset.capacity || guests.dataset.max);
        const left = area && data ? data.areas[area.value]?.seats?.[selectedSlot()?.value] : undefined;
        if (left > 0) max = Math.min(max, left);
        [...guests.options].forEach((option) => {
            option.disabled = Number(option.value) > max;
        });
        if (Number(guests.value) > max) guests.value = String(max);
    }

    function renderSummary() {
        const area = selectedArea();
        const slot = selectedSlot();
        const count = Number(guests.value);

        setText(sums('area'), area?.dataset.name || '—');
        setText(sums('date'), dateInput.value ? longDate.format(parseDay(dateInput.value)) : '—');
        setText(sums('slot'), slot?.dataset.label || '—');
        setText(sums('guests'), `${count} ${t.textPerson}`);
        setText(sums('total'), slot ? `${money.format(Number(slot.dataset.price) * count)} ${t.textBaht}` : '—');
        renderAccounts();
    }

    // Payment accounts: only the chosen area's cards are shown and can be submitted.
    // With one account it is picked for the customer. Required only when there is a price.
    const payCards = [...form.querySelectorAll('.pay-card[data-areas]')];
    const payHint = form.querySelector('[data-pay-hint]');
    const payNone = form.querySelector('[data-pay-none]');

    function renderAccounts() {
        if (!payCards.length) return;
        const area = selectedArea()?.value;
        const slot = selectedSlot();
        const needsPayment = !slot || Number(slot.dataset.price) * Number(guests.value) > 0;
        const visible = payCards.filter((card) => area && card.dataset.areas.split(',').includes(area));

        payCards.forEach((card) => {
            const input = card.querySelector('input');
            const show = visible.includes(card);
            card.hidden = !show;
            input.disabled = !show;
            input.required = show && needsPayment;
            if (!show) input.checked = false;
        });
        if (visible.length === 1) visible[0].querySelector('input').checked = true;
        if (payHint) payHint.hidden = Boolean(area);
        if (payNone) payNone.hidden = !area || visible.length > 0;
        // The bank buttons (initPayChoice) follow the cards left for this area.
        form.querySelector('[data-pay-choice]')?.dispatchEvent(new Event('pay:refresh'));
    }

    function renderAll() {
        renderAreaStatus();
        renderSlots();
        renderGuests();
        renderSummary();
    }

    async function loadAvailability() {
        const value = dateInput.value;
        quickDates.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.date === value)));
        if (!value) return;

        const id = ++request;
        dayStatus.textContent = t.textLoading;
        dayStatus.dataset.state = '';
        try {
            const response = await fetch(`${t.availabilityUrl}?date=${encodeURIComponent(value)}`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error(String(response.status));
            const json = await response.json();
            if (id !== request) return; // a newer date was picked meanwhile
            data = json;
            renderAll();
        } catch {
            if (id !== request) return;
            dayStatus.textContent = t.textError;
            dayStatus.dataset.state = 'closed';
        }
    }

    dateInput.addEventListener('change', loadAvailability);
    quickDates.forEach((button) =>
        button.addEventListener('click', () => {
            dateInput.value = button.dataset.date;
            loadAvailability();
        }),
    );
    areaInputs.forEach((input) => input.addEventListener('change', renderAll));
    slotInputs.forEach((input) =>
        input.addEventListener('change', () => {
            renderGuests();
            renderSummary();
        }),
    );
    guests.addEventListener('change', renderSummary);

    form.querySelectorAll('input[name="has_pets"]').forEach((input) =>
        input.addEventListener('change', () => {
            const yes = form.querySelector('input[name="has_pets"]:checked')?.value === 'yes';
            petFields.hidden = !yes;
            petCount.required = yes;
        }),
    );

    document.body.classList.add('has-mobile-bar');
    renderSummary();
    loadAvailability();
}

// More than four areas: the box is as tall as the rows holding the first four cards
// plus half of the next row, so it is plain that it scrolls. Measured from the cards,
// so it holds for any number of columns and for photos or no photos.
function sizeAreaGrid(grid) {
    if (!grid) return;
    const cards = [...grid.children];

    const measure = () => {
        const top = cards[0].offsetTop;
        const fourth = cards[3];
        const next = cards.find((card) => card.offsetTop > fourth.offsetTop + 1);
        if (!next) {
            grid.style.removeProperty('--area-max');
            return;
        }
        const height = next.offsetTop - top + next.offsetHeight * 0.45;
        grid.style.setProperty('--area-max', `${Math.round(height)}px`);
    };

    measure();
    new ResizeObserver(measure).observe(grid);
    grid.querySelectorAll('img').forEach((img) => img.addEventListener('load', measure, { once: true }));

    // The radio is a hidden dot in the card's corner: bring the whole card into the box.
    grid.addEventListener('focusin', (event) => {
        const card = event.target.closest('.area-card');
        if (!card) return;
        const top = card.offsetTop - cards[0].offsetTop;
        if (top < grid.scrollTop) grid.scrollTop = top;
        else if (top + card.offsetHeight > grid.scrollTop + grid.clientHeight) grid.scrollTop = top + card.offsetHeight - grid.clientHeight + 4;
    });

    // A choice kept from a failed submit may sit below the fold of the box.
    const checked = grid.querySelector('input:checked')?.closest('.area-card');
    if (checked && checked.offsetTop - cards[0].offsetTop + checked.offsetHeight > grid.clientHeight) {
        grid.scrollTop = checked.offsetTop - cards[0].offsetTop;
    }
}
