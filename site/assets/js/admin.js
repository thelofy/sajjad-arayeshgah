// Admin panel behaviour.
import { $, $$, api, fa, money } from './lib.js';

const shell = $('[data-adm]');
const burger = $('[data-adm-burger]');
if (burger && shell) {
  burger.addEventListener('click', () => shell.classList.toggle('is-open'));
  document.addEventListener('click', e => { if (shell.classList.contains('is-open') && !e.target.closest('.adm-side, [data-adm-burger]')) shell.classList.remove('is-open'); });
}
$$('[data-flash]').forEach(a => setTimeout(() => { a.style.transition = 'opacity .4s'; a.style.opacity = '0'; setTimeout(() => a.remove(), 450); }, 6000));
document.addEventListener('submit', e => { const m = e.target.dataset && e.target.dataset.confirm; if (m && !confirm(m)) e.preventDefault(); }, true);
$$('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form && el.form.requestSubmit()));
// Format Toman inputs with separators as you type.
$$('[data-money]').forEach(i => {
  const f = () => { const n = i.value.replace(/[^\d۰-۹]/g, '').replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)); i.value = n ? (+n).toLocaleString('en-US') : ''; };
  i.addEventListener('input', f); f();
});

// ---------- new booking (walk-in / phone) ----------
const nb = $('[data-adm-booking]');
if (nb) {
  const info = $('[data-cust-info]', nb), slotsBox = $('[data-free-slots]', nb), sum = $('[data-sum]', nb);
  const timeIn = $('[name=time]', nb), dateIn = $('[name=date]', nb), staffIn = $('[name=staff]', nb);
  const svc = () => $$('[name="services[]"]:checked', nb).map(c => c.value);
  let lookT;
  $('[data-cust-lookup]', nb).addEventListener('input', e => {
    clearTimeout(lookT);
    const v = e.target.value.trim();
    if (v.replace(/\D/g, '').length < 10) { info.textContent = ''; return; }
    lookT = setTimeout(async () => {
      const j = await api('admin/api/customer?mobile=' + encodeURIComponent(v));
      if (!j.ok || !j.found) { info.textContent = 'مشتری جدید؛ با ثبت نوبت پرونده‌اش ساخته می‌شود.'; return; }
      const u = j.user;
      const nameIn = $('[name=name]', nb);
      if (!nameIn.value && u.name) nameIn.value = u.name;
      info.innerHTML = '';
      const p = document.createElement('p');
      p.textContent = (u.name || 'بی‌نام') + '، ' + fa(u.visits_count) + ' مراجعه' + (+u.no_show_count ? '، ' + fa(u.no_show_count) + ' بار نیامده' : '') + (j.last ? '، آخرین: ' + j.last.label : '') + (u.admin_note ? '، ' + u.admin_note : '');
      info.append(p);
      if (j.style) { const s = document.createElement('p'); s.textContent = 'استایل: ' + j.style; info.append(s); }
      if (j.last && !svc().length) {
        const b = document.createElement('button');
        b.type = 'button'; b.className = 'btn btn--xs btn--ghost mt-2'; b.textContent = 'همان خدمات دفعه قبل';
        b.addEventListener('click', () => { j.last.services.forEach(id => { const c = $('[name="services[]"][value="' + id + '"]', nb); if (c) c.checked = true; }); loadSlots(); });
        info.append(b);
      }
    }, 350);
  });
  async function loadSlots() {
    const ids = svc();
    const mins = $$('[name="services[]"]:checked', nb).reduce((a, c) => a + +c.dataset.min, 0);
    sum.textContent = ids.length ? 'مدت تقریبی: ' + fa(mins) + ' دقیقه' : '';
    if (!ids.length) { slotsBox.innerHTML = '<span class="hint-s">خدمت را انتخاب کنید.</span>'; return; }
    slotsBox.innerHTML = '<span class="hint-s">در حال بارگذاری…</span>';
    const j = await api('admin/api/slots?services=' + ids.join(',') + '&date=' + dateIn.value + (+staffIn.value ? '&staff=' + staffIn.value : ''));
    $('[data-date-fa]', nb).textContent = j.label || '';
    slotsBox.innerHTML = '';
    if (!j.ok || !j.slots.length) { slotsBox.innerHTML = '<span class="hint-s">' + (j.error || 'ساعت آزادی نیست؛ می‌توانید ساعت را دستی وارد کنید.') + '</span>'; return; }
    j.slots.forEach(s => {
      const b = document.createElement('button');
      b.type = 'button'; b.className = 'chip'; b.textContent = s.label;
      b.setAttribute('aria-pressed', String(timeIn.value === s.time));
      b.addEventListener('click', () => {
        timeIn.value = s.time;
        if (!+staffIn.value) staffIn.value = String(s.staff[0]);
        $$('.chip', slotsBox).forEach(x => x.setAttribute('aria-pressed', String(x === b)));
      });
      slotsBox.append(b);
    });
  }
  $$('[name="services[]"]', nb).forEach(c => c.addEventListener('change', loadSlots));
  dateIn.addEventListener('change', loadSlots);
  staffIn.addEventListener('change', loadSlots);
  $$('[name=when]', nb).forEach(r => r.addEventListener('change', () => {
    const now = $('[name=when]:checked', nb).value === 'now';
    $('[data-when-at]', nb).style.display = now ? 'none' : '';
  }));
  if (svc().length) loadSlots();
}

// ---------- QR codes for chairs ----------
const qrs = $$('[data-qr]');
if (qrs.length) {
  import('./vendor/qrcode.js').then(() => {
    qrs.forEach(el => {
      const q = window.qrcode(0, 'M');
      q.addData(el.dataset.qr);
      q.make();
      el.innerHTML = q.createSvgTag({ cellSize: 6, margin: 2, scalable: true });
    });
  }).catch(() => qrs.forEach(el => { el.textContent = el.dataset.qr; }));
}

$$('[data-print]').forEach(b => b.addEventListener('click', () => window.print()));

// ---------- settings: SMS driver fields ----------
const drv = $('[data-sms-driver]');
if (drv) {
  const sync = () => $$('[data-drivers]').forEach(el => { el.hidden = !el.dataset.drivers.split(' ').includes(drv.value); });
  drv.addEventListener('change', sync); sync();
}

// ---------- staff hours editor: copy a row to all days ----------
$$('[data-copy-hours]').forEach(b => b.addEventListener('click', () => {
  const src = b.closest('tr');
  const vals = $$('input', src).map(i => i.type === 'checkbox' ? i.checked : i.value);
  $$('[data-hours-row]').forEach(tr => { if (tr === src) return; $$('input', tr).forEach((i, k) => { if (i.type === 'checkbox') i.checked = vals[k]; else i.value = vals[k]; }); });
}));

export { money };
