<?php
$sale = Orders::unitPrice($p);
$out = (int)$p['stock'] <= 0;
$main = upload_url($p['image'], asset('img/tools.jpg'));
$gallery = array_values(array_filter(array_map('trim', explode(',', (string)$p['gallery']))));
$labels = ['straight' => 'صاف', 'wavy' => 'موج‌دار', 'curly' => 'فر', 'thin' => 'نازک', 'matte' => 'مات', 'natural' => 'نیمه‌براق', 'shine' => 'براق', 'light' => 'سبک', 'medium' => 'متوسط', 'strong' => 'قوی'];
?>
<div class="wrap">
<section class="product">
  <div>
    <figure class="product__media"><img src="<?= e($main) ?>" alt="<?= e($p['name']) ?>" width="900" height="900" fetchpriority="high" data-main-img></figure>
    <?php if ($gallery): ?>
      <div class="product__thumbs">
        <button type="button" data-thumb="<?= e($main) ?>" aria-label="عکس اصلی"><img src="<?= e($main) ?>" alt="" width="72" height="72" loading="lazy"></button>
        <?php foreach ($gallery as $i => $g): ?><button type="button" data-thumb="<?= e(upload_url($g)) ?>" aria-label="عکس <?= fa_digits($i + 2) ?>"><img src="<?= e(upload_url($g)) ?>" alt="" width="72" height="72" loading="lazy"></button><?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  <div class="product__info">
    <p class="crumbs"><a href="<?= url('shop') ?>">فروشگاه</a><?php if ($p['cname']): ?> / <a href="<?= url('shop', ['cat' => $p['cslug']]) ?>"><?= e($p['cname']) ?></a><?php endif; ?></p>
    <?php if ($p['brand']): ?><p class="t-label muted"><?= e($p['brand']) ?></p><?php endif; ?>
    <h1 style="font-size:var(--t-h2)"><?= e($p['name']) ?></h1>
    <p class="product__price"><?php if ($sale < (int)$p['price']): ?><del class="muted" style="font-size:17px;font-weight:400"><?= money($p['price'], false) ?></del> <?php endif; ?><?= money($sale) ?></p>
    <?php if ($p['short_desc']): ?><p class="t-lead"><?= e($p['short_desc']) ?></p><?php endif; ?>
    <?php if ($out): ?>
      <p class="alert">فعلا موجود نیست.</p>
    <?php else: ?>
      <form method="post" action="<?= url('cart/add') ?>" class="btn-row" data-add-cart>
        <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
        <div class="qty"><button type="button" data-qty-step="-1" aria-label="کمتر">−</button><input name="qty" value="1" min="1" max="<?= min(10, (int)$p['stock']) ?>" inputmode="numeric" aria-label="تعداد"><button type="button" data-qty-step="1" aria-label="بیشتر">+</button></div>
        <button class="btn btn--lg" style="flex:1">افزودن به سبد</button>
      </form>
      <p class="muted" style="font-size:15px"><?= (int)$p['stock'] <= 3 ? 'فقط ' . fa_digits((int)$p['stock']) . ' عدد باقی مانده، ' : '' ?>ارسال پستی یا تحویل در سالن هنگام نوبت</p>
    <?php endif; ?>
    <ul class="specs">
      <?php if ($p['hold']): ?><li><span class="muted">نگه‌دارندگی</span><span><?= $labels[$p['hold']] ?? e($p['hold']) ?></span></li><?php endif; ?>
      <?php if ($p['finish']): ?><li><span class="muted">ظاهر</span><span><?= $labels[$p['finish']] ?? e($p['finish']) ?></span></li><?php endif; ?>
      <?php if ($p['hair_types']): ?><li><span class="muted">مناسب موی</span><span><?= e(implode('، ', array_map(fn($t) => $labels[$t] ?? $t, explode(',', $p['hair_types'])))) ?></span></li><?php endif; ?>
      <?php if ($p['weight_g']): ?><li><span class="muted">وزن</span><span><?= fa_digits((int)$p['weight_g']) ?> گرم</span></li><?php endif; ?>
    </ul>
    <?php if ($p['description']): ?><div class="prose"><?= nl2br(e($p['description'])) ?></div><?php endif; ?>
    <?php if ($p['how_to_use']): ?><details><summary class="label" style="cursor:pointer">روش استفاده</summary><div class="prose muted mt-3"><?= nl2br(e($p['how_to_use'])) ?></div></details><?php endif; ?>
  </div>
</section>
</div>

<?php if ($reviews): ?>
<section class="section section--tight" style="padding-top:0">
  <div class="wrap">
    <h2>نظر خریدارها</h2>
    <ul class="list mt-5">
      <?php foreach ($reviews as $r): ?><li style="display:block"><span class="stars"><?= str_repeat('★', (int)$r['rating']) ?></span> <span class="muted"><?= e($r['uname'] ?: 'مشتری') ?></span><?php if ($r['comment']): ?><p class="mt-2"><?= e($r['comment']) ?></p><?php endif; ?></li><?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<?php if ($related): ?>
<section class="section section--alt section--tight">
  <div class="wrap">
    <h2 class="mb">شاید این‌ها را هم بخواهی</h2>
    <div class="cards cards--4 mt-6"><?php foreach ($related as $r): ?><?= View::partial('partials/product-card', ['p' => $r]) ?><?php endforeach; ?></div>
  </div>
</section>
<?php endif; ?>
