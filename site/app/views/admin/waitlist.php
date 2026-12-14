<p class="hint-s" style="margin-bottom:12px">وقتی نوبتی لغو یا جابه‌جا شود، به ترتیب به این افراد پیامک می‌رود و وقت ۱۰ دقیقه برایشان نگه داشته می‌شود.</p>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>روز</th><th>مشتری</th><th>خدمات</th><th>آرایشگر</th><th>وضعیت</th><th>ثبت</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $w): ?>
    <tr>
      <td><?= e(Jalali::format($w['day'], 'l j F')) ?></td>
      <td><?= e($w['uname'] ?: '') ?> <span class="hint-s ltr"><?= e(fa_digits($w['umobile'])) ?></span></td>
      <td class="wrap-ok"><?= e(implode('، ', array_map(fn($i) => $names[(int)$i] ?? '', explode(',', (string)$w['service_ids'])))) ?></td>
      <td><?= e($w['sname'] ?: 'هر کدام') ?></td>
      <td><span class="badge badge--<?= status_tone($w['status']) ?>"><?= ['waiting' => 'در انتظار', 'offered' => 'پیشنهاد شده', 'booked' => 'رزرو کرد', 'expired' => 'منقضی', 'cancelled' => 'لغو'][$w['status']] ?? e($w['status']) ?></span></td>
      <td class="hint-s"><?= e(jdate($w['created_at'], 'j F H:i')) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="center muted" style="padding:32px">لیست انتظار خالی است.</td></tr><?php endif; ?>
  </tbody>
</table></div>
