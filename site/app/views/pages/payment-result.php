<?php $p = $r['payment'] ?? null; ?>
<section class="err-page">
  <div class="stack-4" style="max-width:520px">
    <p aria-hidden="true" style="margin-inline:auto;width:72px;height:72px;border-radius:50%;display:grid;place-items:center;background:<?= $r['ok'] ? '#dfeadf' : '#f3dcd6' ?>;color:<?= $r['ok'] ? 'var(--ok)' : 'var(--bad)' ?>"><?= icon($r['ok'] ? 'check' : 'close') ?></p>
    <h1 style="font-size:var(--t-h2)"><?= $r['ok'] ? 'پرداخت انجام شد' : 'پرداخت انجام نشد' ?></h1>
    <p class="muted"><?= e($r['message']) ?></p>
    <?php if ($p): ?>
      <dl class="kv panel" style="text-align:start">
        <dt>مبلغ</dt><dd><?= money($p['amount']) ?></dd>
        <?php if (!empty($p['ref_code'])): ?><dt>کد پیگیری</dt><dd class="ltr tnum"><?= e(fa_digits($p['ref_code'])) ?></dd><?php endif; ?>
      </dl>
    <?php endif; ?>
    <?php if (!$r['ok']): ?><p class="muted" style="font-size:14px">اگر مبلغ از حسابتان کم شده، حداکثر تا ۷۲ ساعت به حساب برمی‌گردد.</p><?php endif; ?>
    <div class="btn-row" style="justify-content:center"><a class="btn" href="<?= e($r['redirect']) ?>">ادامه</a></div>
  </div>
</section>
