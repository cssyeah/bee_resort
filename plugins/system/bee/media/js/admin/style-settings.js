/**
 * Settings of the style as a file (Overview > Style settings): export, import, reset to the template defaults.
 * Server side: Template\StyleSettings (com_ajax). Import and reset write the style and reload the page.
 */
import { options, t } from './base.js';

const request = async (action, body = null) => {
  const { ajax, token, style } = options();
  const query = new URLSearchParams({ action, style: String(style), [token]: '1' });
  const response = await fetch(`${ajax}&${query}`, body ? { method: 'POST', body } : {});
  let json = null;

  try {
    json = await response.json();
  } catch (e) {
    throw new Error(`${response.status} ${response.statusText}`);
  }

  if (!json.success) throw new Error(json.message || `${response.status}`);

  return (json.data || [])[0] || {};
};

const status = (text, error = false) => {
  const el = document.querySelector('[data-bee-style-status]');
  if (!el) return;
  el.textContent = text;
  el.classList.toggle('is-error', error);
};

const download = (name, data) => {
  const url = URL.createObjectURL(new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' }));
  const link = Object.assign(document.createElement('a'), { href: url, download: name });
  document.body.append(link);
  link.click();
  link.remove();
  setTimeout(() => URL.revokeObjectURL(url), 1000);
};

// The form is left without the "unsaved changes" prompt: the style was just written.
const reload = () => {
  status(t('PLG_SYSTEM_BEE_STYLE_DONE', 'Done, reloading the page…'));
  window.onbeforeunload = null;
  window.location.reload();
};

const run = async (task) => {
  status(t('PLG_SYSTEM_BEE_STYLE_WORKING', 'Working…'));
  try {
    await task();
  } catch (e) {
    status(e.message, true);
  }
};

const pick = () => new Promise((resolve) => {
  const input = Object.assign(document.createElement('input'), { type: 'file', accept: '.json,application/json' });
  input.addEventListener('change', () => resolve(input.files[0] || null));
  input.click();
});

document.addEventListener('click', async (event) => {
  const button = event.target.closest('[data-bee-style]');
  if (!button || !options().style) return;

  const action = button.dataset.beeStyle;

  if (action === 'export') {
    run(async () => {
      const { file, data } = await request('export');
      download(file, data);
      status(t('PLG_SYSTEM_BEE_STYLE_EXPORTED', 'Exported.'));
    });
  }

  if (action === 'import') {
    const file = await pick();
    if (!file) return;
    // eslint-disable-next-line no-alert
    if (!window.confirm(t('PLG_SYSTEM_BEE_STYLE_IMPORT_CONFIRM', 'Replace every setting of this style with the ones of "%s"?').replace('%s', file.name))) return;
    run(async () => {
      const body = new FormData();
      body.append('data', await file.text());
      await request('import', body);
      reload();
    });
  }

  if (action === 'reset') {
    // eslint-disable-next-line no-alert
    if (!window.confirm(t('PLG_SYSTEM_BEE_STYLE_RESET_CONFIRM', 'Put every setting of this style back to the template defaults?'))) return;
    run(async () => {
      await request('reset', new FormData());
      reload();
    });
  }
});
