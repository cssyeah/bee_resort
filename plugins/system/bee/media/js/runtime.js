/**
 * Bee Framework - frontend runtime.
 * Navigation (hover / click, keyboard), offcanvas (<dialog>), light/dark switch, back to top.
 * No dependency. Loaded as a module (deferred).
 */
const root = document.documentElement;

/* Stylesheets loaded without blocking the first paint (Font Awesome) ------ */
document.querySelectorAll('link[rel="lazy-stylesheet"]').forEach((link) => { link.rel = 'stylesheet'; });

/* Navigation ------------------------------------------------------------ */
const closeItem = (item) => {
  item.classList.remove('is-open');
  const btn = item.querySelector(':scope > .bee-nav-toggle');
  if (btn) btn.setAttribute('aria-expanded', 'false');
};

const closeSiblings = (item) => {
  item.parentElement.querySelectorAll(':scope > .is-open').forEach((sibling) => {
    if (sibling !== item) closeItem(sibling);
  });
};

document.addEventListener('click', (event) => {
  const toggle = event.target.closest('.bee-nav-toggle');

  if (toggle) {
    const item = toggle.parentElement;
    const open = !item.classList.contains('is-open');
    closeSiblings(item);
    item.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    return;
  }

  // Click mode: a parent item without link opens its sub menu.
  const label = event.target.closest('.bee-nav-link:not(a)');
  if (label && label.nextElementSibling?.classList.contains('bee-nav-toggle')) {
    label.nextElementSibling.click();
    return;
  }

  if (!event.target.closest('.bee-nav-bar')) {
    document.querySelectorAll('.bee-nav-bar .is-open').forEach(closeItem);
  }
});

document.addEventListener('keydown', (event) => {
  if (event.key !== 'Escape') return;
  const open = event.target.closest?.('.bee-nav-item.is-open') || document.querySelector('.bee-nav-bar .is-open');
  if (open) {
    closeItem(open);
    open.querySelector(':scope > .bee-nav-toggle')?.focus();
  }
});

/* Offcanvas -------------------------------------------------------------- */
// Effect (overlay / push / reveal) and side: CSS of the style (Css\Generator::offcanvas()). Push and reveal move
// .bee-page by the panel width while html has .is-offcanvas-open.
const offcanvas = document.getElementById('bee-offcanvas');
const DURATION = 300;

if (offcanvas) {
  let timer = 0;

  const open = () => {
    clearTimeout(timer);
    if (!offcanvas.open) offcanvas.showModal();
    root.style.setProperty('--bee-offcanvas-w', `${offcanvas.offsetWidth}px`);
    requestAnimationFrame(() => {
      offcanvas.classList.add('is-open');
      root.classList.add('is-offcanvas-open');
    });
  };

  const close = () => {
    offcanvas.classList.remove('is-open');
    root.classList.remove('is-offcanvas-open');
    timer = setTimeout(() => offcanvas.close(), DURATION);
  };

  document.querySelectorAll('[data-bee-offcanvas-open]').forEach((btn) => btn.addEventListener('click', open));

  offcanvas.addEventListener('click', (event) => {
    // Click on the backdrop (outside the panel) or on a close button.
    if (event.target === offcanvas || event.target.closest('[data-bee-offcanvas-close]')) close();
  });

  offcanvas.addEventListener('cancel', (event) => {
    event.preventDefault();
    close();
  });

  /* Drilldown sub menus: each sub menu slides over the menu, with a Back button to its parent. */
  if (offcanvas.classList.contains('bee-offcanvas-sub-drilldown')) {
    const back = offcanvas.dataset.back || 'Back';
    const chevron = '<svg viewBox="0 0 16 16" width="12" height="12" aria-hidden="true"><path d="M4 6l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>';

    offcanvas.querySelectorAll('.bee-nav-stack .bee-nav-drop').forEach((drop) => {
      const title = drop.parentElement.querySelector(':scope > .bee-nav-link .bee-nav-text')?.textContent || '';
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'bee-nav-back';
      button.innerHTML = `${chevron}<span class="visually-hidden"></span><span></span>`;
      button.children[1].textContent = `${back}: `;
      button.children[2].textContent = title;
      drop.prepend(button);
    });

    // The menu grows to the height of the open panel (panels are laid over it).
    const fit = (nav) => {
      const panels = nav.querySelectorAll('.is-open > .bee-nav-drop');
      const panel = panels[panels.length - 1];
      nav.style.minHeight = '';
      if (panel) nav.style.minHeight = `${Math.max(nav.offsetHeight, panel.scrollHeight)}px`;
    };

    offcanvas.addEventListener('click', (event) => {
      const backButton = event.target.closest('.bee-nav-back');

      if (backButton) {
        const item = backButton.closest('.bee-nav-item');
        closeItem(item);
        fit(item.closest('.bee-nav-stack'));
        item.querySelector(':scope > .bee-nav-toggle')?.focus({ preventScroll: true });
        return;
      }

      // A sub menu opened or closed: by the document handler (Navigation), which runs after this one.
      const toggle = event.target.closest('.bee-nav-toggle, .bee-nav-link:not(a)');
      if (!toggle) return;
      const item = toggle.closest('.bee-nav-item');
      requestAnimationFrame(() => {
        fit(item.closest('.bee-nav-stack'));
        if (item.classList.contains('is-open')) item.querySelector(':scope > .bee-nav-drop > .bee-nav-back')?.focus({ preventScroll: true });
      });
    });
  }
}

/* Light / dark ----------------------------------------------------------- */
document.querySelectorAll('[data-bee-scheme-toggle]').forEach((btn) => btn.addEventListener('click', () => {
  const scheme = root.dataset.beeScheme === 'dark' ? 'light' : 'dark';
  root.dataset.beeScheme = scheme;
  root.dataset.bsTheme = scheme;
  try {
    localStorage.setItem('bee-scheme', scheme);
  } catch (e) {
    // Storage disabled: the switch still works for this page.
  }
}));

// Default scheme "auto": follow the device while the visitor has not used the switch.
if (root.dataset.beeDefault === 'auto') {
  matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (event) => {
    let saved = null;
    try { saved = localStorage.getItem('bee-scheme'); } catch (e) { /* ignore */ }
    if (saved === 'light' || saved === 'dark') return;
    root.dataset.beeScheme = event.matches ? 'dark' : 'light';
    root.dataset.bsTheme = root.dataset.beeScheme;
  });
}

/* Back to top ------------------------------------------------------------ */
const toTop = document.querySelector('[data-bee-to-top]');

if (toTop) {
  const sentinel = document.createElement('div');
  sentinel.style.cssText = 'position:absolute;top:0;height:100vh;width:1px;pointer-events:none';
  document.body.prepend(sentinel);
  new IntersectionObserver(([entry]) => toTop.classList.toggle('is-visible', !entry.isIntersecting)).observe(sentinel);

  toTop.addEventListener('click', (event) => {
    event.preventDefault();
    window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  });
}

/* Header over the first section: its height pulls the next section up ------ */
const overlay = document.querySelector('.has-header-overlay .bee-header');

if (overlay) {
  new ResizeObserver(() => root.style.setProperty('--bee-header-h', `${overlay.offsetHeight}px`)).observe(overlay);
}

/* Sticky header shadow ---------------------------------------------------- */
const header = document.querySelector('.has-sticky-header .bee-header');

if (header) {
  const mark = document.createElement('div');
  mark.style.cssText = 'position:absolute;top:0;height:1px;width:1px;pointer-events:none';
  document.body.prepend(mark);
  new IntersectionObserver(([entry]) => header.classList.toggle('is-stuck', !entry.isIntersecting)).observe(mark);
}
