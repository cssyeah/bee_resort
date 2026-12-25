/**
 * Shared helpers of the Bee admin components.
 */
export const options = () => (window.Joomla && Joomla.getOptions('bee.admin')) || {};

export const t = (key, fallback = '') => {
  const value = window.Joomla ? Joomla.Text._(key, '') : '';
  return value && value !== key ? value : fallback;
};

export const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({
  '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
}[c]));

export const humanize = (name) => String(name)
  .replace(/-/g, ' ')
  .replace(/\b(bg)\b/, 'background')
  .replace(/^on /, 'On ')
  .replace(/^\w/, (c) => c.toUpperCase());

const colorsValue = () => {
  try {
    return JSON.parse(document.querySelector('bee-colors input[type="hidden"]')?.value || '{}') || {};
  } catch (e) {
    return {};
  }
};

/**
 * Names usable as colors: template tokens plus the custom color slots (and their "on-" pair).
 */
export const paletteTokens = () => [
  ...(options().tokens || []),
  ...(options().custom || []).flatMap((name) => [name, `on-${name}`]),
];

/**
 * Label of a color: the name given in the Colors tab for a custom slot ("Custom 1" by default),
 * else the humanized token. Names are read from the colors field so renames show before saving.
 */
export const colorLabel = (token, names = colorsValue().names || {}) => {
  const on = String(token).startsWith('on-');
  const name = on ? String(token).slice(3) : String(token);

  if (!(options().custom || []).includes(name)) return humanize(token);

  const label = names[name] || t('PLG_SYSTEM_BEE_CUSTOM_SLOT', 'Custom %s').replace('%s', name.replace(/^custom-/, ''));

  return on ? `${t('PLG_SYSTEM_BEE_ON', 'On')} ${label}` : label;
};

/**
 * Palettes for selects: [[id, name], ...] - Light, Dark and the palettes created in the Colors tab.
 */
export const paletteList = () => {
  const palettes = colorsValue().palettes || [];

  return [['light', t('PLG_SYSTEM_BEE_LIGHT', 'Light')], ['dark', t('PLG_SYSTEM_BEE_DARK', 'Dark')], ...palettes.map((p) => [p.id, p.name])];
};

export const slugify = (value) => String(value).toLowerCase().trim()
  .normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd')
  .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 31);

export const isHex = (value) => /^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i.test(String(value).trim());

/**
 * Base class: reads / writes the JSON value of the wrapped hidden input.
 */
export class BeeElement extends HTMLElement {
  connectedCallback() {
    if (this.input) return;
    this.input = this.querySelector('input[type="hidden"]');

    try {
      this.value = JSON.parse(this.input.value || '{}') || {};
    } catch (e) {
      this.value = {};
    }

    this.setup();
    this.render();
  }

  setup() {}

  render() {}

  save() {
    this.input.value = JSON.stringify(this.value);
    this.input.dispatchEvent(new Event('change', { bubbles: true }));
  }

  /**
   * Replaces the content of the component, keeping the hidden input.
   */
  html(markup) {
    [...this.children].forEach((child) => child !== this.input && child.remove());
    this.insertAdjacentHTML('beforeend', markup);
  }
}
