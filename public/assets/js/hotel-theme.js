(() => {
  if (window.hotelTheme) {
    return;
  }

  const COOKIE = 'theme';
  const ATTR = 'data-hotel-theme';
  const SURFACE = 'hotel-dark-surface';

  const getCookie = (name) => {
    const match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
    return match ? decodeURIComponent(match[1]) : null;
  };

  const setCookie = (name, value) => {
    document.cookie = `${name}=${encodeURIComponent(value)};path=/;max-age=31536000;SameSite=Lax`;
  };

  const preferred = () => {
    const stored = getCookie(COOKIE);
    if (stored === 'light' || stored === 'dark' || stored === 'auto') {
      return stored;
    }
    return 'light';
  };

  const resolve = (theme) => {
    if (theme === 'auto') {
      return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    return theme === 'dark' ? 'dark' : 'light';
  };

  const luminance = (color) => {
    const m = String(color || '').match(/rgba?\((\d+),\s*(\d+),\s*(\d+)/i);
    if (!m) return null;
    const r = Number(m[1]) / 255;
    const g = Number(m[2]) / 255;
    const b = Number(m[3]) / 255;
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
  };

  const shouldSkip = (el) => {
    if (!(el instanceof HTMLElement)) return true;
    if (el.closest('.app-sidebar, .app-header, script, style, svg, img, canvas, video, iframe')) return true;
    // Keep PMS room-view / stay-view status colors intact
    if (el.closest('.rv-room-card, .rv-dot, .rv-stat-item__badge, .rv-legend')) return true;
    if (el.closest('.sv-booking, .sv-dot, .sv-legend, .sv-stat__badge, .sv-booking__tail, .sv-booking__cap, .sv-maintenance-bar, .sv-cell.is-maintenance, .sv-cell.sv-cell--maintenance')) return true;
    if (el.matches('button, .btn, .badge, .label, .swal2-container, .modal-backdrop, .fa, [class*="fa-"]')) return true;
    if (el.classList.contains('btn') || el.classList.contains('badge')) return true;
    return false;
  };

  const clearSurfaces = () => {
    document.querySelectorAll('.' + SURFACE).forEach((el) => el.classList.remove(SURFACE));
  };

  const paintSurfaces = () => {
    const root = document.querySelector('.app-content');
    if (!root) return;

    clearSurfaces();
    if (document.documentElement.getAttribute(ATTR) !== 'dark') return;

    const nodes = root.querySelectorAll('*');
    nodes.forEach((el) => {
      if (shouldSkip(el)) return;

      const style = window.getComputedStyle(el);
      if (style.display === 'none' || style.visibility === 'hidden') return;

      const bg = style.backgroundColor;
      if (!bg || bg === 'transparent' || bg === 'rgba(0, 0, 0, 0)') return;

      const lum = luminance(bg);
      if (lum === null || lum < 0.82) return;

      // Skip tiny text spans that inherit white from a parent we'll already paint
      const tag = el.tagName;
      if ((tag === 'SPAN' || tag === 'STRONG' || tag === 'EM' || tag === 'SMALL' || tag === 'LABEL') && el.children.length === 0) {
        return;
      }

      el.classList.add(SURFACE);
    });
  };

  let paintTimer = null;
  const schedulePaint = () => {
    window.clearTimeout(paintTimer);
    paintTimer = window.setTimeout(paintSurfaces, 40);
  };

  const apply = (theme, { syncSidebar = false } = {}) => {
    const mode = preferred();
    const applied = theme || resolve(mode);
    document.documentElement.setAttribute(ATTR, applied);
    document.body?.classList.toggle('hotel-theme-dark', applied === 'dark');
    document.querySelectorAll('[data-theme-value]').forEach((btn) => {
      const active = btn.getAttribute('data-theme-value') === mode;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    if (syncSidebar && window.hotelSidebar?.syncFromTheme) {
      window.hotelSidebar.syncFromTheme(applied);
    }
    schedulePaint();
  };

  const setTheme = (theme) => {
    if (!['light', 'dark', 'auto'].includes(theme)) {
      return;
    }
    setCookie(COOKIE, theme);
    apply(resolve(theme), { syncSidebar: true });
  };

  document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-theme-value]');
    if (!btn) return;
    event.preventDefault();
    setTheme(btn.getAttribute('data-theme-value'));
  });

  window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    if (preferred() === 'auto') {
      apply(undefined, { syncSidebar: true });
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => apply());
  } else {
    apply();
  }

  window.addEventListener('pageshow', () => schedulePaint());
  window.addEventListener('load', () => schedulePaint());

  const content = () => document.querySelector('.app-content');
  const observe = () => {
    const root = content();
    if (!root || root.dataset.hotelThemeObserved === '1') return;
    root.dataset.hotelThemeObserved = '1';
    const observer = new MutationObserver(() => {
      if (document.documentElement.getAttribute(ATTR) === 'dark') {
        schedulePaint();
      }
    });
    observer.observe(root, { childList: true, subtree: true });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', observe);
  } else {
    observe();
  }

  window.hotelTheme = { setTheme, apply, preferred, paintSurfaces };
})();
