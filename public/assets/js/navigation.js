document.addEventListener('DOMContentLoaded', () => {
  const root = document.documentElement;
  const mainNavbar = document.querySelector('[data-main-navbar]');
  const dropdowns = document.querySelectorAll('[data-dropdown]');
  const mobileButton = document.querySelector('[data-mobile-menu-button]');
  const mobileMenu = document.querySelector('[data-mobile-menu]');
  const themeToggles = document.querySelectorAll('[data-theme-toggle]');
  const coursesScroller = document.querySelector('[data-courses-scroll]');
  const scrollLeftButton = document.querySelector('[data-scroll-courses-left]');
  const scrollRightButton = document.querySelector('[data-scroll-courses-right]');
  const coursePreviewFrames = () => document.querySelectorAll('.kb-course-preview-frame');
  document.querySelectorAll('[data-class-switcher]').forEach((select) => {
    select.addEventListener('change', () => select.form.requestSubmit());
  });
  const activeExamEdition = document.querySelector('[data-active-exam-edition]');
  if (activeExamEdition && window.innerWidth <= 900) {
    const editionTrack = activeExamEdition.closest('.exam-mobile-toc-track');
    if (editionTrack) {
      editionTrack.scrollLeft += activeExamEdition.getBoundingClientRect().left - editionTrack.getBoundingClientRect().left - (editionTrack.clientWidth - activeExamEdition.offsetWidth) / 2;
    }
  }
  const schoolTocToggle = document.querySelector('[data-school-toc-toggle]');
  document.querySelectorAll('[data-course-topic-toggle]').forEach((toggle) => {
    const children = document.getElementById(toggle.getAttribute('aria-controls'));
    if (!children) return;
    toggle.addEventListener('click', () => {
      const expanded = toggle.getAttribute('aria-expanded') !== 'true';
      toggle.setAttribute('aria-expanded', String(expanded));
      children.hidden = !expanded;
    });
  });
  const schoolSidebar = document.querySelector('.school-subject-learning .kb-course-sidebar');
  const schoolTocOverlay = document.querySelector('[data-school-toc-overlay]');
  if (schoolTocToggle && schoolSidebar && schoolTocOverlay) {
    const setSchoolTocOpen = (open) => {
      schoolTocToggle.setAttribute('aria-expanded', String(open));
      schoolSidebar.dataset.mobileOpen = String(open);
      schoolTocOverlay.dataset.open = String(open);
      schoolSidebar.inert = window.innerWidth <= 900 && !open;
    };
    schoolTocToggle.addEventListener('click', () => setSchoolTocOpen(schoolTocToggle.getAttribute('aria-expanded') !== 'true'));
    schoolTocOverlay.addEventListener('click', () => setSchoolTocOpen(false));
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && schoolSidebar.dataset.mobileOpen === 'true') {
        setSchoolTocOpen(false);
        schoolTocToggle.focus();
      }
    });
    window.addEventListener('resize', () => setSchoolTocOpen(false));
    setSchoolTocOpen(false);
  }
  const updateSubjectScrollButtons = () => {
    const container = coursesScroller?.parentElement;
    if (!container || !scrollLeftButton || !scrollRightButton) return;
    scrollLeftButton.disabled = container.scrollLeft <= 1;
    scrollRightButton.disabled = container.scrollLeft + container.clientWidth >= container.scrollWidth - 1;
  };

  const updateNavOffsets = () => {
    if (!mainNavbar) {
      return;
    }

    root.style.setProperty('--kb-main-nav-height', `${mainNavbar.offsetHeight}px`);
    root.style.setProperty('--kb-subject-nav-height', `${document.querySelector('[data-courses-navbar]')?.offsetHeight || 60}px`);
  };

  const closeDropdowns = () => {
    dropdowns.forEach((dropdown) => {
      dropdown.dataset.open = 'false';
      dropdown.querySelector('[data-dropdown-trigger]')?.setAttribute('aria-expanded', 'false');
    });
  };

  const syncCoursePreviewThemes = () => {
    const theme = root.classList.contains('dark') ? 'dark' : 'light';

    coursePreviewFrames().forEach((frame) => {
      try {
        frame.contentWindow?.postMessage({ type: 'kb-course-preview-theme', theme }, '*');
      } catch (error) {
        // Ignore cross-document timing issues; the iframe also requests sync on load.
      }
    });
  };

  window.KBAppTheme = window.KBAppTheme || {};
  window.KBAppTheme.syncCoursePreviewThemes = syncCoursePreviewThemes;
  window.KBAppTheme.getCurrentTheme = () => (root.classList.contains('dark') ? 'dark' : 'light');

  dropdowns.forEach((dropdown) => {
    dropdown.dataset.open = 'false';
    const trigger = dropdown.querySelector('[data-dropdown-trigger]');

    if (!trigger) {
      return;
    }

    trigger.addEventListener('click', (event) => {
      event.stopPropagation();
      const nextState = dropdown.dataset.open !== 'true';
      closeDropdowns();
      dropdown.dataset.open = nextState ? 'true' : 'false';
      trigger.setAttribute('aria-expanded', nextState ? 'true' : 'false');
    });
  });

  document.addEventListener('click', () => {
    closeDropdowns();
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      const openDropdown = document.querySelector('[data-dropdown][data-open="true"]');
      closeDropdowns();
      openDropdown?.querySelector('[data-dropdown-trigger]')?.focus();
    }
  });

  if (mobileButton && mobileMenu) {
    mobileMenu.style.maxHeight = '0px';
    mobileMenu.style.opacity = '0';

    mobileButton.addEventListener('click', () => {
      const nextOpen = mobileMenu.dataset.open !== 'true';

      mobileMenu.dataset.open = nextOpen ? 'true' : 'false';
      mobileMenu.inert = !nextOpen;
      mobileButton.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
      mobileMenu.style.maxHeight = nextOpen ? `${mobileMenu.scrollHeight}px` : '0px';
      mobileMenu.style.opacity = nextOpen ? '1' : '0';
    });
  }

  const savedTheme = localStorage.getItem('kb-theme');
  if (savedTheme === 'dark') {
    root.classList.add('dark');
  } else if (savedTheme === 'light') {
    root.classList.remove('dark');
  }

  if (themeToggles.length > 0) {
    themeToggles.forEach((themeToggle) => {
      themeToggle.addEventListener('click', () => {
        root.classList.toggle('dark');
        localStorage.setItem('kb-theme', root.classList.contains('dark') ? 'dark' : 'light');
        syncCoursePreviewThemes();
        window.dispatchEvent(new CustomEvent('kb:themechange', { detail: { theme: window.KBAppTheme.getCurrentTheme() } }));
      });
    });
  }

  coursePreviewFrames().forEach((frame) => {
    frame.addEventListener('load', syncCoursePreviewThemes);
  });

  if (scrollLeftButton && coursesScroller) {
    scrollLeftButton.addEventListener('click', () => {
      coursesScroller.parentElement?.scrollBy({ left: -320, behavior: 'smooth' });
    });
  }

  if (scrollRightButton && coursesScroller) {
    scrollRightButton.addEventListener('click', () => {
      coursesScroller.parentElement?.scrollBy({ left: 320, behavior: 'smooth' });
    });
  }

  updateNavOffsets();
  updateSubjectScrollButtons();
  coursesScroller?.parentElement?.addEventListener('scroll', updateSubjectScrollButtons, { passive: true });
  window.addEventListener('resize', updateSubjectScrollButtons);
  syncCoursePreviewThemes();
  window.addEventListener('resize', updateNavOffsets);
});
