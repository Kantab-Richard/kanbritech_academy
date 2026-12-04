(() => {
  const $ = selector => document.querySelector(selector);
  const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
  const results = { success: 'Changed', unchanged: 'Unchanged', failed: 'Failed', partial: 'Partial change', pending: 'Pending review' };
  const filters = $('#activity-filters');
  let page = 1, busy = false, controller;
  const notify = (text, error = false) => { const box = $('#studio-message'); box.hidden = !text; box.textContent = text; box.dataset.error = String(error); };
  const api = async (query, signal) => {
    const response = await fetch('/api/admin-activity.php?' + query, { credentials: 'same-origin', signal, headers: { Accept: 'application/json' } });
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Unable to load activity.');
    return result;
  };
  const load = async () => {
    controller?.abort(); controller = new AbortController(); const current = controller;
    busy = true; filters.inert = true; $('#activity-refresh').disabled = true;
    try {
      const query = new URLSearchParams(new FormData(filters)); query.set('page', String(page));
      const result = await api(query, current.signal); page = result.page;
      $('#activity-rows').innerHTML = result.entries.map(entry => `<tr><td>${escape(entry.created_at)}</td><td><strong>${escape(entry.actor_name)}</strong><small>${escape(entry.actor_email)}</small></td><td><strong>${escape(entry.action)}</strong><small class="activity-target">${escape(entry.target)}</small></td><td>${entry.source === 'database' ? 'Database' : 'Content files'}</td><td><span class="activity-result" data-outcome="${escape(entry.outcome)}">${escape(results[entry.outcome] || entry.outcome)}</span></td><td><button type="button" data-activity-id="${escape(entry.id)}">View changes</button></td></tr>`).join('') || '<tr><td colspan="6">No activity matches these filters. New admin changes will appear here.</td></tr>';
      $('#activity-count').textContent = `${result.total} ${result.total === 1 ? 'entry' : 'entries'}`;
      $('#activity-page').textContent = `${page} / ${result.pages}`;
      $('#activity-previous').disabled = page <= 1; $('#activity-next').disabled = page >= result.pages;
      notify('');
    } catch (error) { if (error.name !== 'AbortError') notify(error.message, true); }
    finally { if (controller === current) { busy = false; filters.inert = false; $('#activity-refresh').disabled = false; } }
  };
  filters.addEventListener('submit', event => { event.preventDefault(); page = 1; load(); });
  filters.addEventListener('reset', () => { setTimeout(() => { page = 1; load(); }, 0); });
  $('#activity-refresh').addEventListener('click', load);
  $('#activity-previous').addEventListener('click', () => { if (!busy) { page--; load(); } });
  $('#activity-next').addEventListener('click', () => { if (!busy) { page++; load(); } });
  $('#activity-close').addEventListener('click', () => $('#activity-details').close());
  $('#activity-rows').addEventListener('click', async event => {
    const button = event.target.closest('[data-activity-id]'); if (!button) return;
    button.disabled = true;
    try {
      const { entry } = await api(new URLSearchParams({ id: button.dataset.activityId }));
      const value = item => item === null ? '(not set)' : String(item);
      const fields = entry.changes?.fields || [];
      $('#activity-detail-body').innerHTML = `<dl class="activity-metadata"><dt>Administrator</dt><dd>${escape(entry.actor_name)} / ${escape(entry.actor_email)}</dd><dt>When (UTC)</dt><dd>${escape(entry.created_at)}</dd><dt>Action</dt><dd>${escape(entry.action)}</dd><dt>Record</dt><dd>${escape(entry.target)}</dd><dt>Result</dt><dd>${escape(results[entry.outcome] || entry.outcome)}</dd></dl>${entry.outcome === 'pending' ? '<p>This operation was interrupted or its log could not be finalized. Verify the affected record and private server error log.</p>' : ''}${fields.length ? `<div class="table-scroll"><table><thead><tr><th>Changed field</th><th>Before</th><th>After</th></tr></thead><tbody>${fields.map(field => `<tr><th scope="row">${escape(field.field)}</th><td><pre>${escape(value(field.before))}</pre></td><td><pre>${escape(value(field.after))}</pre></td></tr>`).join('')}</tbody></table></div>` : '<p>No field changes were recorded.</p>'}${entry.changes?.omitted ? `<p>${escape(entry.changes.omitted)} additional changes were omitted from this summary.</p>` : ''}`;
      $('#activity-details').showModal();
    } catch (error) { notify(error.message, true); }
    finally { button.disabled = false; }
  });
  load();
})();
