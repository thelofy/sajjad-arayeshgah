<nav class="tabs" aria-label="نوع"><a href="<?= url('admin/logs') ?>"<?= $tab === 'activity' ? ' aria-current="page"' : '' ?>>فعالیت پنل</a><a href="<?= url('admin/logs', ['tab' => 'sms']) ?>"<?= $tab === 'sms' ? ' aria-current="page"' : '' ?>>پیامک‌ها</a></nav>
<div class="tbl-wrap"><table class="tbl">
<?php if ($tab === 'sms'): ?>
  <thead><tr><th>زمان</th><th>گیرنده</th><th>قالب</th><th>متن</th><th>سرویس</th><th>وضعیت</th></tr></thead>
  <tbody><?php foreach ($rows as $r): ?><tr><td><?= e(jdate($r['created_at'], 'm/d H:i')) ?></td><td class="ltr"><?= e(mask_mobile($r['mobile'])) ?></td><td class="hint-s"><?= e((string)$r['template']) ?></td><td class="wrap-ok" style="max-width:380px"><?= e(str_limit((string)$r['body'], 140)) ?></td><td><?= e($r['provider']) ?></td><td><span class="badge badge--<?= $r['status'] === 'sent' ? 'ok' : 'bad' ?>"><?= $r['status'] === 'sent' ? 'ارسال' : 'خطا' ?></span><?= $r['status'] !== 'sent' && $r['response'] ? '<br><span class="hint-s">' . e(str_limit($r['response'], 80)) . '</span>' : '' ?></td></tr><?php endforeach; ?></tbody>
<?php else: ?>
  <thead><tr><th>زمان</th><th>کاربر</th><th>عملیات</th><th>جزئیات</th><th>IP</th></tr></thead>
  <tbody><?php foreach ($rows as $r): ?><tr><td><?= e(jdate($r['created_at'], 'm/d H:i')) ?></td><td><?= e($r['uname'] ?: ($r['umobile'] ? fa_digits($r['umobile']) : 'سیستم')) ?></td><td class="ltr"><?= e($r['action']) ?></td><td class="wrap-ok"><?= e((string)$r['details']) ?></td><td class="ltr hint-s"><?= e((string)$r['ip']) ?></td></tr><?php endforeach; ?></tbody>
<?php endif; ?>
<?php if (!$rows): ?><tbody><tr><td class="center muted" style="padding:32px">موردی ثبت نشده.</td></tr></tbody><?php endif; ?>
</table></div>
<?= page_links($pg) ?>
