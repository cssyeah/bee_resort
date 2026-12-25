/**
 * Layouts tab: one dialog with a CodeMirror editor for every file users can edit, as in Bee 1:
 * layouts (layouts/<name>.php), blocks (layouts/blocks/) and sublayouts (layouts/sublayouts/).
 * See BeeLayoutField, LayoutFiles.
 *
 * What is saved goes to templates/<template>/custom/<same path>: a template update never overwrites it.
 * "Reset to original" deletes that copy. After a save the file lists, layout selects and the wireframe are
 * refreshed in place, so the style form keeps its unsaved changes.
 *
 * Opened by "Edit layout" / "New layout" and by the file buttons of the wireframe ([data-file-edit]).
 */
import { t, esc } from './base.js';

const config = () => (window.Joomla && Joomla.getOptions('bee.layouts')) || null;

const editor = (id) => (window.Joomla && Joomla.editors && Joomla.editors.instances[id]) || null;

const KINDS = {
  layout: { group: ['PLG_SYSTEM_BEE_FILE_LAYOUTS', 'Layouts'], dir: 'layouts/' },
  block: { group: ['PLG_SYSTEM_BEE_FILE_BLOCKS', 'Blocks'], dir: 'layouts/blocks/' },
  sublayout: { group: ['PLG_SYSTEM_BEE_FILE_SUBLAYOUTS', 'Sublayouts'], dir: 'layouts/sublayouts/' },
};

const NAMES = {
  layout: /^[a-z][a-z0-9-]{0,40}$/,
  block: /^[a-z][a-z0-9-]{0,40}(\/[a-z][a-z0-9-]{0,40})?$/,
  sublayout: /^[a-z][a-z0-9-]{0,40}$/,
};

const request = async (params, body = null) => {
  const { url, token, template } = config();
  const query = new URLSearchParams({ template, ...params, [token]: 1 });
  const response = await fetch(`${url}&${query}`, body ? { method: 'POST', body } : {});
  let json = null;

  try {
    json = await response.json();
  } catch (e) {
    throw new Error(`${response.status} ${response.statusText}`);
  }

  if (!json.success) throw new Error(json.message || `${response.status}`);

  return (json.data || [])[0] || {};
};

class FileDialog {
  constructor(dialog, cfg) {
    this.dialog = dialog;
    this.cfg = cfg;
    this.select = document.getElementById(cfg.field);
    this.picker = dialog.querySelector('[data-file]');
    this.kind = 'layout';
    this.name = '';
    this.state = {};
    this.creating = false;

    dialog.addEventListener('click', (event) => {
      if (event.target.closest('[data-close]')) this.close();
      if (event.target.closest('[data-save]')) this.save();
      if (event.target.closest('[data-save-close]')) this.save(true);
      if (event.target.closest('[data-duplicate]')) this.duplicate();
      if (event.target.closest('[data-reset]')) this.reset();
    });

    // Esc closes the dialog (native); the editor content stays out of the style form.
    dialog.addEventListener('cancel', () => this.error(''));

    this.picker.addEventListener('change', () => {
      const [kind, name] = this.picker.value.split(':');
      this.load(kind, name);
    });

    dialog.querySelector('[data-name]').addEventListener('input', (event) => {
      const allowed = this.kind === 'block' ? /[^a-z0-9/-]/g : /[^a-z0-9-]/g;
      event.target.value = event.target.value.toLowerCase().replace(allowed, '-').replace(/-{2,}/g, '-').replace(/\/{2,}/g, '/');
      this.path();
    });

    this.fillPicker();
  }

  files() {
    return this.cfg.files || [];
  }

  file(kind, name) {
    return this.files().find((f) => f.kind === kind && f.name === name) || null;
  }

  /** File picker: layouts, blocks, sublayouts; "•" marks a file changed or made by the user. */
  fillPicker() {
    this.picker.innerHTML = Object.entries(KINDS).map(([kind, info]) => {
      const options = this.files().filter((f) => f.kind === kind).map((f) => {
        const label = kind === 'layout' ? `${f.title} (${f.name}.php)` : `${f.name}.php`;
        return `<option value="${esc(`${kind}:${f.name}`)}">${esc(label + (f.custom ? ' •' : ''))}</option>`;
      }).join('');

      return options ? `<optgroup label="${esc(t(...info.group))}">${options}</optgroup>` : '';
    }).join('');

    if (this.name) this.picker.value = `${this.kind}:${this.name}`;
  }

  newName() {
    return this.dialog.querySelector('[data-name]').value.replace(/^[-/]+|[-/]+$/g, '');
  }

  /** Where Save writes: always the custom folder of the template. */
  path() {
    const name = this.creating ? (this.newName() || '…') : this.name;
    this.dialog.querySelector('[data-path]').innerHTML = `<code>templates/${esc(this.cfg.template)}/custom/${esc(KINDS[this.kind].dir + name)}.php</code>`;
  }

  error(message) {
    const box = this.dialog.querySelector('[data-error]');
    box.textContent = message;
    box.hidden = !message;
  }

  busy(on) {
    this.dialog.querySelectorAll('[data-save], [data-save-close], [data-reset], [data-duplicate], [data-file]').forEach((el) => { el.disabled = on; });
    this.dialog.classList.toggle('is-busy', on);
  }

  setSource(source) {
    const ed = editor(this.cfg.editor);
    if (ed) ed.setValue(source);
    else document.getElementById(this.cfg.editor).value = source;
  }

  getSource() {
    const ed = editor(this.cfg.editor);
    return ed ? ed.getValue() : document.getElementById(this.cfg.editor).value;
  }

  /** Title, badge, name row and the Reset / Delete button for the current state. */
  chrome() {
    const badge = this.dialog.querySelector('[data-badge]');
    const reset = this.dialog.querySelector('[data-reset]');
    const duplicate = this.dialog.querySelector('[data-duplicate]');
    const { custom, original } = this.state;

    this.dialog.querySelector('[data-title]').textContent = this.creating
      ? `${t('PLG_SYSTEM_BEE_FILE_NEW', 'New file')}: ${t(...KINDS[this.kind].group)}`
      : t('PLG_SYSTEM_BEE_FILE_EDIT', 'Edit file');

    this.dialog.querySelector('[data-name-row]').hidden = !this.creating;
    this.dialog.querySelector('[data-prefix]').textContent = KINDS[this.kind].dir;
    this.picker.hidden = this.creating;
    if (duplicate) duplicate.hidden = this.creating;

    badge.hidden = this.creating;
    badge.className = `bee-chip${custom ? ' is-custom' : ''}`;
    badge.textContent = custom && original
      ? t('PLG_SYSTEM_BEE_FILE_CUSTOM', 'Customized')
      : (custom ? t('PLG_SYSTEM_BEE_FILE_OWN', 'Your file') : t('PLG_SYSTEM_BEE_FILE_ORIGINAL', 'Template file'));

    reset.hidden = this.creating || !custom || (!original && !this.cfg.delete);
    reset.textContent = original ? t('PLG_SYSTEM_BEE_FILE_RESET', 'Reset to original') : t('PLG_SYSTEM_BEE_FILE_DELETE', 'Delete file');

    this.path();
  }

  async open(kind, name) {
    this.error('');
    if (!this.dialog.open) this.dialog.showModal();
    await this.load(kind, name);
  }

  async load(kind, name) {
    this.kind = kind;
    this.name = name;
    this.creating = false;
    this.state = this.file(kind, name) || {};
    this.picker.value = `${kind}:${name}`;
    this.chrome();
    this.error('');
    this.setSource(t('PLG_SYSTEM_BEE_LAYOUT_LOADING', 'Loading…'));
    this.busy(true);

    try {
      const data = await request({ action: 'load', kind, name });
      this.state = data;
      this.setSource(data.source || '');
      this.chrome();
    } catch (e) {
      this.setSource('');
      this.error(e.message);
    } finally {
      this.busy(false);
    }
  }

  /** New file from the open one: same content, a new name. */
  duplicate() {
    if (this.creating) return;
    const input = this.dialog.querySelector('[data-name]');
    const folder = this.kind === 'block' && this.name.includes('/') ? `${this.name.split('/')[0]}/` : '';
    this.creating = true;
    input.value = `${folder}${this.name.split('/').pop()}-copy`;
    this.chrome();
    input.focus();
    input.select();
  }

  async newLayout(from) {
    await this.open('layout', from);
    this.duplicate();
  }

  close() {
    this.error('');
    this.dialog.close();
  }

  /** Save the file; with close, the dialog closes once the save succeeded (an error keeps it open). */
  async save(close = false) {
    const name = this.creating ? this.newName() : this.name;

    if (!NAMES[this.kind].test(name)) {
      this.error(t('PLG_SYSTEM_BEE_LAYOUT_ERROR_NAME', 'Use a file name starting with a letter: lowercase letters, numbers and dashes.'));
      if (this.creating) this.dialog.querySelector('[data-name]').focus();
      return;
    }

    const body = new FormData();
    body.append('source', this.getSource());
    body.append('create', this.creating ? '1' : '0');
    this.busy(true);
    this.error('');

    try {
      const data = await request({ action: 'save', kind: this.kind, name }, body);
      const created = this.creating;
      this.refresh(data, created && this.kind === 'layout' ? name : null);
      this.name = name;
      this.creating = false;
      this.state = data;
      this.fillPicker();
      this.chrome();
      if (created || close) this.close();
      Joomla.renderMessages({ message: [`${t('PLG_SYSTEM_BEE_LAYOUT_SAVED', 'Saved:')} ${data.path}`] });
    } catch (e) {
      this.error(e.message);
    } finally {
      this.busy(false);
    }
  }

  async reset() {
    if (this.creating || !this.state.custom) return;
    const file = `${KINDS[this.kind].dir}${this.name}.php`;
    const question = this.state.original
      ? t('PLG_SYSTEM_BEE_FILE_RESET_CONFIRM', 'Delete your changes to %s and use the template\'s original file again?')
      : t('PLG_SYSTEM_BEE_FILE_DELETE_CONFIRM', 'Delete %s? This cannot be undone.');

    // eslint-disable-next-line no-alert
    if (!window.confirm(question.replace('%s', file))) return;

    this.busy(true);
    this.error('');

    try {
      const data = await request({ action: 'reset', kind: this.kind, name: this.name });
      this.refresh(data, null);
      this.fillPicker();
      Joomla.renderMessages({ message: [`${data.deleted ? t('PLG_SYSTEM_BEE_FILE_DELETED', 'File deleted:') : t('PLG_SYSTEM_BEE_FILE_RESET_DONE', 'Original file used again:')} ${file}`] });

      if (data.deleted) this.close();
      else await this.load(this.kind, this.name);
    } catch (e) {
      this.error(e.message);
    } finally {
      this.busy(false);
    }
  }

  /** New file list, layout / sublayout selects and wireframe, from the saved files. */
  refresh(data, select) {
    if (data.files) this.cfg.files = data.files;

    const admin = Joomla.getOptions('bee.admin');
    if (admin && data.layouts) admin.layouts = data.layouts;

    const layouts = Object.entries(data.layouts || {});
    const sublayouts = this.files().filter((f) => f.kind === 'sublayout');
    const selects = [this.select, ...document.querySelectorAll('select[name^="jform[params][layout_assign]"][name$="[layout]"]')].filter(Boolean);

    // Two layouts with the same title: the file name tells them apart.
    const count = {};
    layouts.forEach(([, layout]) => { const key = layout.title.toLowerCase(); count[key] = (count[key] || 0) + 1; });
    const label = (id, layout) => (count[layout.title.toLowerCase()] > 1 ? `${layout.title} (${id}.php)` : layout.title);

    selects.forEach((el) => {
      const value = el === this.select && select ? select : el.value;
      el.innerHTML = layouts.map(([id, layout]) => `<option value="${esc(id)}">${esc(label(id, layout))}</option>`).join('');
      el.value = layouts.some(([id]) => id === value) ? value : (layouts[0] || [''])[0];
    });

    document.querySelectorAll('select[name^="jform[params][layout_assign]"][name$="[sublayout]"]').forEach((el) => {
      const { value } = el;
      const none = el.querySelector('option[value=""]');
      el.innerHTML = (none ? none.outerHTML : '') + sublayouts.map((f) => `<option value="${esc(f.name)}">${esc(f.title)}</option>`).join('');
      el.value = sublayouts.some((f) => f.name === value) ? value : '';
    });

    if (this.select) this.select.dispatchEvent(new Event('change', { bubbles: true }));
    document.dispatchEvent(new CustomEvent('bee:layouts'));
  }
}

const init = () => {
  const cfg = config();
  const dialog = document.getElementById('bee-layout-dialog');
  if (!cfg || !dialog) return;

  // The dialog stays where Joomla rendered it (moving it would restart CodeMirror); its fields are
  // not part of jform, so the style save ignores them.
  const files = new FileDialog(dialog, cfg);
  const current = () => (files.select && files.select.value) || 'default';

  document.addEventListener('click', (event) => {
    if (event.target.closest('[data-layout-edit]')) files.open('layout', current());
    if (event.target.closest('[data-layout-new]')) files.newLayout(current());

    const edit = event.target.closest('[data-file-edit]');
    if (edit) files.open(edit.dataset.kind, edit.dataset.name);
  });
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
