/**
 * پنل کشویی فرم — «وقتی روی فرم کلیک می‌شود، در یک پنل جدا باز شود».
 *
 * چرا کشو و نه صفحه جدید: مدیر داخلی معمولاً از فهرست فرم‌ها یا از پرونده
 * پرسنل چند فرم را پشت سر هم پر می‌کند. رفتن به صفحه و برگشتن، context را
 * هر بار از دست می‌دهد. کشو صفحهٔ زیرین را زنده نگه می‌دارد.
 *
 * چرا modal نه: فرم‌های این مجموعه بلندند (قرارداد ۳۱ فیلد دارد). یک modal
 * وسط صفحه روی موبایل عملاً غیرقابل استفاده است؛ کشوی تمام‌قد اسکرول طبیعی
 * دارد و روی موبایل تمام صفحه می‌شود.
 *
 * نکته دسترس‌پذیری: فوکوس هنگام باز شدن به داخل کشو می‌رود و هنگام بستن به
 * دکمه‌ای که آن را باز کرده بازمی‌گردد، و Esc همیشه می‌بندد.
 *
 * پیشرفت تدریجی: هر عنصری با data-form-panel="URL" کار می‌کند. اگر JS
 * نباشد یا خطا بدهد، همان URL یک لینک معتبر است و کاربر به صفحه کامل می‌رود.
 */

import { toastError } from './core.js';
import { enhanceForm } from './form-workspace.js';

let overlay = null;
let panel = null;
let lastTrigger = null;

function build() {
  if (overlay) return;

  overlay = document.createElement('div');
  overlay.className = 'fw-drawer__overlay';
  overlay.hidden = true;

  panel = document.createElement('aside');
  panel.className = 'fw-drawer';
  panel.setAttribute('role', 'dialog');
  panel.setAttribute('aria-modal', 'true');
  panel.setAttribute('aria-label', 'تکمیل فرم');
  panel.hidden = true;

  document.body.append(overlay, panel);

  overlay.addEventListener('click', close);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !panel.hidden) close();
  });
  panel.addEventListener('click', (e) => {
    if (e.target.closest('[data-panel-close]')) close();
  });
}

function skeleton() {
  return `
    <div class="fw-drawer__loading" aria-live="polite">
      <div class="mr-skeleton" style="height:28px;width:60%"></div>
      <div class="mr-skeleton" style="height:16px;width:40%"></div>
      <div class="mr-skeleton" style="height:120px"></div>
      <div class="mr-skeleton" style="height:120px"></div>
    </div>`;
}

export async function openPanel(url, trigger = null) {
  build();
  lastTrigger = trigger;

  panel.innerHTML = skeleton();
  overlay.hidden = false;
  panel.hidden = false;
  // اجازه بده مرورگر یک فریم رندر کند تا انیمیشن باز شدن دیده شود.
  requestAnimationFrame(() => {
    overlay.classList.add('is-open');
    panel.classList.add('is-open');
  });
  document.body.classList.add('fw-drawer-open');

  try {
    const res = await fetch(url, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    });
    if (!res.ok) throw new Error(`دریافت فرم ناموفق بود (${res.status})`);

    panel.innerHTML = await res.text();

    // همان رفتار Workspace: فیلد محاسبه‌شده، پیش‌نمایش امتیاز و ذخیره خودکار.
    const form = panel.querySelector('form.fw-form');
    if (form) {
      enhanceForm(form, { scope: panel, statusEl: panel.querySelector('.fw-saved') });
    }

    (panel.querySelector('input, select, textarea, button') || panel).focus?.();
  } catch (e) {
    panel.innerHTML = `
      <div class="fw-drawer__error">
        <p>${e.message}</p>
        <a class="mr-btn mr-btn--primary" href="${url.replace(/\/panel$/, '')}">باز کردن در صفحه کامل</a>
        <button type="button" class="mr-btn mr-btn--ghost" data-panel-close>بستن</button>
      </div>`;
    toastError(e);
  }
}

export function close() {
  if (!panel || panel.hidden) return;

  // اگر تغییر ذخیره‌نشده‌ای هست، بی‌صدا بسته نشود.
  const dirtyForm = panel.querySelector('form.fw-form');
  if (dirtyForm?.dataset.fwDirty === '1'
      && !window.confirm('تغییرات ذخیره‌نشده‌ای دارید. پنل بسته شود؟')) {
    return;
  }

  overlay.classList.remove('is-open');
  panel.classList.remove('is-open');
  document.body.classList.remove('fw-drawer-open');

  window.setTimeout(() => {
    panel.hidden = true;
    overlay.hidden = true;
    panel.innerHTML = '';
  }, 200);

  lastTrigger?.focus?.();
  lastTrigger = null;
}

/* هر جای صفحه: <button data-form-panel="/admin/forms/submissions/12/panel"> */
document.addEventListener('click', (e) => {
  const trigger = e.target.closest('[data-form-panel]');
  if (!trigger) return;
  e.preventDefault();
  openPanel(trigger.dataset.formPanel, trigger);
});

/* فرم‌هایی که با data-panel-form ارسال می‌شوند (مثلاً «ایجاد و تکمیل») نتیجه
   را در همان کشو باز می‌کنند، به‌جای پرش به صفحه دیگر. */
document.addEventListener('submit', async (e) => {
  const form = e.target.closest('form[data-panel-form]');
  if (!form) return;
  e.preventDefault();

  const submitter = e.submitter;
  submitter?.setAttribute('disabled', 'disabled');
  try {
    const res = await fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
      credentials: 'same-origin',
    });
    const json = await res.json();
    if (!res.ok || json?.success === false) {
      throw new Error(json?.error?.message || 'ایجاد فرم ناموفق بود.');
    }
    openPanel(json.data.panel_url, submitter);
  } catch (err) {
    toastError(err);
  } finally {
    submitter?.removeAttribute('disabled');
  }
});
