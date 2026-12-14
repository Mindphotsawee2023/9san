// On-page reader for the "our apps" manual: pages are drawn onto canvases as they are
// in the original PDF (which carries its own watermark). A download button sits below.
import * as pdfjs from 'pdfjs-dist';
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;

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
    page.cleanup();

    return canvas;
}
