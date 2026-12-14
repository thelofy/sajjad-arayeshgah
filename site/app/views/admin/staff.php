<?php $v = fn($k, $d = '') => $st[$k] ?? $d; $pct = fn($x) => rtrim(rtrim((string)$x, '0'), '.'); ?>
<form method="post" enctype="multipart/form-data" action="<?= url($st ? 'admin/staff/' . $st['id'] : 'admin/staff/new') ?>" class="cols">
  <?= csrf_field() ?>
  <div class="c-8">
    <section class="box fgrid">
      <div class="field"><label for="n">نام</label><input class="input" id="n" name="name" value="<?= e($v('name')) ?>" maxlength="100" required></div>
      <div class="field"><label for="t">عنوان</label><input class="input" id="t" name="title" value="<?= e($v('title')) ?>" maxlength="120" placeholder="استاد فید و اصلاح کلاسیک"></div>
      <div class="field two"><label for="bio">معرفی کوتاه</label><textarea class="textarea" id="bio" name="bio" maxlength="2000"><?= e($v('bio')) ?></textarea></div>
      <div class="field"><label for="sp">تخصص‌ها (با ویرگول)</label><input class="input" id="sp" name="specialties" value="<?= e($v('specialties')) ?>" maxlength="255" placeholder="فید، ریش، داماد"></div>
      <div class="field"><label for="ig">اینستاگرام</label><input class="input ltr" id="ig" name="instagram" value="<?= e($v('instagram')) ?>" maxlength="60" placeholder="username"></div>
    </section>
    <section class="box">
      <div class="box__head"><h2>خدمات این آرایشگر</h2></div>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>خدمت</th><th>قیمت ویژه (پایه)</th><th>مدت ویژه</th></tr></thead>
        <tbody><?php foreach ($services as $sv): $l = $links[$sv['id']] ?? null; ?>
          <tr><td><label class="switch"><input type="checkbox" name="services[]" value="<?= (int)$sv['id'] ?>"<?= checked($l || !$st) ?>> <?= e($sv['name']) ?></label></td>
          <td><input class="input ltr" style="min-height:38px" name="po[<?= (int)$sv['id'] ?>]" value="<?= $l && $l['price_override'] !== null ? (int)$l['price_override'] : '' ?>" placeholder="<?= money($sv['price'], false) ?>" inputmode="numeric" data-money aria-label="قیمت ویژه <?= e($sv['name']) ?>"></td>
          <td><input class="input ltr" style="min-height:38px;width:90px" name="do[<?= (int)$sv['id'] ?>]" value="<?= $l && $l['duration_override'] !== null ? (int)$l['duration_override'] : '' ?>" placeholder="<?= fa_digits((int)$sv['duration_min']) ?>" inputmode="numeric" aria-label="مدت ویژه <?= e($sv['name']) ?>"></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    </section>
  </div>
  <div class="c-4">
    <section class="box stack-3">
      <div class="field"><label for="ph">عکس</label><?php if ($v('photo')): ?><img class="thumb" style="width:120px;height:150px" src="<?= e(upload_url($v('photo'))) ?>" alt=""><?php endif; ?><input class="input" type="file" id="ph" name="photo" accept="image/*"></div>
      <div class="field"><label for="ch">شماره صندلی</label><input class="input ltr" id="ch" name="chair_no" value="<?= e($v('chair_no')) ?>" maxlength="10"></div>
      <div class="field"><label for="cs">پورسانت خدمات (٪)</label><input class="input ltr" id="cs" name="commission_service_pct" value="<?= e($pct($v('commission_service_pct', 0))) ?>" inputmode="decimal"></div>
      <div class="field"><label for="cp">پورسانت فروش محصول (٪)</label><input class="input ltr" id="cp" name="commission_product_pct" value="<?= e($pct($v('commission_product_pct', 0))) ?>" inputmode="decimal"></div>
      <div class="field"><label for="u">حساب ورود به پنل</label><select class="select" id="u" name="user_id"><option value="">بدون حساب</option><?php foreach ($users as $u): ?><option value="<?= (int)$u['id'] ?>"<?= selected((string)$v('user_id'), (string)$u['id']) ?>><?= e(($u['name'] ?: 'بی‌نام') . '، ' . fa_digits($u['mobile'])) ?></option><?php endforeach; ?></select><span class="hint-s">حساب را در «کاربران پنل» با نقش آرایشگر بسازید؛ آرایشگر فقط نوبت‌های خودش را می‌بیند.</span></div>
      <div class="field"><label for="so">ترتیب نمایش</label><input class="input ltr" id="so" name="sort" value="<?= (int)$v('sort', 0) ?>" inputmode="numeric"></div>
      <label class="switch"><input type="checkbox" name="active" value="1"<?= checked(!$st || (int)$st['active']) ?>> فعال</label>
      <label class="switch"><input type="checkbox" name="accepts_online" value="1"<?= checked(!$st || (int)$st['accepts_online']) ?>> رزرو آنلاین</label>
      <button class="btn">ذخیره</button>
    </section>
  </div>
</form>
<?php if ($st): ?>
<div class="cols">
  <section class="box c-8" id="hours">
    <div class="box__head"><h2>ساعت کاری هفتگی</h2></div>
    <form method="post" action="<?= url('admin/staff/' . $st['id'] . '/hours') ?>">
      <?= csrf_field() ?>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>روز</th><th>شروع</th><th>پایان</th><th>استراحت از</th><th>تا</th><th></th></tr></thead>
        <tbody>
        <?php for ($w = 0; $w <= 6; $w++): $wk = $hours[$w]['work'][0] ?? null; $br = $hours[$w]['break'][0] ?? null; $t = fn($x) => $x ? substr($x, 0, 5) : ''; ?>
          <tr data-hours-row>
            <td><label class="switch"><input type="checkbox" name="h[<?= $w ?>][on]" value="1"<?= checked((bool)$wk) ?>> <?= weekday_name($w) ?></label></td>
            <td><input class="input ltr" style="min-height:38px;width:84px" name="h[<?= $w ?>][start]" value="<?= $t($wk['start_time'] ?? '10:00') ?>" aria-label="شروع <?= weekday_name($w) ?>"></td>
            <td><input class="input ltr" style="min-height:38px;width:84px" name="h[<?= $w ?>][end]" value="<?= $t($wk['end_time'] ?? '21:00') ?>" aria-label="پایان <?= weekday_name($w) ?>"></td>
            <td><input class="input ltr" style="min-height:38px;width:84px" name="h[<?= $w ?>][bstart]" value="<?= $t($br['start_time'] ?? '') ?>" aria-label="شروع استراحت <?= weekday_name($w) ?>"></td>
            <td><input class="input ltr" style="min-height:38px;width:84px" name="h[<?= $w ?>][bend]" value="<?= $t($br['end_time'] ?? '') ?>" aria-label="پایان استراحت <?= weekday_name($w) ?>"></td>
            <td><button type="button" class="btn btn--xs btn--ghost" data-copy-hours title="کپی این ردیف روی همه روزها">کپی برای همه</button></td>
          </tr>
        <?php endfor; ?>
        </tbody>
      </table></div>
      <p class="hint-s mt-2">ساعت‌ها را ۲۴ ساعته وارد کنید (مثلا ۱۴:۳۰). استراحت اختیاری است.</p>
      <button class="btn btn--sm mt-3">ذخیره ساعت کاری</button>
    </form>
  </section>
  <section class="box c-4" id="timeoff">
    <div class="box__head"><h2>مرخصی</h2></div>
    <?php if ($timeoff): ?><ul class="stack-2" style="list-style:none;padding:0;margin:0 0 16px"><?php foreach ($timeoff as $to): ?>
      <li style="display:flex;justify-content:space-between;gap:8px;align-items:center"><span><?= e(jdate($to['starts_at'], 'j F H:i')) ?> تا <?= e(jdate($to['ends_at'], 'j F H:i')) ?><?= $to['reason'] ? '<br><span class="hint-s">' . e($to['reason']) . '</span>' : '' ?></span>
      <form method="post" class="inline" action="<?= url('admin/staff/' . $st['id'] . '/timeoff') ?>"><?= csrf_field() ?><input type="hidden" name="tid" value="<?= (int)$to['id'] ?>"><button class="btn btn--xs btn--ghost" name="act" value="delete">حذف</button></form></li>
    <?php endforeach; ?></ul><?php endif; ?>
    <form method="post" action="<?= url('admin/staff/' . $st['id'] . '/timeoff') ?>" class="stack-2"><?= csrf_field() ?>
      <div style="display:grid;grid-template-columns:2fr 1fr;gap:8px"><input class="input ltr" name="from" placeholder="از تاریخ ۱۴۰۵/۰۹/۲۰" aria-label="از تاریخ" required><input class="input ltr" name="from_t" placeholder="00:00" aria-label="از ساعت"></div>
      <div style="display:grid;grid-template-columns:2fr 1fr;gap:8px"><input class="input ltr" name="to" placeholder="تا تاریخ (اختیاری)" aria-label="تا تاریخ"><input class="input ltr" name="to_t" placeholder="23:59" aria-label="تا ساعت"></div>
      <input class="input" name="reason" placeholder="دلیل (اختیاری)" maxlength="255" aria-label="دلیل">
      <button class="btn btn--sm btn--ghost">ثبت مرخصی</button>
    </form>
  </section>
</div>
<?php endif; ?>
