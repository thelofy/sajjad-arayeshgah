<header class="page-head wrap"><h1 style="font-size:var(--t-h2)">سبد خرید</h1></header>
<section class="section section--tight" style="padding-top:0">
  <div class="wrap">
    <?php if (!$lines): ?>
      <div class="empty"><p>سبد خرید خالی است.</p><a class="btn mt-4" href="<?= url('shop') ?>">دیدن محصولات</a></div>
    <?php else: ?>
      <form method="post" action="<?= url('cart/update') ?>">
        <?= csrf_field() ?>
        <button class="sr-only" tabindex="-1" aria-hidden="true">به‌روزرسانی</button>
        <table class="cart-table">
          <thead><tr><th>محصول</th><th>تعداد</th><th>جمع</th><th><span class="sr-only">حذف</span></th></tr></thead>
          <tbody>
          <?php foreach ($lines as $l): $p = $l['product']; ?>
            <tr>
              <td><a class="cart-line" href="<?= url('product/' . $p['slug']) ?>" style="text-decoration:none"><img src="<?= e(upload_url($p['image'], asset('img/tools.jpg'))) ?>" alt="" width="64" height="64" loading="lazy"><span><?= e($p['name']) ?><br><small class="muted"><?= money($l['price']) ?></small><?php if ($l['qty'] < $l['requested']): ?><br><small style="color:var(--bad)">فقط <?= fa_digits($l['qty']) ?> عدد موجود است</small><?php endif; ?></span></a></td>
              <td><div class="qty"><button type="button" data-qty-step="-1" aria-label="کمتر">−</button><input name="qty[<?= (int)$p['id'] ?>]" value="<?= (int)$l['qty'] ?>" min="0" max="<?= min(20, (int)$p['stock']) ?>" inputmode="numeric" aria-label="تعداد <?= e($p['name']) ?>" data-autosubmit><button type="button" data-qty-step="1" aria-label="بیشتر">+</button></div></td>
              <td class="price"><?= money($l['total']) ?></td>
              <td><button class="btn btn--ghost btn--sm" name="remove" value="<?= (int)$p['id'] ?>" aria-label="حذف <?= e($p['name']) ?>"><?= icon('trash') ?></button></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <noscript><button class="btn btn--ghost mt-4">به‌روزرسانی سبد</button></noscript>
      </form>
      <div class="summary mt-6" style="position:static;max-width:420px;margin-inline-start:auto">
        <p class="total" style="border:0;margin:0;padding:0"><span>جمع کالاها</span><span><?= money($subtotal) ?></span></p>
        <p class="muted" style="font-size:14px;margin-top:8px">هزینه ارسال و کد تخفیف در مرحله بعد حساب می‌شود.<?php if (($fs = Settings::int('free_shipping_over')) > 0 && $subtotal < $fs): ?> برای ارسال رایگان <?= money($fs - $subtotal) ?> دیگر خرید کن.<?php endif; ?></p>
        <a class="btn btn--lg btn--block mt-4" href="<?= url('checkout') ?>">ادامه خرید</a>
      </div>
    <?php endif; ?>
  </div>
</section>
