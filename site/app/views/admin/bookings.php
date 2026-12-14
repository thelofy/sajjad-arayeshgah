<?php $statuses = ['confirmed', 'pending', 'awaiting_payment', 'completed', 'cancelled', 'no_show', 'expired']; ?>
<form method="get" action="<?= url('admin/bookings') ?>" class="toolbar">
  <input class="input grow" name="q" value="<?= e($f['q']) ?>" placeholder="کد نوبت، موبایل یا نام" aria-label="جستجو">
  <select class="select" name="status" aria-label="وضعیت"><option value="">همه وضعیت‌ها</option><?php foreach ($statuses as $s): ?><option value="<?= $s ?>"<?= selected($f['status'], $s) ?>><?= e(status_label($s)) ?></option><?php endforeach; ?></select>
  <select class="select" name="staff" aria-label="آرایشگر"><option value="">همه آرایشگرها</option><?php foreach ($staff as $s): ?><option value="<?= (int)$s['id'] ?>"<?= selected($f['staff'], $s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
  <select class="select" name="source" aria-label="منبع"><option value="">همه منابع</option><?php foreach (['online' => 'آنلاین', 'walkin' => 'حضوری', 'phone' => 'تلفنی', 'admin' => 'پنل'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($f['source'], $k) ?>><?= $l ?></option><?php endforeach; ?></select>
  <input class="input ltr" name="from" value="<?= e($f['from']) ?>" placeholder="از ۱۴۰۵/۰۹/۰۱" style="width:130px" aria-label="از تاریخ">
  <input class="input ltr" name="to" value="<?= e($f['to']) ?>" placeholder="تا" style="width:110px" aria-label="تا تاریخ">
  <button class="btn btn--sm">فیلتر</button>
</form>
<p class="hint-s" style="margin-bottom:8px"><?= fa_digits($pg['total']) ?> نوبت</p>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>کد</th><th>زمان</th><th>مشتری</th><th>خدمات</th><th>آرایشگر</th><th class="num">مبلغ</th><th>منبع</th><th>وضعیت</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $b): ?>
    <tr>
      <td><a class="ltr" href="<?= url('admin/bookings/' . $b['id']) ?>"><?= e($b['code']) ?></a></td>
      <td class="tnum"><?= e(Jalali::format($b['start_at'], 'Y/m/d')) ?>، ساعت <?= fa_digits(date('H:i', strtotime($b['start_at']))) ?></td>
      <td><?= e($b['guest_name'] ? $b['guest_name'] . ' (همراه)' : ($b['uname'] ?: '')) ?> <span class="hint-s ltr"><?= e(fa_digits((string)$b['umobile'])) ?></span></td>
      <td class="wrap-ok"><?= e((string)$b['services']) ?></td>
      <td><?= e($b['sname']) ?></td>
      <td class="num"><?= money($b['total'], false) ?></td>
      <td class="hint-s"><?= ['online' => 'آنلاین', 'walkin' => 'حضوری', 'phone' => 'تلفنی', 'admin' => 'پنل'][$b['source']] ?? e($b['source']) ?></td>
      <td><span class="badge badge--<?= status_tone($b['status']) ?>"><?= e(status_label($b['status'])) ?></span></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="center muted" style="padding:32px">نوبتی پیدا نشد.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?= page_links($pg) ?>
