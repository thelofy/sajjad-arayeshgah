<p class="hint-s no-print" style="margin-bottom:16px">کارت QR هر صندلی را چاپ کنید و جلوی آینه بگذارید. مشتری با اسکن، محصولاتی که آرایشگر همان لحظه استفاده می‌کند را می‌بیند و برای تحویل در سالن یا ارسال سفارش می‌دهد؛ فروش به نام همان آرایشگر ثبت می‌شود.</p>
<div class="qr-sheet">
  <?php foreach ($rows as $c): ?>
  <article class="qr-card">
    <div data-qr="<?= e(abs_url('c/' . $c['token'])) ?>" class="qr-img" aria-label="QR <?= e($c['label']) ?>"></div>
    <h3><?= e($c['label']) ?></h3>
    <p class="hint-s"><?= e($c['sname'] ?? '') ?></p>
    <p class="print-only" style="font-size:12px">محصولاتی که امروز روی موهایت استفاده شد را اسکن کن</p>
    <form method="post" action="<?= url('admin/chairs') ?>" class="no-print stack-2 mt-3" style="text-align:right"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
      <input class="input" name="label" value="<?= e($c['label']) ?>" maxlength="50" aria-label="نام صندلی">
      <select class="select" name="staff_id" aria-label="آرایشگر"><option value="">بدون آرایشگر</option><?php foreach ($staff as $s): ?><option value="<?= (int)$s['id'] ?>"<?= selected((string)$c['staff_id'], (string)$s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
      <div style="display:flex;gap:6px;flex-wrap:wrap"><button class="btn btn--xs">ذخیره</button><button class="btn btn--xs btn--ghost" name="act" value="regen">کد جدید</button><button class="btn btn--xs btn--ghost" name="act" value="delete">حذف</button><a class="btn btn--xs btn--ghost" href="<?= url('c/' . $c['token']) ?>" target="_blank" rel="noopener">پیش‌نمایش</a></div>
    </form>
  </article>
  <?php endforeach; ?>
  <article class="qr-card no-print">
    <h3>صندلی جدید</h3>
    <form method="post" action="<?= url('admin/chairs') ?>" class="stack-2 mt-3" style="text-align:right"><?= csrf_field() ?>
      <input class="input" name="label" placeholder="مثلا صندلی ۴" maxlength="50" aria-label="نام صندلی" required>
      <select class="select" name="staff_id" aria-label="آرایشگر"><option value="">بدون آرایشگر</option><?php foreach ($staff as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select>
      <button class="btn btn--sm">افزودن</button>
    </form>
  </article>
</div>
