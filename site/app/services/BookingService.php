<?php
declare(strict_types=1);

final class BookingService
{
    /**
     * Create one booking (or a group of 2–4 on separate chairs at the same time).
     * @return array{ok:bool, error?:string, bookings?:array, group?:?string, pay?:int}
     */
    public static function create(array $in): array
    {
        $user = $in['user'];
        $serviceIds = array_values(array_filter(array_map('intval', (array)($in['service_ids'] ?? []))));
        $date = (string)($in['date'] ?? '');
        $time = (string)($in['time'] ?? '');
        $source = $in['source'] ?? 'online';
        $ignoreNotice = !empty($in['ignore_notice']);
        $guests = array_values(array_filter(array_map('trim', (array)($in['guests'] ?? []))));
        $people = 1 + min(count($guests), max(0, Settings::int('max_group_size', 4) - 1));

        if (!$serviceIds) return ['ok' => false, 'error' => 'حداقل یک خدمت انتخاب کنید.'];
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) return ['ok' => false, 'error' => 'تاریخ یا ساعت نامعتبر است.'];
        if ($source === 'online' && !Slots::withinBookingWindow($date)) return ['ok' => false, 'error' => 'این تاریخ خارج از بازه نوبت‌دهی است.'];
        if ($source === 'online' && !Settings::bool('booking_enabled')) return ['ok' => false, 'error' => 'نوبت‌دهی آنلاین موقتا غیرفعال است.'];
        if ($user['status'] !== 'active') return ['ok' => false, 'error' => 'حساب شما غیرفعال است. با سالن تماس بگیرید.'];
        $start = strtotime("$date $time:00");

        return DB::tx(function () use ($in, $user, $serviceIds, $start, $source, $ignoreNotice, $guests, $people) {
            // Serialize bookings per barber to prevent double booking.
            $staffPool = Catalog::staffFor($serviceIds, $source === 'online');
            if (!$staffPool) return ['ok' => false, 'error' => 'آرایشگری برای این ترکیب خدمات پیدا نشد.'];
            $ids = array_map(fn($s) => (int)$s['id'], $staffPool);
            DB::all('SELECT id FROM staff WHERE id IN (' . DB::in($ids) . ') FOR UPDATE', $ids);
            Slots::clearCache();

            $wanted = (int)($in['staff_id'] ?? 0);
            $chosen = [];
            $order = $wanted ? array_merge([$wanted], array_diff($ids, [$wanted])) : $ids;
            if ($wanted && !in_array($wanted, $ids, true)) return ['ok' => false, 'error' => 'این آرایشگر خدمات انتخابی را انجام نمی‌دهد.'];
            foreach ($order as $sid) {
                if (count($chosen) >= $people) break;
                if ($wanted && !$chosen && $sid !== $wanted) break; // main person must get the chosen barber
                $q = Catalog::quote($sid, $serviceIds);
                $free = $source === 'online'
                    // Online: only start times the slot engine offers (keeps the grid tidy, no odd gaps).
                    ? in_array($start, Slots::forStaff($sid, date('Y-m-d', $start), $q['duration'], null, $ignoreNotice), true)
                    : Slots::isFree($sid, $start, $q['duration'], null, $ignoreNotice);
                if ($free) $chosen[] = ['staff' => $sid, 'quote' => $q];
            }
            if (count($chosen) < $people) {
                return ['ok' => false, 'error' => $people > 1 ? 'برای این تعداد نفر در این ساعت صندلی آزاد کافی نیست. ساعت دیگری انتخاب کنید.' : 'این ساعت دیگر آزاد نیست. لطفا ساعت دیگری انتخاب کنید.'];
            }

            $group = $people > 1 ? random_code(8) : null;
            $offPct = Slots::offpeakPct($start);
            $membership = self::activeMembership((int)$user['id'], true);
            $remaining = $membership ? (json_decode((string)$membership['remaining'], true) ?: []) : [];
            $usedMembership = false;
            $bookings = [];
            $couponRes = null;
            $depositTotal = 0;
            $needDeposit = $source === 'online' && self::depositRequired($user);
            $holdMin = Settings::int('hold_minutes', 12);

            foreach ($chosen as $i => $c) {
                $items = $c['quote']['items'];
                // Membership covers the main person's services.
                if ($i === 0 && $membership) {
                    foreach ($items as &$it) {
                        $sid = (string)$it['service_id'];
                        if (!empty($remaining[$sid]) && $remaining[$sid] > 0) {
                            $remaining[$sid]--;
                            $it['price'] = 0;
                            $it['name'] .= ' (اشتراک)';
                            $usedMembership = true;
                        }
                    }
                    unset($it);
                }
                $subtotal = array_sum(array_column($items, 'price'));
                $off = (int)floor($subtotal * $offPct / 100);
                $discount = 0;
                if ($i === 0 && !empty($in['coupon'])) {
                    $couponRes = Coupons::check((string)$in['coupon'], (int)$user['id'], 'booking', ($subtotal - $off) * $people, true);
                    if (!$couponRes['ok']) return ['ok' => false, 'error' => $couponRes['error']];
                }
                if ($couponRes && $couponRes['ok']) {
                    // Spread the coupon over the group evenly.
                    $discount = intdiv((int)$couponRes['discount'], $people) + ($i === 0 ? (int)$couponRes['discount'] % $people : 0);
                }
                $total = max(0, $subtotal - $off - $discount);
                $deposit = $needDeposit ? self::depositAmount($total, $items) : 0;
                $depositTotal += $deposit;
                $status = $deposit > 0 ? 'awaiting_payment' : (($source !== 'online' || Settings::bool('auto_confirm')) ? 'confirmed' : 'pending');
                if (!empty($in['status'])) $status = $in['status'];
                $code = self::newCode();
                $bid = DB::insert('bookings', [
                    'code' => $code,
                    'user_id' => (int)$user['id'],
                    'staff_id' => $c['staff'],
                    'group_code' => $group,
                    'guest_name' => $i === 0 ? null : mb_substr($guests[$i - 1] ?? ('همراه ' . $i), 0, 100),
                    'start_at' => date('Y-m-d H:i:s', $start),
                    'end_at' => date('Y-m-d H:i:s', $start + $c['quote']['duration'] * 60),
                    'status' => $status,
                    'source' => $source,
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'offpeak_discount' => $off,
                    'total' => $total,
                    'deposit_amount' => $deposit,
                    'coupon_id' => ($couponRes['coupon']['id'] ?? null),
                    'membership_id' => ($i === 0 && $usedMembership) ? (int)$membership['id'] : null,
                    'pref_drink' => self::pick($in['pref_drink'] ?? null, ['espresso', 'tea', 'water', 'none']),
                    'pref_mode' => self::pick($in['pref_mode'] ?? null, ['chat', 'quiet']),
                    'customer_note' => mb_substr(trim((string)($in['note'] ?? '')), 0, 500) ?: null,
                    'style_ref' => mb_substr((string)($in['style_ref'] ?? ''), 0, 255) ?: null,
                    'hold_expires_at' => $status === 'awaiting_payment' ? date('Y-m-d H:i:s', time() + $holdMin * 60) : null,
                    'created_by' => $in['created_by'] ?? null,
                    'created_at' => now(),
                ]);
                foreach ($items as $it) {
                    DB::insert('booking_items', ['booking_id' => $bid, 'service_id' => $it['service_id'], 'name' => $it['name'], 'duration_min' => $it['duration_min'], 'price' => $it['price']]);
                }
                $bookings[] = DB::find('bookings', $bid);
            }

            if ($usedMembership) DB::update('memberships', ['remaining' => json_encode($remaining)], 'id=?', [(int)$membership['id']]);
            if ($couponRes && $couponRes['ok']) Coupons::use((int)$couponRes['coupon']['id'], (int)$user['id'], 'booking', (int)$bookings[0]['id'], (int)$couponRes['discount']);
            if (!empty($in['pref_drink']) || !empty($in['pref_mode'])) {
                DB::update('users', ['pref_drink' => $bookings[0]['pref_drink'], 'pref_mode' => $bookings[0]['pref_mode']], 'id=?', [(int)$user['id']]);
            }

            // Pick-up products (click & collect) reserved for the appointment, paid at the salon.
            if (!empty($in['products'])) self::attachPickup($bookings[0], (int)$user['id'], (array)$in['products']);

            // Wallet can pay the deposit.
            $pay = $depositTotal;
            if ($pay > 0 && !empty($in['use_wallet'])) {
                $bal = Wallet::balance((int)$user['id']);
                $use = min($bal, $pay);
                if ($pay - $use > 0 && $pay - $use < 1000) $use = max(0, $pay - 1000); // gateway minimum is 1,000 Toman
                if ($use > 0) {
                    Wallet::move((int)$user['id'], -$use, 'پرداخت بیعانه نوبت ' . $bookings[0]['code'], 'main', 'booking', (int)$bookings[0]['id']);
                    self::addPaid($bookings, $use);
                    $pay -= $use;
                }
            }
            if ($depositTotal > 0 && $pay === 0) {
                self::confirmGroup($bookings[0]);
                $bookings = self::groupOf($bookings[0]);
            }
            return ['ok' => true, 'bookings' => $bookings, 'group' => $group, 'pay' => $pay];
        });
    }

    private static function pick($v, array $allowed): ?string
    {
        return in_array($v, $allowed, true) ? $v : null;
    }

    public static function newCode(): string
    {
        do {
            $c = random_code(7);
        } while (DB::val('SELECT id FROM bookings WHERE code=?', [$c]));
        return $c;
    }

    public static function depositRequired(array $user): bool
    {
        // Customers with repeated no-shows always pay a deposit, even when deposits are off for everyone else.
        $flag = Settings::int('no_show_block_after', 3);
        if ($flag > 0 && (int)($user['no_show_count'] ?? 0) >= $flag) return true;
        if (!Settings::bool('deposit_enabled')) return false;
        if (Settings::bool('trusted_skip_deposit') && (int)$user['trusted'] === 1) return false;
        return true;
    }

    public static function depositAmount(int $total, array $items): int
    {
        if ($total <= 0 || $total < Settings::int('deposit_min_total', 0)) return 0;
        $sum = 0;
        $anyOverride = false;
        foreach ($items as $it) {
            $mode = $it['deposit_mode'] ?? 'inherit';
            if ($mode === 'none') continue;
            if ($mode === 'fixed') { $sum += (int)$it['deposit_value']; $anyOverride = true; continue; }
            if ($mode === 'percent') { $sum += (int)floor($it['price'] * (int)$it['deposit_value'] / 100); $anyOverride = true; continue; }
            $sum += Settings::get('deposit_mode') === 'fixed' ? 0 : (int)floor($it['price'] * Settings::int('deposit_value', 30) / 100);
        }
        if (Settings::get('deposit_mode') === 'fixed' && !$anyOverride) $sum = Settings::int('deposit_value', 0);
        $sum = (int)(ceil($sum / 1000) * 1000); // round to thousand Toman
        return max(0, min($sum, $total));
    }

    public static function activeMembership(int $userId, bool $lock = false): ?array
    {
        return DB::one("SELECT * FROM memberships WHERE user_id=? AND status='active' AND ends_at > ? ORDER BY ends_at DESC LIMIT 1" . ($lock ? ' FOR UPDATE' : ''), [$userId, now()]);
    }

    /** All bookings in the same group (or just this one). */
    public static function groupOf(array $b): array
    {
        if (!empty($b['group_code'])) return DB::all('SELECT * FROM bookings WHERE group_code=? ORDER BY id', [$b['group_code']]);
        return [DB::find('bookings', (int)$b['id'])];
    }

    /** Adds a payment to the bookings' deposits; returns the amount actually used. */
    private static function addPaid(array $bookings, int $amount): int
    {
        $used = 0;
        foreach ($bookings as $b) {
            if ($amount <= 0) break;
            $part = min($amount, (int)$b['deposit_amount'] - (int)$b['paid_amount']);
            if ($part <= 0) continue;
            DB::run('UPDATE bookings SET paid_amount=paid_amount+? WHERE id=?', [$part, $b['id']]);
            $amount -= $part;
            $used += $part;
        }
        return $used;
    }

    /** Called once the deposit is covered (wallet or a waitlist claim). Never revives expired/cancelled bookings. */
    public static function confirmGroup(array $b): void
    {
        $changed = DB::tx(function () use ($b) {
            $group = self::lockGroup($b);
            return self::confirmOpen($group);
        });
        if ($changed) self::notifyCreated(DB::find('bookings', (int)$changed));
    }

    /**
     * A verified gateway payment for a booking deposit. Applies it to bookings that are still waiting
     * (or owe part of their deposit) and returns the amount used; the caller credits the rest to the wallet.
     * An expired or cancelled booking is never revived: its chair may already be taken and its coupon,
     * membership use and pickup order were released.
     */
    public static function applyPayment(array $b, int $amount): int
    {
        $res = DB::tx(function () use ($b, $amount) {
            $group = self::lockGroup($b);
            $live = array_values(array_filter($group, fn($g) => in_array($g['status'], ['awaiting_payment', 'held', 'pending', 'confirmed'], true)));
            if (!$live) return [0, null];
            $used = self::addPaid($live, $amount);
            return [$used, self::confirmOpen($live)];
        });
        if ($res[1]) self::notifyCreated(DB::find('bookings', (int)$res[1]));
        return (int)$res[0];
    }

    /** Locks the booking's group rows (in id order) and returns them fresh. */
    private static function lockGroup(array $b): array
    {
        $main = DB::one('SELECT * FROM bookings WHERE id=? FOR UPDATE', [$b['id']]);
        if (!$main) return [];
        if (empty($main['group_code'])) return [$main];
        return DB::all('SELECT * FROM bookings WHERE group_code=? ORDER BY id FOR UPDATE', [$main['group_code']]);
    }

    /** Confirms the waiting members of a locked group; returns the first changed id or null. */
    private static function confirmOpen(array $group): ?int
    {
        $first = null;
        $st = Settings::bool('auto_confirm') ? 'confirmed' : 'pending';
        foreach ($group as $g) {
            if (!in_array($g['status'], ['awaiting_payment', 'held'], true)) continue;
            DB::update('bookings', ['status' => $st, 'hold_expires_at' => null, 'updated_at' => now()], 'id=?', [$g['id']]);
            $first ??= (int)$g['id'];
        }
        return $first;
    }

    public static function notifyCreated(array $b): void
    {
        $u = DB::find('users', (int)$b['user_id']);
        if (!$u) return;
        $staff = DB::find('staff', (int)$b['staff_id']);
        $vars = [
            'name' => $u['name'] ?: 'مشتری',
            'date' => Jalali::format($b['start_at'], 'l j F'),
            'time' => fa_digits(date('H:i', strtotime($b['start_at']))),
            'barber' => $staff['name'] ?? '',
            'code' => $b['code'],
            'services' => implode('، ', DB::col('SELECT name FROM booking_items WHERE booking_id=?', [$b['id']])),
        ];
        Sms::template($u['mobile'], $b['status'] === 'pending' ? 'booking_pending' : 'booking_confirmed', $vars);
        if (Settings::bool('sms_notify_admin_new_booking') && $b['source'] === 'online') Sms::notifyAdmin('admin_new_booking', $vars);
    }

    public static function canCustomerChange(array $b, string $kind = 'cancel'): bool
    {
        if (!in_array($b['status'], ['pending', 'confirmed', 'awaiting_payment'], true)) return false;
        $hours = Settings::int($kind === 'cancel' ? 'cancel_window_hours' : 'reschedule_window_hours', 3);
        return strtotime($b['start_at']) - time() >= $hours * 3600;
    }

    /** Cancel one booking. Refunds the paid deposit to the wallet when allowed. */
    public static function cancel(array $b, string $reason = '', bool $byStaff = false, ?bool $refund = null, bool $notify = true): bool
    {
        $refund ??= $byStaff || Settings::get('deposit_refund_on_cancel') === 'wallet';
        $old = self::release((int)$b['id'], 'cancelled', ['pending', 'confirmed', 'awaiting_payment', 'held'], $refund, $reason);
        if (!$old) return false;
        if ($notify) self::notifyCancelled($old);
        if (strtotime($old['start_at']) > time()) Waitlist::onSlotFreed((int)$old['staff_id'], $old['start_at'], $old['end_at']);
        return true;
    }

    /** Whether a customer cancel of this booking (group) sends paid money back to the wallet. */
    public static function refundsOnCancel(array $b): bool
    {
        $paid = 0; $open = false;
        foreach (self::groupOf($b) as $g) { $paid += (int)$g['paid_amount']; $open = $open || in_array($g['status'], ['awaiting_payment', 'held'], true); }
        return $paid > 0 && ($open || Settings::get('deposit_refund_on_cancel') === 'wallet');
    }

    /** Cancel the booking and everyone booked with it; one SMS. */
    public static function cancelGroup(array $b, string $reason = '', bool $byStaff = false, ?bool $refund = null): int
    {
        $n = 0;
        $first = null;
        foreach (self::groupOf($b) as $g) {
            if (self::cancel($g, $reason, $byStaff, $refund, false)) { $n++; $first ??= $g; }
        }
        if ($first) self::notifyCancelled($first);
        return $n;
    }

    private static function notifyCancelled(array $b): void
    {
        if (!$b['user_id']) return;
        $u = DB::find('users', (int)$b['user_id']);
        if (!$u) return;
        Sms::template($u['mobile'], 'booking_cancelled', [
            'name' => $u['name'] ?: 'مشتری',
            'date' => Jalali::format($b['start_at'], 'l j F'),
            'time' => fa_digits(date('H:i', strtotime($b['start_at']))),
        ]);
    }

    /**
     * Single place that frees what a booking holds: status change, deposit back to the wallet, membership use,
     * coupon, pickup order. Locked and conditional, so cron, the gateway callback and staff can't race it.
     * Money paid toward a booking that was never confirmed always goes back to the wallet.
     * @return array|null the booking row before the change, or null when nothing changed
     */
    public static function release(int $id, string $to, array $from, bool $refund, string $reason = '', ?string $expiredBefore = null): ?array
    {
        return DB::tx(function () use ($id, $to, $from, $refund, $reason, $expiredBefore) {
            $b = DB::one('SELECT * FROM bookings WHERE id=? FOR UPDATE', [$id]);
            if (!$b || !in_array($b['status'], $from, true)) return null;
            if ($expiredBefore !== null && (!$b['hold_expires_at'] || $b['hold_expires_at'] >= $expiredBefore)) return null;
            $upd = ['status' => $to, 'hold_expires_at' => null, 'updated_at' => now()];
            if ($to === 'cancelled') $upd += ['cancelled_at' => now(), 'cancel_reason' => mb_substr($reason, 0, 255) ?: null];
            $unconfirmed = in_array($b['status'], ['awaiting_payment', 'held'], true);
            if ((int)$b['paid_amount'] > 0 && $b['user_id'] && ($refund || $unconfirmed)) {
                $why = $to === 'cancelled' ? 'بازگشت بیعانه نوبت ' : 'بازگشت بخش پرداخت‌شده نوبت ';
                Wallet::move((int)$b['user_id'], (int)$b['paid_amount'], $why . $b['code'], 'main', 'booking', (int)$b['id']);
                if ($to !== 'cancelled') $upd['paid_amount'] = 0;
            }
            DB::update('bookings', $upd, 'id=?', [$b['id']]);
            self::restoreMembership($b);
            Coupons::release('booking', (int)$b['id']);
            // Pickup order attached to this booking goes back to stock.
            foreach (DB::all("SELECT * FROM orders WHERE booking_id=? AND fulfillment='pickup' AND status IN ('awaiting_payment','processing','ready_pickup')", [$b['id']]) as $o) {
                Orders::cancel($o, $to === 'cancelled' ? 'لغو نوبت' : 'نوبت پرداخت نشد');
            }
            return $b;
        });
    }

    private static function restoreMembership(array $b): void
    {
        if (!$b['membership_id']) return;
        $m = DB::one('SELECT * FROM memberships WHERE id=? FOR UPDATE', [(int)$b['membership_id']]);
        if ($m && $m['status'] !== 'active') $m = self::activeMembership((int)$m['user_id'], true); // renewed since: give it back to the current one
        if (!$m) return;
        $rem = json_decode((string)$m['remaining'], true) ?: [];
        foreach (DB::all('SELECT service_id FROM booking_items WHERE booking_id=? AND price=0', [$b['id']]) as $it) {
            $k = (string)$it['service_id'];
            $rem[$k] = ($rem[$k] ?? 0) + 1;
        }
        DB::update('memberships', ['remaining' => json_encode($rem)], 'id=?', [$m['id']]);
    }

    /** Move a booking to a new time (and maybe a new barber). */
    public static function reschedule(array $b, int $staffId, int $start, bool $byStaff = false): array
    {
        return DB::tx(function () use ($b, $staffId, $start, $byStaff) {
            DB::one('SELECT id FROM staff WHERE id=? FOR UPDATE', [$staffId]);
            Slots::clearCache();
            $serviceIds = DB::col('SELECT service_id FROM booking_items WHERE booking_id=?', [$b['id']]);
            $q = Catalog::quote($staffId, array_map('intval', $serviceIds));
            $dur = max($q['duration'], (int)((strtotime($b['end_at']) - strtotime($b['start_at'])) / 60));
            if ($q['duration'] > 0) $dur = $q['duration'];
            if (!Slots::isFree($staffId, $start, $dur, (int)$b['id'], $byStaff)) return ['ok' => false, 'error' => 'این زمان آزاد نیست.'];
            if (!$byStaff) {
                // Customers may only pick a time the slot engine offers (no off-grid times)...
                if (!in_array($start, Slots::forStaff($staffId, date('Y-m-d', $start), $dur, (int)$b['id']), true)) return ['ok' => false, 'error' => 'این زمان آزاد نیست.'];
                // A different barber may charge differently (price overrides): the online move keeps the price, so only allow equal prices.
                if ($staffId !== (int)$b['staff_id']) {
                    $newPrice = array_column($q['items'], 'price', 'service_id');
                    foreach (DB::all('SELECT service_id, price FROM booking_items WHERE booking_id=? AND price>0', [$b['id']]) as $it) {
                        if ((int)($newPrice[$it['service_id']] ?? -1) !== (int)$it['price']) return ['ok' => false, 'error' => 'قیمت خدمات این آرایشگر فرق دارد؛ برای رزرو با او نوبت فعلی را لغو و دوباره رزرو کن.'];
                    }
                }
                // ...and an off-peak discount only travels to an equally discounted slot.
                if ((int)$b['offpeak_discount'] > 0 && Slots::offpeakPct($start) < max(1, Slots::offpeakPct(strtotime($b['start_at'])))) return ['ok' => false, 'error' => 'این نوبت با تخفیف ساعت خلوت ثبت شده و فقط به ساعت خلوت دیگری منتقل می‌شود.'];
            }
            $oldStaff = (int)$b['staff_id'];
            $oldStart = $b['start_at'];
            $oldEnd = $b['end_at'];
            DB::update('bookings', [
                'staff_id' => $staffId,
                'start_at' => date('Y-m-d H:i:s', $start),
                'end_at' => date('Y-m-d H:i:s', $start + $dur * 60),
                'reminder_day_sent' => 0, 'reminder_hour_sent' => 0, 'updated_at' => now(),
            ], 'id=?', [$b['id']]);
            $nb = DB::find('bookings', (int)$b['id']);
            if ($nb['user_id']) {
                $u = DB::find('users', (int)$nb['user_id']);
                $st = DB::find('staff', $staffId);
                Sms::template($u['mobile'], 'booking_rescheduled', [
                    'name' => $u['name'] ?: 'مشتری', 'date' => Jalali::format($nb['start_at'], 'l j F'),
                    'time' => fa_digits(date('H:i', $start)), 'barber' => $st['name'] ?? '',
                ]);
            }
            if (strtotime($oldStart) > time()) Waitlist::onSlotFreed($oldStaff, $oldStart, $oldEnd);
            return ['ok' => true, 'booking' => $nb];
        });
    }

    /** Service done: loyalty, cashback, commission, trusted status, visit cycle. */
    public static function complete(array $b): void
    {
        DB::tx(function () use ($b) {
            $b = DB::one('SELECT * FROM bookings WHERE id=? FOR UPDATE', [$b['id']]);
            if ($b['status'] === 'completed') return;
            DB::update('bookings', ['status' => 'completed', 'completed_at' => now(), 'hold_expires_at' => null, 'updated_at' => now()], 'id=?', [$b['id']]);
            $staff = DB::find('staff', (int)$b['staff_id']);
            if ($staff && (float)$staff['commission_service_pct'] > 0 && (int)$b['total'] > 0) {
                DB::run('INSERT IGNORE INTO commissions (staff_id, source, ref_id, base_amount, amount, created_at) VALUES (?,?,?,?,?,?)', [
                    $staff['id'], 'service', $b['id'], (int)$b['total'], (int)floor($b['total'] * (float)$staff['commission_service_pct'] / 100), now(),
                ]);
            }
            if (!$b['user_id'] || $b['guest_name']) return;
            $u = DB::one('SELECT * FROM users WHERE id=? FOR UPDATE', [$b['user_id']]);
            $visits = (int)$u['visits_count'] + 1;
            $avg = $u['avg_interval_days'];
            if ($u['last_visit_at']) {
                $gap = max(1, (int)round((strtotime($b['start_at']) - strtotime($u['last_visit_at'])) / 86400));
                if ($gap >= 5 && $gap <= 120) $avg = $avg ? (int)round(($avg * 2 + $gap) / 3) : $gap;
            }
            $trusted = (int)$u['trusted'] || ($visits >= Settings::int('trusted_after_visits', 3) && (int)$u['no_show_count'] === 0);
            $points = (int)floor((int)$b['total'] / 1000) * Settings::int('points_per_1000', 1);
            DB::update('users', [
                'visits_count' => $visits, 'avg_interval_days' => $avg, 'last_visit_at' => $b['start_at'],
                'trusted' => $trusted ? 1 : 0, 'points' => (int)$u['points'] + $points, 'cycle_reminded_at' => null,
            ], 'id=?', [$u['id']]);
            if (Settings::bool('cashback_enabled') && !(int)$b['cashback_given'] && (int)$b['total'] > 0) {
                $cb = (int)floor($b['total'] * Settings::int('cashback_pct', 5) / 100);
                if ($cb > 0) {
                    Wallet::move((int)$u['id'], $cb, 'کش‌بک اصلاح ' . $b['code'] . ' (فقط فروشگاه)', 'shop', 'booking', (int)$b['id']);
                    DB::update('bookings', ['cashback_given' => 1], 'id=?', [$b['id']]);
                }
            }
            // Referral bonus on the referred customer's first visit.
            if ($visits === 1 && $u['referred_by'] && Settings::int('referral_bonus') > 0) {
                Wallet::move((int)$u['referred_by'], Settings::int('referral_bonus'), 'هدیه معرفی دوست', 'main', 'user', (int)$u['id']);
                Wallet::move((int)$u['id'], Settings::int('referral_bonus'), 'هدیه اولین نوبت با معرفی دوست', 'main', 'user', (int)$u['referred_by']);
            }
        });
    }

    public static function noShow(array $b): bool
    {
        return DB::tx(function () use ($b) {
            $b = DB::one('SELECT * FROM bookings WHERE id=? FOR UPDATE', [$b['id']]);
            if (!$b || !in_array($b['status'], ['confirmed', 'pending'], true)) return false;
            DB::update('bookings', ['status' => 'no_show', 'updated_at' => now()], 'id=?', [$b['id']]);
            if ($b['user_id'] && !$b['guest_name']) {
                DB::run('UPDATE users SET no_show_count=no_show_count+1, trusted=0 WHERE id=?', [$b['user_id']]);
                $n = (int)DB::val('SELECT no_show_count FROM users WHERE id=?', [$b['user_id']]);
                if ($n >= Settings::int('no_show_block_after', 3) && Settings::int('no_show_block_after', 3) > 0) {
                    log_activity('customer.flagged', 'user #' . $b['user_id'] . ' reached ' . $n . ' no-shows');
                }
            }
            return true;
        });
    }

    private static function attachPickup(array $b, int $userId, array $products): void
    {
        $lines = [];
        foreach ($products as $pid) {
            $pid = (int)$pid;
            if ($pid > 0) $lines[$pid] = 1;
        }
        if (!$lines) return;
        Orders::createPickup($userId, (int)$b['id'], $lines, (int)$b['staff_id']);
    }

    public static function items(int $bookingId): array
    {
        return DB::all('SELECT * FROM booking_items WHERE booking_id=?', [$bookingId]);
    }

    /** iCalendar file for "add to calendar". */
    public static function ics(array $b): string
    {
        $staff = DB::find('staff', (int)$b['staff_id']);
        $site = (string)Settings::get('site_name');
        $fmt = fn($s) => gmdate('Ymd\THis\Z', strtotime($s));
        $desc = implode(', ', DB::col('SELECT name FROM booking_items WHERE booking_id=?', [$b['id']])) . ' - ' . ($staff['name'] ?? '');
        $esc = fn($s) => str_replace([',', ';', "\n"], ['\,', '\;', '\n'], (string)$s);
        return implode("\r\n", [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Barbershop//FA', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:' . $b['code'] . '@' . ($_SERVER['HTTP_HOST'] ?? 'barbershop'),
            'DTSTAMP:' . gmdate('Ymd\THis\Z'),
            'DTSTART:' . $fmt($b['start_at']),
            'DTEND:' . $fmt($b['end_at']),
            'SUMMARY:' . $esc('نوبت ' . $site),
            'DESCRIPTION:' . $esc($desc),
            'LOCATION:' . $esc((string)Settings::get('address')),
            'BEGIN:VALARM', 'TRIGGER:-PT2H', 'ACTION:DISPLAY', 'DESCRIPTION:' . $esc('نوبت ' . $site), 'END:VALARM',
            'END:VEVENT', 'END:VCALENDAR', '',
        ]);
    }

    /** Signed token for links in SMS (manage booking / review without logging in). */
    public static function token(array $b, string $purpose): string
    {
        return substr(hash_hmac('sha256', $purpose . '|' . $b['id'] . '|' . $b['code'], (string)config('app.key')), 0, 16);
    }

    public static function verifyToken(array $b, string $purpose, string $t): bool
    {
        return hash_equals(self::token($b, $purpose), $t);
    }
}
