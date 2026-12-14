<?php $purpose = ['booking' => 'بیعانه نوبت', 'order' => 'سفارش فروشگاه', 'giftcard' => 'کارت هدیه', 'membership' => 'اشتراک', 'wallet' => 'شارژ کیف پول']; ?>
<p class="hint-s" style="margin-bottom:12px">امروز: <?= fa_digits((int)$today['n']) ?> پرداخت موفق، <?= money($today['s']) ?></p>
<nav class="tabs" aria-label="وضعیت"><?php foreach (['' => 'همه', 'paid' => 'موفق', 'failed' => 'ناموفق', 'init' => 'نیمه‌کاره'] as $k => $l): ?><a href="<?= url('admin/payments', array_filter(['status' => $k])) ?>"<?= $st === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>زمان</th><th>مشتری</th><th>بابت</th><th class="num">مبلغ</th><th>کد پیگیری</th><th>کارت</th><th>وضعیت</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $p): ?>
    <tr>
      <td><?= e(jdate($p['created_at'], 'Y/m/d H:i')) ?></td>
      <td><?= $p['user_id'] ? '<a href="' . url('admin/customers/' . $p['user_id']) . '">' . e($p['uname'] ?: fa_digits((string)$p['umobile'])) . '</a>' : '—' ?></td>
      <td><?php if ($p['purpose'] === 'order'): ?><a href="<?= url('admin/orders/' . $p['ref_id']) ?>"><?= e($purpose['order']) ?></a><?php elseif ($p['purpose'] === 'booking'): ?><a href="<?= url('admin/bookings/' . $p['ref_id']) ?>"><?= e($purpose['booking']) ?></a><?php else: ?><?= e($purpose[$p['purpose']] ?? $p['purpose']) ?><?php endif; ?></td>
      <td class="num"><?= money($p['amount'], false) ?></td>
      <td class="ltr"><?= e((string)$p['ref_code']) ?></td>
      <td class="ltr hint-s"><?= e((string)$p['card_pan']) ?></td>
      <td><span class="badge badge--<?= status_tone($p['status']) ?>"><?= e(status_label($p['status'])) ?></span><?= $p['message'] && $p['status'] !== 'paid' ? '<br><span class="hint-s">' . e(str_limit($p['message'], 60)) . '</span>' : '' ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="center muted" style="padding:32px">تراکنشی نیست.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?= page_links($pg) ?>
