/**
 * ThemeManager — Light / Dark / System.
 *
 * Three storage layers on purpose:
 *   localStorage  → instant, survives reload, read by the inline <head> script
 *   cookie        → lets PHP render the right data-theme on first paint (SSR),
 *                   which is what actually prevents the white flash
 *   server        → POST /settings/theme so the choice follows the user to
 *                   another device; failure here is non-fatal by design
 *
 * The inline script in the layout <head> applies the theme BEFORE first paint;
 * this module only handles switching afterwards.
 */

const KEY = 'mr-theme';
const MODES = ['light', 'dark', 'system'];
const mq = window.matchMedia('(prefers-color-scheme: dark)');

/** Read the mode the server used for SSR, so a fresh device agrees with it. */
const cookieMode = () => {
  const m = document.cookie.match(/(?:^|;\s*)mr_theme=(light|dark|system)/);
  return m ? m[1] : null;
};

/**
 * The mode in effect on this device.
 *
 * Precedence is localStorage → cookie → system, and the cookie step matters:
 * on a device with no localStorage entry (first visit after logging in on a
 * new browser, or private mode) the server has already rendered <html> from
 * the cookie. Skipping straight to 'system' here would make this module
 * immediately overwrite a correct dark render with light — a visible flash and
 * a theme choice that silently refuses to stick.
 */
export const storedMode = () => {
  let v = null;
  try { v = localStorage.getItem(KEY); } catch { /* private mode */ }
  if (MODES.includes(v)) return v;

  const c = cookieMode();
  return MODES.includes(c) ? c : 'system';
};

export const resolve = (mode) => (mode === 'system' ? (mq.matches ? 'dark' : 'light') : mode);

/** Apply a mode to <html>, persist it, and tell the rest of the page. */
export function setTheme(mode, { persist = true } = {}) {
  if (!MODES.includes(mode)) mode = 'system';
  const effective = resolve(mode);
  const root = document.documentElement;

  // Suppress the colour transition during the swap itself.
  root.classList.add('mr-theme-switching');
  root.setAttribute('data-theme', effective);
  root.setAttribute('data-theme-mode', mode);
  window.requestAnimationFrame(() => {
    window.requestAnimationFrame(() => root.classList.remove('mr-theme-switching'));
  });

  if (persist) {
    try { localStorage.setItem(KEY, mode); } catch { /* private mode */ }
    document.cookie = `mr_theme=${mode};path=/;max-age=31536000;samesite=lax`;
    syncToServer(mode);
  }

  document.querySelectorAll('[data-theme-option]').forEach((el) => {
    el.setAttribute('aria-pressed', String(el.dataset.themeOption === mode));
    el.classList.toggle('is-active', el.dataset.themeOption === mode);
  });

  // Charts, maps and canvas widgets redraw on this instead of polling.
  window.dispatchEvent(new CustomEvent('mr:themechange', { detail: { mode, effective } }));
  return effective;
}

/** Best-effort server persistence — never blocks or alerts the user. */
function syncToServer(mode) {
  const token = document.querySelector('meta[name="csrf-token"]')?.content;
  const base = document.querySelector('meta[name="base-url"]')?.content || '/';
  if (!token) return; // guest pages have no session to store against
  fetch(`${base.replace(/\/$/, '')}/settings/theme`, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token, 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify({ theme: mode }),
    keepalive: true,
  }).catch(() => { /* the local choice already applied; server copy is a bonus */ });
}

/** Read the live value of a design token — used by Chart.js so charts follow the theme. */
export const token = (name, fallback = '') =>
  getComputedStyle(document.documentElement).getPropertyValue(`--mr-${name}`).trim() || fallback;

export const chartPalette = () =>
  [1, 2, 3, 4, 5, 6].map((i) => token(`chart-${i}`));

/* Wire the switcher and follow the OS while in "system" mode. */
function init() {
  document.querySelectorAll('[data-theme-option]').forEach((el) => {
    el.addEventListener('click', (e) => {
      e.preventDefault();
      setTheme(el.dataset.themeOption);
    });
  });
  mq.addEventListener('change', () => {
    if (storedMode() === 'system') setTheme('system', { persist: false });
  });
  setTheme(storedMode(), { persist: false });
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
else init();
