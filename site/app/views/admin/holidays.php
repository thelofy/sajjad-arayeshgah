<div class="cols">
  <div class="c-7">
    <section class="box">
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>تاریخ</th><th>عنوان</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $h): ?><tr<?= $h['day'] < date('Y-m-d') ? ' style="opacity:.55"' : '' ?>><td><?= e(Jalali::dayLabel($h['day'])) ?> <span class="hint-s"><?= e(jdate($h['day'], 'Y/m/d')) ?></span></td><td><?= e((string)$h['title']) ?></td><td><form method="post" class="inline" action="<?= url('admin/holidays') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$h['id'] ?>"><button class="btn btn--xs btn--ghost" name="act" value="delete">حذف</button></form></td></tr><?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="3" class="center muted">روز تعطیلی ثبت نشده.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </section>
  </div>
  <div class="c-5">
    <section class="box">
      <div class="box__head"><h2>افزودن روز تعطیل</h2></div>
      <form method="post" action="<?= url('admin/holidays') ?>" class="stack-3"><?= csrf_field() ?>
        <div class="field"><label for="hd">تاریخ (شمسی)</label><input class="input ltr" id="hd" name="day" placeholder="<?= e(fa_digits(jdate(date('Y-m-d', strtotime('+7 days')), 'Y/m/d'))) ?>" required></div>
        <div class="field"><label for="ht">عنوان</label><input class="input" id="ht" name="title" maxlength="150" placeholder="مثلا تعطیلات نوروز"></div>
        <button class="btn btn--sm">ثبت</button>
        <p class="hint-s">در روز تعطیل هیچ ساعتی برای رزرو آنلاین نمایش داده نمی‌شود. جمعه‌ها با ساعت کاری آرایشگرها کنترل می‌شود.</p>
      </form>
    </section>
  </div>
</div>
