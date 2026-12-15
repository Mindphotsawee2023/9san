// Theme (mode + tone) is first applied by an inline script in <head> to avoid a flash.
// This file wires up the mobile menu and the Morphing FAB.

import { initReserve } from './reserve';
import { initKeepCode, initMyBookings } from './my-bookings';
import { initCopyButtons, initCountUp, initFeedbackForm, initGallery, initLangMenu, initVersionHistory } from './pages';
import { initProtect } from './protect';

const root = document.documentElement;
const STORE = { mode: 'moments.mode', tone: 'moments.tone' };
const TONE_FONTS = window.MomentsToneFonts || {};

function save(key, value) {
    try {
        localStorage.setItem(key, value);
    } catch {
        // Private browsing can block storage; the choice still applies to this page.
    }
}

function loadToneFont(tone) {
    const href = TONE_FONTS[tone];
    if (!href || document.querySelector(`link[data-tone-font="${tone}"]`)) return;
    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = href;
    link.dataset.toneFont = tone;
    document.head.append(link);
}

function syncThemeColor() {
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.content = getComputedStyle(root).getPropertyValue('--header').trim();
}

function initMenu() {
    const toggle = document.querySelector('[data-menu-toggle]');
    const panel = document.getElementById('site-nav');
    if (!toggle || !panel) return;

    const desktop = window.matchMedia('(min-width: 1181px)');
    const setOpen = (open) => {
        panel.dataset.open = String(open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? toggle.dataset.labelClose : toggle.dataset.labelOpen);
        panel.inert = !open && !desktop.matches;
    };

    setOpen(false);
    toggle.addEventListener('click', () => setOpen(panel.dataset.open !== 'true'));
    desktop.addEventListener('change', () => setOpen(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && panel.dataset.open === 'true') {
            setOpen(false);
            toggle.focus();
        }
    });
}

function initFab() {
    const fab = document.querySelector('[data-fab]');
    if (!fab) return;

    const trigger = fab.querySelector('[data-fab-trigger]');
    const panel = fab.querySelector('[data-fab-panel]');

    const setOpen = (open, { focus = true } = {}) => {
        fab.dataset.open = String(open);
        trigger.setAttribute('aria-expanded', String(open));
        trigger.setAttribute('aria-label', open ? trigger.dataset.labelClose : trigger.dataset.labelOpen);
        panel.inert = !open;
        if (open && focus) panel.querySelector('[aria-pressed="true"]')?.focus({ preventScroll: true });
    };

    const render = () => {
        fab.querySelectorAll('[data-set-mode]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.setMode === root.dataset.mode));
        });
        fab.querySelectorAll('[data-set-tone]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.setTone === root.dataset.tone));
        });
        syncThemeColor();
    };

    fab.querySelectorAll('[data-set-mode]').forEach((button) => {
        button.addEventListener('click', () => {
            root.dataset.mode = button.dataset.setMode;
            save(STORE.mode, root.dataset.mode);
            render();
        });
    });
    fab.querySelectorAll('[data-set-tone]').forEach((button) => {
        button.addEventListener('click', () => {
            loadToneFont(button.dataset.setTone);
            root.dataset.tone = button.dataset.setTone;
            save(STORE.tone, root.dataset.tone);
            render();
        });
    });

    trigger.addEventListener('click', () => setOpen(fab.dataset.open !== 'true'));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && fab.dataset.open === 'true') {
            setOpen(false);
            trigger.focus();
        }
    });
    document.addEventListener('pointerdown', (event) => {
        if (fab.dataset.open === 'true' && !fab.contains(event.target)) setOpen(false, { focus: false });
    });

    setOpen(false, { focus: false });
    render();
}

// After a failed form submit, bring the error list into view and announce it.
function focusFormErrors() {
    const errors = document.getElementById('form-errors');
    if (!errors) return;
    errors.scrollIntoView({ block: 'center' });
    errors.focus({ preventScroll: true });
}

initMenu();
initFab();
initReserve();
initKeepCode();
initMyBookings();
initGallery();
initCopyButtons();
initFeedbackForm();
initCountUp();
initProtect();
initVersionHistory();
initLangMenu();
focusFormErrors();

// The PDF reader is large, so it only loads on pages that show a manual.
const pdfViewer = document.querySelector('[data-pdf-viewer]');
if (pdfViewer) {
    import('./pdf-viewer').then(({ mountPdfViewer }) => mountPdfViewer(pdfViewer));
}
