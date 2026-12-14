<?php $segs = ['' => 'همه', 'new' => 'جدید (۳۰ روز)', 'vip' => 'پرمراجعه', 'trusted' => 'مطمئن', 'lost' => 'غایب ۶۰ روز', 'noshow' => 'سابقه نیامدن', 'birthday' => 'تولد این ماه']; ?>
<nav class="tabs" aria-label="دسته‌ها"><?php foreach ($segs as $k => $l): ?><a href="<?= url('admin/customers', array_filter(['seg' => $k, 'q' => $q])) ?>"<?= $seg === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<form method="get" action="<?= url('admin/customers') ?>" class="toolbar">
  <?php if ($seg): ?><input type="hidden" name="seg" value="<?= e($seg) ?>"><?php endif; ?>
  <input class="input grow" name="q" value="<?= e($q) ?>" placeholder="موبایل یا نام" aria-label="جستجو">
  <button class="btn btn--sm">جستجو</button>
  <span class="hint-s"><?= fa_digits($pg['total']) ?> مشتری</span>
</form>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>نام</th><th>موبایل</th><th class="num">مراجعه</th><th>آخرین مراجعه</th><th class="num">کیف پول</th><th>وضعیت</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $u): ?>
    <tr>
      <td><a href="<?= url('admin/customers/' . $u['id']) ?>"><?= e($u['name'] ?: 'بی‌نام') ?></a><?php if ((int)$u['trusted']): ?> <span class="badge badge--ok">مطمئن</span><?php endif; ?><?php if ((int)$u['no_show_count']): ?> <span class="badge badge--bad"><?= fa_digits((int)$u['no_show_count']) ?> نیامده</span><?php endif; ?></td>
      <td class="ltr tnum"><?= e(fa_digits($u['mobile'])) ?></td>
      <td class="num"><?= fa_digits((int)$u['visits_count']) ?></td>
      <td><?= $u['last_visit_at'] ? e(Jalali::format($u['last_visit_at'], 'Y/m/d')) : '—' ?></td>
      <td class="num"><?= money($u['wallet_balance'], false) ?></td>
      <td><?= $u['status'] === 'blocked' ? '<span class="badge badge--bad">مسدود</span>' : '<span class="badge badge--muted">فعال</span>' ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="center muted" style="padding:32px">مشتری‌ای پیدا نشد.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?= page_links($pg) ?>
