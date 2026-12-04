const button = document.querySelector('#demoButton');
const output = document.querySelector('#demoOutput');

if (button && output) {
  button.addEventListener('click', () => {
    output.textContent = 'Practice step: edit one part of Using AI APIs, save, and refresh.';
  });
}
