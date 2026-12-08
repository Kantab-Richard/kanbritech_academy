(() => {
  const config = JSON.parse(document.querySelector('#studio-config')?.textContent || '{}');
  const apiUrl = '/api/homepage-slides.php';
  const list = document.querySelector('#home-slide-list');
  const form = document.querySelector('#home-slide-form');
  if (!list || !form) return;
  const $ = (sel, root = document) => root.querySelector(sel);
  const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  let revision = '', slides = [], busy = false;
  const request = async (data = null) => {
    const options = data ? {method:'POST',body:data,headers:{Accept:'application/json'}} : {headers:{Accept:'application/json'}};
    const response = await fetch(apiUrl, options);
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'The banner could not be updated.');
    return result;
  };
  const render = () => {
    if (!slides.length) { list.innerHTML = '<p>No slides yet. Add an image and details below.</p>'; return; }
    list.innerHTML = slides.map((slide, index) => '<article class="home-slide-card" data-slide="' + escape(slide.id) + '">' +
      '<div class="home-slide-preview"><img src="' + escape(slide.image) + '" alt="" loading="lazy">' + (slide.subject_image ? '<img class="home-slide-preview-subject" src="' + escape(slide.subject_image) + '" alt="" loading="lazy">' : '') + '</div><div><small>' + escape(slide.eyebrow) + ' · ' + (slide.active ? 'VISIBLE' : 'HIDDEN') + '</small><h2>' + escape(slide.title) + '</h2><p>' + escape(slide.description) + '</p><p>Button: ' + escape(slide.button_label) + ' → ' + escape(slide.button_url) + '</p>' + (slide.subject_image ? '<p>Foreground PNG set</p>' : '<p>No foreground cutout</p>') + '</div>' +
      '<div class="home-slide-actions"><button type="button" data-move="up" aria-label="Move slide up"' + (index === 0 ? ' disabled' : '') + '>↑</button><button type="button" data-move="down" aria-label="Move slide down"' + (index === slides.length - 1 ? ' disabled' : '') + '>↓</button><button type="button" data-toggle>' + (slide.active ? 'Hide' : 'Show') + '</button><button type="button" data-edit>Edit</button><button type="button" class="delete" data-delete>Delete</button></div></article>').join('');
  };
  const load = async () => { const result = await request(); slides = result.slides || []; revision = result.revision; render(); };
  const status = (message, error = false) => { const el = $('#home-slide-form-status'); el.textContent = message; el.style.color = error ? '#ff9eaa' : ''; };
  const reset = () => { form.reset(); form.elements.id.value = ''; form.elements.active.checked = true; form.elements.image.required = true; $('#home-slide-form-title').textContent = 'Add a banner slide'; $('#home-slide-save').textContent = 'Add slide'; $('#home-slide-cancel').hidden = true; status(''); };
  const mutate = async values => {
    if (busy) return;
    busy = true;
    try {
      values.append('_csrf', config.csrf || '');
      values.append('revision', revision);
      const result = await request(values);
      slides = result.slides || []; revision = result.revision; render(); status(result.message || 'Saved.');
      return result;
    } finally { busy = false; }
  };
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (busy) return;
    const button = $('#home-slide-save'); button.disabled = true;
    try { await mutate(new FormData(form)); reset(); }
    catch (error) { status(error.message, true); }
    finally { button.disabled = false; }
  });
  $('#home-slide-cancel').addEventListener('click', reset);
  list.addEventListener('click', async event => {
    const button = event.target.closest('button'); if (!button || busy) return;
    const card = button.closest('[data-slide]'), id = card?.dataset.slide, slide = slides.find(item => item.id === id);
    if (!slide) return;
    if (button.hasAttribute('data-edit')) {
      form.elements.id.value = slide.id;
      for (const key of ['eyebrow','title','description','button_label','button_url']) form.elements[key].value = slide[key] || '';
      form.elements.active.checked = !!slide.active;
      form.elements.image.required = false;
      $('#home-slide-form-title').textContent = 'Edit banner slide';
      $('#home-slide-save').textContent = 'Save changes';
      $('#home-slide-cancel').hidden = false;
      $('#home-slide-editor').open = true;
      $('#home-slide-editor').scrollIntoView({behavior:'smooth',block:'start'});
      return;
    }
    const data = new FormData(); data.append('id', id);
    if (button.hasAttribute('data-delete')) {
      if (!confirm('Delete this banner slide? Its uploaded image will also be removed.')) return;
      data.append('action','delete');
    } else if (button.hasAttribute('data-move')) {
      data.append('action','move'); data.append('direction',button.dataset.move);
    } else if (button.hasAttribute('data-toggle')) {
      data.append('action','toggle');
    } else return;
    try { const result = await mutate(data); if (result) status(result.message); }
    catch (error) { status(error.message, true); }
  });
  load().catch(error => { list.innerHTML = '<p>Could not load banner slides: ' + escape(error.message) + '</p>'; });
})();
