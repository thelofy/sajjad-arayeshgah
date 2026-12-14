<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>آرایشگر</th><th>صندلی</th><th>حساب ورود</th><th class="num">خدمات</th><th class="num">نوبت پیش رو</th><th>پورسانت</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $s): ?>
    <tr<?= (int)$s['active'] ? '' : ' style="opacity:.55"' ?>>
      <td><a href="<?= url('admin/staff/' . $s['id']) ?>" style="display:inline-flex;align-items:center;gap:10px"><img class="thumb" src="<?= e(upload_url($s['photo'], asset('img/icon.svg'))) ?>" alt="" width="40" height="40"><?= e($s['name']) ?></a><?= (int)$s['accepts_online'] ? '' : ' <span class="badge badge--muted">بدون رزرو آنلاین</span>' ?></td>
      <td><?= $s['chair_no'] ? fa_digits(e($s['chair_no'])) : '—' ?></td>
      <td class="ltr tnum"><?= $s['umobile'] ? e(fa_digits($s['umobile'])) : '<span class="muted">—</span>' ?></td>
      <td class="num"><?= fa_digits((int)$s['svc']) ?></td>
      <td class="num"><?= fa_digits((int)$s['upcoming']) ?></td>
      <td><?= fa_digits(rtrim(rtrim((string)$s['commission_service_pct'], '0'), '.')) ?>٪ خدمت، <?= fa_digits(rtrim(rtrim((string)$s['commission_product_pct'], '0'), '.')) ?>٪ محصول</td>
      <td><form method="post" action="<?= url('admin/staff') ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
        <button class="btn btn--xs btn--ghost" name="act" value="online"><?= (int)$s['accepts_online'] ? 'قطع رزرو آنلاین' : 'رزرو آنلاین' ?></button>
        <button class="btn btn--xs btn--ghost" name="act" value="toggle"><?= (int)$s['active'] ? 'غیرفعال' : 'فعال' ?></button></form></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
