(() => {
  const config = JSON.parse(document.querySelector('#studio-config')?.textContent || '{}');
  const rows = document.querySelector('#backup-rows');
  const status = document.querySelector('#backup-status');
  const dialog = document.querySelector('#backup-restore-dialog');
  const form = document.querySelector('#backup-restore-form');
  const upload = document.querySelector('#backup-upload');
  const bytes = value => {
    let size = Number(value) || 0;
    const units = ['B', 'KB', 'MB', 'GB'];
    let index = 0;
    while (size >= 1024 && index < units.length - 1) { size /= 1024; index++; }
    return `${size.toFixed(index ? 1 : 0)} ${units[index]}`;
  };
  const button = (label, action, disabled = false, className = '') => {
    const element = document.createElement('button');
    element.type = 'button'; element.textContent = label; element.dataset.action = action;
    if (className) element.className = className;
    element.disabled = disabled;
    return element;
  };
  async function request(url, options = {}) {
    const response = await fetch(url, { credentials: 'same-origin', ...options });
    const data = await response.json();
    if (!response.ok || !data.success) throw new Error(data.message || 'Backup request failed.');
    return data;
  }
  async function load() {
    rows.replaceChildren(Object.assign(document.createElement('tr'), { innerHTML: '<td colspan="5">Loading backups...</td>' }));
    try {
      const data = await request('/api/admin-backups.php');
      rows.replaceChildren();
      if (!data.backups.length) {
        rows.innerHTML = '<tr><td colspan="5">No backups yet. Create one before making important changes.</td></tr>';
        return;
      }
      for (const backup of data.backups) {
        const row = document.createElement('tr');
        for (const value of [backup.created_at || 'Unreadable archive', backup.created_by || 'Unknown', `${backup.id}.zip`, String(backup.files)]) {
          const cell = document.createElement('td'); cell.textContent = value; row.append(cell);
        }
        const actions = document.createElement('td'); actions.className = 'backup-actions';
        const download = document.createElement('a'); download.href = `/api/admin-backups.php?action=download&id=${encodeURIComponent(backup.id)}`; download.textContent = 'Download'; download.className = 'button';
        actions.append(download, button('Restore', 'restore', Boolean(backup.invalid)), button('Delete', 'delete', false, 'danger-text'));
        row.append(actions); rows.append(row);
        row.dataset.id = backup.id;
        row.title = `Archive size: ${bytes(backup.bytes)}`;
      }
    } catch (error) {
      const row = document.createElement('tr'); const cell = document.createElement('td');
      cell.colSpan = 5; cell.textContent = String(error.message); row.append(cell); rows.replaceChildren(row);
    }
  }
  const announce = message => { status.textContent = message; };
  document.querySelector('#backup-create').addEventListener('click', async event => {
    event.currentTarget.disabled = true; announce('Creating backup...');
    try { const result = await request('/api/admin-backups.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'create', _csrf: config.csrf }) }); announce(`${result.message} ${bytes(result.backup.bytes)}`); await load(); }
    catch (error) { announce(error.message); }
    finally { event.currentTarget.disabled = false; }
  });
  document.querySelector('#backup-refresh').addEventListener('click', load);
  rows.addEventListener('click', async event => {
    const control = event.target.closest('[data-action]');
    if (!control) return;
    const id = control.closest('tr').dataset.id;
    if (control.dataset.action === 'restore') { form.elements.id.value = id; form.elements.confirmation.value = ''; dialog.showModal(); form.elements.confirmation.focus(); return; }
    if (control.dataset.action === 'delete') {
      if (!window.confirm(`Delete backup ${id}? Downloaded copies will not be affected.`)) return;
      try { const result = await request('/api/admin-backups.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'delete', id, _csrf: config.csrf }) }); announce(result.message); await load(); }
      catch (error) { announce(error.message); }
    }
  });
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const submit = form.querySelector('[type="submit"]'); submit.disabled = true;
    try {
      const body = new FormData(); body.set('action', 'restore'); body.set('id', form.elements.id.value); body.set('confirmation', form.elements.confirmation.value); body.set('_csrf', config.csrf);
      const result = await request('/api/admin-backups.php', { method: 'POST', body });
      dialog.close(); announce(`${result.message} Safety copy: ${result.restore.safety_backup}.`); await load();
    } catch (error) { announce(error.message); }
    finally { submit.disabled = false; }
  });
  upload.addEventListener('change', async () => {
    const file = upload.files?.[0]; if (!file) return;
    if (!window.confirm(`Restore ${file.name}? Current data will be replaced after a safety backup is created.`)) { upload.value = ''; return; }
    const confirmation = window.prompt('Type RESTORE to confirm.');
    if (confirmation !== 'RESTORE') { announce('Restore cancelled.'); upload.value = ''; return; }
    const body = new FormData(); body.set('action', 'restore_upload'); body.set('backup_file', file); body.set('confirmation', confirmation); body.set('_csrf', config.csrf);
    announce('Validating and restoring backup...'); upload.disabled = true;
    try { const result = await request('/api/admin-backups.php', { method: 'POST', body }); announce(`${result.message} Safety copy: ${result.restore.safety_backup}.`); await load(); }
    catch (error) { announce(error.message); }
    finally { upload.disabled = false; upload.value = ''; }
  });
  document.querySelectorAll('[data-backup-close]').forEach(item => item.addEventListener('click', () => dialog.close()));
  load();
})();
