const button = document.querySelector('#demoButton');
const output = document.querySelector('#demoOutput');

if (button && output) {
  button.addEventListener('click', () => {
    output.textContent = 'Practice step: edit one part of Selectors and Cascade, save, and refresh.';
  });
}
