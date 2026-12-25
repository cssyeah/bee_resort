/**
 * Font weight lists that follow their font.
 *
 * A <bee-font data-weight-field="fw_base"> keeps the select "fw_base" to the weights its font has:
 * - Google font: the weights of that font (saved as "available", else read from the font list),
 * - empty + data-inherit-field="font_body": the weights of that other font (Headings, Menu => Page),
 * - system font: 100 to 900.
 * A saved weight the font does not have stays selected, marked "not in this font".
 * The generator loads the chosen weight with the font, so no weight checkbox is needed for it.
 */
import { t, esc } from './base.js';
import { loadFonts } from './font.js';

const ALL = [100, 200, 300, 400, 500, 600, 700, 800, 900];

const valueOf = (picker) => {
  try {
    return JSON.parse(picker.querySelector('input[type="hidden"]').value || '{}') || {};
  } catch (e) {
    return {};
  }
};

const pickerOf = (name) => document.querySelector(`bee-font input[name="jform[params][${name}]"]`)?.closest('bee-font');

const weightsOf = async (picker, depth = 0) => {
  const { family, available, weights } = valueOf(picker);

  if (family) {
    if (Array.isArray(available) && available.length) return available.map(Number);
    const font = (await loadFonts()).find((f) => f[0] === family);
    return font ? font[2].map(Number) : (weights || [400]).map(Number);
  }

  const parent = picker.dataset.inheritField && pickerOf(picker.dataset.inheritField);

  return parent && depth < 3 ? weightsOf(parent, depth + 1) : ALL;
};

const sync = async (picker) => {
  const select = document.querySelector(`select[name="jform[params][${picker.dataset.weightField}]"]`);
  if (!select) return;

  const weights = await weightsOf(picker);
  const current = select.value;
  const label = select.dataset.beeDefault || select.querySelector('option[value=""]')?.textContent || 'Default';
  select.dataset.beeDefault = label;

  const options = [`<option value="">${esc(label)}</option>`, ...weights.map((w) => `<option value="${w}">${w}</option>`)];
  const missing = current !== '' && !weights.includes(Number(current));

  if (missing) {
    options.push(`<option value="${esc(current)}">${esc(current)} – ${esc(t('PLG_SYSTEM_BEE_WEIGHT_MISSING', 'not in this font'))}</option>`);
  }

  select.innerHTML = options.join('');
  select.value = current;
  select.classList.toggle('bee-is-missing', missing);
};

const syncAll = () => document.querySelectorAll('bee-font[data-weight-field]').forEach(sync);

// A font changed (picker saves its hidden input): every list may depend on it (inherit).
document.addEventListener('change', (event) => {
  if (event.target.matches('bee-font > input[type="hidden"]')) syncAll();
  if (event.target.matches('select[name^="jform[params][fw_"]')) event.target.classList.remove('bee-is-missing');
});

customElements.whenDefined('bee-font').then(() => {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', syncAll);
  } else {
    syncAll();
  }
});
