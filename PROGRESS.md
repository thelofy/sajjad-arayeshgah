# PROGRESS — Barbershop booking + shop (overnight build)

Status: DONE
(When everything below is done and tested, change the line above to `Status: DONE`.)

## Brief (from the user, 2026-12-04)
- Friend owns a **men's barbershop** (آرایشگاه مردانه). Name = placeholder, editable in admin.
- Professional booking system with many features + an online shop for his products.
- Theme: classy + minimal (باکلاس و مینیمال). Persian, RTL. Design skills: ui-ux-pro-max, taste-skill, apple-design (in ~/.claude/skills).
- Must run on Iranian **shared hosting** (NetAfraz, cPanel/DirectAdmin, LiteSpeed/Apache).
- Payment: **Zarinpal** (deposit/بیعانه, toggleable; shop checkout). SMS: multi-driver (Kavenegar, IPPanel/FarazSMS, Melipayamak, SMS.ir) chosen in admin.
- User panel, admin panel, security, deploy guide. Everything ready when the user wakes. Work autonomously, no approval needed.
- Reference the user pointed at: https://argara.ir (friend's multi-salon platform; dark neon look). Borrow ideas only (held deposit, 1h reminder, instant confirm). Don't copy.

## Extra features the user approved (from Gemini's list) — build them
- Barber's prescription: after service, barber ticks products used → SMS 1h later with a personal discount code; product commission to barber when bought.
- Click & collect: during booking suggest 1–2 products related to chosen services, "pick up at your appointment, no shipping".
- QR code per chair → product page, add to cart with pickup.
- 3-question product quiz (hair type, shine, hold) → recommended products.
- Cross cashback: % of each service paid goes to a shop-only credit.
- Style history + "repeat my last cut" button; consented photo.
- Multi-service continuous slots (dynamic durations, buffers). "Who's free today" quick finder.
- Smart waitlist: notify first in line on cancellation; 10-minute lock link.
- Chair preferences: drink (espresso/tea/water), mode (chat / quiet).
- Smart deposit (fixed or %), toggleable; "trusted customer" after N completed visits → no deposit.
- Haircut-cycle reminder (learn average interval, SMS ~2 days before).
- VIP membership plans (included services + shop discount); digital gift cards; group booking (2–4 people).
- Lookbook filtered by face shape and hair type with "book this style".
- Barber profiles: specialty tags, portfolio, ratings.
- PWA, add-to-calendar (.ics), 24h and 2h reminders.
- Off-peak discount rules; walk-in quick add in admin calendar.

## Quality bar the user set (must verify before DONE)
- Very professional UI/UX, excellent responsiveness (320 → 1440+), user friendly.
- Run all security tests (SQLi, XSS, CSRF, auth bypass, IDOR, upload, rate limits, headers, payment tampering).
- When finished, walk through everything manually like a real user (booking, shop, account, admin) and fix issues.
- Load test: 100 concurrent users without errors; performance and speed excellent.

## Stack decisions
- PHP 8.1+ (no framework, no Composer needed at runtime), PDO MySQL/MariaDB (utf8mb4, InnoDB).
- Front controller `site/index.php` + `.htaccess` rewrite. App code in `site/app` (denied by .htaccess).
- Vanilla CSS/JS, self-hosted fonts (Vazirmatn / Estedad), Jalali calendar in PHP + JS.
- Web installer `site/install/` writes `app/config.php`, runs `app/database/schema.sql`, creates admin, then locks.
- Cron: `cron.php?key=...` (or CLI) for reminders, holds expiry, waitlist, birthday SMS; plus pseudo-cron fallback on page hits.
- Local test: MariaDB from Homebrew + `php -S` (Herd PHP 8.4). Node 22 at ~/Library/Application Support/Herd/config/nvm/versions/node/v22.23.5/bin.

## Design
- taste-skill deal: kind = place; palette **warm-paper-walnut** (bg #f7f3ec, surface #ede6da, ink #2a2622, accent #7a4a2c) — walnut and leather of barber chairs on warm paper.
- Photographs lead on the home page (stand-ins from Wikimedia Commons, credits in one footer line).

## Folder layout
- `site/` — everything uploaded to public_html
- `docs/` — Persian deploy guide, feature list, admin guide
- `PROGRESS.md` — this file (update the checklist as you go)

## Checklist
- [x] Core: bootstrap, config, router, DB, session, CSRF, validator, view, helpers, Jalali
- [x] Schema + seed data + installer
- [x] Auth: customer OTP login via SMS; admin/staff password login + roles; rate limits
- [x] SMS drivers + templates + logs
- [x] Zarinpal gateway (request/verify, sandbox), transactions
- [x] Booking engine: services, staff, schedules, breaks, leaves, holidays, slots, holds, deposit, coupons, waitlist
- [x] Public pages: home, services, barbers, booking wizard, shop, product, cart, checkout, gallery, contact, FAQ, terms
- [x] Customer panel: bookings (cancel/reschedule), orders, wallet/points, profile, reviews
- [x] Admin: dashboard, calendar, bookings, services, staff, schedules, customers, shop, orders, coupons, reviews, gallery, SMS, payments, settings, reports, users/roles, logs, backup
- [x] Cron + pseudo-cron
- [x] Security hardening (headers, uploads, .htaccess, rate limits)
- [x] Tests on local MySQL 8.4 (MariaDB-compatible SQL), visual check in browser, taste-skill checks on home page (gate: ERROR, Node 20 has no WebSocket; layout checker run with --experimental-websocket)
- [x] docs: deploy guide (NetAfraz), features, admin guide; zip for upload

## Log
- 2026-12-04: research done, skills checked, palette dealt. MariaDB installing via brew.
- 2026-12-05: local DB is MySQL 8.4 (port 3307) instead of MariaDB. Public site, wizard, account, shop, payments (sandbox + local mock) done and tested.
- 2026-12-05: admin panel complete (dashboard, calendar, bookings, walk-in, customers, services, staff/hours/timeoff, holidays, off-peak, products, orders, coupons, gift cards, memberships, chair QR, reviews, gallery, pages/FAQ, reports, commissions, payments, logs, SMS, settings, users, profile, backup, manual cron). All pages 200, all POST forms exercised, role permissions checked (barber/reception), input sanitising verified. Jalali date pickers in admin. Next: security + load + manual test pass.
- 2026-12-05 security: tools/security-test.sh (59 checks: headers, blocked paths, CSRF, SQLi, XSS, IDOR, mass assignment, OTP/admin brute force, open redirect, payment tampering, booking abuse, uploads) all pass.
- 2026-12-05 load (ab, 100 concurrent, php -S 8 workers): pages 530-920 req/s, 0 failures, p99 < 400 ms; slots API 264 req/s after caching off-peak rules (was 128).
- 2026-12-05 CRITICAL FIX: race test (20 customers booking the same slot at once) produced 9 double bookings. Cause: REPEATABLE READ snapshot taken before the row lock. Fix: READ COMMITTED per connection (DB.php). Re-test: exactly 1 booking; 'any barber' gives 1 per eligible barber. Same fix + FOR UPDATE on coupon rows: single-use coupon raced by 15 customers -> used once.
- Online bookings now only accept start times the slot engine offers (crafted 10:07 rejected).
- 2026-12-05 manual walkthrough as a customer, phone (375/320) + desktop: booking wizard, deposit + mock payment, shop -> product -> cart -> checkout (validation, failed payment + retry, paid), wallet top-up, account pages, move + cancel (deposit back to wallet), login. Fixes: product-card price row overflowed the page on phones; mobile cart rows; account tabs (no scrollbar, active tab filled, scrolls into view, logout styled as a tab); wallet figures; square barber photos on phones + swipe row on the home page; action bar hidden where a sticky submit bar exists (move page); checkout address fields required in the browser too.
- BUG FIX: trim($s, '، ') / trim($s, ' ·') work on bytes and chopped Persian letters ("�هران" on the contact page + footer, admin order/products/dashboard). New join_parts() helper; all 5 places switched.
- FIX: rescheduling kept an off-peak discount when moving to a peak hour (loophole) and accepted off-grid times. Customer moves now need a slot-engine time, and an off-peak booking only moves to an equally discounted slot (page explains it and shows only those slots).
- input() now ignores array values for scalar fields (no "Array to string" warnings from tampered field[]=).
- Cleaned my local test rows that showed publicly (test plan, product, category, page, chair, holiday). 59/59 security checks and 44/44 admin pages pass after the changes.

- 2026-12-05 independent review (separate Claude session, REVIEW.md): 2 critical, 5 high, 14 medium, 12 low. All fixed or moved to the deploy guide (see the Resolution table in REVIEW.md). New payment edge-case suite 18/18; security 59/59; admin 44/44.
- 2026-12-05 release: tools/make-zip.sh builds dist/barbershop-upload-20261204.zip (208 files, 4.8M; no config/logs/sessions/uploads; refuses if a private file slips in). Clean install FROM THE ZIP on an empty DB: installer OK, demo data, cron (CLI) OK, admin login, 43/43 admin pages 200, no PHP errors. Temp DB and copy removed.
- Docs written (Persian): README-FA.md, docs/راهنمای-نصب-روی-هاست.md, docs/امکانات.md, docs/راهنمای-مدیریت.md. Every label/claim checked against the code; removed claims for features that don't exist (bulk SMS, order print). Known gap noted in docs: loyalty points accumulate but have no automatic redemption.
## User request (added during build)
Before writing the hosting/upload guide: get an independent review of the finished site (user offered Gemini in their Chrome or another Claude chat; chosen: a separate Claude reviewer that can open the local site and code), then apply the worthwhile fixes.
