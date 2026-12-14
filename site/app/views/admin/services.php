<?php $byCat = []; foreach ($rows as $r) $byCat[(int)$r['category_id']][] = $r; $catNames = array_column($cats, 'name', 'id'); ?>
<div class="cols">
  <div class="c-8">
    <form method="post" action="<?= url('admin/services') ?>" id="sortf"><?= csrf_field() ?><input type="hidden" name="act" value="sort"></form>
    <?php foreach (array_merge(array_column($cats, 'id'), [0]) as $cid): if (empty($byCat[$cid])) continue; ?>
    <section class="box">
      <div class="box__head"><h2><?= e($cid ? $catNames[$cid] : 'بدون دسته') ?></h2></div>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>خدمت</th><th class="num">مدت</th><th class="num">قیمت</th><th class="num">آرایشگر</th><th class="num">ترتیب</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($byCat[$cid] as $s): ?>
          <tr<?= (int)$s['active'] ? '' : ' style="opacity:.55"' ?>>
            <td><a href="<?= url('admin/services/' . $s['id']) ?>"><?= e($s['name']) ?></a><?= (int)$s['online'] ? '' : ' <span class="badge badge--muted">فقط حضوری</span>' ?><?= (int)$s['active'] ? '' : ' <span class="badge badge--muted">غیرفعال</span>' ?></td>
            <td class="num"><?= minutes_label((int)$s['duration_min']) ?></td>
            <td class="num"><?= (int)$s['price_from'] ? 'از ' : '' ?><?= money($s['price'], false) ?></td>
            <td class="num"><?= fa_digits((int)$s['staff_count']) ?></td>
            <td class="num"><input class="input ltr" style="width:64px;min-height:36px;padding:4px 8px" form="sortf" name="sort[<?= (int)$s['id'] ?>]" value="<?= (int)$s['sort'] ?>" inputmode="numeric" aria-label="ترتیب"></td>
            <td><form method="post" action="<?= url('admin/services') ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="btn btn--xs btn--ghost" name="act" value="toggle"><?= (int)$s['active'] ? 'غیرفعال' : 'فعال' ?></button></form></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </section>
    <?php endforeach; ?>
    <?php if (!$rows): ?><p class="muted">هنوز خدمتی ثبت نشده.</p><?php else: ?><button class="btn btn--sm btn--ghost" form="sortf">ذخیره ترتیب</button><?php endif; ?>
  </div>
  <div class="c-4">
    <section class="box">
      <div class="box__head"><h2>دسته‌ها</h2></div>
      <ul class="stack-2" style="list-style:none;padding:0;margin:0 0 16px">
      <?php foreach ($cats as $c): ?>
        <li><form method="post" action="<?= url('admin/service-categories') ?>" class="toolbar" style="margin:0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <input class="input grow" name="name" value="<?= e($c['name']) ?>" aria-label="نام دسته" maxlength="100">
          <input class="input ltr" style="width:56px" name="sort" value="<?= (int)$c['sort'] ?>" aria-label="ترتیب" inputmode="numeric">
          <button class="btn btn--xs btn--ghost" name="act" value="rename">ذخیره</button>
          <button class="btn btn--xs btn--danger" name="act" value="delete">حذف</button>
        </form></li>
      <?php endforeach; ?>
      </ul>
      <form method="post" action="<?= url('admin/service-categories') ?>" class="toolbar" style="margin:0"><?= csrf_field() ?><input type="hidden" name="act" value="add"><input class="input grow" name="name" placeholder="دسته جدید" aria-label="دسته جدید" maxlength="100" required><button class="btn btn--sm">افزودن</button></form>
    </section>
  </div>
</div>
