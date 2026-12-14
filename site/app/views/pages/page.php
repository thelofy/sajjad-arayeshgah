<header class="page-head wrap" style="max-width:860px">
  <h1 style="font-size:var(--t-h2)"><?= e($page['title']) ?></h1>
  <?php if ($page['updated_at']): ?><p>به‌روزرسانی: <?= jdate($page['updated_at'], 'j F Y') ?></p><?php endif; ?>
</header>
<section class="section section--tight" style="padding-top:0">
  <div class="wrap prose" style="max-width:860px">
    <?= str_contains((string)$page['body'], '<') ? safe_html((string)$page['body']) : nl2br(e((string)$page['body'])) ?>
  </div>
</section>
