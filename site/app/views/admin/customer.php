<?php
$hp = ['straight' => 'موی صاف', 'wavy' => 'موج‌دار', 'curly' => 'فر', 'thin' => 'نازک', 'oval' => 'صورت بیضی', 'round' => 'صورت گرد', 'square' => 'زاویه‌دار', 'long' => 'کشیده'];
$drinks = ['espresso' => 'اسپرسو', 'tea' => 'چای', 'water' => 'آب', 'none' => 'بدون نوشیدنی'];
?>
<div class="kpis">
  <div class="kpi"><small>مراجعه</small><strong><?= fa_digits((int)$u['visits_count']) ?></strong> <em><?= $u['avg_interval_days'] ? 'هر ' . fa_digits((int)$u['avg_interval_days']) . ' روز' : '' ?></em></div>
  <div class="kpi"><small>مجموع خرید</small><strong><?= money($spent, false) ?></strong> <em>تومان</em></div>
  <div class="kpi"><small>کیف پول / اعتبار خرید</small><strong><?= money($u['wallet_balance'], false) ?></strong> <em>/ <?= money($u['shop_credit'], false) ?></em></div>
  <div class="kpi"><small>امتیاز</small><strong><?= fa_digits((int)$u['points']) ?></strong> <em><?= $membership ? 'اشتراک فعال' : '' ?></em></div>
</div>
<div class="cols">
  <div class="c-8">
    <section class="box">
      <div class="box__head"><h2>نوبت‌ها</h2></div>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>زمان</th><th>خدمات</th><th>آرایشگر</th><th class="num">مبلغ</th><th>وضعیت</th></tr></thead>
        <tbody>
        <?php foreach ($bookings as $b): ?><tr><td><a href="<?= url('admin/bookings/' . $b['id']) ?>"><?= e(Jalali::format($b['start_at'], 'Y/m/d')) ?> <?= fa_digits(date('H:i', strtotime($b['start_at']))) ?></a><?= $b['guest_name'] ? ' <span class="hint-s">(' . e($b['guest_name']) . ')</span>' : '' ?></td><td class="wrap-ok"><?= e((string)$b['services']) ?></td><td><?= e($b['sname']) ?></td><td class="num"><?= money($b['total'], false) ?></td><td><span class="badge badge--<?= status_tone($b['status']) ?>"><?= e(status_label($b['status'])) ?></span></td></tr><?php endforeach; ?>
        <?php if (!$bookings): ?><tr><td colspan="5" class="center muted">نوبتی ندارد.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </section>
    <?php if ($orders): ?>
    <section class="box">
      <div class="box__head"><h2>سفارش‌ها</h2></div>
      <div class="tbl-wrap"><table class="tbl"><tbody>
        <?php foreach ($orders as $o): ?><tr><td><a class="ltr" href="<?= url('admin/orders/' . $o['id']) ?>"><?= e($o['code']) ?></a></td><td><?= e(jdate($o['created_at'], 'Y/m/d')) ?></td><td class="num"><?= money($o['total'], false) ?></td><td><span class="badge badge--<?= status_tone($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </section>
    <?php endif; ?>
    <section class="box">
      <div class="box__head"><h2>حافظه استایل</h2></div>
      <?php if ($style): ?><ul class="timeline" style="margin-bottom:16px"><?php foreach ($style as $s): ?><li><p><?= nl2br(e((string)$s['notes'])) ?></p><?php if ($s['photo']): ?><img class="thumb mt-2" style="width:96px;height:96px" src="<?= e(upload_url($s['photo'])) ?>" alt=""><?php endif; ?><p class="hint-s"><?= e($s['sname'] ?? '') ?>، <?= e(jdate($s['created_at'], 'j F Y')) ?></p></li><?php endforeach; ?></ul><?php endif; ?>
      <form method="post" action="<?= url('admin/customers/' . $u['id'] . '/style') ?>" enctype="multipart/form-data" class="fgrid">
        <?= csrf_field() ?>
        <div class="field two"><label for="sn">یادداشت جدید</label><textarea class="textarea" id="sn" name="notes" maxlength="2000" style="min-height:70px"></textarea></div>
        <div class="stack-2"><div class="field"><label for="ss">آرایشگر</label><select class="select" id="ss" name="staff"><option value="">—</option><?php foreach ($staffList as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div><div class="field"><label for="sph">عکس</label><input class="input" type="file" id="sph" name="photo" accept="image/*"></div></div>
        <div class="full"><button class="btn btn--sm btn--ghost">افزودن</button></div>
      </form>
    </section>
    <?php if ($tx): ?>
    <section class="box">
      <div class="box__head"><h2>گردش کیف پول</h2></div>
      <div class="tbl-wrap"><table class="tbl"><tbody>
        <?php foreach ($tx as $t): ?><tr><td><?= e(jdate($t['created_at'], 'Y/m/d H:i')) ?></td><td class="wrap-ok"><?= e($t['reason']) ?></td><td><?= $t['wallet'] === 'shop' ? 'اعتبار خرید' : 'کیف پول' ?></td><td class="num" style="color:<?= (int)$t['amount'] >= 0 ? 'var(--ok)' : 'var(--bad)' ?>"><?= (int)$t['amount'] >= 0 ? '+' : '−' ?><?= money(abs((int)$t['amount']), false) ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </section>
    <?php endif; ?>
  </div>
  <div class="c-4">
    <section class="box">
      <form method="post" action="<?= url('admin/customers/' . $u['id']) ?>" class="stack-3">
        <?= csrf_field() ?>
        <p class="ltr" style="font-size:18px"><a class="link" href="tel:<?= e($u['mobile']) ?>"><?= e(fa_digits($u['mobile'])) ?></a></p>
        <div class="field"><label for="cn">نام</label><input class="input" id="cn" name="name" value="<?= e((string)$u['name']) ?>" maxlength="100"></div>
        <div class="field"><label for="cb">تاریخ تولد</label><input class="input ltr" id="cb" name="birth" value="<?= $u['birth_date'] ? e(Jalali::format($u['birth_date'], 'Y/m/d')) : '' ?>" placeholder="۱۳۷۰/۰۶/۱۵"></div>
        <div class="field"><label for="ca">یادداشت مدیریت (فقط پرسنل می‌بینند)</label><textarea class="textarea" id="ca" name="admin_note" maxlength="500" style="min-height:60px"><?= e((string)$u['admin_note']) ?></textarea></div>
        <label class="switch"><input type="checkbox" name="trusted" value="1"<?= checked((int)$u['trusted']) ?>> مشتری مطمئن (بدون بیعانه)</label>
        <label class="switch"><input type="checkbox" name="sms_opt_in" value="1"<?= checked((int)$u['sms_opt_in']) ?>> پیامک تبلیغاتی</label>
        <div class="field"><label for="cs">وضعیت حساب</label><select class="select" id="cs" name="status"><option value="active">فعال</option><option value="blocked"<?= selected($u['status'], 'blocked') ?>>مسدود</option></select></div>
        <button class="btn btn--sm">ذخیره</button>
      </form>
      <p class="hint-s mt-4"><?= $u['hair_profile'] ? e(implode('، ', array_map(fn($k) => $hp[$k] ?? $k, explode(',', $u['hair_profile'])))) . '، ' : '' ?><?= e($drinks[$u['pref_drink'] ?? ''] ?? '') ?><?= $u['pref_mode'] === 'quiet' ? '، سکوت' : '' ?>، عضو از <?= e(jdate($u['created_at'], 'j F Y')) ?></p>
    </section>
    <section class="box">
      <div class="box__head"><h2>پیامک</h2></div>
      <form method="post" action="<?= url('admin/customers/' . $u['id'] . '/sms') ?>" class="stack-2"><?= csrf_field() ?><textarea class="textarea" name="text" maxlength="600" style="min-height:70px" aria-label="متن پیامک" required></textarea><button class="btn btn--sm btn--ghost">ارسال</button></form>
    </section>
    <section class="box">
      <div class="box__head"><h2>کیف پول</h2></div>
      <form method="post" action="<?= url('admin/customers/' . $u['id'] . '/wallet') ?>" class="stack-2" data-confirm="کیف پول تغییر کند؟">
        <?= csrf_field() ?>
        <div class="seg"><input type="radio" name="dir" id="wd-add" value="add" checked><label for="wd-add">افزایش</label><input type="radio" name="dir" id="wd-sub" value="sub"><label for="wd-sub">کاهش</label></div>
        <select class="select" name="wallet" aria-label="نوع"><option value="main">کیف پول</option><option value="shop">اعتبار خرید</option></select>
        <input class="input ltr" name="amount" placeholder="مبلغ (تومان)" inputmode="numeric" data-money aria-label="مبلغ" required>
        <input class="input" name="reason" placeholder="توضیح (مثلا جبران تاخیر)" maxlength="200" aria-label="توضیح" required>
        <button class="btn btn--sm btn--ghost">ثبت</button>
      </form>
    </section>
  </div>
</div>
