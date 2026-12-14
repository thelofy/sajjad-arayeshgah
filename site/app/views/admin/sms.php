<?php
$drv = $s['sms_driver'];
$help = ['otp' => '{code}', 'booking_confirmed' => '{name} {date} {time} {barber} {code}', 'booking_pending' => '{name} {date} {time}', 'booking_cancelled' => '{name} {date} {time}', 'booking_rescheduled' => '{name} {date} {time} {barber}', 'reminder_day' => '{name} {time} {barber} {link}', 'reminder_hour' => '{name} {time}', 'review_request' => '{name} {barber} {link}', 'prescription' => '{barber} {products} {coupon} {discount} {link}', 'cycle_reminder' => '{name} {days} {slot} {link}', 'waitlist_offer' => '{date} {time} {barber} {minutes} {link}', 'birthday' => '{name} {discount} {coupon}', 'order_paid' => '{name} {code} {amount}', 'order_shipped' => '{code} {tracking}', 'order_ready' => '{code}', 'giftcard' => '{recipient} {sender} {amount} {message} {code} {link}', 'membership_active' => '{name} {plan} {until}', 'admin_new_booking' => '{name} {services} {date} {time} {barber}', 'admin_new_order' => '{code} {amount} {name}', 'staff_2fa' => '{code}'];
?>
<div class="kpis">
  <div class="kpi"><small>سرویس فعال</small><strong style="font-size:20px"><?= e(Sms::DRIVERS[$drv] ?? $drv) ?></strong></div>
  <div class="kpi"><small>ارسال موفق ۳۰ روز</small><strong><?= fa_digits((int)$stats['ok']) ?></strong> <em><?= (int)$stats['bad'] ? fa_digits((int)$stats['bad']) . ' ناموفق' : '' ?></em></div>
</div>
<div class="cols">
  <section class="box c-5">
    <div class="box__head"><h2>اتصال به پنل پیامک</h2></div>
    <form method="post" action="<?= url('admin/sms') ?>" class="stack-3" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="act" value="config">
      <div class="field"><label for="d">سرویس‌دهنده</label><select class="select" id="d" name="sms_driver" data-sms-driver><?php foreach (Sms::DRIVERS as $k => $l): ?><option value="<?= $k ?>"<?= selected($drv, $k) ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="field" data-drivers="kavenegar ippanel smsir"><label for="k">کلید API</label><input class="input ltr" id="k" name="sms_api_key" value="" placeholder="<?= $s['sms_api_key'] ? 'ذخیره شده — برای تغییر مقدار جدید وارد کنید' : '' ?>"></div>
      <div class="field" data-drivers="melipayamak"><label for="u">نام کاربری</label><input class="input ltr" id="u" name="sms_username" value="<?= e($s['sms_username']) ?>"></div>
      <div class="field" data-drivers="melipayamak"><label for="p">رمز عبور / کلید وب‌سرویس</label><input class="input ltr" type="password" id="p" name="sms_password" value="" placeholder="<?= $s['sms_password'] ? 'ذخیره شده' : '' ?>"></div>
      <div class="field" data-drivers="kavenegar ippanel melipayamak smsir"><label for="sn">شماره خط ارسال</label><input class="input ltr" id="sn" name="sms_sender" value="<?= e($s['sms_sender']) ?>"></div>
      <div class="field"><label for="am">موبایل مدیر (برای اطلاع نوبت و سفارش جدید)</label><input class="input ltr" id="am" name="sms_admin_mobile" value="<?= e($s['sms_admin_mobile']) ?>" inputmode="tel"></div>
      <label class="switch"><input type="checkbox" name="sms_notify_admin_new_booking" value="1"<?= checked($s['sms_notify_admin_new_booking'] === '1') ?>> پیامک نوبت جدید به مدیر</label>
      <button class="btn btn--sm">ذخیره اتصال</button>
    </form>
    <hr style="border:0;border-top:1px solid var(--line);margin:20px 0">
    <form method="post" action="<?= url('admin/sms') ?>" class="toolbar" style="margin:0"><?= csrf_field() ?><input type="hidden" name="act" value="test"><input class="input grow ltr" name="mobile" placeholder="09…" inputmode="tel" aria-label="موبایل برای تست" required><button class="btn btn--sm btn--ghost">ارسال تست</button></form>
    <form method="post" action="<?= url('admin/sms') ?>" class="mt-3"><?= csrf_field() ?><input type="hidden" name="act" value="credit"><button class="btn btn--xs btn--ghost">نمایش اعتبار پنل</button></form>
    <p class="hint-s mt-4">نکته: اپراتورها برای پیامک‌های خدماتی (به‌خصوص کد ورود) ارسال با «پترن» را الزامی کرده‌اند. در پنل سرویس‌دهنده برای هر متن پترن بسازید و کد آن را جلوی همان پیامک وارد کنید؛ متغیرها همان نام‌های داخل آکولاد هستند.</p>
  </section>
  <section class="box c-7">
    <div class="box__head"><h2>متن پیامک‌ها</h2></div>
    <form method="post" action="<?= url('admin/sms') ?>"><?= csrf_field() ?><input type="hidden" name="act" value="tpl">
      <div class="stack-4">
      <?php foreach ($templates as $tp): ?>
        <div class="stack-2" style="padding-bottom:16px;border-bottom:1px solid var(--line)">
          <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;flex-wrap:wrap"><strong><?= e($tp['title']) ?></strong>
            <label class="switch"><input type="checkbox" name="tpl[<?= e($tp['key']) ?>][active]" value="1"<?= checked((int)$tp['active'] || $tp['key'] === 'otp') ?><?= $tp['key'] === 'otp' ? ' disabled' : '' ?>> فعال</label></div>
          <textarea class="textarea" name="tpl[<?= e($tp['key']) ?>][body]" maxlength="700" style="min-height:76px" aria-label="متن <?= e($tp['title']) ?>"><?= e($tp['body']) ?></textarea>
          <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><input class="input ltr" style="max-width:200px;min-height:36px" name="tpl[<?= e($tp['key']) ?>][pattern]" value="<?= e((string)$tp['pattern_code']) ?>" placeholder="کد پترن (اختیاری)" aria-label="کد پترن"><span class="hint-s ltr"><?= e($help[$tp['key']] ?? '') ?></span>
            <button class="btn btn--xs btn--ghost" form="reset-<?= e($tp['key']) ?>">متن پیش‌فرض</button></div>
        </div>
      <?php endforeach; ?>
      </div>
      <button class="btn btn--sm mt-4">ذخیره متن‌ها</button>
    </form>
    <?php foreach ($templates as $tp): ?><form method="post" action="<?= url('admin/sms') ?>" id="reset-<?= e($tp['key']) ?>" data-confirm="متن این پیامک به حالت پیش‌فرض برگردد؟" hidden><?= csrf_field() ?><input type="hidden" name="act" value="reset"><input type="hidden" name="key" value="<?= e($tp['key']) ?>"></form><?php endforeach; ?>
  </section>
</div>
