<div class="wrap" style="max-width:720px">
  <header class="page-head" style="padding-bottom:var(--s-5)">
    <p class="badge badge--<?= status_tone($b['status']) ?>"><?= e(status_label($b['status'])) ?></p>
    <h1 class="mt-3" style="font-size:var(--t-h2)">نوبت <?= e(Jalali::format($b['start_at'], 'l j F')) ?></h1>
  </header>
  <div class="panel">
    <dl class="kv">
      <dt>ساعت</dt><dd><?= fa_digits(date('H:i', strtotime($b['start_at']))) ?></dd>
      <dt>آرایشگر</dt><dd><?= e($staff['name'] ?? '') ?></dd>
      <dt>خدمات</dt><dd><?= e(implode('، ', array_column($items, 'name'))) ?></dd>
      <dt>مبلغ</dt><dd><?= money($b['total']) ?></dd>
    </dl>
  </div>
  <div class="btn-row mt-6" style="padding-bottom:var(--s-9)">
    <?php if (in_array($b['status'], ['confirmed', 'pending'], true)): ?>
      <?php if ($canCancel): ?>
        <form method="post" action="<?= url('b/' . $b['code'] . '/' . $token . '/cancel') ?>" data-confirm="نوبت لغو شود؟">
          <?= csrf_field() ?><button class="btn btn--ghost btn--lg">لغو نوبت</button>
        </form>
      <?php else: ?>
        <p class="muted">مهلت لغو آنلاین گذشته است<?php if ($ph = setting('phone')): ?>؛ برای تغییر تماس بگیر: <a class="link ltr" href="tel:<?= e(en_digits($ph)) ?>"><?= e(fa_digits($ph)) ?></a><?php endif; ?>.</p>
      <?php endif; ?>
      <a class="btn btn--lg" href="<?= url('account/bookings/' . $b['code']) ?>">جابه‌جایی در حساب</a>
    <?php else: ?>
      <a class="btn btn--lg" href="<?= url('book') ?>">نوبت جدید</a>
    <?php endif; ?>
  </div>
</div>
