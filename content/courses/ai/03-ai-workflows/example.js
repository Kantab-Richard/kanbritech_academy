const button = document.querySelector('#demoButton');
const output = document.querySelector('#demoOutput');

if (button && output) {
  button.addEventListener('click', () => {
    output.textContent = 'Practice step: edit one part of AI Workflows, save, and refresh.';
  });
}
