(() => {
  const dialog = document.querySelector('#kb-coding-dialog');
  if (!dialog) return;
  const preview = dialog.querySelector('[data-coding-preview]');
  const status = dialog.querySelector('[data-coding-status]');
  const tabs = [...dialog.querySelectorAll('[data-code-tab]')];
  const editors = Object.fromEntries([...dialog.querySelectorAll('[data-code-editor]')].map(editor => [editor.dataset.codeEditor, editor]));
  let original = null;
  let opener = null;
  let position = { x: 0, y: 0 };
  let runId = '';

  const selectTab = (language, focus = false) => {
    tabs.forEach(tab => {
      const selected = tab.dataset.codeTab === language;
      tab.setAttribute('aria-selected', String(selected));
      tab.tabIndex = selected ? 0 : -1;
      document.getElementById(tab.getAttribute('aria-controls')).hidden = !selected;
      if (selected && focus) tab.focus();
    });
  };

  const run = (restoreOriginal = false) => {
    if (!original) return;
    runId = crypto.randomUUID ? crypto.randomUUID() : `${Date.now()}-${Math.random()}`;
    const doc = new DOMParser().parseFromString(restoreOriginal ? original.preview : editors.html.value, 'text/html');
    // The reading-page helper sizes its iframe; this popup uses a scrollable result pane.
    doc.querySelectorAll('script').forEach(script => {
      if (script.textContent.includes('kb-course-preview-theme-request') && script.textContent.includes('getInitialTheme')) script.remove();
    });
    if (!restoreOriginal) {
      const baseline = new DOMParser().parseFromString(original.preview, 'text/html');
      const theme = [...baseline.querySelectorAll('style')].find(style => style.textContent.includes('--kb-preview-bg'));
      const css = doc.createElement('style');
      css.textContent = editors.css.value;
      if (theme) doc.head.prepend(doc.importNode(theme, true));
      doc.head.append(css);
      if (editors.js.value.trim()) {
        const script = doc.createElement('script');
        script.textContent = editors.js.value;
        doc.body.append(script);
      }
    }
    doc.documentElement.dataset.kbTheme = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
    const viewport = doc.createElement('meta');
    viewport.name = 'viewport';
    viewport.content = 'width=device-width, initial-scale=1';
    if (!doc.querySelector('meta[name="viewport"]')) doc.head.prepend(viewport);
    const scrollStyle = doc.createElement('style');
    scrollStyle.textContent = 'html, body { overflow: auto !important; } img, video { max-width: 100%; }';
    doc.head.append(scrollStyle);
    const bridge = doc.createElement('script');
    bridge.textContent = `(() => {
      const report = message => parent.postMessage({ type: 'kb-coding-error', runId: ${JSON.stringify(runId)}, message }, '*');
      window.addEventListener('error', event => { if (event.message) report(event.message); });
      window.addEventListener('unhandledrejection', event => report(String(event.reason?.message || event.reason || 'Unhandled promise rejection')));
    })();`;
    doc.head.prepend(bridge);
    status.textContent = '';
    status.dataset.error = 'false';
    preview.srcdoc = '<!doctype html>\n' + doc.documentElement.outerHTML;
  };

  const reset = () => {
    if (!original) return;
    Object.entries(editors).forEach(([language, editor]) => { editor.value = original.code[language] || ''; });
    run(true);
  };

  document.addEventListener('click', event => {
    const button = event.target.closest('[data-try-coding]');
    if (!button || dialog.open) return;
    const source = button.closest('.kb-course-lesson')?.querySelector('[data-example-source]');
    if (!source) return;
    try {
      original = JSON.parse(source.textContent);
    } catch {
      return;
    }
    opener = button;
    position = { x: window.scrollX, y: window.scrollY };
    dialog.querySelector('#kb-coding-title').textContent = original.title;
    selectTab('html');
    document.documentElement.classList.add('kb-coding-open');
    dialog.showModal();
    reset();
    editors.html.focus({ preventScroll: true });
  });
  dialog.querySelectorAll('[data-coding-close]').forEach(button => button.addEventListener('click', () => dialog.close()));
  dialog.querySelector('[data-coding-run]').addEventListener('click', () => run());
  dialog.querySelector('[data-coding-reset]').addEventListener('click', reset);
  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => selectTab(tab.dataset.codeTab));
    tab.addEventListener('keydown', event => {
      let next;
      if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
      if (event.key === 'ArrowLeft') next = (index + tabs.length - 1) % tabs.length;
      if (event.key === 'Home') next = 0;
      if (event.key === 'End') next = tabs.length - 1;
      if (next !== undefined) {
        event.preventDefault();
        selectTab(tabs[next].dataset.codeTab, true);
      }
    });
  });
  dialog.addEventListener('close', () => {
    original = null;
    runId = '';
    preview.srcdoc = '';
    Object.values(editors).forEach(editor => { editor.value = ''; });
    document.documentElement.classList.remove('kb-coding-open');
    if (opener?.isConnected) opener.focus({ preventScroll: true });
    window.scrollTo({ left: position.x, top: position.y, behavior: 'instant' });
    opener = null;
  });
  window.addEventListener('popstate', () => { if (dialog.open) dialog.close(); });
  window.addEventListener('message', event => {
    if (!dialog.open || event.source !== preview.contentWindow || event.data?.type !== 'kb-coding-error' || event.data.runId !== runId) return;
    status.dataset.error = 'true';
    status.textContent = String(event.data.message).slice(0, 500);
  });
})();
