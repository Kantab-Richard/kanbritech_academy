document.addEventListener('DOMContentLoaded', () => {
  const carousel = document.querySelector('[data-home-carousel]');
  if (!carousel) return;
  const slides = [...carousel.querySelectorAll('[data-home-slide]')];
  if (slides.length < 2) return;
  const dots = [...carousel.querySelectorAll('[data-home-dot]')];
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  let current = 0, timer = null, paused = false;
  const show = index => {
    current = (index + slides.length) % slides.length;
    slides.forEach((slide, i) => {
      const active = i === current;
      slide.classList.toggle('is-active', active);
      slide.setAttribute('aria-hidden', active ? 'false' : 'true');
      if ('inert' in slide) slide.inert = !active;
    });
    dots.forEach((dot, i) => dot.setAttribute('aria-current', i === current ? 'true' : 'false'));
  };
  const stop = () => { if (timer) window.clearInterval(timer); timer = null; };
  const start = () => {
    stop();
    if (!paused && !reduced.matches) timer = window.setInterval(() => show(current + 1), 6500);
  };
  carousel.querySelector('[data-home-prev]')?.addEventListener('click', () => { show(current - 1); start(); });
  carousel.querySelector('[data-home-next]')?.addEventListener('click', () => { show(current + 1); start(); });
  dots.forEach(dot => dot.addEventListener('click', () => { show(Number(dot.dataset.homeDot)); start(); }));
  carousel.addEventListener('mouseenter', () => { paused = true; stop(); });
  carousel.addEventListener('mouseleave', () => { paused = false; start(); });
  carousel.addEventListener('focusin', () => { paused = true; stop(); });
  carousel.addEventListener('focusout', event => { if (!carousel.contains(event.relatedTarget)) { paused = false; start(); } });
  reduced.addEventListener?.('change', start);
  show(0); start();
});
