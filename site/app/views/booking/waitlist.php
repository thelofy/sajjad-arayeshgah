<div class="wrap" style="max-width:720px">
  <header class="page-head" style="padding-bottom:var(--s-5)">
    <h1 style="font-size:var(--t-h2)"><?= $valid ? 'یک وقت خالی برای تو نگه داشتیم' : 'مهلت این پیشنهاد تمام شده' ?></h1>
    <?php if ($valid): ?><p>این وقت تا ساعت <strong><?= fa_digits(date('H:i', strtotime((string)$b['hold_expires_at']))) ?></strong> فقط برای توست.</p><?php endif; ?>
  </header>
  <?php if ($valid): ?>
    <div class="panel">
      <dl class="kv">
        <dt>زمان</dt><dd><strong><?= e(Jalali::format($b['start_at'], 'l j F')) ?>، ساعت <?= fa_digits(date('H:i', strtotime($b['start_at']))) ?></strong></dd>
        <dt>آرایشگر</dt><dd><?= e($staff['name'] ?? '') ?></dd>
        <dt>خدمات</dt><dd><?= e(implode('، ', array_column($items, 'name'))) ?></dd>
        <dt>مبلغ</dt><dd><?= money($b['total']) ?></dd>
        <?php if ($deposit > 0): ?><dt>بیعانه</dt><dd><?= money($deposit) ?></dd><?php endif; ?>
      </dl>
    </div>
    <form method="post" action="<?= url('waitlist/' . $token) ?>" class="mt-6" style="padding-bottom:var(--s-9)">
      <?= csrf_field() ?>
      <button class="btn btn--lg">قبول می‌کنم</button>
    </form>
  <?php else: ?>
    <p class="muted">وقت به نفر بعدی لیست انتظار پیشنهاد شد. می‌توانی ساعت دیگری انتخاب کنی.</p>
    <div class="btn-row mt-6" style="padding-bottom:var(--s-9)"><a class="btn btn--lg" href="<?= url('book') ?>">رزرو نوبت</a></div>
  <?php endif; ?>
</div>
