document.addEventListener('click', (event) => {
  if (!(event.target instanceof Element)) return;
  const markButton = event.target.closest('[data-exam-mark]');
  const solutionButton = event.target.closest('[data-exam-solution]');
  const button = markButton || solutionButton;
  if (!button || button.disabled) return;
  const question = button.closest('[data-exam-question]');
  if (!question) return;
  if (solutionButton) {
    const panel = document.getElementById(solutionButton.getAttribute('aria-controls'));
    if (!panel) return;
    panel.hidden = !panel.hidden;
    solutionButton.setAttribute('aria-expanded', String(!panel.hidden));
    solutionButton.textContent = panel.hidden ? 'Solution' : 'Hide solution';
    return;
  }
  const feedback = question.querySelector('[data-exam-feedback]');
  const selected = question.querySelector('input[type="radio"]:checked');
  feedback.hidden = false;
  question.querySelectorAll('.exam-answer-choice').forEach((option) => delete option.dataset.result);
  if (!selected) {
    feedback.dataset.result = 'unanswered';
    feedback.textContent = 'Select an answer first.';
    question.querySelector('input[type="radio"]')?.focus();
    return;
  }
  const correct = selected.value === markButton.dataset.answer;
  feedback.dataset.result = correct ? 'correct' : 'incorrect';
  feedback.textContent = correct ? 'Correct.' : 'Incorrect. Try again or view the solution.';
  selected.closest('.exam-answer-choice').dataset.result = feedback.dataset.result;
});

document.addEventListener('change', (event) => {
  if (!(event.target instanceof HTMLInputElement) || event.target.type !== 'radio') return;
  const question = event.target.closest('[data-exam-question]');
  if (!question) return;
  const feedback = question.querySelector('[data-exam-feedback]');
  if (feedback) { feedback.hidden = true; feedback.textContent = ''; }
  question.querySelectorAll('.exam-answer-choice').forEach((option) => delete option.dataset.result);
});

document.querySelectorAll('[data-exam-view-controls]').forEach((controls) => {
  const paper = controls.closest('.exam-structured-paper');
  const groups = [...(paper?.querySelectorAll('[data-exam-step]') || [])];
  const modeButtons = [...controls.querySelectorAll('[data-exam-mode]')];
  const navigation = paper?.querySelector('[data-exam-step-navigation]');
  const progress = paper?.querySelector('[data-exam-progress]');
  const previous = paper?.querySelector('[data-exam-previous]');
  const next = paper?.querySelector('[data-exam-next]');
  const result = paper?.querySelector('[data-exam-step-result]');
  if (!paper || !groups.length || !navigation || !previous || !next || !result) return;

  let stepMode = false;
  let current = 0;
  let finished = false;
  const updateStep = () => {
    groups.forEach((group, index) => {
      group.hidden = stepMode && index !== current;
      group.querySelectorAll('[data-repeat="true"]').forEach((context) => { context.hidden = !stepMode; });
    });
    progress.textContent = `Question ${current + 1} of ${groups.length}`;
    previous.disabled = current === 0;
    const radios = groups[current].querySelectorAll('input[type="radio"]');
    next.disabled = radios.length > 0 && !groups[current].querySelector('input[type="radio"]:checked');
    next.textContent = current === groups.length - 1 ? (finished ? 'Finished' : 'Finish') : 'Next';
    next.disabled = finished || next.disabled;
  };

  modeButtons.forEach((button) => button.addEventListener('click', () => {
    stepMode = button.dataset.examMode === 'step';
    finished = false;
    modeButtons.forEach((item) => item.setAttribute('aria-pressed', String(item === button)));
    navigation.hidden = !stepMode;
    result.hidden = true;
    if (stepMode) updateStep();
    else groups.forEach((group) => {
      group.hidden = false;
      group.querySelectorAll('[data-repeat="true"]').forEach((context) => { context.hidden = true; });
    });
  }));

  previous.addEventListener('click', () => {
    if (current === 0) return;
    current -= 1;
    finished = false;
    result.hidden = true;
    updateStep();
  });

  next.addEventListener('click', () => {
    if (next.disabled) return;
    if (current < groups.length - 1) {
      current += 1;
      result.hidden = true;
      updateStep();
      groups[current].querySelector('input[type="radio"]')?.focus({ preventScroll: true });
      groups[current].scrollIntoView({ behavior: 'smooth', block: 'start' });
      return;
    }

    finished = true;
    const graded = groups.map((group) => ({
      expected: group.querySelector('[data-exam-mark][data-answer]')?.dataset.answer,
      selected: group.querySelector('input[type="radio"]:checked')?.value,
    })).filter((item) => item.expected);
    const correct = graded.filter((item) => item.selected === item.expected).length;
    const answered = graded.filter((item) => item.selected).length;
    result.textContent = graded.length
      ? `Completed ${groups.length} questions. Score: ${correct} of ${graded.length} questions with answer keys${answered < graded.length ? ` (${graded.length - answered} unanswered)` : ''}.`
      : `You completed all ${groups.length} questions. Answer keys are not available to calculate a score.`;
    result.hidden = false;
    updateStep();
  });

  paper.addEventListener('change', (event) => {
    if (stepMode && event.target instanceof HTMLInputElement && event.target.type === 'radio') updateStep();
  });
});
