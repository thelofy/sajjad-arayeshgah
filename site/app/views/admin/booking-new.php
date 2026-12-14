<form method="post" action="<?= url('admin/bookings/new') ?>" class="cols" data-adm-booking>
  <?= csrf_field() ?>
  <div class="c-8">
    <section class="box">
      <div class="box__head"><h2>مشتری</h2></div>
      <div class="fgrid">
        <div class="field"><label for="nb-m">موبایل</label><input class="input ltr" id="nb-m" name="mobile" inputmode="tel" value="<?= e(old('mobile')) ?>" autocomplete="off" data-cust-lookup><p class="hint-s">برای مشتری بدون موبایل خالی بگذارید.</p></div>
        <div class="field two"><label for="nb-n">نام</label><input class="input" id="nb-n" name="name" value="<?= e(old('name')) ?>" maxlength="100"></div>
        <div class="full hint-s" data-cust-info aria-live="polite"></div>
      </div>
    </section>
    <section class="box">
      <div class="box__head"><h2>خدمات</h2></div>
      <div class="chips-s">
        <?php foreach ($cats as $c): foreach ($c['services'] as $s): ?>
          <label class="chip"><input type="checkbox" name="services[]" value="<?= (int)$s['id'] ?>" data-min="<?= (int)$s['duration_min'] ?>" style="accent-color:var(--accent)"<?= checked(in_array((string)$s['id'], (array)old('services', []), true)) ?>> <?= e($s['name']) ?> <small><?= money($s['price'], false) ?></small></label>
        <?php endforeach; endforeach; ?>
      </div>
    </section>
    <section class="box">
      <div class="box__head"><h2>زمان</h2>
        <div class="seg">
          <input type="radio" name="when" id="w-at" value="at" checked><label for="w-at">زمان مشخص</label>
          <input type="radio" name="when" id="w-now" value="now"><label for="w-now">همین الان (حضوری)</label>
        </div>
      </div>
      <div class="fgrid" data-when-at>
        <div class="field"><label for="nb-s">آرایشگر</label><select class="select" id="nb-s" name="staff"><option value="0">اولین آرایشگر آزاد</option><?php foreach ($staff as $s): ?><option value="<?= (int)$s['id'] ?>"<?= selected($staffId, $s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="nb-d">تاریخ</label><select class="select" id="nb-d" name="date"><?= day_options($date, 60) ?></select><p class="hint-s" data-date-fa hidden></p></div>
        <div class="field"><label for="nb-t">ساعت</label><input class="input ltr" id="nb-t" name="time" value="<?= e($time ?: old('time')) ?>" placeholder="14:30" pattern="\d{2}:\d{2}" maxlength="5"></div>
        <div class="full"><p class="t-label">ساعت‌های آزاد</p><div class="chips-s mt-2" data-free-slots><span class="hint-s">خدمت را انتخاب کنید.</span></div></div>
      </div>
    </section>
  </div>
  <div class="c-4">
    <section class="box stack-4" style="position:sticky;top:80px">
      <div class="field"><label for="nb-src">منبع</label><select class="select" id="nb-src" name="source"><option value="walkin">حضوری</option><option value="phone">تلفنی</option></select></div>
      <div class="field"><label for="nb-note">یادداشت</label><textarea class="textarea" id="nb-note" name="note" maxlength="500" style="min-height:70px"><?= e(old('note')) ?></textarea></div>
      <label class="switch"><input type="checkbox" name="notify" value="1" checked> پیامک تایید به مشتری</label>
      <p class="hint-s" data-sum></p>
      <button class="btn btn--block">ثبت نوبت</button>
    </section>
  </div>
</form>
<?php clear_old(); ?>
