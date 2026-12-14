<?php include __DIR__ . '/_open.php'; ?>
<div class="acc__head"><h1 style="font-size:var(--t-h2)">نوبت‌های من</h1><a class="btn" href="<?= url('book') ?>">نوبت جدید</a></div>
<?php if (!$rows): ?>
  <p class="empty">هنوز نوبتی نگرفته‌ای.</p>
<?php else: ?>
  <ul class="list">
    <?php foreach ($rows as $b): ?>
      <li>
        <a href="<?= url('account/bookings/' . $b['code']) ?>">
          <strong><?= e(Jalali::format($b['start_at'], 'l j F Y')) ?>، ساعت <?= fa_digits(date('H:i', strtotime($b['start_at']))) ?></strong><br>
          <span class="muted"><?= e($b['services']) ?>، <?= e($b['sname']) ?><?= $b['guest_name'] ? '، همراه: ' . e($b['guest_name']) : '' ?></span>
        </a>
        <span class="badge badge--<?= status_tone($b['status']) ?>"><?= e(status_label($b['status'])) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
  <?= page_links($pg) ?>
<?php endif; ?>
<?php include __DIR__ . '/_close.php'; ?>
