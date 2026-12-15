(() => {
  const root = document.querySelector('[data-header-clock]');
  if (! root) {
    return;
  }

  const dateEl = root.querySelector('[data-header-clock-date]');
  const timeEl = root.querySelector('[data-header-clock-time]');
  const timezone = root.getAttribute('data-timezone') || undefined;

  const formatParts = (date) => {
    const dateOpts = {
      weekday: 'short',
      day: '2-digit',
      month: 'short',
      year: 'numeric',
      timeZone: timezone,
    };
    const timeOpts = {
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
      hour12: false,
      timeZone: timezone,
    };

    try {
      return {
        date: new Intl.DateTimeFormat(undefined, dateOpts).format(date),
        time: new Intl.DateTimeFormat(undefined, timeOpts).format(date),
      };
    } catch (error) {
      return {
        date: date.toDateString(),
        time: date.toTimeString().slice(0, 8),
      };
    }
  };

  const tick = () => {
    const parts = formatParts(new Date());
    if (dateEl) {
      dateEl.textContent = parts.date;
    }
    if (timeEl) {
      timeEl.textContent = parts.time;
    }
  };

  tick();
  window.setInterval(tick, 1000);
})();
