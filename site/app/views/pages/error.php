<section class="err-page">
  <div class="stack-4">
    <?php if (!empty($code)): ?><p class="code tnum" aria-hidden="true"><?= fa_digits((string)$code) ?></p><?php endif; ?>
    <h1 style="font-size:var(--t-h2)"><?= e($title ?? 'خطا') ?></h1>
    <?php if (!empty($msg)): ?><p class="muted"><?= e($msg) ?></p><?php endif; ?>
    <?php if (!empty($mockLinks)): ?>
    <div class="btn-row" style="justify-content:center"><a class="btn" href="<?= e($mockLinks[0]) ?>" data-mock-ok>پرداخت موفق</a><a class="btn btn--ghost" href="<?= e($mockLinks[1]) ?>">انصراف</a></div>
    <?php else: ?>
    <div class="btn-row" style="justify-content:center">
      <a class="btn" href="<?= url('/') ?>">صفحه اصلی</a>
      <a class="btn btn--ghost" href="<?= url('book') ?>">رزرو نوبت</a>
    </div>
    <?php endif; ?>
  </div>
</section>
