(() => {
  const config = JSON.parse(document.querySelector('#studio-config').textContent);
  const select = document.querySelector('#education-file');
  const editor = document.querySelector('#education-content');
  const save = document.querySelector('#education-save');
  const message = document.querySelector('#studio-message');
  let file = '', revision = '', dirty = false, busy = false;
  const notify = (text, error = false) => { message.hidden = !text; message.textContent = text; message.dataset.error = String(error); };
  const api = async (url, data) => {
    const response = await fetch(url, { credentials: 'same-origin', ...(data ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ...data, _csrf: config.csrf }) } : {}) });
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || 'Unable to load content.');
    return result;
  };
  const run = async work => {
    if (busy) return;
    busy = true; select.disabled = true; editor.disabled = true; save.disabled = true;
    try { await work(); } catch (error) { notify(error.message, true); }
    finally { busy = false; select.disabled = false; editor.disabled = !file; save.disabled = !dirty; }
  };
  const load = async selected => {
    if (!selected) { file = ''; editor.value = ''; revision = ''; dirty = false; return; }
    const result = await api('/api/education.php?file=' + encodeURIComponent(selected));
    file = selected; revision = result.revision; editor.value = result.content; dirty = false; notify('');
  };
  select.addEventListener('change', () => {
    if (dirty && !confirm('Discard unsaved changes?')) { select.value = file; return; }
    const selected = select.value;
    run(async () => { try { await load(selected); } finally { select.value = file; } });
  });
  editor.addEventListener('input', () => { dirty = true; save.disabled = false; });
  document.querySelector('#education-reload').addEventListener('click', () => {
    if (!dirty || confirm('Discard unsaved changes and reload?')) run(() => load(file));
  });
  document.querySelector('#education-form').addEventListener('submit', event => {
    event.preventDefault();
    run(async () => {
      if (file.endsWith('.json')) JSON.parse(editor.value);
      const result = await api('/api/education.php', { file, content: editor.value, revision });
      revision = result.revision; dirty = false; notify(result.message);
    });
  });
  window.addEventListener('beforeunload', event => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
  const paperForm = document.querySelector('#new-paper-form');
  const paperExam = document.querySelector('#new-paper-exam');
  const paperSubject = document.querySelector('#new-paper-subject');
  const paperVersion = document.querySelector('#new-paper-version');
  const paperType = document.querySelector('#new-paper-type');
  const existingPaperSelect = document.querySelector('#new-paper-existing');
  const questionList = document.querySelector('#new-paper-questions');
  const addQuestionButton = document.querySelector('#add-paper-question');
  const createPaperButton = document.querySelector('#create-paper-submit');
  const paperPanelSummary = document.querySelector('.new-paper-panel > summary');
  const previewButton = document.querySelector('#preview-paper');
  const previewDialog = document.querySelector('#paper-preview-dialog');
  const previewContent = document.querySelector('#paper-preview-content');
  const validationPanel = document.querySelector('#paper-validation');
  const examsBySlug = new Map();
  let availablePapers = [];

  const makeField = (labelText, name, { tag = 'input', type = 'text', placeholder = '', className = '' } = {}) => {
    const label = document.createElement('label');
    if (className) label.className = className;
    label.append(document.createTextNode(labelText));
    const control = document.createElement(tag);
    control.dataset.questionField = name;
    if (tag === 'input') control.type = type;
    if (placeholder) control.placeholder = placeholder;
    if (tag === 'textarea') control.rows = 2;
    label.append(control);
    return { label, control };
  };

  const refreshQuestionModes = () => {
    questionList.querySelectorAll('[data-objective-fields]').forEach(node => { node.hidden = paperType.value !== 'objectives'; });
    questionList.querySelectorAll('[data-theory-fields]').forEach(node => { node.hidden = paperType.value !== 'theory'; });
  };

  const addQuestion = (initial = {}) => {
    const number = questionList.children.length + 1;
    const card = document.createElement('fieldset');
    card.className = 'new-paper-question';
    card.dataset.originalQuestion = JSON.stringify(initial);
    const legend = document.createElement('legend');
    legend.textContent = `Question ${initial.number || number}`;
    const remove = document.createElement('button');
    remove.type = 'button'; remove.className = 'new-paper-remove'; remove.textContent = 'Remove';
    remove.addEventListener('click', () => { card.remove(); questionList.querySelectorAll('.new-paper-question legend').forEach((item, index) => { item.textContent = `Question ${index + 1}`; }); });
    legend.append(' ', remove); card.append(legend);
    const prompt = makeField('Question text', 'prompt', { tag: 'textarea', placeholder: 'Write the question prompt', className: 'span-two' });
    prompt.control.required = true; prompt.control.value = initial.prompt || ''; card.append(prompt.label);
    const objective = document.createElement('div'); objective.className = 'new-paper-objective-fields'; objective.dataset.objectiveFields = '';
    const options = document.createElement('div'); options.className = 'new-paper-options';
    for (const letter of ['A', 'B', 'C', 'D']) { const field = makeField(`Option ${letter}`, `option-${letter}`, { placeholder: `Enter option ${letter}` }); field.control.value = initial.options?.[letter] || ''; options.append(field.label); }
    objective.append(options);
    const answerLabel = document.createElement('label'); answerLabel.append(document.createTextNode('Correct option (optional)'));
    const answerSelect = document.createElement('select'); answerSelect.dataset.questionField = 'answer';
    answerSelect.innerHTML = '<option value="">No answer key</option><option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option>';
    answerSelect.value = initial.options ? (initial.answer || '') : '';
    answerLabel.append(answerSelect); objective.append(answerLabel); card.append(objective);
    const theory = document.createElement('div'); theory.dataset.theoryFields = ''; theory.hidden = true;
    const theoryAnswer = makeField('Suggested answer (optional)', 'theory-answer', { tag: 'textarea', placeholder: 'Write a model answer' }); theoryAnswer.control.value = initial.options ? '' : (initial.answer || '');
    theory.append(theoryAnswer.label); card.append(theory);
    const solution = makeField('Explanation or marking guidance (optional)', 'solution', { tag: 'textarea', placeholder: 'Add an explanation or marking guidance', className: 'span-two' });
    solution.control.value = initial.solution || '';
    card.append(solution.label);
    const diagram = document.createElement('section'); diagram.className = 'new-paper-diagram span-two';
    const diagramHeading = document.createElement('h4'); diagramHeading.textContent = 'Question diagram (optional)'; diagram.append(diagramHeading);
    const diagramTools = document.createElement('div'); diagramTools.className = 'new-paper-diagram-tools';
    const uploadLabel = document.createElement('label'); uploadLabel.className = 'button new-paper-diagram-upload'; uploadLabel.append(document.createTextNode('Add diagram image'));
    const imageInput = document.createElement('input'); imageInput.type = 'file'; imageInput.accept = 'image/jpeg,image/png,image/webp'; imageInput.setAttribute('aria-label', 'Upload question diagram'); uploadLabel.append(imageInput); diagramTools.append(uploadLabel);
    const removeDiagram = document.createElement('button'); removeDiagram.type = 'button'; removeDiagram.textContent = 'Remove diagram'; removeDiagram.hidden = true; diagramTools.append(removeDiagram); diagram.append(diagramTools);
    const source = document.createElement('input'); source.type = 'hidden'; source.dataset.questionField = 'diagram-src'; source.value = initial.diagram?.src || ''; diagram.append(source);
    const alt = makeField('Describe the diagram for screen readers', 'diagram-alt', { placeholder: 'e.g. A labelled triangle with sides AB, BC and AC' }); alt.control.maxLength = 300; alt.control.value = initial.diagram?.alt || ''; alt.label.hidden = !source.value; diagram.append(alt.label);
    const image = document.createElement('img'); image.className = 'new-paper-diagram-image'; image.alt = alt.control.value; image.hidden = !source.value; if (source.value) image.src = source.value; diagram.append(image);
    const uploadStatus = document.createElement('p'); uploadStatus.className = 'new-paper-diagram-status'; uploadStatus.setAttribute('role', 'status'); diagram.append(uploadStatus);
    removeDiagram.hidden = !source.value;
    alt.control.addEventListener('input', () => { image.alt = alt.control.value; });
    removeDiagram.addEventListener('click', () => { source.value = ''; alt.control.value = ''; image.removeAttribute('src'); image.hidden = true; alt.label.hidden = true; removeDiagram.hidden = true; imageInput.value = ''; uploadStatus.textContent = 'Diagram removed. Save the paper to apply this change.'; });
    imageInput.addEventListener('change', async () => {
      const selected = imageInput.files?.[0]; if (!selected) return;
      if (!['image/jpeg', 'image/png', 'image/webp'].includes(selected.type) || selected.size > 4 * 1024 * 1024) { uploadStatus.textContent = 'Choose a JPG, PNG or WebP image smaller than 4 MB.'; imageInput.value = ''; return; }
      card.dataset.diagramUploading = 'true'; uploadStatus.textContent = 'Uploading diagram…';
      const formData = new FormData(); formData.set('action', 'upload_diagram'); formData.set('_csrf', config.csrf); formData.set('image', selected);
      try {
        const response = await fetch('/api/exam-papers.php', { method: 'POST', credentials: 'same-origin', body: formData });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'Could not upload the diagram.');
        source.value = result.image.src; image.src = result.image.src; image.hidden = false; alt.label.hidden = false; removeDiagram.hidden = false; uploadStatus.textContent = 'Diagram uploaded. Add alternative text before saving.'; alt.control.focus();
      } catch (error) { uploadStatus.textContent = error.message; imageInput.value = ''; }
      finally { delete card.dataset.diagramUploading; }
    });
    card.append(diagram); questionList.append(card); refreshQuestionModes();
  };

  const collectPaperQuestions = () => [...questionList.querySelectorAll('.new-paper-question')].map((card, index) => {
    const value = key => card.querySelector(`[data-question-field="${key}"]`)?.value.trim() || '';
    let original = {};
    try { original = JSON.parse(card.dataset.originalQuestion || '{}'); } catch {}
    const item = { ...original, number: Number.isInteger(original.number) ? original.number : index + 1, prompt: value('prompt'), solution: value('solution') };
    const diagramSrc = value('diagram-src');
    if (diagramSrc) item.diagram = { src: diagramSrc, alt: value('diagram-alt') };
    else delete item.diagram;
    if (paperType.value === 'objectives') {
      item.options = Object.fromEntries(['A', 'B', 'C', 'D'].map(letter => [letter, value(`option-${letter}`)]).filter(([, option]) => option));
      item.answer = value('answer');
    } else {
      delete item.options;
      item.answer = value('theory-answer');
    }
    return item;
  });

  const validatePaper = questions => {
    const errors = [];
    const warnings = [];
    if (!paperExam.value) errors.push('Choose an exam.');
    if (!paperSubject.value) errors.push('Choose a subject.');
    if (!paperVersion.value) errors.push('Choose School or Private.');
    if (!/^\d{4}$/.test(paperForm.elements.year.value)) errors.push('Enter a four-digit year.');
    if (questions.length === 0) errors.push('Add at least one question.');
    questions.forEach((question, index) => {
      const number = index + 1;
      const card = questionList.querySelectorAll('.new-paper-question')[index];
      if (!question.prompt) errors.push(`Question ${number} needs a prompt.`);
      if (card?.dataset.diagramUploading === 'true') errors.push(`Wait for question ${number} diagram to finish uploading.`);
      if (question.diagram && !question.diagram.alt.trim()) errors.push(`Add alternative text for question ${number} diagram.`);
      if (paperType.value === 'objectives') {
        const optionCount = Object.keys(question.options).length;
        if (optionCount < 2) errors.push(`Question ${number} needs at least two answer choices.`);
        if (question.answer && !question.options[question.answer]) errors.push(`Question ${number} answer key must match one of its choices.`);
        if (!question.answer) warnings.push(`Question ${number} has no answer key, so it cannot be auto-marked.`);
      }
    });
    return { errors, warnings };
  };

  const appendText = (parent, tag, text, className = '') => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    node.textContent = text;
    parent.append(node);
    return node;
  };

  const renderPaperPreview = () => {
    const questions = collectPaperQuestions();
    const { errors, warnings } = validatePaper(questions);
    previewContent.replaceChildren();
    const examTitle = examsBySlug.get(paperExam.value)?.title || 'Exam';
    const subjectTitle = paperSubject.selectedOptions[0]?.textContent || 'Subject';
    const versionLabel = paperVersion.value === 'private' ? 'Private' : 'School';
    appendText(previewContent, 'p', `${examTitle} · ${subjectTitle} · ${paperForm.elements.year.value || 'Year'} ${versionLabel} · ${paperType.value === 'objectives' ? 'Objectives' : 'Theory'}`, 'paper-preview-kicker');
    appendText(previewContent, 'h3', `${questions.length} ${questions.length === 1 ? 'question' : 'questions'}`);
    if (paperForm.elements.instructions.value.trim()) appendText(previewContent, 'p', paperForm.elements.instructions.value.trim(), 'paper-preview-instructions');
    if (errors.length || warnings.length) {
      const checks = document.createElement('section');
      checks.className = `paper-preview-checks${errors.length ? ' has-errors' : ''}`;
      appendText(checks, 'h4', errors.length ? 'Needs attention before publishing' : 'Review notes');
      [...errors, ...warnings].forEach(issue => appendText(checks, 'p', issue));
      previewContent.append(checks);
    } else appendText(previewContent, 'p', 'No required fields are missing. Review the paper below before saving or publishing.', 'paper-preview-ready');
    const list = document.createElement('div'); list.className = 'paper-preview-questions';
    questions.forEach((question, index) => {
      const card = document.createElement('article'); card.className = 'paper-preview-question';
      appendText(card, 'h4', `Question ${index + 1}`);
      appendText(card, 'p', question.prompt || 'Prompt not entered.');
      if (paperType.value === 'objectives') {
        const choices = document.createElement('ol'); choices.className = 'paper-preview-options';
        Object.entries(question.options).forEach(([letter, option]) => appendText(choices, 'li', `${letter}. ${option}`));
        if (!question.options || !Object.keys(question.options).length) appendText(choices, 'li', 'No answer choices added yet.');
        card.append(choices);
      }
      if (question.diagram && question.diagram.src.startsWith('/assets/images/past-questions/')) {
        const figure = document.createElement('figure'); figure.className = 'paper-preview-diagram';
        const img = document.createElement('img'); img.src = question.diagram.src; img.alt = question.diagram.alt; figure.append(img); card.append(figure);
      }
      list.append(card);
    });
    previewContent.append(list);
    validationPanel.replaceChildren();
    if (errors.length || warnings.length) {
      appendText(validationPanel, 'strong', errors.length ? 'Review before publishing' : 'Review notes');
      [...errors, ...warnings].forEach(issue => appendText(validationPanel, 'p', issue));
      validationPanel.hidden = false;
      validationPanel.dataset.error = String(errors.length > 0);
    } else { validationPanel.hidden = true; validationPanel.removeAttribute('data-error'); }
    if (!previewDialog.open) previewDialog.showModal();
  };

  const populateSubjects = () => {
    paperSubject.replaceChildren(new Option('Choose a subject', ''));
    const exam = examsBySlug.get(paperExam.value);
    if (!exam) { paperSubject.disabled = true; return; }
    Object.entries(exam.subjects || {}).forEach(([slug, subject]) => paperSubject.add(new Option(subject.title, slug)));
    paperSubject.disabled = false;
  };
  paperExam.addEventListener('change', populateSubjects);
  paperType.addEventListener('change', refreshQuestionModes);
  addQuestionButton.addEventListener('click', addQuestion);
  previewButton.addEventListener('click', renderPaperPreview);
  document.querySelectorAll('#close-paper-preview, #close-paper-preview-footer').forEach(button => button.addEventListener('click', () => previewDialog.close()));
  previewDialog.addEventListener('click', event => { if (event.target === previewDialog) previewDialog.close(); });
  const resetPaperForm = () => {
    paperForm.reset(); paperForm.elements.edit_file.value = ''; existingPaperSelect.value = '';
    paperExam.value = ''; populateSubjects(); paperVersion.value = ''; paperType.value = 'objectives';
    paperForm.querySelector('[name="status"]').value = 'draft';
    paperPanelSummary.textContent = 'New past paper'; createPaperButton.textContent = 'Create past paper';
    questionList.replaceChildren(); addQuestion(); refreshQuestionModes();
  };
  existingPaperSelect.addEventListener('change', () => {
    const paper = availablePapers.find(item => item.file === existingPaperSelect.value);
    if (!paper) { resetPaperForm(); return; }
    paperExam.value = paper.exam; populateSubjects(); paperSubject.value = paper.subject;
    paperForm.elements.year.value = paper.year; paperVersion.value = paper.version || 'school'; paperType.value = paper.type;
    paperForm.elements.instructions.value = paper.instructions || '';
    paperForm.elements.status.value = paper.status;
    paperForm.elements.edit_file.value = paper.file;
    const versionLabel = paper.version === 'private' ? 'Private' : 'School';
    paperPanelSummary.textContent = `Edit ${paper.exam.toUpperCase()} ${paper.subject} ${paper.year} ${versionLabel} ${paper.type}`;
    createPaperButton.textContent = 'Save paper';
    questionList.replaceChildren(); (paper.questions || []).forEach(question => addQuestion(question));
    refreshQuestionModes();
  });
  paperForm.addEventListener('submit', async event => {
    event.preventDefault();
    if (dirty) { notify('Save or discard your current content edits before creating a paper.', true); return; }
    const questions = collectPaperQuestions();
    const { errors } = validatePaper(questions);
    if (errors.length) {
      renderPaperPreview();
      notify(paperForm.elements.status.value === 'published' ? 'Fix the validation issues before publishing this paper.' : 'Fix the validation issues before saving this paper.', true);
      return;
    }
    createPaperButton.disabled = true;
    try {
      const response = await fetch('/api/exam-papers.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ exam: paperExam.value, subject: paperSubject.value, year: paperForm.elements.year.value, version: paperVersion.value, type: paperType.value, instructions: paperForm.elements.instructions.value, status: paperForm.elements.status.value, edit_file: paperForm.elements.edit_file.value, questions, _csrf: config.csrf }) });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Could not create this paper.');
      if (![...select.options].some(option => option.value === result.file)) select.add(new Option(result.file, result.file));
      select.value = result.file;
      await load(result.file);
      const paperData = await api('/api/exam-papers.php');
      availablePapers = paperData.papers;
      existingPaperSelect.replaceChildren(new Option('Create a new paper', ''));
      availablePapers.forEach(item => { const label = item.version === 'private' ? 'Private' : 'School'; existingPaperSelect.add(new Option(`${item.title} · ${label} · ${item.status}`, item.file)); });
      if (result.status === 'published') notify(result.message); else notify(result.message);
      if (!paperForm.elements.edit_file.value) resetPaperForm();
    } catch (error) { notify(error.message, true); }
    finally { createPaperButton.disabled = false; }
  });
  addQuestion();
  run(async () => {
    const [result, paperData] = await Promise.all([api('/api/education.php'), api('/api/exam-papers.php')]);
    result.files.forEach(path => { const option = document.createElement('option'); option.value = path; option.textContent = path; select.append(option); });
    Object.values(paperData.exams).forEach(exam => { paperExam.add(new Option(exam.title, exam.slug)); examsBySlug.set(exam.slug, exam); });
    availablePapers = paperData.papers;
    availablePapers.forEach(item => { const label = item.version === 'private' ? 'Private' : 'School'; existingPaperSelect.add(new Option(`${item.title} · ${label} · ${item.status}`, item.file)); });
  });
})();
