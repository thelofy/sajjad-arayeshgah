<?php $sorts = ['popular' => 'پرفروش', 'new' => 'جدید', 'cheap' => 'ارزان‌تر', 'expensive' => 'گران‌تر']; ?>
<header class="page-head wrap">
  <h1><?= e($pageTitle) ?></h1>
  <p>همان محصولاتی که روی صندلی استفاده می‌کنیم. اگر نمی‌دانی کدام، <a class="link" href="<?= url('shop/quiz') ?>">سه سوال جواب بده</a>.</p>
</header>
<section class="section section--tight" style="padding-top:0">
  <div class="wrap">
    <div class="shop-bar">
      <nav class="shop-cats" aria-label="دسته‌ها">
        <a class="chip<?= $cat === '' ? ' is-on' : '' ?>" href="<?= url('shop') ?>">همه</a>
        <?php foreach ($cats as $c): ?><a class="chip<?= $cat === $c['slug'] ? ' is-on' : '' ?>" href="<?= url('shop', ['cat' => $c['slug']]) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
      </nav>
      <form method="get" action="<?= url('shop') ?>" style="display:flex;gap:8px;flex-wrap:wrap" role="search">
        <?php if ($cat): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?>
        <label class="sr-only" for="sq">جستجو</label>
        <input class="input" id="sq" type="search" name="q" value="<?= e($q) ?>" placeholder="جستجو در محصولات" style="width:220px;min-height:44px">
        <label class="sr-only" for="ss">مرتب‌سازی</label>
        <select class="select" id="ss" name="sort" style="width:auto;min-height:44px" data-autosubmit>
          <?php foreach ($sorts as $k => $l): ?><option value="<?= $k ?>"<?= selected($sort, $k) ?>><?= $l ?></option><?php endforeach; ?>
        </select>
      </form>
    </div>
    <?php if (!$products): ?>
      <p class="empty">محصولی پیدا نشد. <a class="link" href="<?= url('shop') ?>">همه محصولات</a></p>
    <?php else: ?>
      <div class="cards cards--4">
        <?php foreach ($products as $p): ?><?= View::partial('partials/product-card', ['p' => $p]) ?><?php endforeach; ?>
      </div>
      <?= page_links($pg) ?>
    <?php endif; ?>
  </div>
</section>
