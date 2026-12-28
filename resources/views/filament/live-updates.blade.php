{{--
    Live admin pages (App\Http\Controllers\Admin\LiveUpdatesController): every 10 seconds, while
    the tab is visible, ask whether anything changed. If so, refresh the menu badges, tables,
    record pages and dashboard numbers, and pop up new bell notifications.
    A refresh waits while a dialog is open or someone is typing, so no work in progress is disturbed.
--}}
<style>
    @keyframes live-bump { 0%, 100% { transform: scale(1); } 40% { transform: scale(1.35); } }
    .live-bump { animation: live-bump .6s ease-in-out 2; }
    @media (prefers-reduced-motion: reduce) { .live-bump { animation: none; outline: 2px solid currentColor; outline-offset: 2px; } }
</style>
<script>
    (() => {
        if (window.__adminLive) return;
        window.__adminLive = true;

        const url = @json(route('filament.admin.live'));
        const EVERY_MS = 10000;
        let sig = null;
        let since = null;
        let busy = false;
        let stopped = false;
        const shown = new Set();

        const badges = () => {
            const counts = {};
            document.querySelectorAll('.fi-sidebar-nav a[href]').forEach((link) => {
                counts[link.getAttribute('href')] = Number(link.querySelector('.fi-badge')?.textContent.trim() || 0);
            });
            return counts;
        };

        const bump = (before) => {
            document.querySelectorAll('.fi-sidebar-nav a[href]').forEach((link) => {
                const badge = link.querySelector('.fi-badge');
                const now = Number(badge?.textContent.trim() || 0);
                if (badge && now > (before[link.getAttribute('href')] ?? 0)) {
                    badge.classList.remove('live-bump');
                    void badge.offsetWidth;
                    badge.classList.add('live-bump');
                }
            });
        };

        // Someone is in the middle of something: an open dialog, or typing in a field.
        const busyHere = () => !!document.querySelector('.fi-modal.fi-modal-open, .fi-modal-window[aria-modal="true"]')
            || (document.activeElement?.matches('input, textarea, select, [contenteditable="true"]') ?? false);

        const refresh = () => {
            const before = badges();
            Livewire.dispatch('refresh-sidebar');
            Livewire.dispatch('admin-live-refresh');
            Livewire.dispatch('databaseNotificationsSent');
            setTimeout(() => bump(before), 1200);
        };

        const toast = (item) => {
            if (shown.has(item.id) || !window.FilamentNotification) return;
            shown.add(item.id);
            const note = new FilamentNotification().title(item.title).body(item.body).status(item.status).duration(10000);
            if (item.url && window.FilamentNotificationAction) {
                note.actions([new FilamentNotificationAction('view').label('ดูรายการ').url(item.url).button()]);
            }
            note.send();
        };

        const tick = async () => {
            if (stopped || busy || document.visibilityState !== 'visible' || !window.Livewire) return;
            busy = true;
            try {
                const response = await fetch(url + (since ? '?since=' + encodeURIComponent(since) : ''), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (response.status === 401 || response.status === 403 || response.status === 419) {
                    stopped = true;
                    return;
                }
                if (!response.ok) return;
                const data = await response.json();
                (data.toasts || []).forEach(toast);
                if (sig !== null && data.sig !== sig) {
                    if (busyHere()) return; // keep the old sig: try again on the next tick
                    refresh();
                }
                sig = data.sig;
                since = data.now;
            } catch {
                // Offline for a moment: the next tick tries again.
            } finally {
                busy = false;
            }
        };

        setInterval(tick, EVERY_MS);
        document.addEventListener('visibilitychange', tick);
        document.addEventListener('livewire:navigated', tick);
        if (document.readyState === 'complete') tick(); else window.addEventListener('load', tick);
    })();
</script>
