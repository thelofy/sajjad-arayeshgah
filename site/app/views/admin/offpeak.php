<div class="cols">
  <div class="c-7">
    <section class="box">
      <p class="hint-s" style="margin-bottom:12px">در این بازه‌ها مشتری هنگام رزرو آنلاین تخفیف خودکار می‌گیرد و ساعت‌ها با برچسب تخفیف نمایش داده می‌شوند. این کار صندلی‌های خالی را پر می‌کند.</p>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>عنوان</th><th>روز</th><th>ساعت</th><th class="num">تخفیف</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?><tr<?= (int)$r['active'] ? '' : ' style="opacity:.55"' ?>>
          <td><?= e($r['title']) ?></td>
          <td><?= $r['day'] ? e(jdate($r['day'], 'Y/m/d')) : ($r['weekday'] !== null ? e(weekday_name((int)$r['weekday'])) . '‌ها' : 'هر روز') ?></td>
          <td class="tnum"><?= fa_digits(substr($r['start_time'], 0, 5)) ?> تا <?= fa_digits(substr($r['end_time'], 0, 5)) ?></td>
          <td class="num"><?= fa_digits((int)$r['discount_pct']) ?>٪</td>
          <td><form method="post" class="inline" action="<?= url('admin/offpeak') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn--xs btn--ghost" name="act" value="toggle"><?= (int)$r['active'] ? 'توقف' : 'فعال' ?></button> <button class="btn btn--xs btn--ghost" name="act" value="delete">حذف</button></form></td>
        </tr><?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5" class="center muted">قانونی ثبت نشده.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </section>
  </div>
  <div class="c-5">
    <section class="box">
      <div class="box__head"><h2>قانون جدید</h2></div>
      <form method="post" action="<?= url('admin/offpeak') ?>" class="stack-3"><?= csrf_field() ?>
        <div class="field"><label for="ot">عنوان</label><input class="input" id="ot" name="title" maxlength="150" placeholder="صبح‌های خلوت" required></div>
        <div class="field"><label for="ow">روز هفته</label><select class="select" id="ow" name="weekday"><option value="">هر روز</option><?php for ($w = 0; $w <= 6; $w++): ?><option value="<?= $w ?>"><?= weekday_name($w) ?></option><?php endfor; ?></select></div>
        <div class="field"><label for="od">یا فقط یک تاریخ مشخص (اختیاری)</label><input class="input ltr" id="od" name="day" placeholder="۱۴۰۵/۰۹/۲۰"></div>
        <div class="stack-2" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px">
          <div class="field"><label for="os">از</label><input class="input ltr" id="os" name="start" placeholder="10:00" required></div>
          <div class="field"><label for="oe">تا</label><input class="input ltr" id="oe" name="end" placeholder="13:00" required></div>
          <div class="field"><label for="op">درصد</label><input class="input ltr" id="op" name="pct" value="15" inputmode="numeric" required></div>
        </div>
        <button class="btn btn--sm">افزودن</button>
      </form>
    </section>
  </div>
</div>
