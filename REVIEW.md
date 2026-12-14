# Independent review — barbershop booking + shop

Reviewer: separate Claude session, 2026-12-05 (Tehran). Scope: code under `site/` plus the running local site at http://127.0.0.1:8088 (phone 375 px and desktop).
No project file other than this one was edited.

Legend: **[VERIFIED]** = reproduced on the local site / DB. **[READ]** = found by reading the code, not reproduced.

---

## Critical

### C1. Zarinpal *sandbox* is ON by default → free money on the live site **[READ + installer path checked]**
- Where: `app/core/Settings.php:67` (`'zarinpal_sandbox' => '1'`), `install/index.php:85` (sandbox is switched off **only** if a merchant ID is typed in the installer), `app/services/payment/Zarinpal.php:36` (`configured()` returns true whenever sandbox is on), `app/views/admin/settings.php:72` (shows the green badge «درگاه آماده است» in that state).
- Why: if the owner installs without a merchant ID (very likely — the merchant is often approved later), every payment goes to `sandbox.zarinpal.com`, which "succeeds" without real money. A customer can top up the wallet up to 50 M Toman (`AccountController::topup`), buy gift cards, memberships, shop orders and deposits for free. The admin even says the gateway is ready.
- Fix: default `zarinpal_sandbox` to `0`; allow sandbox only when `app.debug` is true (or show a red, non-dismissable banner on every admin page and refuse `wallet`/`giftcard`/`membership` purposes while sandbox is on and debug is off). Make the badge say «حالت آزمایشی — پول واقعی دریافت نمی‌شود» when sandbox is on.

### C2. Paying after the hold expired re-confirms the whole group without re-checking chairs → double booking + coupon reuse **[VERIFIED]**
- Where: `app/services/Payments.php:67-71` → `BookingService::confirmGroup()` (`app/services/BookingService.php:217-230`), together with `Cron::expireHolds()` (`app/services/Cron.php:58-80`).
- Repro (done locally): group booking for 2 (staff 1 + staff 2, 1405/09/17 13:00) with coupon `WELCOME10` (per-user limit 1) → hold expired by cron (coupon released) → same customer books staff 2 at 13:00 with `WELCOME10` again and pays → then pays the first (expired) group's gateway link. Result: bookings 29 **and** 30 both `confirmed` for staff 2 at 13:00–13:45; the one-per-user coupon is applied on 3 bookings while `used_count` = 1.
- Why: `apply()` only checks `Slots::isFree` for the **first** booking of the group; `confirmGroup` then flips every `expired` member to confirmed. Coupon use, membership perks, partial wallet payment and pickup orders were already released/refunded/cancelled by `expireHolds` and are not re-applied, so the restored booking keeps its discount for free and its `paid_amount` no longer matches what was charged.
- Fix: in `apply()` for an `expired` booking, lock all group rows + staff rows, re-check **every** member with `Slots::isFree`, re-run `Coupons::check(...,lock)`/membership consumption; if anything fails, credit the whole payment to the wallet and tell the customer. Simpler and safer: never revive an expired booking — always credit the wallet and show «مهلت نگه‌داری تمام شده بود؛ مبلغ به کیف پول شما برگشت، لطفاً دوباره رزرو کنید».

---

## High

### H1. A second gateway payment for something already paid is silently swallowed **[VERIFIED]**
- Where: `app/services/Payments.php:60-98` (`apply`), `Orders::markPaid` (`Orders.php:173` returns early), `Extras::activateGiftCard`/`activateMembership` (return early when status ≠ `awaiting_payment`).
- Repro: group booking deposit 252,000 → POST `/pay/booking/{code}` twice (two tabs / back button) → pay both mock links → both payments `paid`, booking `paid_amount` unchanged, **no wallet credit**. 252,000 Toman disappeared.
- Same for: an order already `paid`, a gift card `void`ed after 24 h (`Cron::staleOrders`), a membership `cancelled` after 24 h, a booking `confirmed` by staff while the customer was at the gateway.
- Fix: make `apply()` return how much it actually used; whatever was not applied goes to `Wallet::move(... 'main', 'payment', $p['id'])` with a clear reason. Also make `PayController::booking/order` reuse a recent `init` payment instead of creating a new one.

### H2. Hold timer is shorter than a real gateway round-trip; cron expiry is not race-safe **[READ]**
- Where: `hold_minutes` = 12 (`Settings.php:36`), `PayController::booking` (`PayController.php:12-21`) does not extend the hold; `Cron::expireHolds` selects rows without a lock and updates with `WHERE id=?` only (no `AND status='awaiting_payment'`).
- Why: a customer who opens the bank page at minute 10 (OTP from bank SMS, Shaparak 2FA) returns after expiry → booking expired → money to wallet (or C2). If the callback confirms the booking between cron's SELECT and UPDATE, cron then marks a **paid, confirmed** booking `expired` and refunds `paid_amount`.
- Fix: on `Payments::start('booking')` set `hold_expires_at = max(hold_expires_at, now+20min)`; in `expireHolds` do it per row inside `DB::tx` with `SELECT … FOR UPDATE` and `UPDATE … WHERE id=? AND status='awaiting_payment'` (check rowCount); skip bookings that have a payment in `init` younger than 20 min.

### H3. Phone/walk-in bookings without a mobile go to the shared user `09000000000` — a real Irancell number range **[VERIFIED]**
- Where: `app/controllers/admin/AdminBookingController.php:97`.
- Repro: admin «نوبت حضوری/تلفنی», name «مشتری تلفنی تست», no mobile, tomorrow 18:00 → booking saved under user #90 `09000000000` named «مشتری حضوری» (the typed name is **lost**); on cancel an SMS was sent to `09000000000` (`sms_logs`). Day-before reminders, review requests and cycle reminders will also be sent there.
- Why: (a) SMS cost + messages to a stranger; (b) whoever owns 0900 000 0000 can log in with OTP and see/cancel every walk-in booking, and collects all their cashback/points/“trusted” status; (c) reception cannot see who a phone booking is for.
- Fix: allow `user_id = NULL` + `guest_name`/`guest_phone` columns for bookings without a mobile (or use a non-routable sentinel like `00000000000` that `normalize_mobile` rejects and `Sms::template` skips). Store the typed name on the booking. Exclude the sentinel from reminders, loyalty, login.

### H4. The upload folder currently contains things that must not reach the host **[VERIFIED by listing]**
- `site/app/config.php` with `'debug' => true` and local DB creds: if uploaded, the installer is skipped and the live site runs in debug → `/auth/send` returns `debug_code` (OTP) in JSON while `sms_driver` is still `log` (default) = log in as any customer; stack traces on errors; and with an empty merchant + sandbox off the **mock gateway** (`/payment/mock`) is active = free payments.
- `site/app/storage/sessions/` (≈13,000 session files from the load test), `storage/logs/*.log` (contains SMS texts incl. OTP lines from the log driver), `storage/cache/settings.php`, `cron.lock`, `.DS_Store` files.
- `tools/local-credentials.txt`, `tools/make-qa-admin.php` (outside `site/`, keep it that way).
- Fix: build the zip with an allow-list (or a `tools/make-zip.sh` that excludes `app/config.php`, `app/storage/**` except `.htaccess` files, `.DS_Store`). Add a guard: if `app.debug` is true and `app.url` is not localhost/127.0.0.1, force debug off and log a warning. Tell the owner to delete `install/` after setup (it is locked, but less surface is better).

### H5. MariaDB with `ONLY_FULL_GROUP_BY` would break booking entirely **[READ — not reproducible locally (MySQL 8.4)]**
- Where: `app/services/Catalog.php:34-36` (`SELECT st.* … GROUP BY st.id`), `app/controllers/BookingController.php:106` (`GROUP BY s.id ORDER BY COUNT(bi.id) DESC, s.sort`).
- Why: MySQL 8 accepts these through functional-dependency detection; MariaDB does **not** implement functional dependency, so on a host whose MariaDB has `ONLY_FULL_GROUP_BY` in `sql_mode` (some cPanel/DirectAdmin images set it) `staffFor()` throws → wizard, slots, any-barber, waitlist all fail. Local tests pass only because the DB is MySQL.
- Fix: rewrite `staffFor` as `SELECT st.* FROM staff st WHERE st.active=1 … AND st.id IN (SELECT staff_id FROM staff_services WHERE service_id IN (…) GROUP BY staff_id HAVING COUNT(DISTINCT service_id)=?)`, and in free-today `GROUP BY s.id, s.sort`. Belt and braces: in `DB::pdo()` run `SET SESSION sql_mode = REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY','')`. Ideally run the test suite once against MariaDB 10.6/10.11 before go-live.

---

## Medium

### M1. Deposit preview is wrong for groups (and for membership-covered services) **[VERIFIED for groups]**
- Where: `BookingController::apiQuote` (`BookingController.php:160-164`) calls `depositAmount($total, $q['items'])` with **one** person's items.
- Repro: «فید» for 2 people → preview `deposit = 126,000`; actual gateway amount `252,000`. With fixed per-service deposits (e.g. پکیج داماد) the preview shows 1× instead of N×. With a membership, the preview uses full item prices (not 0) so it shows a larger deposit than will be charged.
- Fix: compute the preview with the same per-person loop as `BookingService::create` (zero covered items for person 1, sum deposits per person).

### M2. Group booking page shows only the main person's amounts **[VERIFIED]**
- Where: `app/views/account/booking.php` (and `booking/done.php`).
- Repro: group of 2 → «مبلغ ۴۲۰٬۰۰۰ / پرداخت شده ۱۲۶٬۰۰۰» although the customer paid 252,000 for 840,000 of services. Looks like an overcharge to the customer.
- Fix: when `group_code` is set, show group totals (sum of `total`, `paid_amount`) and per-person rows.

### M3. Membership perks leak through the waitlist **[READ]**
- Where: `Waitlist::onSlotFreed` creates a `held` booking via `BookingService::create` (consumes a membership use); `Waitlist::expireOffers` (`Waitlist.php:79-87`) expires it and releases the coupon but **not** the membership use (compare `Cron::expireHolds`, which restores it).
- Fix: put release logic (coupon, membership, wallet part, pickup order) in one `BookingService::release($b, $newStatus)` and call it from cancel, hold expiry and offer expiry.

### M4. Buying/renewing a membership throws away the unused perks of the current one **[READ]**
- Where: `Extras::activateMembership` (`Extras.php:54-58`): current membership set to `expired`, new one starts with only the new plan's counts. Bookings that used the old one restore perks into an expired row on cancel.
- Fix: either carry over remaining counts or block renewal until the last week and say so on `/club`.

### M5. «بعد از چند بار نیامدن، بیعانه همیشه اجباری شود» does nothing **[READ]**
- Where: label `views/admin/settings.php:40`; `BookingService::noShow` only writes a log line; `depositRequired()` never looks at `no_show_count`.
- Fix: in `depositRequired()` return true when `no_show_block_after > 0 && no_show_count >= no_show_block_after`, and force deposit even when `deposit_enabled` is off for those customers (or reword the label).

### M6. No-show can be recorded repeatedly / on any status **[READ]**
- Where: `AdminBookingController::status` case `no_show` + `BookingService::noShow` — no status guard, no lock. Clicking twice, or marking a completed/cancelled booking, increments `no_show_count` each time and removes "trusted".
- Fix: allow only from `confirmed`/`pending`, inside a locked tx, and only once.

### M7. A barber can set any final price on their own booking **[READ]**
- Where: `AdminBookingController::complete` (guard `calendar`, which barbers have) writes `final_total` into `bookings.total`; commission (`commission_service_pct × total`), cashback and points follow it. Old value is not logged.
- Fix: only `bookings` permission (reception+) may change the price; log `old → new` in `activity_logs`; cap changes or require a reason.

### M8. Wallet adjustments by managers have no limit or second check **[READ]**
- Where: `AdminCustomerController::wallet` (`AdminCustomerController.php:87-104`): role `manager` («مدیر») has `payments`, so a manager can add any amount (no cap) to any wallet, and wallet money is spendable in the shop. It is logged (`created_by` + `activity_logs`), which is good, but the owner only sees it if they go looking.
- Fix: owner's choice — either restrict to `admin` («مدیر کل»), or cap per adjustment/day for managers and list recent manual adjustments on the owner's dashboard.

### M9. Membership row is not locked when a booking consumes a perk **[READ]**
- Where: `BookingService::create` → `activeMembership()` plain SELECT; staff rows are locked but two bookings with different barbers run in parallel → both use the last perk.
- Fix: `SELECT … FOR UPDATE` on the membership inside the tx.

### M10. Settings cache is a PHP file — non-atomic write and OPcache staleness on shared hosts **[READ]**
- Where: `Settings::all()` (`Settings.php:90-98`), rewritten after every `Settings::set` (incl. `cron_last_run` every 5 min).
- Why: `file_put_contents(LOCK_EX)` does not stop a parallel `include` from reading a half-written file → ParseError → 500. Hosts with `opcache.validate_timestamps=0` or long `revalidate_freq` (common on LiteSpeed) keep serving old settings → admin changes "don't save".
- Fix: write to a temp file + `rename()`, call `opcache_invalidate($file, true)` after writing; or store as JSON and `json_decode(file_get_contents())`. Keep `cron_last_run` out of the settings table (own tiny file/row) so the cache is not flushed every 5 minutes.

### M11. Rate limits use `REMOTE_ADDR` only → behind ArvanCloud/Cloudflare everyone shares a few IPs **[READ]**
- Where: `client_ip()` (`helpers.php:160`). OTP: 20/h per IP, admin login: 10/15 min per IP, slots API 240/min.
- Why: Iranian sites very often sit behind ArvanCloud CDN; then 20 customers an hour exhaust OTP for everybody and the admin gets locked out.
- Fix: config option `trusted_proxy_header` (`AR-Real-IP`, `CF-Connecting-IP`, `X-Forwarded-For`) used only when `REMOTE_ADDR` is in the CDN ranges; mention it in the deploy guide.

### M12. Group cancel inconsistencies **[VERIFIED duplicate SMS / READ for SMS link]**
- `AccountController::cancel` cancels each member → one identical «لغو شد» SMS per member to the same phone (seen twice in `sms_logs` for a 2-person group). Costs money and looks broken.
- The SMS «manage» link (`BookingController::manageCancel`) cancels only the main booking; the guests' chairs stay booked and their deposits stay held.
- Fix: one `cancelGroup()` used by both, sending a single SMS.

### M13. Customer reschedule to another barber keeps the old price **[READ — seed has no price overrides, so not reproducible now]**
- Where: `BookingService::reschedule` re-quotes duration but never price/deposit when `$staffId` changes (`staff_services.price_override`).
- Fix: re-quote; if the new price is higher either block the move to that barber or show the difference; if lower, adjust `total`.

### M14. Refund wording and partial-wallet forfeits **[READ]**
- Refunds always go to the wallet (never the card) — the wizard's terms line (`booking/wizard.php:155`) says nothing about the deposit, and `/page/terms` is the only place. Iranian customers expect «بازگشت وجه به کارت»; say clearly «بیعانه در صورت لغو به‌موقع به کیف پول برمی‌گردد و برای نوبت یا خرید بعدی قابل استفاده است».
- With `deposit_refund_on_cancel = none`, cancelling an **unconfirmed** `awaiting_payment` booking that was partly paid from the wallet forfeits that wallet money. Refund wallet parts of unconfirmed bookings always.
- `account/booking.php` says «بیعانه به کیف پولت برمی‌گردد» — make sure it is hidden when the policy is `none`.

---

## Low

- **L1 Typography — «·» next to Persian digits reads as «۰»** [VERIFIED, phone]. With Vazirmatn the middle dot looks like a Persian zero: «دوشنبه ۱۶ آذر · ۱۰:۰۰» reads «آذر ۰ ۱۰:۰۰»; also wizard footer «۴۵ دقیقه · ۴۲۰٬۰۰۰». 46 occurrences in views. Use «،» or «ساعت» / « — » or wrap the dot with thin spaces and lighter colour.
- **L2 Wizard step change keeps scroll position** [VERIFIED, 375 px]: after «ادامه» on step 1 the barber step opens scrolled to the middle (heading and «اولین وقت آزاد» cut off). Scroll the step container into view on step change.
- **L3 Performance / indexes** [READ]: home page «امروز کی خالیه؟» (`apiFreeToday`) aggregates the whole `booking_items` table on every visit — cache the "most booked service" for a day. Missing indexes: `orders(booking_id)` (used in cancel/expiry/done/complete), `coupon_uses(ref_type, ref_id)` (`Coupons::release` scans the table on every cancel/expiry), `sms_logs(mobile)`. Pages are otherwise fast (admin pages 5–14 ms locally).
- **L4 Backup memory** [READ]: `AdminSettingsController::backup` uses buffered `SELECT *` → large `sms_logs`/`activity_logs` can exceed a 128 MB `memory_limit`. Use `PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false` for the dump.
- **L5 Upload memory** [READ]: images up to 40 MP are decoded by GD (~160 MB RAM) → fatal on 128 MB hosts. Lower to ~24 MP or check `memory_limit`.
- **L6 Tiny remainder after wallet** [READ]: if wallet covers all but <1,000 Toman of a deposit, `Payments::start` refuses (<1000) and the booking just sits until expiry. Round the remainder up or let the wallet pay it.
- **L7 READ COMMITTED + `binlog_format=STATEMENT`** [READ]: on a server with statement binlogging InnoDB refuses writes in READ COMMITTED. Rare on shared hosts (MariaDB default MIXED); catch the error in `DB::pdo()` and fall back with a log line.
- **L8 Staff 2FA codes stored in clear in `sms_logs`** [READ] (`Sms::log` masks only `otp`). Mask `staff_2fa` too.
- **L9 Leftovers**: pickup orders on a completed booking stay `processing` (stock reserved) when «پرداخت شد» isn't ticked; `$_SESSION['cart_rx_staff']` from a chair QR attributes every later order in that session to that barber. Expire both.
- **L10** `AccountController::moveSave` doesn't exclude `awaiting_payment` (the view hides the button, direct POST works). Add the same check as the view.
- **L11 HTTPS switch**: callback/SMS links use `config('app.url')`; after enabling SSL the owner must change it to `https://` in `app/config.php` — put it in the deploy guide (or derive scheme from `is_https()` with a trusted-proxy check).
- **L12 Marketing SMS** (birthday, cycle reminder) on a service line: Iranian providers require ad messages via advertising lines with «لغو۱۱»; mention in the guide or add an opt-out line.

---

## Nice-to-have
- Admin dashboard health box: red items for *debug on*, *sandbox on*, *SMS driver = log*, *cron not run in 15 min*, *install/ folder still present*.
- On the payment result page, when money went to the wallet (late/duplicate payment), say so explicitly with the amount and a link to the wallet.
- In the wizard, show «تا X دقیقه برای پرداخت فرصت داری» with the remaining hold time on the bank hand-off.
- Owner-facing report: "money held in wallets" total (liability) and "gateway payments not applied" list.

---

## Things I checked and found solid
CSRF on every POST (router-level), prepared statements everywhere, IDOR checks on customer bookings/orders/gift-done, barber `find()` scoping, signed manage/review tokens, OTP hashing + attempt limits, remember-cookie signing and session versioning, upload re-encoding + `uploads/.htaccess`, CSP/headers, CSV-injection guard, coupon row locking, stock locking in checkout, JS `esc()` before `innerHTML`, single-barber slot locking (the race fix holds for the normal path).

## Test data I left behind (please delete)
- Customer `09351110001` (user #89): bookings #26–#30 all **cancelled**; wallet shows **630,000** mock credit; payments #28–#32 (mock).
- Walk-in user `09000000000` (user #90, created by H3 repro) with cancelled booking #31.
- Coupon `WELCOME10` `used_count` is back to 0.

## Verdict
The core is well built — clean structure, consistent escaping, real locking where it was tested, and good mobile UI. What remains is mostly at the **edges of money flows**: what happens when payments arrive late, twice, or after cron has already moved on (C2, H1, H2), and **deploy defaults** that are safe locally but dangerous live (C1 sandbox default, H4 debug config in the folder, H5 MariaDB GROUP BY). Fix C1, C2, H1–H5 before go-live; M1–M8 before the owner starts using memberships, groups and barber logins in earnest. The rest can follow.

---

## Resolution (main session, 2026-12-05)
All checks re-run after the fixes: payment edge cases 18/18 (`/tmp/qa/paytest.php`: late payment after expiry, duplicate payment, cron vs. open payment, cancelled order paid), security suite 59/59, admin pages 44/44, public pages 200, PHP error log empty.

| # | Status | What changed |
|---|---|---|
| C1 | Fixed | `zarinpal_sandbox` defaults to off and only works while `app.debug` is on; admin shows the real gateway state (live / sandbox / mock / blocked / missing). |
| C2 | Fixed | Expired or cancelled bookings are never revived by a payment; the money goes to the wallet with a clear message on the result page. |
| H1 | Fixed | `Payments::apply` returns what it used; any unapplied amount (duplicate, late, over-payment, voided gift card, cancelled order) is credited to the wallet and logged. Activations are idempotent and locked. |
| H2 | Fixed | Starting a booking payment extends the hold to at least 20 min; cron expiry is per row, locked, conditional, and skips bookings with a payment in progress. |
| H3 | Fixed | No-mobile walk-ins use the non-routable `00000000000` placeholder; the typed name is saved on the booking; SMS refuses invalid numbers; no reminders/loyalty for these. |
| H4 | Fixed | Upload zip built from an allow-list (no `config.php`, storage, tools); debug is forced off unless `app.url` is local and the visitor is loopback. |
| H5 | Fixed | `staffFor` rewritten as a subquery; other GROUP BYs list every selected/ordered column; `ONLY_FULL_GROUP_BY` removed per session as a safety net. Not run on real MariaDB (not installable here). |
| M1 | Fixed | Deposit preview uses the same per-person split as booking creation. |
| M2 | Fixed | Group booking page shows group totals, discounts, paid amount and refund status. |
| M3 | Fixed | One locked `BookingService::release()` used by cancel, hold expiry and waitlist offer expiry. |
| M4 | Fixed | Renewing carries unused perks over; cancelled bookings return perks to the current membership. |
| M5 | Fixed | Customers at the no-show limit always pay a deposit. |
| M6 | Fixed | No-show only from pending/confirmed, once, under a lock. |
| M7 | Fixed | Only reception and above can change the final price; change logged old → new. |
| M8 | Fixed | Non-owner wallet increases capped (2 M per adjustment, 5 M per day per staff member). |
| M9 | Fixed | Membership row locked inside the booking transaction. |
| M10 | Fixed | Settings cache is JSON written via temp file + rename; cron timestamp kept in its own file. |
| M11 | Fixed | Opt-in `app.proxy_header` (AR-Real-IP / CF-Connecting-IP); explained in the deploy guide. |
| M12 | Fixed | `cancelGroup()` for the account page and the SMS link; one SMS per group. |
| M13 | Fixed | Online move to a barber with different prices is refused with an explanation. |
| M14 | Fixed | Wizard states the refund policy (wallet, not card); money paid toward an unconfirmed booking always returns to the wallet; booking page text follows the real policy. |
| L1 | Fixed | "·" separators replaced by «،» / «، ساعت». |
| L2 | Fixed | Wizard jumps to the stepper below the nav on each step. |
| L3 | Fixed | Indexes added (orders.booking_id, coupon_uses ref, wallet_tx ref, sms_logs.mobile); top-service query cached 6 h. |
| L4 | Fixed | Backup streams tables unbuffered. |
| L5 | Fixed | Upload pixel cap derived from `memory_limit` (max 24 MP). |
| L6 | Fixed | Wallet/credit never leave a gateway remainder under 1,000 Toman. |
| L7 | Deploy guide | Rare (statement binlog); noted in the guide. |
| L8 | Fixed | Staff 2FA codes masked in `sms_logs` (Latin and Persian digits). |
| L9 | Fixed | Unticked pickup at completion cancels the order and releases stock; chair-QR attribution expires after 6 h. |
| L10 | Fixed | Moving an unpaid (`awaiting_payment`) booking is refused server-side. |
| L11, L12 | Deploy guide | HTTPS `app.url` switch and advertising-line SMS rules documented. |
| Nice-to-have | Done (part) | Owner dashboard health box (debug, test gateway, SMS not connected, `install/` present); wallet message on the payment result page. |
