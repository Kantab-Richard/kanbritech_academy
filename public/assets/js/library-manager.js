(() => {
  const config = JSON.parse(document.querySelector('#studio-config').textContent);
  const form = document.querySelector('#library-form');
  const body = document.querySelector('#library-body');
  const reportsBody = document.querySelector('#library-reports-body');
  const message = document.querySelector('#studio-message');
  const fileInput = form.elements.resource;
  const fileHelp = document.querySelector('#library-file-help');
  let resources = [], revision = '', busy = false;
  const categoryNames = { documents: 'Documents', presentations: 'Presentations', ebooks: 'Ebooks', audiobooks: 'Audiobooks' };
  const notify = (text, error = false) => { message.hidden = !text; message.textContent = text; message.dataset.error = String(error); };
  const request = async (data) => {
    const options = data ? { method: 'POST', body: data, credentials: 'same-origin' } : { credentials: 'same-origin' };
    if (data) data.set('_csrf', config.csrf);
    const response = await fetch(config.libraryApi, options);
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Unable to access the library.');
    return result;
  };
  const button = (label, className, action) => {
    const node = document.createElement('button');
    node.type = 'button'; node.textContent = label; node.className = className; node.dataset.action = action;
    return node;
  };
  const cell = (row, text, className = '') => {
    const node = document.createElement('td'); node.textContent = text;
    if (className) node.className = className;
    row.append(node); return node;
  };
  const render = () => {
    const query = document.querySelector('#library-search').value.trim().toLowerCase();
    const category = document.querySelector('#library-category').value;
    const status = document.querySelector('#library-status').value;
    const visible = resources.filter(item => (!category || item.category === category) && (!status || item.status === status) && (!query || [item.title, item.description, item.subject, item.author, item.original_name, ...(item.tags || [])].join(' ').toLowerCase().includes(query)));
    body.replaceChildren();
    if (!visible.length) { const row = body.insertRow(); const empty = row.insertCell(); empty.colSpan = 6; empty.textContent = resources.length ? 'No resources match these filters.' : 'No resources yet. Add the first resource above.'; return; }
    for (const item of visible) {
      const row = body.insertRow();
      const title = cell(row, item.title, 'library-row-title');
      const meta = document.createElement('small'); meta.className = 'library-row-meta'; meta.textContent = [item.author, item.subject].filter(Boolean).join(' · '); title.append(meta);
      cell(row, categoryNames[item.category] || item.category);
      cell(row, `${item.original_name} · ${formatBytes(item.bytes)}`, 'library-file-size');
      const statusCell = cell(row, item.status, `status${item.status === 'published' ? ' published' : ''}`);
      statusCell.textContent = item.status === 'published' ? 'Published' : 'Draft';
      cell(row, item.updated_at ? new Date(item.updated_at).toLocaleDateString() : '');
      const actions = cell(row, '', ''); actions.className = '';
      const group = document.createElement('div'); group.className = 'library-admin-actions';
      if (item.status === 'published') { const preview = document.createElement('a'); preview.href = `/resource?slug=${encodeURIComponent(item.slug)}`; preview.target = '_blank'; preview.rel = 'noopener'; preview.textContent = 'View'; preview.className = 'button'; group.append(preview); }
      group.append(button('Edit', '', 'edit'), button('Remove', 'danger-text', 'delete'));
      actions.append(group); row.dataset.slug = item.slug;
    }
  };
  const formatBytes = bytes => { const value = Number(bytes) || 0; return value >= 1048576 ? `${(value / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(value / 1024))} KB`; };
  const load = async () => { const result = await request(); resources = result.resources; revision = result.revision; render(); };
  const loadReports = async () => {
    const response = await fetch(`${config.feedbackApi}?admin=1`, { credentials: 'same-origin' });
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Unable to load reader reports.');
    reportsBody.replaceChildren();
    if (!result.reports.length) { const row = reportsBody.insertRow(); const empty = row.insertCell(); empty.colSpan = 6; empty.textContent = 'No reports have been submitted.'; return; }
    for (const report of result.reports) {
      const row = reportsBody.insertRow(); row.dataset.reportId = report.id;
      cell(row, report.resource_title);
      cell(row, report.reason.replaceAll('_', ' '));
      cell(row, report.message || 'No details provided');
      cell(row, report.created_at ? new Date(report.created_at).toLocaleString() : '');
      cell(row, report.status);
      const actions = cell(row, '');
      if (report.status === 'pending') {
        const resolve = button('Resolve', '', 'resolve-report'); resolve.dataset.status = 'resolved';
        const dismiss = button('Dismiss', 'danger-text', 'resolve-report'); dismiss.dataset.status = 'dismissed';
        actions.append(resolve, dismiss);
      }
    }
  };
  const resetForm = () => { form.reset(); form.elements.original_slug.value = ''; document.querySelector('#library-save').textContent = 'Save resource'; document.querySelector('#library-cancel').hidden = true; fileHelp.textContent = 'Choose a file. Supported formats depend on the selected section.'; };
  const setBusy = value => { busy = value; document.querySelector('#library-save').disabled = value; document.querySelector('#library-reload').disabled = value; };
  form.addEventListener('submit', async event => {
    event.preventDefault(); if (busy) return;
    setBusy(true);
    try {
      const data = new FormData(form); data.set('action', 'save'); data.set('revision', revision);
      const result = await request(data); resources = result.resources; revision = result.revision; resetForm(); render(); notify(result.message);
    } catch (error) { notify(error.message, true); }
    finally { setBusy(false); }
  });
  body.addEventListener('click', async event => {
    const control = event.target.closest('[data-action]'); if (!control || busy) return;
    const item = resources.find(resource => resource.slug === control.closest('tr')?.dataset.slug); if (!item) return;
    if (control.dataset.action === 'edit') {
      for (const key of ['title', 'category', 'author', 'subject', 'description', 'status', 'page_count', 'thumbnail_page']) form.elements[key].value = item[key] || (key === 'status' ? 'draft' : (key === 'thumbnail_page' ? '1' : ''));
      form.elements.tags.value = (item.tags || []).join(', ');
      form.elements.contents.value = (item.contents || []).map(entry => `${entry.title} | ${entry.page}`).join('\n');
      form.elements.original_slug.value = item.slug; fileInput.value = ''; form.elements.cover.value = ''; fileHelp.textContent = `Current file: ${item.original_name}. Choose a replacement only if needed.`;
      document.querySelector('#library-save').textContent = 'Save changes'; document.querySelector('#library-cancel').hidden = false; form.scrollIntoView({ behavior: 'smooth', block: 'start' }); form.elements.title.focus();
      return;
    }
    if (!confirm(`Remove “${item.title}” from the public library? Its stored file will remain in the server backup set.`)) return;
    setBusy(true);
    try {
      const data = new FormData(); data.set('_csrf', config.csrf); data.set('action', 'delete'); data.set('original_slug', item.slug); data.set('revision', revision);
      const result = await request(data); resources = result.resources; revision = result.revision; render(); notify(result.message);
    } catch (error) { notify(error.message, true); }
    finally { setBusy(false); }
  });
  reportsBody.addEventListener('click', async event => {
    const control = event.target.closest('[data-action="resolve-report"]');
    if (!control) return;
    control.disabled = true;
    try {
      const data = new FormData(); data.set('_csrf', config.csrf); data.set('action', 'resolve'); data.set('report_id', control.closest('tr').dataset.reportId); data.set('status', control.dataset.status);
      const response = await fetch(config.feedbackApi, { method: 'POST', body: data, credentials: 'same-origin' });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Unable to update this report.');
      await loadReports();
    } catch (error) { notify(error.message, true); control.disabled = false; }
  });
  document.querySelector('#library-cancel').addEventListener('click', resetForm);
  document.querySelector('#library-reload').addEventListener('click', async () => { try { await load(); notify('Library reloaded.'); } catch (error) { notify(error.message, true); } });
  document.querySelector('#library-reports-reload').addEventListener('click', () => loadReports().catch(error => notify(error.message, true)));
  for (const id of ['library-search', 'library-category', 'library-status']) document.querySelector(`#${id}`).addEventListener('input', render);
  document.querySelector('#library-category').addEventListener('change', render);
  document.querySelector('#library-status').addEventListener('change', render);
  form.elements.category.addEventListener('change', () => { fileInput.value = ''; });
  window.addEventListener('beforeunload', event => { if (form.elements.resource.files.length) { event.preventDefault(); event.returnValue = ''; } });
  load().catch(error => notify(error.message, true));
  loadReports().catch(error => notify(error.message, true));
})();
