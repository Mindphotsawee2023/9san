// View-only PDF reader for the "our apps" manual. Pages are drawn onto canvases
// with a "© PI_Worldwide" watermark on top; there is no download or print control.
import * as pdfjs from 'pdfjs-dist';
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;

const MARK = '© PI_Worldwide';

export async function mountPdfViewer(root) {
    const pages = root.querySelector('[data-pdf-pages]');
    const status = root.querySelector('[data-pdf-status]');

    try {
        const pdf = await pdfjs.getDocument({ url: root.dataset.src, isEvalSupported: false }).promise;
        status.hidden = true;
        for (let number = 1; number <= pdf.numPages; number++) {
            pages.append(await renderPage(await pdf.getPage(number), pages.clientWidth));
        }
    } catch (error) {
        console.error(error);
        status.textContent = root.dataset.textError;
        status.hidden = false;
    }
}

async function renderPage(page, width) {
    const ratio = window.devicePixelRatio || 1;
    const base = page.getViewport({ scale: 1 });
    const viewport = page.getViewport({ scale: (Math.max(width, 280) / base.width) * ratio });

    const canvas = document.createElement('canvas');
    canvas.width = Math.floor(viewport.width);
    canvas.height = Math.floor(viewport.height);
    canvas.className = 'pdf-page';
    canvas.setAttribute('aria-hidden', 'true');

    await page.render({ canvas, viewport }).promise;
    stamp(canvas.getContext('2d'), canvas.width, canvas.height);
    page.cleanup();

    return canvas;
}

// Same look as the server-side image watermark (app/Support/Watermark.php).
function stamp(ctx, width, height) {
    const size = Math.max(14, Math.min(width, height) * 0.04);
    ctx.save();
    ctx.font = `600 ${size}px "IBM Plex Sans", system-ui, sans-serif`;
    ctx.textBaseline = 'middle';
    const textWidth = ctx.measureText(MARK).width;
    const stepX = textWidth * 1.9;
    const stepY = Math.max(size * 5, textWidth * 0.5 + size * 3);

    ctx.translate(width / 2, height / 2);
    ctx.rotate(-Math.PI / 6);
    const reach = Math.hypot(width, height);
    let row = 0;
    for (let y = -reach; y < reach; y += stepY, row++) {
        const shift = (row % 2) * (stepX / 2);
        for (let x = -reach - shift; x < reach; x += stepX) {
            ctx.fillStyle = 'rgba(0, 0, 0, 0.12)';
            ctx.fillText(MARK, x + 1, y + 1);
            ctx.fillStyle = 'rgba(120, 120, 120, 0.22)';
            ctx.fillText(MARK, x, y);
        }
    }
    ctx.restore();

    // A clear mark in the bottom-right corner.
    const corner = Math.max(12, Math.min(width, height) * 0.035);
    ctx.save();
    ctx.font = `600 ${corner}px "IBM Plex Sans", system-ui, sans-serif`;
    ctx.textAlign = 'right';
    ctx.textBaseline = 'bottom';
    ctx.fillStyle = 'rgba(255, 255, 255, 0.75)';
    ctx.fillText(MARK, width - corner * 0.8 + 1, height - corner * 0.6 + 1);
    ctx.fillStyle = 'rgba(0, 0, 0, 0.55)';
    ctx.fillText(MARK, width - corner * 0.8, height - corner * 0.6);
    ctx.restore();
}
