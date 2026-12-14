<?php
$v = fn($k, $d = '') => $p[$k] ?? $d;
$ht = array_filter(explode(',', (string)$v('hair_types')));
$gal = array_values(array_filter(array_map('trim', explode(',', (string)$v('gallery')))));
?>
<form method="post" enctype="multipart/form-data" action="<?= url($p ? 'admin/products/' . $p['id'] : 'admin/products/new') ?>" class="cols">
  <?= csrf_field() ?>
  <div class="c-8">
    <section class="box fgrid">
      <div class="field two"><label for="n">نام محصول</label><input class="input" id="n" name="name" value="<?= e($v('name')) ?>" maxlength="180" required></div>
      <div class="field"><label for="br">برند</label><input class="input" id="br" name="brand" value="<?= e($v('brand')) ?>" maxlength="100"></div>
      <div class="field"><label for="c">دسته</label><select class="select" id="c" name="category_id"><option value="">—</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"<?= selected((string)$v('category_id'), (string)$c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="pr">قیمت (تومان)</label><input class="input ltr" id="pr" name="price" value="<?= (int)$v('price', 0) ?: '' ?>" inputmode="numeric" data-money required></div>
      <div class="field"><label for="sp">قیمت با تخفیف (اختیاری)</label><input class="input ltr" id="sp" name="sale_price" value="<?= (int)$v('sale_price', 0) ?: '' ?>" inputmode="numeric" data-money></div>
      <div class="field"><label for="st">موجودی</label><input class="input ltr" id="st" name="stock" value="<?= (int)$v('stock', 0) ?>" inputmode="numeric"></div>
      <div class="field"><label for="sku">کد کالا</label><input class="input ltr" id="sku" name="sku" value="<?= e($v('sku')) ?>" maxlength="60"></div>
      <div class="field two"><label for="sd">توضیح کوتاه</label><input class="input" id="sd" name="short_desc" value="<?= e($v('short_desc')) ?>" maxlength="300"></div>
      <div class="field two"><label for="ds">توضیحات کامل</label><textarea class="textarea" id="ds" name="description" maxlength="8000" style="min-height:140px"><?= e($v('description')) ?></textarea></div>
      <div class="field two"><label for="hu">روش استفاده</label><textarea class="textarea" id="hu" name="how_to_use" maxlength="2000"><?= e($v('how_to_use')) ?></textarea></div>
    </section>
    <section class="box">
      <div class="box__head"><h2>برای آزمون انتخاب محصول</h2></div>
      <p class="hint-s" style="margin-bottom:12px">این مشخصات در «آزمون ۳ سوالی» فروشگاه برای پیشنهاد محصول مناسب استفاده می‌شود.</p>
      <div class="fgrid">
        <div class="field two"><span class="label">مناسب نوع مو</span><div class="seg"><?php foreach (['straight' => 'صاف', 'wavy' => 'موج‌دار', 'curly' => 'فر', 'thin' => 'نازک'] as $k => $l): ?><input type="checkbox" id="ht-<?= $k ?>" name="hair_types[]" value="<?= $k ?>"<?= checked(in_array($k, $ht, true)) ?>><label for="ht-<?= $k ?>"><?= $l ?></label><?php endforeach; ?></div></div>
        <div class="field"><label for="fi">حالت نهایی</label><select class="select" id="fi" name="finish"><option value="">—</option><?php foreach (['matte' => 'مات', 'natural' => 'طبیعی', 'shine' => 'براق'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($v('finish'), $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="ho">میزان نگه‌داری</label><select class="select" id="ho" name="hold"><option value="">—</option><?php foreach (['light' => 'سبک', 'medium' => 'متوسط', 'strong' => 'قوی'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($v('hold'), $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
      </div>
    </section>
  </div>
  <div class="c-4">
    <section class="box stack-3">
      <div class="field"><label for="img">تصویر اصلی</label><?php if ($v('image')): ?><img class="thumb" style="width:100%;height:auto;aspect-ratio:1" src="<?= e(upload_url($v('image'))) ?>" alt=""><?php endif; ?><input class="input" type="file" id="img" name="image" accept="image/*"></div>
      <div class="field"><label for="gl">گالری (تا ۸ تصویر)</label>
        <?php if ($gal): ?><div style="display:flex;flex-wrap:wrap;gap:8px"><?php foreach ($gal as $i => $g): ?><label style="display:flex;flex-direction:column;align-items:center;gap:4px;font-size:12px"><img class="thumb" src="<?= e(upload_url($g)) ?>" alt="" width="64" height="64"><span><input type="checkbox" name="gal_remove[]" value="<?= e($g) ?>"> حذف</span></label><?php endforeach; ?></div><?php endif; ?>
        <input class="input" type="file" id="gl" name="gallery[]" accept="image/*" multiple></div>
      <div class="field"><label for="w">وزن (گرم)</label><input class="input ltr" id="w" name="weight_g" value="<?= (int)$v('weight_g', 0) ?: '' ?>" inputmode="numeric"></div>
      <label class="switch"><input type="checkbox" name="active" value="1"<?= checked(!$p || (int)$p['active']) ?>> فعال در فروشگاه</label>
      <label class="switch"><input type="checkbox" name="featured" value="1"<?= checked((int)$v('featured', 0)) ?>> محصول ویژه (صفحه اول)</label>
      <button class="btn">ذخیره محصول</button>
    </section>
  </div>
</form>
<?php if ($p): ?><form method="post" action="<?= url('admin/products/' . $p['id']) ?>" data-confirm="این محصول حذف شود؟" class="mt-4"><?= csrf_field() ?><button class="btn btn--sm btn--danger" name="act" value="delete">حذف محصول</button></form><?php endif; ?>
