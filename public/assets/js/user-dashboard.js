document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.querySelector('[data-user-dashboard-sidebar]');
  const overlay = document.querySelector('[data-user-dashboard-overlay]');
  const openButton = document.querySelector('[data-user-sidebar-open]');
  const closeButton = document.querySelector('[data-user-sidebar-close]');

  if (!sidebar || !overlay) {
    return;
  }

  const setOpen = (isOpen) => {
    sidebar.dataset.open = isOpen ? 'true' : 'false';
    overlay.dataset.open = isOpen ? 'true' : 'false';
    document.body.style.overflow = isOpen ? 'hidden' : '';

    if (openButton) {
      openButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }
  };

  if (openButton) {
    openButton.addEventListener('click', () => setOpen(sidebar.dataset.open !== 'true'));
  }

  if (closeButton) {
    closeButton.addEventListener('click', () => setOpen(false));
  }

  overlay.addEventListener('click', () => setOpen(false));

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      setOpen(false);
    }
  });

  window.addEventListener('resize', () => {
    if (window.innerWidth > 900) {
      setOpen(false);
    }
  });
});
