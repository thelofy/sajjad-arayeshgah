<?php
$sale = Orders::unitPrice($p);
$out = (int)$p['stock'] <= 0;
?>
<article class="card is-link product-card">
  <a href="<?= url('product/' . $p['slug']) ?>" class="card__link" aria-label="<?= e($p['name']) ?>">
    <figure class="card__media"><img src="<?= e(upload_url($p['image'], asset('img/tools.jpg'))) ?>" alt="<?= e($p['name']) ?>" width="900" height="900" loading="lazy" decoding="async"></figure>
  </a>
  <?php if ($out): ?><span class="badge badge--muted badge-pos">ناموجود</span><?php elseif ($sale < (int)$p['price']): ?><span class="badge badge--accent badge-pos"><?= fa_digits((int)round(100 - $sale * 100 / max(1, (int)$p['price']))) ?>٪ تخفیف</span><?php endif; ?>
  <div class="card__body">
    <a class="card__title" href="<?= url('product/' . $p['slug']) ?>" style="text-decoration:none"><?= e($p['name']) ?></a>
    <div class="card__foot">
      <?= Orders::priceHtml($p) ?>
      <?php if (!$out): ?>
      <form method="post" action="<?= url('cart/add') ?>" data-add-cart>
        <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
        <button class="btn btn--ghost btn--sm" aria-label="افزودن <?= e($p['name']) ?> به سبد"><?= icon('plus') ?></button>
      </form>
      <?php endif; ?>
    </div>
  </div>
</article>
