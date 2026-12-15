(() => {
  if (window.hotelSoftNav) {
    return;
  }

  const PANEL_PREFIXES = ['/hotel', '/admin', '/dashboard'];

  const isPanelPath = (pathname) =>
    PANEL_PREFIXES.some((prefix) => pathname === prefix || pathname.startsWith(`${prefix}/`));

  const progress = (() => {
    let bar = null;
    let timer = null;
    let value = 0;
    let active = 0;

    const element = () => {
      if (!bar || !bar.isConnected) {
        bar = document.createElement('div');
        bar.className = 'hotel-progress';
        bar.setAttribute('aria-hidden', 'true');
        bar.innerHTML = '<div class="hotel-progress-bar"></div>';
        document.body.appendChild(bar);
      }
      return bar;
    };

    const set = (next) => {
      value = next;
      element().firstElementChild.style.transform = `scaleX(${next})`;
    };

    return {
      start() {
        active += 1;
        element().classList.remove('is-done');
        element().classList.add('is-active');
        if (active > 1) return;
        set(0.08);
        window.clearInterval(timer);
        timer = window.setInterval(() => {
          if (value < 0.92) set(value + (0.92 - value) * 0.08);
        }, 160);
      },
      done() {
        active = Math.max(0, active - 1);
        if (active > 0) return;
        window.clearInterval(timer);
        set(1);
        element().classList.add('is-done');
        window.setTimeout(() => {
          element().classList.remove('is-active', 'is-done');
          set(0);
        }, 220);
      },
    };
  })();

  const startNav = () => {
    progress.start();
    document.body.classList.add('hotel-nav-pending');
  };

  document.addEventListener('click', (event) => {
    const link = event.target.closest('a');
    if (!link) return;
    if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (link.target && link.target !== '_self') return;
    if (link.hasAttribute('download')) return;
    if (link.getAttribute('data-toggle') || link.getAttribute('data-dismiss')) return;

    const href = link.getAttribute('href');
    if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;

    let url;
    try {
      url = new URL(link.href, window.location.origin);
    } catch (e) {
      return;
    }

    if (url.origin !== window.location.origin) return;
    if (!isPanelPath(url.pathname)) return;
    if (url.href === window.location.href) return;

    startNav();
  });

  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (form.getAttribute('target') && form.getAttribute('target') !== '_self') return;
    if (form.hasAttribute('data-no-soft-nav')) return;

    const method = (form.getAttribute('method') || 'get').toLowerCase();
    if (method === 'get' && form.hasAttribute('data-ajax')) return;

    let actionPath = window.location.pathname;
    const action = form.getAttribute('action');
    if (action) {
      try {
        actionPath = new URL(action, window.location.origin).pathname;
      } catch (e) {
        return;
      }
    }

    if (!isPanelPath(actionPath) && !isPanelPath(window.location.pathname)) return;
    startNav();
  });

  window.addEventListener('pageshow', () => {
    progress.done();
    document.body.classList.remove('hotel-nav-pending');
  });

  const syncSidebarA11y = () => {
    const open = document.body.classList.contains('sidenav-toggled');
    document.body.classList.toggle('hotel-sidebar-open', open);
    const toggle = document.querySelector('[data-toggle="sidebar"]');
    if (toggle) {
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
  };

  document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-toggle="sidebar"]');
    if (toggle) {
      window.setTimeout(syncSidebarA11y, 0);
      return;
    }

    const tree = event.target.closest('[data-toggle="treeview"]');
    if (!tree) return;
    window.setTimeout(() => {
      const parent = tree.closest('.treeview') || tree.parentElement;
      if (!parent) return;
      const expanded = parent.classList.contains('is-expanded');
      tree.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    }, 0);
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    if (!document.body.classList.contains('sidenav-toggled')) return;
    document.body.classList.remove('sidenav-toggled');
    syncSidebarA11y();
  });

  document.querySelectorAll('[data-toggle="treeview"]').forEach((el) => {
    const parent = el.closest('.treeview') || el.parentElement;
    const expanded = parent && parent.classList.contains('is-expanded');
    el.setAttribute('aria-expanded', expanded ? 'true' : 'false');
  });

  syncSidebarA11y();

  window.hotelSoftNav = { progress };
})();
