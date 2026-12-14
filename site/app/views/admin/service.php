<?php $v = fn($k, $d = '') => $s[$k] ?? $d; $rel = array_filter(explode(',', (string)$v('related_products'))); ?>
<form method="post" enctype="multipart/form-data" action="<?= url($s ? 'admin/services/' . $s['id'] : 'admin/services/new') ?>" class="cols">
  <?= csrf_field() ?>
  <div class="c-8">
    <section class="box fgrid">
      <div class="field two"><label for="n">نام خدمت</label><input class="input" id="n" name="name" value="<?= e($v('name')) ?>" maxlength="150" required></div>
      <div class="field"><label for="c">دسته</label><select class="select" id="c" name="category_id"><option value="">—</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"<?= selected((string)$v('category_id'), (string)$c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="p">قیمت (تومان)</label><input class="input ltr" id="p" name="price" value="<?= (int)$v('price', 0) ?: '' ?>" inputmode="numeric" data-money required></div>
      <div class="field"><label for="d">مدت (دقیقه)</label><input class="input ltr" id="d" name="duration_min" value="<?= (int)$v('duration_min', 30) ?>" inputmode="numeric" required></div>
      <div class="field"><label for="b">فاصله آماده‌سازی بعد از آن (دقیقه)</label><input class="input ltr" id="b" name="buffer_min" value="<?= (int)$v('buffer_min', 0) ?>" inputmode="numeric"></div>
      <div class="field two"><label for="ds">توضیح کوتاه</label><textarea class="textarea" id="ds" name="description" maxlength="2000"><?= e($v('description')) ?></textarea></div>
      <div class="full" style="display:flex;flex-wrap:wrap;gap:20px">
        <label class="switch"><input type="checkbox" name="active" value="1"<?= checked(!$s || (int)$s['active']) ?>> فعال</label>
        <label class="switch"><input type="checkbox" name="online" value="1"<?= checked(!$s || (int)$s['online']) ?>> قابل رزرو آنلاین</label>
        <label class="switch"><input type="checkbox" name="price_from" value="1"<?= checked((int)$v('price_from', 0)) ?>> قیمت «از» (متغیر)</label>
      </div>
    </section>
    <section class="box">
      <div class="box__head"><h2>آرایشگرهایی که این خدمت را انجام می‌دهند</h2></div>
      <p class="hint-s" style="margin-bottom:12px">قیمت یا مدت متفاوت برای هر آرایشگر اختیاری است؛ خالی بگذارید تا از مقدار پایه استفاده شود.</p>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>آرایشگر</th><th>قیمت ویژه</th><th>مدت ویژه</th></tr></thead>
        <tbody><?php foreach ($staff as $st): $l = $links[$st['id']] ?? null; ?>
          <tr><td><label class="switch"><input type="checkbox" name="staff[]" value="<?= (int)$st['id'] ?>"<?= checked($l || !$s) ?>> <?= e($st['name']) ?></label></td>
          <td><input class="input ltr" style="min-height:38px" name="po[<?= (int)$st['id'] ?>]" value="<?= $l && $l['price_override'] !== null ? (int)$l['price_override'] : '' ?>" inputmode="numeric" data-money aria-label="قیمت ویژه <?= e($st['name']) ?>"></td>
          <td><input class="input ltr" style="min-height:38px;width:90px" name="do[<?= (int)$st['id'] ?>]" value="<?= $l && $l['duration_override'] !== null ? (int)$l['duration_override'] : '' ?>" inputmode="numeric" aria-label="مدت ویژه <?= e($st['name']) ?>"></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
    </section>
  </div>
  <div class="c-4">
    <section class="box stack-3">
      <div class="field"><label for="img">تصویر</label><?php if ($v('image')): ?><img class="thumb" style="width:100%;height:auto;aspect-ratio:4/3" src="<?= e(upload_url($v('image'))) ?>" alt=""><?php endif; ?><input class="input" type="file" id="img" name="image" accept="image/*"></div>
      <div class="field"><label for="dm">بیعانه این خدمت</label><select class="select" id="dm" name="deposit_mode">
        <?php foreach (['inherit' => 'طبق تنظیمات کلی', 'none' => 'بدون بیعانه', 'percent' => 'درصدی', 'fixed' => 'مبلغ ثابت'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($v('deposit_mode', 'inherit'), $k) ?>><?= $l ?></option><?php endforeach; ?>
      </select></div>
      <div class="field"><label for="dv">مقدار بیعانه (درصد یا تومان)</label><input class="input ltr" id="dv" name="deposit_value" value="<?= (int)$v('deposit_value', 0) ?: '' ?>" inputmode="numeric"></div>
      <div class="field"><label for="rp">محصولات پیشنهادی (رزرو و تحویل در سالن)</label><select class="select" id="rp" name="related[]" multiple size="5"><?php foreach ($products as $p): ?><option value="<?= (int)$p['id'] ?>"<?= in_array((string)$p['id'], $rel, true) ? ' selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select><span class="hint-s">با Ctrl یا Cmd چند مورد را انتخاب کنید.</span></div>
      <div class="field"><label for="so">ترتیب نمایش</label><input class="input ltr" id="so" name="sort" value="<?= (int)$v('sort', 0) ?>" inputmode="numeric"></div>
      <button class="btn">ذخیره خدمت</button>
    </section>
  </div>
</form>
<?php if ($s): ?>
<form method="post" action="<?= url('admin/services') ?>" data-confirm="این خدمت حذف شود؟ اگر سابقه نوبت داشته باشد فقط غیرفعال می‌شود." class="mt-4"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="btn btn--sm btn--danger" name="act" value="delete">حذف خدمت</button></form>
<?php endif; ?>
