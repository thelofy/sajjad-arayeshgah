<?php
$tabs = ['general' => 'عمومی و برند', 'booking' => 'نوبت‌دهی', 'deposit' => 'بیعانه', 'loyalty' => 'وفاداری و پیامک خودکار', 'shop' => 'فروشگاه', 'payment' => 'درگاه پرداخت', 'security' => 'امنیت و نمادها'];
$t = fn($k, $label, $hint = '', $attrs = '') => '<div class="field"><label for="s-' . $k . '">' . $label . '</label><input class="input" id="s-' . $k . '" name="' . $k . '" value="' . e((string)($s[$k] ?? '')) . '"' . $attrs . '>' . ($hint ? '<span class="hint-s">' . $hint . '</span>' : '') . '</div>';
$n = fn($k, $label, $hint = '') => $t($k, $label, $hint, ' inputmode="numeric" dir="ltr"');
$m = fn($k, $label, $hint = '') => $t($k, $label, $hint, ' inputmode="numeric" dir="ltr" data-money');
$b = fn($k, $label, $hint = '') => '<label class="switch full"><input type="checkbox" name="' . $k . '" value="1"' . checked(($s[$k] ?? '0') === '1') . '> ' . $label . ($hint ? ' <span class="hint-s">' . $hint . '</span>' : '') . '</label>';
?>
<nav class="tabs" aria-label="بخش‌های تنظیمات"><?php foreach ($tabs as $k => $l): ?><a href="<?= url('admin/settings', ['tab' => $k]) ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<form method="post" enctype="multipart/form-data" action="<?= url('admin/settings', ['tab' => $tab]) ?>" class="box">
  <?= csrf_field() ?>
  <div class="fgrid">
  <?php if ($tab === 'general'): ?>
    <?= $t('site_name', 'نام برند', 'در همه صفحه‌ها، پیامک‌ها و فاکتورها نمایش داده می‌شود.', ' required maxlength="80"') ?>
    <?= $t('site_tagline', 'زیرعنوان') ?>
    <div class="field two"><label for="s-desc">توضیح کوتاه سایت (برای گوگل)</label><textarea class="textarea" id="s-desc" name="site_description" maxlength="300"><?= e($s['site_description']) ?></textarea></div>
    <?= $t('theme_hero_title', 'تیتر صفحه اول') ?>
    <div class="field"><label for="s-ht">متن صفحه اول</label><textarea class="textarea" id="s-ht" name="theme_hero_text" maxlength="400" style="min-height:70px"><?= e($s['theme_hero_text']) ?></textarea></div>
    <div class="field"><label for="s-logo">لوگو</label><?php if ($s['logo']): ?><img src="<?= e(upload_url($s['logo'])) ?>" alt="" style="max-height:48px;width:auto"><label class="switch"><input type="checkbox" name="logo_remove" value="1"> حذف لوگو و استفاده از نام</label><?php endif; ?><input class="input" type="file" id="s-logo" name="logo" accept="image/*"></div>
    <div class="field"><label for="s-hero">عکس اصلی صفحه اول</label><img src="<?= e(upload_url($s['hero_image'])) ?>" alt="" style="max-height:90px;width:auto;border-radius:6px"><input class="input" type="file" id="s-hero" name="hero_image" accept="image/*"></div>
    <?= $t('phone', 'تلفن سالن', '', ' dir="ltr"') ?>
    <?= $t('whatsapp', 'واتس‌اپ', '', ' dir="ltr"') ?>
    <?= $t('instagram', 'اینستاگرام (بدون @)', '', ' dir="ltr"') ?>
    <?= $t('telegram', 'تلگرام (بدون @)', '', ' dir="ltr"') ?>
    <?= $t('city', 'شهر') ?>
    <?= $t('district', 'محله') ?>
    <div class="field two"><label for="s-addr">آدرس کامل</label><input class="input" id="s-addr" name="address" value="<?= e($s['address']) ?>" maxlength="300"></div>
    <?= $t('map_url', 'لینک نقشه (نشان / گوگل مپ / بلد)', 'با https شروع شود.', ' dir="ltr"') ?>
    <?= $t('hours_text', 'متن ساعت کاری', 'فقط برای نمایش؛ ساعت واقعی رزرو از ساعت کاری آرایشگرها می‌آید.') ?>
    <div class="field two"><label for="s-kw">کلمات کلیدی</label><input class="input" id="s-kw" name="meta_keywords" value="<?= e($s['meta_keywords']) ?>"></div>
  <?php elseif ($tab === 'booking'): ?>
    <?= $b('booking_enabled', 'رزرو آنلاین فعال است') ?>
    <?= $b('auto_confirm', 'تایید خودکار نوبت‌ها', '(خاموش: هر نوبت باید از پنل تایید شود)') ?>
    <?= $n('booking_days_ahead', 'تا چند روز آینده قابل رزرو باشد') ?>
    <?= $n('booking_min_notice_min', 'حداقل فاصله تا نوبت (دقیقه)', 'مثلا ۶۰ یعنی نوبت کمتر از یک ساعت دیگر آنلاین گرفته نمی‌شود.') ?>
    <?= $n('slot_step_min', 'فاصله شروع ساعت‌ها (دقیقه)', '۱۰ یا ۱۵ پیشنهاد می‌شود؛ ساعت‌ها پیوسته و بدون جای خالی چیده می‌شوند.') ?>
    <?= $n('hold_minutes', 'مدت نگه‌داشتن نوبت تا پرداخت بیعانه (دقیقه)') ?>
    <?= $n('cancel_window_hours', 'لغو توسط مشتری تا چند ساعت قبل') ?>
    <?= $n('reschedule_window_hours', 'جابه‌جایی توسط مشتری تا چند ساعت قبل') ?>
    <?= $n('max_group_size', 'حداکثر نفرات رزرو گروهی') ?>
    <?= $n('no_show_block_after', 'بعد از چند بار نیامدن، بیعانه همیشه اجباری شود', '۰ یعنی غیرفعال') ?>
  <?php elseif ($tab === 'deposit'): ?>
    <?= $b('deposit_enabled', 'دریافت بیعانه برای رزرو آنلاین فعال است') ?>
    <div class="field"><label for="s-dm">نوع بیعانه</label><select class="select" id="s-dm" name="deposit_mode"><option value="percent"<?= selected($s['deposit_mode'], 'percent') ?>>درصدی از مبلغ نوبت</option><option value="fixed"<?= selected($s['deposit_mode'], 'fixed') ?>>مبلغ ثابت (تومان)</option></select></div>
    <?= $n('deposit_value', 'مقدار بیعانه (درصد یا تومان)') ?>
    <?= $m('deposit_min_total', 'فقط برای نوبت‌های بالای این مبلغ (تومان)', '۰ یعنی همه نوبت‌ها') ?>
    <?= $b('trusted_skip_deposit', 'بیعانه هوشمند: مشتری‌های مطمئن بیعانه نمی‌دهند') ?>
    <?= $n('trusted_after_visits', 'مشتری بعد از چند مراجعه موفق «مطمئن» حساب شود', 'مشتری با سابقه نیامدن هیچ‌وقت خودکار مطمئن نمی‌شود.') ?>
    <div class="field"><label for="s-dr">بیعانه در صورت لغو به‌موقع</label><select class="select" id="s-dr" name="deposit_refund_on_cancel"><option value="wallet"<?= selected($s['deposit_refund_on_cancel'], 'wallet') ?>>به کیف پول مشتری برگردد</option><option value="none"<?= selected($s['deposit_refund_on_cancel'], 'none') ?>>برنگردد</option></select></div>
    <p class="hint-s full">برای هر خدمت هم می‌توانید بیعانه جداگانه (یا بدون بیعانه) تعیین کنید: خدمات › ویرایش خدمت.</p>
  <?php elseif ($tab === 'loyalty'): ?>
    <?= $b('cashback_enabled', 'کش‌بک: درصدی از هر نوبت انجام‌شده به «اعتبار خرید فروشگاه» مشتری اضافه شود') ?>
    <?= $n('cashback_pct', 'درصد کش‌بک') ?>
    <?= $n('points_per_1000', 'امتیاز باشگاه به ازای هر ۱۰۰۰ تومان') ?>
    <?= $m('referral_bonus', 'هدیه معرفی دوست (تومان، به هر دو نفر)') ?>
    <?= $b('cycle_reminder_enabled', 'یادآوری چرخه اصلاح', '(بر اساس فاصله معمول مراجعه هر مشتری)') ?>
    <?= $b('birthday_sms_enabled', 'پیامک تبریک تولد با کد تخفیف') ?>
    <?= $n('birthday_discount_pct', 'درصد تخفیف تولد') ?>
    <?= $n('prescription_discount_pct', 'درصد تخفیف «نسخه آرایشگر»') ?>
    <?= $n('prescription_delay_min', 'ارسال نسخه آرایشگر چند دقیقه بعد از پایان کار') ?>
    <?= $b('review_request_enabled', 'پیامک درخواست نظر بعد از هر نوبت') ?>
  <?php elseif ($tab === 'shop'): ?>
    <?= $b('shop_enabled', 'فروشگاه آنلاین فعال است') ?>
    <?= $m('shipping_post', 'هزینه ارسال پستی (تومان)') ?>
    <?= $m('shipping_courier', 'هزینه پیک (تومان)') ?>
    <?= $m('free_shipping_over', 'ارسال رایگان برای خرید بالای (تومان)', '۰ یعنی غیرفعال') ?>
    <?= $t('courier_cities', 'شهرهای دارای پیک (با ویرگول)') ?>
    <?= $n('low_stock_threshold', 'هشدار موجودی کم از') ?>
  <?php elseif ($tab === 'payment'): ?>
    <?php if (!$owner): ?><p class="alert alert--warn full">تنظیمات درگاه فقط توسط مدیر کل قابل تغییر است.</p><?php endif; ?>
    <div class="field two"><label for="s-zp">کد درگاه (Merchant ID) زرین‌پال</label><input class="input ltr" id="s-zp" name="zarinpal_merchant" value="" placeholder="<?= $s['zarinpal_merchant'] ? 'ذخیره شده: ••••' . e(substr($s['zarinpal_merchant'], -4)) . ' (برای تغییر، کد جدید را وارد کنید)' : 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx' ?>" autocomplete="off"<?= $owner ? '' : ' disabled' ?>><span class="hint-s">از پنل زرین‌پال › درگاه‌ها › تنظیمات درگاه کپی کنید. نشانی بازگشت: <span class="ltr"><?= e(abs_url('payment/callback')) ?></span></span></div>
    <label class="switch full"><input type="checkbox" name="zarinpal_sandbox" value="1"<?= checked($s['zarinpal_sandbox'] === '1') ?><?= $owner ? '' : ' disabled' ?>> حالت آزمایشی (Sandbox) — پیش از راه‌اندازی واقعی حتما خاموش شود</label>
    <p class="full"><?= match ($payState) {
        'live' => '<span class="badge badge--ok">درگاه آماده است و پول واقعی دریافت می‌کند</span>',
        'sandbox' => '<span class="badge badge--wait">حالت آزمایشی (Sandbox) — پول واقعی دریافت نمی‌شود</span>',
        'mock' => '<span class="badge badge--wait">درگاه نمایشی محیط توسعه — پول واقعی دریافت نمی‌شود</span>',
        'blocked' => '<span class="badge badge--bad">حالت آزمایشی روی سایت واقعی کار نمی‌کند (برای جلوگیری از پرداخت بدون پول). آن را خاموش کنید و کد درگاه را وارد کنید.</span>',
        default => '<span class="badge badge--bad">درگاه تنظیم نشده؛ تا وقتی کد درگاه وارد نشود، پرداخت آنلاین و بیعانه کار نمی‌کند.</span>',
    } ?></p>
  <?php else: ?>
    <?php if (!$owner): ?><p class="alert alert--warn full">این بخش فقط توسط مدیر کل قابل تغییر است.</p><?php endif; ?>
    <?= $b('admin_2fa', 'ورود دومرحله‌ای پنل با پیامک', '(نیازمند فعال بودن پنل پیامک)') ?>
    <?= $b('maintenance', 'حالت تعمیر: سایت برای بازدیدکننده‌ها بسته شود', '(پنل مدیریت باز می‌ماند)') ?>
    <div class="field two"><label for="s-en">کد نماد اعتماد (اینماد)</label><textarea class="textarea ltr" id="s-en" name="enamad_code" style="min-height:70px" placeholder="&lt;a referrerpolicy='origin' target='_blank' href='https://trustseal.enamad.ir/?id=...&amp;Code=...'&gt;..."<?= $owner ? '' : ' disabled' ?>><?= e($s['enamad_code']) ?></textarea><span class="hint-s">کدی که اینماد می‌دهد را کامل بچسبانید؛ فقط شناسه آن برداشته و به‌شکل امن ذخیره می‌شود.</span></div>
    <?= $t('google_verify', 'کد تایید Google Search Console', 'فقط مقدار content', ' dir="ltr"' . ($owner ? '' : ' disabled')) ?>
  <?php endif; ?>
  </div>
  <div class="actions mt-5"><button class="btn">ذخیره</button></div>
</form>
<?php if ($owner): ?><p class="hint-s mt-4">پشتیبان کامل پایگاه داده: <a class="link" href="<?= url('admin/backup') ?>">دانلود فایل پشتیبان</a> (فایل را جای امن نگه دارید؛ شامل اطلاعات مشتری‌هاست.)</p><?php endif; ?>
