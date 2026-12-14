<div class="cols">
  <div class="c-8">
    <div class="tbl-wrap"><table class="tbl">
      <thead><tr><th>کاربر</th><th>نقش</th><th>آخرین ورود</th><th>مدیریت</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $u): $self = (int)$u['id'] === $meId; ?>
        <tr<?= $u['status'] === 'blocked' ? ' style="opacity:.55"' : '' ?>>
          <td><?= e($u['name'] ?: 'بی‌نام') ?><?= $self ? ' <span class="badge badge--accent">شما</span>' : '' ?><br><span class="hint-s ltr"><?= e(fa_digits($u['mobile'])) ?></span><?= $u['sname'] ? '<br><span class="hint-s">پروفایل: ' . e($u['sname']) . '</span>' : '' ?></td>
          <td><?php if ($self): ?><?= e($roles[$u['role']] ?? $u['role']) ?><?php else: ?><form method="post" action="<?= url('admin/users') ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="act" value="role"><select class="select" style="min-height:36px;padding:4px 10px" name="role" aria-label="نقش" data-autosubmit><?php foreach ($roles as $k => $l): ?><option value="<?= $k ?>"<?= selected($u['role'], $k) ?>><?= $l ?></option><?php endforeach; ?></select></form><?php endif; ?><?= $u['status'] === 'blocked' ? ' <span class="badge badge--bad">مسدود</span>' : '' ?></td>
          <td class="hint-s"><?= $u['last_login_at'] ? e(jdate($u['last_login_at'], 'j F H:i')) : '—' ?></td>
          <td>
            <form method="post" action="<?= url('admin/users') ?>" class="inline" style="gap:4px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="act" value="password"><input class="input ltr" style="width:140px;min-height:34px" type="password" name="password" placeholder="رمز جدید" minlength="10" autocomplete="new-password" aria-label="رمز جدید" required><button class="btn btn--xs btn--ghost">تغییر رمز</button></form>
            <?php if (!$self): ?>
            <form method="post" action="<?= url('admin/users') ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn--xs btn--ghost" name="act" value="block"><?= $u['status'] === 'blocked' ? 'رفع مسدودی' : 'مسدود' ?></button></form>
            <form method="post" action="<?= url('admin/users') ?>" class="inline" data-confirm="دسترسی پنل این کاربر کامل برداشته شود؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn--xs btn--danger" name="act" value="revoke">حذف دسترسی</button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <section class="box mt-5">
      <div class="box__head"><h2>سطح دسترسی نقش‌ها</h2></div>
      <dl class="dl"><dt>مدیر کل</dt><dd>همه بخش‌ها، درگاه پرداخت، کاربران و پشتیبان‌گیری</dd><dt>مدیر</dt><dd>همه بخش‌ها به‌جز کاربران پنل، گزارش فعالیت و تنظیمات حساس</dd><dt>پذیرش</dt><dd>تقویم، نوبت‌ها، مشتری‌ها، سفارش‌ها، لیست انتظار و نظرها</dd><dt>آرایشگر</dt><dd>فقط تقویم و نوبت‌های خودش</dd></dl>
    </section>
  </div>
  <div class="c-4">
    <section class="box">
      <div class="box__head"><h2>کاربر جدید پنل</h2></div>
      <form method="post" action="<?= url('admin/users') ?>" class="stack-3" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="act" value="create">
        <div class="field"><label for="un">نام</label><input class="input" id="un" name="name" maxlength="100"></div>
        <div class="field"><label for="um">موبایل</label><input class="input ltr" id="um" name="mobile" inputmode="tel" required></div>
        <div class="field"><label for="ur">نقش</label><select class="select" id="ur" name="role"><?php foreach (array_reverse($roles, true) as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></div>
        <?php if ($freeStaff): ?><div class="field"><label for="us">اتصال به پروفایل آرایشگر</label><select class="select" id="us" name="staff_id"><option value="">—</option><?php foreach ($freeStaff as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
        <div class="field"><label for="up">رمز عبور (حداقل ۱۰ کاراکتر)</label><input class="input ltr" type="password" id="up" name="password" minlength="10" autocomplete="new-password" required></div>
        <button class="btn btn--sm">ساخت کاربر</button>
      </form>
    </section>
  </div>
</div>
