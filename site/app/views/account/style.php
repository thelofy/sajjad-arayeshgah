<?php include __DIR__ . '/_open.php'; ?>
<div class="acc__head">
  <div><h1 style="font-size:var(--t-h2)">حافظه استایل</h1><p class="muted">آرایشگرها بعد از هر نوبت مشخصات اصلاحت را اینجا ثبت می‌کنند تا دفعه بعد دقیقا همان را تکرار کنند.</p></div>
  <a class="btn" href="<?= url('book', ['repeat' => 1]) ?>"><?= icon('refresh') ?> تکرار آخرین اصلاح</a>
</div>
<?php if (!$notes): ?>
  <p class="empty">بعد از اولین نوبت، یادداشت آرایشگر اینجا می‌آید.</p>
<?php else: ?>
  <ul class="list">
    <?php foreach ($notes as $n): ?>
      <li style="align-items:flex-start;flex-wrap:nowrap">
        <?php if ($n['photo']): ?><img src="<?= e(upload_url($n['photo'])) ?>" alt="عکس نتیجه" width="96" height="96" loading="lazy" style="width:96px;height:96px;object-fit:cover;flex:none"><?php endif; ?>
        <div style="flex:1">
          <p><?= nl2br(e((string)$n['notes'])) ?></p>
          <p class="muted mt-2" style="font-size:14px"><?= e($n['sname'] ?? '') ?>، <?= jdate($n['created_at'], 'j F Y') ?><?= $n['bcode'] ? '، <a class="link" href="' . url('account/bookings/' . $n['bcode']) . '">نوبت</a>' : '' ?></p>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<?php include __DIR__ . '/_close.php'; ?>
