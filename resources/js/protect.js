// Deterrents for the "our apps" screenshots ([data-protect]): no right-click, drag
// or long-press save, and the images go dark while the window is in the
// background, on Print Screen, and when printing (the print part is CSS).
// A determined visitor can still photograph the screen; the watermark is the
// real protection. The PDF manual is downloadable, so it is not covered.

const SHIELD = 'is-shielded';

export function initProtect() {
    const areas = [...document.querySelectorAll('[data-protect]')];
    if (!areas.length) return;

    const inside = (target) => target instanceof Element && areas.some((area) => area.contains(target));
    const root = document.documentElement;
    let timer = null;

    const shield = (ms) => {
        root.classList.add(SHIELD);
        clearTimeout(timer);
        if (ms) timer = setTimeout(() => root.classList.remove(SHIELD), ms);
    };
    const unshield = () => {
        clearTimeout(timer);
        root.classList.remove(SHIELD);
    };

    ['contextmenu', 'dragstart', 'selectstart'].forEach((type) => {
        document.addEventListener(type, (event) => {
            if (inside(event.target)) event.preventDefault();
        });
    });

    // Ctrl/Cmd + S (save the page with its images).
    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
            event.preventDefault();
        }
    });

    document.addEventListener('keyup', (event) => {
        if (event.key !== 'PrintScreen') return;
        shield(1500);
        navigator.clipboard?.writeText('').catch(() => {});
    });

    // Snipping tools and screen recorders usually take focus away from the page.
    window.addEventListener('blur', () => shield());
    window.addEventListener('focus', unshield);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) shield();
        else if (document.hasFocus()) unshield();
    });
}
