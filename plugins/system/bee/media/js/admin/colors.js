/**
 * <bee-colors> - color palettes and color roles.
 *
 * A palette is a full set of colors (brand, base, status and 4 custom colors).
 * "light" and "dark" come from bee.json; more palettes (e.g. "Nature") can be created here,
 * each starting as a copy of Light or Dark.
 *
 * Value:
 * {
 *   schemes:  { light: {token: "#hex"}, dark: {...}, nature: {...} },  // only what differs from the parent
 *   palettes: [ { id: "nature", name: "Nature", base: "light" } ],     // palettes created by the user
 *   main:     "nature",                                                // palette of the whole site (default light)
 *   roles:    { role: token },                                         // shared by every palette
 *   names:    { "custom-1": "Leaf" }                                   // display names of the custom colors
 * }
 * The custom slots (custom-1 ... custom-4) come from bee.json "colors.custom".
 */
import {
  BeeElement, options, t, esc, humanize, isHex, slugify, colorLabel,
} from './base.js';
import { openPicker } from './color-picker.js';

const MAX_PALETTES = 12;
const BUILT_IN = ['light', 'dark'];
const STATUS = ['info', 'success', 'warning', 'danger'];
const DOTS = ['base-100', 'primary', 'secondary', 'accent'];

const groupOf = (token) => {
  if (token.startsWith('base') || token === 'muted') return 'base';
  if (STATUS.includes(token)) return 'status';
  return 'brand';
};

const ROLE_LABELS = {
  'body-bg': 'Page background',
  'body-color': 'Text color',
  'heading-color': 'Headings color',
  'muted-color': 'Muted color',
  'border-color': 'Border color',
  'link-color': 'Link color',
  'link-hover-color': 'Link hover color',
  'link-active-color': 'Link active color',
  'btn-bg': 'Button background',
  'btn-color': 'Button text',
  'menu-color': 'Link',
  'menu-hover-color': 'Link hover',
  'menu-active-color': 'Active link',
  'menu-drop-bg': 'Background',
  'menu-drop-color': 'Link',
  'menu-drop-hover-color': 'Link hover',
  'menu-drop-hover-bg': 'Hover background',
  'menu-drop-active-color': 'Active link',
};

/**
 * Roles of the header and the footer: not in this tab. Their colors are set per section (Layouts tab, gear of
 * the section: background, text, links); the template defaults (bee.json) stay as the starting point.
 */
const SECTION_ROLE = /^(header|footer)-/;

/** Color roles, by area. Roles of a template not listed here go to "Other". */
const ROLE_GROUPS = [
  ['page', 'Page', ['body-bg', 'body-color', 'heading-color', 'muted-color', 'border-color']],
  ['element', 'Element', ['link-color', 'link-hover-color', 'link-active-color', 'btn-bg', 'btn-color']],
  // A group can hold parts (title + roles), each under a line: the menu bar, then its dropdowns.
  ['menu', 'Main menu', ['menu-color', 'menu-hover-color', 'menu-active-color'], [
    ['dropdown', 'Dropdown', ['menu-drop-bg', 'menu-drop-color', 'menu-drop-hover-color', 'menu-drop-hover-bg', 'menu-drop-active-color']],
  ]],
];

class BeeColors extends BeeElement {
  setup() {
    const opts = options();
    this.baseTokens = opts.tokens || [];
    this.defaults = opts.colors || { light: {}, dark: {}, roles: {} };
    this.value.schemes = this.value.schemes || {};
    this.value.roles = this.value.roles || {};
    Object.keys(this.value.roles).filter((role) => SECTION_ROLE.test(role)).forEach((role) => delete this.value.roles[role]);
    this.customTokens = opts.custom || [];
    // "custom" (colors added one by one) is replaced by the fixed slots.
    delete this.value.custom;
    this.value.names = this.value.names && typeof this.value.names === 'object' && !Array.isArray(this.value.names) ? this.value.names : {};
    this.value.palettes = Array.isArray(this.value.palettes) ? this.value.palettes : [];
    this.palette = 'light';
    this.creating = false;
    this.paletteError = '';

    this.addEventListener('input', (event) => this.onInput(event));
    this.addEventListener('change', (event) => this.onChange(event));
    this.addEventListener('click', (event) => this.onClick(event));
  }

  // ------------------------------------------------------------------ data

  get tokens() {
    return [...this.baseTokens, ...this.customTokens];
  }

  isCustom(token) {
    return this.customTokens.includes(token);
  }

  label(token) {
    return colorLabel(token, this.value.names);
  }

  userPalette(id) {
    return this.value.palettes.find((p) => p.id === id);
  }

  paletteIds() {
    return [...BUILT_IN, ...this.value.palettes.map((p) => p.id)];
  }

  paletteName(id) {
    if (id === 'light') return t('PLG_SYSTEM_BEE_LIGHT', 'Light');
    if (id === 'dark') return t('PLG_SYSTEM_BEE_DARK', 'Dark');
    return (this.userPalette(id) || {}).name || humanize(id);
  }

  /** Value a color gets when the palette does not set it (same chain as the PHP Generator). */
  inherited(token, palette) {
    const own = this.userPalette(palette);
    if (own) return this.color(token, own.base);
    const fallback = (this.defaults[palette] || {})[token];
    if (fallback) return fallback;
    if (this.isCustom(token)) return palette === 'light' ? '#888888' : this.color(token, 'light');
    return '#000000';
  }

  color(token, palette = this.palette) {
    const saved = (this.value.schemes[palette] || {})[token];
    return isHex(saved || '') ? saved : this.inherited(token, palette);
  }

  roles() {
    return { ...this.defaults.roles, ...this.value.roles };
  }

  setColor(token, hex) {
    const values = this.value.schemes[this.palette] || {};

    if (hex.toLowerCase() === String(this.inherited(token, this.palette)).toLowerCase()) {
      delete values[token];
    } else {
      values[token] = hex.toLowerCase();
    }

    this.value.schemes[this.palette] = values;
    this.save();
  }

  /** Lets other components (sections) refresh their color and palette lists. */
  announce() {
    document.dispatchEvent(new CustomEvent('bee:palette'));
  }

  // ------------------------------------------------------------------ view

  render() {
    if (!this.paletteIds().includes(this.palette)) this.palette = 'light';

    const groups = { brand: [], base: [], status: [] };
    this.baseTokens.forEach((token) => groups[groupOf(token)].push(token));

    const swatches = (tokens) => tokens.map((token) => {
      const custom = this.isCustom(token);
      const name = custom
        ? `<span class="bee-swatch-renamebox">
            <input class="bee-swatch-rename" type="text" value="${esc(this.value.names[token] || '')}" placeholder="${esc(this.label(token))}" data-name="${esc(token)}" maxlength="24" spellcheck="false" aria-label="${esc(t('PLG_SYSTEM_BEE_CUSTOM_NAME', 'Color name'))}">
            <button type="button" class="bee-swatch-edit" data-edit-name="${esc(token)}" title="${esc(t('PLG_SYSTEM_BEE_CUSTOM_RENAME', 'Rename'))}" aria-label="${esc(t('PLG_SYSTEM_BEE_CUSTOM_RENAME', 'Rename'))}"><i class="bee-icon bee-icon-pen" aria-hidden="true"></i></button>
          </span>`
        : `<span class="bee-swatch-name">${esc(humanize(token))}</span>`;

      return `
      <label class="bee-swatch${custom ? ' is-custom' : ''}" data-token="${esc(token)}" data-var="--bee-${esc(token)}">
        <button type="button" class="bee-swatch-color" style="background:${esc(this.color(token))}" data-color="${esc(token)}" aria-haspopup="dialog" aria-label="${esc(this.label(token))}"></button>
        <span class="bee-swatch-meta">
          ${name}
          <input class="bee-swatch-hex" type="text" value="${esc(this.color(token))}" data-hex="${esc(token)}" spellcheck="false" maxlength="9">
        </span>
      </label>`;
    }).join('');

    const group = (key, title) => (groups[key].length ? `
      <div class="bee-card bee-colors-group">
        <h4 class="bee-subtitle">${esc(title)}</h4>
        <div class="bee-swatches">${swatches(groups[key])}</div>
      </div>` : '');

    const customGroup = this.customTokens.length ? `
      <div class="bee-card bee-colors-group bee-colors-custom">
        <h4 class="bee-subtitle">${esc(t('PLG_SYSTEM_BEE_GROUP_CUSTOM', 'Custom colors'))}</h4>
        <p class="bee-field-desc">${esc(t('PLG_SYSTEM_BEE_CUSTOM_DESC', 'Rename them to find them easily in Color roles.'))}</p>
        <div class="bee-swatches">${swatches(this.customTokens)}</div>
      </div>` : '';

    const tokenOptions = (selected, role = '') => (role && !this.defaults.roles[role]
      ? `<option value=""${selected ? '' : ' selected'}>${esc(t('PLG_SYSTEM_BEE_ROLE_DEFAULT', 'Default'))}</option>` : '')
      + this.tokens.map((token) => `<option value="${esc(token)}"${token === selected ? ' selected' : ''}>${esc(this.label(token))}</option>`).join('');

    const roleRow = (role, token) => `
      <div class="bee-role">
        <span><i data-dot="${esc(role)}"${token ? ` style="background:${esc(this.color(token))}"` : ' class="is-default"'}></i>${esc(t(`PLG_SYSTEM_BEE_ROLE_${role.replace(/-/g, '_').toUpperCase()}`, ROLE_LABELS[role] || humanize(role)))}</span>
        <select class="bee-select" data-role="${esc(role)}">${tokenOptions(token, role)}</select>
      </div>`;

    const allRoles = Object.fromEntries(Object.entries(this.roles()).filter(([role]) => !SECTION_ROLE.test(role)));
    const listed = ROLE_GROUPS.flatMap(([, , list, parts = []]) => [...list, ...parts.flatMap(([, , l]) => l)]);
    const other = Object.keys(allRoles).filter((role) => !listed.includes(role));
    const known = (list) => list.filter((role) => role in allRoles);
    const title = (id, text) => esc(t(`PLG_SYSTEM_BEE_ROLES_${id.toUpperCase()}`, text));
    const roles = [...ROLE_GROUPS, ['other', 'Other', other]]
      .map(([id, text, list, parts = []]) => [id, text, known(list), parts.map(([pid, ptext, plist]) => [pid, ptext, known(plist)]).filter(([, , l]) => l.length)])
      .filter(([, , list, parts]) => list.length || parts.length)
      .map(([id, text, list, parts]) => `
        <div class="bee-roles-group">
          <h5 class="bee-roles-title">${title(id, text)}</h5>
          <div class="bee-roles">${list.map((role) => roleRow(role, allRoles[role])).join('')}</div>
          ${parts.map(([pid, ptext, plist]) => `
          <div class="bee-roles-part">
            <h6 class="bee-roles-title">${title(pid, ptext)}</h6>
            <div class="bee-roles">${plist.map((role) => roleRow(role, allRoles[role])).join('')}</div>
          </div>`).join('')}
        </div>`).join('');

    const own = this.userPalette(this.palette);
    const main = this.value.main && this.userPalette(this.value.main) ? this.value.main : 'light';
    const siteChoices = ['light', ...this.value.palettes.map((p) => p.id)];
    const draft = this.paletteDraft || {};

    this.html(`
      <div class="bee-palettes">
        <div class="bee-palettes-tabs" role="tablist" aria-label="${esc(t('PLG_SYSTEM_BEE_PALETTES', 'Palettes'))}">
          ${this.paletteIds().map((id) => `
            <button type="button" role="tab" class="bee-palette-tab" data-palette="${esc(id)}" aria-selected="${id === this.palette}">
              <span class="bee-palette-tab-dots">${DOTS.map((tk) => `<i style="background:${esc(this.color(tk, id))}"></i>`).join('')}</span>
              <span>${esc(this.paletteName(id))}</span>
              ${id === main ? `<small>${esc(t('PLG_SYSTEM_BEE_SITE', 'Site'))}</small>` : ''}
            </button>`).join('')}
          ${this.value.palettes.length < MAX_PALETTES ? `<button type="button" class="bee-btn bee-palette-add" data-new-palette aria-expanded="${this.creating}">+ ${esc(t('PLG_SYSTEM_BEE_NEW_PALETTE', 'New palette'))}</button>` : ''}
        </div>

        ${this.creating ? `
        <div class="bee-card bee-palette-new">
          <label><span class="bee-label">${esc(t('PLG_SYSTEM_BEE_PALETTE_NAME', 'Palette name'))}</span>
            <input type="text" class="bee-input" data-palette-name placeholder="Nature" maxlength="40" value="${esc(draft.name || '')}"></label>
          <label><span class="bee-label">${esc(t('PLG_SYSTEM_BEE_PALETTE_FROM', 'Start from'))}</span>
            <select class="bee-select" data-palette-base>
              ${BUILT_IN.map((id) => `<option value="${id}"${(draft.base || 'light') === id ? ' selected' : ''}>${esc(this.paletteName(id))}</option>`).join('')}
            </select></label>
          <div class="bee-palette-new-actions">
            <button type="button" class="bee-btn is-primary" data-create-palette>${esc(t('PLG_SYSTEM_BEE_CREATE', 'Create'))}</button>
            <button type="button" class="bee-btn" data-cancel-palette>${esc(t('JCANCEL', 'Cancel'))}</button>
          </div>
          ${this.paletteError ? `<p class="bee-color-add-error" role="alert">${esc(this.paletteError)}</p>` : ''}
        </div>` : ''}

        <div class="bee-colors-bar">
          <div class="bee-palette-meta">
            ${own ? `
              <input type="text" class="bee-input bee-palette-meta-name" data-rename value="${esc(own.name)}" maxlength="40" aria-label="${esc(t('PLG_SYSTEM_BEE_PALETTE_NAME', 'Palette name'))}">
              <span class="bee-palette-meta-info">${esc(t('PLG_SYSTEM_BEE_PALETTE_BASED_ON', 'Based on'))} ${esc(this.paletteName(own.base))} · <code>data-bee-palette="${esc(own.id)}"</code></span>`
    : `<span class="bee-palette-meta-info">${esc(this.palette === 'dark'
      ? t('PLG_SYSTEM_BEE_PALETTE_DARK_INFO', 'Used by dark mode.')
      : t('PLG_SYSTEM_BEE_PALETTE_LIGHT_INFO', 'Default palette of the template.'))}</span>`}
          </div>
          <label class="bee-palette-site"><span>${esc(t('PLG_SYSTEM_BEE_SITE_PALETTE', 'Site palette'))}</span>
            <select class="bee-select" data-main>${siteChoices.map((id) => `<option value="${esc(id)}"${id === main ? ' selected' : ''}>${esc(this.paletteName(id))}</option>`).join('')}</select>
          </label>
          <button type="button" class="bee-btn" data-reset>${esc(own
    ? `${t('PLG_SYSTEM_BEE_RESET_TO', 'Reset to')} ${this.paletteName(own.base)}`
    : t('PLG_SYSTEM_BEE_RESET', 'Reset to template colors'))}</button>
          ${own ? `<button type="button" class="bee-btn is-danger" data-delete-palette>${esc(t('PLG_SYSTEM_BEE_DELETE_PALETTE', 'Delete palette'))}</button>` : ''}
        </div>
      </div>

      <div class="bee-colors-grid">
        <div>
          ${group('brand', t('PLG_SYSTEM_BEE_GROUP_BRAND', 'Brand'))}
          ${group('base', t('PLG_SYSTEM_BEE_GROUP_BASE', 'Base'))}
          ${group('status', t('PLG_SYSTEM_BEE_GROUP_STATUS', 'Status'))}
          ${customGroup}
          <div class="bee-colors-roles">
            <h3 class="bee-field-title">${esc(t('PLG_SYSTEM_BEE_ROLES', 'Color roles'))}</h3>
            <p class="bee-field-desc">${esc(t('PLG_SYSTEM_BEE_ROLES_DESC', 'Each role uses a color of the palette, so it follows the palette in use.'))}</p>
            ${roles}
          </div>
        </div>
        <div class="bee-card bee-preview">
          <div class="bee-preview-label">${esc(t('PLG_SYSTEM_BEE_PREVIEW', 'Preview'))} · ${esc(this.paletteName(this.palette))}</div>
          <div class="bee-preview-page">
            <div class="bee-preview-header">Brand <small class="bee-preview-menu"><b>Home</b> · <span>Blog</span> · <span>Contact</span></small></div>
            <div class="bee-preview-body">
              <h5>Heading example</h5>
              <p>Body text with <a href="#" tabindex="-1">a link</a> inside a paragraph.</p>
              <p class="muted">Muted text, dates and captions.</p>
              <span class="btn">Button</span>
            </div>
            <div class="bee-preview-footer">© Footer</div>
          </div>
        </div>
      </div>`);

    this.updatePreview();
  }

  updatePreview() {
    const preview = this.querySelector('.bee-preview-page');
    if (!preview) return;

    Object.entries(this.roles()).forEach(([role, token]) => {
      const dot = this.querySelector(`[data-dot="${role}"]`);

      // Roles without a color ("Default", e.g. the menu): the element keeps the colors around it.
      if (!token) {
        preview.style.removeProperty(`--p-${role}`);
        if (dot) { dot.style.background = ''; dot.classList.add('is-default'); }
        return;
      }

      preview.style.setProperty(`--p-${role}`, this.color(token));
      if (dot) { dot.style.background = this.color(token); dot.classList.remove('is-default'); }
    });

    const dots = this.querySelector(`[data-palette="${this.palette}"] .bee-palette-tab-dots`);
    if (dots) DOTS.forEach((tk, i) => { if (dots.children[i]) dots.children[i].style.background = this.color(tk); });
  }

  // ------------------------------------------------------------------ events

  onInput(event) {
    const { target } = event;

    if (target.dataset.name) {
      this.rename(target.dataset.name, target.value);
    }
  }

  onChange(event) {
    const { target } = event;

    if (target === this.input) return;
    event.stopPropagation();

    if (target.matches('[data-name], [data-palette-name], [data-palette-base]')) return;

    if (target.matches('[data-rename]')) {
      const own = this.userPalette(this.palette);
      const name = target.value.trim();

      if (own && name) {
        own.name = name;
        this.save();
        this.announce();
        this.render();
      } else if (own) {
        target.value = own.name;
      }

      return;
    }

    if (target.matches('[data-main]')) {
      if (target.value === 'light') delete this.value.main;
      else this.value.main = target.value;
      this.save();
      this.render();
      return;
    }

    if (target.dataset.hex) {
      const token = target.dataset.hex;
      let hex = target.value.trim();
      if (!hex.startsWith('#')) hex = `#${hex}`;

      if (isHex(hex)) {
        this.setColor(token, hex);
        const picker = this.querySelector(`[data-color="${token}"]`);
        if (picker) picker.style.background = hex;
      } else {
        target.value = this.color(token);
      }

      this.updatePreview();
    }

    if (target.dataset.role) {
      const { role } = target.dataset;

      if (target.value === this.defaults.roles[role]) {
        delete this.value.roles[role];
      } else {
        this.value.roles[role] = target.value;
      }

      this.save();
      this.updatePreview();
    }
  }

  onClick(event) {
    const { target } = event;
    const tab = target.closest('[data-palette]');

    if (tab) {
      this.palette = tab.dataset.palette;
      this.render();
      return;
    }

    const swatch = target.closest('[data-color]');

    if (swatch) {
      const token = swatch.dataset.color;

      openPicker(swatch, {
        color: this.color(token),
        label: this.label(token),
        pick: (hex) => {
          this.setColor(token, hex);
          swatch.style.background = hex;
          const field = this.querySelector(`[data-hex="${token}"]`);
          if (field) field.value = hex;
          this.updatePreview();
        },
      });
      return;
    }

    const edit = target.closest('[data-edit-name]');

    if (edit) {
      // The swatch is a <label>: without this the click would open the color picker.
      event.preventDefault();
      const input = this.querySelector(`[data-name="${edit.dataset.editName}"]`);
      input.focus();
      input.select();
      return;
    }

    if (target.closest('[data-new-palette]')) {
      this.creating = !this.creating;
      this.paletteError = '';
      this.render();
      this.querySelector('[data-palette-name]')?.focus();
      return;
    }

    if (target.closest('[data-cancel-palette]')) {
      this.creating = false;
      this.paletteDraft = null;
      this.paletteError = '';
      this.render();
      return;
    }

    if (target.closest('[data-create-palette]')) {
      this.createPalette();
      return;
    }

    if (target.closest('[data-delete-palette]')) {
      this.deletePalette(this.palette);
      return;
    }

    if (target.closest('[data-reset]')) {
      this.resetPalette();
    }
  }

  // ------------------------------------------------------------------ actions

  createPalette() {
    const name = this.querySelector('[data-palette-name]').value.trim();
    const base = this.querySelector('[data-palette-base]').value;
    const id = slugify(name);
    this.paletteDraft = { name, base };

    if (!/^[a-z][a-z0-9-]*$/.test(id)) {
      this.paletteError = t('PLG_SYSTEM_BEE_COLOR_NAME_INVALID', 'Use a name starting with a letter, e.g. "orange" or "brand-2".');
    } else if (this.paletteIds().includes(id)) {
      this.paletteError = t('PLG_SYSTEM_BEE_PALETTE_NAME_TAKEN', 'A palette with this name already exists.');
    } else {
      this.paletteError = '';
      this.paletteDraft = null;
      this.creating = false;
      this.value.palettes.push({ id, name, base: BUILT_IN.includes(base) ? base : 'light' });
      this.value.schemes[id] = {};
      this.palette = id;
      this.save();
      this.announce();
    }

    this.render();
  }

  deletePalette(id) {
    const own = this.userPalette(id);
    if (!own) return;

    const message = t('PLG_SYSTEM_BEE_DELETE_PALETTE_CONFIRM', 'Delete the palette "%s"? Sections using it go back to the site palette.').replace('%s', own.name);

    // eslint-disable-next-line no-alert
    if (!window.confirm(message)) return;

    this.value.palettes = this.value.palettes.filter((p) => p.id !== id);
    delete this.value.schemes[id];
    if (this.value.main === id) delete this.value.main;
    this.palette = 'light';

    this.save();
    this.announce();
    this.render();
  }

  resetPalette() {
    const values = this.value.schemes[this.palette] || {};
    const changed = Object.keys(values).length + Object.keys(this.value.roles || {}).length;

    // eslint-disable-next-line no-alert
    if (changed && !window.confirm(t('PLG_SYSTEM_BEE_RESET_CONFIRM', 'Discard the colors of this palette and the color roles?'))) {
      return;
    }

    // Custom color names are kept.
    this.value.schemes[this.palette] = {};
    this.value.roles = {};
    this.save();
    this.render();
  }

  /** Display name of a custom color: saved on every keystroke, shown at once in the role selects. */
  rename(token, value) {
    const name = value.replace(/\s+/g, ' ').trim().slice(0, 24);

    if (name) this.value.names[token] = name;
    else delete this.value.names[token];

    this.save();
    this.querySelectorAll(`option[value="${token}"]`).forEach((option) => { option.textContent = this.label(token); });
    this.querySelectorAll(`[data-color="${token}"]`).forEach((el) => el.setAttribute('aria-label', this.label(token)));
    this.announce();
  }
}

customElements.define('bee-colors', BeeColors);
