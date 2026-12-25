/**
 * <bee-font> - Google font picker.
 *
 * Value: { family: "Inter", category: "sans-serif", weights: [400, 700] } or {} (no web font:
 * "System Font", or "Inherit" with data-inherit="Page" - the CSS then uses the Page font).
 * The font list (~80 KB) is fetched only when the picker is opened, and shared by all pickers.
 */
import {
  BeeElement, options, t, esc,
} from './base.js';

let fontsPromise = null;

export const loadFonts = () => {
  if (!fontsPromise) {
    fontsPromise = fetch(options().fonts).then((r) => r.json()).catch(() => []);
  }

  return fontsPromise;
};

const loadedPreviews = new Set();

// `text` limits the download to the glyphs needed (a few hundred bytes for a font name).
const previewFont = (family, weights, text = '') => {
  const key = `${family}:${weights.join(',')}:${text}`;
  if (!family || loadedPreviews.has(key)) return;
  loadedPreviews.add(key);

  const link = document.createElement('link');
  link.rel = 'stylesheet';
  link.href = `https://fonts.googleapis.com/css2?family=${encodeURIComponent(family).replace(/%20/g, '+')}:wght@${weights.join(';')}&display=swap${text ? `&text=${encodeURIComponent(text)}` : ''}`;
  document.head.append(link);
};

class BeeFont extends BeeElement {
  setup() {
    this.open = false;
    this.query = '';
    this.available = null;

    this.addEventListener('click', (event) => this.onClick(event));
    this.addEventListener('input', (event) => {
      if (event.target.matches('[data-search]')) {
        this.query = event.target.value;
        this.renderResults();
      }
    });
    this.addEventListener('change', (event) => {
      if (event.target.matches('[data-weight]')) {
        const weights = [...this.querySelectorAll('[data-weight]:checked')].map((el) => Number(el.value));
        this.value.weights = weights.length ? weights : [400];
        this.save();
        this.renderPreview();
      }

      if (event.target !== this.input) event.stopPropagation();
    });
  }

  render() {
    const { family, category } = this.value;
    const weights = this.value.weights || [];
    // Two modes: no web font ("System Font", or "Inherit" when the field has data-inherit: Headings, Menu)
    // or a Google font. An empty value is the first mode; the CSS then falls back.
    const inherit = this.dataset.inherit;
    const google = Boolean(family) || this.google === true;
    const emptyLabel = inherit ? t('PLG_SYSTEM_BEE_FONT_INHERIT', 'Inherit') : t('PLG_SYSTEM_BEE_FONT_SYSTEM', 'System Font');
    const emptyDesc = inherit
      ? t('PLG_SYSTEM_BEE_FONT_SAME_DESC', 'Uses the %s font, no extra download').replace('%s', inherit)
      : t('PLG_SYSTEM_BEE_FONT_NONE', 'The visitor\'s system font: no download, fastest');

    // Show the saved font in its own face without loading the full font.
    if (family) previewFont(family, [weights.includes(400) || !weights.length ? 400 : weights[0]], family);

    this.html(`
      <div class="bee-font-modes" role="radiogroup">
        <button type="button" class="bee-font-mode${google ? '' : ' is-active'}" role="radio" aria-checked="${!google}" data-mode="none">${esc(emptyLabel)}</button>
        <button type="button" class="bee-font-mode${google ? ' is-active' : ''}" role="radio" aria-checked="${google}" data-mode="google">${esc(t('PLG_SYSTEM_BEE_FONT_GOOGLE', 'Google Font'))}</button>
      </div>
      ${google ? `
      <div class="bee-card bee-font-current">
        <div>
          <div class="bee-font-name" style="${family ? `font-family:'${esc(family)}'` : ''}">${esc(family || t('PLG_SYSTEM_BEE_FONT_PICK', 'Pick a font'))}</div>
          <div class="bee-font-meta">${family ? `${esc(category || '')} · ${esc(weights.join(', '))}` : ''}</div>
        </div>
        <div>
          <button type="button" class="bee-btn is-primary" data-toggle aria-expanded="${this.open}">${esc(this.open ? t('PLG_SYSTEM_BEE_FONT_DONE', 'Done') : t('PLG_SYSTEM_BEE_FONT_CHANGE', 'Change'))}</button>
        </div>
      </div>` : `<p class="bee-font-hint">${esc(emptyDesc)}</p>`}
      ${google && this.open ? `
      <div class="bee-card bee-font-panel">
        <input type="search" class="bee-input" data-search value="${esc(this.query)}" placeholder="${esc(t('PLG_SYSTEM_BEE_FONT_SEARCH', 'Search 1900+ Google fonts'))}" style="width:100%">
        <ul class="bee-font-results" data-results><li class="bee-font-meta">${esc(t('PLG_SYSTEM_BEE_FONT_LOADING', 'Loading…'))}</li></ul>
        <div data-weights></div>
        <div class="bee-font-preview" data-preview></div>
      </div>` : ''}`);

    if (google && this.open) {
      this.querySelector('[data-search]').focus();
      loadFonts().then((fonts) => {
        this.fonts = fonts;
        const match = fonts.find((f) => f[0] === this.value.family);
        this.available = match ? match[2] : null;
        this.renderResults();
        this.renderWeights();
        this.renderPreview();
      });
    }
  }

  renderResults() {
    const list = this.querySelector('[data-results]');
    if (!list || !this.fonts) return;

    const q = this.query.trim().toLowerCase();
    const found = (q ? this.fonts.filter((f) => f[0].toLowerCase().includes(q)) : this.fonts).slice(0, 40);

    list.innerHTML = found.map(([family, category, weights]) => `
      <li><button type="button" data-pick="${esc(family)}">
        <span>${esc(family)}</span><small>${esc(category)} · ${weights.length} weights</small>
      </button></li>`).join('') || '<li class="bee-font-meta">—</li>';
  }

  renderWeights() {
    const box = this.querySelector('[data-weights]');
    if (!box || !this.available) {
      if (box) box.innerHTML = '';
      return;
    }

    const selected = this.value.weights || [];
    box.innerHTML = `
      <div class="bee-label" style="margin-top:.75rem">${esc(t('PLG_SYSTEM_BEE_FONT_WEIGHTS', 'Weights to load (fewer = faster)'))}</div>
      <div class="bee-font-weights">${this.available.map((w) => `
        <label><input type="checkbox" data-weight value="${w}"${selected.includes(w) ? ' checked' : ''}>${w}</label>`).join('')}
      </div>`;
  }

  renderPreview() {
    const box = this.querySelector('[data-preview]');
    if (!box) return;

    const { family } = this.value;
    const weights = this.value.weights || [400];

    if (!family) {
      box.textContent = '';
      return;
    }

    previewFont(family, weights);
    box.style.fontFamily = `'${family}', system-ui`;
    box.innerHTML = weights.map((w) => `<div style="font-weight:${w}">${w} — The quick brown fox jumps over the lazy dog</div>`).join('');
  }

  onClick(event) {
    if (event.target.closest('[data-toggle]')) {
      this.open = !this.open;
      this.render();
      return;
    }

    const mode = event.target.closest('[data-mode]');

    if (mode) {
      if (mode.dataset.mode === 'none') {
        this.google = false;
        this.open = false;
        if (this.value.family) {
          this.value = {};
          this.save();
        }
      } else if (!this.value.family) {
        // Google Font without a font yet: open the picker right away.
        this.google = true;
        this.open = true;
      }

      this.render();
      return;
    }

    const pick = event.target.closest('[data-pick]');

    if (pick && this.fonts) {
      const font = this.fonts.find((f) => f[0] === pick.dataset.pick);
      if (!font) return;

      const [family, category, weights] = font;
      const keep = (this.value.weights || []).filter((w) => weights.includes(w));
      const base = weights.includes(400) ? [400] : [weights[0]];

      // available: every weight of the font, for the Font weight list (weights.js) without the font list.
      this.value = { family, category, weights: keep.length ? keep : base, available: weights };
      this.available = weights;
      this.save();

      const current = this.querySelector('.bee-font-name');
      current.textContent = family;
      current.style.fontFamily = `'${family}'`;
      this.querySelector('.bee-font-meta').textContent = `${category} · ${this.value.weights.join(', ')}`;
      this.renderWeights();
      this.renderPreview();
    }
  }
}

customElements.define('bee-font', BeeFont);
