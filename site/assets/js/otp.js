// One-time-code sign-in. Used by the login page and (via mountOtp) inline in the booking wizard.
import { api, fa, en } from './lib.js';

/** Wire an OTP box. opts.onDone(user) runs after a successful sign-in; without it the page redirects. */
export function mountOtp(root, opts = {}) {
  const send = root.querySelector('[data-otp-send]');
  const verify = root.querySelector('[data-otp-verify]');
  const errs = root.querySelectorAll('[data-otp-err]');
  const resend = root.querySelector('[data-otp-resend]');
  const nameBox = root.querySelector('[data-otp-name]');
  let mobile = (root.querySelector('[data-otp-mobile]') || {}).value || '';
  let timer;
  const err = (form, m) => { const e = form.querySelector('[data-otp-err]'); if (e) e.textContent = m || ''; };
  const busy = (form, on) => { const b = form.querySelector('button:not([type=button])'); if (b) b.classList.toggle('is-loading', on); };

  const countdown = sec => {
    if (!resend) return;
    clearInterval(timer);
    resend.disabled = true;
    const tick = () => {
      resend.textContent = sec > 0 ? 'ارسال دوباره (' + fa(sec) + ')' : 'ارسال دوباره';
      if (sec-- <= 0) { clearInterval(timer); resend.disabled = false; }
    };
    tick(); timer = setInterval(tick, 1000);
  };

  async function doSend() {
    err(send, '');
    const m = en(send.querySelector('[name=mobile]').value).replace(/\D/g, '');
    if (!/^(0098|98|0)?9\d{9}$/.test(m)) { err(send, 'شماره موبایل را درست وارد کن (مثل ۰۹۱۲۱۲۳۴۵۶۷).'); return; }
    busy(send, true);
    const j = await api('auth/send', { method: 'POST', data: { mobile: m } });
    busy(send, false);
    // "Previous code still valid" (429) still moves on to the code step.
    const stillValid = !j.ok && j.status === 429 && /معتبر/.test(j.error || '');
    if (!j.ok && !stillValid) { err(send, j.error); return; }
    mobile = m;
    verify.querySelector('[data-otp-mobile]').value = m;
    const to = verify.querySelector('[data-otp-to]');
    const ten = m.slice(-10);
    if (to) to.textContent = fa('0' + ten.slice(0, 3) + '***' + ten.slice(-4));
    if (stillValid) err(verify, j.error);
    if (nameBox) nameBox.classList.toggle('hide', !j.is_new);
    send.classList.add('hide'); verify.classList.remove('hide');
    const code = verify.querySelector('[name=code]');
    if (j.debug_code) { code.value = j.debug_code; code.placeholder = j.debug_code; }
    code.focus();
    countdown(j.ttl ? Math.min(60, j.ttl) : 60);
  }

  send.addEventListener('submit', e => { e.preventDefault(); doSend(); });
  resend && resend.addEventListener('click', () => { send.classList.remove('hide'); verify.classList.add('hide'); doSend(); });
  const edit = root.querySelector('[data-otp-edit]');
  edit && edit.addEventListener('click', () => { verify.classList.add('hide'); send.classList.remove('hide'); send.querySelector('[name=mobile]').focus(); });

  const codeIn = verify.querySelector('[name=code]');
  codeIn.addEventListener('input', () => {
    codeIn.value = en(codeIn.value).replace(/\D/g, '').slice(0, 5);
    if (codeIn.value.length === 5 && (!nameBox || nameBox.classList.contains('hide'))) verify.requestSubmit();
  });

  verify.addEventListener('submit', async e => {
    e.preventDefault();
    err(verify, '');
    if (codeIn.value.length !== 5) { err(verify, 'کد ۵ رقمی را کامل وارد کن.'); return; }
    busy(verify, true);
    const data = { mobile, code: codeIn.value };
    const nm = verify.querySelector('[name=name]');
    if (nm && nm.value.trim()) data.name = nm.value.trim();
    const j = await api('auth/verify', { method: 'POST', data });
    busy(verify, false);
    if (!j.ok) { err(verify, j.error); codeIn.select(); return; }
    // The session id changed at sign-in: refresh every CSRF field on the page.
    document.querySelectorAll('input[name="_token"]').forEach(i => { i.value = j.csrf; });
    if (opts.onDone) opts.onDone(j.user); else location.href = j.redirect;
  });
}

const page = document.querySelector('[data-otp-page]');
if (page) mountOtp(page);
