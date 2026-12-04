(() => {
  const config = JSON.parse(document.querySelector('#studio-config').textContent);
  const $ = selector => document.querySelector(selector);
  const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
  const destinations = [['/', 'Academy home'], ['/coding', 'Coding courses'], ['/tutorials', 'School Syllabuses'], ['/past-questions', 'Past Questions'], ['/past-questions?exam=bece', 'BECE Past Questions'], ['/past-questions?exam=waec', 'WAEC Past Questions'], ['/tuition', 'Tuition'], ['/documents', 'Documents'], ['/presentations', 'Presentations'], ['/ebooks', 'Ebooks'], ['/audiobooks', 'Audiobooks'], ['/site-map', 'All learning']];
  let links = [], revision = '', dirty = false, busy = false;
  const setState = (text, error = false) => { $('#footer-save-state').textContent = text; $('#footer-save-state').dataset.error = String(error); $('#studio-message').hidden = true; };
  const setDirty = () => { dirty = true; $('#footer-save').disabled = busy; setState('Unsaved changes'); };
  const render = () => {
    $('#footer-links-list').innerHTML = links.map((link, index) => { const destination = destinations.some(([url]) => url === link.url) ? link.url : 'custom'; return `<fieldset class="footer-link-row" data-footer-link="${index}"><legend>Footer link ${index + 1}</legend><label>Section<input data-footer-section maxlength="40" value="${escape(link.section)}" placeholder="Past Questions"></label><label>Link label<input data-footer-label maxlength="70" value="${escape(link.label)}" placeholder="BECE Past Questions"></label><label class="footer-link-destination">Page destination<select data-footer-destination data-previous-destination="${escape(destination)}">${destinations.map(([url, title]) => `<option value="${escape(url)}" ${destination === url ? 'selected' : ''}>${escape(title)}</option>`).join('')}<option value="custom" ${destination === 'custom' ? 'selected' : ''}>Custom page address</option></select></label><label class="footer-link-url" data-custom-url-label ${destination !== 'custom' ? 'hidden' : ''}>Custom page address<input data-footer-url maxlength="260" value="${escape(link.url)}" placeholder="/my-page"></label><label class="footer-link-active"><input data-footer-active type="checkbox" ${link.active ? 'checked' : ''}> Show in footer</label><div class="footer-link-actions"><button type="button" data-move="-1" aria-label="Move link up" ${index === 0 ? 'disabled' : ''}>↑</button><button type="button" data-move="1" aria-label="Move link down" ${index === links.length - 1 ? 'disabled' : ''}>↓</button><button type="button" class="danger-text" data-remove-link>Remove</button></div></fieldset>`; }).join('') || '<p>No footer links. Add one to start.</p>';
    renderPreview();
  };
  const read = () => [...$('#footer-links-list').querySelectorAll('[data-footer-link]')].map(row => { const destination = row.querySelector('[data-footer-destination]').value; return { section: row.querySelector('[data-footer-section]').value.trim(), label: row.querySelector('[data-footer-label]').value.trim(), url: destination === 'custom' ? row.querySelector('[data-footer-url]').value.trim() : destination, active: row.querySelector('[data-footer-active]').checked }; });
  const renderPreview = () => {
    const groups = new Map();
    read().filter(link => link.active && (link.section || link.label || link.url)).forEach(link => {
      const section = link.section || 'Section name';
      if (!groups.has(section)) groups.set(section, []);
      groups.get(section).push(link);
    });
    const icon = $('#footer-preview').dataset.brandIcon;
    $('#footer-preview').innerHTML = `<footer class="academy-footer"><div class="academy-footer-inner"><div class="academy-footer-brand"><a href="#preview"><img src="${escape(icon)}" alt="" width="38" height="38"><span><strong>Kanbritech Academy</strong><small>Learn, practise and grow</small></span></a></div><nav class="academy-footer-groups" aria-label="Academy footer links">${[...groups].map(([section, items]) => `<section class="academy-footer-group"><h2>${escape(section)}</h2>${items.map(link => `<div class="footer-preview-link"><span>${escape(link.label || 'Link label')}</span><small>${escape(link.url || 'Page address not entered')}</small></div>`).join('')}</section>`).join('') || '<p>No visible footer links.</p>'}</nav><p class="academy-footer-copyright">© ${new Date().getFullYear()} Kanbritech Academy</p></div></footer>`;
  };
  const request = async (method, body) => {
    const response = await fetch(config.footerApi, { method, credentials: 'same-origin', headers: { Accept: 'application/json', ...(body ? { 'Content-Type': 'application/json' } : {}) }, ...(body ? { body: JSON.stringify({ ...body, _csrf: config.csrf }) } : {}) });
    if (response.status === 401) { location.href = '/login'; throw new Error('Your session expired.'); }
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Unable to update footer links.');
    return result;
  };
  const load = async () => {
    busy = true; $('#footer-save').disabled = true;
    try { const result = await request('GET'); links = result.links || []; revision = result.revision; render(); dirty = false; setState('Saved'); }
    catch (error) { $('#footer-links-list').innerHTML = `<p role="alert">${escape(error.message)}</p>`; setState('Could not load footer links', true); }
    finally { busy = false; $('#footer-save').disabled = !dirty; }
  };
  $('#footer-add-link').addEventListener('click', () => { links = read(); links.push({ section: 'Past Questions', label: '', url: '/past-questions', active: true }); render(); setDirty(); $('#footer-links-list [data-footer-link]:last-child [data-footer-section]').focus(); });
  $('#footer-links-list').addEventListener('input', () => { setDirty(); renderPreview(); });
  $('#footer-links-list').addEventListener('change', event => { if (event.target.matches('[data-footer-destination]')) { const row = event.target.closest('[data-footer-link]'); if (event.target.value === 'custom' && event.target.dataset.previousDestination && event.target.dataset.previousDestination !== 'custom') row.querySelector('[data-footer-url]').value = event.target.dataset.previousDestination; event.target.dataset.previousDestination = event.target.value; row.querySelector('[data-custom-url-label]').hidden = event.target.value !== 'custom'; } setDirty(); renderPreview(); });
  $('#footer-links-list').addEventListener('click', event => {
    const row = event.target.closest('[data-footer-link]');
    if (!row) return;
    links = read(); const index = Number(row.dataset.footerLink);
    if (event.target.closest('[data-remove-link]')) links.splice(index, 1);
    else if (event.target.closest('[data-move]')) { const next = index + Number(event.target.closest('[data-move]').dataset.move); if (next >= 0 && next < links.length) [links[index], links[next]] = [links[next], links[index]]; }
    else return;
    render(); setDirty();
  });
  $('#footer-save').addEventListener('click', async () => {
    if (!dirty || busy) return;
    busy = true; $('#footer-save').disabled = true; setState('Saving…');
    try { const result = await request('POST', { links: read(), revision }); links = result.links; revision = result.revision; render(); dirty = false; setState(result.message || 'Saved'); }
    catch (error) { setState(error.message, true); }
    finally { busy = false; $('#footer-save').disabled = !dirty; }
  });
  document.querySelectorAll('button[data-preview-theme]').forEach(button => button.addEventListener('click', () => {
    document.querySelectorAll('button[data-preview-theme]').forEach(choice => choice.setAttribute('aria-pressed', String(choice === button)));
    $('#footer-preview').dataset.previewTheme = button.dataset.previewTheme;
  }));
  window.addEventListener('beforeunload', event => { if (!dirty) return; event.preventDefault(); event.returnValue = ''; });
  load();
})();
