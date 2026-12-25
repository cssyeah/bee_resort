/**
 * Preset scale dropdowns (Elements tab: corner radius, control size). A <select> cannot line up parts of an
 * option, so a listbox is laid over it: each row shows the step name and its size in a right-aligned column
 * (radius), or the height and its text size (controls).
 *
 * The <select> (Field\BeeScaleField, data-bee-scale) keeps the value: it is hidden, changed by the listbox and
 * sent with the form, so saving, showon and import work as before. The first row ("" = template default /
 * same as global / one step rounder) shows the size it stands for, updated when the global radius changes.
 */
import { esc, t } from './base.js';

const GLOBAL = 'jform[params][radius]';
let uid = 0;

const read = (select) => {
  try {
    return JSON.parse(select.dataset.beeScale || '{}');
  } catch (e) {
    return {};
  }
};

/* Radius ------------------------------------------------------------------ */

const steps = (data) => Object.entries(data.steps || {});

// The global radius as a step name ('' = template default).
const globalStep = (data) => {
  const value = document.querySelector(`select[name="${GLOBAL}"]`)?.value || '';
  return data.steps?.[value] !== undefined ? value : data.default;
};

// The step a row stands for: itself, or for "" what the field follows.
const resolve = (data, value) => {
  if (value !== '') return value;
  if (data.kind === 'control' || data.follow === 'default') return data.default;
  const step = globalStep(data);
  if (data.follow !== 'rounder') return step;
  const names = steps(data).filter(([, px]) => px < 9999).map(([name]) => name);
  const index = names.indexOf(step);
  return index < 0 ? step : names[Math.min(names.length - 1, index + 1)];
};

const size = (data, step) => {
  const value = data.steps?.[step];
  if (value === undefined) return '';
  if (data.kind === 'control') return t('PLG_SYSTEM_BEE_SCALE_TEXT', 'Text %s').replace('%s', `${value}px`);
  return value >= 9999 ? '' : `${value}px`;
};

/* Dropdown ---------------------------------------------------------------- */

const build = (select) => {
  const data = read(select);
  const id = `bee-scale-${uid += 1}`;
  const wrap = document.createElement('div');
  wrap.className = `bee-scale bee-scale-${data.kind === 'control' ? 'control' : 'radius'}`;
  select.before(wrap);
  wrap.append(select);
  select.hidden = true;
  select.tabIndex = -1;

  const label = document.getElementById(`${select.id}-lbl`);
  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'bee-scale-btn';
  button.setAttribute('aria-haspopup', 'listbox');
  button.setAttribute('aria-expanded', 'false');
  button.setAttribute('aria-controls', `${id}-list`);
  if (label) button.setAttribute('aria-labelledby', `${label.id} ${id}-btn`);
  button.id = `${id}-btn`;
  if (select.getAttribute('aria-describedby')) button.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));

  const list = document.createElement('ul');
  list.className = 'bee-scale-list';
  list.id = `${id}-list`;
  list.setAttribute('role', 'listbox');
  list.tabIndex = -1;
  list.hidden = true;
  if (label) list.setAttribute('aria-labelledby', label.id);

  wrap.append(button, list);

  const row = (option) => {
    const step = resolve(data, option.value);
    return `<span class="bee-scale-name" title="${esc(option.textContent.trim())}">${esc(option.textContent.trim())}</span><span class="bee-scale-size">${esc(size(data, step))}</span>`;
  };

  const render = () => {
    const options = [...select.options];
    button.innerHTML = `${row(select.options[select.selectedIndex] || options[0])}<span class="bee-scale-arrow" aria-hidden="true"></span>`;
    list.innerHTML = options.map((option, i) => `<li role="option" id="${id}-${i}" data-index="${i}" aria-selected="${option.selected}"${option.value === '' ? ' class="is-inherit"' : ''}>${row(option)}</li>`).join('');
  };

  let active = -1;

  const activate = (index) => {
    const items = list.children;
    active = Math.max(0, Math.min(items.length - 1, index));
    [...items].forEach((item, i) => item.classList.toggle('is-active', i === active));
    list.setAttribute('aria-activedescendant', items[active].id);
    items[active].scrollIntoView({ block: 'nearest' });
  };

  const close = (focus = true) => {
    if (list.hidden) return;
    list.hidden = true;
    button.setAttribute('aria-expanded', 'false');
    wrap.classList.remove('is-open');
    if (focus) button.focus();
  };

  const open = () => {
    render();
    list.hidden = false;
    button.setAttribute('aria-expanded', 'true');
    wrap.classList.add('is-open');
    // Above the button when there is no room under it.
    const room = window.innerHeight - button.getBoundingClientRect().bottom;
    wrap.classList.toggle('is-up', room < Math.min(list.scrollHeight, 288) + 16);
    activate(select.selectedIndex);
    list.focus();
  };

  const pick = (index) => {
    if (select.selectedIndex !== index) {
      select.selectedIndex = index;
      select.dispatchEvent(new Event('change', { bubbles: true }));
    }
    close();
    render();
  };

  button.addEventListener('click', () => (list.hidden ? open() : close()));

  button.addEventListener('keydown', (event) => {
    if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) {
      event.preventDefault();
      open();
    }
  });

  list.addEventListener('keydown', (event) => {
    const keys = {
      ArrowDown: () => activate(active + 1),
      ArrowUp: () => activate(active - 1),
      Home: () => activate(0),
      End: () => activate(list.children.length - 1),
      PageDown: () => activate(active + 5),
      PageUp: () => activate(active - 5),
      Enter: () => pick(active),
      ' ': () => pick(active),
      Escape: () => close(),
    };

    if (event.key === 'Tab') {
      close(false);
      return;
    }

    if (keys[event.key]) {
      event.preventDefault();
      event.stopPropagation();
      keys[event.key]();
    }
  });

  list.addEventListener('mousemove', (event) => {
    const item = event.target.closest('[role="option"]');
    if (item && Number(item.dataset.index) !== active) activate(Number(item.dataset.index));
  });

  list.addEventListener('click', (event) => {
    const item = event.target.closest('[role="option"]');
    if (item) pick(Number(item.dataset.index));
  });

  document.addEventListener('pointerdown', (event) => {
    if (!wrap.contains(event.target)) close(false);
  });

  list.addEventListener('focusout', (event) => {
    if (!wrap.contains(event.relatedTarget)) close(false);
  });

  // The label points to the hidden select: send its clicks to the button.
  label?.addEventListener('click', (event) => {
    event.preventDefault();
    button.focus();
  });

  // Value set from outside (reset, legacy), or the global radius changed: show the new sizes.
  select.addEventListener('change', render);
  document.addEventListener('change', (event) => {
    if (event.target.name === GLOBAL && event.target !== select) render();
  });

  render();
};

const init = () => document.querySelectorAll('select[data-bee-scale]:not([hidden])').forEach(build);

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
