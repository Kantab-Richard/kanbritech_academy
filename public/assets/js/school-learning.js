(() => {
  document.querySelectorAll('[data-practice-question]').forEach(form => {
    const feedback = form.querySelector('[data-practice-feedback]');
    form.addEventListener('submit', event => {
      event.preventDefault();
      const selected = form.querySelector('input[type="radio"]:checked');
      if (!selected) {
        feedback.textContent = 'Choose an answer first.';
        feedback.dataset.correct = 'false';
        feedback.hidden = false;
        return;
      }
      const correct = Number(selected.value) === Number(form.dataset.answer);
      const explanation = form.dataset.explanation.trim();
      feedback.dataset.correct = String(correct);
      feedback.textContent = correct
        ? `Correct!${explanation ? ` ${explanation}` : ''}`
        : `Not quite. The correct answer is ${form.dataset.correctText}.${explanation ? ` ${explanation}` : ''}`;
      feedback.hidden = false;
    });
    form.addEventListener('change', event => {
      if (event.target.matches('input[type="radio"]')) feedback.hidden = true;
    });
  });
})();
