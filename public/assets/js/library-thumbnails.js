import * as pdfjsLib from '/assets/vendor/pdfjs/pdf.min.mjs';

(() => {
  const placeholders = [...document.querySelectorAll('[data-pdf-thumbnail][data-pdf-url]')];
  if (!placeholders.length) return;

  pdfjsLib.GlobalWorkerOptions.workerSrc = '/assets/vendor/pdfjs/pdf.worker.min.mjs';
  const documents = new Map();
  const getDocument = url => {
    if (!documents.has(url)) {
      documents.set(url, pdfjsLib.getDocument({
        url,
        cMapUrl: '/assets/vendor/pdfjs/cmaps/',
        cMapPacked: true,
        iccUrl: '/assets/vendor/pdfjs/iccs/',
        standardFontDataUrl: '/assets/vendor/pdfjs/standard_fonts/',
        wasmUrl: '/assets/vendor/pdfjs/wasm/',
        useWorkerFetch: true,
        useSystemFonts: true,
        isEvalSupported: false,
        enableXfa: false,
      }).promise);
    }
    return documents.get(url);
  };

  const renderThumbnail = async element => {
    element.dataset.thumbnailState = 'loading';
    try {
      const pdf = await getDocument(element.dataset.pdfUrl);
      const requestedPage = Number.parseInt(element.dataset.pdfPage || '1', 10);
      const pageNumber = Number.isInteger(requestedPage) && requestedPage > 0 && requestedPage <= pdf.numPages ? requestedPage : 1;
      const page = await pdf.getPage(pageNumber);
      const maxWidth = Math.max(150, Math.min(360, element.clientWidth * 2));
      const scale = maxWidth / page.getViewport({ scale: 1 }).width;
      const viewport = page.getViewport({ scale });
      const canvas = document.createElement('canvas');
      canvas.width = Math.ceil(viewport.width);
      canvas.height = Math.ceil(viewport.height);
      canvas.setAttribute('aria-hidden', 'true');
      await page.render({ canvasContext: canvas.getContext('2d', { alpha: false }), viewport, background: '#ffffff' }).promise;
      element.replaceChildren(canvas);
      element.dataset.thumbnailState = 'ready';
      element.setAttribute('aria-label', `PDF page ${pageNumber} thumbnail`);
    } catch {
      element.dataset.thumbnailState = 'error';
      element.textContent = 'PDF';
    }
  };

  if (!('IntersectionObserver' in window)) {
    placeholders.forEach(element => renderThumbnail(element));
    return;
  }

  const observer = new IntersectionObserver(entries => {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue;
      observer.unobserve(entry.target);
      renderThumbnail(entry.target);
    }
  }, { rootMargin: '400px 0px' });
  placeholders.forEach(element => observer.observe(element));
})();
