// Shared helpers (no side effects) for app.js, booking.js and otp.js.
export const $ = (s, r = document) => r.querySelector(s);
export const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const BASE = new URL('../../', import.meta.url).pathname.replace(/\/$/, '');
export const url = p => BASE + '/' + String(p).replace(/^\//, '');
export const csrf = () => ($('input[name="_token"]') || {}).value || '';
export const fa = s => String(s).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
export const en = s => String(s).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));

export async function api(path, { method = 'GET', data = null } = {}) {
  const opt = { method, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' };
  if (data) {
    const fd = data instanceof FormData ? data : Object.entries(data).reduce((f, [k, v]) => {
      if (Array.isArray(v)) v.forEach(x => f.append(k + '[]', x)); else if (v !== null && v !== undefined) f.append(k, v);
      return f;
    }, new FormData());
    if (!fd.has('_token')) fd.append('_token', csrf());
    opt.body = fd;
  }
  const r = await fetch(url(path), opt);
  let j;
  try { j = await r.json(); } catch { j = { ok: false, error: 'خطا در ارتباط با سرور. دوباره امتحان کنید.' }; }
  j.status = r.status;
  return j;
}

export function toast(msg, type = 'ok') {
  let box = $('.flashes');
  if (!box) { box = document.createElement('div'); box.className = 'flashes'; box.setAttribute('role', 'status'); box.setAttribute('aria-live', 'polite'); document.body.append(box); }
  const a = document.createElement('div');
  a.className = 'alert alert--' + (type === 'ok' ? 'ok' : type === 'error' ? 'error' : 'warn');
  a.textContent = msg;
  box.append(a);
  setTimeout(() => a.remove(), 5000);
}

/** 120000 -> "۱۲۰٬۰۰۰ تومان" */
export const money = n => fa(Math.round(n).toLocaleString('en-US').replace(/,/g, '٬')) + ' تومان';

