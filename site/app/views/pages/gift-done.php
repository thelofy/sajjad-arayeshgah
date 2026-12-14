<section class="err-page">
  <div class="stack-4" style="max-width:520px">
    <h1 style="font-size:var(--t-h2)">کارت هدیه <?= $g['status'] === 'active' ? 'ارسال شد' : 'در انتظار پرداخت' ?></h1>
    <dl class="kv panel" style="text-align:start">
      <dt>گیرنده</dt><dd><?= e($g['recipient_name']) ?>، <span class="ltr"><?= e(fa_digits(mask_mobile($g['recipient_mobile']))) ?></span></dd>
      <dt>مبلغ</dt><dd><?= money($g['amount']) ?></dd>
      <dt>وضعیت</dt><dd><span class="badge badge--<?= status_tone($g['status']) ?>"><?= e(status_label($g['status'])) ?></span></dd>
      <?php if ($g['status'] === 'active'): ?><dt>لینک کارت</dt><dd><a class="link ltr" href="<?= url('gift/' . $g['code']) ?>">مشاهده</a></dd><?php endif; ?>
    </dl>
    <div class="btn-row" style="justify-content:center"><a class="btn" href="<?= url('/') ?>">صفحه اصلی</a></div>
  </div>
</section>
