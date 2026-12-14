<div class="cols">
  <section class="box c-6">
    <form method="post" action="<?= url('admin/profile') ?>" class="stack-3" autocomplete="off"><?= csrf_field() ?>
      <div class="field"><label for="pn">نام</label><input class="input" id="pn" name="name" value="<?= e((string)$u['name']) ?>" maxlength="100"></div>
      <p class="hint-s">موبایل ورود: <span class="ltr"><?= e(fa_digits($u['mobile'])) ?></span></p>
      <hr style="border:0;border-top:1px solid var(--line);margin:8px 0">
      <h2 class="label">تغییر رمز عبور</h2>
      <div class="field"><label for="pc">رمز فعلی</label><input class="input ltr" type="password" id="pc" name="current_password" autocomplete="current-password"></div>
      <div class="field"><label for="p1">رمز جدید (حداقل ۱۰ کاراکتر)</label><input class="input ltr" type="password" id="p1" name="new_password" minlength="10" autocomplete="new-password"></div>
      <div class="field"><label for="p2">تکرار رمز جدید</label><input class="input ltr" type="password" id="p2" name="new_password2" minlength="10" autocomplete="new-password"></div>
      <button class="btn btn--sm">ذخیره</button>
    </form>
  </section>
  <section class="box c-6">
    <div class="box__head"><h2>ورودهای اخیر</h2></div>
    <ul class="stack-2" style="list-style:none;padding:0;margin:0"><?php foreach ($recent as $r): ?><li><?= $r['action'] === 'admin.login' ? 'ورود موفق' : 'تلاش ناموفق' ?>، <?= e(jdate($r['created_at'], 'j F H:i')) ?> <span class="hint-s ltr"><?= e((string)$r['ip']) ?></span></li><?php endforeach; ?></ul>
    <?php if (!$recent): ?><p class="muted">—</p><?php endif; ?>
  </section>
</div>
