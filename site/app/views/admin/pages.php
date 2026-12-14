<div class="cols">
  <div class="c-7">
    <section class="box">
      <div class="box__head"><h2><?= $edit ? 'ویرایش «' . e($edit['title']) . '»' : 'صفحه جدید' ?></h2><?php if ($edit): ?><a class="hint-s" href="<?= url('page/' . $edit['slug']) ?>" target="_blank" rel="noopener">مشاهده</a><?php endif; ?></div>
      <form method="post" action="<?= url('admin/pages') ?>" class="stack-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="field"><label for="pt">عنوان</label><input class="input" id="pt" name="title" value="<?= e($edit['title'] ?? '') ?>" maxlength="150" required></div>
        <?php if (!$edit): ?><div class="field"><label for="ps">نشانی (لاتین، اختیاری)</label><input class="input ltr" id="ps" name="slug" maxlength="80" placeholder="about"></div><?php endif; ?>
        <div class="field"><label for="pb">متن</label><textarea class="textarea" id="pb" name="body" style="min-height:320px;font-family:inherit"><?= e($edit['body'] ?? '') ?></textarea>
          <span class="hint-s">برچسب‌های مجاز: &lt;h2&gt; &lt;h3&gt; &lt;p&gt; &lt;ul&gt; &lt;li&gt; &lt;strong&gt; &lt;a&gt;. هر چیز دیگری خودکار حذف می‌شود.</span></div>
        <button class="btn btn--sm">ذخیره صفحه</button>
      </form>
    </section>
    <section class="box" id="faq">
      <div class="box__head"><h2>سوال‌های متداول</h2></div>
      <div class="stack-3">
      <?php foreach ($faqs as $f): ?>
        <form method="post" action="<?= url('admin/faqs') ?>" class="stack-2" style="padding-bottom:12px;border-bottom:1px solid var(--line)"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
          <input class="input" name="question" value="<?= e($f['question']) ?>" maxlength="300" aria-label="سوال">
          <textarea class="textarea" name="answer" maxlength="3000" style="min-height:60px" aria-label="جواب"><?= e($f['answer']) ?></textarea>
          <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><input class="input ltr" style="width:64px;min-height:36px" name="sort" value="<?= (int)$f['sort'] ?>" aria-label="ترتیب"><label class="switch"><input type="checkbox" name="active" value="1"<?= checked((int)$f['active']) ?>> نمایش</label><button class="btn btn--xs">ذخیره</button><button class="btn btn--xs btn--ghost" name="act" value="delete">حذف</button></div>
        </form>
      <?php endforeach; ?>
        <form method="post" action="<?= url('admin/faqs') ?>" class="stack-2"><?= csrf_field() ?><input type="hidden" name="active" value="1">
          <input class="input" name="question" placeholder="سوال جدید" maxlength="300" aria-label="سوال جدید" required>
          <textarea class="textarea" name="answer" placeholder="جواب" maxlength="3000" style="min-height:60px" aria-label="جواب" required></textarea>
          <button class="btn btn--sm btn--ghost">افزودن سوال</button>
        </form>
      </div>
    </section>
  </div>
  <div class="c-5">
    <section class="box">
      <div class="box__head"><h2>صفحه‌ها</h2><a class="btn btn--xs btn--ghost" href="<?= url('admin/pages') ?>">صفحه جدید</a></div>
      <ul class="stack-2" style="list-style:none;padding:0;margin:0"><?php foreach ($rows as $r): ?><li><a class="link" href="<?= url('admin/pages', ['edit' => $r['id']]) ?>"><?= e($r['title']) ?></a> <span class="hint-s ltr">/page/<?= e($r['slug']) ?></span></li><?php endforeach; ?></ul>
    </section>
  </div>
</div>
