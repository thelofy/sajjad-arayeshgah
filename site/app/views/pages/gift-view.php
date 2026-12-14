<section class="err-page">
  <div class="stack-5" style="max-width:560px;width:100%">
    <div style="background:var(--inv-bg);color:var(--inv-ink);padding:var(--s-7) var(--s-6);text-align:start;display:grid;gap:var(--s-4)">
      <p style="display:flex;justify-content:space-between;align-items:center"><span style="font-family:var(--font-display);font-size:20px"><?= e(setting('site_name')) ?></span><span style="color:var(--inv-accent)">کارت هدیه</span></p>
      <p style="font-family:var(--font-display);font-size:clamp(32px,7vw,48px)"><?= money($g['amount']) ?></p>
      <p>برای <?= e($g['recipient_name']) ?><?= $g['sender_name'] ? '، از طرف ' . e($g['sender_name']) : '' ?></p>
      <?php if ($g['message']): ?><p style="color:var(--inv-muted)">«<?= e($g['message']) ?>»</p><?php endif; ?>
      <p class="ltr tnum" style="font-size:22px;letter-spacing:3px;color:var(--inv-accent)"><?= e($g['code']) ?></p>
    </div>
    <?php if ($g['status'] === 'active'): ?>
      <p class="muted">باقی‌مانده: <?= money($g['balance']) ?>. کد را در «کیف پول» حسابت وارد کن تا اعتبار اضافه شود.</p>
      <div class="btn-row" style="justify-content:center"><a class="btn" href="<?= url('account/wallet') ?>">ثبت در کیف پول</a><a class="btn btn--ghost" href="<?= url('book') ?>">رزرو نوبت</a></div>
    <?php else: ?>
      <p class="muted">این کارت قبلا استفاده شده است.</p>
    <?php endif; ?>
  </div>
</section>
