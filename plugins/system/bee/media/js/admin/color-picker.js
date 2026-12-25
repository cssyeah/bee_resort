/**
 * Color popup of the Colors tab: saturation / brightness area, hue bar and a hex field, ready to type or paste.
 * The popup of <input type="color"> is drawn by the browser, which always starts on RGB.
 * One popup for the page, in <body> (outside the form), shown next to the swatch that opens it.
 */
import { t, esc, isHex } from './base.js';

const clamp = (value, max = 1) => Math.min(max, Math.max(0, value));

/** "abc", "#abc", "#aabbcc", "#aabbccdd" → "#aabbcc"; '' when it is not a color. */
export const toHex6 = (value) => {
  const hex = `#${String(value).trim().replace(/^#/, '')}`.toLowerCase();
  if (!isHex(hex)) return '';
  return hex.length === 4 ? `#${[...hex.slice(1)].map((c) => c + c).join('')}` : hex.slice(0, 7);
};

/** Hue 0-360, saturation and value 0-1. */
export const hexToHsv = (hex) => {
  const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255);
  const v = Math.max(r, g, b);
  const d = v - Math.min(r, g, b);
  let h = 0;

  if (d) {
    if (v === r) h = ((g - b) / d + 6) % 6;
    else if (v === g) h = (b - r) / d + 2;
    else h = (r - g) / d + 4;
  }

  return { h: h * 60, s: v ? d / v : 0, v };
};

export const hsvToHex = ({ h, s, v }) => {
  const channel = (n) => {
    const k = (n + h / 60) % 6;
    return Math.round((v - v * s * Math.max(0, Math.min(k, 4 - k, 1))) * 255).toString(16).padStart(2, '0');
  };

  return `#${channel(5)}${channel(3)}${channel(1)}`;
};

let popup;
let anchor = null;
let onPick = null;
let hsv = { h: 0, s: 0, v: 0 };
let closed = { anchor: null, time: 0 };

const part = (name) => popup.querySelector(`[data-picker="${name}"]`);

const place = () => {
  if (!anchor) return;
  if (!anchor.isConnected) { popup.hidePopover(); return; }

  const gap = 8;
  const at = anchor.getBoundingClientRect();
  const { offsetWidth: w, offsetHeight: h } = popup;
  const below = at.bottom + gap + h <= window.innerHeight;
  const top = below ? at.bottom + gap : at.top - gap - h;

  popup.style.left = `${Math.max(gap, Math.min(at.left, window.innerWidth - w - gap))}px`;
  popup.style.top = `${Math.max(gap, Math.min(top, window.innerHeight - h - gap))}px`;
};

const paint = (hex, withField = true) => {
  const area = part('area');
  popup.style.setProperty('--hue', `hsl(${hsv.h} 100% 50%)`);
  popup.style.setProperty('--color', hex);
  area.style.setProperty('--x', `${hsv.s * 100}%`);
  area.style.setProperty('--y', `${(1 - hsv.v) * 100}%`);
  area.setAttribute('aria-valuenow', Math.round(hsv.s * 100));
  area.setAttribute('aria-valuetext', hex.toUpperCase());
  part('hue').value = hsv.h;

  if (withField) {
    part('hex').value = hex.toUpperCase();
    part('hex').removeAttribute('aria-invalid');
  }
};

/** The area and the hue bar: the hue is kept on grays, where the hex has none. */
const pickHsv = (next) => {
  hsv = { ...hsv, ...next };
  const hex = hsvToHex(hsv);
  paint(hex);
  onPick?.(hex);
};

const pickHex = (hex, withField = true) => {
  hsv = hexToHsv(hex);
  paint(hex, withField);
  onPick?.(hex);
};

const copy = async (button) => {
  const field = part('hex');

  try {
    await navigator.clipboard.writeText(field.value);
  } catch (e) {
    // Sites on plain http have no clipboard API.
    field.select();
    if (!document.execCommand('copy')) return;
  }

  const icon = button.querySelector('i');
  icon.className = 'bee-icon bee-icon-check';
  setTimeout(() => { icon.className = 'bee-icon bee-icon-copy'; }, 1200);
};

const build = () => {
  const text = (key, fallback) => esc(t(key, fallback));
  const button = (name, icon, label) => `<button type="button" class="bee-picker-btn" data-picker="${name}" title="${label}" aria-label="${label}"><i class="${icon}" aria-hidden="true"></i></button>`;

  popup = document.createElement('div');
  popup.className = 'bee-picker';
  popup.popover = 'auto';
  popup.setAttribute('role', 'dialog');
  popup.innerHTML = `
    <div class="bee-picker-area" data-picker="area" role="slider" tabindex="0" aria-valuemin="0" aria-valuemax="100" aria-label="${text('PLG_SYSTEM_BEE_PICKER_AREA', 'Saturation and brightness')}"><i></i></div>
    <input class="bee-picker-hue" data-picker="hue" type="range" min="0" max="360" step="1" aria-label="${text('PLG_SYSTEM_BEE_PICKER_HUE', 'Hue')}">
    <div class="bee-picker-row">
      <div class="bee-picker-field">
        <input data-picker="hex" type="text" maxlength="9" spellcheck="false" autocomplete="off" aria-label="${text('PLG_SYSTEM_BEE_PICKER_HEX', 'Hex code')}">
        <i aria-hidden="true"></i>
      </div>
      ${window.EyeDropper ? button('eyedropper', 'bee-icon bee-icon-eye-dropper', text('PLG_SYSTEM_BEE_PICKER_EYEDROPPER', 'Pick a color from the screen')) : ''}
      ${button('copy', 'bee-icon bee-icon-copy', text('PLG_SYSTEM_BEE_PICKER_COPY', 'Copy the hex code'))}
    </div>`;
  document.body.append(popup);

  const area = part('area');
  const field = part('hex');

  const drag = (event) => {
    const box = area.getBoundingClientRect();
    pickHsv({ s: clamp((event.clientX - box.left) / box.width), v: 1 - clamp((event.clientY - box.top) / box.height) });
  };

  area.addEventListener('pointerdown', (event) => {
    if (event.button) return;
    area.setPointerCapture(event.pointerId);
    drag(event);
  });
  area.addEventListener('pointermove', (event) => {
    if (area.hasPointerCapture(event.pointerId)) drag(event);
  });
  area.addEventListener('keydown', (event) => {
    const move = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, 1], ArrowDown: [0, -1] }[event.key];
    if (!move) return;
    event.preventDefault();
    const step = event.shiftKey ? 0.1 : 0.01;
    pickHsv({ s: clamp(hsv.s + move[0] * step), v: clamp(hsv.v + move[1] * step) });
  });

  part('hue').addEventListener('input', (event) => pickHsv({ h: Number(event.target.value) }));

  // While typing only a full code counts: "#a0e" on the way to "#a0eec0" must not flash another color.
  field.addEventListener('input', () => {
    field.removeAttribute('aria-invalid');
    const hex = toHex6(field.value);
    if (hex && field.value.trim().replace('#', '').length >= 6) pickHex(hex, false);
  });
  field.addEventListener('change', () => {
    const hex = toHex6(field.value);
    if (!hex) paint(hsvToHex(hsv));
    else if (hex === hsvToHex(hsv)) paint(hex);
    else pickHex(hex);
  });
  field.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter') return;
    event.preventDefault();
    const hex = toHex6(field.value);

    if (!hex) {
      field.setAttribute('aria-invalid', 'true');
      return;
    }

    if (hex !== hsvToHex(hsv)) pickHex(hex);
    popup.hidePopover();
  });

  part('copy').addEventListener('click', (event) => copy(event.currentTarget));
  part('eyedropper')?.addEventListener('click', async () => {
    try {
      const { sRGBHex } = await new window.EyeDropper().open();
      const hex = toHex6(sRGBHex);
      if (hex) pickHex(hex);
    } catch (e) {
      // Cancelled with Escape.
    }
  });

  // beforetoggle, not toggle: it runs before the click on the swatch that closed the popup.
  popup.addEventListener('beforetoggle', (event) => {
    if (event.newState !== 'closed') return;
    closed = { anchor, time: performance.now() };
    anchor = null;
    onPick = null;
  });

  window.addEventListener('resize', place);
  window.addEventListener('scroll', place, { capture: true, passive: true });
};

/**
 * Opens the popup next to a swatch; a second click on the swatch closes it.
 * pick(hex) runs on every change, with a "#rrggbb" color.
 */
export const openPicker = (target, { color, label, pick }) => {
  if (!popup) build();

  // That click already closed the popup (a click outside it).
  if (closed.anchor === target && performance.now() - closed.time < 250) {
    closed.anchor = null;
    return;
  }

  if (popup.matches(':popover-open')) popup.hidePopover();

  const hex = toHex6(color) || '#000000';
  hsv = hexToHsv(hex);
  popup.setAttribute('aria-label', label);
  popup.showPopover();
  anchor = target;
  onPick = pick;
  paint(hex);
  place();
  part('hex').focus({ preventScroll: true });
  part('hex').select();
};
