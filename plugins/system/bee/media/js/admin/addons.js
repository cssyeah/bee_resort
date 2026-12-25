/**
 * Add-ons (Advanced Settings > Add-ons): a list of libraries loaded on every page.
 *
 *   Add-on name                 Status           [+ Add new]
 *   Swiper                      On   (switch)    Edit
 *   swiper/swiper-bundle.min.css · swiper/swiper-bundle.min.js
 *
 * "Add new" / "Edit" open a dialog: name, CSS files, JS files (one path per line; the files found in the
 * add-ons folders are offered under each box). Value: [{name, css, js, enabled, jquery}], css / js: paths, one per line.
 */
import { BeeElement, t, esc } from './base.js';

// One file per line.
const list = (value) => String(value || '').split(/[\r\n]+/).map((s) => s.trim()).filter(Boolean);

class BeeAddons extends BeeElement {
  setup() {
    // Saved by Joomla's subform (Bee 2.0 beta): {addons0: {...}, ...}
    if (!Array.isArray(this.value)) this.value = Object.values(this.value || {});

    this.value = this.value
      .filter((row) => row && typeof row === 'object')
      .map((row) => ({
        name: String(row.name || ''),
        css: String(row.css || ''),
        js: String(row.js || ''),
        enabled: ![false, 0, '0', 'false'].includes(row.enabled ?? true),
        jquery: [true, 1, '1', 'true'].includes(row.jquery),
      }));

    try {
      this.files = JSON.parse(this.dataset.files || '{}');
    } catch (e) {
      this.files = {};
    }

    this.addEventListener('click', (event) => {
      const add = event.target.closest('[data-add]');
      const edit = event.target.closest('[data-edit]');
      const remove = event.target.closest('[data-remove]');
      const toggle = event.target.closest('[data-toggle]');

      if (add) this.open(-1);
      if (edit) this.open(Number(edit.dataset.edit));

      if (remove) {
        const row = this.value[Number(remove.dataset.remove)];
        const ask = t('PLG_SYSTEM_BEE_ADDON_DELETE_CONFIRM', 'Delete the add-on "%s"?').replace('%s', row.name);
        if (!window.confirm(ask)) return;
        this.value.splice(Number(remove.dataset.remove), 1);
        this.commit();
      }

      // Updated in place (no re-render), so the switch animates.
      if (toggle) {
        const row = this.value[Number(toggle.dataset.toggle)];
        row.enabled = !row.enabled;
        toggle.setAttribute('aria-checked', String(row.enabled));
        toggle.previousElementSibling.textContent = row.enabled ? t('PLG_SYSTEM_BEE_ADDON_ON', 'On') : t('PLG_SYSTEM_BEE_ADDON_OFF', 'Off');
        toggle.closest('.bee-addons-row').classList.toggle('is-off', !row.enabled);
        this.save();
      }
    });
  }

  commit() {
    this.input.value = JSON.stringify(this.value);
    this.input.dispatchEvent(new Event('change', { bubbles: true }));
    this.render();
  }

  render() {
    const on = t('PLG_SYSTEM_BEE_ADDON_ON', 'On');
    const off = t('PLG_SYSTEM_BEE_ADDON_OFF', 'Off');

    const rows = this.value.map((row, i) => {
      const files = [...list(row.css), ...list(row.js)];

      return `<div class="bee-addons-row${row.enabled ? '' : ' is-off'}">
        <div class="bee-addons-name">
          <strong>${esc(row.name || t('PLG_SYSTEM_BEE_ADDON_UNTITLED', 'Untitled'))}</strong>
          ${files.length ? `<small>${files.map(esc).join(' · ')}${row.jquery ? ' · jQuery' : ''}</small>` : ''}
        </div>
        <div class="bee-addons-status">
          <span aria-hidden="true">${row.enabled ? on : off}</span>
          <button type="button" class="bee-addons-switch" role="switch" aria-checked="${row.enabled}" data-toggle="${i}"
            aria-label="${esc(row.name)}"></button>
        </div>
        <div class="bee-addons-actions">
          <button type="button" class="bee-addons-link" data-edit="${i}"><i class="bee-icon bee-icon-pen-to-square" aria-hidden="true"></i><span>${esc(t('PLG_SYSTEM_BEE_ADDON_EDIT', 'Edit'))}</span></button>
          <button type="button" class="bee-addons-link is-danger" data-remove="${i}"><i class="bee-icon bee-icon-trash-can" aria-hidden="true"></i><span>${esc(t('PLG_SYSTEM_BEE_ADDON_DELETE', 'Delete'))}</span></button>
        </div>
      </div>`;
    }).join('');

    this.html(`<div class="bee-addons">
      <div class="bee-addons-head">
        <span>${esc(t('PLG_SYSTEM_BEE_ADDON_NAME', 'Add-on name'))}</span>
        <span>${esc(t('PLG_SYSTEM_BEE_ADDON_STATUS', 'Status'))}</span>
        <button type="button" class="bee-btn" data-add><i class="bee-icon bee-icon-plus" aria-hidden="true"></i>${esc(t('PLG_SYSTEM_BEE_ADDON_ADD', 'Add new'))}</button>
      </div>
      ${rows || `<p class="bee-addons-empty">${esc(t('PLG_SYSTEM_BEE_ADDON_EMPTY', 'No add-ons yet.'))}</p>`}
    </div>`);
  }

  /**
   * The dialog, made once (outside the component, so its inputs are never part of the form).
   */
  dialog() {
    if (this.dlg) return this.dlg;

    const field = (key, label, hint) => `<label class="bee-addons-field">
        <span class="bee-label">${esc(label)}</span>
        <input type="text" class="bee-input" data-field="${key}" spellcheck="false" autocomplete="off" placeholder="${esc(hint)}">
      </label>`;

    // Files box: one path per line, then the files of the add-ons folders (a click adds one as a new line).
    const files = (key, label, hint) => {
      const found = this.files[key] || [];

      return `<div class="bee-addons-field">
        <label class="bee-label" for="bee-addons-${key}">${esc(label)}</label>
        <textarea class="bee-input bee-addons-files" id="bee-addons-${key}" data-field="${key}" rows="3"
          spellcheck="false" autocomplete="off" wrap="off" placeholder="${esc(hint)}"></textarea>
        ${found.length ? `<div class="bee-addons-found">
          <span>${esc(t('PLG_SYSTEM_BEE_ADDON_FOUND', 'In the add-ons folder:'))}</span>
          ${found.map((f) => `<button type="button" class="bee-addons-file" data-add-file="${key}" data-file="${esc(f)}">${esc(f)}</button>`).join('')}
        </div>` : ''}
      </div>`;
    };

    const dlg = document.createElement('dialog');
    dlg.className = 'bee-dialog bee-addons-dialog';
    dlg.setAttribute('aria-labelledby', 'bee-addons-title');
    dlg.innerHTML = `<form method="dialog" class="bee-addons-form" novalidate>
      <div class="bee-dialog-head">
        <h3 id="bee-addons-title" data-title></h3>
        <button type="button" class="bee-dialog-close" data-close aria-label="${esc(t('JCLOSE', 'Close'))}">&times;</button>
      </div>
      <div class="bee-dialog-body">
        ${field('name', t('PLG_SYSTEM_BEE_ADDON_NAME', 'Add-on name'), 'Swiper')}
        ${files('css', t('PLG_SYSTEM_BEE_ADDON_CSS', 'CSS files'), 'swiper/swiper-bundle.min.css\nswiper/theme.css')}
        ${files('js', t('PLG_SYSTEM_BEE_ADDON_JS', 'JS files'), 'swiper/swiper-bundle.min.js')}
        <label class="bee-addons-check">
          <input type="checkbox" data-field="jquery">
          <span><strong>${esc(t('PLG_SYSTEM_BEE_ADDON_JQUERY', 'Needs jQuery'))}</strong>
          <small>${esc(t('PLG_SYSTEM_BEE_ADDON_JQUERY_DESC', ''))}</small></span>
        </label>
        ${t('PLG_SYSTEM_BEE_ADDON_HINT', '') ? `<p class="bee-addons-hint">${t('PLG_SYSTEM_BEE_ADDON_HINT', '')}</p>` : ''}
        <p class="bee-dialog-error" data-error hidden></p>
      </div>
      <div class="bee-dialog-foot">
        <button type="button" class="bee-btn" data-close>${esc(t('JCANCEL', 'Cancel'))}</button>
        <button type="submit" class="bee-btn is-primary">${esc(t('PLG_SYSTEM_BEE_ADDON_SAVE', 'Save'))}</button>
      </div>
    </form>`;

    document.body.append(dlg);

    const input = (key) => dlg.querySelector(`[data-field="${key}"]`);

    dlg.addEventListener('click', (event) => {
      const pick = event.target.closest('[data-add-file]');

      if (pick) {
        const box = input(pick.dataset.addFile);
        const lines = list(box.value);
        if (!lines.includes(pick.dataset.file)) box.value = [...lines, pick.dataset.file].join('\n');
        box.focus();
        return;
      }

      if (event.target.closest('[data-close]') || event.target === dlg) dlg.close();
    });

    dlg.querySelector('form').addEventListener('submit', (event) => {
      event.preventDefault();

      const row = {
        name: input('name').value.trim(),
        css: list(input('css').value).join('\n'),
        js: list(input('js').value).join('\n'),
        enabled: this.index >= 0 ? this.value[this.index].enabled : true,
        jquery: input('jquery').checked,
      };
      const error = !row.name ? t('PLG_SYSTEM_BEE_ADDON_NEED_NAME', 'Enter a name.')
        : !row.css && !row.js ? t('PLG_SYSTEM_BEE_ADDON_NEED_FILE', 'Enter a CSS or a JS path.') : '';

      const box = dlg.querySelector('[data-error]');
      box.textContent = error;
      box.hidden = !error;

      if (error) {
        input(!row.name ? 'name' : 'css').focus();
        return;
      }

      if (this.index >= 0) this.value[this.index] = row;
      else this.value.push(row);

      dlg.close();
      this.commit();
    });

    this.dlg = dlg;

    return dlg;
  }

  open(index) {
    const dlg = this.dialog();
    const row = this.value[index] || { name: '', css: '', js: '' };

    this.index = index;
    dlg.querySelector('[data-title]').textContent = index >= 0
      ? t('PLG_SYSTEM_BEE_ADDON_EDIT_TITLE', 'Edit add-on')
      : t('PLG_SYSTEM_BEE_ADDON_NEW_TITLE', 'New add-on');
    dlg.querySelector('[data-error]').hidden = true;
    dlg.querySelector('[data-field="name"]').value = row.name || '';
    ['css', 'js'].forEach((key) => { dlg.querySelector(`[data-field="${key}"]`).value = list(row[key]).join('\n'); });
    dlg.querySelector('[data-field="jquery"]').checked = Boolean(row.jquery);

    dlg.showModal();
    dlg.querySelector('[data-field="name"]').focus();
  }
}

customElements.define('bee-addons', BeeAddons);
