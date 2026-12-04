const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

// Exercise the actual delegated event handlers without a browser dependency.
class Element {
  constructor() { this.parents = {}; this.dataset = {}; }
  closest(selector) { return this.parents[selector] || null; }
}
class HTMLInputElement extends Element {
  constructor(value) { super(); this.value = value; this.type = 'radio'; }
  focus() { this.focused = true; }
}
const listeners = {};
const panels = {};
const document = {
  addEventListener(name, callback) { listeners[name] = callback; },
  getElementById(id) { return panels[id]; },
};
vm.runInNewContext(fs.readFileSync('public/assets/js/exam-practice.js', 'utf8'), { document, Element, HTMLInputElement });

function makeQuestion(id, answer) {
  const question = new Element();
  const options = ['A', 'B', 'C', 'D'].map(() => new Element());
  const radios = ['A', 'B', 'C', 'D'].map((value, index) => {
    const radio = new HTMLInputElement(value);
    radio.parents['[data-exam-question]'] = question;
    radio.parents['.exam-answer-choice'] = options[index];
    return radio;
  });
  const feedback = { hidden: true, textContent: '', dataset: {} };
  question.querySelectorAll = () => options;
  question.querySelector = (selector) => selector === '[data-exam-feedback]' ? feedback : selector.endsWith(':checked') ? question.selected || null : radios[0];
  function button(type) {
    const node = new Element();
    const attributes = { 'aria-expanded': 'false', 'aria-controls': 'solution-' + id };
    node.parents['[data-exam-' + type + ']'] = node;
    node.parents['[data-exam-question]'] = question;
    node.getAttribute = (name) => attributes[name];
    node.setAttribute = (name, value) => { attributes[name] = value; };
    return node;
  }
  const mark = button('mark'); mark.dataset.answer = answer;
  const solution = button('solution');
  const panel = panels['solution-' + id] = { hidden: true };
  return { question, options, radios, feedback, mark, solution, panel };
}
const first = makeQuestion(1, 'A');
const second = makeQuestion(2, 'A');
listeners.click({ target: first.mark });
assert.equal(first.feedback.textContent, 'Select an answer first.');
assert.equal(first.radios[0].focused, true);
first.question.selected = first.radios[1];
listeners.click({ target: first.mark });
assert.equal(first.feedback.dataset.result, 'incorrect');
assert.equal(first.options[1].dataset.result, 'incorrect');
assert.equal(second.feedback.hidden, true, 'Marking one question must not affect another.');
first.question.selected = first.radios[0];
listeners.change({ target: first.radios[0] });
assert.equal(first.feedback.hidden, true);
assert.equal(first.options[1].dataset.result, undefined);
listeners.click({ target: first.mark });
assert.equal(first.feedback.textContent, 'Correct.');
assert.equal(first.options[0].dataset.result, 'correct');
listeners.click({ target: first.solution });
assert.equal(first.panel.hidden, false);
assert.equal(first.solution.getAttribute('aria-expanded'), 'true');
assert.equal(first.solution.textContent, 'Hide solution');
assert.equal(second.panel.hidden, true, 'Opening one solution must not open another.');
listeners.click({ target: first.solution });
assert.equal(first.panel.hidden, true);
assert.equal(first.solution.getAttribute('aria-expanded'), 'false');
first.mark.disabled = true;
first.feedback.hidden = true;
listeners.click({ target: first.mark });
assert.equal(first.feedback.hidden, true, 'Disabled marking must not produce a result.');
console.log('PASS: unanswered, incorrect, correct, reset, solution toggle, independent questions and disabled marking.');
