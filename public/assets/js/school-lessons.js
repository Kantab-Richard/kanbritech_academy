(() => {
  const config = JSON.parse(document.querySelector('#studio-config').textContent);
  const $ = selector => document.querySelector(selector);
  const form = $('#school-form'), classSelect = $('#school-class'), subjectSelect = $('#school-subject');
  const field = name => form.elements.namedItem(name);
  const escape = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
  const slugify = value => value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  let classes = [], sections = [], rows = [], revision = '', currentClass = '', currentSubject = '', original = '', images = [], dirty = false, busy = false, slugEdited = false;
  const notify = (text, error = false) => { const box = $('#studio-message'); box.textContent = text; box.hidden = !text; box.dataset.error = String(error); };
  const setDirty = value => { dirty = value; $('#school-save').disabled = !value; $('#school-save-state').textContent = value ? 'Unsaved changes' : 'Saved'; $('#school-public').hidden = value || !original || field('status').value !== 'published'; $('#school-export').hidden = !original; $('#school-export').disabled = value || !original; };
  const canLeave = () => !dirty || confirm('Discard unsaved lesson changes?');
  const api = async (query = '', data = null) => {
    const multipart = data instanceof FormData;
    const response = await fetch('/api/school-lessons.php' + query, { credentials: 'same-origin', ...(data ? { method: 'POST', ...(multipart ? { body: data } : { headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ...data, _csrf: config.csrf }) }) } : {}) });
    const body = await response.text();
    let result;
    try { result = JSON.parse(body); }
    catch { throw new Error('The server returned an invalid upload response. Check the PHP error log, then refresh and try again.'); }
    if (!response.ok || !result.success) throw new Error(result.message || 'The request could not be completed.');
    return result;
  };
  const run = async work => {
    if (busy) return;
    busy = true; $('#school-workspace').inert = true; $('#school-workspace').setAttribute('aria-busy', 'true');
    try { await work(); } catch (error) { notify(error.message, true); }
    finally { busy = false; $('#school-workspace').inert = false; $('#school-workspace').removeAttribute('aria-busy'); }
  };
  const renderOutline = () => {
    const query = $('#school-search').value.toLowerCase();
    $('#school-outline').innerHTML = sections.map((section, index) => {
      const items = rows.filter(row => row.section === index && `${row.topic.title} ${row.topic.slug}`.toLowerCase().includes(query));
      return `<section class="school-outline-section"><h2>${escape(section.title)}</h2>${items.map(row => `<button type="button" class="outline-topic ${row.topic.slug === original ? 'active' : ''}" data-school-topic="${escape(row.topic.slug)}" style="padding-left:${10 + row.depth * 12}px"><span>${escape(row.topic.title)}</span><small>${row.topic.status === 'draft' ? 'Draft' : 'Published'}</small></button>`).join('') || '<p>No lessons.</p>'}</section>`;
    }).join('') || '<p>No lessons in this subject yet.</p>';
  };
  const updateSection = () => { const isNew = field('section').value === 'new'; $('#school-new-section').hidden = !isNew; field('section_title').required = isNew; };
  const normalizeImageLayout = image => ({ wrap: ['inline', 'left', 'right', 'top-bottom', 'free'].includes(image?.wrap) ? image.wrap : 'inline', align: ['left', 'center', 'right'].includes(image?.align) ? image.align : 'center', width: Math.max(20, Math.min(100, Math.round((Number(image?.width) || 70) / 10) * 10)), position: image?.position === 'pinned' ? 'pinned' : 'flow' });
  const renderImages = () => {
    $('#school-images').innerHTML = images.map((image, index) => `<div class="school-image-row"><img src="${escape(image.src)}" alt="${escape(image.alt)}"><div><label>Alternative text<input data-image-alt="${index}" value="${escape(image.alt)}" maxlength="300" required></label><label>Caption<input data-image-caption="${index}" value="${escape(image.caption)}" maxlength="500"></label></div><div class="school-image-actions"><button type="button" data-image-layout="${index}">Layout</button><button type="button" data-insert-image="${index}">Insert at cursor</button><button type="button" data-remove-image="${index}" title="Remove image" aria-label="Remove image ${index + 1}">&times;</button></div></div>`).join('');
  };
  const renderPractice = practice => {
    const questions = Array.isArray(practice) ? practice : [];
    $('#school-practice-list').innerHTML = questions.map((item, index) => `<fieldset class="school-practice-row" data-practice-question><legend>Question ${index + 1}</legend><label>Question<input data-practice-prompt maxlength="600" value="${escape(item.prompt || '')}" placeholder="Write a question"></label><div class="school-practice-choices">${[0,1,2,3].map(choice => `<label>Option ${String.fromCharCode(65 + choice)}<input data-practice-choice="${choice}" maxlength="300" value="${escape((item.choices || [])[choice] || '')}"></label>`).join('')}</div><label>Correct answer<select data-practice-answer>${[0,1,2,3].map(choice => `<option value="${choice}" ${(Number(item.answer) || 0) === choice ? 'selected' : ''}>Option ${String.fromCharCode(65 + choice)}</option>`).join('')}</select></label><label>Explanation<textarea data-practice-explanation maxlength="700" rows="2" placeholder="Explain why the answer is correct">${escape(item.explanation || '')}</textarea></label><button type="button" data-practice-remove>Remove question</button></fieldset>`).join('') || '<p class="school-practice-empty">No practice questions yet. Add a few short questions to help learners check their understanding.</p>';
  };
  const readPractice = () => [...$('#school-practice-list').querySelectorAll('[data-practice-question]')].map(row => ({ prompt: row.querySelector('[data-practice-prompt]').value.trim(), choices: [...row.querySelectorAll('[data-practice-choice]')].map(input => input.value.trim()), answer: Number(row.querySelector('[data-practice-answer]').value), explanation: row.querySelector('[data-practice-explanation]').value.trim() })).filter(item => item.prompt || item.choices.some(Boolean));
  const renderTheory = theory => {
    const questions = Array.isArray(theory) ? theory : [];
    $('#school-theory-list').innerHTML = questions.map((item, index) => `<fieldset class="school-practice-row" data-theory-question><legend>Theory question ${index + 1}</legend><label>Question<input data-theory-prompt maxlength="600" value="${escape(item.prompt || '')}" placeholder="Write a theory question"></label><label>Suggested answer<textarea data-theory-answer maxlength="4000" rows="4" placeholder="Write the answer learners can compare with">${escape(item.answer || '')}</textarea></label><label>Marking points, one per line<textarea data-theory-points maxlength="1500" rows="3" placeholder="Optional: key facts or steps to look for">${escape(item.marking_points || '')}</textarea></label><label>Marks<input data-theory-marks type="number" min="0" max="20" value="${Number(item.marks) || 0}"></label><button type="button" data-theory-remove>Remove theory question</button></fieldset>`).join('') || '<p class="school-practice-empty">No theory questions yet. Add a question with its suggested answer for learners to self-check.</p>';
  };
  const readTheory = () => [...$('#school-theory-list').querySelectorAll('[data-theory-question]')].map(row => ({ prompt: row.querySelector('[data-theory-prompt]').value.trim(), answer: row.querySelector('[data-theory-answer]').value.trim(), marking_points: row.querySelector('[data-theory-points]').value.trim(), marks: Number(row.querySelector('[data-theory-marks]').value) || 0 })).filter(item => item.prompt || item.answer || item.marking_points);
  $('#school-practice-add').addEventListener('click', () => { const questions = readPractice(); questions.push({ prompt: '', choices: ['', '', '', ''], answer: 0, explanation: '' }); renderPractice(questions); document.querySelectorAll('#school-practice-list [data-practice-prompt]').item(questions.length - 1)?.focus(); setDirty(true); });
  $('#school-practice-list').addEventListener('click', event => { if (!event.target.closest('[data-practice-remove]')) return; const row = event.target.closest('[data-practice-question]'); const questions = readPractice(); questions.splice([...row.parentElement.children].indexOf(row), 1); renderPractice(questions); setDirty(true); });
  $('#school-practice-list').addEventListener('input', () => setDirty(true));
  $('#school-practice-list').addEventListener('change', () => setDirty(true));
  $('#school-theory-add').addEventListener('click', () => { const questions = readTheory(); questions.push({ prompt: '', answer: '', marking_points: '', marks: 0 }); renderTheory(questions); document.querySelectorAll('#school-theory-list [data-theory-prompt]').item(questions.length - 1)?.focus(); setDirty(true); });
  $('#school-theory-list').addEventListener('click', event => { if (!event.target.closest('[data-theory-remove]')) return; const row = event.target.closest('[data-theory-question]'); const questions = readTheory(); questions.splice([...row.parentElement.children].indexOf(row), 1); renderTheory(questions); setDirty(true); });
  $('#school-theory-list').addEventListener('input', () => setDirty(true));
  $('#school-theory-list').addEventListener('change', () => setDirty(true));
  const richEditor = $('#school-rich-editor');
  let richRange = null;
  let selectedImageFigure = null;
  let imageLayoutTarget = null;
  const imageLayoutDialog = $('#school-image-layout-dialog');
  const imageLayoutClasses = ['school-image-frame', 'school-image-wrap-inline', 'school-image-wrap-left', 'school-image-wrap-right', 'school-image-wrap-top-bottom', 'school-image-wrap-free', 'school-image-align-left', 'school-image-align-center', 'school-image-align-right', 'school-image-pinned', ...Array.from({ length: 9 }, (_, i) => `school-image-width-${(i + 2) * 10}`)];
  const applyImageLayout = (figure, layout) => {
    if (!figure) return;
    const clean = normalizeImageLayout(layout);
    figure.classList.remove(...imageLayoutClasses, 'school-is-layout-selected');
    figure.classList.add('school-inline-image', 'school-image-frame', `school-image-wrap-${clean.wrap}`, `school-image-align-${clean.align}`, `school-image-width-${clean.width}`);
    if (clean.position === 'pinned') figure.classList.add('school-image-pinned');
    if (Object.hasOwn(layout, 'height')) {
      const height = Math.max(60, Math.min(680, Math.round(Number(layout.height) / 10) * 10));
      if (Number(layout.height) > 0) { figure.classList.add('school-image-height-custom'); figure.style.height = `${height}px`; }
      else { figure.classList.remove('school-image-height-custom'); figure.style.removeProperty('height'); }
    }
    if (clean.wrap !== 'free') { figure.style.removeProperty('left'); figure.style.removeProperty('top'); }
    return clean;
  };
  const openImageLayout = (target, previewSrc = '') => {
    imageLayoutTarget = target;
    const layout = normalizeImageLayout(target.figure ? {
      wrap: [...target.figure.classList].find(name => name.startsWith('school-image-wrap-'))?.replace('school-image-wrap-', ''),
      align: [...target.figure.classList].find(name => name.startsWith('school-image-align-'))?.replace('school-image-align-', ''),
      width: Number([...target.figure.classList].find(name => name.startsWith('school-image-width-'))?.replace('school-image-width-', '')),
      height: target.figure.classList.contains('school-image-height-custom') ? parseFloat(target.figure.style.height) || target.figure.getBoundingClientRect().height : 0,
      position: target.figure.classList.contains('school-image-pinned') ? 'pinned' : 'flow'
    } : images[target.index]);
    $('#school-image-wrap').value = layout.wrap; $('#school-image-align').value = layout.align; $('#school-image-width').value = layout.width; $('#school-image-width-value').value = `${layout.width}%`;
    const imageHeight = target.figure ? (target.figure.classList.contains('school-image-height-custom') ? parseFloat(target.figure.style.height) || target.figure.getBoundingClientRect().height : 0) : Number(images[target.index]?.height) || 0;
    const customHeight = imageHeight > 0;
    $('#school-image-height-auto').checked = !customHeight; $('#school-image-height').disabled = !customHeight;
    $('#school-image-height').value = customHeight ? Math.max(60, Math.min(680, Math.round(imageHeight / 10) * 10)) : Math.max(60, Math.min(680, Math.round((target.figure?.getBoundingClientRect().height || 240) / 10) * 10));
    $('#school-image-height-value').value = customHeight ? `${$('#school-image-height').value}px` : 'Auto';
    imageLayoutDialog.querySelector(`[name="school-image-position"][value="${layout.position}"]`).checked = true;
    const preview = $('#school-image-layout-preview'); preview.src = previewSrc || target.figure?.querySelector('img')?.src || images[target.index]?.src || ''; preview.hidden = !preview.src;
    imageLayoutDialog.showModal();
  };
  $('#school-image-width').addEventListener('input', event => { $('#school-image-width-value').value = `${event.target.value}%`; });
  $('#school-image-height-auto').addEventListener('change', event => { $('#school-image-height').disabled = event.target.checked; $('#school-image-height-value').value = event.target.checked ? 'Auto' : `${$('#school-image-height').value}px`; });
  $('#school-image-height').addEventListener('input', event => { $('#school-image-height-value').value = `${event.target.value}px`; });
  $('#school-image-layout-close').addEventListener('click', () => imageLayoutDialog.close());
  $('#school-image-layout-cancel').addEventListener('click', () => imageLayoutDialog.close());
  $('#school-image-layout-form').addEventListener('submit', event => {
    event.preventDefault();
    const layout = { ...normalizeImageLayout({ wrap: $('#school-image-wrap').value, align: $('#school-image-align').value, width: $('#school-image-width').value, position: imageLayoutDialog.querySelector('[name="school-image-position"]:checked')?.value }), height: $('#school-image-height-auto').checked ? 0 : Number($('#school-image-height').value) };
    if (imageLayoutTarget?.figure) { applyImageLayout(imageLayoutTarget.figure, layout); selectedImageFigure = imageLayoutTarget.figure; selectedImageFigure.classList.add('school-is-layout-selected'); $('#school-image-layout-open').disabled = false; syncRichContent(); }
    if (Number.isInteger(imageLayoutTarget?.index) && images[imageLayoutTarget.index]) { images[imageLayoutTarget.index] = { ...images[imageLayoutTarget.index], ...layout }; renderImages(); }
    imageLayoutDialog.close(); setDirty(true);
  });
  $('#school-image-layout-open').addEventListener('click', () => { if (selectedImageFigure) openImageLayout({ figure: selectedImageFigure }); });
  const rememberRichRange = () => {
    const selection = window.getSelection();
    if (selection?.rangeCount && richEditor.contains(selection.anchorNode)) richRange = selection.getRangeAt(0).cloneRange();
  };
  document.addEventListener('selectionchange', rememberRichRange);
  richEditor.addEventListener('keyup', rememberRichRange);
  richEditor.addEventListener('mouseup', rememberRichRange);
  richEditor.addEventListener('click', event => {
    const figure = event.target.closest('figure.school-inline-image');
    richEditor.querySelectorAll('.school-is-layout-selected').forEach(node => { node.classList.remove('school-is-layout-selected'); node.querySelectorAll('.school-image-resize-handle').forEach(handle => handle.remove()); });
    selectedImageFigure = figure;
    if (figure) {
      figure.classList.add('school-is-layout-selected');
      if (!figure.querySelector('.school-image-resize-handle')) {
        for (const [axis, label, text] of [['width', 'Drag to change image width', '↔'], ['height', 'Drag to change image height', '↕']]) {
          const handle = document.createElement('button'); handle.type = 'button'; handle.className = `school-image-resize-handle school-image-resize-${axis}`; handle.dataset.resizeAxis = axis; handle.contentEditable = 'false'; handle.setAttribute('aria-label', label); handle.title = label; handle.textContent = text; figure.append(handle);
        }
      }
    }
    $('#school-image-layout-open').disabled = !figure;
  });
  let imageResizeDrag = null;
  richEditor.addEventListener('pointerdown', event => {
    const resizeHandle = event.target.closest('.school-image-resize-handle');
    const figure = event.target.closest('figure.school-inline-image');
    if (resizeHandle && selectedImageFigure) {
      event.preventDefault(); event.stopPropagation();
      imageResizeDrag = { figure: selectedImageFigure, axis: resizeHandle.dataset.resizeAxis || 'width', pointerX: event.clientX, pointerY: event.clientY, width: selectedImageFigure.getBoundingClientRect().width, height: selectedImageFigure.getBoundingClientRect().height, editorWidth: richEditor.clientWidth };
      event.target.setPointerCapture?.(event.pointerId);
      return;
    }
    if (!figure || event.target.closest('figcaption')) return;
    event.preventDefault();
    selectedImageFigure = figure;
    imageMoveDrag = { figure, pointerX: event.clientX, pointerY: event.clientY, left: parseFloat(figure.style.left) || 0, top: parseFloat(figure.style.top) || 0, moved: false };
    figure.setPointerCapture?.(event.pointerId);
  });
  richEditor.addEventListener('pointermove', event => {
    if (!imageResizeDrag) return;
    if (imageResizeDrag.axis === 'height') {
      const height = Math.max(60, Math.min(680, Math.round((imageResizeDrag.height + event.clientY - imageResizeDrag.pointerY) / 10) * 10));
      const figure = imageResizeDrag.figure; figure.classList.add('school-image-height-custom'); figure.style.height = `${height}px`;
      syncRichContent(); setDirty(true); return;
    }
    const percent = Math.round((imageResizeDrag.width + event.clientX - imageResizeDrag.pointerX) / imageResizeDrag.editorWidth * 10) * 10;
    applyImageLayout(imageResizeDrag.figure, { wrap: [...imageResizeDrag.figure.classList].find(name => name.startsWith('school-image-wrap-'))?.replace('school-image-wrap-', ''), align: [...imageResizeDrag.figure.classList].find(name => name.startsWith('school-image-align-'))?.replace('school-image-align-', ''), width: Math.max(20, Math.min(100, percent)), position: imageResizeDrag.figure.classList.contains('school-image-pinned') ? 'pinned' : 'flow' });
    imageResizeDrag.figure.classList.add('school-is-layout-selected');
    syncRichContent(); setDirty(true);
  });
  let imageMoveDrag = null;
  richEditor.addEventListener('pointermove', event => {
    if (!imageMoveDrag) return;
    const figure = imageMoveDrag.figure;
    const deltaX = event.clientX - imageMoveDrag.pointerX, deltaY = event.clientY - imageMoveDrag.pointerY;
    if (!imageMoveDrag.moved && Math.hypot(deltaX, deltaY) < 3) return;
    if (!imageMoveDrag.moved) {
      imageMoveDrag.moved = true;
      figure.classList.add('school-image-wrap-free', 'school-is-layout-selected');
      figure.classList.remove('school-image-wrap-inline', 'school-image-wrap-left', 'school-image-wrap-right', 'school-image-wrap-top-bottom');
      $('#school-image-layout-open').disabled = false;
    }
    figure.style.left = `${Math.max(-3000, Math.min(3000, Math.round(imageMoveDrag.left + deltaX)))}px`;
    figure.style.top = `${Math.max(-3000, Math.min(3000, Math.round(imageMoveDrag.top + deltaY)))}px`;
    syncRichContent(); setDirty(true);
  });
  const finishImageResize = () => { imageResizeDrag = null; imageMoveDrag = null; };
  richEditor.addEventListener('pointerup', finishImageResize); richEditor.addEventListener('pointercancel', finishImageResize);
  const insertLessonImage = index => {
    const image = images[index];
    if (!image) return;
    richEditor.focus();
    const selection = window.getSelection();
    let range = richRange && richEditor.contains(richRange.commonAncestorContainer) ? richRange.cloneRange() : null;
    if (!range) { range = document.createRange(); range.selectNodeContents(richEditor); range.collapse(false); }
    selection.removeAllRanges(); selection.addRange(range);
    const figure = document.createElement('figure');
    figure.className = 'school-inline-image';
    const img = document.createElement('img'); img.src = image.src; img.alt = image.alt; img.loading = 'lazy'; figure.append(img);
    if (image.caption) { const caption = document.createElement('figcaption'); caption.textContent = image.caption; figure.append(caption); }
    applyImageLayout(figure, image);
    range.deleteContents(); range.insertNode(figure);
    const paragraph = document.createElement('p'); paragraph.append(document.createElement('br')); figure.after(paragraph);
    const caret = document.createRange(); caret.setStart(paragraph, 0); caret.collapse(true); selection.removeAllRanges(); selection.addRange(caret);
    richRange = caret.cloneRange(); syncRichContent(); setDirty(true); richEditor.scrollIntoView({ behavior: 'smooth', block: 'center' });
  };
  const syncRichContent = () => { const copy = richEditor.cloneNode(true); copy.querySelectorAll('.school-is-layout-selected').forEach(node => node.classList.remove('school-is-layout-selected')); copy.querySelectorAll('.school-image-resize-handle').forEach(node => node.remove()); field('content').value = copy.innerHTML; };
  const insertRichNode = (node, caretInside = false) => {
    richEditor.focus();
    const selection = window.getSelection();
    const range = richRange && richEditor.contains(richRange.commonAncestorContainer) ? richRange.cloneRange() : document.createRange();
    if (!richRange || !richEditor.contains(richRange.commonAncestorContainer)) { range.selectNodeContents(richEditor); range.collapse(false); }
    selection.removeAllRanges(); selection.addRange(range); range.deleteContents(); range.insertNode(node);
    let caret;
    if (caretInside) { caret = document.createRange(); caret.selectNodeContents(node); caret.collapse(false); }
    else { const paragraph = document.createElement('p'); paragraph.append(document.createElement('br')); node.after(paragraph); caret = document.createRange(); caret.setStart(paragraph, 0); caret.collapse(true); }
    selection.removeAllRanges(); selection.addRange(caret); richRange = caret.cloneRange(); syncRichContent(); setDirty(true);
  };
  const insertPageBreak = () => { const divider = document.createElement('hr'); divider.className = 'school-page-break'; insertRichNode(divider); };
  $('#school-insert-cover').addEventListener('mousedown', event => { rememberRichRange(); event.preventDefault(); });
  $('#school-insert-cover').addEventListener('click', () => {
    const cover = document.createElement('div'); cover.className = 'school-lesson-cover';
    const title = document.createElement('h2'); title.textContent = field('title').value.trim() || 'Lesson title';
    const summary = document.createElement('p'); summary.textContent = field('summary').value.trim() || 'Add a short introduction to this lesson.';
    cover.append(title, summary); insertRichNode(cover);
  });
  $('#school-insert-blank').addEventListener('mousedown', event => { rememberRichRange(); event.preventDefault(); });
  $('#school-insert-blank').addEventListener('click', () => { const paragraph = document.createElement('p'); paragraph.append(document.createElement('br')); insertRichNode(paragraph, true); });
  $('#school-insert-page-break').addEventListener('mousedown', event => { rememberRichRange(); event.preventDefault(); });
  $('#school-insert-page-break').addEventListener('click', insertPageBreak);
  document.querySelectorAll('[data-insert-symbol]').forEach(button => {
    button.addEventListener('mousedown', event => { rememberRichRange(); event.preventDefault(); });
    button.addEventListener('click', () => { const symbol = document.createTextNode(button.dataset.insertSymbol); insertRichNode(symbol, true); });
  });
  const setRichContent = (content, format) => {
    richEditor.replaceChildren();
    if (format === 'html') richEditor.innerHTML = content || '';
    else if (content) {
      for (const line of content.split(/\r?\n/)) {
        const paragraph = document.createElement('p');
        if (line) paragraph.append(document.createTextNode(line)); else paragraph.append(document.createElement('br'));
        richEditor.append(paragraph);
      }
    }
    syncRichContent();
  };
  const showWrite = () => {
    $('#school-write').hidden = false; $('#school-preview').hidden = true;
    $('#school-write-tab').setAttribute('aria-selected', 'true'); $('#school-preview-tab').setAttribute('aria-selected', 'false');
    $('#school-write-tab').tabIndex = 0; $('#school-preview-tab').tabIndex = -1;
  };
  const showLesson = row => {
    if (paintedFormat) { paintedFormat = null; setPainterActive(false); }
    form.reset(); original = row?.topic.slug || ''; images = (row?.topic.images || []).map(image => ({ ...image, ...normalizeImageLayout(image) })); slugEdited = false; richRange = null; selectedImageFigure = null; $('#school-image-layout-open').disabled = true;
    form.hidden = false; $('#school-empty').hidden = true;
    field('section').innerHTML = sections.map((section, index) => `<option value="${index}">${escape(section.title)}</option>`).join('') + '<option value="new">New section</option>';
    field('section').value = row ? String(row.section) : sections.length ? '0' : 'new';
    for (const name of ['title', 'slug', 'summary']) field(name).value = row?.topic[name] || '';
    field('content').value = row?.topic.content || '';
    setRichContent(row?.topic.content || '', row?.topic.content_format || 'plain');
    renderPractice(row?.topic.practice || []);
    renderTheory(row?.topic.theory || []);
    field('status').value = row?.topic.status || (row ? 'published' : 'draft');
    field('position').value = row ? row.position : (sections[0]?.topics.length || 0) + 1;
    field('slug').readOnly = !!original;
    $('#school-heading').textContent = row?.topic.title || 'New lesson';
    $('#school-context').textContent = `${classSelect.selectedOptions[0]?.textContent} / ${subjectSelect.selectedOptions[0]?.textContent}`;
    $('#school-delete').hidden = !row;
    $('#school-public').href = '/tutorials?' + new URLSearchParams({ class: currentClass, subject: currentSubject, topic: original });
    updateSection(); renderImages(); renderOutline(); showWrite(); setDirty(!row);
  };
  const loadSubject = async selectedSlug => {
    form.hidden = true; $('#school-empty').hidden = false; $('#school-new').disabled = true; $('#school-reload').disabled = true;
    rows = []; sections = []; original = ''; dirty = false; $('#school-outline').textContent = 'Loading lessons...';
    const result = await api('?' + new URLSearchParams({ class: currentClass, subject: currentSubject }));
    sections = result.sections; rows = result.rows; revision = result.revision;
    original = ''; dirty = false; form.hidden = true; $('#school-empty').hidden = false; $('#school-search').value = '';
    renderOutline(); $('#school-new').disabled = false; $('#school-reload').disabled = false;
    const selected = rows.find(row => row.topic.slug === selectedSlug);
    if (selected) showLesson(selected);
    history.replaceState(null, '', '/admin/school-lessons?' + new URLSearchParams({ class: currentClass, subject: currentSubject }));
  };
  const chooseClass = async (slug, subject = '') => {
    currentClass = slug; classSelect.value = slug;
    const subjects = classes.find(item => item.slug === slug)?.subjects || [];
    subjectSelect.innerHTML = subjects.map(item => `<option value="${escape(item.slug)}">${escape(item.title)}</option>`).join('');
    currentSubject = subjects.some(item => item.slug === subject) ? subject : subjects[0]?.slug || '';
    subjectSelect.value = currentSubject; subjectSelect.disabled = !subjects.length;
    if (currentSubject) await loadSubject();
    else { original = ''; dirty = false; rows = []; sections = []; form.hidden = true; $('#school-empty').hidden = false; renderOutline(); $('#school-new').disabled = true; $('#school-reload').disabled = true; }
  };
  const payload = () => ({ class: currentClass, subject: currentSubject, original_slug: original, revision, section: field('section').value === 'new' ? 'new' : Number(field('section').value), section_title: field('section_title').value, position: Number(field('position').value), ...Object.fromEntries(['title', 'slug', 'summary', 'content', 'status'].map(name => [name, field(name).value])), images, practice: readPractice(), theory: readTheory() });
  const ribbonTabs = [...document.querySelectorAll('.school-ribbon-tabs [role="tab"]')];
  const selectRibbonTab = tab => {
    for (const item of ribbonTabs) {
      const selected = item === tab;
      item.setAttribute('aria-selected', String(selected)); item.tabIndex = selected ? 0 : -1;
      const panel = document.getElementById(item.getAttribute('aria-controls'));
      if (panel) panel.hidden = !selected;
    }
  };
  ribbonTabs.forEach(tab => tab.addEventListener('click', () => selectRibbonTab(tab)));
  $('#school-ribbon .school-ribbon-tabs').addEventListener('keydown', event => {
    if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
    event.preventDefault();
    const current = ribbonTabs.indexOf(document.activeElement);
    const next = event.key === 'Home' ? 0 : event.key === 'End' ? ribbonTabs.length - 1 : (current + (event.key === 'ArrowRight' ? 1 : -1) + ribbonTabs.length) % ribbonTabs.length;
    ribbonTabs[next].focus(); selectRibbonTab(ribbonTabs[next]);
  });
  $('#school-editor-zoom').addEventListener('change', event => { richEditor.style.fontSize = `${Number(event.target.value)}px`; });
  $('#school-export').addEventListener('click', () => {
    if (!original || dirty) return;
    const query = new URLSearchParams({ action: 'export', class: currentClass, subject: currentSubject, topic: original });
    window.location.assign('/api/school-lessons.php?' + query);
  });
  const structureDialog = $('#school-structure-dialog');
  let schoolStructure = null;
  const structureApi = async data => {
    const response = await fetch('/api/school-structure.php', { credentials: 'same-origin', ...(data ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ...data, _csrf: config.csrf }) } : {}) });
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'The school catalogue could not be loaded.');
    return result;
  };
  const flattenSchoolClasses = () => schoolStructure.groups.flatMap((group, groupIndex) => group.classes.map(item => ({ ...item, groupIndex })));
  const renderSchoolStructure = () => {
    const groupChoices = schoolStructure.groups.map((group, index) => `<option value="${index}">${escape(group.title)}</option>`).join('');
    $('#school-groups-list').innerHTML = schoolStructure.groups.map((group, index) => `<div class="school-group-row"><label>Level name<input data-group-title="${index}" maxlength="80" value="${escape(group.title)}"></label><button type="button" data-remove-group="${index}" aria-label="Remove ${escape(group.title)}" ${group.classes.length ? 'disabled title="Move its classes first"' : ''}>&times;</button></div>`).join('') || '<p class="school-structure-empty">Add a school level to organize classes.</p>';
    $('#school-subjects-list').innerHTML = Object.entries(schoolStructure.subjects).map(([slug, subject]) => `<div class="school-subject-row" data-subject-row="${escape(slug)}"><label>Subject<input data-subject-title="${escape(slug)}" maxlength="100" value="${escape(subject.title)}"></label><div class="school-subject-meta"><label>Icon<input data-subject-icon="${escape(slug)}" maxlength="4" value="${escape(subject.icon)}"></label><label>Color<input data-subject-color="${escape(slug)}" type="color" value="${/^#[a-f\d]{6}$/i.test(subject.color || '') ? escape(subject.color) : '#2563eb'}"></label><code>${escape(slug)}</code><button type="button" data-remove-subject="${escape(slug)}" aria-label="Remove ${escape(subject.title)}">Remove</button></div></div>`).join('') || '<p class="school-structure-empty">Add the subjects your school teaches.</p>';
    $('#school-classes-list').innerHTML = flattenSchoolClasses().map(item => `<article class="school-class-card" data-class-card="${escape(item.slug)}"><div class="school-class-fields"><label>Class name<input data-class-title="${escape(item.slug)}" maxlength="80" value="${escape(item.title)}"></label><label>School level<select data-class-group="${escape(item.slug)}">${groupChoices}</select></label><code>${escape(item.slug)}</code><button type="button" data-remove-class="${escape(item.slug)}">Remove class</button></div><div class="school-class-subjects"><strong>Subjects taught</strong><div>${Object.entries(schoolStructure.subjects).map(([slug, subject]) => `<label><input type="checkbox" data-assignment="${escape(item.slug)}" value="${escape(slug)}" ${(schoolStructure.classes[item.slug] || []).includes(slug) ? 'checked' : ''}> ${escape(subject.title)}</label>`).join('') || '<span class="school-structure-empty">Add subjects first.</span>'}</div></div></article>`).join('') || '<p class="school-structure-empty">Add a class to get started.</p>';
    for (const item of flattenSchoolClasses()) { const select = $(`[data-class-group="${CSS.escape(item.slug)}"]`); if (select) select.value = String(item.groupIndex); }
  };
  const openSchoolStructure = async () => {
    if (!canLeave()) return;
    if (dirty) await loadSubject(original);
    $('#school-structure-status').textContent = 'Loading catalogue…';
    $('#school-structure-save').disabled = true;
    structureDialog.showModal();
    try {
      schoolStructure = await structureApi();
      renderSchoolStructure();
      $('#school-structure-status').textContent = 'Changes are saved to the school catalogue with an automatic backup.';
      $('#school-structure-save').disabled = false;
    } catch (error) { $('#school-structure-status').textContent = error.message; }
  };
  const moveClassToGroup = (slug, nextIndex) => {
    const classesNow = flattenSchoolClasses();
    const item = classesNow.find(row => row.slug === slug);
    if (!item || !schoolStructure.groups[nextIndex]) return;
    schoolStructure.groups[item.groupIndex].classes = schoolStructure.groups[item.groupIndex].classes.filter(row => row.slug !== slug);
    schoolStructure.groups[nextIndex].classes.push({ slug: item.slug, title: item.title });
  };
  $('#school-structure-open').addEventListener('click', () => run(openSchoolStructure));
  $('#school-structure-close').addEventListener('click', () => structureDialog.close());
  $('#school-structure-cancel').addEventListener('click', () => structureDialog.close());
  $('#school-add-group').addEventListener('click', () => {
    const title = prompt('Name this school level (for example, Kindergarten):');
    if (!title?.trim()) return;
    schoolStructure.groups.push({ title: title.trim(), classes: [] }); renderSchoolStructure();
  });
  $('#school-add-class').addEventListener('click', () => {
    if (!schoolStructure.groups.length) { $('#school-structure-status').textContent = 'Add a school level first.'; return; }
    const title = prompt('Class name (for example, Basic 10):');
    if (!title?.trim()) return;
    const slug = slugify(title);
    if (!slug || flattenSchoolClasses().some(item => item.slug === slug)) { $('#school-structure-status').textContent = 'That class name is empty or already in use.'; return; }
    schoolStructure.groups[0].classes.push({ slug, title: title.trim() }); schoolStructure.classes[slug] = []; renderSchoolStructure();
  });
  $('#school-add-subject').addEventListener('click', () => {
    const title = prompt('Subject name (for example, Creative Arts):');
    if (!title?.trim()) return;
    const slug = slugify(title);
    if (!slug || Object.hasOwn(schoolStructure.subjects, slug)) { $('#school-structure-status').textContent = 'That subject name is empty or already in use.'; return; }
    schoolStructure.subjects[slug] = { title: title.trim(), icon: title.trim().slice(0, 2).toUpperCase(), color: '#2563eb' }; schoolStructure.classes = Object.fromEntries(Object.entries(schoolStructure.classes).map(([key, list]) => [key, list])); renderSchoolStructure();
  });
  $('#school-structure-dialog').addEventListener('input', event => {
    const target = event.target;
    if (target.matches('[data-group-title]')) schoolStructure.groups[Number(target.dataset.groupTitle)].title = target.value;
    if (target.matches('[data-class-title]')) {
      const slug = target.dataset.classTitle, item = flattenSchoolClasses().find(row => row.slug === slug);
      if (item) schoolStructure.groups[item.groupIndex].classes.find(row => row.slug === slug).title = target.value;
    }
    const subjectSlug = target.dataset.subjectTitle || target.dataset.subjectIcon || target.dataset.subjectColor;
    if (subjectSlug && schoolStructure.subjects[subjectSlug]) {
      if (target.dataset.subjectTitle) schoolStructure.subjects[subjectSlug].title = target.value;
      if (target.dataset.subjectIcon) schoolStructure.subjects[subjectSlug].icon = target.value;
      if (target.dataset.subjectColor) schoolStructure.subjects[subjectSlug].color = target.value;
    }
  });
  $('#school-structure-dialog').addEventListener('change', event => {
    const target = event.target;
    if (target.matches('[data-class-group]')) { moveClassToGroup(target.dataset.classGroup, Number(target.value)); renderSchoolStructure(); }
    if (target.matches('[data-assignment]')) {
      const slug = target.dataset.assignment, assigned = new Set(schoolStructure.classes[slug] || []);
      if (target.checked) assigned.add(target.value); else assigned.delete(target.value);
      schoolStructure.classes[slug] = [...assigned];
    }
    if (target.matches('[data-group-title],[data-subject-title]')) renderSchoolStructure();
  });
  $('#school-structure-dialog').addEventListener('click', event => {
    const removeGroup = event.target.closest('[data-remove-group]');
    const removeClass = event.target.closest('[data-remove-class]');
    const removeSubject = event.target.closest('[data-remove-subject]');
    if (removeGroup && !removeGroup.disabled) { schoolStructure.groups.splice(Number(removeGroup.dataset.removeGroup), 1); renderSchoolStructure(); }
    if (removeClass) {
      const slug = removeClass.dataset.removeClass;
      schoolStructure.groups.forEach(group => { group.classes = group.classes.filter(item => item.slug !== slug); });
      delete schoolStructure.classes[slug]; renderSchoolStructure();
    }
    if (removeSubject) {
      const slug = removeSubject.dataset.removeSubject; delete schoolStructure.subjects[slug];
      for (const key of Object.keys(schoolStructure.classes)) schoolStructure.classes[key] = (schoolStructure.classes[key] || []).filter(item => item !== slug);
      renderSchoolStructure();
    }
  });
  $('#school-structure-save').addEventListener('click', () => run(async () => {
    const result = await structureApi({ action: 'save', revision: schoolStructure.revision, groups: schoolStructure.groups, subjects: schoolStructure.subjects, classes: schoolStructure.classes });
    $('#school-structure-status').textContent = result.message;
    structureDialog.close();
    const currentClassSlug = currentClass, currentSubjectSlug = currentSubject;
    const catalogue = await api(); classes = catalogue.groups.flatMap(group => group.classes);
    classSelect.innerHTML = catalogue.groups.map(group => `<optgroup label="${escape(group.title)}">${group.classes.map(item => `<option value="${escape(item.slug)}">${escape(item.title)}</option>`).join('')}</optgroup>`).join('');
    const keepClass = classes.some(item => item.slug === currentClassSlug) ? currentClassSlug : (classes[0]?.slug || '');
    if (keepClass) await chooseClass(keepClass, currentSubjectSlug);
    else { subjectSelect.innerHTML = ''; subjectSelect.disabled = true; form.hidden = true; $('#school-empty').hidden = false; $('#school-outline').textContent = 'Add a class and subject to begin.'; }
    notify(result.message);
  }));
  classSelect.addEventListener('change', () => { const next = classSelect.value; if (!canLeave()) { classSelect.value = currentClass; return; } run(() => chooseClass(next)); });
  subjectSelect.addEventListener('change', () => { const next = subjectSelect.value; if (!canLeave()) { subjectSelect.value = currentSubject; return; } run(async () => { currentSubject = next; await loadSubject(); }); });
  $('#school-reload').addEventListener('click', () => { if (canLeave()) run(() => loadSubject(original)); });
  $('#school-new').addEventListener('click', () => { if (canLeave()) { showLesson(null); field('title').focus(); } });
  $('#school-search').addEventListener('input', renderOutline);
  $('#school-outline').addEventListener('click', event => { const button = event.target.closest('[data-school-topic]'); if (button && canLeave()) showLesson(rows.find(row => row.topic.slug === button.dataset.schoolTopic)); });
  form.addEventListener('input', event => {
    if (event.target.closest('.school-ribbon')) return;
    if (event.target === richEditor) syncRichContent();
    if (event.target === field('slug')) slugEdited = true;
    if (event.target === field('title')) { $('#school-heading').textContent = field('title').value || 'New lesson'; if (!original && !slugEdited) field('slug').value = slugify(field('title').value); }
    if (event.target.matches('[data-image-alt]')) images[Number(event.target.dataset.imageAlt)].alt = event.target.value;
    if (event.target.matches('[data-image-caption]')) images[Number(event.target.dataset.imageCaption)].caption = event.target.value;
    if (event.target.matches('[data-image-alt], [data-image-caption]')) {
      const index = Number(event.target.dataset.imageAlt ?? event.target.dataset.imageCaption);
      const figure = [...richEditor.querySelectorAll('figure.school-inline-image')].find(node => node.querySelector('img')?.getAttribute('src') === images[index]?.src);
      if (figure) {
        const img = figure.querySelector('img'); img.alt = images[index].alt;
        let caption = figure.querySelector('figcaption');
        if (images[index].caption) { if (!caption) { caption = document.createElement('figcaption'); figure.append(caption); } caption.textContent = images[index].caption; }
        else caption?.remove();
        syncRichContent();
      }
    }
    setDirty(true);
  });
  field('section').addEventListener('change', updateSection);
  document.querySelectorAll('[data-rich-command]').forEach(button => {
    button.addEventListener('mousedown', event => event.preventDefault());
    button.addEventListener('click', () => { richEditor.focus(); if (!['cut', 'copy', 'undo', 'redo'].includes(button.dataset.richCommand)) document.execCommand('styleWithCSS', false, true); document.execCommand(button.dataset.richCommand, false); syncRichContent(); if (button.dataset.richCommand !== 'copy') setDirty(true); });
  });
  const restoreRichSelection = () => {
    richEditor.focus();
    const selection = window.getSelection();
    if (richRange && richEditor.contains(richRange.commonAncestorContainer)) { selection.removeAllRanges(); selection.addRange(richRange.cloneRange()); }
    return selection;
  };
  const applyInlineCommand = (command, value) => {
    restoreRichSelection(); document.execCommand('styleWithCSS', false, true); document.execCommand(command, false, value);
    syncRichContent(); rememberRichRange(); setDirty(true);
  };
  const applyFontSize = size => {
    const px = Math.max(8, Math.min(48, Number(size) || 12));
    const levels = [{ px: 8, level: '1' }, { px: 10, level: '2' }, { px: 12, level: '3' }, { px: 14, level: '4' }, { px: 18, level: '5' }, { px: 24, level: '6' }, { px: 36, level: '7' }];
    const level = levels.reduce((best, item) => Math.abs(item.px - px) < Math.abs(best.px - px) ? item : best).level;
    applyInlineCommand('fontSize', level);
  };
  $('#school-font-family').addEventListener('change', event => applyInlineCommand('fontName', event.target.value));
  $('#school-font-size').addEventListener('change', event => applyFontSize(event.target.value));
  const changeSelectedFontSize = direction => {
    const selection = restoreRichSelection();
    if (!selection.rangeCount || !richEditor.contains(selection.anchorNode)) { notify('Select lesson text first.', true); return; }
    const node = selection.anchorNode.nodeType === Node.ELEMENT_NODE ? selection.anchorNode : selection.anchorNode.parentElement;
    const current = Number.parseFloat(getComputedStyle(node).fontSize) || 12;
    const sizes = [8, 10, 12, 14, 18, 24, 36];
    const index = sizes.reduce((best, size, at) => Math.abs(size - current) < Math.abs(sizes[best] - current) ? at : best, 0);
    applyFontSize(sizes[Math.max(0, Math.min(sizes.length - 1, index + direction))]);
  };
  $('#school-font-grow').addEventListener('mousedown', event => event.preventDefault());
  $('#school-font-grow').addEventListener('click', () => changeSelectedFontSize(1));
  $('#school-font-shrink').addEventListener('mousedown', event => event.preventDefault());
  $('#school-font-shrink').addEventListener('click', () => changeSelectedFontSize(-1));
  $('#school-font-case').addEventListener('change', event => {
    const selection = restoreRichSelection(), mode = event.target.value;
    if (!mode) return;
    if (!selection.rangeCount || selection.isCollapsed || !richEditor.contains(selection.anchorNode)) { notify('Select text before changing its case.', true); event.target.value = ''; return; }
    const source = selection.toString();
    const changed = mode === 'upper' ? source.toUpperCase() : mode === 'lower' ? source.toLowerCase() : mode === 'title' ? source.toLowerCase().replace(/\b\p{L}/gu, letter => letter.toUpperCase()) : source.toLowerCase().replace(/(^\s*|[.!?]\s+)(\p{L})/gu, (_, gap, letter) => gap + letter.toUpperCase());
    document.execCommand('insertText', false, changed); event.target.value = ''; syncRichContent(); rememberRichRange(); setDirty(true);
  });
  $('#school-rich-block').addEventListener('mousedown', event => event.preventDefault());
  $('#school-rich-block').addEventListener('change', event => { restoreRichSelection(); document.execCommand('formatBlock', false, event.target.value); syncRichContent(); rememberRichRange(); setDirty(true); });
  const applySelectedColor = (command, selector) => {
    const selection = restoreRichSelection();
    if (!selection.rangeCount || selection.isCollapsed || !richEditor.contains(selection.anchorNode)) { notify('Select text first, then apply the color.', true); return; }
    applyInlineCommand(command, $(selector).value);
  };
  $('#school-apply-font-color').addEventListener('mousedown', event => event.preventDefault());
  $('#school-apply-font-color').addEventListener('click', () => applySelectedColor('foreColor', '#school-font-color'));
  $('#school-apply-highlight').addEventListener('mousedown', event => event.preventDefault());
  $('#school-apply-highlight').addEventListener('click', () => applySelectedColor('hiliteColor', '#school-highlight-color'));
  const selectedParagraphs = () => {
    const selection = restoreRichSelection();
    if (!selection.rangeCount || !richEditor.contains(selection.anchorNode)) return [];
    const range = selection.getRangeAt(0);
    if (range.collapsed) {
      const node = selection.anchorNode.nodeType === Node.ELEMENT_NODE ? selection.anchorNode : selection.anchorNode.parentElement;
      const block = node.closest('p,h2,h3,h4,blockquote,li,td,th');
      return block && richEditor.contains(block) ? [block] : [];
    }
    return [...richEditor.querySelectorAll('p,h2,h3,h4,blockquote,li,td,th')].filter(block => range.intersectsNode(block));
  };
  const applyParagraphStyle = (property, value) => {
    const blocks = selectedParagraphs();
    if (!blocks.length) { notify('Place the cursor in or select a paragraph first.', true); return; }
    blocks.forEach(block => { if (value) block.style[property] = value; else block.style.removeProperty(property.replace(/[A-Z]/g, char => '-' + char.toLowerCase())); });
    syncRichContent(); setDirty(true);
  };
  const formatPainterButton = $('#school-format-painter');
  let paintedFormat = null;
  const setPainterActive = active => {
    formatPainterButton.setAttribute('aria-pressed', String(active));
    formatPainterButton.classList.toggle('is-active', active);
    richEditor.classList.toggle('format-painter-active', active);
  };
  const painterSourceFormat = () => {
    const selection = restoreRichSelection();
    if (!selection.rangeCount || selection.isCollapsed || !richEditor.contains(selection.anchorNode)) return null;
    const range = selection.getRangeAt(0);
    const node = range.startContainer;
    const start = node.nodeType === Node.ELEMENT_NODE ? node : node.parentElement;
    if (!start || !richEditor.contains(start)) return null;
    const hasTag = selector => !!start.closest(selector);
    const explicit = property => {
      let current = start;
      while (current && current !== richEditor) {
        const value = current.style?.getPropertyValue(property);
        if (value) return value;
        current = current.parentElement;
      }
      return '';
    };
    const fontTag = start.closest('font');
    const inline = {
      fontFamily: explicit('font-family') || fontTag?.getAttribute('face') || '',
      fontSize: explicit('font-size') || ({ 1: '10px', 2: '12px', 3: '16px', 4: '18px', 5: '24px', 6: '32px', 7: '48px' }[fontTag?.getAttribute('size')] || ''),
      color: explicit('color') || fontTag?.getAttribute('color') || '',
      highlight: explicit('background-color') || (hasTag('mark') ? '#fff176' : ''),
      bold: hasTag('b,strong') || /^(?:bold|[6-9]00)$/.test(explicit('font-weight')),
      italic: hasTag('i,em') || explicit('font-style') === 'italic',
      underline: hasTag('u') || explicit('text-decoration').includes('underline'),
      strike: hasTag('s,strike,del') || explicit('text-decoration').includes('line-through'),
      subscript: hasTag('sub'),
      superscript: hasTag('sup')
    };
    const block = start.closest('p,h2,h3,h4,blockquote,li,td,th,div') || richEditor;
    const blockStyle = {
      tag: ['P', 'H2', 'H3', 'H4', 'BLOCKQUOTE'].includes(block.tagName) ? block.tagName.toLowerCase() : '',
      textAlign: block.style.textAlign || 'left',
      lineHeight: block.style.lineHeight || '',
      marginLeft: block.style.marginLeft || '',
      backgroundColor: block.style.backgroundColor || '',
      border: block.style.border || '',
      padding: block.style.padding || ''
    };
    return { inline, block: blockStyle };
  };
  const applyPaintedFormat = () => {
    if (!paintedFormat) return;
    const selection = restoreRichSelection();
    if (!selection.rangeCount || selection.isCollapsed || !richEditor.contains(selection.anchorNode)) return;
    document.execCommand('styleWithCSS', false, true);
    document.execCommand('removeFormat', false);
    const exec = (command, value = null) => { document.execCommand('styleWithCSS', false, true); document.execCommand(command, false, value); };
    if (paintedFormat.block.tag) exec('formatBlock', paintedFormat.block.tag);
    const blocks = selectedParagraphs();
    const inline = paintedFormat.inline;
    if (inline.fontFamily) {
      const fontName = [...$('#school-font-family').options].find(option => option.value.toLowerCase() === inline.fontFamily.split(',')[0].replace(/['"]/g, '').trim().toLowerCase())?.value;
      if (fontName) exec('fontName', fontName);
    }
    if (inline.fontSize) {
      const parsedSize = Number.parseFloat(inline.fontSize);
      if (Number.isFinite(parsedSize)) {
        const sizeInPixels = inline.fontSize.endsWith('pt') ? parsedSize * 4 / 3 : parsedSize;
        const legacySizes = [{ px: 8, level: '1' }, { px: 10, level: '2' }, { px: 12, level: '3' }, { px: 14, level: '4' }, { px: 18, level: '5' }, { px: 24, level: '6' }, { px: 36, level: '7' }];
        const nearest = legacySizes.reduce((best, item) => Math.abs(item.px - sizeInPixels) < Math.abs(best.px - sizeInPixels) ? item : best);
        exec('fontSize', nearest.level);
      }
    }
    if (inline.color) exec('foreColor', inline.color);
    if (inline.highlight) exec('hiliteColor', inline.highlight);
    if (inline.bold) exec('bold');
    if (inline.italic) exec('italic');
    if (inline.underline) exec('underline');
    if (inline.strike) exec('strikeThrough');
    if (inline.subscript) exec('subscript');
    if (inline.superscript) exec('superscript');
    blocks.forEach(block => {
      block.style.textAlign = paintedFormat.block.textAlign || 'left';
      block.style.lineHeight = paintedFormat.block.lineHeight;
      block.style.marginLeft = paintedFormat.block.marginLeft;
      block.style.backgroundColor = paintedFormat.block.backgroundColor;
      block.style.border = paintedFormat.block.border;
      block.style.padding = paintedFormat.block.padding;
    });
    syncRichContent(); setDirty(true); paintedFormat = null; setPainterActive(false);
    notify('Formatting applied. Select another source and use Format Painter again to copy a different style.');
  };
  formatPainterButton.addEventListener('mousedown', event => event.preventDefault());
  formatPainterButton.addEventListener('click', () => {
    if (paintedFormat) { paintedFormat = null; setPainterActive(false); notify('Format Painter cancelled.'); return; }
    paintedFormat = painterSourceFormat();
    if (!paintedFormat) { notify('Select some formatted text first, then choose Format Painter.', true); return; }
    setPainterActive(true); notify('Formatting copied. Select the lesson text you want to format.');
  });
  richEditor.addEventListener('mouseup', applyPaintedFormat);
  richEditor.addEventListener('keyup', applyPaintedFormat);
  richEditor.addEventListener('keydown', event => { if (event.key === 'Escape' && paintedFormat) { paintedFormat = null; setPainterActive(false); notify('Format Painter cancelled.'); } });
  $('#school-line-spacing').addEventListener('change', event => applyParagraphStyle('lineHeight', event.target.value));
  $('#school-apply-shading').addEventListener('mousedown', event => event.preventDefault());
  $('#school-apply-shading').addEventListener('click', () => applyParagraphStyle('backgroundColor', $('#school-paragraph-shading').value));
  $('#school-paragraph-border').addEventListener('mousedown', event => event.preventDefault());
  $('#school-paragraph-border').addEventListener('click', event => {
    const blocks = selectedParagraphs();
    if (!blocks.length) { notify('Place the cursor in or select a paragraph first.', true); return; }
    const remove = blocks.every(block => block.style.border);
    blocks.forEach(block => { block.style.border = remove ? '' : '1px solid #9eb1c6'; if (!remove) block.style.padding = '8px'; });
    event.currentTarget.setAttribute('aria-pressed', String(!remove)); syncRichContent(); setDirty(true);
  });
  $('#school-multilevel-list').addEventListener('mousedown', event => event.preventDefault());
  $('#school-multilevel-list').addEventListener('click', () => { richEditor.focus(); document.execCommand('insertOrderedList', false); document.execCommand('indent', false); syncRichContent(); setDirty(true); });
  $('#school-sort-list').addEventListener('mousedown', event => event.preventDefault());
  $('#school-sort-list').addEventListener('click', () => {
    const selection = restoreRichSelection(), node = selection.anchorNode?.nodeType === Node.ELEMENT_NODE ? selection.anchorNode : selection.anchorNode?.parentElement;
    const list = node?.closest('ul,ol');
    if (!list || !richEditor.contains(list)) { notify('Place the cursor in a bulleted or numbered list first.', true); return; }
    [...list.children].filter(item => item.tagName === 'LI').sort((a, b) => a.textContent.localeCompare(b.textContent, undefined, { sensitivity: 'base' })).forEach(item => list.append(item));
    syncRichContent(); setDirty(true);
  });
  $('#school-show-marks').addEventListener('click', event => { const enabled = richEditor.classList.toggle('show-formatting-marks'); event.currentTarget.setAttribute('aria-pressed', String(enabled)); });
  $('#school-rich-paste').addEventListener('mousedown', event => event.preventDefault());
  $('#school-rich-paste').addEventListener('click', async () => {
    richEditor.focus();
    const selection = window.getSelection();
    if (richRange && richEditor.contains(richRange.commonAncestorContainer)) { selection.removeAllRanges(); selection.addRange(richRange.cloneRange()); }
    try {
      const text = await navigator.clipboard.readText();
      document.execCommand('insertText', false, text);
      syncRichContent(); setDirty(true); rememberRichRange();
    } catch (error) {
      notify('Paste with Ctrl+V or allow clipboard access in your browser.', true);
    }
  });
  $('#school-rich-link').addEventListener('mousedown', event => event.preventDefault());
  $('#school-rich-link').addEventListener('click', () => {
    const href = prompt('Enter a web address or email link:');
    if (!href?.trim()) return;
    const link = href.trim(), scheme = link.match(/^([a-z][a-z0-9+.-]*):/i)?.[1]?.toLowerCase();
    if (/[\u0000-\u001f\u007f]/.test(link) || (scheme && !['http', 'https', 'mailto'].includes(scheme)) || (!scheme && link.startsWith('//'))) { notify('Use an http, https, email, page anchor or local page link.', true); return; }
    richEditor.focus(); document.execCommand('createLink', false, link); syncRichContent(); setDirty(true);
  });
  $('#school-rich-insert-image').addEventListener('mousedown', event => event.preventDefault());
  $('#school-rich-insert-image').addEventListener('click', () => {
    rememberRichRange();
    if (!images.length) { notify('Upload an image to this lesson first, then insert it here.', true); $('#school-upload').click(); return; }
    $('.school-images').scrollIntoView({ behavior: 'smooth', block: 'center' });
    notify('Choose “Insert at cursor” on the image you want to place in your lesson.');
  });
  const tableDialog = $('#school-table-dialog'), tableForm = $('#school-table-form');
  const tableRows = $('#school-table-rows'), tableColumns = $('#school-table-columns'), tableHeader = $('#school-table-header');
  const tablePreview = $('#school-table-preview');
  const tableDimension = (input, max) => Math.max(1, Math.min(max, Number.parseInt(input.value, 10) || 1));
  const renderTablePreview = () => {
    const rowCount = tableDimension(tableRows, 15), columnCount = tableDimension(tableColumns, 8);
    tablePreview.innerHTML = `<table class="school-content-table"><tbody>${Array.from({ length: rowCount }, (_, row) => `<tr>${Array.from({ length: columnCount }, (_, column) => tableHeader.checked && row === 0 ? `<th>Heading ${column + 1}</th>` : `<td>Row ${row + 1}, column ${column + 1}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
  };
  $('#school-table-open').addEventListener('mousedown', event => { rememberRichRange(); event.preventDefault(); });
  $('#school-table-open').addEventListener('click', () => { renderTablePreview(); tableDialog.showModal(); });
  tableForm.addEventListener('input', renderTablePreview);
  tableForm.addEventListener('change', renderTablePreview);
  $('#school-table-close').addEventListener('click', () => tableDialog.close());
  $('#school-table-cancel').addEventListener('click', () => tableDialog.close());
  tableForm.addEventListener('submit', event => {
    event.preventDefault();
    const rowCount = tableDimension(tableRows, 15), columnCount = tableDimension(tableColumns, 8), hasHeader = tableHeader.checked;
    const table = document.createElement('table'); table.className = 'school-content-table';
    const body = document.createElement('tbody');
    for (let row = 0; row < rowCount; row++) {
      const tr = document.createElement('tr');
      for (let column = 0; column < columnCount; column++) {
        const cell = document.createElement(hasHeader && row === 0 ? 'th' : 'td');
        if (hasHeader && row === 0) cell.textContent = `Heading ${column + 1}`;
        else cell.append(document.createElement('br'));
        tr.append(cell);
      }
      body.append(tr);
    }
    table.append(body); table.setAttribute('data-school-insert', 'table'); richEditor.focus();
    const selection = window.getSelection();
    const hasSavedRange = richRange && richEditor.contains(richRange.commonAncestorContainer);
    const range = hasSavedRange ? richRange.cloneRange() : document.createRange();
    if (!hasSavedRange) { range.selectNodeContents(richEditor); range.collapse(false); }
    selection.removeAllRanges(); selection.addRange(range);
    document.execCommand('insertHTML', false, table.outerHTML + '<p><br></p>');
    const insertedTable = richEditor.querySelector('[data-school-insert="table"]');
    if (!insertedTable) { notify('The table could not be inserted at this cursor position.', true); tableDialog.close(); return; }
    insertedTable.removeAttribute('data-school-insert');
    const firstCell = insertedTable.querySelector('td,th'), caret = document.createRange(); caret.selectNodeContents(firstCell); caret.collapse(false);
    selection.removeAllRanges(); selection.addRange(caret); richRange = caret.cloneRange();
    syncRichContent(); setDirty(true); tableDialog.close(); richEditor.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });
  const mathDialog = $('#school-math-dialog'), mathType = $('#school-math-type'), mathPreview = $('#school-math-preview');
  const boundedNumber = (selector, min, max) => Math.max(min, Math.min(max, Number.parseInt($(selector).value, 10) || min));
  const makeMathDiagram = () => {
    const type = mathType.value;
    let visual = '', caption = '';
    if (type === 'shapes') {
      const shapes = [['circle', 'Circle'], ['triangle', 'Triangle'], ['square', 'Square'], ['rectangle', 'Rectangle']];
      visual = `<div class="math-shape-row">${shapes.map(([shape, name]) => `<div class="math-shape-item"><span class="math-shape math-${shape}" aria-hidden="true"></span><strong>${name}</strong></div>`).join('')}</div>`;
      caption = 'Look at the sides and corners of each shape.';
    } else if (type === 'counters') {
      const count = boundedNumber('#math-counter-count', 1, 20);
      visual = `<div class="math-counter-grid">${'<span class="math-counter" aria-hidden="true"></span>'.repeat(count)}</div>`;
      caption = $('#math-counter-caption').value.trim() || `Count the ${count} counters.`;
    } else if (type === 'compare') {
      const blue = boundedNumber('#math-compare-blue', 0, 10), orange = boundedNumber('#math-compare-orange', 0, 10);
      visual = `<div class="math-comparison"><div class="math-comparison-group"><strong>Blue group</strong><div class="math-counter-grid">${'<span class="math-counter" aria-hidden="true"></span>'.repeat(blue)}</div></div><div class="math-comparison-group"><strong>Orange group</strong><div class="math-counter-grid">${'<span class="math-counter math-counter-orange" aria-hidden="true"></span>'.repeat(orange)}</div></div></div>`;
      caption = `Compare ${blue} and ${orange}. Which group has more? Which has fewer?`;
    } else if (type === 'ten-frame') {
      const filled = boundedNumber('#math-ten-filled', 0, 10);
      visual = `<div class="math-ten-frame">${Array.from({ length: 10 }, (_, index) => `<span class="math-ten-cell${index < filled ? ' math-filled' : ''}">${index < filled ? '<i class="math-counter" aria-hidden="true"></i>' : ''}</span>`).join('')}</div>`;
      caption = `${filled} filled spaces. How many more make ten?`;
    } else if (type === 'number-line') {
      const start = boundedNumber('#math-line-start', 0, 20), end = boundedNumber('#math-line-end', 1, 20);
      if (end <= start) return { error: 'The end number must be greater than the start number.' };
      visual = `<div class="math-number-line">${Array.from({ length: end - start + 1 }, (_, index) => `<span class="math-number-mark">${start + index}</span>`).join('')}</div>`;
      caption = 'Move right to count on. Move left to count back.';
    } else if (type === 'place-value') {
      const tens = boundedNumber('#math-place-tens', 0, 9), ones = boundedNumber('#math-place-ones', 0, 9);
      visual = `<div class="math-place-columns"><div class="math-place-column"><strong>Tens</strong><div class="math-place-units">${'<span class="math-ten-block" aria-hidden="true"></span>'.repeat(tens)}</div><small>${tens} ten${tens === 1 ? '' : 's'}</small></div><div class="math-place-column"><strong>Ones</strong><div class="math-place-units">${'<span class="math-one-block" aria-hidden="true"></span>'.repeat(ones)}</div><small>${ones} one${ones === 1 ? '' : 's'}</small></div></div>`;
      caption = `${tens} tens and ${ones} ones make ${tens * 10 + ones}.`;
    } else if (type === 'clock') {
      const hour = boundedNumber('#math-clock-hour', 1, 12);
      visual = `<div class="math-clock-face">${Array.from({ length: 12 }, (_, index) => `<span class="math-clock-number">${index === 0 ? 12 : index}</span>`).join('')}<i class="math-clock-hour-hand math-hour-hand-${hour}" aria-hidden="true"></i><i class="math-clock-minute-hand" aria-hidden="true"></i></div>`;
      caption = `The time is ${hour} o'clock (${hour}:00).`;
    } else if (type === 'ruler') {
      const length = Number($('#math-ruler-length').value) === 5 ? 5 : 10;
      visual = `<div class="math-ruler">${Array.from({ length: length + 1 }, (_, index) => `<span class="math-ruler-mark math-ruler-major">${index}</span>`).join('')}</div>`;
      caption = `A ruler marked from 0 to ${length} centimetres.`;
    }
    return { html: `<figure class="math-diagram"><div class="math-visual">${visual}</div><figcaption>${escape(caption)}</figcaption></figure>` };
  };
  const updateMathPreview = () => {
    const diagram = makeMathDiagram();
    mathPreview.innerHTML = diagram.error ? `<p class="school-math-error">${escape(diagram.error)}</p>` : diagram.html;
  };
  const showMathControls = () => {
    document.querySelectorAll('[data-math-controls]').forEach(panel => { panel.hidden = panel.dataset.mathControls !== mathType.value; });
    updateMathPreview();
  };
  $('#school-math-open').addEventListener('mousedown', event => event.preventDefault());
  $('#school-math-open').addEventListener('click', () => { rememberRichRange(); showMathControls(); mathDialog.showModal(); });
  $('#school-math-close').addEventListener('click', () => mathDialog.close());
  $('#school-math-cancel').addEventListener('click', () => mathDialog.close());
  mathType.addEventListener('change', showMathControls);
  $('#school-math-form').addEventListener('input', updateMathPreview);
  $('#school-math-form').addEventListener('submit', event => {
    event.preventDefault();
    const diagram = makeMathDiagram();
    if (diagram.error) { updateMathPreview(); return; }
    richEditor.focus();
    const selection = window.getSelection();
    const range = richRange && richEditor.contains(richRange.commonAncestorContainer) ? richRange.cloneRange() : null;
    if (range) { selection.removeAllRanges(); selection.addRange(range); }
    else { const end = document.createRange(); end.selectNodeContents(richEditor); end.collapse(false); selection.removeAllRanges(); selection.addRange(end); }
    document.execCommand('insertHTML', false, diagram.html + '<p><br></p>');
    syncRichContent(); rememberRichRange(); setDirty(true); mathDialog.close(); richEditor.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });
  richEditor.addEventListener('paste', event => { event.preventDefault(); const plain = event.clipboardData?.getData('text/plain') || ''; document.execCommand('insertText', false, plain); syncRichContent(); setDirty(true); });
  richEditor.addEventListener('drop', event => event.preventDefault());
  form.addEventListener('change', () => setDirty(true));
  form.addEventListener('submit', event => {
    event.preventDefault();
    run(async () => { const data = payload(); const result = await api('', { action: 'save', ...data }); await loadSubject(data.slug); notify(result.message); });
  });
  $('#school-delete').addEventListener('click', () => {
    if (!confirm('Remove this lesson from the subject? A backup will be retained.')) return;
    run(async () => { const result = await api('', { action: 'delete', class: currentClass, subject: currentSubject, original_slug: original, revision }); await loadSubject(); notify(result.message); });
  });
  $('#school-upload').addEventListener('change', event => {
    const image = event.target.files[0]; if (!image) return;
    run(async () => {
      if (images.length >= 12) throw new Error('A lesson may contain up to 12 images.');
      if (image.size > 4 * 1024 * 1024) throw new Error('Choose an image smaller than 4 MB.');
      const data = new FormData(); data.set('action', 'upload'); data.set('_csrf', config.csrf); data.set('image', image);
      const result = await api('', data); images.push({ ...result.image, alt: image.name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' ').trim() }); renderImages(); setDirty(true);
      insertLessonImage(images.length - 1); notify('Image uploaded and inserted into the lesson. Add or refine its alternative text in the image gallery.');
    }).finally(() => { event.target.value = ''; });
  });
  $('#school-upload').closest('label').addEventListener('pointerdown', () => rememberRichRange());
  $('#school-images').addEventListener('click', event => {
    const layoutButton = event.target.closest('[data-image-layout]');
    if (layoutButton) { openImageLayout({ index: Number(layoutButton.dataset.imageLayout) }); return; }
    const insert = event.target.closest('[data-insert-image]');
    if (insert) { insertLessonImage(Number(insert.dataset.insertImage)); return; }
    const button = event.target.closest('[data-remove-image]');
    if (button) { images.splice(Number(button.dataset.removeImage), 1); renderImages(); setDirty(true); }
  });
  $('#school-write-tab').addEventListener('click', showWrite);
  $('#school-preview-tab').addEventListener('click', () => run(async () => {
    const result = await api('', { action: 'preview', ...payload() });
    $('#school-preview-frame').srcdoc = `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="/assets/css/school-lesson.css"><link rel="stylesheet" href="/assets/css/math-diagrams.css"><style>body{margin:0;padding:24px;font:16px/1.8 system-ui,sans-serif;color:#202830;background:white;overflow-wrap:anywhere}.school-topic-text h2,.school-topic-text h3,.school-topic-text h4{line-height:1.35;margin:1.35em 0 .55em}.school-topic-text ul,.school-topic-text ol{padding-left:1.6em}.school-topic-text blockquote{margin:1em 0;padding:.75em 1em;border-left:3px solid #1684b5;background:#f3f6f8}.school-topic-text pre{overflow:auto;padding:1em;background:#edf2f7}figure{margin:24px 0}img{display:block;max-width:100%;height:auto;max-height:600px;object-fit:contain}figcaption{font-size:14px;color:#52616b}</style></head><body>${result.html}</body></html>`;
    $('#school-write').hidden = true; $('#school-preview').hidden = false;
    $('#school-write-tab').setAttribute('aria-selected', 'false'); $('#school-preview-tab').setAttribute('aria-selected', 'true');
    $('#school-write-tab').tabIndex = -1; $('#school-preview-tab').tabIndex = 0;
  }));
  document.querySelector('[aria-label="Lesson view"]').addEventListener('keydown', event => { if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) { event.preventDefault(); const target = event.key === 'Home' || event.key === 'ArrowLeft' ? $('#school-write-tab') : $('#school-preview-tab'); target.focus(); target.click(); } });
  document.querySelector('.studio-sidebar').addEventListener('click', event => { if (event.target.closest('a') && !canLeave()) event.preventDefault(); });
  window.addEventListener('beforeunload', event => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
  run(async () => {
    const result = await api(); classes = result.groups.flatMap(group => group.classes);
    classSelect.innerHTML = result.groups.map(group => `<optgroup label="${escape(group.title)}">${group.classes.map(item => `<option value="${escape(item.slug)}">${escape(item.title)}</option>`).join('')}</optgroup>`).join('');
    const query = new URLSearchParams(location.search); const selected = classes.find(item => item.slug === query.get('class')) || classes[0];
    if (selected) await chooseClass(selected.slug, query.get('subject'));
  });
})();
