(() => {
  const send = async (panel, action, completed) => {
    const response = await fetch('/api/learning.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action, course: panel.dataset.course, topic: panel.dataset.topic, _csrf: panel.dataset.csrf, completed }) });
    const data = await response.json();
    if (!response.ok || !data.success) throw new Error(data.message || 'Unable to save progress.');
    panel.querySelector('[data-progress-status]').textContent = `${data.progress.percent}% complete`;
  };
  const initialize = () => document.querySelectorAll('[data-paid-progress]:not([data-ready])').forEach(panel => {
    panel.dataset.ready = 'true';
    send(panel, 'visit').catch(error => { panel.querySelector('[data-progress-status]').textContent = error.message; });
  });
  document.addEventListener('change', async event => {
    if (!event.target.matches('[data-lesson-completed]')) return;
    const checkbox = event.target, panel = checkbox.closest('[data-paid-progress]');
    checkbox.disabled = true;
    try { await send(panel, 'complete', checkbox.checked); }
    catch (error) { checkbox.checked = !checkbox.checked; panel.querySelector('[data-progress-status]').textContent = error.message; }
    finally { checkbox.disabled = false; }
  });
  new MutationObserver(initialize).observe(document.body, { childList: true, subtree: true });
  initialize();
})();
