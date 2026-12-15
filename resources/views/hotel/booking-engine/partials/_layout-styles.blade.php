<style>
  :root {
    --be-brand: #940000;
    --be-brand-dark: #7a0000;
  }

  .be-subnav {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    padding-bottom: 14px;
    border-bottom: 1px solid rgba(0, 0, 0, 0.08);
  }

  .be-subnav__link {
    display: inline-block;
    padding: 8px 14px;
    font-size: 13px;
    font-weight: 600;
    color: #000 !important;
    background: #f3f4f6;
    border-radius: 4px;
    text-decoration: none;
  }

  .be-subnav__link:hover {
    color: var(--be-brand) !important;
    text-decoration: none;
    background: #fef2f2;
  }

  .be-subnav__link.is-active,
  .be-subnav__link.is-active:hover,
  .be-subnav__link.is-active * {
    background: var(--be-brand) !important;
    color: #fff !important;
  }
</style>
