<header class="page-head wrap">
  <h1>سوال‌های پرتکرار</h1>
  <p>جواب سوالت اینجا نبود؟ <?php if ($ph = setting('phone')): ?>زنگ بزن: <a class="link ltr" href="tel:<?= e(en_digits($ph)) ?>"><?= e(fa_digits($ph)) ?></a><?php endif; ?></p>
</header>
<section class="section section--tight" style="padding-top:0">
  <div class="wrap" style="max-width:860px">
    <div class="list faq">
      <?php foreach ($faqs as $f): ?>
        <details style="border-bottom:1px solid var(--line);padding-block:var(--s-4)">
          <summary style="cursor:pointer;font-weight:600;font-size:18px;list-style-position:inside"><?= e($f['question']) ?></summary>
          <div class="prose muted mt-3"><?= nl2br(e($f['answer'])) ?></div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
