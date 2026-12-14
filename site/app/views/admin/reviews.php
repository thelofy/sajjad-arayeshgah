<nav class="tabs" aria-label="وضعیت"><?php foreach (['pending' => 'در انتظار', 'approved' => 'تایید شده', 'rejected' => 'رد شده', 'all' => 'همه'] as $k => $l): ?><a href="<?= url('admin/reviews', ['status' => $k]) ?>"<?= $st === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<p class="hint-s" style="margin-bottom:16px">میانگین امتیاز تاییدشده: <strong><?= $avg['a'] ? fa_digits($avg['a']) : '—' ?></strong> از ۵ در <?= fa_digits((int)$avg['n']) ?> نظر</p>
<div class="stack-3">
<?php foreach ($rows as $r): ?>
  <article class="box" style="margin:0">
    <div class="box__head"><h2 style="font-size:16px"><?= e($r['uname'] ?: 'مشتری') ?> <span class="hint-s ltr"><?= e(mask_mobile($r['umobile'])) ?></span></h2><span class="badge badge--<?= status_tone($r['status']) ?>"><?= e(status_label($r['status'])) ?></span></div>
    <p><span aria-label="امتیاز <?= (int)$r['rating'] ?> از ۵" style="color:var(--accent);letter-spacing:2px"><?= str_repeat('★', (int)$r['rating']) ?><span class="muted"><?= str_repeat('★', 5 - (int)$r['rating']) ?></span></span>، <span class="hint-s"><?= e($r['sname'] ? 'آرایشگر: ' . $r['sname'] : ($r['pname'] ? 'محصول: ' . $r['pname'] : '')) ?>، <?= e(jdate($r['created_at'], 'j F Y')) ?></span></p>
    <?php if ($r['comment']): ?><p class="mt-2"><?= nl2br(e($r['comment'])) ?></p><?php endif; ?>
    <form method="post" action="<?= url('admin/reviews') ?>" class="stack-2 mt-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <textarea class="textarea" name="reply" maxlength="1000" style="min-height:56px" placeholder="پاسخ سالن (نمایش عمومی)" aria-label="پاسخ"><?= e((string)$r['reply']) ?></textarea>
      <div style="display:flex;gap:6px;flex-wrap:wrap">
        <button class="btn btn--xs" name="act" value="reply">ثبت پاسخ و تایید</button>
        <?php if ($r['status'] !== 'approved'): ?><button class="btn btn--xs btn--ghost" name="act" value="approved">تایید</button><?php endif; ?>
        <?php if ($r['status'] !== 'rejected'): ?><button class="btn btn--xs btn--ghost" name="act" value="rejected">رد</button><?php endif; ?>
      </div>
    </form>
  </article>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="muted center" style="padding:40px">نظری در این بخش نیست.</p><?php endif; ?>
</div>
<?= page_links($pg) ?>
