(() => {
  const config = JSON.parse(document.querySelector('#studio-config').textContent);
  const $ = selector => document.querySelector(selector);
  const escape = value => String(value ?? '').replace(/[&<>"']/g, character => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[character]));
  const slugify = value => value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  const settingsForm = $('#settings form');
  settingsForm.querySelector('.dialog-actions').insertAdjacentHTML('beforebegin', '<label>Course access<select name="access"><option value="free">Free</option><option value="paid">Paid</option></select></label><div class="form-grid"><label>Price<input name="price" type="number" min="0" max="9999999.99" step="0.01" required value="0.00"></label><label>Currency<input name="currency" pattern="[A-Za-z]{3}" maxlength="3" required value="GHS"></label></div>');
  let courses = [], users = [], course = '', payload = null, topic = null, dirty = false, busy = false, generation = 0;
  const message = (text, error = false) => { const box = $('#studio-message'); box.hidden = !text; box.dataset.error = String(error); box.textContent = text; };
  const api = async (url, data) => {
    const response = await fetch(url, data ? { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ ...data, _csrf: config.csrf }) } : { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    if (response.status === 401) { location.href = '/login'; throw new Error('Your session expired.'); }
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'The request could not be completed.');
    return result;
  };
  const run = async work => {
    if (busy) return;
    busy = true;
    $('.studio-main').setAttribute('aria-busy', 'true');
    if ($('#lesson-form')) $('#lesson-form').inert = true;
    if ($('#outline')) $('#outline').inert = true;
    if ($('#lesson-course')) $('#lesson-course').disabled = true;
    try { await work(); } catch (error) { message(error.message, true); }
    finally {
      busy = false; $('.studio-main').setAttribute('aria-busy', 'false');
      if ($('#lesson-form')) $('#lesson-form').inert = false;
      if ($('#outline')) $('#outline').inert = false;
      if ($('#lesson-course')) $('#lesson-course').disabled = false;
    }
  };
  const canvasBlob = (canvas, type, quality) => new Promise(resolve => canvas.toBlob(resolve, type, quality));
  const prepareLessonImage = async file => {
    if (!/^image\/(?:jpeg|png|webp)$/.test(file.type)) throw new Error('Choose a JPG, PNG or WebP image.');
    if (file.size > 25 * 1024 * 1024) throw new Error('Choose an image smaller than 25 MB.');
    if (typeof createImageBitmap !== 'function') {
      if (file.size > 4 * 1024 * 1024) throw new Error('This browser cannot optimize images. Choose an image smaller than 4 MB or use an updated browser.');
      return { image: file, thumbnail: null, optimized: false };
    }
    let bitmap;
    try { bitmap = await createImageBitmap(file); }
    catch { throw new Error('This image could not be opened. Try saving it as JPG, PNG or WebP and upload again.'); }
    try {
      if (bitmap.width > 8000 || bitmap.height > 8000 || bitmap.width * bitmap.height > 25000000) throw new Error('Choose an image up to 8000 pixels per side and 25 megapixels.');
      const scale = Math.min(1, 1920 / Math.max(bitmap.width, bitmap.height));
      const canvas = document.createElement('canvas');
      canvas.width = Math.max(1, Math.round(bitmap.width * scale));
      canvas.height = Math.max(1, Math.round(bitmap.height * scale));
      const context = canvas.getContext('2d');
      if (!context) throw new Error('This browser could not prepare the image.');
      context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      const optimized = await canvasBlob(canvas, file.type, file.type === 'image/jpeg' ? 0.82 : 0.80);
      let useOptimized = !!(optimized && optimized.type === file.type && (scale < 1 || optimized.size < file.size * 0.95));
      let image = useOptimized ? optimized : file;
      if (image.size > 4 * 1024 * 1024 && file.size <= 4 * 1024 * 1024) { image = file; useOptimized = false; }
      if (image.size > 4 * 1024 * 1024) throw new Error('The optimized image is still larger than 4 MB. Choose a smaller image or reduce its dimensions.');
      const thumbScale = Math.min(1, 480 / Math.max(bitmap.width, bitmap.height));
      const thumbCanvas = document.createElement('canvas');
      thumbCanvas.width = Math.max(1, Math.round(bitmap.width * thumbScale));
      thumbCanvas.height = Math.max(1, Math.round(bitmap.height * thumbScale));
      const thumbContext = thumbCanvas.getContext('2d');
      if (!thumbContext) return { image, thumbnail: null, optimized: useOptimized };
      thumbContext.drawImage(bitmap, 0, 0, thumbCanvas.width, thumbCanvas.height);
      let thumbnail = await canvasBlob(thumbCanvas, 'image/webp', 0.76);
      if (!thumbnail || thumbnail.type !== 'image/webp') thumbnail = await canvasBlob(thumbCanvas, 'image/jpeg', 0.78);
      return { image, thumbnail: thumbnail && /^image\/(?:webp|jpeg)$/.test(thumbnail.type) ? thumbnail : null, optimized: useOptimized };
    } finally { bitmap.close?.(); }
  };
  const sendPreparedLessonImage = async (file, prepared, replacePath = '', topicSlug = topic?.slug || '') => {
    const body = new FormData();
    body.set('action', 'upload_lesson_image'); body.set('course', course); body.set('topic', topicSlug); body.set('_csrf', config.csrf); body.set('image', prepared.image, file.name);
    body.set('image_optimized', prepared.optimized ? '1' : '0');
    if (replacePath) body.set('replace_path', replacePath);
    if (prepared.thumbnail) body.set('thumbnail', prepared.thumbnail, prepared.thumbnail.type === 'image/webp' ? 'preview.webp' : 'preview.jpg');
    const response = await fetch(config.contentApi, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body });
    if (response.status === 401) { location.href = '/login'; throw new Error('Your session expired.'); }
    const responseText = await response.text();
    const jsonStart = responseText.indexOf('{"success":');
    if (jsonStart < 0) throw new Error('The server returned an invalid image response. Check the server error log before retrying.');
    let result;
    try { result = JSON.parse(responseText.slice(jsonStart)); }
    catch { throw new Error('The server returned an invalid image response. Check the server error log before retrying.'); }
    if (!response.ok || !result.success) throw new Error(result.message || 'The image could not be saved.');
    return result;
  };
  const safeToLeave = () => !dirty || confirm('Discard your unsaved lesson changes?');
  const setDirty = value => { dirty = value; if ($('#save-lesson')) $('#save-lesson').disabled = !value; if ($('#save-state')) $('#save-state').textContent = value ? 'Unsaved changes' : 'Saved'; };
  const date = value => value ? new Date(value).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' }) : '-';
  const renderCourses = () => {
    if (!$('#courses-body')) return;
    const query = $('#course-search').value.toLowerCase(), status = $('#course-status').value;
    const filtered = courses.filter(item => `${item.title} ${item.category}`.toLowerCase().includes(query) && (status === '' || String(item.is_active) === status));
    $('#count-courses').textContent = courses.length;
    $('#count-lessons').textContent = courses.reduce((sum, item) => sum + item.topics_count, 0);
    $('#count-published').textContent = courses.filter(item => item.is_active).length;
    $('#courses-body').innerHTML = filtered.length ? filtered.map(item => `<tr><td><strong>${escape(item.title)}</strong><small>${escape(item.difficulty)} / ${item.sections_count} sections</small><small>${item.access === 'paid' ? `Paid / ${escape(item.currency)} ${escape(item.price)}` : 'Free'}</small></td><td>${escape(item.category)}</td><td>${item.topics_count}</td><td><span class="status ${item.is_active ? 'published' : ''}">${item.is_active ? 'Published' : 'Draft'}</span></td><td>${escape(date(item.updated_at))}</td><td><div class="table-actions"><a class="button" href="/admin/lessons?course=${encodeURIComponent(item.slug)}">Edit lessons</a>${item.is_active ? `<a class="button" href="/course?course=${encodeURIComponent(item.slug)}" target="_blank" rel="noopener">View</a>` : ''}</div></td></tr>`).join('') : '<tr><td colspan="6">No courses match your search.</td></tr>';
  };
  const loadCourses = async () => { courses = (await api(config.contentApi)).courses; renderCourses(); };
  const updateParents = () => {
    const section = $('#new-lesson-section').value;
    $('#new-section-label').hidden = !!section;
    $('#new-section-label input').required = !section;
    $('#new-lesson-parent').innerHTML = '<option value="">None</option>' + (payload?.topics || []).filter(item => item.section_slug === section).map(item => `<option value="${escape(item.slug)}">${escape(item.title)}</option>`).join('');
  };
  const renderOutline = () => {
    const query = $('#lesson-search').value.toLowerCase();
    const sections = payload?.course.sections || [];
    $('#outline').innerHTML = sections.map(section => {
      const topics = payload.topics.filter(item => item.section_slug === section.slug && `${item.title} ${item.slug}`.toLowerCase().includes(query));
      if (!topics.length) return '';
      return `<details class="outline-section" open><summary>${escape(section.title)}</summary>${topics.map(item => `<button type="button" class="outline-topic ${item.slug === topic?.slug ? 'active' : ''}" data-topic="${escape(item.slug)}" style="padding-left:${10 + item.depth * 12}px">${escape(item.title)}</button>`).join('')}</details>`;
    }).join('') || '<p>No lessons found.</p>';
  };
  let lessonImages = [];
  const renderLessonImageGallery = images => {
    const gallery = $('#lesson-image-gallery');
    lessonImages = images;
    const optimizeButton = $('#optimize-existing-images');
    if (optimizeButton) optimizeButton.hidden = lessonImages.length === 0;
    const query = ($('#lesson-image-search')?.value || '').trim().toLowerCase();
    const filter = $('#lesson-image-filter')?.value || 'all';
    const filtered = lessonImages.filter(image => {
      const searchable = `${image.name} ${image.path} ${image.alt || ''} ${image.caption || ''}`.toLowerCase();
      return searchable.includes(query) && (filter === 'all' || (filter === 'used' ? image.used : !image.used));
    });
    const count = $('#lesson-image-count');
    if (count) count.textContent = `${filtered.length} of ${lessonImages.length} image${lessonImages.length === 1 ? '' : 's'}`;
    if (!lessonImages.length) {
      gallery.innerHTML = '<p class="lesson-image-empty">No images uploaded for this lesson yet.</p>';
      return;
    }
    if (!filtered.length) {
      gallery.innerHTML = '<p class="lesson-image-empty">No images match these filters.</p>';
      return;
    }
    gallery.innerHTML = filtered.map(image => `<article class="lesson-image-card" role="listitem"><a class="lesson-image-preview" href="${escape(image.path)}" target="_blank" rel="noopener" aria-label="Open image ${escape(image.name)}"><img src="${escape(image.preview || image.path)}" alt="Preview of ${escape(image.name)}" loading="lazy"></a><div class="lesson-image-card-info"><strong>${escape(image.name)}</strong><small>${image.width} × ${image.height} · ${image.used ? 'In lesson content' : 'Uploaded'}</small><code>${escape(image.path)}</code></div><div class="lesson-image-metadata"><label>Alt text <span>(required)</span><input type="text" data-image-alt maxlength="300" value="${escape(image.alt || '')}" placeholder="Describe the important information in this image"></label><label>Caption <span>(optional)</span><input type="text" data-image-caption maxlength="500" value="${escape(image.caption || '')}" placeholder="Add a caption for students"></label></div><div class="lesson-image-card-actions"><button type="button" data-save-lesson-image="${escape(image.path)}">Save details</button><button type="button" data-copy-lesson-image="${escape(image.path)}">Copy path</button><button type="button" data-insert-lesson-image="${escape(image.path)}">Insert into lesson</button><button type="button" data-replace-trigger>Replace image</button><input class="lesson-image-replace-input" type="file" data-replace-image="${escape(image.path)}" accept=".${escape(image.name.split('.').pop())}" aria-label="Choose replacement for ${escape(image.name)}"><button type="button" class="danger-text" data-delete-lesson-image="${escape(image.path)}" data-image-used="${image.used ? 'true' : 'false'}">Delete</button></div></article>`).join('');
  };
  const loadLessonImages = async () => {
    const gallery = $('#lesson-image-gallery');
    if (!gallery || !course || !topic) return;
    gallery.innerHTML = '<p class="lesson-image-empty">Loading this lesson’s images…</p>';
    try {
      const result = await api(`${config.contentApi}?course=${encodeURIComponent(course)}&topic=${encodeURIComponent(topic.slug)}&images=1`);
      renderLessonImageGallery(result.data.images || []);
    } catch (error) {
      gallery.innerHTML = `<p class="lesson-image-empty">Could not load this lesson’s gallery: ${escape(error.message)}</p>`;
    }
  };
  $('#lesson-image-search')?.addEventListener('input', () => renderLessonImageGallery(lessonImages));
  $('#lesson-image-filter')?.addEventListener('change', () => renderLessonImageGallery(lessonImages));
  $('#optimize-existing-images')?.addEventListener('click', () => {
    const images = [...lessonImages];
    if (!images.length || busy) return;
    if (!confirm(`Optimize ${images.length} image${images.length === 1 ? '' : 's'} in this lesson? Each changed image will be backed up privately before replacement, and lesson paths and captions will be kept.`)) return;
    const button = $('#optimize-existing-images');
    const status = $('#lesson-image-optimize-status');
    run(async () => {
      let optimized = 0, skipped = 0;
      const failed = [];
      status.hidden = false;
      button.disabled = true;
      for (let index = 0; index < images.length; index++) {
        const image = images[index];
        if (image.optimized && image.has_preview) { skipped++; continue; }
        status.textContent = `Preparing image ${index + 1} of ${images.length}: ${image.name}`;
        try {
          const response = await fetch(`${image.path}?v=${image.modified}-${image.size || ''}`, { credentials: 'same-origin', cache: 'no-store' });
          if (!response.ok) throw new Error('Could not read this image.');
          const source = await response.blob();
          const file = new File([source], image.name, { type: source.type });
          const prepared = await prepareLessonImage(file);
          const needsUpdate = prepared.optimized || !image.has_preview;
          if (!needsUpdate) { skipped++; continue; }
          await sendPreparedLessonImage(file, prepared, image.path);
          optimized++;
        } catch (error) { failed.push(`${image.name}: ${error.message}`); }
      }
      await loadLessonImages();
      status.textContent = `Finished: ${optimized} optimized, ${skipped} already optimized or no smaller, ${failed.length} could not be processed.`;
      message(failed.length ? `${optimized} optimized; ${skipped} already optimized or no smaller; ${failed.length} failed. ${failed.slice(0, 2).join(' ')}` : `${optimized} image${optimized === 1 ? '' : 's'} optimized; ${skipped} already optimized or no smaller. Private backups were saved for changed images.`, failed.length > 0);
    }).finally(() => { button.disabled = false; });
  });
  $('#optimize-course-images')?.addEventListener('click', async () => {
    if (!course || !payload || busy) return;
    let images;
    try {
      const result = await api(`${config.contentApi}?course=${encodeURIComponent(course)}&images=all`);
      images = result.data.images || [];
    } catch (error) { message(error.message, true); return; }
    if (!images.length) { message('This course has no lesson images to optimize.'); return; }
    if (!confirm(`Review and optimize up to ${images.length} images across ${payload.topics.length} lessons? Each changed image will be backed up privately, and its lesson path and saved details will be preserved.`)) return;
    const button = $('#optimize-course-images');
    const progress = $('#course-image-progress');
    const progressBar = $('#course-image-progress-bar');
    const progressLabel = $('#course-image-progress-label');
    run(async () => {
      let updated = 0, skipped = 0;
      const failed = [];
      progress.hidden = false;
      progressBar.max = Math.max(1, images.length);
      progressBar.value = 0;
      button.disabled = true;
      for (let index = 0; index < images.length; index++) {
        const image = images[index];
        progressLabel.textContent = `Image ${index + 1} of ${images.length} · ${image.topic_title} · ${image.name}`;
        try {
          if (image.optimized && image.has_preview) skipped++;
          else {
            const response = await fetch(`${image.path}?v=${image.modified}-${image.size || ''}`, { credentials: 'same-origin', cache: 'no-store' });
            if (!response.ok) throw new Error('Could not read this image.');
            const source = await response.blob();
            const file = new File([source], image.name, { type: source.type });
            const prepared = await prepareLessonImage(file);
            if (prepared.optimized || !image.has_preview) {
              await sendPreparedLessonImage(file, prepared, image.path, image.topic_slug);
              updated++;
            } else skipped++;
          }
        } catch (error) { failed.push(`${image.topic_title} / ${image.name}: ${error.message}`); }
        progressBar.value = index + 1;
      }
      if (topic && course) await loadLessonImages();
      progressLabel.textContent = `Finished: ${updated} updated, ${skipped} already optimized or no smaller, ${failed.length} failed.`;
      message(failed.length ? `${updated} images updated; ${skipped} already optimized or no smaller; ${failed.length} failed. ${failed.slice(0, 2).join(' ')}` : `${updated} images optimized or given a gallery preview; ${skipped} already optimized or no smaller. Private backups were saved for changed images.`, failed.length > 0);
    }).finally(() => { button.disabled = false; });
  });
  const insertLessonImage = (imagePath, altText, caption) => {
    const textarea = $('#lesson-form').elements.lesson_content;
    const captionMarkup = caption.trim() ? `\n  <figcaption>${escape(caption.trim())}</figcaption>` : '';
    const markup = `\n<figure>\n  <img src="${escape(imagePath)}" alt="${escape(altText.trim())}" style="max-width:100%;height:auto;">${captionMarkup}\n</figure>\n`;
    textarea.setRangeText(markup, textarea.selectionStart, textarea.selectionEnd, 'end');
    textarea.dispatchEvent(new Event('input', { bubbles: true }));
    selectSource('lesson_content');
    textarea.focus();
  };
  const fillTopic = async data => {
    topic = data;
    const form = $('#lesson-form');
    form.hidden = false; $('#lesson-empty').hidden = true;
    for (const key of ['title', 'slug', 'summary', 'position', 'lesson_content', 'example_html', 'example_css', 'example_js']) form.elements[key].value = data[key] ?? '';
    form.elements.has_example.checked = !!(data.html || data.css || data.js);
    form.elements.example_allow_forms.checked = !!data.example_allow_forms;
    $('#lesson-heading').textContent = data.title;
    await loadLessonImages();
    $('#lesson-section').textContent = data.section_title;
    $('#lesson-file').textContent = `content/courses/${course}/${data.lesson}`;
    $('#public-preview').href = `/course?course=${encodeURIComponent(course)}&topic=${encodeURIComponent(data.slug)}`;
    $('#public-preview').hidden = !Number(payload.course.is_active ?? 1);
    setDirty(false); renderOutline(); selectSource('lesson_content');
    history.replaceState(null, '', `/admin/lessons?course=${encodeURIComponent(course)}&topic=${encodeURIComponent(data.slug)}`);
  };
  const loadTopic = async slug => {
    const request = ++generation;
    $('#lesson-form').hidden = true; $('#lesson-empty').hidden = false;
    const result = await api(`${config.contentApi}?course=${encodeURIComponent(course)}&topic=${encodeURIComponent(slug)}`);
    if (request === generation) await fillTopic(result.data.topic);
  };
  const loadCourse = async (slug, preferredTopic = '') => {
    ++generation; course = slug; topic = null; setDirty(false);
    $('#lesson-form').hidden = true; $('#lesson-empty').hidden = false;
    $('#lesson-course').value = course;
    payload = (await api(`${config.contentApi}?course=${encodeURIComponent(course)}`)).data;
    if ($('#optimize-course-images')) $('#optimize-course-images').disabled = false;
    renderOutline();
    $('#new-lesson-section').innerHTML = (payload.course.sections || []).map(section => `<option value="${escape(section.slug)}">${escape(section.title)}</option>`).join('') + '<option value="">New section</option>';
    updateParents();
    const selected = payload.topics.find(item => item.slug === preferredTopic) || payload.topics[0];
    if (selected) await loadTopic(selected.slug);
    else history.replaceState(null, '', `/admin/lessons?course=${encodeURIComponent(course)}`);
  };
  const selectSource = key => {
    document.querySelectorAll('[data-source-tab]').forEach(button => {
      const selected = button.dataset.sourceTab === key;
      button.setAttribute('aria-selected', String(selected)); button.tabIndex = selected ? 0 : -1;
      document.getElementById(button.getAttribute('aria-controls')).hidden = !selected;
    });
    const oldFrame = $('#draft-result');
    if (key !== 'result') { oldFrame.srcdoc = ''; return; }
    if (key === 'result') {
      const form = $('#lesson-form');
      const frame = oldFrame.cloneNode(false);
      if (!form.elements.has_example.checked) { frame.srcdoc = '<p>No live example enabled.</p>'; oldFrame.replaceWith(frame); return; }
      const doc = new DOMParser().parseFromString(form.elements.example_html.value, 'text/html');
      const css = doc.createElement('style'); css.textContent = form.elements.example_css.value; doc.head.append(css);
      const script = doc.createElement('script'); script.textContent = form.elements.example_js.value; doc.body.append(script);
      frame.srcdoc = '<!doctype html>' + doc.documentElement.outerHTML;
      oldFrame.replaceWith(frame);
    }
  };
  document.querySelectorAll('[data-source-tab]').forEach(button => {
    button.addEventListener('click', () => selectSource(button.dataset.sourceTab));
    button.addEventListener('keydown', event => {
      if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
      event.preventDefault(); const buttons = [...document.querySelectorAll('[data-source-tab]')];
      const next = buttons[(buttons.indexOf(button) + (event.key === 'ArrowRight' ? 1 : buttons.length - 1)) % buttons.length];
      selectSource(next.dataset.sourceTab); next.focus();
    });
  });
  document.querySelectorAll('[data-open]').forEach(button => button.addEventListener('click', () => {
    if (busy || !safeToLeave()) return;
    const dialog = document.getElementById(button.dataset.open);
    if (dialog.id === 'new-lesson' && !course) { message('Create a course first.', true); return; }
    dialog.querySelector('form').reset();
    dialog.querySelector('[data-slug]')?.removeAttribute('data-manual');
    if (dialog.id === 'new-lesson') updateParents();
    dialog.showModal();
  }));
  document.querySelectorAll('[data-close]').forEach(button => button.addEventListener('click', () => { if (!busy) button.closest('dialog').close(); }));
  document.querySelectorAll('[data-title]').forEach(input => input.addEventListener('input', () => { const target = input.form.querySelector('[data-slug]'); if (!target.dataset.manual) target.value = slugify(input.value); }));
  document.querySelectorAll('[data-slug]').forEach(input => input.addEventListener('input', () => { input.dataset.manual = 'true'; }));
  document.querySelectorAll('form[data-action]').forEach(form => form.addEventListener('submit', event => {
    event.preventDefault();
    run(async () => {
      const action = form.dataset.action;
      const data = Object.fromEntries(new FormData(form));
      data.action = action; data.course = course; data.topic = topic?.slug;
      if (action === 'save_course') data.is_active = form.elements.is_active.checked;
      const button = form.querySelector('[type="submit"]'); button.disabled = true;
      try {
        const result = await api(config.contentApi, data);
        form.closest('dialog').close();
        setDirty(false); message(result.message);
        if (action === 'create_course') { location.href = `/admin/lessons?course=${encodeURIComponent(result.course_slug)}`; return; }
        if ($('#lesson-course')) await loadCourse(course, result.topic_slug || topic?.slug);
        await loadCourses();
      } finally { button.disabled = false; }
    });
  }));
  $('#course-search')?.addEventListener('input', renderCourses);
  $('#course-status')?.addEventListener('change', renderCourses);
  $('#reload-courses')?.addEventListener('click', () => run(loadCourses));
  $('#lesson-search')?.addEventListener('input', renderOutline);
  $('#new-lesson-section')?.addEventListener('change', updateParents);
  $('#lesson-course')?.addEventListener('change', event => {
    if (busy || !safeToLeave()) { event.target.value = course; return; }
    run(() => loadCourse(event.target.value));
  });
  $('#outline')?.addEventListener('click', event => {
    const button = event.target.closest('[data-topic]');
    if (!button || busy || !safeToLeave()) return;
    run(() => loadTopic(button.dataset.topic));
  });
  $('#lesson-form')?.addEventListener('input', event => {
    if (!event.target.name) return;
    if (event.target.name.startsWith('example_') && event.target.tagName === 'TEXTAREA') event.currentTarget.elements.has_example.checked = true;
    setDirty(true);
  });
  $('#lesson-form')?.addEventListener('submit', event => {
    event.preventDefault();
    run(async () => {
      const form = event.currentTarget;
      const data = { ...Object.fromEntries(new FormData(form)), action: 'save_lesson', course, topic: topic.slug, revision: topic.revision, has_example: form.elements.has_example.checked, example_allow_forms: form.elements.example_allow_forms.checked };
      form.inert = true; $('#save-state').textContent = 'Saving...';
      try { const result = await api(config.contentApi, data); setDirty(false); await loadCourse(course, result.topic_slug); message(result.message); }
      finally { form.inert = false; if (dirty) $('#save-state').textContent = 'Unsaved changes'; }
    });
  });
  $('#lesson-image-upload')?.addEventListener('change', event => {
    const input = event.currentTarget;
    const file = input.files?.[0];
    if (!file || !course || !topic) return;
    run(async () => {
      const prepared = await prepareLessonImage(file);
      const body = new FormData();
      body.set('action', 'upload_lesson_image'); body.set('course', course); body.set('topic', topic.slug); body.set('_csrf', config.csrf); body.set('image', prepared.image, file.name);
      body.set('image_optimized', prepared.optimized ? '1' : '0');
      if (prepared.thumbnail) body.set('thumbnail', prepared.thumbnail, prepared.thumbnail.type === 'image/webp' ? 'preview.webp' : 'preview.jpg');
      const response = await fetch(config.contentApi, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body });
      if (response.status === 401) { location.href = '/login'; throw new Error('Your session expired.'); }
      const responseText = await response.text();
      const jsonStart = responseText.indexOf('{"success":');
      if (jsonStart < 0) throw new Error('The server returned an invalid upload response. Check the server error log before retrying.');
      let result;
      try { result = JSON.parse(responseText.slice(jsonStart)); }
      catch { throw new Error('The server returned an invalid upload response. Check the server error log before retrying.'); }
      if (!response.ok || !result.success) throw new Error(result.message || 'The image could not be uploaded.');
      await loadLessonImages();
      message(result.message);
    }).finally(() => { input.value = ''; });
  });
  $('#lesson-image-gallery')?.addEventListener('click', event => {
    const trigger = event.target.closest('[data-replace-trigger]');
    if (trigger) trigger.closest('.lesson-image-card').querySelector('[data-replace-image]').click();
  });
  $('#lesson-image-gallery')?.addEventListener('change', event => {
    const input = event.target.closest('[data-replace-image]');
    const file = input?.files?.[0];
    if (!input || !file || !course || !topic) return;
    run(async () => {
      const prepared = await prepareLessonImage(file);
      const body = new FormData();
      body.set('action', 'upload_lesson_image'); body.set('course', course); body.set('topic', topic.slug); body.set('replace_path', input.dataset.replaceImage); body.set('_csrf', config.csrf); body.set('image', prepared.image, file.name);
      body.set('image_optimized', prepared.optimized ? '1' : '0');
      if (prepared.thumbnail) body.set('thumbnail', prepared.thumbnail, prepared.thumbnail.type === 'image/webp' ? 'preview.webp' : 'preview.jpg');
      const response = await fetch(config.contentApi, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body });
      if (response.status === 401) { location.href = '/login'; throw new Error('Your session expired.'); }
      const responseText = await response.text();
      const jsonStart = responseText.indexOf('{"success":');
      if (jsonStart < 0) throw new Error('The server returned an invalid replacement response. Check the server error log before retrying.');
      let result;
      try { result = JSON.parse(responseText.slice(jsonStart)); }
      catch { throw new Error('The server returned an invalid replacement response. Check the server error log before retrying.'); }
      if (!response.ok || !result.success) throw new Error(result.message || 'The image could not be replaced.');
      await loadLessonImages();
      message(result.message);
    }).finally(() => { input.value = ''; });
  });
  $('#lesson-image-gallery')?.addEventListener('click', async event => {
    const saveButton = event.target.closest('[data-save-lesson-image]');
    if (saveButton) {
      const card = saveButton.closest('.lesson-image-card');
      const alt = card.querySelector('[data-image-alt]').value.trim();
      const caption = card.querySelector('[data-image-caption]').value.trim();
      if (!alt) { message('Add descriptive alt text before saving or inserting this image.', true); card.querySelector('[data-image-alt]').focus(); return; }
      run(async () => {
        const result = await api(config.contentApi, { action: 'update_lesson_image_metadata', course, topic: topic.slug, path: saveButton.dataset.saveLessonImage, alt, caption });
        await loadLessonImages();
        message(result.message);
      });
      return;
    }
    const copyButton = event.target.closest('[data-copy-lesson-image]');
    if (copyButton) {
      try { await navigator.clipboard.writeText(copyButton.dataset.copyLessonImage); message('Image path copied.'); }
      catch (error) { message('The browser could not copy the path. You can copy it from the gallery card.', true); }
      return;
    }
    const insertButton = event.target.closest('[data-insert-lesson-image]');
    if (insertButton) {
      const card = insertButton.closest('.lesson-image-card');
      const alt = card.querySelector('[data-image-alt]').value.trim();
      const caption = card.querySelector('[data-image-caption]').value.trim();
      if (!alt) { message('Add descriptive alt text before inserting this image.', true); card.querySelector('[data-image-alt]').focus(); return; }
      let saved = false;
      await run(async () => {
        await api(config.contentApi, { action: 'update_lesson_image_metadata', course, topic: topic.slug, path: insertButton.dataset.insertLessonImage, alt, caption });
        saved = true;
      });
      if (saved) {
        insertLessonImage(insertButton.dataset.insertLessonImage, alt, caption);
        await loadLessonImages();
        message('Image details saved and markup added to Lesson. Save changes to publish it.');
      }
      return;
    }
    const deleteButton = event.target.closest('[data-delete-lesson-image]');
    if (!deleteButton || busy || !topic) return;
    const imagePath = deleteButton.dataset.deleteLessonImage;
    const used = deleteButton.dataset.imageUsed === 'true';
    const prompt = used
      ? 'This image is referenced in the lesson content. Deleting it will make that image disappear for students until you remove or replace the markup. Delete it?'
      : 'Delete this image from the lesson gallery? This cannot be undone.';
    if (!confirm(prompt)) return;
    run(async () => {
      const result = await api(config.contentApi, { action: 'delete_lesson_image', course, topic: topic.slug, path: imagePath });
      await loadLessonImages();
      message(result.message);
    });
  });
  $('#course-settings')?.addEventListener('click', () => {
    if (!payload || busy || !safeToLeave()) return;
    const form = $('#settings form');
    for (const name of ['title', 'category', 'description', 'difficulty', 'estimated_hours']) form.elements[name].value = payload.course[name] ?? '';
    form.elements.access.value = payload.course.access ?? 'free';
    form.elements.price.value = payload.course.price ?? '0.00';
    form.elements.currency.value = payload.course.currency ?? 'GHS';
    form.elements.is_active.checked = !!Number(payload.course.is_active ?? 1); $('#settings').showModal();
  });
  $('#remove-lesson')?.addEventListener('click', () => {
    if (!topic || busy || !safeToLeave()) return;
    const index = payload.topics.findIndex(item => item.slug === topic.slug);
    let descendants = 0;
    for (let next = index + 1; next < payload.topics.length && payload.topics[next].depth > topic.depth; next++) descendants++;
    $('#remove-description').textContent = topic.title + (descendants ? ` and its ${descendants} nested lessons` : '');
    $('#remove-confirm').showModal();
  });
  const renderPeople = () => {
    const query = $('#people-search').value.toLowerCase();
    $('#people-count').textContent = `${users.length} accounts`;
    $('#people-body').innerHTML = users.filter(user => `${user.name} ${user.email}`.toLowerCase().includes(query)).map(user => { const self = Number(user.id) === Number(config.user.id), suspended = Boolean(user.suspended_at); return `<tr><td><strong>${escape(user.name)}</strong></td><td>${escape(user.email)}</td><td><select aria-label="Role for ${escape(user.name)}" data-user-role="${user.id}" ${self ? 'disabled' : ''}><option value="student" ${user.role === 'student' ? 'selected' : ''}>Student</option><option value="admin" ${user.role === 'admin' ? 'selected' : ''}>Administrator</option></select></td><td>${suspended ? 'Suspended' : 'Active'}</td><td>${escape(date(user.created_at))}</td><td class="account-actions">${self ? 'Current account' : `<button type="button" data-account-action="${suspended ? 'restore' : 'suspend'}" data-user-id="${user.id}">${suspended ? 'Restore' : 'Suspend'}</button> <button type="button" class="danger-text" data-account-action="delete" data-user-id="${user.id}">Delete</button>`}</td></tr>`; }).join('') || '<tr><td colspan="6">No matching accounts.</td></tr>';
  };
  $('#people-search')?.addEventListener('input', renderPeople);
  $('#people-body')?.addEventListener('change', event => {
    const select = event.target.closest('[data-user-role]'); if (!select) return;
    const previous = users.find(user => Number(user.id) === Number(select.dataset.userRole)).role;
    if (busy || !confirm(`Change this account role to ${select.value}?`)) { select.value = previous; return; }
    run(async () => { select.disabled = true; try { const result = await api(config.usersApi, { action: 'update_role', user_id: select.dataset.userRole, role: select.value }); users = result.data.users; renderPeople(); message(result.message); } catch (error) { select.value = previous; throw error; } finally { select.disabled = false; } });
  });
  $('#people-body')?.addEventListener('click', event => {
    const button = event.target.closest('[data-account-action]'); if (!button || busy) return;
    const action = button.dataset.accountAction, target = users.find(item => Number(item.id) === Number(button.dataset.userId)); if (!target) return;
    if (action === 'delete' && !confirm(`Permanently delete ${target.name} (${target.email})? Their learning progress and enrollments will also be deleted. This cannot be undone.`)) return;
    let reason = '';
    if (action === 'suspend') reason = prompt(`Why are you suspending ${target.name}? (Optional)`, '') ?? null;
    if (reason === null) return;
    run(async () => { button.disabled = true; const result = await api(config.usersApi, { action, user_id: target.id, reason }); users = result.data.users; renderPeople(); message(result.message); });
  });
  $('#account-form')?.addEventListener('submit', event => {
    event.preventDefault(); const form = event.currentTarget;
    run(async () => { const button = form.querySelector('button'); button.disabled = true; try { const result = await api(config.usersApi, { ...Object.fromEntries(new FormData(form)), action: 'update_profile' }); message(result.message); for (const name of ['current_password', 'new_password', 'confirm_password']) form.elements[name].value = ''; } finally { button.disabled = false; } });
  });
  document.querySelectorAll('.studio-sidebar a').forEach(link => link.addEventListener('click', event => { if (!safeToLeave()) event.preventDefault(); }));
  window.addEventListener('beforeunload', event => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
  const loadEnrollments = async () => {
    const result = await api('/api/learning.php');
    $('#enrollments-body').innerHTML = result.enrollments.map(item => `<tr><td><strong>${escape(item.name)}</strong><small>${escape(item.email)}</small></td><td>${escape(courses.find(course => course.slug === item.course_slug)?.title || item.course_slug)}</td><td>${Number(item.is_active) ? 'Active' : 'Revoked'}</td><td>${escape(date(item.updated_at))}</td><td>${Number(item.is_active) ? `<button type="button" class="danger-text" data-revoke-user="${item.user_id}" data-revoke-course="${escape(item.course_slug)}">Revoke access</button>` : ''}</td></tr>`).join('') || '<tr><td colspan="5">No enrollments yet.</td></tr>';
  };
  $('#enrollment-form')?.addEventListener('submit', event => {
    event.preventDefault();
    const form = event.currentTarget;
    run(async () => {
      const user = users.find(item => item.email.toLowerCase() === form.elements.email.value.trim().toLowerCase());
      if (!user) throw new Error('No account with that email. The student must register first.');
      const button = form.querySelector('button'); button.disabled = true;
      try { const result = await api('/api/learning.php', { action: 'enroll', user_id: user.id, course: form.elements.course.value }); await loadEnrollments(); message(result.message); form.reset(); }
      finally { button.disabled = false; }
    });
  });
  $('#enrollments-body')?.addEventListener('click', event => {
    const button = event.target.closest('[data-revoke-user]');
    if (!button || busy || !confirm('Revoke course access? Progress will be retained.')) return;
    run(async () => { const result = await api('/api/learning.php', { action: 'revoke', user_id: button.dataset.revokeUser, course: button.dataset.revokeCourse }); await loadEnrollments(); message(result.message); });
  });
  run(async () => {
    if (config.view === 'users') { users = (await api(config.usersApi)).data.users; renderPeople(); return; }
    if (config.view === 'account') return;
    await loadCourses();
    if (config.view === 'enrollments') {
      users = (await api(config.usersApi)).data.users;
      $('#enrollment-people').innerHTML = users.map(user => `<option value="${escape(user.email)}">${escape(user.name)}</option>`).join('');
      const paid = courses.filter(item => item.access === 'paid');
      $('#enrollment-course').innerHTML = paid.map(item => `<option value="${escape(item.slug)}">${escape(item.title)}</option>`).join('') || '<option value="">No paid courses</option>';
      $('#enrollment-form button').disabled = !paid.length;
      await loadEnrollments(); return;
    }
    if (config.view === 'lessons') {
      $('#lesson-course').innerHTML = courses.map(item => `<option value="${escape(item.slug)}">${escape(item.title)}${item.is_active ? '' : ' (Draft)'}</option>`).join('');
      const params = new URLSearchParams(location.search);
      const selected = courses.find(item => item.slug === params.get('course')) || courses[0];
      if (selected) await loadCourse(selected.slug, params.get('topic') || '');
      else { $('#outline').textContent = 'No courses yet.'; $('#lesson-course').innerHTML = '<option>No courses</option>'; }
    }
  });
})();
