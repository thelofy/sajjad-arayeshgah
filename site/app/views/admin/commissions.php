<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>آرایشگر</th><th class="num">پورسانت خدمات</th><th class="num">پورسانت فروش محصول</th><th class="num">قابل پرداخت</th><th class="num">پرداخت‌شده ۳۰ روز</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($summary as $s): $due = (int)$s['svc'] + (int)$s['prod']; ?>
    <tr><td><a href="<?= url('admin/commissions', ['staff' => $s['id']]) ?>"><?= e($s['name']) ?></a></td><td class="num"><?= money($s['svc'], false) ?></td><td class="num"><?= money($s['prod'], false) ?></td><td class="num"><strong><?= money($due, false) ?></strong></td><td class="num"><?= money($s['paid30'], false) ?></td>
    <td><?php if ($due): ?><form method="post" class="inline" action="<?= url('admin/commissions') ?>" data-confirm="همه پورسانت‌های <?= e($s['name']) ?> (<?= e(money($due)) ?>) تسویه‌شده ثبت شود؟"><?= csrf_field() ?><input type="hidden" name="staff_id" value="<?= (int)$s['id'] ?>"><button class="btn btn--xs" name="act" value="pay_staff">ثبت تسویه</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<section class="box mt-5">
  <div class="box__head"><h2>جزئیات پرداخت‌نشده<?= $staffId ? '، ' . e((string)(array_column($staff, 'name', 'id')[$staffId] ?? '')) : '' ?></h2><?php if ($staffId): ?><a class="hint-s" href="<?= url('admin/commissions') ?>">همه</a><?php endif; ?></div>
  <form method="post" action="<?= url('admin/commissions') ?>"><?= csrf_field() ?>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th></th><th>تاریخ</th><th>آرایشگر</th><th>بابت</th><th class="num">مبنا</th><th class="num">پورسانت</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?><tr><td><input type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>" aria-label="انتخاب"></td><td><?= e(jdate($r['created_at'], 'Y/m/d')) ?></td><td><?= e($r['sname']) ?></td><td><?= $r['source'] === 'service' ? 'خدمت' : 'فروش محصول' ?> <span class="ltr hint-s"><?= e((string)$r['code']) ?></span></td><td class="num"><?= money($r['base_amount'], false) ?></td><td class="num"><?= money($r['amount'], false) ?></td></tr><?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="center muted">موردی برای تسویه نیست.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?php if ($rows): ?><button class="btn btn--sm btn--ghost mt-3" name="act" value="pay_selected">تسویه ردیف‌های انتخاب‌شده</button><?php endif; ?>
  </form>
</section>
