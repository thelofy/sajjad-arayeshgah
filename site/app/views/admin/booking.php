<?php
$drinks = ['espresso' => 'اسپرسو', 'tea' => 'چای', 'water' => 'آب', 'none' => 'بدون نوشیدنی'];
$open = in_array($b['status'], ['confirmed', 'pending', 'awaiting_payment', 'held'], true);
$started = strtotime($b['start_at']) <= time() + 3600;
?>
<div class="cols">
  <div class="c-8">
    <section class="box">
      <div class="box__head">
        <h2><?= e(Jalali::format($b['start_at'], 'l j F Y')) ?>، ساعت <?= fa_digits(date('H:i', strtotime($b['start_at']))) ?> تا <?= fa_digits(date('H:i', strtotime($b['end_at']))) ?></h2>
        <span class="badge badge--<?= status_tone($b['status']) ?>"><?= e(status_label($b['status'])) ?></span>
      </div>
      <dl class="dl">
        <dt>آرایشگر</dt><dd><?= e($staff['name'] ?? '') ?></dd>
        <dt>خدمات</dt><dd><?= e(implode('، ', array_map(fn($i) => $i['name'] . ' (' . money($i['price'], false) . ')', $items))) ?></dd>
        <?php if (count($group) > 1): ?><dt>گروه</dt><dd><?php foreach ($group as $g): ?><a class="link" href="<?= url('admin/bookings/' . $g['id']) ?>"><?= e($g['guest_name'] ?: 'نفر اصلی') ?></a> <?php endforeach; ?></dd><?php endif; ?>
        <dt>مبلغ</dt><dd><strong><?= money($b['total']) ?></strong><?php if ((int)$b['offpeak_discount']): ?> <span class="hint-s">(تخفیف ساعت خلوت <?= money($b['offpeak_discount'], false) ?>)</span><?php endif; ?><?php if ((int)$b['discount']): ?> <span class="hint-s">(کد تخفیف <?= money($b['discount'], false) ?>)</span><?php endif; ?></dd>
        <?php if ((int)$b['deposit_amount']): ?><dt>بیعانه</dt><dd><?= money($b['deposit_amount']) ?>، پرداخت شده <?= money($b['paid_amount']) ?></dd><?php endif; ?>
        <dt>باقی‌مانده در سالن</dt><dd><strong><?= money(max(0, (int)$b['total'] - (int)$b['paid_amount'])) ?></strong></dd>
        <dt>ترجیحات</dt><dd><?= e(implode('، ', array_filter([$drinks[$b['pref_drink'] ?? ''] ?? '', $b['pref_mode'] === 'quiet' ? 'ترجیح سکوت' : ($b['pref_mode'] === 'chat' ? 'اهل گپ' : '')])) ?: '—') ?></dd>
        <?php if ($b['customer_note']): ?><dt>یادداشت مشتری</dt><dd><?= e($b['customer_note']) ?></dd><?php endif; ?>
        <dt>منبع</dt><dd><?= ['online' => 'آنلاین', 'walkin' => 'حضوری', 'phone' => 'تلفنی', 'admin' => 'پنل'][$b['source']] ?? e($b['source']) ?>، ثبت <?= e(jdate($b['created_at'], 'j F H:i')) ?></dd>
        <?php if ($b['cancel_reason']): ?><dt>دلیل لغو</dt><dd><?= e($b['cancel_reason']) ?></dd><?php endif; ?>
      </dl>
      <?php if ($styleRef): ?>
        <div class="mt-4" style="display:flex;gap:12px;align-items:center"><img class="thumb" style="width:72px;height:72px" src="<?= e(upload_url($styleRef['image'])) ?>" alt=""><div><p class="t-label">مدل انتخابی مشتری</p><p><?= e($styleRef['title'] ?: '') ?></p></div></div>
      <?php endif; ?>
    </section>

    <?php $early = $b['status'] !== 'completed' && strtotime($b['start_at']) > time() + 1800; ?>
    <?php if ($open && $early): ?>
    <section class="box"><p class="hint-s">فرم تسویه از نیم ساعت قبل از شروع نوبت فعال می‌شود.</p></section>
    <?php elseif ($open || $b['status'] === 'completed'): ?>
    <section class="box" id="complete">
      <div class="box__head"><h2><?= $b['status'] === 'completed' ? 'افزودن یادداشت استایل / نسخه' : 'تسویه و بستن نوبت' ?></h2></div>
      <form method="post" action="<?= url('admin/bookings/' . $b['id'] . '/complete') ?>" enctype="multipart/form-data" class="stack-4">
        <?= csrf_field() ?>
        <?php if ($b['status'] !== 'completed'): ?>
          <div class="fgrid">
            <?php if (Auth::can('bookings')): ?><div class="field"><label for="ft">مبلغ نهایی خدمات (تومان)</label><input class="input ltr" id="ft" name="final_total" value="<?= (int)$b['total'] ?>" inputmode="numeric"><p class="hint-s">اگر کار اضافه یا تخفیف داشت عوض کنید.</p></div><?php endif; ?>
          </div>
        <?php endif; ?>
        <div class="field"><label for="sn">حافظه استایل (برای دفعه بعد)</label><textarea class="textarea" id="sn" name="style_notes" maxlength="2000" placeholder="مثلا: فید از ۰.۵، بالا قیچی ۴ سانت، خط ریش گرد" style="min-height:80px"></textarea></div>
        <div class="field"><label for="sp">عکس نتیجه (با اجازه مشتری)</label><input class="input" type="file" id="sp" name="style_photo" accept="image/jpeg,image/png,image/webp"></div>
        <?php if ($u && !$b['guest_name']): ?>
        <div class="field">
          <p class="label">نسخه مراقبتی (محصولاتی که استفاده شد؛ با <?= fa_digits(Settings::int('prescription_discount_pct', 10)) ?>٪ تخفیف پیامک می‌شود)</p>
          <div class="chips-s"><?php foreach ($products as $p): ?><label class="chip"><input type="checkbox" name="rx[]" value="<?= (int)$p['id'] ?>" style="accent-color:var(--accent)"> <?= e($p['name']) ?></label><?php endforeach; ?></div>
        </div>
        <?php endif; ?>
        <?php if ($pickup && in_array($pickup['status'], ['processing', 'ready_pickup'], true)): ?>
          <label class="switch"><input type="checkbox" name="pickup_paid" value="1" checked> محصولات رزروشده (<?= money($pickup['total']) ?>) تحویل و پرداخت شد <span class="hint-s">(اگر برداشته شود، سفارش لغو و موجودی برمی‌گردد)</span></label>
        <?php endif; ?>
        <button class="btn"><?= $b['status'] === 'completed' ? 'ذخیره' : 'تسویه شد' ?></button>
      </form>
    </section>
    <?php endif; ?>

    <?php if ($open && Auth::can('bookings')): ?>
    <section class="box">
      <div class="box__head"><h2>جابه‌جایی</h2></div>
      <form method="post" action="<?= url('admin/bookings/' . $b['id'] . '/move') ?>" class="toolbar" style="margin:0">
        <?= csrf_field() ?>
        <select class="select" name="staff" aria-label="آرایشگر"><?php foreach ($allStaff as $s): ?><option value="<?= (int)$s['id'] ?>"<?= selected($b['staff_id'], $s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
        <select class="select" name="date" aria-label="تاریخ"><?= day_options(date('Y-m-d', strtotime($b['start_at'])), 60) ?></select>
        <input class="input ltr" name="time" value="<?= e(date('H:i', strtotime($b['start_at']))) ?>" style="width:90px" aria-label="ساعت" pattern="\d{2}:\d{2}">
        <button class="btn btn--sm btn--ghost">جابه‌جا کن</button>
      </form>
    </section>
    <?php endif; ?>
  </div>

  <div class="c-4">
    <section class="box stack-3">
      <div class="box__head" style="margin:0"><h2>مشتری</h2><?php if ($u && Auth::can('customers')): ?><a class="link" href="<?= url('admin/customers/' . $u['id']) ?>">پرونده</a><?php endif; ?></div>
      <?php if ($u): ?>
        <p><strong><?= e($b['guest_name'] ? $b['guest_name'] . ' (همراه ' . ($u['name'] ?: '') . ')' : ($u['name'] ?: 'بی‌نام')) ?></strong></p>
        <p><a class="link ltr" href="tel:<?= e($u['mobile']) ?>"><?= e(fa_digits($u['mobile'])) ?></a></p>
        <p class="hint-s"><?= fa_digits((int)$u['visits_count']) ?> مراجعه، <?= fa_digits((int)$u['no_show_count']) ?> عدم حضور<?= (int)$u['trusted'] ? '، مشتری مطمئن' : '' ?></p>
        <?php if ($u['admin_note']): ?><p class="alert alert--warn" style="padding:8px 12px"><?= e($u['admin_note']) ?></p><?php endif; ?>
      <?php endif; ?>
    </section>
    <?php if ($style): ?>
    <section class="box">
      <div class="box__head"><h2>حافظه استایل</h2></div>
      <ul class="timeline"><?php foreach ($style as $s): ?><li><p><?= nl2br(e((string)$s['notes'])) ?></p><?php if ($s['photo']): ?><img class="thumb mt-2" style="width:96px;height:96px" src="<?= e(upload_url($s['photo'])) ?>" alt=""><?php endif; ?><p class="hint-s"><?= e($s['sname'] ?? '') ?>، <?= e(jdate($s['created_at'], 'j F Y')) ?></p></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>
    <section class="box stack-3">
      <div class="box__head" style="margin:0"><h2>یادداشت داخلی</h2></div>
      <form method="post" action="<?= url('admin/bookings/' . $b['id'] . '/note') ?>" class="stack-2"><?= csrf_field() ?><textarea class="textarea" name="staff_note" maxlength="1000" style="min-height:70px" aria-label="یادداشت داخلی"><?= e((string)$b['staff_note']) ?></textarea><button class="btn btn--sm btn--ghost">ذخیره</button></form>
    </section>
    <?php if ($open || in_array($b['status'], ['pending', 'awaiting_payment'], true)): ?>
    <section class="box stack-3">
      <div class="box__head" style="margin:0"><h2>وضعیت</h2></div>
      <div class="actions">
        <?php if (in_array($b['status'], ['pending', 'awaiting_payment', 'held'], true)): ?><form method="post" action="<?= url('admin/bookings/' . $b['id'] . '/status') ?>"><?= csrf_field() ?><input type="hidden" name="to" value="confirmed"><button class="btn btn--sm">تایید نوبت</button></form><?php endif; ?>
        <?php if (in_array($b['status'], ['confirmed', 'pending'], true) && strtotime($b['start_at']) < time()): ?><form method="post" action="<?= url('admin/bookings/' . $b['id'] . '/status') ?>" data-confirm="مشتری نیامد؟"><?= csrf_field() ?><input type="hidden" name="to" value="no_show"><button class="btn btn--sm btn--ghost">نیامد</button></form><?php endif; ?>
      </div>
      <?php if ($open && Auth::can('bookings')): ?>
        <form method="post" action="<?= url('admin/bookings/' . $b['id'] . '/status') ?>" class="stack-2" data-confirm="نوبت لغو شود و به مشتری پیامک شود؟">
          <?= csrf_field() ?><input type="hidden" name="to" value="cancelled">
          <input class="input" name="reason" placeholder="دلیل لغو" maxlength="200" aria-label="دلیل لغو">
          <?php if ((int)$b['paid_amount'] > 0): ?><input type="hidden" name="refund" value="0"><label class="switch"><input type="checkbox" name="refund" value="1" checked> بیعانه به کیف پول برگردد</label><?php endif; ?>
          <button class="btn btn--sm btn--danger">لغو نوبت</button>
        </form>
      <?php endif; ?>
    </section>
    <?php endif; ?>
    <?php if ($history): ?>
    <section class="box">
      <div class="box__head"><h2>نوبت‌های دیگر</h2></div>
      <ul class="list" style="border:0"><?php foreach ($history as $h): ?><li style="padding-block:6px"><a href="<?= url('admin/bookings/' . $h['id']) ?>"><?= e(Jalali::format($h['start_at'], 'Y/m/d')) ?>، <?= e($h['sname']) ?></a><span class="badge badge--<?= status_tone($h['status']) ?>"><?= e(status_label($h['status'])) ?></span></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>
    <?php if ($payments): ?>
    <section class="box">
      <div class="box__head"><h2>پرداخت‌ها</h2></div>
      <ul class="list" style="border:0"><?php foreach ($payments as $p): ?><li style="padding-block:6px"><span><?= money($p['amount']) ?> <span class="hint-s ltr"><?= e((string)$p['ref_code']) ?></span></span><span class="badge badge--<?= status_tone($p['status']) ?>"><?= e(status_label($p['status'])) ?></span></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>
  </div>
</div>
