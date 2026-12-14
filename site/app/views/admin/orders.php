<?php $tabs = ['' => 'همه', 'open' => 'در جریان', 'awaiting_payment' => 'پرداخت‌نشده', 'shipped' => 'ارسال‌شده', 'delivered' => 'تحویل‌شده', 'refunded' => 'بازپرداخت', 'cancelled' => 'لغو']; $ff = ['post' => 'پست', 'courier' => 'پیک', 'pickup' => 'تحویل در سالن']; ?>
<nav class="tabs" aria-label="وضعیت"><?php foreach ($tabs as $k => $l): ?><a href="<?= url('admin/orders', array_filter(['status' => $k, 'q' => $q])) ?>"<?= $st === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<form method="get" action="<?= url('admin/orders') ?>" class="toolbar"><?php if ($st): ?><input type="hidden" name="status" value="<?= e($st) ?>"><?php endif; ?><input class="input grow" name="q" value="<?= e($q) ?>" placeholder="کد سفارش، موبایل یا نام" aria-label="جستجو"><button class="btn btn--sm">جستجو</button></form>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>کد</th><th>مشتری</th><th>تاریخ</th><th>ارسال</th><th class="num">اقلام</th><th class="num">مبلغ</th><th>وضعیت</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $o): ?>
    <tr>
      <td><a class="ltr" href="<?= url('admin/orders/' . $o['id']) ?>"><?= e($o['code']) ?></a></td>
      <td><?= e($o['uname'] ?: $o['recipient_name'] ?: '') ?> <span class="hint-s ltr"><?= e(fa_digits($o['umobile'])) ?></span></td>
      <td><?= e(jdate($o['created_at'], 'j F H:i')) ?></td>
      <td><?= e($ff[$o['fulfillment']] ?? $o['fulfillment']) ?></td>
      <td class="num"><?= fa_digits((int)$o['qty']) ?></td>
      <td class="num"><?= money((int)$o['total'] + (int)$o['wallet_used'] + (int)$o['credit_used'], false) ?></td>
      <td><span class="badge badge--<?= status_tone($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="center muted" style="padding:32px">سفارشی نیست.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?= page_links($pg) ?>
