<?php
$row = 22; // px per 15 minutes (CSS --row)
$px = fn(int $min) => (int)round($min / 15 * $row);
$base = strtotime("$date $from:00");
$hours = range($from, $to - 1);
$height = $px(($to - $from) * 60);
$prev = date('Y-m-d', strtotime("$date -1 day"));
$next = date('Y-m-d', strtotime("$date +1 day"));
$isToday = $date === date('Y-m-d');
$byStaff = [];
foreach ($bookings as $b) $byStaff[(int)$b['staff_id']][] = $b;
?>
<div class="cal-nav">
  <a class="btn btn--ghost btn--sm" href="<?= url('admin/calendar', ['date' => $prev]) ?>" aria-label="روز قبل"><?= icon('arrow-r') ?></a>
  <a class="btn btn--ghost btn--sm" href="<?= url('admin/calendar') ?>">امروز</a>
  <a class="btn btn--ghost btn--sm" href="<?= url('admin/calendar', ['date' => $next]) ?>" aria-label="روز بعد"><?= icon('arrow') ?></a>
  <strong><?= e(Jalali::format($date, 'l j F Y')) ?></strong>
  <?php if ($holiday): ?><span class="badge badge--bad">تعطیل</span><?php endif; ?>
  <form method="get" action="<?= url('admin/calendar') ?>" class="toolbar" style="margin:0 auto 0 0">
    <label class="sr-only" for="cd">رفتن به تاریخ</label>
    <input class="input ltr" id="cd" name="date" value="<?= e(fa_digits(Jalali::toInput($date))) ?>" placeholder="۱۴۰۵/۰۹/۲۰" style="min-height:36px;width:130px"><button class="btn btn--xs btn--ghost">برو</button>
  </form>
  <span class="hint-s"><?= fa_digits(count($bookings)) ?> نوبت</span>
</div>

<?php if (!$staff): ?>
  <p class="empty">آرایشگری تعریف نشده یا حساب شما به پروفایل آرایشگر وصل نیست.</p>
<?php else: ?>
<div class="cal" style="--cols:<?= count($staff) ?>">
  <div class="cal__head" style="grid-row:1"></div>
  <?php foreach ($staff as $s): ?>
    <div class="cal__head" style="grid-row:1"><img src="<?= e(upload_url($s['photo'], asset('img/chair.jpg'))) ?>" alt="" width="28" height="28"><?= e($s['name']) ?></div>
  <?php endforeach; ?>

  <div class="cal__times" style="height:<?= $height ?>px">
    <?php foreach ($hours as $h): ?>
      <div class="cal__time"><?= fa_digits(sprintf('%02d:00', $h)) ?></div><div class="cal__time" style="border-top-style:dashed;color:transparent">.</div>
    <?php endforeach; ?>
  </div>

  <?php foreach ($staff as $s): $sid = (int)$s['id']; ?>
    <div class="cal__col" style="height:<?= $height ?>px">
      <?php foreach ($off[$sid] ?? [] as [$os, $oe]): ?>
        <div class="cal__off" style="top:<?= $px((int)(($os - $base) / 60)) ?>px;height:<?= $px((int)(($oe - $os) / 60)) ?>px" aria-hidden="true"></div>
      <?php endforeach; ?>
      <?php if (Auth::can('bookings')): for ($m = 0; $m < ($to - $from) * 60; $m += 30): $t = $base + $m * 60; if ($t < time() - 1800) continue; ?>
        <a class="cal__free" style="top:<?= $px($m) ?>px;height:<?= $px(30) - 2 ?>px" href="<?= url('admin/bookings/new', ['date' => $date, 'time' => date('H:i', $t), 'staff' => $sid]) ?>" aria-label="نوبت جدید <?= fa_digits(date('H:i', $t)) ?> با <?= e($s['name']) ?>">+ <?= fa_digits(date('H:i', $t)) ?></a>
      <?php endfor; endif; ?>
      <?php foreach ($byStaff[$sid] ?? [] as $b):
        $top = $px((int)((strtotime($b['start_at']) - $base) / 60));
        $h = max($px(15), $px((int)((strtotime($b['end_at']) - strtotime($b['start_at'])) / 60)) - 2); ?>
        <a class="cal__ev is-<?= e($b['status']) ?>" style="top:<?= $top ?>px;height:<?= $h ?>px" href="<?= url('admin/bookings/' . $b['id']) ?>" title="<?= e(status_label($b['status'])) ?>">
          <strong><?= fa_digits(date('H:i', strtotime($b['start_at']))) ?>، <?= e($b['guest_name'] ?: ($b['uname'] ?: mask_mobile((string)$b['umobile']))) ?></strong>
          <?= e((string)$b['services']) ?>
        </a>
      <?php endforeach; ?>
      <?php if ($isToday && time() > $base && time() < $base + ($to - $from) * 3600): ?><div class="cal__now" style="top:<?= $px((int)((time() - $base) / 60)) ?>px"></div><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<p class="hint-s mt-3">روی جای خالی بزنید تا نوبت حضوری یا تلفنی ثبت شود. رنگ‌ها: قهوه‌ای تایید شده، زرد منتظر، سبز انجام شده، قرمز نیامده.</p>
<?php endif; ?>
