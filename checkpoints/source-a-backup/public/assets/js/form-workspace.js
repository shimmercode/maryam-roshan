/**
 * Form Workspace behaviour.
 *
 * Three jobs, all of which mirror something the server also does — the client
 * copy is for feedback speed only, never for truth:
 *   1. live computed fields (the server recomputes on save and wins)
 *   2. live weighted score preview
 *   3. autosave of drafts, with honest status text
 *
 * The formula evaluator here is the same restricted arithmetic as
 * FormCalculator on the server: identifiers, numbers, + - * / and parens.
 * Nothing is eval()'d.
 */

import { post, toast, toFa, applyFieldErrors, ApiError } from './core.js';

/**
 * Attach the workspace behaviour to one form element.
 *
 * Exported because the same form now renders in two places: the full-page
 * Form Workspace and the slide-over panel. Two copies of this logic would
 * drift, and the drifting half is always the one the staff actually use.
 *
 * @param {HTMLFormElement} form
 * @param {{statusEl?: HTMLElement|null, scope?: ParentNode}} [opts]
 */
export function enhanceForm(form, opts = {}) {
  if (!form || form.dataset.fwEnhanced === '1') return;
  form.dataset.fwEnhanced = '1';
  const scope = opts.scope || document;
  const statusEl = opts.statusEl !== undefined
    ? opts.statusEl
    : (document.getElementById('autosaveStatus') || form.querySelector('.fw-saved'));
  const interval = Number(form.dataset.autosave || 0);

  /* ------------------------------------------------ computed fields */

  const computedInputs = [...form.querySelectorAll('input[data-computed]')];

  /** Current numeric value of every named field, for formula substitution. */
  function collectValues() {
    const values = {};
    for (const el of form.elements) {
      if (!el.name) continue;
      const key = el.name.replace(/\[\]$/, '');
      if (el.type === 'checkbox' && !el.name.endsWith('[]')) {
        values[key] = el.checked ? 1 : 0;
      } else if (el.type === 'radio') {
        if (el.checked) values[key] = Number(el.value) || 0;
      } else {
        const n = Number(toEnDigits(el.value));
        values[key] = Number.isFinite(n) ? n : 0;
      }
    }
    return values;
  }

  const toEnDigits = (s) =>
    String(s ?? '').replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/,/g, '');

  /** Restricted arithmetic evaluator — mirrors the PHP one. */
  function evaluate(formula, values) {
    const substituted = formula.replace(/[A-Za-z_][A-Za-z0-9_]*/g, (name) => {
      const v = values[name];
      return Number.isFinite(v) ? String(v) : '0';
    });
    if (!/^[0-9+\-*/(). ]+$/.test(substituted)) return null;
    const compact = substituted.replace(/\s/g, '');
    if (compact.includes('()') || /[0-9)]\(/.test(compact) || /\)[0-9]/.test(compact)) return null;
    try {
      // Function() over a string already proven to contain only arithmetic.
      // eslint-disable-next-line no-new-func
      const result = Function(`"use strict";return (${substituted});`)();
      return Number.isFinite(result) ? Math.round(result * 10000) / 10000 : null;
    } catch {
      return null;
    }
  }

  function refreshComputed() {
    if (!computedInputs.length) return;
    // Two passes so a computed field may depend on another one.
    for (let pass = 0; pass < 2; pass++) {
      const values = collectValues();
      for (const input of computedInputs) {
        const result = evaluate(input.dataset.formula || '', values);
        input.value = result === null ? '' : String(result);
      }
    }
  }

  /* ------------------------------------------------- score preview */

  const scoreInputs = [...form.querySelectorAll('input[data-score]')];
  const percentEl = scope.querySelector('#scorePercent') || form.querySelector('.fw-score-total__value');
  const earnedEl = scope.querySelector('#scoreEarned');
  const barEl = scope.querySelector('#scoreBar');

  function refreshScore() {
    if (!scoreInputs.length || !percentEl) return;
    let totalWeight = 0;
    let earned = 0;

    for (const input of scoreInputs) {
      const weight = Number(input.dataset.weight) || 0;
      if (weight <= 0) continue;
      const min = Number(input.dataset.min) || 0;
      const max = Number(input.dataset.max) || 100;
      const raw = Number(toEnDigits(input.value));
      const span = max - min;
      const ratio = !Number.isFinite(raw) || span <= 0
        ? 0
        : Math.max(0, Math.min(1, (raw - min) / span));
      totalWeight += weight;
      earned += ratio * weight;
    }

    const percent = totalWeight > 0 ? (earned / totalWeight) * 100 : 0;
    percentEl.textContent = `${toFa(percent.toFixed(1))}٪`;
    if (earnedEl) earnedEl.textContent = toFa(earned.toFixed(1));
    if (barEl) barEl.style.width = `${percent}%`;
  }

  form.addEventListener('input', () => { refreshComputed(); refreshScore(); });
  form.addEventListener('change', () => { refreshComputed(); refreshScore(); });
  refreshComputed();
  refreshScore();

  /* --------------------------------------------------------- autosave */

  let dirty = false;
  let saving = false;
  let timer = null;

  form.addEventListener('input', () => {
    dirty = true;
    // خوانده می‌شود توسط کشوی فرم، تا بسته شدن اتفاقی کار نیمه‌تمام را نبرد.
    form.dataset.fwDirty = '1';
    setStatus('تغییرات ذخیره‌نشده', '');
  });

  function setStatus(text, state) {
    if (!statusEl) return;
    statusEl.textContent = text;
    statusEl.className = `fw-saved ${state}`;
  }

  async function autosave() {
    if (!dirty || saving) return;
    saving = true;
    setStatus('در حال ذخیره…', 'is-saving');

    const body = new FormData(form);
    body.set('draft', '1'); // autosave is ALWAYS a draft: it must never trip
                            // "required" validation while someone is typing.
    try {
      const res = await post(form.action, body);
      dirty = false;
      form.dataset.fwDirty = '0';
      setStatus(`ذخیره خودکار در ${toFa(res?.saved_at ?? '')}`, 'is-saved');
      clearFieldErrors();
    } catch (e) {
      // A failed autosave must be visible but must not steal focus or nag.
      setStatus('ذخیره خودکار ناموفق بود — تغییرات شما هنوز در صفحه است', 'is-failed');
      if (e instanceof ApiError && e.status === 422) {
        applyFieldErrors(form, e.details);
      }
    } finally {
      saving = false;
    }
  }

  if (interval > 0) {
    timer = setInterval(autosave, interval * 1000);
    // Save on the way out too — closing a tab is the commonest way to lose work.
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'hidden') autosave();
    });
  }

  function clearFieldErrors() {
    form.querySelectorAll('.mr-error.is-visible').forEach((el) => {
      el.classList.remove('is-visible');
      el.textContent = '';
      el.closest('.fw-field')?.classList.remove('has-error');
    });
  }

  // A normal submit is a deliberate save: stop the timer and let it through.
  form.addEventListener('submit', () => {
    dirty = false;
    form.dataset.fwDirty = '0';
    if (timer) clearInterval(timer);
  });

  // Warn before losing unsaved edits.
  window.addEventListener('beforeunload', (e) => {
    if (!dirty || !form.isConnected) return;
    e.preventDefault();
    e.returnValue = '';
  });
}

/* The full-page Workspace wires itself up; the panel calls enhanceForm()
   itself after injecting its fragment. */
const pageForm = document.getElementById('formWorkspace');
if (pageForm) enhanceForm(pageForm);
