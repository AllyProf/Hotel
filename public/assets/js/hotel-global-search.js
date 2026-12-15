(() => {
  const root = document.querySelector('[data-global-search]');
  if (! root) {
    return;
  }

  const input = root.querySelector('[data-global-search-input]');
  const panel = root.querySelector('[data-global-search-panel]');
  const goBtn = root.querySelector('[data-global-search-go]');
  const endpoint = root.getAttribute('data-suggest-url');
  if (! input || ! panel || ! endpoint) {
    return;
  }

  let timer = null;
  let items = [];
  let active = -1;
  let lastQuery = '';
  let abortController = null;

  const hide = () => {
    panel.hidden = true;
    panel.innerHTML = '';
    active = -1;
  };

  const showEmpty = (msg) => {
    panel.hidden = false;
    panel.innerHTML = `<div class="app-header-search__empty">${msg}</div>`;
    active = -1;
    items = [];
  };

  const escapeHtml = (value) => String(value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');

  const render = (list) => {
    items = list;
    active = list.length ? 0 : -1;
    if (! list.length) {
      showEmpty('No matches');
      return;
    }

    panel.hidden = false;
    panel.innerHTML = list.map((item, index) => `
      <button type="button" class="app-header-search__item${index === 0 ? ' is-active' : ''}" data-index="${index}" data-url="${escapeHtml(item.url || '')}">
        <i class="${escapeHtml(item.icon || 'fa fa-circle-o')}" aria-hidden="true"></i>
        <span class="app-header-search__text">
          <strong>${escapeHtml(item.title || '')}</strong>
          <small>${escapeHtml(item.subtitle || (item.type === 'module' ? 'Module' : 'Record'))}</small>
        </span>
        <span class="app-header-search__go-label">Open</span>
      </button>
    `).join('');
  };

  const setActive = (index) => {
    const buttons = panel.querySelectorAll('.app-header-search__item');
    if (! buttons.length) {
      return;
    }
    active = (index + buttons.length) % buttons.length;
    buttons.forEach((btn, i) => btn.classList.toggle('is-active', i === active));
    buttons[active]?.scrollIntoView({ block: 'nearest' });
  };

  const go = (url) => {
    if (! url) {
      return;
    }
    window.location.href = url;
  };

  const goActive = () => {
    if (active >= 0 && items[active]) {
      go(items[active].url);
      return;
    }
    if (items[0]) {
      go(items[0].url);
    }
  };

  const fetchSuggestions = (query) => {
    lastQuery = query;
    if (! query.trim()) {
      hide();
      return;
    }

    if (abortController) {
      abortController.abort();
    }
    abortController = new AbortController();

    panel.hidden = false;
    panel.innerHTML = `<div class="app-header-search__empty">Searching…</div>`;

    fetch(`${endpoint}?q=${encodeURIComponent(query)}`, {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
      signal: abortController.signal,
    })
      .then(async (res) => {
        if (! res.ok) {
          throw new Error(`HTTP ${res.status}`);
        }
        const raw = (await res.text()).replace(/^\uFEFF+/, '');
        const data = JSON.parse(raw);
        if (query !== lastQuery) {
          return;
        }
        render(Array.isArray(data.suggestions) ? data.suggestions : []);
      })
      .catch((err) => {
        if (err?.name === 'AbortError') {
          return;
        }
        if (query === lastQuery) {
          showEmpty('Search unavailable');
        }
      });
  };

  input.addEventListener('input', () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => fetchSuggestions(input.value), 120);
  });

  input.addEventListener('focus', () => {
    if (input.value.trim() && ! items.length) {
      fetchSuggestions(input.value);
    } else if (items.length) {
      panel.hidden = false;
    }
  });

  input.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowDown') {
      event.preventDefault();
      setActive(active + 1);
    } else if (event.key === 'ArrowUp') {
      event.preventDefault();
      setActive(active - 1);
    } else if (event.key === 'Enter') {
      event.preventDefault();
      goActive();
    } else if (event.key === 'Escape') {
      hide();
      input.blur();
    }
  });

  goBtn?.addEventListener('click', (event) => {
    event.preventDefault();
    if (items.length) {
      goActive();
      return;
    }
    const query = input.value.trim();
    if (! query) {
      input.focus();
      return;
    }
    fetch(`${endpoint}?q=${encodeURIComponent(query)}`, {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    })
      .then(async (res) => {
        const raw = (await res.text()).replace(/^\uFEFF+/, '');
        return JSON.parse(raw);
      })
      .then((data) => {
        render(Array.isArray(data.suggestions) ? data.suggestions : []);
        goActive();
      })
      .catch(() => showEmpty('Search unavailable'));
  });

  panel.addEventListener('mousedown', (event) => {
    const btn = event.target.closest('[data-url]');
    if (! btn) {
      return;
    }
    event.preventDefault();
    go(btn.getAttribute('data-url'));
  });

  document.addEventListener('click', (event) => {
    if (! root.contains(event.target)) {
      hide();
    }
  });

  root.addEventListener('submit', (event) => event.preventDefault());
})();
