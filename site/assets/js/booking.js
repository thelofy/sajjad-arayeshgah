// Booking wizard (book) and the reschedule picker (account/bookings/{code}/move).
import { $, $$, api, fa, toast, url } from './lib.js';

const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const PERIODS = ['صبح و ظهر', 'عصر', 'شب'];

/** Day strip + slot grid, shared by the wizard and the move page. */
function picker({ daysEl, slotsEl, getQuery, onPick, people = () => 1, onDay = () => {}, keep = () => true, showOff = true }) {
  let day = '', slots = [], dayLabel = '';
  async function loadDays(pref) {
    daysEl.innerHTML = '<p class="muted">در حال یافتن روزهای خالی…</p>';
    slotsEl.innerHTML = '';
    const j = await api('api/dates?' + getQuery());
    if (!j.ok) { daysEl.innerHTML = '<p class="empty">' + esc(j.error) + '</p>'; return; }
    daysEl.innerHTML = '';
    j.dates.forEach(d => {
      const b = document.createElement('button');
      b.type = 'button'; b.className = 'day'; b.dataset.date = d.date;
      b.disabled = !d.free;
      b.setAttribute('role', 'option');
      b.setAttribute('aria-label', d.label + (d.free ? '' : '، پر یا تعطیل'));
      b.innerHTML = '<small>' + esc(d.label === 'امروز' || d.label === 'فردا' ? d.label : d.dow) + '</small><strong>' + esc(d.day) + '</strong><small>' + esc(d.holiday ? 'تعطیل' : d.month) + '</small>';
      b.addEventListener('click', () => selectDay(d.date));
      daysEl.append(b);
    });
    const first = j.dates.find(d => d.free);
    const target = (pref && j.dates.find(d => d.date === pref && d.free)) ? pref : (first && first.date);
    if (target) await selectDay(target); else slotsEl.innerHTML = '<p class="empty" style="grid-column:1/-1">در این بازه وقت خالی نیست.</p>';
  }
  async function selectDay(date, prefTime) {
    day = date;
    $$('.day', daysEl).forEach(b => { const on = b.dataset.date === date; b.classList.toggle('is-on', on); b.setAttribute('aria-selected', String(on)); });
    const cur = $('.day.is-on', daysEl); cur && cur.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    slotsEl.innerHTML = '<p class="muted" style="grid-column:1/-1">در حال بارگذاری ساعت‌ها…</p>';
    onPick(null);
    const j = await api('api/slots?' + getQuery() + '&date=' + date);
    if (day !== date) return; // a newer click won
    slots = j.ok ? j.slots : [];
    dayLabel = j.ok ? j.label : '';
    render(prefTime);
    onDay(date, slots);
  }
  function render(prefTime) {
    slotsEl.innerHTML = '';
    const n = people();
    const fits = slots.filter(s => s.staff.length >= n);
    const list = fits.filter(keep);
    if (!list.length) {
      const why = !slots.length ? 'این روز پر است. روز دیگری را امتحان کن.'
        : !fits.length ? 'برای ' + fa(n) + ' نفر در این روز صندلی هم‌زمان خالی نیست.'
        : 'در این روز ساعت مناسبی نیست. روز دیگری را امتحان کن.';
      slotsEl.innerHTML = '<p class="empty" style="grid-column:1/-1">' + why + '</p>'; return;
    }
    let period = '';
    list.forEach(s => {
      if (s.period !== period) { period = s.period; const h = document.createElement('p'); h.className = 'slot-period'; h.textContent = period; slotsEl.append(h); }
      const b = document.createElement('button');
      b.type = 'button'; b.className = 'slot'; b.dataset.time = s.time;
      b.setAttribute('aria-pressed', 'false');
      b.innerHTML = esc(s.label) + (s.off && showOff ? '<span class="off">' + fa(s.off) + '٪</span>' : '');
      if (s.off && showOff) b.setAttribute('aria-label', s.label + '، ' + fa(s.off) + ' درصد تخفیف');
      b.addEventListener('click', () => pick(s));
      slotsEl.append(b);
    });
    if (prefTime) { const s = list.find(x => x.time === prefTime); if (s) pick(s); }
  }
  function pick(s) {
    $$('.slot', slotsEl).forEach(b => { const on = b.dataset.time === s.time; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', String(on)); });
    onPick({ date: day, dayLabel, ...s });
  }
  return { loadDays, selectDay, rerender: () => render(), pickTime: t => render(t), get day() { return day; } };
}

// ======================================================================
// Wizard
// ======================================================================
const W = $('[data-wizard]');
if (W) {
  const init = JSON.parse($('#wiz-data').textContent);
  const S = {
    step: 1, services: new Set(init.services), staff: init.staff || 0, staffChosen: false, staffList: [],
    slot: null, prefDate: init.date, prefTime: init.time, user: init.user, quote: null, relatedFor: '',
  };
  const ids = () => [...S.services].join(',');
  const guests = () => $$('[data-guests] input', W).map(i => i.value.trim()).filter(Boolean);
  const people = () => 1 + guests().length;
  const staffName = id => (S.staffList.find(s => s.id === id) || {}).name || '';
  const effStaff = () => S.staff || (S.slot && S.slot.staff[0]) || (S.staffList[0] && S.staffList[0].id) || 0;

  const steps = $$('[data-step]', W);
  const tabs = $$('[data-tab]', W);
  const prev = $('[data-prev]', W), next = $('[data-next]', W);

  function canLeave(n) {
    if (n === 1 && !S.services.size) return 'حداقل یک خدمت انتخاب کن.';
    if (n === 2 && !S.staffChosen) return 'یک آرایشگر یا «اولین وقت آزاد» را انتخاب کن.';
    if (n === 3 && !S.slot) return 'یک ساعت انتخاب کن.';
    return '';
  }
  function go(n) {
    if (n > S.step) { for (let i = S.step; i < n; i++) { const m = canLeave(i); if (m) { toast(m, 'warn'); return; } } }
    S.step = n;
    steps.forEach(s => s.classList.toggle('is-on', +s.dataset.step === n));
    tabs.forEach(t => { const k = +t.dataset.tab; t.classList.toggle('is-on', k === n); t.classList.toggle('is-done', k < n); });
    prev.hidden = n === 1;
    next.hidden = n === 5;
    // Jump (not smooth: the next step's content loads and changes height mid-animation) to the stepper, below the sticky nav.
    const nav = document.querySelector('.nav');
    const y = W.getBoundingClientRect().top + scrollY - (nav ? nav.offsetHeight : 0) - 12;
    if (y < scrollY) window.scrollTo({ top: Math.max(0, y), behavior: 'auto' });
    if (n === 2) loadStaff();
    if (n === 3) days.loadDays(S.slot ? S.slot.date : S.prefDate);
    if (n === 4) loadRelated();
    if (n === 5) enterConfirm();
    summary();
  }
  prev.addEventListener('click', () => go(S.step - 1));
  next.addEventListener('click', () => go(S.step + 1));
  tabs.forEach(t => { t.style.cursor = 'pointer'; t.addEventListener('click', () => { if (+t.dataset.tab < S.step) go(+t.dataset.tab); }); });

  // ---- 1: services
  // Browsers restore checkbox state on reload without a change event: make the page match our state.
  $$('input[name=svc]', W).forEach(c => { c.checked = S.services.has(+c.value); });
  $$('input[name=svc]', W).forEach(c => c.addEventListener('change', () => {
    c.checked ? S.services.add(+c.value) : S.services.delete(+c.value);
    S.staffChosen = false; S.slot = null; S.quote = null; S.staffList = [];
    summary();
  }));

  // ---- 2: staff
  async function loadStaff() {
    const box = $('[data-staff-list]', W);
    box.innerHTML = '<p class="empty">در حال بارگذاری…</p>';
    const j = await api('api/staff?services=' + ids());
    S.staffList = j.ok ? j.staff : [];
    if (!S.staffList.length) { box.innerHTML = '<p class="empty">هیچ آرایشگری همه این خدمات را با هم انجام نمی‌دهد. یکی از خدمات را بردار.</p>'; return; }
    const prices = S.staffList.map(s => s.price);
    const range = Math.min(...prices) === Math.max(...prices) ? S.staffList[0].price_label : 'از ' + S.staffList.find(s => s.price === Math.min(...prices)).price_label;
    let h = '<label class="opt opt--staff"><input type="radio" name="staff" value="0"><span class="opt__any" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M13 2 4 14h7l-1 8 9-12h-7z"/></svg></span><span class="opt__main"><span class="opt__title">اولین وقت آزاد</span><span class="opt__desc" style="display:block">هر آرایشگری که زودتر خالی است</span></span><span class="opt__side">' + esc(range) + '</span></label>';
    S.staffList.forEach(s => {
      h += '<label class="opt opt--staff"><input type="radio" name="staff" value="' + s.id + '"><img src="' + esc(s.photo) + '" alt="" width="56" height="56" loading="lazy"><span class="opt__main"><span class="opt__title">' + esc(s.name) + '</span><span class="opt__desc" style="display:block">' + esc([s.title, s.rating_label ? '★ ' + s.rating_label : ''].filter(Boolean).join('، ')) + '</span></span><span class="opt__side">' + esc(s.price_label) + '<small>' + esc(s.duration_label) + '</small></span></label>';
    });
    box.innerHTML = h;
    const pre = S.staffList.some(s => s.id === S.staff) ? S.staff : (S.staffChosen ? 0 : null);
    if (pre !== null) { const r = $('input[value="' + pre + '"]', box); if (r) { r.checked = true; S.staffChosen = true; } }
    $$('input[name=staff]', box).forEach(r => r.addEventListener('change', () => {
      S.staff = +r.value; S.staffChosen = true; S.slot = null; summary(); quote();
      setTimeout(() => go(3), 180);
    }));
  }

  // ---- 3: day/time
  const days = picker({
    daysEl: $('[data-days]', W), slotsEl: $('[data-slots]', W),
    getQuery: () => 'services=' + ids() + (S.staff ? '&staff=' + S.staff : ''),
    people,
    onPick: s => { S.slot = s; if (s) { S.prefDate = s.date; S.prefTime = ''; } summary(); if (s) quote(); },
    onDay: (date, slots) => {
      $('[data-waitlist]', W).classList.toggle('hide', slots.length > 4);
      if (S.prefTime && date === S.prefDate) { const t = S.prefTime; S.prefTime = ''; days.pickTime(t); }
    },
  });
  $('[data-waitlist-join]', W).addEventListener('click', async e => {
    const j = await api('waitlist/join', { method: 'POST', data: { services: ids(), staff: S.staff || '', date: days.day } });
    if (j.login) { toast('برای لیست انتظار اول وارد شو؛ بعد از ورود دوباره همین دکمه را بزن.', 'warn'); go(5); return; }
    toast(j.ok ? j.message : j.error, j.ok ? 'ok' : 'error');
    if (j.ok) e.target.disabled = true;
  });

  // ---- 4: details
  const gBox = $('[data-guests]', W), gAdd = $('[data-guest-add]', W);
  if (gAdd) gAdd.addEventListener('click', () => {
    if (people() >= init.maxGroup && $$('input', gBox).length >= init.maxGroup - 1) return;
    const row = document.createElement('div');
    row.className = 'guest-row';
    const n = $$('input', gBox).length + 1;
    row.innerHTML = '<input class="input" maxlength="60" placeholder="نام همراه ' + fa(n) + '" aria-label="نام همراه ' + fa(n) + '"><button type="button" class="btn btn--ghost" aria-label="حذف همراه">×</button>';
    row.lastChild.addEventListener('click', () => { row.remove(); gAdd.hidden = false; afterGuests(); });
    $('input', row).addEventListener('change', afterGuests);
    gBox.append(row);
    $('input', row).focus();
    if ($$('input', gBox).length >= init.maxGroup - 1) gAdd.hidden = true;
  });
  function afterGuests() {
    if (S.slot && S.slot.staff.length < people()) toast('در ساعت انتخابی فقط ' + fa(S.slot.staff.length) + ' صندلی هم‌زمان خالی است. ساعت را عوض کن.', 'warn');
    summary(); quote();
  }
  async function loadRelated() {
    if (!init.shop || S.relatedFor === ids()) return;
    S.relatedFor = ids();
    const j = await api('api/related?services=' + ids());
    const box = $('[data-upsell]', W);
    if (!j.ok || !j.products.length) { $('[data-upsell-box]', W).classList.add('hide'); return; }
    box.innerHTML = j.products.map(p => '<label class="opt"><input type="checkbox" name="products" value="' + p.id + '">' + (p.image ? '<img src="' + esc(p.image) + '" alt="" width="64" height="64" loading="lazy">' : '') + '<span class="opt__main"><span class="opt__title">' + esc(p.name) + '</span></span><span class="opt__side">' + esc(p.price_label) + '</span></label>').join('');
    $('[data-upsell-box]', W).classList.remove('hide');
  }
  $('[data-coupon-apply]', W).addEventListener('click', () => quote(true));
  $('#w-coupon').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); quote(true); } });

  // ---- price quote
  let qSeq = 0;
  async function quote(showCoupon = false) {
    const st = effStaff();
    if (!S.services.size || !st) return;
    const my = ++qSeq;
    const d = { services: ids(), staff: st, people: people(), coupon: $('#w-coupon').value.trim() };
    if (S.slot) { d.date = S.slot.date; d.time = S.slot.time; }
    const j = await api('api/quote', { method: 'POST', data: d });
    if (my !== qSeq) return;
    if (!j.ok) { if (showCoupon) toast(j.error, 'error'); return; }
    S.quote = j;
    const cm = $('[data-coupon-msg]', W);
    cm.textContent = j.coupon_msg || '';
    cm.style.color = j.coupon_msg ? (j.coupon_ok ? 'var(--ok)' : 'var(--bad)') : '';
    summary();
  }

  // ---- summary
  const set = (sel, v) => { const el = $(sel, W); if (el) el.textContent = v; };
  const row = (name, on) => $$('[data-row-' + name + ']', W).forEach(el => el.classList.toggle('hide', !on));
  function summary() {
    const names = [...S.services].map(id => (init.catalog[id] || {}).name).filter(Boolean);
    set('[data-sum-services]', names.length ? names.join('، ') : '—');
    set('[data-sum-staff]', S.staffChosen ? (S.staff ? staffName(S.staff) : (S.slot ? staffName(S.slot.staff[0]) + ' (اولین آزاد)' : 'اولین وقت آزاد')) : '—');
    set('[data-sum-time]', S.slot ? S.slot.dayLabel + '، ساعت ' + S.slot.label : '—');
    const q = S.quote;
    const mins = [...S.services].reduce((a, id) => a + ((init.catalog[id] || {}).min || 0), 0);
    set('[data-sum-duration]', q ? q.duration_label : (mins ? fa(mins) + ' دقیقه' : '—'));
    row('people', people() > 1); set('[data-sum-people]', fa(people()) + ' نفر');
    row('covered', q && q.covered > 0); q && set('[data-sum-covered]', '−' + q.covered_label);
    row('off', q && q.off > 0); q && set('[data-sum-off]', '−' + q.off_label + ' (' + fa(q.off_pct) + '٪)');
    row('disc', q && q.discount > 0); q && set('[data-sum-disc]', '−' + q.discount_label);
    const fallback = [...S.services].reduce((a, id) => a + ((init.catalog[id] || {}).price || 0), 0);
    set('[data-sum-total]', q ? q.total_label : (fallback ? fa(fallback.toLocaleString('en-US').replace(/,/g, '٬')) + ' تومان' : '—'));
    row('deposit', q && q.deposit > 0); q && set('[data-sum-deposit]', q.deposit_label);
    $('[data-deposit-note]', W).classList.toggle('hide', !(q && q.deposit > 0));
    // Mini summary next to "continue" (sticky on phones): count · duration · total.
    const n = S.services.size;
    set('[data-mini]', q ? 'جمع: ' + q.total_label : (n ? fa(mins) + ' دقیقه، ' + fa(fallback.toLocaleString('en-US').replace(/,/g, '٬')) + ' تومان' : ''));
    // wallet option
    const wb = $('[data-wallet-box]', W);
    const canWallet = S.user && q && q.deposit > 0 && q.wallet > 0;
    wb.classList.toggle('hide', !canWallet);
    if (canWallet) set('[data-wallet-label]', 'موجودی ' + q.wallet_label);
    $('[data-submit]', W).textContent = q && q.deposit > 0 && !(canWallet && $('[name=use_wallet]', W).checked && q.wallet >= q.deposit) ? 'پرداخت بیعانه و ثبت نوبت' : 'ثبت نوبت';
  }
  $('[name=use_wallet]', W).addEventListener('change', summary);

  // ---- 5: confirm & login
  let otpMounted = false;
  async function enterConfirm() {
    const lb = $('[data-login-box]', W), cb = $('[data-confirm-box]', W);
    if (!S.user) {
      lb.classList.remove('hide'); cb.classList.add('hide');
      if (!otpMounted) {
        otpMounted = true;
        const { mountOtp } = await import('./otp.js');
        mountOtp($('[data-otp]', lb), { onDone: u => {
          S.user = u;
          lb.classList.add('hide'); cb.classList.remove('hide');
          $('[data-name-box]', W).classList.toggle('hide', !u.needs_name);
          toast('وارد شدی. حالا نوبت را ثبت کن.');
          quote();
        } });
      }
      setTimeout(() => $('#wo-mobile').focus(), 60);
    } else {
      lb.classList.add('hide'); cb.classList.remove('hide');
      $('[data-name-box]', W).classList.toggle('hide', !!S.user.name);
    }
    quote();
  }

  const submitBtn = $('[data-submit]', W);
  submitBtn.addEventListener('click', async () => {
    const errEl = $('[data-submit-err]', W);
    errEl.textContent = '';
    for (let i = 1; i <= 3; i++) { const m = canLeave(i); if (m) { errEl.textContent = m; go(i); return; } }
    if (!$('[data-agree]', W).checked) { errEl.textContent = 'برای ثبت نوبت قوانین را بپذیر.'; return; }
    const nameIn = $('#w-name');
    if (!$('[data-name-box]', W).classList.contains('hide') && nameIn.value.trim().length < 2) { errEl.textContent = 'نامت را بنویس.'; nameIn.focus(); return; }
    const data = {
      services: ids(), staff: S.staff || S.slot.staff[0], date: S.slot.date, time: S.slot.time,
      drink: ($('[name=drink]:checked', W) || {}).value || '', mode: ($('[name=mode]:checked', W) || {}).value || '',
      note: $('#w-note').value, coupon: $('#w-coupon').value.trim(), style: init.style || '',
      guests: guests(), products: $$('[name=products]:checked', W).map(c => c.value),
      use_wallet: $('[name=use_wallet]', W).checked && !$('[data-wallet-box]', W).classList.contains('hide') ? 1 : '',
      name: nameIn.value.trim(),
    };
    submitBtn.classList.add('is-loading');
    const j = await api('book', { method: 'POST', data });
    submitBtn.classList.remove('is-loading');
    if (j.ok) { if (j.warning) toast(j.warning, 'warn'); location.href = j.redirect; return; }
    if (j.login) { S.user = null; enterConfirm(); return; }
    errEl.textContent = j.error || 'خطا در ثبت نوبت.';
    if (/پر شد|صندلی آزاد/.test(j.error || '')) { S.slot = null; setTimeout(() => go(3), 1200); }
  });

  // ---- start: jump ahead when the link already carries choices
  summary();
  (async () => {
    if (!S.services.size) return;
    if (init.staff || init.date) {
      S.staffChosen = true;
      S.step = 2; await loadStaff();
      if (!S.staffList.some(s => s.id === S.staff)) S.staff = 0;
      go(3);
    } else go(2);
  })();
}

// ======================================================================
// Reschedule page
// ======================================================================
const M = $('[data-move]');
if (M) {
  const form = $('form', M), btn = $('button[type=submit]', M);
  const services = M.dataset.services, staff = M.dataset.staff, minOff = +(M.dataset.minOff || 0);
  btn.disabled = true;
  const p = picker({
    daysEl: $('[data-days]', M), slotsEl: $('[data-slots]', M),
    getQuery: () => 'services=' + services + '&staff=' + staff,
    // An off-peak booking keeps its discount, so it may only move to an equally discounted slot.
    keep: s => !minOff || (s.off || 0) >= minOff,
    showOff: minOff > 0,
    onPick: s => {
      btn.disabled = !s;
      form.date.value = s ? s.date : ''; form.time.value = s ? s.time : '';
      $('[data-move-label]', M).textContent = s ? 'زمان جدید: ' + s.dayLabel + '، ساعت ' + s.label : '';
    },
  });
  p.loadDays();
}
