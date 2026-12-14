<div class="wrap" style="max-width:640px;padding-bottom:var(--s-9)">
  <header class="page-head" style="padding-bottom:var(--s-5)">
    <h1 style="font-size:var(--t-h2)">کار <?= e($staff['name'] ?? 'ما') ?> چطور بود؟</h1>
    <p>نوبت <?= e(Jalali::format($b['start_at'], 'j F')) ?>. نظرت بعد از بررسی روی سایت نمایش داده می‌شود.</p>
  </header>
  <?php if ($existing): ?>
    <div class="panel">
      <p><span class="stars"><?= str_repeat('★', (int)$existing['rating']) ?></span></p>
      <?php if ($existing['comment']): ?><p class="mt-2"><?= e($existing['comment']) ?></p><?php endif; ?>
      <p class="muted mt-3">ممنون که نظرت را گفتی.</p>
    </div>
    <div class="btn-row mt-6"><a class="btn" href="<?= url('book', ['repeat' => 1]) ?>">نوبت بعدی</a></div>
  <?php else: ?>
    <form method="post" action="<?= url('review/' . $b['code'] . '/' . $token) ?>" class="stack-5">
      <?= csrf_field() ?>
      <fieldset style="border:0;padding:0;margin:0">
        <legend class="label" style="margin-bottom:8px">امتیاز</legend>
        <div class="seg">
          <?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" name="rating" id="r<?= $i ?>" value="<?= $i ?>"<?= checked($i === 5) ?>><label for="r<?= $i ?>"><?= str_repeat('★', $i) ?></label><?php endfor; ?>
        </div>
      </fieldset>
      <div class="field"><label for="rc">نظر (اختیاری)</label><textarea class="textarea" id="rc" name="comment" maxlength="1000" placeholder="چه چیزی خوب بود؟ چه چیزی بهتر شود؟"></textarea></div>
      <button class="btn btn--lg">ثبت نظر</button>
    </form>
  <?php endif; ?>
</div>
