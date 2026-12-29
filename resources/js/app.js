// Theme (mode + tone) is first applied by an inline script in <head> to avoid a flash.
// This file wires up the mobile menu and the Morphing FAB.

import { initCardCopy, initLike, initShare, initStepLists } from './engage';
import { initReserve } from './reserve';
import { initKeepCode, initLookup } from './my-bookings';
import { initAreaPhotos, initCoursePricing, initCopyButtons, initCountUp, initFeedbackForm, initGallery, initLangMenu, initMenuScroll, initPayChoice, initQrDialog, initVersionHistory, initPurposeReader, initWelcomeJump, initWelcomeReader } from './pages';
import { initProtect } from './protect';
import { initStories } from './stories';

const root = document.documentElement;
const STORE = { mode: 'moments.mode', tone: 'moments.tone', size: 'moments.size' };
const SIZE = { min: 90, max: 130, step: 5, normal: 100 };

// Same rule as the inline script in <head>: 90-130 in steps of 5, otherwise 100.
function validSize(value) {
    const size = Number(value);
    return Number.isInteger(size) && size >= SIZE.min && size <= SIZE.max && size % SIZE.step === 0 ? size : SIZE.normal;
}

function currentSize() {
    const scale = parseFloat(root.style.getPropertyValue('--text-scale'));
    return Number.isFinite(scale) ? validSize(Math.round(scale * 100)) : SIZE.normal;
}

function applySize(size) {
    if (size === SIZE.normal) root.style.removeProperty('--text-scale');
    else root.style.setProperty('--text-scale', String(size / 100));
}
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

    // The header picks its layout with a container query (it depends on the text size too),
    // so "desktop" means the menu button is hidden; re-checked whenever the header resizes.
    const isDesktop = () => getComputedStyle(toggle).display === 'none';
    let desktop = isDesktop();
    const setOpen = (open) => {
        panel.dataset.open = String(open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? toggle.dataset.labelClose : toggle.dataset.labelOpen);
        panel.inert = !open && !desktop;
    };

    setOpen(false);
    toggle.addEventListener('click', () => setOpen(panel.dataset.open !== 'true'));
    // Watching the button catches every switch: it shrinks to 0 when hidden, including when
    // only the text size changed (the header's width stays the same then).
    if ('ResizeObserver' in window) {
        new ResizeObserver(() => {
            if (isDesktop() === desktop) return;
            desktop = isDesktop();
            setOpen(false);
        }).observe(toggle);
    }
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
        renderSize(currentSize());
        syncThemeColor();
    };

    const sizeInput = fab.querySelector('[data-set-size]');
    const sizeValue = fab.querySelector('[data-size-value]');
    const sizeReset = fab.querySelector('[data-size-reset]');

    const renderSize = (size) => {
        if (!sizeInput) return;
        sizeInput.value = String(size);
        sizeInput.setAttribute('aria-valuetext', `${size}%`);
        if (sizeValue) sizeValue.textContent = `${size}%`;
        if (sizeReset) sizeReset.hidden = size === SIZE.normal;
    };

    const setSize = (size) => {
        applySize(size);
        save(STORE.size, String(size));
        renderSize(size);
    };

    sizeInput?.addEventListener('input', () => setSize(validSize(sizeInput.value)));
    sizeReset?.addEventListener('click', () => {
        setSize(SIZE.normal);
        sizeInput?.focus({ preventScroll: true });
    });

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
initPayChoice(); // before initReserve, which refreshes it per area
initCoursePricing();
initQrDialog();
initReserve();
initAreaPhotos();
initKeepCode();
initLookup();
initGallery();
initCopyButtons();
initFeedbackForm();
initCountUp();
initProtect();
initVersionHistory();
initMenuScroll();
initLangMenu();
initWelcomeReader();
initPurposeReader();
initStories();
initStepLists();
initShare();
initLike();
initCardCopy();
initWelcomeJump(); // after the reader has cut the letter to its final height
focusFormErrors();

// The PDF reader is large, so it only loads on pages that show a manual.
const pdfViewer = document.querySelector('[data-pdf-viewer]');
if (pdfViewer) {
    import('./pdf-viewer').then(({ mountPdfViewer }) => mountPdfViewer(pdfViewer));
}
