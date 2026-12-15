(() => {
  if (window.hotelSidebar) {
    return;
  }

  const COOKIE = 'sidebar_style';
  const MANUAL = 'sidebar_manual';
  const ATTR = 'data-sidebar-style';
  const VALUES = ['charcoal', 'white'];
  const DEFAULT = 'charcoal';

  const getCookie = (name) => {
    const match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
    return match ? decodeURIComponent(match[1]) : null;
  };

  /** Session cookie only — cleared on logout / browser close. */
  const setCookie = (name, value) => {
    document.cookie = `${name}=${encodeURIComponent(value)};path=/;SameSite=Lax`;
  };

  const clearCookie = (name) => {
    document.cookie = `${name}=;path=/;max-age=0;SameSite=Lax`;
  };

  const fromTheme = () => DEFAULT;

  const preferred = () => {
    if (getCookie(MANUAL) === '1') {
      const stored = getCookie(COOKIE);
      if (VALUES.includes(stored)) {
        return stored;
      }
    }
    return DEFAULT;
  };

  const apply = (style) => {
    const mode = VALUES.includes(style) ? style : preferred();
    document.documentElement.setAttribute(ATTR, mode);

    if (getCookie(MANUAL) === '1') {
      setCookie(COOKIE, mode);
    } else {
      clearCookie(COOKIE);
      clearCookie(MANUAL);
    }

    document.querySelectorAll('[data-sidebar-style-value]').forEach((btn) => {
      const active = btn.getAttribute('data-sidebar-style-value') === mode;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  };

  /** User picked a sidebar style — keep for this browser session until logout. */
  const setStyle = (style) => {
    if (!VALUES.includes(style)) {
      return;
    }
    setCookie(MANUAL, '1');
    setCookie(COOKIE, style);
    apply(style);
  };

  /** Reset to system default (charcoal). Clears manual override. */
  const syncFromTheme = () => {
    clearCookie(MANUAL);
    clearCookie(COOKIE);
    apply(DEFAULT);
  };

  document.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-sidebar-style-value]');
    if (!btn) return;
    event.preventDefault();
    setStyle(btn.getAttribute('data-sidebar-style-value'));
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => apply());
  } else {
    apply();
  }

  window.hotelSidebar = { setStyle, apply, preferred, syncFromTheme, fromTheme };
})();
