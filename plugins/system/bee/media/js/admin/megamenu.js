/**
 * <bee-megamenu> - mega menus of the main navigation (Navigation tab), as in Bee 1.
 *
 * Pick a menu (the Menu modules of the "mainmenu" position), then one of its top level items. With the mega
 * menu on, its panel is built from rows of columns; a column has an optional title and width (out of 12) and
 * holds cells: sub items (with their own sub items), "the other sub items", a module or a module position.
 *
 * Value (see Feature\MegaMenu):
 * { "mod_93": { "item_114": { mega, width, custom, align, class, rows: [ { cols: [ { span, title, class, cells } ] } ] } } }
 *
 * A style that never saved this field starts from the mega menu settings of the menu items (Bee 2.0).
 */
import { BeeElement, t, esc } from './base.js';

const config = () => (window.Joomla && Joomla.getOptions('bee.megamenu')) || {};

const STORE = `${location.pathname}${location.search}-bee-megamenu`;

const ALIGNS = [
  ['start', 'PLG_SYSTEM_BEE_MEGA_ALIGN_START', 'Under the item, start'],
  ['center', 'PLG_SYSTEM_BEE_MEGA_ALIGN_CENTER', 'Center of the header'],
  ['end', 'PLG_SYSTEM_BEE_MEGA_ALIGN_END', 'Under the item, end'],
];

const CELLS = {
  items: ['PLG_SYSTEM_BEE_MEGA_CELL_ITEMS', 'Sub items', 'bee-icon-list'],
  rest: ['PLG_SYSTEM_BEE_MEGA_CELL_REST', 'Other sub items', 'bee-icon-list-ul'],
  module: ['PLG_SYSTEM_BEE_MEGA_CELL_MODULE', 'Module', 'bee-icon-cube'],
  position: ['PLG_SYSTEM_BEE_MEGA_CELL_POSITION', 'Module position', 'bee-icon-table-cells'],
};

const newCell = (type) => (type === 'items' ? { type, ids: [] } : { type });
const newCol = (cells = [newCell('rest')]) => ({ span: 0, title: '', class: '', cells });
const newMega = () => ({ mega: true, width: 'container', custom: '', align: 'start', class: '', rows: [{ cols: [newCol()] }] });

const move = (list, from, to) => {
  if (to < 0 || to >= list.length) return;
  list.splice(to, 0, list.splice(from, 1)[0]);
};

const icon = (name, label) => `<i class="bee-icon ${name}" aria-hidden="true"></i><span class="visually-hidden">${esc(label)}</span>`;

const tool = (act, name, label, disabled = false) => `<button type="button" class="bee-mega-tool" data-act="${act}" title="${esc(label)}"${disabled ? ' disabled' : ''}>${icon(name, label)}</button>`;

class BeeMegamenu extends BeeElement {
  setup() {
    const cfg = config();
    this.menus = cfg.menus || [];
    this.modules = cfg.modules || [];
    this.positions = cfg.positions || [];
    this.limits = cfg.limits || { rows: 6, cols: 6, cells: 8 };
    this.newModule = cfg.newModule || '';

    if (!this.value || Array.isArray(this.value)) this.value = {};

    // Never saved: start from the menu item settings (Bee 2.0, tab Bee of the menu items).
    if (this.input.value.trim() === '' && Object.keys(cfg.legacy || {}).length) {
      this.value = JSON.parse(JSON.stringify(cfg.legacy));
      this.save();
    }

    let saved = {};

    try {
      saved = JSON.parse(sessionStorage.getItem(STORE) || '{}') || {};
    } catch (e) {
      saved = {};
    }

    this.menuId = this.menus.some((m) => m.id === saved.menu) ? saved.menu : (this.menus[0] || {}).id;
    this.itemId = saved.item;

    this.addEventListener('click', (event) => this.onClick(event));
    this.addEventListener('change', (event) => this.onChange(event));
    this.addEventListener('input', (event) => this.onInput(event));
  }

  /* ------------------------------------------------------------ Data */

  get menu() {
    return this.menus.find((m) => m.id === this.menuId) || { items: [] };
  }

  tops() {
    const { items } = this.menu;
    const min = Math.min(...items.map((i) => i.level));

    return items.filter((i) => i.level === min);
  }

  subItems(id) {
    return this.menu.items.filter((i) => i.parent === id);
  }

  /** Sub tree of an item, flat, with the depth under it. */
  subtree(id, depth = 0) {
    return this.subItems(id).flatMap((child) => [{ ...child, depth }, ...this.subtree(child.id, depth + 1)]);
  }

  mega(create = false) {
    const menuKey = `mod_${this.menuId}`;
    const itemKey = `item_${this.itemId}`;

    if (!this.value[menuKey] || Array.isArray(this.value[menuKey])) this.value[menuKey] = {};

    if (!this.value[menuKey][itemKey] && create) {
      this.value[menuKey][itemKey] = { ...newMega(), mega: false };
    }

    return this.value[menuKey][itemKey] || null;
  }

  isMega(itemId) {
    const item = (this.value[`mod_${this.menuId}`] || {})[`item_${itemId}`];
    return !!(item && item.mega);
  }

  /** Ids placed in "Sub items" cells: id => "row.col". */
  placed(mega) {
    const out = {};

    (mega.rows || []).forEach((row, r) => (row.cols || []).forEach((col, c) => (col.cells || []).forEach((cell) => {
      if (cell.type === 'items') (cell.ids || []).forEach((id) => { out[id] = `${r}.${c}`; });
    })));

    return out;
  }

  hasRest(mega) {
    return (mega.rows || []).some((row) => row.cols.some((col) => col.cells.some((cell) => cell.type === 'rest')));
  }

  remember() {
    sessionStorage.setItem(STORE, JSON.stringify({ menu: this.menuId, item: this.itemId }));
  }

  commit(render = true) {
    this.save();
    if (render) this.render();
  }

  /* ------------------------------------------------------------ Events */

  where(el) {
    const num = (sel, key) => {
      const node = el.closest(sel);
      return node ? Number(node.dataset[key]) : -1;
    };

    return { r: num('[data-r]', 'r'), c: num('[data-c]', 'c'), k: num('[data-k]', 'k') };
  }

  onClick(event) {
    const menu = event.target.closest('[data-menu]');
    const item = event.target.closest('[data-item]');
    const btn = event.target.closest('[data-act]');

    if (menu) {
      this.menuId = Number(menu.dataset.menu);
      this.itemId = null;
      this.remember();
      this.render();
      return;
    }

    if (item) {
      this.itemId = Number(item.dataset.item);
      this.remember();
      this.render();
      return;
    }

    if (!btn || btn.tagName !== 'BUTTON') return;

    const mega = this.mega();
    if (!mega) return;

    const { r, c, k } = this.where(btn);
    const { rows } = mega;
    const row = rows[r];
    const col = row && row.cols[c];

    switch (btn.dataset.act) {
      case 'quick': {
        const n = Number(btn.dataset.n);
        const ids = this.subItems(this.itemId).map((i) => i.id);
        const used = rows.some((x) => x.cols.some((y) => y.cells.length || y.title));

        if (used && !window.confirm(t('PLG_SYSTEM_BEE_MEGA_QUICK_CONFIRM', 'Replace the rows of this mega menu?'))) return;

        const size = Math.ceil(ids.length / n) || 1;
        mega.rows = [{
          cols: Array.from({ length: n }, (_, i) => {
            const chunk = ids.slice(i * size, (i + 1) * size);
            return newCol(chunk.length ? [{ type: 'items', ids: chunk }] : []);
          }),
        }];
        break;
      }
      case 'add-row':
        if (rows.length < this.limits.rows) rows.push({ cols: [newCol([])] });
        break;
      case 'row-up': move(rows, r, r - 1); break;
      case 'row-down': move(rows, r, r + 1); break;
      case 'row-del': rows.splice(r, 1); break;
      case 'add-col':
        if (row.cols.length < this.limits.cols) row.cols.push(newCol([]));
        break;
      case 'col-left': move(row.cols, c, c - 1); break;
      case 'col-right': move(row.cols, c, c + 1); break;
      case 'col-del':
        row.cols.splice(c, 1);
        if (!row.cols.length) rows.splice(r, 1);
        break;
      case 'cell-up': move(col.cells, k, k - 1); break;
      case 'cell-down': move(col.cells, k, k + 1); break;
      case 'cell-del': col.cells.splice(k, 1); break;
      default: return;
    }

    this.commit();
  }

  onChange(event) {
    const el = event.target;

    if (el === this.input) return;

    event.stopPropagation();

    if (el.dataset.act === 'toggle') {
      const mega = this.mega(true);
      mega.mega = el.checked;
      if (mega.mega && !(mega.rows || []).length) mega.rows = newMega().rows;
      this.commit();
      return;
    }

    if (el.dataset.act === 'fluid') {
      const mega = this.mega(true);
      mega.width = el.checked ? 'full' : (mega.custom ? 'custom' : 'container');
      this.commit();
      return;
    }

    // Extra class: also for an item without mega menu.
    if (el.dataset.opt === 'class') {
      this.mega(true).class = el.value.trim();
      this.commit(false);
      return;
    }

    const mega = this.mega();
    if (!mega) return;

    // Menu width (px): empty => the width of the container.
    if (el.dataset.opt === 'px') {
      const px = Math.round(Number(el.value));
      mega.custom = px > 0 ? `${px}px` : '';
      mega.width = px > 0 ? 'custom' : 'container';
      this.commit();
      return;
    }

    const { r, c, k } = this.where(el);
    const col = r >= 0 && c >= 0 ? mega.rows[r].cols[c] : null;
    const cell = col && k >= 0 ? col.cells[k] : null;

    if (el.dataset.opt) {
      mega[el.dataset.opt] = el.value.trim();
      this.commit(el.dataset.opt === 'width');
    } else if (el.dataset.colOpt) {
      col[el.dataset.colOpt] = el.dataset.colOpt === 'span' ? Number(el.value) : el.value.trim();
      this.commit(el.dataset.colOpt === 'span');
    } else if (el.dataset.cellOpt) {
      cell[el.dataset.cellOpt] = el.dataset.cellOpt === 'id' ? Number(el.value) : el.value;
      this.commit();
    } else if (el.dataset.act === 'pick') {
      const id = Number(el.value);
      const ids = new Set(cell.ids || []);
      if (el.checked) ids.add(id); else ids.delete(id);
      // Keep the menu order.
      cell.ids = this.subtree(this.itemId).map((i) => i.id).filter((x) => ids.has(x));
      this.commit();
    } else if (el.dataset.act === 'add-cell') {
      if (el.value && col.cells.length < this.limits.cells) col.cells.push(newCell(el.value));
      this.commit();
    }
  }

  /** Text fields: kept while typing, without drawing the builder again. */
  onInput(event) {
    const el = event.target;

    if (!(el.dataset.opt === 'class' || el.dataset.colOpt) || el.tagName !== 'INPUT' || el.type === 'checkbox') return;

    const mega = this.mega(el.dataset.opt === 'class');
    if (!mega) return;

    event.stopPropagation();

    if (el.dataset.opt) {
      mega[el.dataset.opt] = el.value;
    } else {
      const { r, c } = this.where(el);
      mega.rows[r].cols[c][el.dataset.colOpt] = el.value;
    }

    this.save();
  }

  /* ------------------------------------------------------------ Render */

  render() {
    if (!this.menus.length) {
      this.html(`<p class="bee-mega-empty">${esc(t('PLG_SYSTEM_BEE_MEGA_NO_MENU', 'Publish a Menu module in the mainmenu position to build its mega menus.'))}</p>`);
      return;
    }

    const tops = this.tops();

    if (!tops.some((i) => i.id === this.itemId)) this.itemId = (tops[0] || {}).id;

    const menus = this.menus.length > 1
      ? `<div class="bee-mega-menus"><span class="bee-label">${esc(t('PLG_SYSTEM_BEE_MEGA_MENU', 'Menu'))}</span><div class="bee-segment">${this.menus.map((m) => `
          <button type="button" data-menu="${m.id}" aria-pressed="${m.id === this.menuId}">${esc(m.title)}</button>`).join('')}</div></div>`
      : '';

    const pills = tops.map((i) => `
      <button type="button" class="bee-mega-pill" data-item="${i.id}" aria-pressed="${i.id === this.itemId}">
        ${esc(i.title)}${this.isMega(i.id) ? '<sup>Mega</sup>' : ''}
      </button>`).join('');

    this.html(`
      <div class="bee-mega-ui">
        ${menus}
        <div class="bee-mega-pills">${pills}</div>
        ${tops.length ? this.panel(tops.find((i) => i.id === this.itemId)) : ''}
        <p class="bee-field-desc bee-mega-note">${esc(t('PLG_SYSTEM_BEE_MEGA_MOBILE_NOTE', 'In the mobile menu (offcanvas) the sub items of a mega menu are listed as usual; its modules are not shown.'))}</p>
      </div>`);
  }

  /**
   * Options of the item, as in Bee 1: Mega menu | Fluid menu | Menu width | Extra class (always shown;
   * fluid / width / align need the mega menu, the extra class goes on the item itself), then the rows.
   */
  panel(item) {
    const mega = this.mega();
    const on = !!(mega && mega.mega);
    const fluid = on && mega.width === 'full';
    const px = mega && mega.width === 'custom' ? String(mega.custom || '').replace(/px$/, '') : '';
    const sized = on && !fluid && px !== '';
    const sw = (act, checked, label, disabled = false) => `
      <label class="bee-mega-switch${disabled ? ' is-disabled' : ''}">
        <span class="bee-label">${esc(label)}</span>
        <span class="bee-mega-switch-row">
          <input type="checkbox" data-act="${act}"${checked ? ' checked' : ''}${disabled ? ' disabled' : ''}>
          <span class="bee-mega-switch-track" aria-hidden="true"></span>
        </span>
      </label>`;

    const options = `
      <div class="bee-mega-options">
        ${sw('toggle', on, t('PLG_SYSTEM_BEE_MEGA_ENABLE', 'Mega menu'))}
        ${sw('fluid', fluid, t('PLG_SYSTEM_BEE_MEGA_FLUID', 'Fluid menu'), !on)}
        <label${!on || fluid ? ' class="is-disabled"' : ''}>
          <span class="bee-label">${esc(t('PLG_SYSTEM_BEE_MEGA_WIDTH', 'Menu width'))}</span>
          <span class="bee-mega-unit"><input type="number" min="160" max="3000" step="10" class="bee-input bee-mega-size" data-opt="px" value="${esc(px)}" placeholder="${esc(t('PLG_SYSTEM_BEE_MEGA_WIDTH_CONTAINER', 'Container'))}"${!on || fluid ? ' disabled' : ''}><span>px</span></span>
        </label>
        ${sized ? `<label><span class="bee-label">${esc(t('PLG_SYSTEM_BEE_MEGA_ALIGN', 'Align'))}</span><select class="bee-select" data-opt="align">${ALIGNS.map(([v, key, fb]) => `<option value="${v}"${v === mega.align ? ' selected' : ''}>${esc(t(key, fb))}</option>`).join('')}</select></label>` : ''}
        <label class="bee-mega-grow"><span class="bee-label">${esc(t('PLG_SYSTEM_BEE_MEGA_CLASS', 'Extra class'))}</span><input type="text" class="bee-input" data-opt="class" value="${esc(mega ? mega.class : '')}"></label>
      </div>`;

    const title = `<p class="bee-mega-item-title">${esc(item.title)}</p>`;

    if (!on) {
      return `<div class="bee-card bee-mega-panel">${title}${options}<p class="bee-mega-off">${esc(t('PLG_SYSTEM_BEE_MEGA_OFF_DESC', 'Off: the sub items open in a normal dropdown.'))}</p></div>`;
    }

    const children = this.subItems(item.id);
    const quick = children.length
      ? `<div class="bee-mega-quick"><span class="bee-label">${esc(t('PLG_SYSTEM_BEE_MEGA_QUICK', 'Quick layout, columns:'))}</span>
          ${[1, 2, 3, 4].map((n) => `<button type="button" class="bee-btn" data-act="quick" data-n="${n}" title="${esc(t('PLG_SYSTEM_BEE_MEGA_COLUMNS_N', '%s columns').replace('%s', n))}">${n}</button>`).join('')}</div>`
      : '';

    const placed = this.placed(mega);
    const hidden = this.hasRest(mega) ? [] : children.filter((i) => !(i.id in placed));

    return `
      <div class="bee-card bee-mega-panel">
        ${title}
        ${options}
        ${quick}
        <div class="bee-mega-rows">${(mega.rows || []).map((row, r) => this.row(row, r, mega)).join('')}</div>
        ${mega.rows.length < this.limits.rows ? `<button type="button" class="bee-btn bee-mega-add-row" data-act="add-row"><i class="bee-icon bee-icon-plus" aria-hidden="true"></i>${esc(t('PLG_SYSTEM_BEE_MEGA_ADD_ROW', 'Add row'))}</button>` : ''}
        ${hidden.length ? `<p class="bee-mega-warn"><i class="bee-icon bee-icon-eye-slash" aria-hidden="true"></i>${esc(t('PLG_SYSTEM_BEE_MEGA_HIDDEN', 'Not shown (in no column):'))} ${hidden.map((i) => `<strong>${esc(i.title)}</strong>`).join(', ')}</p>` : ''}
      </div>`;
  }

  row(row, r, mega) {
    const last = mega.rows.length - 1;

    return `
      <div class="bee-mega-row" data-r="${r}">
        <div class="bee-mega-row-cols">${row.cols.map((col, c) => this.col(col, c, row, mega)).join('')}</div>
        <div class="bee-mega-row-tools">
          ${row.cols.length < this.limits.cols ? tool('add-col', 'bee-icon-plus', t('PLG_SYSTEM_BEE_MEGA_ADD_COL', 'Add column')) : ''}
          ${tool('row-up', 'bee-icon-arrow-up', t('PLG_SYSTEM_BEE_MEGA_MOVE_UP', 'Move up'), r === 0)}
          ${tool('row-down', 'bee-icon-arrow-down', t('PLG_SYSTEM_BEE_MEGA_MOVE_DOWN', 'Move down'), r === last)}
          ${tool('row-del', 'bee-icon-trash-can', t('PLG_SYSTEM_BEE_MEGA_DELETE_ROW', 'Delete row'))}
        </div>
      </div>`;
  }

  col(col, c, row, mega) {
    const spans = [`<option value="0">${esc(t('PLG_SYSTEM_BEE_MEGA_COL_AUTO', 'Auto'))}</option>`,
      ...Array.from({ length: 12 }, (_, i) => `<option value="${i + 1}"${col.span === i + 1 ? ' selected' : ''}>${i + 1}/12</option>`)];
    const flex = col.span ? `flex: 0 0 calc(${col.span} * (100% + .75rem) / 12 - .75rem)` : 'flex: 1 1 0';
    const types = Object.entries(CELLS).map(([type, [key, fb]]) => `<option value="${type}">${esc(t(key, fb))}</option>`).join('');

    return `
      <div class="bee-mega-col" data-c="${c}" style="${flex}">
        <div class="bee-mega-col-head">
          <input type="text" class="bee-input" data-col-opt="title" value="${esc(col.title)}" placeholder="${esc(t('PLG_SYSTEM_BEE_MEGA_COL_TITLE', 'Column title'))}">
          <select class="bee-select" data-col-opt="span" title="${esc(t('PLG_SYSTEM_BEE_MEGA_COL_WIDTH', 'Column width'))}">${spans.join('')}</select>
        </div>
        <div class="bee-mega-col-cells">
          ${col.cells.length ? col.cells.map((cell, k) => this.cell(cell, k, col, mega)).join('') : `<p class="bee-mega-col-empty">${esc(t('PLG_SYSTEM_BEE_MEGA_EMPTY_COL', 'Empty column: add content below.'))}</p>`}
        </div>
        <div class="bee-mega-col-foot">
          ${col.cells.length < this.limits.cells ? `<select class="bee-select" data-act="add-cell"><option value="">+ ${esc(t('PLG_SYSTEM_BEE_MEGA_ADD_CELL', 'Add content'))}</option>${types}</select>` : ''}
          <input type="text" class="bee-input bee-mega-col-class" data-col-opt="class" value="${esc(col.class)}" placeholder="${esc(t('PLG_SYSTEM_BEE_MEGA_CLASS', 'CSS class'))}">
          <span class="bee-mega-col-tools">
            ${tool('col-left', 'bee-icon-arrow-left', t('PLG_SYSTEM_BEE_MEGA_MOVE_LEFT', 'Move left'), c === 0)}
            ${tool('col-right', 'bee-icon-arrow-right', t('PLG_SYSTEM_BEE_MEGA_MOVE_RIGHT', 'Move right'), c === row.cols.length - 1)}
            ${tool('col-del', 'bee-icon-trash-can', t('PLG_SYSTEM_BEE_MEGA_DELETE_COL', 'Delete column'))}
          </span>
        </div>
      </div>`;
  }

  cell(cell, k, col, mega) {
    const [key, fb, ico] = CELLS[cell.type] || ['', cell.type, 'bee-icon-square'];
    let body = '';

    if (cell.type === 'items') {
      const placed = this.placed(mega);
      const own = new Set(cell.ids || []);
      const tree = this.subtree(this.itemId);

      body = tree.length
        ? `<div class="bee-mega-picks">${tree.map((i) => {
          const elsewhere = !own.has(i.id) && i.id in placed;
          return `<label class="bee-mega-pick" style="--depth:${i.depth}">
              <input type="checkbox" data-act="pick" value="${i.id}"${own.has(i.id) ? ' checked' : ''}>
              <span>${esc(i.title)}</span>${elsewhere ? `<small>${esc(t('PLG_SYSTEM_BEE_MEGA_IN_COL', 'used'))}</small>` : ''}
            </label>`;
        }).join('')}</div>`
        : `<p class="bee-mega-cell-note">${esc(t('PLG_SYSTEM_BEE_MEGA_NO_CHILDREN', 'This item has no sub items.'))}</p>`;
    } else if (cell.type === 'rest') {
      const placed = this.placed(mega);
      const rest = this.subItems(this.itemId).filter((i) => !(i.id in placed));

      body = `<p class="bee-mega-cell-note">${esc(t('PLG_SYSTEM_BEE_MEGA_CELL_REST_DESC', 'Sub items placed in no other column, new ones included.'))}</p>
        ${rest.length ? `<p class="bee-mega-cell-list">${rest.map((i) => esc(i.title)).join(' · ')}</p>` : ''}`;
    } else if (cell.type === 'module') {
      const groups = {};
      this.modules.forEach((m) => { (groups[m.position] = groups[m.position] || []).push(m); });

      body = `<select class="bee-select" data-cell-opt="id">
          <option value="0">${esc(t('PLG_SYSTEM_BEE_MEGA_SELECT_MODULE', '- Select a module -'))}</option>
          ${Object.entries(groups).map(([pos, list]) => `<optgroup label="${esc(pos || '—')}">${list.map((m) => `
            <option value="${m.id}"${m.id === cell.id ? ' selected' : ''}>${esc(m.title)} (${esc(m.module.replace(/^mod_/, ''))})</option>`).join('')}</optgroup>`).join('')}
        </select>
        <p class="bee-mega-cell-note">${esc(t('PLG_SYSTEM_BEE_MEGA_MODULE_NOTE', 'The module must be published on the pages (Menu Assignment).'))}
          ${this.newModule ? `<a href="${esc(this.newModule)}" target="_blank" rel="noopener">${esc(t('PLG_SYSTEM_BEE_MEGA_NEW_MODULE', 'New module'))}</a>` : ''}</p>`;
    } else if (cell.type === 'position') {
      body = `<select class="bee-select" data-cell-opt="name">
          <option value="">${esc(t('PLG_SYSTEM_BEE_MEGA_SELECT_POSITION', '- Select a position -'))}</option>
          ${this.positions.map((p) => `<option value="${esc(p)}"${p === cell.name ? ' selected' : ''}>${esc(p)}</option>`).join('')}
        </select>`;
    }

    return `
      <div class="bee-mega-cell" data-k="${k}">
        <div class="bee-mega-cell-head">
          <i class="bee-icon ${ico}" aria-hidden="true"></i><span>${esc(t(key, fb))}</span>
          <span class="bee-mega-cell-tools">
            ${tool('cell-up', 'bee-icon-arrow-up', t('PLG_SYSTEM_BEE_MEGA_MOVE_UP', 'Move up'), k === 0)}
            ${tool('cell-down', 'bee-icon-arrow-down', t('PLG_SYSTEM_BEE_MEGA_MOVE_DOWN', 'Move down'), k === col.cells.length - 1)}
            ${tool('cell-del', 'bee-icon-xmark', t('PLG_SYSTEM_BEE_MEGA_REMOVE', 'Remove'))}
          </span>
        </div>
        <div class="bee-mega-cell-body">${body}</div>
      </div>`;
  }
}

customElements.define('bee-megamenu', BeeMegamenu);
