(() => {
  const search = document.querySelector('[data-library-search]');
  const filter = document.querySelector('[data-library-filter]');
  const count = document.querySelector('[data-library-count]');
  const empty = document.querySelector('[data-library-empty]');
  const suggestions = document.querySelector('#library-search-suggestions');
  const items = [...document.querySelectorAll('[data-library-item]')];
  if (!search || !filter || !count || !empty || !suggestions || !items.length) return;

  let activeIndex = -1;
  const closeSuggestions = () => {
    suggestions.hidden = true;
    suggestions.replaceChildren();
    search.setAttribute('aria-expanded', 'false');
    search.removeAttribute('aria-activedescendant');
    activeIndex = -1;
  };

  const showSuggestions = (matches) => {
    suggestions.replaceChildren();
    activeIndex = -1;
    if (!search.value.trim()) return closeSuggestions();

    const fragment = document.createDocumentFragment();
    matches.slice(0, 7).forEach((item, index) => {
      const link = document.createElement('a');
      link.className = 'library-search-suggestion';
      link.id = `library-suggestion-${index}`;
      link.setAttribute('role', 'option');
      link.setAttribute('aria-selected', 'false');
      link.href = item.querySelector('.library-resource-heading h2 a')?.href || '#';
      const title = document.createElement('strong');
      title.textContent = item.querySelector('.library-resource-heading h2')?.textContent.trim() || 'Untitled resource';
      const details = document.createElement('small');
      details.textContent = item.querySelector('.library-resource-meta')?.textContent.trim() || 'Learning resource';
      link.append(title, details);
      fragment.append(link);
    });

    if (!matches.length) {
      const noResults = document.createElement('p');
      noResults.className = 'library-search-no-match';
      noResults.textContent = 'No matching resources.';
      fragment.append(noResults);
    }
    suggestions.append(fragment);
    suggestions.hidden = false;
    search.setAttribute('aria-expanded', 'true');
  };

  const setActive = (nextIndex) => {
    const options = [...suggestions.querySelectorAll('[role="option"]')];
    if (!options.length) return;
    activeIndex = (nextIndex + options.length) % options.length;
    options.forEach((option, index) => option.setAttribute('aria-selected', String(index === activeIndex)));
    search.setAttribute('aria-activedescendant', options[activeIndex].id);
  };

  const update = () => {
    const query = search.value.trim().toLocaleLowerCase();
    const selected = filter.value.trim().toLocaleLowerCase();
    const matchingItems = [];
    items.forEach((item) => {
      const matches = (!query || item.dataset.search.includes(query))
        && (!selected || item.dataset.filters.split('|').includes(selected));
      item.hidden = !matches;
      if (matches && query) matchingItems.push(item);
    });
    const visible = items.length - items.filter((item) => item.hidden).length;
    const noun = count.dataset.plural;
    count.textContent = `${visible} ${visible === 1 ? count.dataset.singular : noun}`;
    empty.hidden = visible !== 0;
    showSuggestions(matchingItems);
  };

  search.addEventListener('input', update);
  filter.addEventListener('change', update);
  search.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowDown' && !suggestions.hidden) { event.preventDefault(); setActive(activeIndex + 1); }
    else if (event.key === 'ArrowUp' && !suggestions.hidden) { event.preventDefault(); setActive(activeIndex - 1); }
    else if (event.key === 'Enter' && activeIndex >= 0 && !suggestions.hidden) {
      event.preventDefault();
      suggestions.querySelectorAll('[role="option"]')[activeIndex]?.click();
    } else if (event.key === 'Escape') closeSuggestions();
  });
  document.addEventListener('click', (event) => {
    if (!event.target.closest('.library-search-control')) closeSuggestions();
  });
})();
