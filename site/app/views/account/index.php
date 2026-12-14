<?php include __DIR__ . '/_open.php'; $first = $u['name'] ? explode(' ', $u['name'])[0] : ''; ?>
<div class="acc__head">
  <div>
    <h1 style="font-size:var(--t-h2)">سلام<?= $first ? ' ' . e($first) : '' ?></h1>
    <?php if (!$u['name']): ?><p class="muted"><a class="link" href="<?= url('account/profile') ?>">نامت را وارد کن</a> تا آرایشگر بشناسدت.</p><?php endif; ?>
  </div>
  <div class="btn-row">
    <?php if ($last): ?><a class="btn btn--ghost" href="<?= url('book', ['repeat' => 1]) ?>"><?= icon('refresh') ?> تکرار اصلاح قبلی</a><?php endif; ?>
    <a class="btn" href="<?= url('book') ?>">نوبت جدید</a>
  </div>
</div>

<div class="stat-row">
  <div class="stat"><small>کیف پول</small><strong><?= money($u['wallet_balance'], false) ?></strong></div>
  <div class="stat"><small>اعتبار خرید</small><strong><?= money($u['shop_credit'], false) ?></strong></div>
  <div class="stat"><small>امتیاز</small><strong><?= fa_digits((int)$u['points']) ?></strong></div>
  <div class="stat"><small>مراجعه</small><strong><?= fa_digits((int)$u['visits_count']) ?></strong></div>
</div>

<?php if ($nextDue && $nextDue <= date('Y-m-d', strtotime('+5 days'))): ?>
  <p class="alert alert--warn" style="margin-bottom:var(--s-6)">معمولا هر <?= fa_digits((int)$u['avg_interval_days']) ?> روز یک بار می‌آیی؛ وقت اصلاح بعدی <?= $nextDue <= date('Y-m-d') ? 'رسیده' : 'نزدیک است' ?>. <a class="link" href="<?= url('book', ['repeat' => 1]) ?>">رزرو</a></p>
<?php endif; ?>

<h2 style="font-size:22px">نوبت‌های پیش رو</h2>
<?php if (!$upcoming): ?>
  <p class="empty mt-4">نوبت فعالی نداری.</p>
<?php else: ?>
  <ul class="list mt-4">
    <?php foreach ($upcoming as $b): ?>
      <li>
        <a href="<?= url('account/bookings/' . $b['code']) ?>" style="display:flex;gap:var(--s-4);align-items:center">
          <img src="<?= e(upload_url($b['sphoto'], asset('img/chair.jpg'))) ?>" alt="" width="48" height="48" style="width:48px;height:48px;border-radius:50%;object-fit:cover">
          <span><strong><?= e(Jalali::format($b['start_at'], 'l j F')) ?>، ساعت <?= fa_digits(date('H:i', strtotime($b['start_at']))) ?></strong><br><span class="muted"><?= e($b['sname']) ?><?= $b['guest_name'] ? '، همراه: ' . e($b['guest_name']) : '' ?></span></span>
        </a>
        <span class="badge badge--<?= status_tone($b['status']) ?>"><?= e(status_label($b['status'])) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<div class="grid mt-7">
  <?php if ($style): ?>
  <div class="panel span-6">
    <p class="t-label">آخرین یادداشت استایل</p>
    <p class="mt-2"><?= e(str_limit((string)$style['notes'], 160)) ?></p>
    <p class="muted mt-2" style="font-size:14px"><?= e($style['sname'] ?? '') ?>، <?= jdate($style['created_at'], 'j F Y') ?></p>
  </div>
  <?php endif; ?>
  <div class="panel span-6">
    <p class="t-label">اشتراک</p>
    <?php if ($membership): ?>
      <p class="mt-2">فعال تا <?= e(Jalali::format($membership['ends_at'], 'j F')) ?>. <a class="link" href="<?= url('account/club') ?>">جزئیات</a></p>
    <?php else: ?>
      <p class="mt-2 muted">اشتراک ماهانه نداری. <a class="link" href="<?= url('club') ?>">پلن‌ها</a></p>
    <?php endif; ?>
  </div>
  <?php if ($u['referral_code']): ?>
  <div class="panel span-6">
    <p class="t-label">دعوت از دوستان</p>
    <p class="mt-2">دوستت با لینک تو ثبت‌نام کند، بعد از اولین نوبتش <?= money(Settings::int('referral_bonus')) ?> به کیف پول هر دو اضافه می‌شود.</p>
    <p class="ltr mt-2" style="font-size:14px;word-break:break-all"><?= e(abs_url('login?ref=' . $u['referral_code'])) ?></p>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/_close.php'; ?>
