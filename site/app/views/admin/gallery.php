<?php
$faceL = ['oval' => 'بیضی', 'round' => 'گرد', 'square' => 'زاویه‌دار', 'long' => 'کشیده'];
$hairL = ['straight' => 'صاف', 'wavy' => 'موج‌دار', 'curly' => 'فر', 'thin' => 'نازک'];
$ef = array_filter(explode(',', (string)($edit['face_shapes'] ?? '')));
$eh = array_filter(explode(',', (string)($edit['hair_types'] ?? '')));
?>
<div class="cols">
  <div class="c-8">
    <div class="qr-sheet" style="grid-template-columns:repeat(auto-fill,minmax(170px,1fr))">
    <?php foreach ($rows as $g): ?>
      <article class="qr-card" style="padding:10px;text-align:right<?= (int)$g['active'] ? '' : ';opacity:.5' ?>">
        <img src="<?= e(upload_url($g['image'])) ?>" alt="" loading="lazy" style="width:100%;height:auto;aspect-ratio:4/5;object-fit:cover;border-radius:var(--r-sm);margin:0 0 8px">
        <strong style="font-size:14px"><?= e($g['title'] ?: 'بدون عنوان') ?></strong>
        <p class="hint-s"><?= e($g['sname'] ?? '') ?><?= (int)$g['is_lookbook'] ? '، لوک‌بوک' : '' ?></p>
        <div style="display:flex;gap:4px;flex-wrap:wrap;margin-top:6px">
          <a class="btn btn--xs btn--ghost" href="<?= url('admin/gallery', ['edit' => $g['id']]) ?>">ویرایش</a>
          <form method="post" class="inline" action="<?= url('admin/gallery') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><button class="btn btn--xs btn--ghost" name="act" value="toggle"><?= (int)$g['active'] ? 'پنهان' : 'نمایش' ?></button></form>
          <form method="post" class="inline" action="<?= url('admin/gallery') ?>" data-confirm="این تصویر حذف شود؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><button class="btn btn--xs btn--ghost" name="act" value="delete">حذف</button></form>
        </div>
      </article>
    <?php endforeach; ?>
    </div>
    <?php if (!$rows): ?><p class="muted">هنوز تصویری نیست.</p><?php endif; ?>
  </div>
  <div class="c-4">
    <section class="box">
      <div class="box__head"><h2><?= $edit ? 'ویرایش تصویر' : 'تصویر جدید' ?></h2><?php if ($edit): ?><a class="hint-s" href="<?= url('admin/gallery') ?>">انصراف</a><?php endif; ?></div>
      <form method="post" enctype="multipart/form-data" action="<?= url('admin/gallery') ?>" class="stack-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="field"><label for="gi">تصویر</label><?php if ($edit): ?><img class="thumb" style="width:100%;height:auto" src="<?= e(upload_url($edit['image'])) ?>" alt=""><?php endif; ?><input class="input" type="file" id="gi" name="image" accept="image/*"<?= $edit ? '' : ' required' ?>></div>
        <div class="field"><label for="gt">عنوان مدل</label><input class="input" id="gt" name="title" value="<?= e($edit['title'] ?? '') ?>" maxlength="150" placeholder="مثلا میدفید با بافت بالا"></div>
        <div class="field"><label for="gs">آرایشگر</label><select class="select" id="gs" name="staff_id"><option value="">—</option><?php foreach ($staff as $s): ?><option value="<?= (int)$s['id'] ?>"<?= selected((string)($edit['staff_id'] ?? ''), (string)$s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="gv">خدمت (برای دکمه «همین مدل را رزرو کن»)</label><select class="select" id="gv" name="service_id"><option value="">—</option><?php foreach ($services as $s): ?><option value="<?= (int)$s['id'] ?>"<?= selected((string)($edit['service_id'] ?? ''), (string)$s['id']) ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><span class="label">مناسب فرم صورت</span><div class="seg"><?php foreach ($faceL as $k => $l): ?><input type="checkbox" id="f-<?= $k ?>" name="face[]" value="<?= $k ?>"<?= checked(in_array($k, $ef, true)) ?>><label for="f-<?= $k ?>"><?= $l ?></label><?php endforeach; ?></div></div>
        <div class="field"><span class="label">مناسب نوع مو</span><div class="seg"><?php foreach ($hairL as $k => $l): ?><input type="checkbox" id="h-<?= $k ?>" name="hair[]" value="<?= $k ?>"<?= checked(in_array($k, $eh, true)) ?>><label for="h-<?= $k ?>"><?= $l ?></label><?php endforeach; ?></div></div>
        <label class="switch"><input type="checkbox" name="is_lookbook" value="1"<?= checked(!$edit || (int)$edit['is_lookbook']) ?>> نمایش در لوک‌بوک</label>
        <div class="field"><label for="gso">ترتیب</label><input class="input ltr" id="gso" name="sort" value="<?= (int)($edit['sort'] ?? 0) ?>" inputmode="numeric"></div>
        <button class="btn btn--sm">ذخیره</button>
      </form>
    </section>
  </div>
</div>
