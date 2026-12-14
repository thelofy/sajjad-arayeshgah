<header class="page-head wrap">
  <h1>کدام حالت‌دهنده برای موی من؟</h1>
  <p>سه سوال؛ بعد مناسب‌ترین محصول‌ها را می‌بینی.</p>
</header>
<section class="section section--tight" style="padding-top:0">
  <div class="wrap">
    <form method="get" action="<?= url('shop/quiz') ?>" class="quiz">
      <?php foreach (Extras::QUIZ as $key => $q): ?>
        <fieldset>
          <legend><?= e($q['label']) ?></legend>
          <div class="seg">
            <?php foreach ($q['options'] as $k => $l): ?><input type="radio" name="<?= $key ?>" id="q-<?= $key ?>-<?= $k ?>" value="<?= $k ?>" required<?= checked($$key === $k) ?>><label for="q-<?= $key ?>-<?= $k ?>"><?= e($l) ?></label><?php endforeach; ?>
          </div>
        </fieldset>
      <?php endforeach; ?>
      <button class="btn btn--lg">نشانم بده</button>
    </form>

    <?php if ($results !== null): ?>
      <div class="mt-7" id="results">
        <h2>پیشنهاد ما</h2>
        <?php if (!$results): ?>
          <p class="empty mt-5">محصول مناسبی موجود نیست؛ موقع نوبت از آرایشگرت بپرس.</p>
        <?php else: ?>
          <div class="cards cards--3 mt-5"><?php foreach ($results as $p): ?><?= View::partial('partials/product-card', ['p' => $p]) ?><?php endforeach; ?></div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
