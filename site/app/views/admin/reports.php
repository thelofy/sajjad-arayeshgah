<?php
$max = max(1, ...array_map(fn($d) => $d['s'] + $d['p'], array_values($days)));
$total = (int)$svc['rev'] + (int)$shop['rev'];
$closed = max(1, (int)$cancel['n']);
$src = ['online' => 'آنلاین', 'walkin' => 'حضوری', 'phone' => 'تلفنی', 'admin' => 'پنل'];
$hmax = max(1, ...array_map(fn($r) => (int)$r['n'], $byHour ?: [['n' => 1]]));
$smax = max(1, ...array_map(fn($r) => (int)$r['rev'], $byStaff ?: [['rev' => 1]]));
$vmax = max(1, ...array_map(fn($r) => (int)$r['rev'], $byService ?: [['rev' => 1]]));
?>
<form method="get" action="<?= url('admin/reports') ?>" class="toolbar">
  <label class="hint-s" for="rf">از</label><input class="input ltr" style="width:130px" id="rf" name="from" value="<?= e(Jalali::toInput($from)) ?>">
  <label class="hint-s" for="rt">تا</label><input class="input ltr" style="width:130px" id="rt" name="to" value="<?= e(Jalali::toInput($to)) ?>">
  <button class="btn btn--sm">نمایش</button>
  <a class="hint-s" href="<?= url('admin/reports', ['from' => Jalali::toInput(date('Y-m-d', strtotime('-6 days')))]) ?>">۷ روز</a>
  <a class="hint-s" href="<?= url('admin/reports', ['from' => Jalali::toInput(date('Y-m-d', strtotime('-29 days')))]) ?>">۳۰ روز</a>
  <a class="hint-s" href="<?= url('admin/reports', ['from' => Jalali::toInput(date('Y-m-d', strtotime('-89 days')))]) ?>">۳ ماه</a>
</form>
<div class="kpis">
  <div class="kpi"><small>درآمد کل</small><strong><?= money($total, false) ?></strong> <em>تومان</em></div>
  <div class="kpi"><small>خدمات (<?= fa_digits((int)$svc['n']) ?> نوبت)</small><strong><?= money($svc['rev'], false) ?></strong> <em>میانگین <?= money($svc['n'] ? intdiv((int)$svc['rev'], (int)$svc['n']) : 0, false) ?></em></div>
  <div class="kpi"><small>فروشگاه (<?= fa_digits((int)$shop['n']) ?> سفارش)</small><strong><?= money($shop['rev'], false) ?></strong> <em>بدون هزینه ارسال</em></div>
  <div class="kpi"><small>لغو / نیامدن</small><strong><?= fa_digits(round(((int)$cancel['c'] + (int)$cancel['ns']) * 100 / $closed)) ?>٪</strong> <em><?= fa_digits((int)$cancel['ns']) ?> بار نیامده</em></div>
</div>
<div class="cols">
  <section class="box c-8">
    <div class="box__head"><h2>درآمد روزانه</h2></div>
    <div class="bar-chart" role="img" aria-label="نمودار درآمد روزانه">
      <?php foreach ($days as $d => $v): $t = $v['s'] + $v['p']; ?><span style="height:<?= max(1, (int)round($t * 100 / $max)) ?>%" data-tip="<?= e(Jalali::format($d, 'j F')) ?>: <?= e(money($t)) ?>"><?php if ($v['p'] && $t): ?><b style="height:<?= (int)round($v['p'] * 100 / $t) ?>%"></b><?php endif; ?></span><?php endforeach; ?>
    </div>
    <div class="legend"><span><i></i>خدمات</span><span><i class="alt"></i>فروشگاه</span></div>
  </section>
  <section class="box c-4">
    <div class="box__head"><h2>مشتری‌ها</h2></div>
    <dl class="dl"><dt>مشتری جدید</dt><dd><?= fa_digits($newCustomers) ?></dd><dt>مشتری برگشتی</dt><dd><?= fa_digits($returning) ?></dd></dl>
    <h3 class="label mt-4">منبع نوبت‌ها</h3>
    <dl class="dl mt-2"><?php foreach ($bySource as $r): ?><dt><?= e($src[$r['source']] ?? $r['source']) ?></dt><dd><?= fa_digits((int)$r['n']) ?></dd><?php endforeach; ?></dl>
  </section>
</div>
<div class="cols">
  <section class="box c-6">
    <div class="box__head"><h2>عملکرد آرایشگرها</h2></div>
    <?php foreach ($byStaff as $r): ?><div class="hbar"><span><?= e($r['name']) ?> <span class="hint-s">(<?= fa_digits((int)$r['n']) ?>)</span></span><i style="width:<?= max(1, (int)round((int)$r['rev'] * 100 / $smax)) ?>%"></i><span class="tnum"><?= money($r['rev'], false) ?></span></div><?php endforeach; ?>
  </section>
  <section class="box c-6">
    <div class="box__head"><h2>پرفروش‌ترین خدمات</h2></div>
    <?php foreach ($byService as $r): ?><div class="hbar"><span><?= e($r['name']) ?> <span class="hint-s">(<?= fa_digits((int)$r['n']) ?>)</span></span><i style="width:<?= max(1, (int)round((int)$r['rev'] * 100 / $vmax)) ?>%"></i><span class="tnum"><?= money($r['rev'], false) ?></span></div><?php endforeach; ?>
    <?php if (!$byService): ?><p class="muted">داده‌ای نیست.</p><?php endif; ?>
  </section>
</div>
<div class="cols">
  <section class="box c-6">
    <div class="box__head"><h2>ساعت‌های شلوغ</h2></div>
    <div class="bar-chart" style="height:120px" role="img" aria-label="تعداد نوبت بر حسب ساعت"><?php foreach ($byHour as $r): ?><span style="height:<?= max(2, (int)round((int)$r['n'] * 100 / $hmax)) ?>%" data-tip="ساعت <?= fa_digits((int)$r['h']) ?>: <?= fa_digits((int)$r['n']) ?>"></span><?php endforeach; ?></div>
    <div class="bars-x"><?php foreach ($byHour as $r): ?><span><?= fa_digits((int)$r['h']) ?></span><?php endforeach; ?></div>
    <p class="hint-s mt-2">ساعت‌های کم‌رنگ را با «تخفیف ساعت خلوت» پر کنید.</p>
  </section>
  <section class="box c-6">
    <div class="box__head"><h2>پرفروش‌ترین محصولات</h2></div>
    <div class="tbl-wrap"><table class="tbl"><tbody><?php foreach ($byProduct as $r): ?><tr><td><?= e($r['name']) ?></td><td class="num"><?= fa_digits((int)$r['n']) ?> عدد</td><td class="num"><?= money($r['rev'], false) ?></td></tr><?php endforeach; ?>
    <?php if (!$byProduct): ?><tr><td class="muted">فروشی در این بازه نبوده.</td></tr><?php endif; ?></tbody></table></div>
  </section>
</div>
