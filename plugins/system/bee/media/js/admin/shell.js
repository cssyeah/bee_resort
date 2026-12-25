/**
 * Bee admin shell: left sidebar of groups + sub tabs, on top of Joomla's own <joomla-tab>.
 *
 * Joomla keeps doing the real work (panels, recall of the active tab, accordion on phones):
 * the sidebar and the sub tabs only click the native tab buttons and mirror their state.
 * Groups come from the fieldset attribute group="..." (see BeeAdminField).
 */
import { esc, t } from './base.js';

/**
 * Sidebar icons: the SVG files of media/images/icons (classes at the end of admin.css).
 * In templateDetails.xml a fieldset can set icon="..." (its sub tab) and groupicon="..." (its group, overrides ICONS).
 */
const ICONS = {
  overview: 'bee-icon bee-icon-circle-info',
  site: 'bee-icon bee-icon-gear',
  navigation: 'bee-icon bee-icon-bars',
  layouts: 'bee-icon bee-icon-table-columns',
  advanced: 'bee-icon bee-icon-sliders',
  assignment: 'bee-icon bee-icon-list-check',
  backup: 'bee-icon bee-icon-box-archive',
  default: 'bee-icon bee-icon-circle',
};

const icon = (group) => `<i class="bee-side-icon ${esc(group.icon || ICONS[group.id] || ICONS.default)}" aria-hidden="true"></i>`;

/**
 * Note fields with class "bee-heading-col" start a column: the heading and its fields are wrapped
 * in a .bee-col, and neighbouring columns in a .bee-cols grid (Typography: page / headings / menu).
 */
const columns = (panel) => {
  const heads = [...panel.querySelectorAll('.control-group')].filter((g) => g.querySelector('.bee-heading-col'));

  heads.forEach((head) => {
    const col = document.createElement('div');
    col.className = 'bee-col';
    head.before(col);
    let next = head;

    while (next) {
      const after = next.nextElementSibling;
      col.append(next);
      next = after && after.classList.contains('control-group') && !after.querySelector('.bee-heading') ? after : null;
    }
  });

  panel.querySelectorAll('.bee-col').forEach((col) => {
    if (col.parentElement.classList.contains('bee-cols')) return;
    const grid = document.createElement('div');
    grid.className = 'bee-cols';
    col.before(grid);
    let next = col;

    while (next && next.classList.contains('bee-col')) {
      const after = next.nextElementSibling;
      grid.append(next);
      next = after;
    }
  });
};

/**
 * Long tabs: every section (note field with class bee-heading) folds under its title, one section open at a
 * time: opening one closes the others. The whole title area (title, chevron, description) toggles its section,
 * so the open one can be closed too and the tab left fully folded. The state is remembered per tab
 * (localStorage: index of the open section, -1 when all are folded), the first one open on a first visit. A folded section's rows keep their place in the form (custom
 * elements are never moved) and are hidden with hidden="until-found": find in page still reaches them and opens
 * their section. An invalid field opens its section too. "Customized" marks a section whose values differ from
 * the template defaults.
 *
 * Fieldset attribute accordion="false" keeps a tab flat, accordion="true" folds it from two sections.
 */
const FOLD = 'onbeforematch' in document.documentElement ? 'until-found' : '';

const accordion = (panel, tab) => {
  const grid = panel.querySelector('fieldset.options-form > .form-grid');
  if (!grid || tab.accordion === 'false' || grid.closest('fieldset').classList.contains('has-acc')) return;

  const heads = [...grid.children].filter((el) => el.classList.contains('control-group')
    && el.querySelector('.bee-heading') && !el.querySelector('.bee-heading-col'));
  if (heads.length < (tab.accordion === 'true' ? 2 : 3)) return;

  const key = `bee.acc.${tab.id}`;
  const defaults = tab.defaults || {};
  let current = 0;
  try {
    const stored = Number(localStorage.getItem(key));
    if (Number.isInteger(stored) && stored >= -1 && stored < heads.length) current = stored;
  } catch (e) { /* private mode */ }

  const sections = heads.map((head, i) => {
    const rows = [];
    for (let next = head.nextElementSibling; next && !heads.includes(next); next = next.nextElementSibling) rows.push(next);
    rows.forEach((row, j) => { if (!row.id) row.id = `${tab.id}-acc-${i}-${j}`; row.classList.add('bee-acc-row'); });

    const title = head.querySelector('h3, h4');
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'bee-acc-toggle';
    button.setAttribute('aria-controls', rows.map((r) => r.id).join(' '));
    button.innerHTML = `<span class="bee-acc-title"></span>
      <span class="bee-acc-chip" hidden>${esc(t('PLG_SYSTEM_BEE_SECTION_CUSTOMIZED', 'Customized'))}</span>
      <i class="bee-acc-chevron bee-icon bee-icon-chevron-down" aria-hidden="true"></i>`;
    button.firstElementChild.textContent = title ? title.textContent.trim() : '';
    if (title) title.replaceChildren(button); else head.prepend(button);

    // The note's description is bare text after the title: wrapped (.bee-acc-desc), shown open or folded.
    if (title) {
      const desc = document.createElement('div');
      desc.className = 'bee-acc-desc';
      while (title.nextSibling) desc.append(title.nextSibling);
      if (desc.textContent.trim()) title.after(desc);
    }
    head.classList.add('bee-acc-head');

    return { head, rows, button, chip: button.querySelector('.bee-acc-chip') };
  });

  grid.closest('fieldset').classList.add('has-acc');

  const show = (index, animate = false) => {
    current = index;
    sections.forEach(({ head, rows, button }, i) => {
      const state = i === index;
      head.classList.toggle('is-open', state);
      button.setAttribute('aria-expanded', String(state));
      rows.forEach((row) => {
        if (!state) {
          row.setAttribute('hidden', FOLD);
          row.classList.remove('is-entering');
          return;
        }
        const was = row.hasAttribute('hidden');
        row.removeAttribute('hidden');
        if (animate && was) {
          row.classList.remove('is-entering');
          void row.offsetWidth;
          row.classList.add('is-entering');
        }
      });
    });
    try { localStorage.setItem(key, String(index)); } catch (e) { /* ignore */ }
  };

  show(current);

  sections.forEach((section, i) => {
    // One listener on the title area: a click on the button (mouse, Enter, Space) bubbles up to it.
    section.head.addEventListener('click', (event) => {
      if (event.target.closest('a, input, select, textarea')) return;
      if (i === current) { show(-1); return; }
      show(i, true);
      // The section that closed above may pull the opened one up: keep its title in view.
      if (section.head.getBoundingClientRect().top < 0) section.head.scrollIntoView({ block: 'start', behavior: 'smooth' });
    });
    section.rows.forEach((row) => row.addEventListener('beforematch', () => show(i)));
  });

  // Fields of a section whose value is not the default: "Customized" on its title.
  const valueOf = (rows, name) => {
    const fields = rows.flatMap((row) => [...row.querySelectorAll('[name]')]).filter((el) => el.name === `jform[params][${name}]` || el.name === `jform[params][${name}][]`);
    const values = fields.flatMap((el) => {
      if (el.type === 'radio' || el.type === 'checkbox') return el.checked ? [el.value] : [];
      if (el.multiple) return [...el.selectedOptions].map((o) => o.value);
      return [el.value];
    });
    const value = values.join(',');
    return fields.length ? (/^(\{\}|\[\])$/.test(value) ? '' : value) : null;
  };

  const mark = () => sections.forEach(({ rows, chip, head }) => {
    const changed = Object.keys(defaults).some((name) => {
      const value = valueOf(rows, name);
      return value !== null && value !== String(defaults[name] ?? '');
    });
    chip.hidden = !changed;
    head.classList.toggle('is-customized', changed);
  });
  mark();
  grid.addEventListener('change', mark);
  grid.addEventListener('input', mark);

  // Invalid fields (browser check or Joomla's validator, class "invalid"): open their section.
  const reveal = (el) => {
    const i = sections.findIndex((s) => s.rows.some((row) => row.contains(el)));
    if (i > -1 && i !== current) show(i);
  };
  grid.addEventListener('invalid', (event) => reveal(event.target), true);
  new MutationObserver((list) => list.forEach((m) => {
    if (m.target.classList && m.target.classList.contains('invalid')) reveal(m.target);
  })).observe(grid, { subtree: true, attributes: true, attributeFilter: ['class'] });
};

/**
 * "Details" => Overview: template card on the left, the "Default" switch on the right.
 */
const overview = () => {
  const card = document.getElementById('bee-overview');
  const details = document.getElementById('details');
  const main = details && details.querySelector(':scope > .row > .col-lg-9');

  if (!card || !main) return;

  main.innerHTML = card.innerHTML;
  details.classList.add('bee-details');

  const side = details.querySelector(':scope > .row > .col-lg-3');

  // "Style Name" lives in Overview only, instead of above every tab.
  const title = document.getElementById('jform_title');
  const titleGroup = title && title.closest('.control-group');
  const titleRow = titleGroup && titleGroup.closest('.title-alias');

  if (side && titleGroup && !side.contains(titleGroup)) {
    titleGroup.classList.add('bee-style-name');
    side.prepend(titleGroup);
    if (titleRow && !titleRow.querySelector('input, select, textarea')) titleRow.remove();
  }

  if (side && !side.querySelector('.bee-default-head')) {
    side.querySelector('.bee-style-name')?.insertAdjacentHTML('afterend', '<hr class="bee-sep">');
    side.querySelector('fieldset')?.insertAdjacentHTML('beforebegin', `<div class="bee-default-head">
      <h3>${esc(t('PLG_SYSTEM_BEE_OVERVIEW_DEFAULT', 'Set as default'))}</h3>
      <p>${esc(t('PLG_SYSTEM_BEE_OVERVIEW_DEFAULT_DESC', ''))}</p></div>`);
  }
};

const init = () => {
  const groups = ((window.Joomla && Joomla.getOptions('bee.shell')) || {}).groups || [];
  const tabs = document.querySelector('joomla-tab#myTab');
  const tablist = tabs && tabs.querySelector(':scope > [role="tablist"]');

  if (!groups.length || !tablist || tabs.parentElement.querySelector(':scope > .bee-side')) return;

  const native = (id) => tablist.querySelector(`:scope > button[aria-controls="${id}"]`);
  const known = groups.map((g) => ({ ...g, tabs: g.tabs.filter((tab) => native(tab.id)) })).filter((g) => g.tabs.length);
  const groupOf = (id) => known.find((g) => g.tabs.some((tab) => tab.id === id));
  const last = {};

  // Sidebar, a sibling placed before <joomla-tab> (moving the custom element would re-initialise it).
  const side = document.createElement('nav');
  side.className = 'bee-side';
  side.setAttribute('aria-label', 'Bee');
  side.innerHTML = known.map((g) => `<button type="button" class="bee-side-item" data-group="${esc(g.id)}">
      ${icon(g)}<span>${esc(g.label)}</span></button>`).join('');
  tabs.before(side);

  // Brand on top of the rail, as tall as the header: the Bee Framework logo (media/images/bee-logo.svg).
  const brand = document.createElement('div');
  brand.className = 'bee-side-brand';
  brand.innerHTML = `<img src="${new URL('../../images/bee-logo.svg', import.meta.url).href}" alt="Bee Framework" width="40" height="33">`;

  side.prepend(brand);

  // Joomla version at the bottom of the rail (moved from the header): Joomla mark, version under it.
  const version = document.querySelector('#header .joomlaversion');

  if (version) {
    const text = version.querySelector('.visually-hidden');
    const number = version.querySelector('.header-item-text > span[aria-hidden]:not([class])');
    const foot = document.createElement('div');
    foot.className = 'bee-side-version';
    foot.innerHTML = '<span class="icon-joomla" aria-hidden="true"></span><span aria-hidden="true"></span><span class="visually-hidden"></span>';
    foot.children[1].textContent = number ? number.textContent.trim() : '';
    foot.children[2].textContent = text ? text.textContent.trim() : '';
    side.append(foot);
    document.body.classList.add('bee-has-version');
  }
  document.body.classList.add('bee-has-rail');
  tabs.parentElement.classList.add('bee-shell');

  // Labels too long for the rail: icon only, the label becomes a tooltip.
  const fit = () => side.querySelectorAll('.bee-side-item').forEach((item) => {
    const label = item.querySelector('span');
    item.classList.remove('is-iconic');
    item.removeAttribute('data-tip');
    item.setAttribute('aria-label', label.textContent);

    if (label.scrollWidth > label.clientWidth + 1) {
      item.classList.add('is-iconic');
      item.dataset.tip = label.textContent;
    }
  });
  fit();
  if (document.fonts) document.fonts.ready.then(fit);


  side.addEventListener('click', (event) => {
    const item = event.target.closest('[data-group]');
    if (!item) return;
    const group = known.find((g) => g.id === item.dataset.group);
    const button = native(last[group.id] || group.tabs[0].id);
    if (button) button.click();
  });

  // Sub tabs at the top of every panel of a group with more than one tab. A tab shared by all the styles of
  // the template (fieldset global="true" / "file") gets .is-global: a colored icon, and a tooltip saying so.
  const globalTitle = (((window.Joomla && Joomla.getOptions('bee.shell')) || {}).global || {}).title || '';

  known.filter((g) => g.tabs.length > 1).forEach((group) => {
    group.tabs.forEach((tab) => {
      const panel = document.getElementById(tab.id);
      if (!panel) return;
      panel.insertAdjacentHTML('afterbegin', `<div class="bee-subtabs">
        <div class="bee-subtabs-title">${esc(group.label)}</div>
        <div class="bee-subtabs-list">${group.tabs.map((item) => `<button type="button" class="bee-subtabs-tab${item.id === tab.id ? ' is-active' : ''}${item.global ? ' is-global' : ''}" data-tab="${esc(item.id)}"${item.id === tab.id ? ' aria-current="true"' : ''}${item.global && globalTitle ? ` title="${esc(globalTitle)}"` : ''}>${item.icon ? `<i class="bee-subtabs-icon ${esc(item.icon)}" aria-hidden="true"></i>` : ''}${esc(item.label)}</button>`).join('')}</div>
      </div>`);
      panel.classList.add('has-subtabs');
    });
  });

  tabs.addEventListener('click', (event) => {
    const sub = event.target.closest('.bee-subtabs-tab');
    if (!sub) return;
    const button = native(sub.dataset.tab);
    if (button) button.click();
  });

  const sync = () => {
    const selected = tablist.querySelector(':scope > button[aria-selected="true"]');
    const id = selected && selected.getAttribute('aria-controls');
    const group = id && groupOf(id);
    if (!group) return;
    last[group.id] = id;
    side.querySelectorAll('[data-group]').forEach((item) => {
      const active = item.dataset.group === group.id;
      item.classList.toggle('is-active', active);
      if (active) item.setAttribute('aria-current', 'page'); else item.removeAttribute('aria-current');
    });
  };

  // Opening a style (from the list of styles): Site Settings first. Coming back to the same style (Save,
  // Save & Copy) keeps the tab Joomla remembered.
  const sameStyle = (() => {
    try {
      const from = new URL(document.referrer);
      const id = (url) => new URLSearchParams(url.search).get('id');
      return from.origin === location.origin && /[?&]layout=edit\b/.test(from.search) && id(from) === id(location);
    } catch (e) {
      return false;
    }
  })();
  const site = known.find((g) => g.id === 'site');

  if (!sameStyle && site) {
    const button = native(site.tabs[0].id);
    if (button) button.click();
  }

  new MutationObserver(sync).observe(tablist, { subtree: true, attributes: true, attributeFilter: ['aria-selected'] });
  sync();

  document.querySelectorAll('joomla-tab#myTab > joomla-tab-element').forEach(columns);
  known.forEach((g) => g.tabs.forEach((tab) => { const panel = document.getElementById(tab.id); if (panel) accordion(panel, tab); }));
  overview();
};

// <joomla-tab> builds its tablist when it is upgraded.
customElements.whenDefined('joomla-tab').then(() => {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
});
