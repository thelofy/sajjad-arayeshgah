// Barbershop site — shared behaviour (ES module, no dependencies).
import { $, $$, url, fa, api, toast, money } from './lib.js';
const html = document.documentElement;

// ---------- nav ----------
const nav = $('[data-nav]');
if (nav) {
  const onScroll = () => nav.classList.toggle('is-scrolled', scrollY > 8);
  addEventListener('scroll', onScroll, { passive: true }); onScroll();
  const t = $('[data-nav-toggle]', nav);
  t && t.addEventListener('click', () => {
    const open = nav.classList.toggle('is-open');
    t.setAttribute('aria-expanded', String(open));
    document.body.style.overflow = open ? 'hidden' : '';
  });
  addEventListener('keydown', e => { if (e.key === 'Escape' && nav.classList.contains('is-open')) t.click(); });
}

// ---------- flashes fade ----------
$$('[data-flash]').forEach(a => setTimeout(() => { a.style.transition = 'opacity .4s'; a.style.opacity = '0'; setTimeout(() => a.remove(), 450); }, 6000));

// ---------- phone action bar: shows once the hero's button has scrolled away ----------
const bar = $('[data-actionbar]');
if (bar) {
  const heroBtn = $('.hero .btn, .page-head .btn');
  if (heroBtn && 'IntersectionObserver' in window) {
    new IntersectionObserver(([en]) => bar.classList.toggle('is-shown', !en.isIntersecting && en.boundingClientRect.top < 0)).observe(heroBtn);
  } else bar.classList.add('is-shown');
}

// ---------- add to cart without reload ----------
document.addEventListener('submit', async e => {
  const f = e.target.closest('[data-add-cart]');
  if (!f) return;
  e.preventDefault();
  const btn = $('button', f); btn && btn.classList.add('is-loading');
  const j = await api('cart/add', { method: 'POST', data: new FormData(f) });
  btn && btn.classList.remove('is-loading');
  if (!j.ok) return toast(j.error || 'خطا', 'error');
  toast(j.message);
  let b = $('[data-cart-count]');
  const icon = $('.nav__icon[href$="cart"]');
  if (!b && icon) { b = document.createElement('span'); b.className = 'nav__badge'; b.dataset.cartCount = ''; icon.append(b); }
  if (b) b.textContent = fa(j.count);
});

// ---------- quantity steppers ----------
document.addEventListener('click', e => {
  const b = e.target.closest('[data-qty-step]');
  if (!b) return;
  const inp = b.parentElement.querySelector('input');
  const v = Math.max(+inp.min || 0, Math.min(+inp.max || 99, (+inp.value || 0) + +b.dataset.qtyStep));
  inp.value = v;
  inp.dispatchEvent(new Event('change', { bubbles: true }));
});
$$('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form && el.form.requestSubmit()));

// ---------- confirm dangerous actions ----------
document.addEventListener('submit', e => {
  const m = e.target.dataset && e.target.dataset.confirm;
  if (m && !confirm(m)) e.preventDefault();
}, true);

// ---------- "who's free today" ----------
const free = $('[data-free-today]');
if (free) {
  api('api/free-today').then(j => {
    const list = $('[data-free-list]', free);
    if (!j.ok || !j.slots.length) { list.innerHTML = '<span class="muted">امروز و فردا وقت خالی نمانده. <a class="link" href="' + url('book') + '">روزهای دیگر</a></span>'; return; }
    const lbl = $('.t-label', free);
    if (lbl) lbl.textContent = 'نزدیک‌ترین وقت‌های خالی ' + j.day_label;
    list.innerHTML = '';
    j.slots.forEach(s => {
      const a = document.createElement('a');
      a.className = 'chip';
      a.href = url('book') + '?service=' + j.service + '&staff=' + s.staff + '&date=' + j.day + '&time=' + s.time;
      a.innerHTML = '<strong class="tnum"></strong><small></small>';
      a.firstChild.textContent = s.label;
      a.lastChild.textContent = s.staff_name;
      list.append(a);
    });
  }).catch(() => {});
}

// ---------- product gallery thumbs ----------
$$('[data-thumb]').forEach(b => b.addEventListener('click', () => { const m = $('[data-main-img]'); if (m) m.src = b.dataset.thumb; }));

// ---------- wizard / admin pages load their own module ----------
if ($('[data-wizard]')) import('./booking.js');
if ($('[data-move]')) import('./booking.js');
if ($('[data-otp]')) import('./otp.js');

// ---------- creative moment (photo-chapters) ----------
if ($('[data-moment]')) {
  html.classList.add('mo-js');
  setTimeout(() => html.classList.add('mo-safe'), 2500);
  import('../moments/moments.js').catch(() => html.classList.add('mo-safe'));
}

// ---------- checkout: show the address only for delivery, keep the total in step ----------
const co = $('[data-checkout]');
if (co) {
  const ship = JSON.parse(co.dataset.ship || '{}');
  const sub = +co.dataset.subtotal;
  const sync = () => {
    const m = ($('[name=fulfillment]:checked', co) || {}).value || 'post';
    $$('[data-when]', co).forEach(el => {
      const on = el.dataset.when.split(' ').includes(m);
      el.classList.toggle('hide', !on);
      $$('input, select, textarea', el).forEach(i => { i.disabled = !on; });
    });
    $('[data-ship-label]', co).textContent = ship[m] ? money(ship[m]) : 'رایگان';
    $('[data-total]', co).textContent = money(sub + (ship[m] || 0));
  };
  $$('[name=fulfillment]', co).forEach(r => r.addEventListener('change', sync));
  sync();
}

// ---------- account tabs: keep the current tab visible on small screens ----------
const accCur = $('.acc__nav [aria-current="page"]');
if (accCur && accCur.parentElement.scrollWidth > accCur.parentElement.clientWidth) accCur.scrollIntoView({ block: 'nearest', inline: 'center' });

// ---------- PWA ----------
if ('serviceWorker' in navigator && location.protocol === 'https:') {
  addEventListener('load', () => navigator.serviceWorker.register(url('sw.js')).catch(() => {}));
}
