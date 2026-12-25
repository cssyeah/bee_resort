/**
 * <bee-sections> - wireframe of the layout selected in the layout field.
 *
 * A layout is a whole page (layouts/<name>.php, as in Bee 1) built from blocks (layouts/blocks/). Every section
 * of the page, in order: its name, its id and the file it comes from, then a frame of its module positions as
 * the front end places them (the Bootstrap rows / columns of the markup, read by Theme::layoutInfo()).
 *
 * The gear of a section opens its settings, in two tabs: Layout (padding top / bottom, container width, min height,
 * visibility, extra class) and Style (colors of the Colors tab, background image and how it is drawn).
 * Value: {"<section>": {bg, color, link, link_hover, pt, pb, width, height, hide, image, bg_size, bg_position,
 * bg_repeat, bg_attachment, class}}, keyed by the section name, so the
 * settings follow the section in every layout that has it (Css\Generator::sections(), Feature\Sections).
 */
import {
  BeeElement, options, t, esc, paletteTokens, colorLabel,
} from './base.js';

const KEYS = ['bg', 'color', 'link', 'link_hover', 'pt', 'pb', 'width', 'height', 'hide', 'image',
  'bg_size', 'bg_position', 'bg_repeat', 'bg_attachment', 'class'];

// The keys of each tab of the dialog (a dot on the tab when one of them is set).
const TABS = {
  layout: ['pt', 'pb', 'width', 'height', 'hide', 'class'],
  style: ['bg', 'color', 'link', 'link_hover', 'image', 'bg_size', 'bg_position', 'bg_repeat', 'bg_attachment'],
};

// Section settings that are a choice of classes (as Feature\Sections::CHOICES).
const CHOICES = {
  width: { fluid: 'section-fluid', flush: 'section-flush' },
  height: { 50: 'min-vh-50 section-center', 75: 'min-vh-75 section-center', 100: 'min-vh-100 section-center' },
  hide: { mobile: 'hide-mobile', desktop: 'hide-desktop' },
};

// How the background image is drawn, only with an image (as Feature\Sections::IMAGE_CHOICES); '' is the default
// of .has-bg-image: cover, center, no-repeat, scroll.
const IMAGE_CHOICES = {
  bg_size: { contain: 'bg-size-contain', auto: 'bg-size-auto' },
  bg_position: {
    top: 'bg-pos-top',
    bottom: 'bg-pos-bottom',
    left: 'bg-pos-left',
    right: 'bg-pos-right',
    'top-left': 'bg-pos-top-left',
    'top-right': 'bg-pos-top-right',
    'bottom-left': 'bg-pos-bottom-left',
    'bottom-right': 'bg-pos-bottom-right',
  },
  bg_repeat: { repeat: 'bg-repeat', 'repeat-x': 'bg-repeat-x', 'repeat-y': 'bg-repeat-y' },
  bg_attachment: { fixed: 'bg-fixed' },
};

// Background image: a path of the site or an http(s) URL (as Feature\Sections::image()).
const cleanImage = (value) => {
  const v = String(value || '').trim().replace(/#.*$/, '').replace(/ /g, '%20');
  return v && /^(https?:\/\/[a-z0-9.-]+(:\d+)?)?\/?[a-z0-9_./%~+@-]+$/i.test(v) && !v.includes('..') ? v : '';
};

// Class names only, one space apart (as Feature\Sections::clean()).
const cleanClass = (value) => [...new Set(String(value || '').trim().split(/\s+/)
  .filter((name) => /^-?[a-z_][a-z0-9_:/.-]*$/i.test(name)))].join(' ');

// Built-in elements shown next to positions ("@logo").
const BUILT_IN = { logo: 'Logo' };

const title = (id) => id.replace(/-/g, ' ').replace(/^./, (c) => c.toUpperCase());

class BeeSections extends BeeElement {
  setup() {
    this.layouts = options().layouts || {};
    this.layoutSelect = document.getElementById(this.dataset.layoutField);

    // Only the known keys of sections with a valid name (Bee 2.0 beta values had others).
    const value = this.value && typeof this.value === 'object' && !Array.isArray(this.value) ? this.value : {};
    this.value = {};
    Object.entries(value).forEach(([id, row]) => {
      if (!/^[a-z][a-z0-9_-]*$/i.test(id) || !row || typeof row !== 'object') return;
      const clean = Object.fromEntries(KEYS.filter((key) => row[key]).map((key) => [key, String(row[key])]));
      if (Object.keys(clean).length) this.value[id] = clean;
    });

    this.addEventListener('click', (event) => {
      const gear = event.target.closest('[data-configure]');
      if (gear) this.open(gear.dataset.configure);
    });

    if (this.layoutSelect) {
      this.layoutSelect.addEventListener('change', () => this.render());
    }

    // A layout file was saved in the layout dialog (layouts.js).
    document.addEventListener('bee:layouts', () => {
      this.layouts = options().layouts || {};
      this.render();
    });
  }

  layoutName() {
    const value = this.layoutSelect ? this.layoutSelect.value : '';
    return this.layouts[value] ? value : Object.keys(this.layouts)[0];
  }

  /** Position map: Bootstrap rows / columns, positions in front-end order. */
  static map(rows) {
    const block = (name) => {
      if (name.startsWith('@')) {
        const key = name.slice(1);
        return `<div class="bee-pos is-builtin">${esc(t(`PLG_SYSTEM_BEE_ELEMENT_${key.toUpperCase()}`, BUILT_IN[key] || key))}</div>`;
      }

      return `<div class="bee-pos${name === 'component' ? ' is-component' : ''}">${esc(name === 'component' ? t('PLG_SYSTEM_BEE_POS_COMPONENT', 'Component (page content)') : name)}</div>`;
    };

    return (rows || []).map((row) => `
      <div class="${esc(row.class)} g-2">${row.cols.map((col) => `
        <div class="${esc(col.class)}"><div class="bee-map-col">${col.positions.map(block).join('')}</div></div>`).join('')}
      </div>`).join('');
  }

  /** A section: its name and id, then its positions. */
  static frame(frame, settings = {}) {
    const set = frame.id && Object.keys(settings[frame.id] || {}).length;
    const gear = frame.id ? `<button type="button" class="bee-frame-gear${set ? ' is-set' : ''}" data-configure="${esc(frame.id)}"
        title="${esc(t('PLG_SYSTEM_BEE_SECTION_CONFIGURE', 'Configure the section %s').replace('%s', title(frame.id)))}"
        aria-label="${esc(t('PLG_SYSTEM_BEE_SECTION_CONFIGURE', 'Configure the section %s').replace('%s', title(frame.id)))}">
        <i class="bee-icon bee-icon-gear" aria-hidden="true"></i></button>` : '';

    return `
      <section class="bee-frame${frame.id ? '' : ' is-custom'}"${frame.id ? ` data-section="${esc(frame.id)}"` : ''}>
        <header class="bee-frame-head">
          <h4>${esc(frame.id ? title(frame.id) : t('PLG_SYSTEM_BEE_CUSTOM_MARKUP', 'Custom markup'))}</h4>
          ${frame.anchor ? `<code>#${esc(frame.anchor)}</code>` : ''}
          ${set ? `<span class="bee-chip is-custom">${esc(t('PLG_SYSTEM_BEE_SECTION_CUSTOMIZED', 'Customized'))}</span>` : ''}
          ${gear}
        </header>
        <div class="bee-map">${BeeSections.map(frame.rows)}</div>
      </section>`;
  }

  /**
   * The sections that come from one file (a block, or the layout file itself) in one bordered group, with the
   * file name and a single "Edit" button (file dialog, layouts.js); "Customized" when the file has a copy in
   * the template's custom folder.
   */
  static group(frames, layout, settings = {}) {
    const { block } = frames[0];
    const kind = block ? 'block' : 'layout';
    const name = block || layout;
    const file = block ? `blocks/${block}.php` : `${layout}.php`;
    const cfg = (window.Joomla && Joomla.getOptions('bee.layouts')) || null;
    const info = cfg ? (cfg.files || []).find((f) => f.kind === kind && f.name === name) : null;
    const badge = info && info.custom
      ? `<span class="bee-chip is-custom">${esc(info.original ? t('PLG_SYSTEM_BEE_FILE_CUSTOM', 'Customized') : t('PLG_SYSTEM_BEE_FILE_OWN', 'Your file'))}</span>`
      : '';
    const edit = cfg
      ? `<button type="button" class="bee-btn bee-file-group-edit" data-file-edit data-kind="${kind}" data-name="${esc(name)}"><i class="bee-icon bee-icon-pen" aria-hidden="true"></i>${esc(t('PLG_SYSTEM_BEE_FILE_EDIT', 'Edit file'))}</button>`
      : '';

    return `
      <div class="bee-file-group${block ? '' : ' is-layout'}">
        <header class="bee-file-group-head">
          <i class="bee-icon bee-icon-file-code" aria-hidden="true"></i>
          <code>layouts/${esc(file)}</code>
          ${badge}
          ${edit}
        </header>
        <div class="bee-file-group-body">${frames.map((frame) => BeeSections.frame(frame, settings)).join('')}</div>
      </div>`;
  }

  render() {
    const layout = this.layoutName();
    const data = this.layouts[layout] || {};
    const groups = [];

    // Consecutive sections of the same file go in one group.
    (data.frames || []).forEach((frame) => {
      const last = groups[groups.length - 1];
      if (last && (last[0].block || null) === (frame.block || null)) last.push(frame);
      else groups.push([frame]);
    });

    const html = groups.map((group) => BeeSections.group(group, layout, this.value)).join('');

    this.html(`
      <div class="bee-sections-head">
        <span>${esc(t('PLG_SYSTEM_BEE_SECTIONS_OF', 'Sections of the layout'))} <strong>${esc(data.title || layout || '')}</strong> <code>layouts/${esc(layout || '')}.php</code></span>
      </div>
      <div class="bee-wireframe">${html || `<p class="bee-field-desc">${esc(t('PLG_SYSTEM_BEE_LAYOUT_EMPTY', 'This layout places no section or position.'))}</p>`}</div>`);
  }

  /**
   * The settings dialog, made once (outside the component, so its inputs are never part of the form).
   */
  dialog() {
    if (this.dlg) return this.dlg;

    const label = (key, fallback) => esc(t(key, fallback));
    const colorField = (key, text, fallback) => `<label class="bee-section-dlg-field">
        <span class="bee-label">${label(text, fallback)}</span>
        <span class="bee-section-dlg-color"><i data-swatch="${key}"></i><select class="bee-select" data-field="${key}"></select></span>
      </label>`;
    const spaceField = (key, text, fallback) => `<label class="bee-section-dlg-field">
        <span class="bee-label">${label(text, fallback)}</span>
        <select class="bee-select" data-field="${key}"></select>
      </label>`;

    const choiceField = (key, text, fallback, choices) => `<label class="bee-section-dlg-field">
        <span class="bee-label">${label(text, fallback)}</span>
        <select class="bee-select" data-field="${key}">${choices.map(([value, k, f]) => `<option value="${value}">${k ? label(k, f) : esc(f)}</option>`).join('')}</select>
      </label>`;

    const dlg = document.createElement('dialog');
    dlg.className = 'bee-dialog bee-section-dlg';
    dlg.setAttribute('aria-labelledby', 'bee-section-dlg-title');
    const tab = (id, key, fallback, icon) => `<button type="button" role="tab" class="bee-section-dlg-tab" id="bee-section-tab-${id}"
        data-tab="${id}" aria-controls="bee-section-panel-${id}" aria-selected="false" tabindex="-1">
        <i class="${icon}" aria-hidden="true"></i>${label(key, fallback)}<span class="bee-section-dlg-dot" hidden></span>
      </button>`;

    dlg.innerHTML = `<form method="dialog" novalidate>
      <div class="bee-dialog-head">
        <h3 id="bee-section-dlg-title" data-title></h3>
        <button type="button" class="bee-dialog-close" data-close aria-label="${label('JCLOSE', 'Close')}">&times;</button>
      </div>
      <div class="bee-section-dlg-tabs" role="tablist">
        ${tab('layout', 'PLG_SYSTEM_BEE_SECTION_TAB_LAYOUT', 'Layout', 'bee-icon bee-icon-table-layout')}
        ${tab('style', 'PLG_SYSTEM_BEE_SECTION_TAB_STYLE', 'Style', 'bee-icon bee-icon-palette')}
      </div>
      <div class="bee-dialog-body">
        <div class="bee-section-dlg-panel" role="tabpanel" id="bee-section-panel-layout" aria-labelledby="bee-section-tab-layout" data-panel="layout">
          <fieldset class="bee-section-dlg-group">
            <legend>${label('PLG_SYSTEM_BEE_SECTION_SPACING', 'Spacing')}</legend>
            <div class="bee-section-dlg-grid">
              ${spaceField('pt', 'PLG_SYSTEM_BEE_SECTION_PT', 'Padding top')}
              ${spaceField('pb', 'PLG_SYSTEM_BEE_SECTION_PB', 'Padding bottom')}
            </div>
          </fieldset>
          <fieldset class="bee-section-dlg-group">
            <legend>${label('PLG_SYSTEM_BEE_SECTION_BOX', 'Width, height & visibility')}</legend>
            <div class="bee-section-dlg-grid">
              ${choiceField('width', 'PLG_SYSTEM_BEE_SECTION_WIDTH', 'Container width', [
                ['', 'PLG_SYSTEM_BEE_SECTION_WIDTH_DEFAULT', 'Default (from the layout)'],
                ['fluid', 'PLG_SYSTEM_BEE_SECTION_WIDTH_FLUID', 'Full width, with gutters'],
                ['flush', 'PLG_SYSTEM_BEE_SECTION_WIDTH_FLUSH', 'Edge to edge, no gutters'],
              ])}
              ${choiceField('height', 'PLG_SYSTEM_BEE_SECTION_HEIGHT', 'Min height', [
                ['', 'PLG_SYSTEM_BEE_SECTION_HEIGHT_AUTO', 'Auto (content)'],
                ['50', '', '50% of the screen'],
                ['75', '', '75% of the screen'],
                ['100', 'PLG_SYSTEM_BEE_SECTION_HEIGHT_FULL', 'Full screen'],
              ])}
              ${choiceField('hide', 'PLG_SYSTEM_BEE_SECTION_HIDE', 'Visibility', [
                ['', 'PLG_SYSTEM_BEE_SECTION_HIDE_NONE', 'All devices'],
                ['mobile', 'PLG_SYSTEM_BEE_SECTION_HIDE_MOBILE', 'Hidden on mobile & tablet'],
                ['desktop', 'PLG_SYSTEM_BEE_SECTION_HIDE_DESKTOP', 'Hidden on desktop'],
              ])}
            </div>
            <p class="bee-section-dlg-hint">${label('PLG_SYSTEM_BEE_SECTION_LAYOUT_HINT', '')}</p>
          </fieldset>
          <fieldset class="bee-section-dlg-group">
            <legend>${label('PLG_SYSTEM_BEE_SECTION_CLASS', 'Extra class')}</legend>
            <input type="text" class="bee-input" data-field="class" spellcheck="false" autocomplete="off" placeholder="my-section shadow-sm"
              aria-label="${label('PLG_SYSTEM_BEE_SECTION_CLASS', 'Extra class')}">
            <p class="bee-section-dlg-hint">${label('PLG_SYSTEM_BEE_SECTION_CLASS_HINT', '')}</p>
          </fieldset>
        </div>
        <div class="bee-section-dlg-panel" role="tabpanel" id="bee-section-panel-style" aria-labelledby="bee-section-tab-style" data-panel="style" hidden>
          <fieldset class="bee-section-dlg-group">
            <legend>${label('PLG_SYSTEM_BEE_SECTION_COLORS', 'Colors')}</legend>
            <div class="bee-section-dlg-grid">
              ${colorField('bg', 'PLG_SYSTEM_BEE_SECTION_BG', 'Background')}
              ${colorField('color', 'PLG_SYSTEM_BEE_SECTION_COLOR', 'Text color')}
              ${colorField('link', 'PLG_SYSTEM_BEE_SECTION_LINK', 'Link color')}
              ${colorField('link_hover', 'PLG_SYSTEM_BEE_SECTION_LINK_HOVER', 'Link hover color')}
            </div>
            <p class="bee-section-dlg-hint">${label('PLG_SYSTEM_BEE_SECTION_COLORS_HINT', '')}</p>
          </fieldset>
          <fieldset class="bee-section-dlg-group">
            <legend>${label('PLG_SYSTEM_BEE_SECTION_IMAGE', 'Background image')}</legend>
            <input type="text" class="bee-input" data-field="image" spellcheck="false" autocomplete="off" placeholder="images/hero.jpg"
              aria-label="${label('PLG_SYSTEM_BEE_SECTION_IMAGE', 'Background image')}">
            <div class="bee-section-dlg-grid" data-image-options>
              ${choiceField('bg_size', 'PLG_SYSTEM_BEE_SECTION_BG_SIZE', 'Size', [
                ['', 'PLG_SYSTEM_BEE_SECTION_BG_SIZE_COVER', 'Cover (fill the section)'],
                ['contain', 'PLG_SYSTEM_BEE_SECTION_BG_SIZE_CONTAIN', 'Contain (whole image)'],
                ['auto', 'PLG_SYSTEM_BEE_SECTION_BG_SIZE_AUTO', 'Original size'],
              ])}
              ${choiceField('bg_position', 'PLG_SYSTEM_BEE_SECTION_BG_POSITION', 'Position', [
                ['', 'PLG_SYSTEM_BEE_SECTION_BG_POS_CENTER', 'Center'],
                ['top', 'PLG_SYSTEM_BEE_SECTION_BG_POS_TOP', 'Top'],
                ['bottom', 'PLG_SYSTEM_BEE_SECTION_BG_POS_BOTTOM', 'Bottom'],
                ['left', 'PLG_SYSTEM_BEE_SECTION_BG_POS_LEFT', 'Left'],
                ['right', 'PLG_SYSTEM_BEE_SECTION_BG_POS_RIGHT', 'Right'],
                ['top-left', 'PLG_SYSTEM_BEE_SECTION_BG_POS_TOP_LEFT', 'Top left'],
                ['top-right', 'PLG_SYSTEM_BEE_SECTION_BG_POS_TOP_RIGHT', 'Top right'],
                ['bottom-left', 'PLG_SYSTEM_BEE_SECTION_BG_POS_BOTTOM_LEFT', 'Bottom left'],
                ['bottom-right', 'PLG_SYSTEM_BEE_SECTION_BG_POS_BOTTOM_RIGHT', 'Bottom right'],
              ])}
              ${choiceField('bg_repeat', 'PLG_SYSTEM_BEE_SECTION_BG_REPEAT', 'Repeat', [
                ['', 'PLG_SYSTEM_BEE_SECTION_BG_REPEAT_NO', 'No repeat'],
                ['repeat', 'PLG_SYSTEM_BEE_SECTION_BG_REPEAT_ALL', 'Repeat (tiles)'],
                ['repeat-x', 'PLG_SYSTEM_BEE_SECTION_BG_REPEAT_X', 'Repeat horizontally'],
                ['repeat-y', 'PLG_SYSTEM_BEE_SECTION_BG_REPEAT_Y', 'Repeat vertically'],
              ])}
              ${choiceField('bg_attachment', 'PLG_SYSTEM_BEE_SECTION_BG_ATTACHMENT', 'Attachment', [
                ['', 'PLG_SYSTEM_BEE_SECTION_BG_SCROLL', 'Scrolls with the page'],
                ['fixed', 'PLG_SYSTEM_BEE_SECTION_BG_FIXED', 'Fixed (parallax)'],
              ])}
            </div>
            <p class="bee-section-dlg-hint">${label('PLG_SYSTEM_BEE_SECTION_IMAGE_HINT', '')}</p>
          </fieldset>
        </div>
      </div>
      <div class="bee-section-dlg-result">
        <span class="bee-label">${label('PLG_SYSTEM_BEE_SECTION_RESULT', 'Classes added to the section')}</span>
        <code data-result></code>
      </div>
      <div class="bee-dialog-foot">
        <button type="button" class="bee-btn" data-reset>${label('PLG_SYSTEM_BEE_SECTION_RESET', 'Reset')}</button>
        <span class="bee-dialog-spacer"></span>
        <button type="button" class="bee-btn" data-close>${label('JCANCEL', 'Cancel')}</button>
        <button type="submit" class="bee-btn is-primary">${label('PLG_SYSTEM_BEE_SECTION_SAVE', 'Save')}</button>
      </div>
    </form>`;

    this.mediaField(dlg);
    document.body.append(dlg);
    this.plainMedia(dlg);

    dlg.addEventListener('click', (event) => {
      if (event.target.closest('[data-close]') || event.target === dlg) dlg.close();
      if (event.target.closest('[data-reset]')) this.fill({});
      const tabButton = event.target.closest('[data-tab]');
      if (tabButton) this.showTab(tabButton.dataset.tab);
    });

    // Tabs: arrow keys / Home / End move between them (WAI-ARIA tabs pattern).
    dlg.querySelector('[role="tablist"]').addEventListener('keydown', (event) => {
      const ids = Object.keys(TABS);
      const at = ids.indexOf(this.tab);
      const to = { ArrowRight: at + 1, ArrowLeft: at - 1, Home: 0, End: ids.length - 1 }[event.key];
      if (to === undefined) return;
      event.preventDefault();
      this.showTab(ids[(to + ids.length) % ids.length]);
      dlg.querySelector(`[data-tab="${this.tab}"]`).focus();
    });

    dlg.addEventListener('change', (event) => {
      if (event.target.matches('select[data-field]')) this.swatches();
      this.preview();
    });

    dlg.addEventListener('input', () => this.preview());

    dlg.querySelector('form').addEventListener('submit', (event) => {
      event.preventDefault();

      const row = this.row();

      if (Object.keys(row).length) this.value[this.section] = row;
      else delete this.value[this.section];

      dlg.close();
      this.save();
      this.render();
    });

    this.dlg = dlg;

    return dlg;
  }

  /**
   * Background image: Joomla's media field (Select / clear, preview, the media manager in a dialog) when the
   * page has it (BeeSectionsField: <template id="<input id>-media">), else the text input stays. Its input is
   * the data-field; its name is removed (the dialog is outside the form anyway).
   */
  mediaField(dlg) {
    const tmpl = this.input && document.getElementById(`${this.input.id}-media`);
    const media = tmpl && tmpl.content.querySelector('joomla-field-media');
    const input = media && media.querySelector('.field-media-input');
    if (!input) return;

    const text = dlg.querySelector('[data-field="image"]');
    input.removeAttribute('name');
    input.id = 'bee-section-image';
    input.dataset.field = 'image';
    input.setAttribute('aria-label', text.getAttribute('aria-label'));
    input.placeholder = text.placeholder;
    input.spellcheck = false;
    input.autocomplete = 'off';
    text.replaceWith(document.importNode(tmpl.content, true));
  }

  /**
   * The media field shows the plain path (images/hero.jpg), without Joomla's "#joomlaImage://...?width=&height="
   * suffix: removed when an image is picked; and its check of a typed path (which adds the suffix back
   * once the image is loaded) is turned off. Called once the dialog is in the page (the field is set up).
   */
  plainMedia(dlg) {
    const media = dlg.querySelector('joomla-field-media');
    const input = dlg.querySelector('[data-field="image"]');
    if (!media || !input) return;

    const strip = () => {
      const plain = input.value.replace(/#.*$/, '');
      if (plain !== input.value) input.value = plain;
      media.validatedUrl = plain;
    };

    customElements.whenDefined('joomla-field-media').then(() => {
      if (typeof media.validateValue === 'function') input.removeEventListener('change', media.validateValue);
    });

    // Picked in the media manager: the element's own change event (bubbles), after the input's.
    media.addEventListener('change', (event) => { if (event.target === media) strip(); });
    input.addEventListener('change', strip);
  }

  /** Sets the background image, also in the media field (its preview and clear button). */
  setImage(value) {
    const input = this.field('image');
    input.value = value;
    const media = input.closest('joomla-field-media');
    if (media && typeof media.updatePreview === 'function') {
      media.validatedUrl = value;
      media.updatePreview();
    }
  }

  /** The settings of the dialog (the background image options only with an image). */
  row() {
    const row = {};
    const image = cleanImage(this.field('image').value);
    KEYS.forEach((key) => {
      if (key in IMAGE_CHOICES && !image) return;
      const raw = this.field(key).value;
      const value = key === 'class' ? cleanClass(raw) : (key === 'image' ? image : raw);
      if (value) row[key] = value;
    });
    return row;
  }

  /** Shows one tab of the dialog; the last one shown is shown again at the next opening. */
  showTab(id) {
    this.tab = id in TABS ? id : 'layout';
    this.dlg.querySelectorAll('[data-tab]').forEach((button) => {
      const on = button.dataset.tab === this.tab;
      button.setAttribute('aria-selected', String(on));
      button.tabIndex = on ? 0 : -1;
    });
    this.dlg.querySelectorAll('[data-panel]').forEach((panel) => { panel.hidden = panel.dataset.panel !== this.tab; });
    this.dlg.querySelector('.bee-dialog-body').scrollTop = 0;
  }

  /**
   * The classes the section gets (as Feature\Sections::rowClasses()): a background without a text color
   * takes its "on-" pair, links the text color.
   */
  static classes(row) {
    const tokens = paletteTokens();
    const { bg = '' } = row;
    let { color = '', link = '', link_hover: hover = '' } = row;

    if (bg && !color && tokens.includes(`on-${bg}`)) color = `on-${bg}`;
    if (bg && !link) link = color;
    if (link && !hover) hover = link;

    return cleanClass([
      bg && `bg-${bg}`, color && `text-${color}`, link && `link-color-${link}`, hover && `link-hover-${hover}`,
      row.pt && `pt-${row.pt}`, row.pb && `pb-${row.pb}`,
      ...Object.keys(CHOICES).map((key) => CHOICES[key][row[key]] || ''),
      ...(cleanImage(row.image) ? ['has-bg-image', ...Object.keys(IMAGE_CHOICES).map((key) => IMAGE_CHOICES[key][row[key]] || '')] : []),
      row.class,
    ].filter(Boolean).join(' '));
  }

  /** Classes of the section, a dot on the tabs that have a setting, image options usable with an image only. */
  preview() {
    const row = this.row();
    const classes = BeeSections.classes(row);
    this.dlg.querySelector('[data-result]').textContent = classes || '—';

    Object.entries(TABS).forEach(([id, keys]) => {
      this.dlg.querySelector(`[data-tab="${id}"] .bee-section-dlg-dot`).hidden = !keys.some((key) => row[key]);
    });

    const noImage = !row.image;
    Object.keys(IMAGE_CHOICES).forEach((key) => { this.field(key).disabled = noImage; });
    this.dlg.querySelector('[data-image-options]').classList.toggle('is-disabled', noImage);
  }

  field(key) {
    return this.dlg.querySelector(`[data-field="${key}"]`);
  }

  /** Colors of the Colors tab (its unsaved changes too), for the swatches. */
  static hex(token) {
    const colors = document.querySelector('bee-colors');
    if (token && colors && typeof colors.color === 'function') {
      try {
        return colors.color(token) || '';
      } catch (e) {
        return '';
      }
    }
    return '';
  }

  swatches() {
    ['bg', 'color', 'link', 'link_hover'].forEach((key) => {
      const hex = BeeSections.hex(this.field(key).value);
      const dot = this.dlg.querySelector(`[data-swatch="${key}"]`);
      dot.style.background = hex || '';
      dot.classList.toggle('is-empty', !hex);
    });
  }

  fill(row) {
    const def = esc(t('PLG_SYSTEM_BEE_DEFAULT', 'Default'));
    const tokens = paletteTokens();
    const space = options().space || {};
    const spaceOptions = (prefix) => [
      `<option value="">${esc(t('PLG_SYSTEM_BEE_SECTION_PADDING_DEFAULT', 'Default (from the layout)'))}</option>`,
      ...Object.entries(space).map(([name, px]) => `<option value="${esc(name)}">${esc(Number(px) === 0
        ? t('PLG_SYSTEM_BEE_SECTION_NO_PADDING', 'No padding')
        : `${prefix}-${name} (${px}px)`)}</option>`),
    ].join('');

    // The "on-" pair of a custom slot has no swatch in the Colors tab (a contrast color made by the CSS
    // generator): not offered here. A background custom-N still gets it as text color (classes()), and a
    // section saved with it keeps it.
    const onCustom = new Set((options().custom || []).map((name) => `on-${name}`));

    ['bg', 'color', 'link', 'link_hover'].forEach((key) => {
      const select = this.field(key);
      const shown = tokens.filter((token) => !onCustom.has(token) || token === row[key]);
      select.innerHTML = `<option value="">${def}</option>${shown.map((token) => `<option value="${esc(token)}">${esc(colorLabel(token))}</option>`).join('')}`;
      select.value = tokens.includes(row[key]) ? row[key] : '';
    });

    this.field('pt').innerHTML = spaceOptions('pt');
    this.field('pb').innerHTML = spaceOptions('pb');
    this.field('pt').value = row.pt in space ? row.pt : '';
    this.field('pb').value = row.pb in space ? row.pb : '';
    Object.keys(CHOICES).forEach((key) => { this.field(key).value = row[key] in CHOICES[key] ? row[key] : ''; });
    Object.keys(IMAGE_CHOICES).forEach((key) => { this.field(key).value = row[key] in IMAGE_CHOICES[key] ? row[key] : ''; });
    this.setImage(row.image || '');
    this.field('class').value = row.class || '';
    this.swatches();
    this.preview();
  }

  open(section) {
    const dlg = this.dialog();

    this.section = section;
    dlg.querySelector('[data-title]').textContent = t('PLG_SYSTEM_BEE_SECTION_TITLE', 'Section: %s').replace('%s', title(section));
    this.fill(this.value[section] || {});
    this.showTab(this.tab || 'layout');
    dlg.showModal();
    dlg.querySelector(`[data-tab="${this.tab}"]`).focus();
  }
}

customElements.define('bee-sections', BeeSections);
