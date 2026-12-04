import * as pdfjsLib from '/assets/vendor/pdfjs/pdf.min.mjs';

(() => {
  const reader = document.querySelector('#resource-reader');
  if (!reader) return;

  const stage = reader.querySelector('[data-pdf-stage]');
  const pagesContainer = reader.querySelector('[data-pdf-pages]');
  const status = reader.querySelector('[data-pdf-status]');
  const pageInput = reader.querySelector('[data-current-page]');
  const pageTotalLabel = reader.querySelector('[data-total-pages]');
  const zoomValue = reader.querySelector('[data-zoom-value]');
  const actions = document.querySelector('#resource-actions');
  const resourceSlug = actions?.dataset.resourceSlug || 'unknown-resource';
  const progressKey = 'kb-resource-reading-progress';
  let storedProgress = {};
  try {
    const parsed = JSON.parse(localStorage.getItem(progressKey) || '{}');
    if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) storedProgress = parsed;
  } catch {}
  const savedProgress = storedProgress[resourceSlug] && typeof storedProgress[resourceSlug] === 'object'
    ? storedProgress[resourceSlug]
    : {};
  let pdfDocument = null;
  let pageTotal = Number(reader.dataset.pageCount) || 0;
  let page = Number.isInteger(savedProgress.page) && savedProgress.page > 0 ? savedProgress.page : 1;
  let zoom = Number.isInteger(savedProgress.zoom) && savedProgress.zoom >= 50 && savedProgress.zoom <= 200 ? savedProgress.zoom : 100;
  let progressReady = false;
  const pageEntries = [];
  const pageRenderTasks = new Map();
  let pageObserver = null;
  let resizeTimer = 0;

  const pageViewport = (pdfPage, scaleZoom = zoom) => {
    const availableWidth = Math.max(220, stage.clientWidth - 48);
    const fitScale = availableWidth / pdfPage.getViewport({ scale: 1 }).width;
    return pdfPage.getViewport({ scale: fitScale * scaleZoom / 100 });
  };

  const sizePagePlaceholder = entry => {
    const viewport = pageViewport(entry.pdfPage);
    entry.element.style.width = `${Math.floor(viewport.width)}px`;
    entry.element.style.height = `${Math.floor(viewport.height)}px`;
  };

  const setActivePage = nextPage => {
    page = Math.max(1, Math.min(pageTotal, nextPage));
    pageInput.value = String(page);
    status.textContent = `Page ${page} of ${pageTotal}`;
    if (progressReady) saveProgress();
  };

  const saveProgress = () => {
    try {
      storedProgress[resourceSlug] = { page, zoom, updatedAt: Date.now() };
      localStorage.setItem(progressKey, JSON.stringify(storedProgress));
    } catch {}
  };

  const renderPdfPage = async entry => {
    const renderKey = `${zoom}:${stage.clientWidth}`;
    if (!pdfDocument || entry.rendering || entry.renderedKey === renderKey) return;
    const activeTask = pageRenderTasks.get(entry.number);
    if (activeTask) {
      activeTask.cancel();
      pageRenderTasks.delete(entry.number);
    }
    entry.rendering = true;
    const renderZoom = zoom;
    const renderWidth = stage.clientWidth;
    try {
      const viewport = pageViewport(entry.pdfPage, renderZoom);
      const outputScale = Math.min(window.devicePixelRatio || 1, 2);
      const context = entry.canvas.getContext('2d', { alpha: false });
      entry.canvas.width = Math.ceil(viewport.width * outputScale);
      entry.canvas.height = Math.ceil(viewport.height * outputScale);
      entry.canvas.style.width = `${Math.floor(viewport.width)}px`;
      entry.canvas.style.height = `${Math.floor(viewport.height)}px`;
      const transform = outputScale !== 1 ? [outputScale, 0, 0, outputScale, 0, 0] : null;
      const task = entry.pdfPage.render({ canvasContext: context, viewport, transform, background: '#ffffff' });
      pageRenderTasks.set(entry.number, task);
      await task.promise;
      entry.renderedKey = `${renderZoom}:${renderWidth}`;
      entry.canvas.hidden = false;
      stage.dataset.loaded = 'true';
    } catch (error) {
      if (error?.name !== 'RenderingCancelledException') throw error;
    } finally {
      entry.rendering = false;
      pageRenderTasks.delete(entry.number);
      if (entry.renderedKey !== `${zoom}:${stage.clientWidth}`) queueMicrotask(() => renderPdfPage(entry).catch(showPdfError));
    }
  };

  const buildPagePlaceholders = async () => {
    pagesContainer.replaceChildren();
    pageEntries.length = 0;
    pageObserver?.disconnect();
    pageObserver = new IntersectionObserver(entries => {
      for (const item of entries) {
        const entry = pageEntries[Number(item.target.dataset.pageNumber) - 1];
        if (!entry) continue;
        if (item.isIntersecting) renderPdfPage(entry).catch(showPdfError);
      }
      const visible = entries.filter(item => item.isIntersecting).sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
      if (visible) setActivePage(Number(visible.target.dataset.pageNumber));
    }, { root: stage, rootMargin: '100% 0px', threshold: [0.15, 0.5, 0.85] });

    for (let number = 1; number <= pageTotal; number += 1) {
      const pdfPage = await pdfDocument.getPage(number);
      const section = document.createElement('section');
      section.className = 'resource-pdf-page';
      section.dataset.pageNumber = String(number);
      section.setAttribute('aria-label', `Page ${number}`);
      const canvas = document.createElement('canvas');
      canvas.className = 'resource-pdf-canvas';
      canvas.setAttribute('aria-label', `PDF page ${number} of ${pageTotal}`);
      canvas.hidden = true;
      const label = document.createElement('span');
      label.className = 'resource-pdf-page-number';
      label.textContent = `${number} / ${pageTotal}`;
      section.append(canvas, label);
      const entry = { number, element: section, canvas, pdfPage, renderedZoom: null, rendering: false };
      sizePagePlaceholder(entry);
      pagesContainer.append(section);
      pageEntries.push(entry);
      pageObserver.observe(section);
    }
    renderPdfPage(pageEntries[0]).catch(showPdfError);
    zoomValue.textContent = `${zoom}%`;
    showPage(page);
    progressReady = true;
    saveProgress();
  };

  const showPage = nextPage => {
    const upperBound = pageTotal || 1;
    const targetPage = Math.max(1, Math.min(upperBound, Math.trunc(nextPage) || 1));
    const entry = pageEntries[targetPage - 1];
    if (!entry) return;
    const top = entry.element.getBoundingClientRect().top - stage.getBoundingClientRect().top + stage.scrollTop - 14;
    stage.scrollTo({ top, behavior: 'smooth' });
    setActivePage(targetPage);
  };

  const showPdfError = error => {
    console.error('PDF viewer could not render this document.', error);
    stage.dataset.loaded = 'false';
    status.textContent = 'This PDF could not be displayed. Use Download to open the original file.';
    status.dataset.error = 'true';
  };

  const loadPdf = async () => {
    pdfjsLib.GlobalWorkerOptions.workerSrc = '/assets/vendor/pdfjs/pdf.worker.min.mjs';
    const loadingTask = pdfjsLib.getDocument({
      url: reader.dataset.fileUrl,
      cMapUrl: '/assets/vendor/pdfjs/cmaps/',
      cMapPacked: true,
      iccUrl: '/assets/vendor/pdfjs/iccs/',
      standardFontDataUrl: '/assets/vendor/pdfjs/standard_fonts/',
      wasmUrl: '/assets/vendor/pdfjs/wasm/',
      useWorkerFetch: true,
      useSystemFonts: true,
      isEvalSupported: false,
      enableXfa: false,
    });
    pdfDocument = await loadingTask.promise;
    pageTotal = pdfDocument.numPages;
    page = Math.min(page, pageTotal);
    reader.dataset.pageCount = String(pageTotal);
    pageInput.max = String(pageTotal);
    pageTotalLabel.textContent = String(pageTotal);
    status.dataset.error = 'false';
    buildPagePlaceholders().catch(showPdfError);
  };

  reader.addEventListener('click', event => {
    const tocLink = event.target.closest('[data-reader-page]');
    if (tocLink) {
      event.preventDefault();
      showPage(Number(tocLink.dataset.readerPage));
      return;
    }

    const step = event.target.closest('[data-page-step]');
    if (step) showPage(page + Number(step.dataset.pageStep));

    const zoomButton = event.target.closest('[data-zoom-step]');
    if (zoomButton) {
      zoom = Math.max(50, Math.min(200, zoom + Number(zoomButton.dataset.zoomStep)));
      zoomValue.textContent = `${zoom}%`;
      if (progressReady) saveProgress();
      for (const entry of pageEntries) {
        sizePagePlaceholder(entry);
        const bounds = entry.element.getBoundingClientRect();
        if (bounds.bottom >= stage.getBoundingClientRect().top - stage.clientHeight && bounds.top <= stage.getBoundingClientRect().bottom + stage.clientHeight) renderPdfPage(entry).catch(showPdfError);
      }
    }

    if (event.target.closest('[data-reader-fullscreen]')) {
      if (document.fullscreenElement) document.exitFullscreen?.();
      else reader.requestFullscreen?.();
    }
  });

  pageInput.addEventListener('change', () => showPage(Number(pageInput.value)));
  window.addEventListener('resize', () => {
    window.clearTimeout(resizeTimer);
    resizeTimer = window.setTimeout(() => {
      for (const entry of pageEntries) sizePagePlaceholder(entry);
      for (const entry of pageEntries) {
        const bounds = entry.element.getBoundingClientRect();
        const stageBounds = stage.getBoundingClientRect();
        if (bounds.bottom >= stageBounds.top - stage.clientHeight && bounds.top <= stageBounds.bottom + stage.clientHeight) renderPdfPage(entry).catch(showPdfError);
      }
    }, 120);
  }, { passive: true });
  loadPdf().catch(showPdfError);
  document.addEventListener('fullscreenchange', () => {
    const button = reader.querySelector('[data-reader-fullscreen]');
    const active = document.fullscreenElement === reader;
    button.title = active ? 'Exit full screen' : 'Full screen';
    button.setAttribute('aria-label', active ? 'Exit full screen' : 'Enter full screen');
  });

  const shareDialog = document.querySelector('[data-share-dialog]');
  const shareLink = document.querySelector('[data-share-link]');
  const shareStatus = document.querySelector('[data-share-status]');
  document.querySelector('[data-share-resource]')?.addEventListener('click', event => {
    const url = event.currentTarget.dataset.shareUrl || location.href;
    shareLink.value = url;
    document.querySelector('[data-open-share-link]').href = url;
    shareStatus.textContent = '';
    shareDialog.showModal();
  });

  document.querySelector('[data-close-share]')?.addEventListener('click', () => shareDialog.close());
  document.querySelector('[data-copy-resource-link]')?.addEventListener('click', async event => {
    try {
      await navigator.clipboard.writeText(shareLink.value);
      shareStatus.textContent = 'Link copied. You can now paste it anywhere.';
    } catch {
      shareLink.focus();
      shareLink.select();
      shareStatus.textContent = 'Select the link and copy it to share.';
    }
  });
  document.querySelector('[data-native-share]')?.addEventListener('click', async () => {
    if (!navigator.share) {
      shareStatus.textContent = 'Copy the link above to share this resource.';
      return;
    }
    try {
      await navigator.share({ title: document.title, url: shareLink.value });
    } catch (error) {
      if (error.name !== 'AbortError') shareStatus.textContent = 'Sharing is unavailable. Copy the link above instead.';
    }
  });

  const saveButton = document.querySelector('[data-save-resource]');
  const savedKey = 'kb-saved-resources';
  const readSaved = () => {
    try { const value = JSON.parse(localStorage.getItem(savedKey) || '[]'); return Array.isArray(value) ? value : []; }
    catch { return []; }
  };
  const renderSaved = () => {
    const saved = readSaved().includes(actions.dataset.resourceSlug);
    saveButton.setAttribute('aria-pressed', String(saved));
    saveButton.textContent = saved ? 'Saved on this device' : 'Save';
  };
  renderSaved();
  saveButton?.addEventListener('click', () => {
    const slug = actions.dataset.resourceSlug;
    const saved = readSaved();
    const next = saved.includes(slug) ? saved.filter(item => item !== slug) : [...saved, slug];
    try { localStorage.setItem(savedKey, JSON.stringify(next)); renderSaved(); }
    catch { saveButton.textContent = 'Saving unavailable'; }
  });

  const reportDialog = document.querySelector('[data-report-dialog]');
  const embedDialog = document.querySelector('[data-embed-dialog]');
  const send = async payload => {
    payload.set('_csrf', actions.dataset.csrf);
    payload.set('slug', actions.dataset.resourceSlug);
    const response = await fetch(actions.dataset.feedbackApi, { method: 'POST', body: payload, credentials: 'same-origin' });
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Unable to save this action.');
    return result;
  };
  const paintStats = stats => {
    if (!stats) return;
    actions.querySelector('[data-helpful-count]').textContent = stats.helpful;
    actions.querySelector('[data-not-helpful-count]').textContent = stats.not_helpful;
    actions.querySelector('[data-rating-total]').textContent = stats.helpful + stats.not_helpful;
    const total = stats.helpful + stats.not_helpful;
    actions.querySelector('[data-rating-percent]').textContent = `${total ? Math.round(stats.helpful * 100 / total) : 0}%`;
    actions.dataset.helpful = stats.helpful;
    actions.dataset.notHelpful = stats.not_helpful;
  };

  actions.addEventListener('click', async event => {
    const voteButton = event.target.closest('[data-vote]');
    if (voteButton) {
      voteButton.disabled = true;
      try {
        const payload = new FormData(); payload.set('action', 'vote'); payload.set('vote', voteButton.dataset.vote);
        const result = await send(payload); paintStats(result.stats);
        actions.querySelectorAll('[data-vote]').forEach(button => button.setAttribute('aria-pressed', String(button === voteButton)));
      } catch (error) { voteButton.title = error.message; }
      finally { voteButton.disabled = false; }
      return;
    }

    if (event.target.closest('[data-resource-print]')) {
      const printTab = window.open(reader.dataset.fileUrl, '_blank');
      if (printTab) setTimeout(() => { try { printTab.focus(); printTab.print(); } catch {} }, 900);
    }

    if (event.target.closest('[data-resource-embed]')) {
      const embedUrl = actions.dataset.embedUrl;
      document.querySelector('[data-embed-code]').value = `<iframe src="${embedUrl}" title="${document.title.replaceAll('"', '&quot;')}" loading="lazy" width="100%" height="760" style="border:0"></iframe>`;
      embedDialog.showModal();
    }

    if (event.target.closest('[data-resource-report]')) reportDialog.showModal();
  });

  document.querySelector('[data-copy-embed]')?.addEventListener('click', async event => {
    const button = event.currentTarget;
    try { await navigator.clipboard.writeText(document.querySelector('[data-embed-code]').value); button.textContent = 'Copied'; }
    catch { document.querySelector('[data-embed-code]').select(); button.textContent = 'Select and copy'; }
  });

  document.querySelector('[data-close-report]')?.addEventListener('click', () => reportDialog.close());
  document.querySelector('[data-report-form]')?.addEventListener('submit', async event => {
    event.preventDefault();
    const form = event.currentTarget;
    const status = form.querySelector('[data-report-status]');
    const submit = form.querySelector('[type="submit"]');
    submit.disabled = true; status.textContent = 'Sending…';
    try {
      const payload = new FormData(form); payload.set('action', 'report');
      const result = await send(payload); status.textContent = result.message; form.reset();
      setTimeout(() => reportDialog.close(), 1400);
    } catch (error) { status.textContent = error.message; }
    finally { submit.disabled = false; }
  });
})();
